<?php
session_start();

if (
    empty($_SESSION["id_user"]) ||
    ($_SESSION["role"] ?? "") !== "kasir"
) {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";
require_once "../../admin/notifikasi/fungsi.php";

if (empty($_SESSION["keranjang"]) || !is_array($_SESSION["keranjang"])) {
    header("Location: keranjang.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$daftarProduk = [];
$totalBelanja = 0.0;
$idUser = (int) $_SESSION["id_user"];

// Ambil ringkasan keranjang dari database.
$stmtProduk = mysqli_prepare(
    $conn,
    "SELECT id_barang, nama_barang, sku, harga_jual, harga_modal, stok_kasir, status
     FROM barang WHERE id_barang = ? LIMIT 1"
);

if (!$stmtProduk) {
    die("Gagal menyiapkan data produk.");
}

foreach ($_SESSION["keranjang"] as $id => $jumlah) {
    $id = (int) $id;
    $jumlah = (int) $jumlah;

    if ($id <= 0 || $jumlah <= 0) {
        $error = "Data keranjang tidak valid. Periksa kembali pesanan.";
        break;
    }

    mysqli_stmt_bind_param($stmtProduk, "i", $id);
    mysqli_stmt_execute($stmtProduk);
    $result = mysqli_stmt_get_result($stmtProduk);
    $produk = mysqli_fetch_assoc($result);

    if (!$produk || $produk["status"] !== "AKTIF") {
        $error = "Ada produk dalam keranjang yang sudah tidak tersedia.";
        break;
    }

    if ($jumlah > (int) $produk["stok_kasir"]) {
        $error = "Stok produk " . $produk["nama_barang"] . " tidak mencukupi.";
        break;
    }

    $produk["jumlah"] = $jumlah;
    $produk["subtotal"] = (float) $produk["harga_jual"] * $jumlah;
    $totalBelanja += $produk["subtotal"];
    $daftarProduk[] = $produk;
}

mysqli_stmt_close($stmtProduk);

// Proses pembayaran.
if ($_SERVER["REQUEST_METHOD"] === "POST" && $error === "") {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {
        $metode = strtoupper(trim($_POST["metode_pembayaran"] ?? ""));
        $uangInput = trim($_POST["uang_diterima"] ?? "");
        $metodeValid = ["TUNAI", "QRIS", "TRANSFER"];

        if (!in_array($metode, $metodeValid, true)) {
            $error = "Metode pembayaran tidak valid.";
        } elseif ($metode === "TUNAI" && ($uangInput === "" || !is_numeric($uangInput))) {
            $error = "Nominal uang yang diterima wajib diisi.";
        } else {
            $uangDiterima = $metode === "TUNAI" ? (float) $uangInput : $totalBelanja;

            if ($uangDiterima < $totalBelanja) {
                $error = "Uang yang diterima kurang dari total belanja.";
            } else {
                $kembalian = $metode === "TUNAI" ? $uangDiterima - $totalBelanja : 0.0;
                mysqli_begin_transaction($conn);

                try {
                    $kodeTransaksi = "TRX-" . date("YmdHis") . "-" . strtoupper(bin2hex(random_bytes(3)));
                    $tanggal = date("Y-m-d H:i:s");

                    // Kunci dan validasi ulang semua stok/harga agar tidak terjadi overselling.
                    $stmtKunci = mysqli_prepare(
                        $conn,
                        "SELECT nama_barang, harga_jual, harga_modal, stok_kasir, status
                         FROM barang WHERE id_barang = ? FOR UPDATE"
                    );

                    $stmtDetail = mysqli_prepare(
                        $conn,
                        "INSERT INTO detail_transaksi
                         (id_transaksi, id_barang, qty, harga, harga_modal, subtotal)
                         VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    $stmtUpdateStok = mysqli_prepare(
                        $conn,
                        "UPDATE barang SET stok_kasir = stok_kasir - ?
                         WHERE id_barang = ? AND stok_kasir >= ?"
                    );

                    if (!$stmtKunci || !$stmtDetail || !$stmtUpdateStok) {
                        throw new Exception("Gagal menyiapkan query detail transaksi.");
                    }

                    // Kunci semua produk lebih dahulu, hitung ulang total berdasarkan harga terkini.
                    $produkTerkunci = [];
                    $totalFinal = 0.0;

                    foreach ($_SESSION["keranjang"] as $id => $jumlah) {
                        $id = (int) $id;
                        $jumlah = (int) $jumlah;

                        mysqli_stmt_bind_param($stmtKunci, "i", $id);
                        mysqli_stmt_execute($stmtKunci);
                        $res = mysqli_stmt_get_result($stmtKunci);
                        $row = mysqli_fetch_assoc($res);

                        if (
                            !$row ||
                            $row["status"] !== "AKTIF" ||
                            $jumlah <= 0 ||
                            (int)$row["stok_kasir"] < $jumlah
                        ) {
                            throw new Exception("Stok atau status produk berubah. Silakan kembali ke keranjang.");
                        }

                        $row["id_barang"] = $id;
                        $row["jumlah"] = $jumlah;
                        $row["subtotal"] = (float)$row["harga_jual"] * $jumlah;
                        $totalFinal += $row["subtotal"];
                        $produkTerkunci[] = $row;
                    }

                    if ($totalFinal <= 0) {
                        throw new Exception("Total transaksi tidak valid.");
                    }

                    // Validasi ulang nominal terhadap total final.
                    if ($metode === "TUNAI" && $uangDiterima < $totalFinal) {
                        throw new Exception("Nominal uang tidak mencukupi karena harga produk berubah. Silakan ulangi pembayaran.");
                    }

                    $uangDiterimaFinal = $metode === "TUNAI" ? $uangDiterima : $totalFinal;
                    $kembalianFinal = $metode === "TUNAI" ? $uangDiterimaFinal - $totalFinal : 0.0;

                    $stmtTransaksi = mysqli_prepare(
                        $conn,
                        "INSERT INTO transaksi
                         (kode_transaksi, id_user, tanggal, total, metode_pembayaran, status, uang_diterima, kembalian)
                         VALUES (?, ?, ?, ?, ?, 'SELESAI', ?, ?)"
                    );

                    if (!$stmtTransaksi) {
                        throw new Exception("Gagal menyiapkan penyimpanan transaksi.");
                    }

                    mysqli_stmt_bind_param(
                        $stmtTransaksi,
                        "sisdsdd",
                        $kodeTransaksi,
                        $idUser,
                        $tanggal,
                        $totalFinal,
                        $metode,
                        $uangDiterimaFinal,
                        $kembalianFinal
                    );

                    if (!mysqli_stmt_execute($stmtTransaksi)) {
                        throw new Exception("Gagal menyimpan transaksi: " . mysqli_stmt_error($stmtTransaksi));
                    }

                    $idTransaksi = mysqli_insert_id($conn);
                    mysqli_stmt_close($stmtTransaksi);

                    $stmtRiwayat = mysqli_prepare(
                        $conn,
                        "INSERT INTO riwayat_stok
                         (id_barang, id_user, jenis, lokasi, jumlah, stok_sebelum, stok_sesudah,
                          referensi_tabel, referensi_id, keterangan, tanggal)
                         VALUES (?, ?, 'PENJUALAN', 'KASIR', ?, ?, ?, 'transaksi', ?, ?, ?)"
                    );

                    if (!$stmtRiwayat) {
                        throw new Exception("Gagal menyiapkan riwayat stok.");
                    }

                    foreach ($produkTerkunci as $produk) {
                        $id = (int)$produk["id_barang"];
                        $jumlah = (int)$produk["jumlah"];
                        $stokSebelum = (int)$produk["stok_kasir"];
                        $stokSesudah = $stokSebelum - $jumlah;
                        $hargaJual = (float)$produk["harga_jual"];
                        $hargaModal = (float)$produk["harga_modal"];
                        $subtotal = $hargaJual * $jumlah;

                        mysqli_stmt_bind_param(
                            $stmtDetail,
                            "iiiddd",
                            $idTransaksi,
                            $id,
                            $jumlah,
                            $hargaJual,
                            $hargaModal,
                            $subtotal
                        );

                        if (!mysqli_stmt_execute($stmtDetail)) {
                            throw new Exception("Gagal menyimpan detail produk.");
                        }

                        mysqli_stmt_bind_param(
                            $stmtUpdateStok,
                            "iii",
                            $jumlah,
                            $id,
                            $jumlah
                        );

                        if (
                            !mysqli_stmt_execute($stmtUpdateStok) ||
                            mysqli_stmt_affected_rows($stmtUpdateStok) !== 1
                        ) {
                            throw new Exception("Gagal memperbarui stok kasir.");
                        }

                        $keterangan = "Penjualan melalui POS";

                        mysqli_stmt_bind_param(
                            $stmtRiwayat,
                            "iiiiiiss",
                            $id,
                            $idUser,
                            $jumlah,
                            $stokSebelum,
                            $stokSesudah,
                            $idTransaksi,
                            $keterangan,
                            $tanggal
                        );

                        if (!mysqli_stmt_execute($stmtRiwayat)) {
                            throw new Exception("Gagal mencatat riwayat stok.");
                        }
                    }

                    // Hitung total jenis produk dan unit yang terjual.
                    $totalJenisProduk = count($produkTerkunci);
                    $totalUnitTerjual = 0;

                    foreach ($produkTerkunci as $produk) {
                        $totalUnitTerjual += (int)$produk["jumlah"];
                    }

                    // Buat notifikasi penjualan untuk Admin.
                    $pesanNotifikasi = "Transaksi " . $kodeTransaksi .
                        " berhasil diselesaikan oleh Kasir. Total " .
                        $totalJenisProduk . " jenis produk dengan jumlah " .
                        $totalUnitTerjual . " unit. Total penjualan Rp " .
                        number_format($totalFinal, 0, ",", ".");

                    if (!buatNotifikasiAdmin(
                        $conn,
                        "Penjualan Berhasil",
                        $pesanNotifikasi,
                        "PENJUALAN"
                    )) {
                        throw new Exception("Gagal membuat notifikasi transaksi penjualan.");
                    }

                    mysqli_stmt_close($stmtKunci);
                    mysqli_stmt_close($stmtDetail);
                    mysqli_stmt_close($stmtUpdateStok);
                    mysqli_stmt_close($stmtRiwayat);

                    mysqli_commit($conn);

                    $_SESSION["transaksi_terakhir"] = [
                        "id_transaksi" => $idTransaksi,
                        "kode_transaksi" => $kodeTransaksi
                    ];

                    $_SESSION["keranjang"] = [];

                    header("Location: konfirmasi.php?id=" . $idTransaksi);
                    exit;

                } catch (Throwable $e) {
                    mysqli_rollback($conn);
                    $error = $e->getMessage();
                }
            }
        }
    }
}
?>
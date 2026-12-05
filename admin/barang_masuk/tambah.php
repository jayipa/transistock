<?php
session_start();
include "../../config/koneksi.php";
include "../notifikasi/fungsi.php";

// Proteksi halaman Admin
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$error = "";

// Ambil supplier aktif
$supplierQuery = mysqli_query(
    $conn,
    "SELECT id_supplier, nama_supplier
     FROM supplier
     WHERE status = 'AKTIF'
     ORDER BY nama_supplier ASC"
);

if (!$supplierQuery) {
    die("Gagal mengambil supplier: " . mysqli_error($conn));
}

// Ambil kategori aktif
$kategoriQuery = mysqli_query(
    $conn,
    "SELECT id_kategori, nama_kategori
     FROM kategori
     WHERE status = 'AKTIF'
     ORDER BY nama_kategori ASC"
);

if (!$kategoriQuery) {
    die("Gagal mengambil kategori: " . mysqli_error($conn));
}

// Ambil produk aktif
$barangQuery = mysqli_query(
    $conn,
    "SELECT id_barang, nama_barang, sku, stok_gudang
     FROM barang
     WHERE status = 'AKTIF'
     ORDER BY nama_barang ASC"
);

if (!$barangQuery) {
    die("Gagal mengambil barang: " . mysqli_error($conn));
}

// Proses penyimpanan barang masuk
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $id_supplier = filter_input(INPUT_POST, "id_supplier", FILTER_VALIDATE_INT);
    $catatan = trim($_POST["catatan"] ?? "");

    $jenis_barang = $_POST["jenis_barang"] ?? [];
    $id_barang_list = $_POST["id_barang"] ?? [];
    $nama_barang_list = $_POST["nama_barang"] ?? [];
    $sku_list = $_POST["sku"] ?? [];
    $kategori_list = $_POST["id_kategori"] ?? [];
    $harga_modal_list = $_POST["harga_modal"] ?? [];
    $harga_jual_list = $_POST["harga_jual"] ?? [];
    $jumlah_list = $_POST["jumlah"] ?? [];

    $jumlahItem = is_array($jenis_barang) ? count($jenis_barang) : 0;

    // Validasi dasar
    if (!$id_supplier || $id_supplier < 1) {

        $error = "Silakan pilih supplier.";

    } elseif ($jumlahItem < 1 || $jumlahItem > 100) {

        $error = "Jumlah produk dalam transaksi tidak valid.";

    } elseif (
        !is_array($id_barang_list) ||
        !is_array($nama_barang_list) ||
        !is_array($sku_list) ||
        !is_array($kategori_list) ||
        !is_array($harga_modal_list) ||
        !is_array($harga_jual_list) ||
        !is_array($jumlah_list) ||
        count($id_barang_list) !== $jumlahItem ||
        count($nama_barang_list) !== $jumlahItem ||
        count($sku_list) !== $jumlahItem ||
        count($kategori_list) !== $jumlahItem ||
        count($harga_modal_list) !== $jumlahItem ||
        count($harga_jual_list) !== $jumlahItem ||
        count($jumlah_list) !== $jumlahItem
    ) {

        $error = "Data produk tidak lengkap.";

    } else {

        // Pastikan supplier masih aktif
        $cekSupplier = mysqli_prepare(
            $conn,
            "SELECT id_supplier
             FROM supplier
             WHERE id_supplier = ?
               AND status = 'AKTIF'"
        );

        if (!$cekSupplier) {
            $error = "Gagal memeriksa supplier: " . mysqli_error($conn);
        } else {

            mysqli_stmt_bind_param($cekSupplier, "i", $id_supplier);
            mysqli_stmt_execute($cekSupplier);

            $supplierValid = mysqli_fetch_assoc(
                mysqli_stmt_get_result($cekSupplier)
            );

            mysqli_stmt_close($cekSupplier);

            if (!$supplierValid) {
                $error = "Supplier tidak ditemukan atau sudah nonaktif.";
            }
        }
    }

    $items = [];
    $skuDiperiksa = [];

    // Validasi setiap produk
    if ($error === "") {

        for ($i = 0; $i < $jumlahItem; $i++) {

            $jenis = $jenis_barang[$i] ?? "";

            $jumlah = filter_var(
                $jumlah_list[$i],
                FILTER_VALIDATE_INT
            );

            $harga_modal = filter_var(
                $harga_modal_list[$i],
                FILTER_VALIDATE_FLOAT
            );

            if (!$jumlah || $jumlah < 1 || $jumlah > 1000000000) {
                $error = "Jumlah barang harus berupa angka lebih dari 0.";
                break;
            }

            if (
                $harga_modal === false ||
                !is_finite((float)$harga_modal) ||
                $harga_modal < 0 ||
                $harga_modal > 9999999999.99
            ) {
                $error = "Harga modal tidak valid.";
                break;
            }

            if ($jenis === "lama") {

                $id_barang = filter_var(
                    $id_barang_list[$i],
                    FILTER_VALIDATE_INT
                );

                if (!$id_barang || $id_barang < 1) {
                    $error = "Silakan pilih produk yang sudah terdaftar.";
                    break;
                }

                if (in_array($id_barang, $skuDiperiksa, true)) {
                    $error = "Produk yang sama tidak boleh dimasukkan dua kali. Gabungkan jumlahnya.";
                    break;
                }

                $skuDiperiksa[] = $id_barang;

                $items[] = [
                    "jenis" => "lama",
                    "id_barang" => $id_barang,
                    "jumlah" => $jumlah,
                    "harga_modal" => $harga_modal
                ];

            } elseif ($jenis === "baru") {

                $nama = trim($nama_barang_list[$i] ?? "");
                $sku = trim($sku_list[$i] ?? "");

                $id_kategori = filter_var(
                    $kategori_list[$i],
                    FILTER_VALIDATE_INT
                );

                $harga_jual = filter_var(
                    $harga_jual_list[$i],
                    FILTER_VALIDATE_FLOAT
                );

                if ($nama === "" || mb_strlen($nama) > 100) {
                    $error = "Nama produk wajib diisi dan maksimal 100 karakter.";
                    break;
                }

                if ($sku === "" || mb_strlen($sku) > 50) {
                    $error = "SKU wajib diisi dan maksimal 50 karakter.";
                    break;
                }

                if (!preg_match('/^[A-Za-z0-9._-]+$/', $sku)) {
                    $error = "SKU hanya boleh berisi huruf, angka, titik, garis bawah, dan tanda hubung.";
                    break;
                }

                if (!$id_kategori || $id_kategori < 1) {
                    $error = "Kategori produk wajib dipilih.";
                    break;
                }

                if (
                    $harga_jual === false ||
                    !is_finite((float)$harga_jual) ||
                    $harga_jual < 0 ||
                    $harga_jual > 9999999999.99
                ) {
                    $error = "Harga jual tidak valid.";
                    break;
                }

                if (
                    in_array(
                        strtolower($sku),
                        array_map("strtolower", $skuDiperiksa),
                        true
                    )
                ) {
                    $error = "SKU produk tidak boleh sama dalam satu transaksi.";
                    break;
                }

                $skuDiperiksa[] = strtolower($sku);

                $items[] = [
                    "jenis" => "baru",
                    "nama" => $nama,
                    "sku" => $sku,
                    "id_kategori" => $id_kategori,
                    "harga_modal" => $harga_modal,
                    "harga_jual" => $harga_jual,
                    "jumlah" => $jumlah
                ];

            } else {

                $error = "Jenis produk tidak valid.";
                break;
            }
        }
    }

    // Validasi foto produk baru
    $fotoSementara = [];

    if ($error === "") {

        for ($i = 0; $i < $jumlahItem; $i++) {

            if (($jenis_barang[$i] ?? "") !== "baru") {
                $fotoSementara[$i] = null;
                continue;
            }

            $foto = $_FILES["foto"]["name"][$i] ?? "";

            if ($foto === "") {
                $fotoSementara[$i] = null;
                continue;
            }

            $ukuran = $_FILES["foto"]["size"][$i] ?? 0;
            $tmp = $_FILES["foto"]["tmp_name"][$i] ?? "";
            $uploadError = $_FILES["foto"]["error"][$i] ?? UPLOAD_ERR_NO_FILE;

            if ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
                $error = "Foto produk ke-" . ($i + 1) . " gagal diunggah.";
                break;
            }

            if ($ukuran > 10 * 1024 * 1024) {
                $error = "Ukuran foto maksimal 10 MB.";
                break;
            }

            $infoFoto = getimagesize($tmp);

            if ($infoFoto === false) {
                $error = "File foto harus berupa gambar yang valid.";
                break;
            }

            $mime = $infoFoto["mime"];

            $ekstensi = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($ekstensi[$mime])) {
                $error = "Format foto hanya boleh JPG, PNG, atau WEBP.";
                break;
            }

            $namaFile = bin2hex(random_bytes(16)) . "." . $ekstensi[$mime];

            $fotoSementara[$i] = [
                "tmp" => $tmp,
                "nama" => $namaFile
            ];
        }
    }

    // Proses database
    if ($error === "") {

        $fotoTersimpan = [];

        mysqli_begin_transaction($conn);

        try {

            $kode_masuk = "BM-" . date("YmdHis") . "-" .
                strtoupper(bin2hex(random_bytes(2)));

            $id_user = (int)$_SESSION["id_user"];

            // Periksa supplier kembali
            $cekSupplierTransaksi = mysqli_prepare(
                $conn,
                "SELECT id_supplier
                 FROM supplier
                 WHERE id_supplier = ?
                   AND status = 'AKTIF'
                 FOR UPDATE"
            );

            if (!$cekSupplierTransaksi) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $cekSupplierTransaksi,
                "i",
                $id_supplier
            );

            if (!mysqli_stmt_execute($cekSupplierTransaksi)) {
                throw new Exception(mysqli_stmt_error($cekSupplierTransaksi));
            }

            $supplierMasihAktif = mysqli_fetch_assoc(
                mysqli_stmt_get_result($cekSupplierTransaksi)
            );

            mysqli_stmt_close($cekSupplierTransaksi);

            if (!$supplierMasihAktif) {
                throw new Exception("Supplier sudah tidak aktif. Silakan pilih supplier lain.");
            }

            // Simpan header barang masuk
            $header = mysqli_prepare(
                $conn,
                "INSERT INTO barang_masuk
                (kode_masuk, id_supplier, id_user, catatan)
                VALUES (?, ?, ?, ?)"
            );

            if (!$header) {
                throw new Exception(mysqli_error($conn));
            }

            mysqli_stmt_bind_param(
                $header,
                "siis",
                $kode_masuk,
                $id_supplier,
                $id_user,
                $catatan
            );

            if (!mysqli_stmt_execute($header)) {
                throw new Exception(mysqli_stmt_error($header));
            }

            $id_masuk = mysqli_insert_id($conn);
            mysqli_stmt_close($header);

            // Simpan detail barang masuk
            // Kolom database tetap bernama harga_beli,
            // tetapi nilainya diambil dari input Harga Modal.
            $detail = mysqli_prepare(
                $conn,
                "INSERT INTO detail_barang_masuk
                (id_masuk, id_barang, jumlah, harga_beli)
                VALUES (?, ?, ?, ?)"
            );

            // Kunci produk saat diproses
            $cekBarang = mysqli_prepare(
                $conn,
                "SELECT id_barang, harga_modal, stok_gudang
                 FROM barang
                 WHERE id_barang = ? AND status = 'AKTIF'
                 FOR UPDATE"
            );

            // Periksa kategori
            $cekKategori = mysqli_prepare(
                $conn,
                "SELECT id_kategori
                 FROM kategori
                 WHERE id_kategori = ? AND status = 'AKTIF'"
            );

            // Buat produk baru
            $insertBarang = mysqli_prepare(
                $conn,
                "INSERT INTO barang
                (
                    nama_barang,
                    sku,
                    id_kategori,
                    harga_modal,
                    harga_jual,
                    foto,
                    status,
                    stok_gudang,
                    stok_kasir
                )
                VALUES (?, ?, ?, ?, ?, ?, 'AKTIF', 0, 0)"
            );

            // Perbarui stok gudang dan harga modal
            $updateBarang = mysqli_prepare(
                $conn,
                "UPDATE barang
                 SET stok_gudang = stok_gudang + ?,
                     harga_modal = ?
                 WHERE id_barang = ?"
            );

            // Catat riwayat stok
            $riwayat = mysqli_prepare(
                $conn,
                "INSERT INTO riwayat_stok
                (
                    id_barang,
                    id_user,
                    jenis,
                    lokasi,
                    jumlah,
                    stok_sebelum,
                    stok_sesudah,
                    referensi_tabel,
                    referensi_id,
                    keterangan
                )
                VALUES (?, ?, 'BARANG_MASUK', 'GUDANG', ?, ?, ?, 'barang_masuk', ?, ?)"
            );

            if (
                !$detail ||
                !$cekBarang ||
                !$cekKategori ||
                !$insertBarang ||
                !$updateBarang ||
                !$riwayat
            ) {
                throw new Exception(mysqli_error($conn));
            }

            // Hitung total barang untuk notifikasi Admin
            $totalJenisBarang = count($items);
            $totalUnitMasuk = 0;

            // Proses setiap produk
            foreach ($items as $i => $item) {
                                if ($item["jenis"] === "baru") {

                    $id_kategori = $item["id_kategori"];

                    mysqli_stmt_bind_param(
                        $cekKategori,
                        "i",
                        $id_kategori
                    );

                    if (!mysqli_stmt_execute($cekKategori)) {
                        throw new Exception(mysqli_stmt_error($cekKategori));
                    }

                    $kategoriValid = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($cekKategori)
                    );

                    if (!$kategoriValid) {
                        throw new Exception("Kategori produk tidak ditemukan atau sudah nonaktif.");
                    }

                    $fotoNama = null;

                    if (!empty($fotoSementara[$i])) {

                        // Lokasi folder foto produk
                        $folderFoto = dirname(__DIR__, 2) . "/uploads/barang/";

                        // Buat folder jika belum tersedia
                        if (!is_dir($folderFoto)) {
                            mkdir($folderFoto, 0777, true);
                        }

                        // Pastikan folder bisa digunakan
                        if (!is_dir($folderFoto) || !is_writable($folderFoto)) {
                            throw new Exception("Folder uploads/barang tidak tersedia atau tidak memiliki izin akses.");
                        }

                        // Nama file foto
                        $namaFile = basename($fotoSementara[$i]["nama"]);

                        // Lokasi tujuan foto
                        $tujuan = $folderFoto . $namaFile;

                        // Pindahkan foto yang diunggah
                        if (!move_uploaded_file(
                            $fotoSementara[$i]["tmp"],
                            $tujuan
                        )) {
                            throw new Exception(
                                "Gagal menyimpan foto produk. Periksa lokasi folder dan izin akses."
                            );
                        }

                        $fotoNama = $namaFile;
                        $fotoTersimpan[] = $tujuan;
                    }

                    $nama = $item["nama"];
                    $sku = $item["sku"];
                    $harga_modal = $item["harga_modal"];
                    $harga_jual = $item["harga_jual"];

                    mysqli_stmt_bind_param(
                        $insertBarang,
                        "ssidds",
                        $nama,
                        $sku,
                        $id_kategori,
                        $harga_modal,
                        $harga_jual,
                        $fotoNama
                    );

                    if (!mysqli_stmt_execute($insertBarang)) {
                        throw new Exception(mysqli_stmt_error($insertBarang));
                    }

                    $id_barang = mysqli_insert_id($conn);

                } else {

                    $id_barang = $item["id_barang"];

                    mysqli_stmt_bind_param(
                        $cekBarang,
                        "i",
                        $id_barang
                    );

                    if (!mysqli_stmt_execute($cekBarang)) {
                        throw new Exception(mysqli_stmt_error($cekBarang));
                    }

                    $barangLama = mysqli_fetch_assoc(
                        mysqli_stmt_get_result($cekBarang)
                    );

                    if (!$barangLama) {
                        throw new Exception("Produk yang dipilih tidak ditemukan atau sudah nonaktif.");
                    }
                }

                // Ambil stok sebelum penerimaan
                if ($item["jenis"] === "baru") {
                    $stokSebelum = 0;
                } else {
                    $stokSebelum = (int)$barangLama["stok_gudang"];
                }

                $jumlah = $item["jumlah"];
                $totalUnitMasuk += $jumlah;

                $stokSesudah = $stokSebelum + $jumlah;
                $hargaModalBaru = $item["harga_modal"];

                // Simpan detail penerimaan
                $hargaBeli = $item["harga_modal"];

                mysqli_stmt_bind_param(
                    $detail,
                    "iiid",
                    $id_masuk,
                    $id_barang,
                    $jumlah,
                    $hargaBeli
                );

                if (!mysqli_stmt_execute($detail)) {
                    throw new Exception(mysqli_stmt_error($detail));
                }

                // Perbarui stok gudang dan harga modal
                mysqli_stmt_bind_param(
                    $updateBarang,
                    "idi",
                    $jumlah,
                    $hargaModalBaru,
                    $id_barang
                );

                if (!mysqli_stmt_execute($updateBarang)) {
                    throw new Exception(mysqli_stmt_error($updateBarang));
                }

                // Simpan riwayat stok
                $keterangan = "Penerimaan barang dari supplier, kode " . $kode_masuk;

                mysqli_stmt_bind_param(
                    $riwayat,
                    "iiiiiis",
                    $id_barang,
                    $id_user,
                    $jumlah,
                    $stokSebelum,
                    $stokSesudah,
                    $id_masuk,
                    $keterangan
                );

                if (!mysqli_stmt_execute($riwayat)) {
                    throw new Exception(mysqli_stmt_error($riwayat));
                }

                // Perbarui notifikasi stok
                if (!perbaruiNotifikasiStok($conn, $id_barang)) {
                    throw new Exception("Gagal memperbarui notifikasi stok.");
                }
            }

            // Buat notifikasi aktivitas barang masuk untuk Admin
            $pesanNotifikasi = "Penerimaan barang dengan kode " . $kode_masuk .
                " berhasil dicatat. Total " . $totalJenisBarang .
                " jenis barang dengan jumlah " . $totalUnitMasuk . " unit.";

            if (!buatNotifikasiAdmin(
                $conn,
                "Barang Masuk Berhasil",
                $pesanNotifikasi,
                "BARANG_MASUK"
            )) {
                throw new Exception("Gagal membuat notifikasi barang masuk.");
            }

            mysqli_commit($conn);

            header("Location: index.php?pesan=berhasil_ditambahkan");
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($conn);

            foreach ($fotoTersimpan as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
            }

            $error = "Penerimaan barang gagal disimpan: " . $e->getMessage();

        } finally {

            if (isset($detail) && $detail) mysqli_stmt_close($detail);
            if (isset($cekBarang) && $cekBarang) mysqli_stmt_close($cekBarang);
            if (isset($cekKategori) && $cekKategori) mysqli_stmt_close($cekKategori);
            if (isset($insertBarang) && $insertBarang) mysqli_stmt_close($insertBarang);
            if (isset($updateBarang) && $updateBarang) mysqli_stmt_close($updateBarang);
            if (isset($riwayat) && $riwayat) mysqli_stmt_close($riwayat);

        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catat Barang Masuk | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <header class="page-header">
            <h1>Catat Barang Masuk</h1>

            <p>
                Daftarkan produk baru atau pilih produk yang sudah tersedia,
                kemudian catat jumlah penerimaannya.
            </p>
        </header>

        <?php if ($error !== ""): ?>
            <div class="notifikasi error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (mysqli_num_rows($supplierQuery) === 0): ?>

            <div class="notifikasi error">
                Belum ada supplier aktif.
                Silakan tambahkan atau aktifkan supplier melalui menu Supplier Admin.
            </div>

        <?php elseif (mysqli_num_rows($kategoriQuery) === 0): ?>

            <div class="notifikasi error">
                Belum ada kategori aktif. Tambahkan kategori terlebih dahulu.
                <a href="../kategori/tambah.php">Tambah Kategori</a>
            </div>

        <?php else: ?>

            <section class="card">

                <form method="POST" enctype="multipart/form-data">

                    <div class="form-group">
                        <label for="id_supplier">Supplier</label>

                        <select name="id_supplier" id="id_supplier" required>
                            <option value="">-- Pilih Supplier --</option>

                            <?php while ($supplier = mysqli_fetch_assoc($supplierQuery)): ?>
                                <option
                                    value="<?= (int)$supplier["id_supplier"] ?>"
                                    <?= (string)($_POST["id_supplier"] ?? "") === (string)$supplier["id_supplier"] ? "selected" : "" ?>
                                >
                                    <?= e($supplier["nama_supplier"]) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="catatan">Catatan Penerimaan</label>

                        <textarea
                            name="catatan"
                            id="catatan"
                            rows="3"
                            placeholder="Catatan tambahan (opsional)"
                        ><?= e($_POST["catatan"] ?? "") ?></textarea>
                    </div>

                    <hr>

                    <h2>Daftar Produk yang Diterima</h2>

                    <div id="daftar-produk">

                        <div class="produk-item card">

                            <h3>Produk 1</h3>

                            <div class="form-group">
                                <label>Jenis Produk</label>

                                <select name="jenis_barang[]" class="jenis-barang" required>
                                    <option value="baru">Produk Baru</option>
                                    <option value="lama">Produk Sudah Terdaftar</option>
                                </select>
                            </div>

                            <div class="produk-baru">

                                <div class="form-group">
                                    <label>Nama Produk</label>

                                    <input
                                        type="text"
                                        name="nama_barang[]"
                                        maxlength="100"
                                        placeholder="Nama produk baru"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>SKU</label>

                                    <input
                                        type="text"
                                        name="sku[]"
                                        maxlength="50"
                                        placeholder="Contoh: BRG001"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Kategori</label>

                                    <select name="id_kategori[]" required>
                                        <option value="">-- Pilih Kategori --</option>

                                        <?php
                                        mysqli_data_seek($kategoriQuery, 0);
                                        while ($kategori = mysqli_fetch_assoc($kategoriQuery)):
                                        ?>
                                            <option value="<?= (int)$kategori["id_kategori"] ?>">
                                                <?= e($kategori["nama_kategori"]) ?>
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>

                                <div class="form-group">
                                    <label>Harga Jual</label>

                                    <input
                                        type="number"
                                        name="harga_jual[]"
                                        min="0"
                                        step="0.01"
                                        placeholder="Harga jual"
                                        required
                                    >
                                </div>

                                <div class="form-group">
                                    <label>Foto Produk (Opsional)</label>

                                    <input
                                        type="file"
                                        name="foto[]"
                                        accept=".jpg,.jpeg,.png,.webp"
                                    >
                                </div>

                            </div>

                            <div class="produk-lama" hidden>

                                <div class="form-group">
                                    <label>Pilih Produk</label>

                                    <select name="id_barang[]">
                                        <option value="">-- Pilih Produk --</option>

                                        <?php
                                        mysqli_data_seek($barangQuery, 0);
                                        while ($barang = mysqli_fetch_assoc($barangQuery)):
                                        ?>
                                            <option value="<?= (int)$barang["id_barang"] ?>">
                                                <?= e($barang["nama_barang"]) ?>
                                                (<?= e($barang["sku"]) ?>)
                                            </option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>

                            </div>

                            <div class="form-group">
                                <label>Jumlah Diterima</label>

                                <input
                                    type="number"
                                    name="jumlah[]"
                                    min="1"
                                    step="1"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label>Harga Modal per Unit</label>

                                <input
                                    type="number"
                                    name="harga_modal[]"
                                    min="0"
                                    step="0.01"
                                    placeholder="Masukkan harga modal"
                                    required
                                >
                            </div>

                            <button type="button" class="hapus-produk btn btn-danger">
                                Hapus Produk Ini
                            </button>

                        </div>

                    </div>

                    <button type="button" id="tambah-produk" class="btn btn-secondary">
                        + Tambah Produk
                    </button>

                    <hr>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            Simpan Barang Masuk
                        </button>

                        <a href="index.php" class="btn btn-secondary">
                            Batal
                        </a>
                    </div>

                </form>

            </section>

        <?php endif; ?>

    </main>

    <script>
        const daftarProduk = document.getElementById("daftar-produk");
        const tombolTambah = document.getElementById("tambah-produk");

        function aturJenisProduk(item) {
            const jenis = item.querySelector(".jenis-barang").value;
            const bagianBaru = item.querySelector(".produk-baru");
            const bagianLama = item.querySelector(".produk-lama");

            bagianBaru.hidden = jenis !== "baru";
            bagianLama.hidden = jenis !== "lama";

            bagianBaru.querySelectorAll("input, select").forEach(input => {
                input.required = jenis === "baru" && input.type !== "file";
            });

            const selectLama = bagianLama.querySelector("select");
            selectLama.required = jenis === "lama";
        }

        function aturNomorProduk() {
            const semuaProduk = daftarProduk.querySelectorAll(".produk-item");

            semuaProduk.forEach((item, index) => {
                item.querySelector("h3").textContent = "Produk " + (index + 1);

                item.querySelector(".hapus-produk").disabled =
                    semuaProduk.length === 1;
            });
        }

        daftarProduk.addEventListener("change", function(event) {
            if (event.target.classList.contains("jenis-barang")) {
                aturJenisProduk(event.target.closest(".produk-item"));
            }
        });

        tombolTambah.addEventListener("click", function() {
            const itemPertama = daftarProduk.querySelector(".produk-item");
            const itemBaru = itemPertama.cloneNode(true);

            itemBaru.querySelectorAll("input").forEach(input => {
                input.value = "";
            });

            itemBaru.querySelectorAll("select").forEach(select => {
                select.selectedIndex = 0;
            });

            daftarProduk.appendChild(itemBaru);

            aturJenisProduk(itemBaru);
            aturNomorProduk();
        });

        daftarProduk.addEventListener("click", function(event) {
            if (event.target.classList.contains("hapus-produk")) {
                const item = event.target.closest(".produk-item");

                if (daftarProduk.querySelectorAll(".produk-item").length > 1) {
                    item.remove();
                    aturNomorProduk();
                }
            }
        });

        daftarProduk.querySelectorAll(".produk-item").forEach(item => {
            aturJenisProduk(item);
        });

        aturNomorProduk();
    </script>

</body>
</html>
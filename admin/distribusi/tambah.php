<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";
require_once "../notifikasi/fungsi.php";

$error = "";

// Ambil barang aktif yang memiliki stok gudang
$queryBarang = "
    SELECT id_barang, nama_barang, sku, stok_gudang
    FROM barang
    WHERE status = 'AKTIF'
      AND stok_gudang > 0
    ORDER BY nama_barang ASC
";
$resultBarang = mysqli_query($conn, $queryBarang);

if (!$resultBarang) {
    die("Gagal mengambil data barang: " . mysqli_error($conn));
}

$daftarBarang = [];
while ($row = mysqli_fetch_assoc($resultBarang)) {
    $daftarBarang[] = $row;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $catatan = trim($_POST['catatan'] ?? '');
    $idBarangList = $_POST['id_barang'] ?? [];
    $jumlahList = $_POST['jumlah'] ?? [];

    $items = [];

    if (!is_array($idBarangList) || !is_array($jumlahList)) {
        $error = "Data barang tidak valid.";
    } else {
        foreach ($idBarangList as $index => $idBarang) {
            $idBarang = (int) $idBarang;
            $jumlah = (int) ($jumlahList[$index] ?? 0);

            // Baris yang belum dipilih boleh dilewati
            if ($idBarang === 0 && $jumlah === 0) {
                continue;
            }

            if ($idBarang <= 0 || $jumlah <= 0) {
                $error = "Pilih barang dan isi jumlah distribusi dengan benar.";
                break;
            }

            // Gabungkan jika barang yang sama dipilih lebih dari sekali
            if (!isset($items[$idBarang])) {
                $items[$idBarang] = 0;
            }

            $items[$idBarang] += $jumlah;
        }
    }

    if ($error === "" && empty($items)) {
        $error = "Tambahkan minimal satu barang untuk didistribusikan.";
    }

    if ($error === "") {
        mysqli_begin_transaction($conn);

        try {
            // Buat kode distribusi
            $kodeDistribusi = "DST-" . date("YmdHis") . "-" . random_int(100, 999);
            $idUser = (int) $_SESSION['id_user'];

            $stmtHeader = mysqli_prepare(
                $conn,
                "INSERT INTO distribusi_stok
                (kode_distribusi, id_user, catatan)
                VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmtHeader,
                "sis",
                $kodeDistribusi,
                $idUser,
                $catatan
            );

            if (!mysqli_stmt_execute($stmtHeader)) {
                throw new Exception("Gagal menyimpan transaksi distribusi.");
            }

            $idDistribusi = mysqli_insert_id($conn);

            $stmtBarang = mysqli_prepare(
                $conn,
                "SELECT nama_barang, stok_gudang, stok_kasir
                 FROM barang
                 WHERE id_barang = ? AND status = 'AKTIF'
                 FOR UPDATE"
            );

            $stmtUpdate = mysqli_prepare(
                $conn,
                "UPDATE barang
                 SET stok_gudang = stok_gudang - ?,
                     stok_kasir = stok_kasir + ?
                 WHERE id_barang = ?
                   AND stok_gudang >= ?"
            );

            $stmtDetail = mysqli_prepare(
                $conn,
                "INSERT INTO detail_distribusi
                 (id_distribusi, id_barang, jumlah)
                 VALUES (?, ?, ?)"
            );

            $stmtRiwayat = mysqli_prepare(
                $conn,
                "INSERT INTO riwayat_stok
                 (id_barang, id_user, jenis, lokasi, jumlah,
                  stok_sebelum, stok_sesudah, referensi_tabel,
                  referensi_id, keterangan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );

            foreach ($items as $idBarang => $jumlah) {
                // Kunci dan baca stok terbaru
                mysqli_stmt_bind_param($stmtBarang, "i", $idBarang);
                mysqli_stmt_execute($stmtBarang);
                $resultStok = mysqli_stmt_get_result($stmtBarang);
                $barang = mysqli_fetch_assoc($resultStok);

                if (!$barang) {
                    throw new Exception("Barang tidak ditemukan atau sudah nonaktif.");
                }

                $stokGudangSebelum = (int) $barang['stok_gudang'];
                $stokKasirSebelum = (int) $barang['stok_kasir'];

                if ($jumlah > $stokGudangSebelum) {
                    throw new Exception(
                        "Stok gudang {$barang['nama_barang']} tidak mencukupi."
                    );
                }

                $stokGudangSesudah = $stokGudangSebelum - $jumlah;
                $stokKasirSesudah = $stokKasirSebelum + $jumlah;

                // Perbarui stok gudang dan kasir
                mysqli_stmt_bind_param(
                    $stmtUpdate,
                    "iiii",
                    $jumlah,
                    $jumlah,
                    $idBarang,
                    $jumlah
                );

                if (
                    !mysqli_stmt_execute($stmtUpdate) ||
                    mysqli_stmt_affected_rows($stmtUpdate) !== 1
                ) {
                    throw new Exception("Gagal memperbarui stok barang.");
                }
                                // Simpan detail distribusi
                mysqli_stmt_bind_param(
                    $stmtDetail,
                    "iii",
                    $idDistribusi,
                    $idBarang,
                    $jumlah
                );

                if (!mysqli_stmt_execute($stmtDetail)) {
                    throw new Exception("Gagal menyimpan detail distribusi.");
                }

                // Catat pengurangan stok gudang
                $jenis = "DISTRIBUSI";
                $lokasiGudang = "GUDANG";
                $referensiTabel = "distribusi_stok";
                $keteranganGudang = "Distribusi ke stok kasir";

                mysqli_stmt_bind_param(
                    $stmtRiwayat,
                    "iissiiisis",
                    $idBarang,
                    $idUser,
                    $jenis,
                    $lokasiGudang,
                    $jumlah,
                    $stokGudangSebelum,
                    $stokGudangSesudah,
                    $referensiTabel,
                    $idDistribusi,
                    $keteranganGudang
                );

                if (!mysqli_stmt_execute($stmtRiwayat)) {
                    throw new Exception("Gagal mencatat riwayat stok gudang.");
                }

                // Catat penambahan stok kasir
                $lokasiKasir = "KASIR";
                $keteranganKasir = "Penerimaan distribusi dari gudang";

                mysqli_stmt_bind_param(
                    $stmtRiwayat,
                    "iissiiisis",
                    $idBarang,
                    $idUser,
                    $jenis,
                    $lokasiKasir,
                    $jumlah,
                    $stokKasirSebelum,
                    $stokKasirSesudah,
                    $referensiTabel,
                    $idDistribusi,
                    $keteranganKasir
                );

                if (!mysqli_stmt_execute($stmtRiwayat)) {
                    throw new Exception("Gagal mencatat riwayat stok kasir.");
                }

                // Perbarui notifikasi stok Admin berdasarkan stok gudang terbaru
                if (!perbaruiNotifikasiStok($conn, $idBarang)) {
                    throw new Exception("Gagal memperbarui notifikasi stok.");
                }
            }

            // Buat notifikasi aktivitas distribusi untuk Admin
            $totalJenisBarang = count($items);
            $totalUnitDistribusi = array_sum($items);

            $pesanNotifikasi = "Distribusi dengan kode " . $kodeDistribusi .
                " berhasil dilakukan. Sebanyak " . $totalJenisBarang .
                " jenis barang dengan total " . $totalUnitDistribusi .
                " unit telah dipindahkan dari gudang ke kasir.";

            if (!buatNotifikasiAdmin(
                $conn,
                "Distribusi Stok Berhasil",
                $pesanNotifikasi,
                "DISTRIBUSI"
            )) {
                throw new Exception("Gagal membuat notifikasi distribusi stok.");
            }

            mysqli_commit($conn);

            header("Location: index.php?pesan=distribusi_berhasil");
            exit;

        } catch (Throwable $e) {
            mysqli_rollback($conn);
            $error = $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distribusikan Stok | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Distribusikan Stok</h1>
            <p>Pindahkan stok barang dari gudang ke kasir.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">Kembali</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="" class="form-container">

        <section class="content-card">
            <h2>Informasi Distribusi</h2>

            <div class="form-group">
                <label>Admin</label>
                <input
                    type="text"
                    value="<?= htmlspecialchars($_SESSION['nama']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label for="catatan">Catatan</label>
                <textarea
                    name="catatan"
                    id="catatan"
                    rows="3"
                    placeholder="Catatan distribusi (opsional)"
                ></textarea>
            </div>
        </section>

        <section class="content-card">
            <div class="section-header">
                <h2>Daftar Barang</h2>

                <button
                    type="button"
                    class="btn btn-secondary"
                    id="tambahBaris"
                >
                    + Tambah Barang
                </button>
            </div>

            <div id="daftarBarang">

                <div class="product-row">
                    <div class="form-group">
                        <label>Barang</label>

                        <select name="id_barang[]" required>
                            <option value="">Pilih Barang</option>

                            <?php foreach ($daftarBarang as $barang): ?>
                                <option value="<?= (int) $barang['id_barang'] ?>">
                                    <?= htmlspecialchars($barang['nama_barang']) ?>
                                    (<?= htmlspecialchars($barang['sku']) ?>)
                                    - Stok: <?= (int) $barang['stok_gudang'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Distribusi</label>

                        <input
                            type="number"
                            name="jumlah[]"
                            min="1"
                            placeholder="Masukkan jumlah"
                            required
                        >
                    </div>

                    <button
                        type="button"
                        class="btn btn-danger hapus-baris"
                    >
                        Hapus
                    </button>
                </div>

            </div>
        </section>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">
                Simpan Distribusi
            </button>

            <a href="index.php" class="btn btn-secondary">
                Batal
            </a>
        </div>

    </form>

</div>

<script>
const daftarBarang = document.getElementById('daftarBarang');
const tombolTambah = document.getElementById('tambahBaris');

tombolTambah.addEventListener('click', function () {
    const barisPertama = daftarBarang.querySelector('.product-row');
    const barisBaru = barisPertama.cloneNode(true);

    barisBaru.querySelector('select').value = '';
    barisBaru.querySelector('input').value = '';

    daftarBarang.appendChild(barisBaru);
});

daftarBarang.addEventListener('click', function (event) {
    if (event.target.classList.contains('hapus-baris')) {
        const semuaBaris = daftarBarang.querySelectorAll('.product-row');

        if (semuaBaris.length > 1) {
            event.target.closest('.product-row').remove();
        }
    }
});
</script>

</body>
</html>
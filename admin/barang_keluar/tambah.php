
<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";
require_once "../notifikasi/fungsi.php";

$error = "";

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
    $alasan = trim($_POST['alasan'] ?? '');
    $keterangan = trim($_POST['keterangan'] ?? '');

    $alasanValid = ['RUSAK', 'KEDALUWARSA', 'HILANG', 'LAINNYA'];

    $idBarangList = $_POST['id_barang'] ?? [];
    $jumlahList = $_POST['jumlah'] ?? [];

    $items = [];

    if (!in_array($alasan, $alasanValid, true)) {
        $error = "Pilih alasan pengeluaran barang.";
    } elseif (!is_array($idBarangList) || !is_array($jumlahList)) {
        $error = "Data barang tidak valid.";
    } else {
        foreach ($idBarangList as $index => $idBarang) {
            $idBarang = (int) $idBarang;
            $jumlah = (int) ($jumlahList[$index] ?? 0);

            if ($idBarang === 0 && $jumlah === 0) {
                continue;
            }

            if ($idBarang <= 0 || $jumlah <= 0) {
                $error = "Pilih barang dan isi jumlah dengan benar.";
                break;
            }

            if (!isset($items[$idBarang])) {
                $items[$idBarang] = 0;
            }

            $items[$idBarang] += $jumlah;
        }
    }

    if ($error === "" && empty($items)) {
        $error = "Tambahkan minimal satu barang.";
    }

    if ($error === "") {
        mysqli_begin_transaction($conn);

        try {
            $idUser = (int) $_SESSION['id_user'];

            $kodeKeluar = "BKL-" . date("YmdHis") . "-" . random_int(100, 999);

            $alasanTeks = $alasan;

            if ($alasan === 'LAINNYA' && $keterangan === '') {
                throw new Exception("Jelaskan alasan pengeluaran lainnya.");
            }

            $alasanLengkap = $alasanTeks;

            if ($keterangan !== '') {
                $alasanLengkap .= " - " . $keterangan;
            }

            // Simpan header barang keluar.
            // Lokasi selalu GUDANG.
            $stmtHeader = mysqli_prepare(
                $conn,
                "INSERT INTO barang_keluar
                (kode_keluar, id_user, lokasi_stok, alasan)
                VALUES (?, ?, 'GUDANG', ?)"
            );

            mysqli_stmt_bind_param(
                $stmtHeader,
                "sis",
                $kodeKeluar,
                $idUser,
                $alasanLengkap
            );

            if (!mysqli_stmt_execute($stmtHeader)) {
                throw new Exception("Gagal menyimpan transaksi barang keluar.");
            }

            $idKeluar = mysqli_insert_id($conn);

            $stmtBarang = mysqli_prepare(
                $conn,
                "SELECT nama_barang, stok_gudang
                 FROM barang
                 WHERE id_barang = ?
                   AND status = 'AKTIF'
                 FOR UPDATE"
            );

            $stmtUpdate = mysqli_prepare(
                $conn,
                "UPDATE barang
                 SET stok_gudang = stok_gudang - ?
                 WHERE id_barang = ?
                   AND stok_gudang >= ?"
            );

            $stmtDetail = mysqli_prepare(
                $conn,
                "INSERT INTO detail_barang_keluar
                (id_keluar, id_barang, jumlah)
                VALUES (?, ?, ?)"
            );

            $stmtRiwayat = mysqli_prepare(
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
                VALUES (?, ?, 'BARANG_KELUAR', 'GUDANG', ?, ?, ?, 'barang_keluar', ?, ?)"
            );

            foreach ($items as $idBarang => $jumlah) {
                mysqli_stmt_bind_param($stmtBarang, "i", $idBarang);
                mysqli_stmt_execute($stmtBarang);

                $resultStok = mysqli_stmt_get_result($stmtBarang);
                $barang = mysqli_fetch_assoc($resultStok);

                if (!$barang) {
                    throw new Exception("Barang tidak ditemukan atau sudah nonaktif.");
                }

                $stokSebelum = (int) $barang['stok_gudang'];

                if ($jumlah > $stokSebelum) {
                    throw new Exception(
                        "Stok gudang {$barang['nama_barang']} tidak mencukupi."
                    );
                }

                $stokSesudah = $stokSebelum - $jumlah;

                // Kurangi stok gudang saja.
                mysqli_stmt_bind_param(
                    $stmtUpdate,
                    "iii",
                    $jumlah,
                    $idBarang,
                    $jumlah
                );

                if (
                    !mysqli_stmt_execute($stmtUpdate) ||
                    mysqli_stmt_affected_rows($stmtUpdate) !== 1
                ) {
                    throw new Exception("Gagal memperbarui stok gudang.");
                }

                // Simpan detail pengeluaran.
                mysqli_stmt_bind_param(
                    $stmtDetail,
                    "iii",
                    $idKeluar,
                    $idBarang,
                    $jumlah
                );

                if (!mysqli_stmt_execute($stmtDetail)) {
                    throw new Exception("Gagal menyimpan detail barang keluar.");
                }

                // Catat riwayat stok gudang.
                mysqli_stmt_bind_param(
                    $stmtRiwayat,
                    "iiiiiis",
                    $idBarang,
                    $idUser,
                    $jumlah,
                    $stokSebelum,
                    $stokSesudah,
                    $idKeluar,
                    $keterangan
                );

                if (!mysqli_stmt_execute($stmtRiwayat)) {
                    throw new Exception("Gagal mencatat riwayat stok.");
                }

                // Perbarui notifikasi stok Admin.
                if (!perbaruiNotifikasiStok($conn, $idBarang)) {
                    throw new Exception("Gagal memperbarui notifikasi stok.");
                }
            }

            mysqli_commit($conn);

            header("Location: index.php?pesan=barang_keluar_berhasil");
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
    <title>Catat Barang Keluar | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Catat Barang Keluar</h1>
            <p>Catat barang rusak, kedaluwarsa, hilang, atau pengeluaran lainnya dari gudang.</p>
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
            <h2>Informasi Pengeluaran</h2>

            <div class="form-group">
                <label>Lokasi Stok</label>
                <input type="text" value="Gudang" readonly>
            </div>

            <div class="form-group">
                <label>Admin</label>
                <input
                    type="text"
                    value="<?= htmlspecialchars($_SESSION['nama']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label for="alasan">Alasan Pengeluaran</label>

                <select name="alasan" id="alasan" required>
                    <option value="">Pilih Alasan</option>
                    <option value="RUSAK">Barang Rusak</option>
                    <option value="KEDALUWARSA">Barang Kedaluwarsa</option>
                    <option value="HILANG">Barang Hilang</option>
                    <option value="LAINNYA">Lainnya</option>
                </select>
            </div>

            <div class="form-group">
                <label for="keterangan">Keterangan Tambahan</label>

                <textarea
                    name="keterangan"
                    id="keterangan"
                    rows="3"
                    placeholder="Jelaskan kondisi atau alasan tambahan (opsional)"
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
                                    - Stok Gudang: <?= (int) $barang['stok_gudang'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Jumlah Keluar</label>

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
                Simpan Barang Keluar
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

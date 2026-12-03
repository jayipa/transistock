
<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";

$id_keluar = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_keluar <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil informasi transaksi barang keluar
$queryHeader = "
    SELECT
        bk.id_keluar,
        bk.kode_keluar,
        bk.tanggal_keluar,
        bk.lokasi_stok,
        bk.alasan,
        u.nama AS nama_admin
    FROM barang_keluar bk
    JOIN users u ON bk.id_user = u.id_user
    WHERE bk.id_keluar = ?
      AND bk.lokasi_stok = 'GUDANG'
";

$stmtHeader = mysqli_prepare($conn, $queryHeader);
mysqli_stmt_bind_param($stmtHeader, "i", $id_keluar);
mysqli_stmt_execute($stmtHeader);

$resultHeader = mysqli_stmt_get_result($stmtHeader);
$transaksi = mysqli_fetch_assoc($resultHeader);

if (!$transaksi) {
    header("Location: index.php");
    exit;
}

// Ambil rincian barang yang dikeluarkan
$queryDetail = "
    SELECT
        b.nama_barang,
        b.sku,
        k.nama_kategori,
        dbk.jumlah
    FROM detail_barang_keluar dbk
    JOIN barang b ON dbk.id_barang = b.id_barang
    JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE dbk.id_keluar = ?
    ORDER BY dbk.id_detail_keluar ASC
";

$stmtDetail = mysqli_prepare($conn, $queryDetail);
mysqli_stmt_bind_param($stmtDetail, "i", $id_keluar);
mysqli_stmt_execute($stmtDetail);

$resultDetail = mysqli_stmt_get_result($stmtDetail);

$totalUnit = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Barang Keluar | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Detail Barang Keluar</h1>
            <p>Informasi lengkap pengeluaran stok dari gudang.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <section class="content-card">
        <h2>Informasi Transaksi</h2>

        <table class="detail-info-table">
            <tr>
                <th>Kode Pengeluaran</th>
                <td>
                    <?= htmlspecialchars($transaksi['kode_keluar']) ?>
                </td>
            </tr>

            <tr>
                <th>Tanggal Pengeluaran</th>
                <td>
                    <?= date('d-m-Y H:i', strtotime($transaksi['tanggal_keluar'])) ?>
                </td>
            </tr>

            <tr>
                <th>Lokasi Stok</th>
                <td>Gudang</td>
            </tr>

            <tr>
                <th>Alasan Pengeluaran</th>
                <td>
                    <?= htmlspecialchars($transaksi['alasan']) ?>
                </td>
            </tr>

            <tr>
                <th>Admin</th>
                <td>
                    <?= htmlspecialchars($transaksi['nama_admin']) ?>
                </td>
            </tr>
        </table>
    </section>

    <section class="content-card">
        <h2>Rincian Barang yang Dikeluarkan</h2>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Barang</th>
                        <th>SKU</th>
                        <th>Kategori</th>
                        <th>Jumlah Keluar</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($resultDetail) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($barang = mysqli_fetch_assoc($resultDetail)): ?>
                            <?php $totalUnit += (int) $barang['jumlah']; ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($barang['nama_barang']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($barang['sku']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($barang['nama_kategori']) ?>
                                </td>

                                <td>
                                    <?= number_format($barang['jumlah'], 0, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                        <tr>
                            <th colspan="4">Total Barang Keluar</th>
                            <th>
                                <?= number_format($totalUnit, 0, ',', '.') ?>
                            </th>
                        </tr>

                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                Belum ada rincian barang pada transaksi ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</div>


<script src="../../assets/js/card-tables.js"></script>
</body>
</html>

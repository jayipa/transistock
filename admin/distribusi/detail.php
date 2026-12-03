
<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";

$id_distribusi = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_distribusi <= 0) {
    header("Location: index.php");
    exit;
}

$queryHeader = "
    SELECT
        ds.id_distribusi,
        ds.kode_distribusi,
        ds.tanggal_distribusi,
        ds.catatan,
        u.nama AS nama_admin
    FROM distribusi_stok ds
    JOIN users u ON ds.id_user = u.id_user
    WHERE ds.id_distribusi = ?
";

$stmtHeader = mysqli_prepare($conn, $queryHeader);
mysqli_stmt_bind_param($stmtHeader, "i", $id_distribusi);
mysqli_stmt_execute($stmtHeader);

$resultHeader = mysqli_stmt_get_result($stmtHeader);
$distribusi = mysqli_fetch_assoc($resultHeader);

if (!$distribusi) {
    header("Location: index.php");
    exit;
}

$queryDetail = "
    SELECT
        b.nama_barang,
        b.sku,
        k.nama_kategori,
        dd.jumlah
    FROM detail_distribusi dd
    JOIN barang b ON dd.id_barang = b.id_barang
    JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE dd.id_distribusi = ?
    ORDER BY dd.id_detail_distribusi ASC
";

$stmtDetail = mysqli_prepare($conn, $queryDetail);
mysqli_stmt_bind_param($stmtDetail, "i", $id_distribusi);
mysqli_stmt_execute($stmtDetail);

$resultDetail = mysqli_stmt_get_result($stmtDetail);

$totalUnit = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Distribusi | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Detail Distribusi Stok</h1>
            <p>Informasi lengkap pemindahan stok dari gudang ke kasir.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">Kembali</a>
    </div>

    <section class="content-card">
        <h2>Informasi Transaksi</h2>

        <table class="detail-info-table">
            <tr>
                <th>Kode Distribusi</th>
                <td><?= htmlspecialchars($distribusi['kode_distribusi']) ?></td>
            </tr>
            <tr>
                <th>Tanggal Distribusi</th>
                <td><?= date('d-m-Y H:i', strtotime($distribusi['tanggal_distribusi'])) ?></td>
            </tr>
            <tr>
                <th>Admin</th>
                <td><?= htmlspecialchars($distribusi['nama_admin']) ?></td>
            </tr>
            <tr>
                <th>Catatan</th>
                <td>
                    <?= $distribusi['catatan']
                        ? nl2br(htmlspecialchars($distribusi['catatan']))
                        : '-' ?>
                </td>
            </tr>
        </table>
    </section>

    <section class="content-card">
        <h2>Barang yang Didistribusikan</h2>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Barang</th>
                        <th>SKU</th>
                        <th>Kategori</th>
                        <th>Jumlah Distribusi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($resultDetail) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($barang = mysqli_fetch_assoc($resultDetail)): ?>
                            <?php $totalUnit += (int) $barang['jumlah']; ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($barang['nama_barang']) ?></td>
                                <td><?= htmlspecialchars($barang['sku']) ?></td>
                                <td><?= htmlspecialchars($barang['nama_kategori']) ?></td>
                                <td><?= number_format($barang['jumlah'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endwhile; ?>

                        <tr>
                            <th colspan="4">Total Unit</th>
                            <th><?= number_format($totalUnit, 0, ',', '.') ?></th>
                        </tr>

                    <?php else: ?>
                        <tr>
                            <td colspan="5">Belum ada rincian barang.</td>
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

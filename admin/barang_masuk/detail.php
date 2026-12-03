
<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";

// Ambil ID transaksi dari URL
$id_masuk = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($id_masuk <= 0) {
    header("Location: index.php");
    exit;
}

// Ambil informasi transaksi
$queryHeader = "
    SELECT
        bm.id_masuk,
        bm.kode_masuk,
        bm.tanggal_masuk,
        bm.catatan,
        s.nama_supplier,
        u.nama AS nama_admin
    FROM barang_masuk bm
    JOIN supplier s ON bm.id_supplier = s.id_supplier
    JOIN users u ON bm.id_user = u.id_user
    WHERE bm.id_masuk = ?
";

$stmtHeader = mysqli_prepare($conn, $queryHeader);
mysqli_stmt_bind_param($stmtHeader, "i", $id_masuk);
mysqli_stmt_execute($stmtHeader);

$resultHeader = mysqli_stmt_get_result($stmtHeader);
$transaksi = mysqli_fetch_assoc($resultHeader);

if (!$transaksi) {
    header("Location: index.php");
    exit;
}

// Ambil rincian barang
$queryDetail = "
    SELECT
        b.nama_barang,
        b.sku,
        k.nama_kategori,
        dbm.jumlah,
        dbm.harga_beli,
        (dbm.jumlah * dbm.harga_beli) AS subtotal
    FROM detail_barang_masuk dbm
    JOIN barang b ON dbm.id_barang = b.id_barang
    JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE dbm.id_masuk = ?
    ORDER BY dbm.id_detail_masuk ASC
";

$stmtDetail = mysqli_prepare($conn, $queryDetail);
mysqli_stmt_bind_param($stmtDetail, "i", $id_masuk);
mysqli_stmt_execute($stmtDetail);

$resultDetail = mysqli_stmt_get_result($stmtDetail);

$totalBarang = 0;
$totalUnit = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Barang Masuk | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Detail Barang Masuk</h1>
            <p>Informasi lengkap transaksi penerimaan barang.</p>
        </div>

        <a href="index.php" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <section class="content-card">
        <h2>Informasi Transaksi</h2>

        <table class="detail-info-table">
            <tr>
                <th>Kode Barang Masuk</th>
                <td><?= htmlspecialchars($transaksi['kode_masuk']) ?></td>
            </tr>
            <tr>
                <th>Tanggal Masuk</th>
                <td><?= date('d-m-Y H:i', strtotime($transaksi['tanggal_masuk'])) ?></td>
            </tr>
            <tr>
                <th>Supplier</th>
                <td><?= htmlspecialchars($transaksi['nama_supplier']) ?></td>
            </tr>
            <tr>
                <th>Admin</th>
                <td><?= htmlspecialchars($transaksi['nama_admin']) ?></td>
            </tr>
            <tr>
                <th>Catatan</th>
                <td>
                    <?= $transaksi['catatan']
                        ? nl2br(htmlspecialchars($transaksi['catatan']))
                        : '-' ?>
                </td>
            </tr>
        </table>
    </section>

    <section class="content-card">
        <h2>Rincian Barang</h2>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Barang</th>
                        <th>SKU</th>
                        <th>Kategori</th>
                        <th>Jumlah</th>
                        <th>Harga Beli</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($resultDetail) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($barang = mysqli_fetch_assoc($resultDetail)): ?>
                            <?php
                            $totalUnit += (int) $barang['jumlah'];
                            $totalBarang += (float) $barang['subtotal'];
                            ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($barang['nama_barang']) ?></td>
                                <td><?= htmlspecialchars($barang['sku']) ?></td>
                                <td><?= htmlspecialchars($barang['nama_kategori']) ?></td>
                                <td><?= number_format($barang['jumlah'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($barang['harga_beli'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format($barang['subtotal'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endwhile; ?>

                        <tr>
                            <th colspan="4">Total</th>
                            <th><?= number_format($totalUnit, 0, ',', '.') ?></th>
                            <th>-</th>
                            <th>Rp <?= number_format($totalBarang, 0, ',', '.') ?></th>
                        </tr>

                    <?php else: ?>
                        <tr>
                            <td colspan="7">Belum ada rincian barang pada transaksi ini.</td>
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

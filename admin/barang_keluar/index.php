
<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";

$query = "
    SELECT
        bk.id_keluar,
        bk.kode_keluar,
        bk.tanggal_keluar,
        bk.alasan,
        u.nama AS nama_admin,
        COUNT(dbk.id_detail_keluar) AS jumlah_jenis_barang,
        COALESCE(SUM(dbk.jumlah), 0) AS total_unit
    FROM barang_keluar bk
    JOIN users u ON bk.id_user = u.id_user
    LEFT JOIN detail_barang_keluar dbk
        ON bk.id_keluar = dbk.id_keluar
    WHERE bk.lokasi_stok = 'GUDANG'
    GROUP BY
        bk.id_keluar,
        bk.kode_keluar,
        bk.tanggal_keluar,
        bk.alasan,
        u.nama
    ORDER BY bk.tanggal_keluar DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data barang keluar: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Keluar | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Barang Keluar</h1>
            <p>Catat pengeluaran barang dari stok gudang.</p>
        </div>

        <a href="tambah.php" class="btn btn-primary">
            + Catat Barang Keluar
        </a>
    </div>

    <section class="content-card">

        <div class="section-header">
            <h2>Riwayat Barang Keluar</h2>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Pengeluaran</th>
                        <th>Tanggal</th>
                        <th>Jenis Barang</th>
                        <th>Total Unit</th>
                        <th>Alasan</th>
                        <th>Admin</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($data = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <?= htmlspecialchars($data['kode_keluar']) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($data['tanggal_keluar'])) ?>
                                </td>

                                <td>
                                    <?= number_format($data['jumlah_jenis_barang'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= number_format($data['total_unit'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['alasan'] ?: '-') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['nama_admin']) ?>
                                </td>

                                <td>
                                    <a
                                        href="detail.php?id=<?= (int) $data['id_keluar'] ?>"
                                        class="btn btn-secondary"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                Belum ada transaksi barang keluar.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </section>
     <div style="margin-top: 25px;">
    <a href="../dashboard.php" class="btn-back-dashboard">
        Kembali ke Dashboard
    </a>

</div>


<script src="../../assets/js/card-tables.js"></script>
</body>
</html>


<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";

// Ambil daftar transaksi distribusi
$query = "
    SELECT
        ds.id_distribusi,
        ds.kode_distribusi,
        ds.tanggal_distribusi,
        ds.catatan,
        u.nama AS nama_admin,
        COUNT(dd.id_detail_distribusi) AS jumlah_jenis_barang,
        COALESCE(SUM(dd.jumlah), 0) AS total_unit
    FROM distribusi_stok ds
    JOIN users u ON ds.id_user = u.id_user
    LEFT JOIN detail_distribusi dd
        ON ds.id_distribusi = dd.id_distribusi
    GROUP BY
        ds.id_distribusi,
        ds.kode_distribusi,
        ds.tanggal_distribusi,
        ds.catatan,
        u.nama
    ORDER BY ds.tanggal_distribusi DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data distribusi: " . mysqli_error($conn));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distribusi Stok | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Distribusi Stok</h1>
            <p>Kelola pemindahan stok dari gudang ke kasir.</p>
        </div>

        <a href="tambah.php" class="btn btn-primary">
            + Distribusikan Stok
        </a>
    </div>

    <section class="content-card">

        <div class="section-header">
            <h2>Riwayat Distribusi</h2>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Distribusi</th>
                        <th>Tanggal</th>
                        <th>Jumlah Jenis Barang</th>
                        <th>Total Unit</th>
                        <th>Admin</th>
                        <th>Catatan</th>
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
                                    <?= htmlspecialchars($data['kode_distribusi']) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($data['tanggal_distribusi'])) ?>
                                </td>

                                <td>
                                    <?= number_format($data['jumlah_jenis_barang'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= number_format($data['total_unit'], 0, ',', '.') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['nama_admin']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($data['catatan'] ?: '-') ?>
                                </td>

                                <td>
                                    <a
                                        href="detail.php?id=<?= (int) $data['id_distribusi'] ?>"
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
                                Belum ada transaksi distribusi stok.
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

</div>


<script src="../../assets/js/card-tables.js"></script>
</body>
</html>

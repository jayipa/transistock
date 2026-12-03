
<?php
session_start();
include "../../config/koneksi.php";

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

$pesan = $_GET["pesan"] ?? "";

$query = mysqli_query(
    $conn,
    "SELECT
        s.id_supplier,
        s.nama_supplier,
        s.alamat,
        s.no_telp,
        s.email,
        s.status,
        s.created_at,
        COUNT(DISTINCT dbm.id_barang) AS total_barang,
        COUNT(DISTINCT bm.id_masuk) AS total_transaksi
     FROM supplier s
     LEFT JOIN barang_masuk bm ON s.id_supplier = bm.id_supplier
     LEFT JOIN detail_barang_masuk dbm ON bm.id_masuk = dbm.id_masuk
     GROUP BY
        s.id_supplier, s.nama_supplier, s.alamat,
        s.no_telp, s.email, s.status, s.created_at
     ORDER BY s.id_supplier DESC"
);

if (!$query) {
    die("Gagal mengambil data supplier: " . mysqli_error($conn));
}

$notifikasi = [
    "berhasil_ditambahkan" => "Supplier berhasil ditambahkan.",
    "berhasil_diubah" => "Data supplier berhasil diperbarui.",
    "berhasil_dihapus" => "Supplier berhasil dihapus.",
    "berhasil_dinonaktifkan" => "Supplier berhasil dinonaktifkan.",
    "berhasil_diaktifkan" => "Supplier berhasil diaktifkan.",
    "gagal_dihapus" => "Supplier gagal dihapus.",
    "data_tidak_ditemukan" => "Supplier tidak ditemukan.",
    "id_tidak_valid" => "ID supplier tidak valid.",
    "supplier_digunakan" => "Supplier memiliki riwayat penerimaan barang sehingga tidak dapat dihapus permanen."
];

$pesanTampil = $notifikasi[$pesan] ?? "";

$pesanError = in_array($pesan, [
    "gagal_dihapus",
    "data_tidak_ditemukan",
    "id_tidak_valid",
    "supplier_digunakan"
], true);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Supplier | TransiStock</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

<main class="main-content">

    <header class="page-header">
        <h1>Manajemen Supplier</h1>
        <p>Kelola data pemasok barang TransiStock.</p>
    </header>

    <?php if ($pesanTampil !== ""): ?>
        <div class="notifikasi <?= $pesanError ? 'error' : 'sukses' ?>">
            <?= e($pesanTampil) ?>
        </div>
    <?php endif; ?>

    <div class="page-actions">
        <a href="tambah.php" class="btn btn-primary">
            + Tambah Supplier
        </a>
    </div>

    <br>

    <section class="card">
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Supplier</th>
                        <th>Alamat</th>
                        <th>No. Telepon</th>
                        <th>Email</th>
                        <th>Jumlah Produk</th>
                        <th>Transaksi Masuk</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (mysqli_num_rows($query) > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($data = mysqli_fetch_assoc($query)): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($data["nama_supplier"]) ?></td>
                            <td><?= e($data["alamat"] ?: "-") ?></td>
                            <td><?= e($data["no_telp"] ?: "-") ?></td>
                            <td><?= e($data["email"] ?: "-") ?></td>

                            <td>
                                <?= number_format((int)$data["total_barang"], 0, ",", ".") ?>
                                produk
                            </td>

                            <td>
                                <?= number_format((int)$data["total_transaksi"], 0, ",", ".") ?>
                                transaksi
                            </td>

                            <td>
                                <?php if ($data["status"] === "AKTIF"): ?>
                                    <span class="status aktif">AKTIF</span>
                                <?php else: ?>
                                    <span class="status nonaktif">NONAKTIF</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="table-actions">

                                    <a
                                        href="edit.php?id=<?= (int)$data["id_supplier"] ?>"
                                        class="btn btn-secondary">
                                        Edit
                                    </a>

                                    <a
                                        href="riwayat.php?id=<?= (int)$data["id_supplier"] ?>"
                                        class="btn btn-secondary">
                                        Riwayat
                                    </a>

                                    <?php if ((int)$data["total_transaksi"] === 0): ?>

                                        <form method="POST" action="hapus.php"
                                            onsubmit="return confirm('Yakin ingin menghapus supplier ini secara permanen?')">

                                            <input type="hidden" name="id_supplier"
                                                value="<?= (int)$data["id_supplier"] ?>">

                                            <input type="hidden" name="aksi" value="hapus">

                                            <button type="submit" class="btn btn-danger">
                                                Hapus
                                            </button>
                                        </form>

                                    <?php elseif ($data["status"] === "AKTIF"): ?>

                                        <form method="POST" action="hapus.php"
                                            onsubmit="return confirm('Supplier ini memiliki riwayat transaksi. Nonaktifkan supplier ini?')">

                                            <input type="hidden" name="id_supplier"
                                                value="<?= (int)$data["id_supplier"] ?>">

                                            <input type="hidden" name="aksi" value="nonaktifkan">

                                            <button type="submit" class="btn btn-danger">
                                                Nonaktifkan
                                            </button>
                                        </form>

                                    <?php else: ?>

                                        <form method="POST" action="hapus.php"
                                            onsubmit="return confirm('Aktifkan kembali supplier ini?')">

                                            <input type="hidden" name="id_supplier"
                                                value="<?= (int)$data["id_supplier"] ?>">

                                            <input type="hidden" name="aksi" value="aktifkan">

                                            <button type="submit" class="btn btn-secondary">
                                                Aktifkan
                                            </button>
                                        </form>

                                    <?php endif; ?>

                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="9" class="data-kosong">
                            Belum ada supplier. Silakan tambahkan supplier terlebih dahulu.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <br>

   <a href="../dashboard.php" class="btn-back-dashboard">
        Kembali ke Dashboard
    </a>

</main>


<script src="../../assets/js/card-tables.js"></script>
</body>
</html>

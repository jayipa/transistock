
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

// Fungsi pengamanan output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Mengambil data transaksi barang masuk
// Satu transaksi dapat memiliki beberapa detail produk
$query = mysqli_query(
    $conn,
    "SELECT
        bm.id_masuk,
        bm.kode_masuk,
        bm.tanggal_masuk,
        bm.catatan,
        s.nama_supplier,
        u.nama AS nama_admin,
        COUNT(dbm.id_detail_masuk) AS total_jenis_barang,
        COALESCE(SUM(dbm.jumlah), 0) AS total_unit
     FROM barang_masuk bm

     INNER JOIN supplier s
        ON bm.id_supplier = s.id_supplier

     INNER JOIN users u
        ON bm.id_user = u.id_user

     LEFT JOIN detail_barang_masuk dbm
        ON bm.id_masuk = dbm.id_masuk

     GROUP BY
        bm.id_masuk,
        bm.kode_masuk,
        bm.tanggal_masuk,
        bm.catatan,
        s.nama_supplier,
        u.nama

     ORDER BY bm.tanggal_masuk DESC, bm.id_masuk DESC"
);

if (!$query) {
    die("Gagal mengambil data barang masuk: " . mysqli_error($conn));
}

// Jumlah transaksi
$totalTransaksi = mysqli_num_rows($query);

// Notifikasi
$pesan = $_GET["pesan"] ?? "";

$notifikasi = [
    "berhasil_ditambahkan" => "Penerimaan barang berhasil dicatat dan stok gudang telah diperbarui.",
    "gagal_ditambahkan" => "Penerimaan barang gagal dicatat.",
    "data_tidak_ditemukan" => "Data barang masuk tidak ditemukan.",
    "id_tidak_valid" => "ID barang masuk tidak valid."
];

$pesanTampil = $notifikasi[$pesan] ?? "";

$pesanError = in_array($pesan, [
    "gagal_ditambahkan",
    "data_tidak_ditemukan",
    "id_tidak_valid"
], true);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Barang Masuk | TransiStock</title>

    <!-- CSS Utama TransiStock -->
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <!-- Header Halaman -->
        <header class="page-header">

            <h1>Barang Masuk</h1>

            <p>
                Catat penerimaan produk dari supplier ke gudang TransiStock.
            </p>

        </header>

        <!-- Notifikasi -->
        <?php if ($pesanTampil !== ""): ?>

            <div class="notifikasi <?= $pesanError ? 'error' : 'sukses' ?>">
                <?= e($pesanTampil) ?>
            </div>

        <?php endif; ?>

        <!-- Ringkasan -->
        <section class="card">

            <h2>Total Transaksi Penerimaan</h2>

            <p>
                <?= number_format($totalTransaksi, 0, ",", ".") ?>
                transaksi
            </p>

        </section>

        <br>

        <!-- Tombol Tambah -->
        <div class="page-actions">

            <a href="tambah.php" class="btn btn-primary">
                + Catat Barang Masuk
            </a>

        </div>

        <br>

        <!-- Tabel Barang Masuk -->
        <section class="card">

            <h2>Riwayat Penerimaan Barang</h2>

            <div class="table-responsive">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Masuk</th>
                            <th>Tanggal Masuk</th>
                            <th>Supplier</th>
                            <th>Jenis Produk</th>
                            <th>Total Unit</th>
                            <th>Admin</th>
                            <th>Catatan</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($totalTransaksi > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($data = mysqli_fetch_assoc($query)): ?>

                                <tr>

                                    <td>
                                        <?= $no++ ?>
                                    </td>

                                    <td>
                                        <?= e($data["kode_masuk"]) ?>
                                    </td>

                                    <td>
                                        <?= e(date(
                                            "d-m-Y H:i",
                                            strtotime($data["tanggal_masuk"])
                                        )) ?>
                                    </td>

                                    <td>
                                        <?= e($data["nama_supplier"]) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int)$data["total_jenis_barang"],
                                            0,
                                            ",",
                                            "."
                                        ) ?> jenis
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int)$data["total_unit"],
                                            0,
                                            ",",
                                            "."
                                        ) ?> unit
                                    </td>

                                    <td>
                                        <?= e($data["nama_admin"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["catatan"] ?: "-") ?>
                                    </td>

                                    <td>
                                        <a
                                            href="detail.php?id=<?= (int)$data["id_masuk"] ?>"
                                            class="btn btn-secondary"
                                        >
                                            Detail
                                        </a>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>

                                <td colspan="9" class="data-kosong">
                                    Belum ada riwayat barang masuk.
                                    Silakan catat penerimaan barang dari supplier.
                                </td>

                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <br>

        <!-- Navigasi -->
        <div class="page-actions">

            <a href="../dashboard.php" class="btn btn-secondary">
                Kembali ke Dashboard
            </a>

            <a href="../barang/index.php" class="btn btn-secondary">
                Manajemen Barang
            </a>

        </div>

    </main>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

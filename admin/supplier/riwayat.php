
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

// Ambil ID supplier
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?pesan=id_tidak_valid");
    exit;
}

// Ambil informasi supplier
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id_supplier,
        nama_supplier,
        alamat,
        no_telp,
        email,
        status
     FROM supplier
     WHERE id_supplier = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Gagal menyiapkan query supplier: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$resultSupplier = mysqli_stmt_get_result($stmt);
$supplier = mysqli_fetch_assoc($resultSupplier);

mysqli_stmt_close($stmt);

if (!$supplier) {
    header("Location: index.php?pesan=data_tidak_ditemukan");
    exit;
}

// Ambil riwayat penerimaan barang dari supplier
$query = mysqli_prepare(
    $conn,
    "SELECT
        bm.id_masuk,
        bm.kode_masuk,
        bm.tanggal_masuk,
        bm.catatan,
        dbm.jumlah,
        dbm.harga_beli,
        b.nama_barang,
        b.sku,
        u.nama AS nama_admin
     FROM barang_masuk bm
     INNER JOIN detail_barang_masuk dbm
        ON bm.id_masuk = dbm.id_masuk
     INNER JOIN barang b
        ON dbm.id_barang = b.id_barang
     INNER JOIN users u
        ON bm.id_user = u.id_user
     WHERE bm.id_supplier = ?
     ORDER BY bm.tanggal_masuk DESC, bm.id_masuk DESC"
);

if (!$query) {
    die("Gagal menyiapkan riwayat supplier: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($query, "i", $id);
mysqli_stmt_execute($query);

$riwayat = mysqli_stmt_get_result($query);

// Hitung total unit barang yang pernah diterima
$totalQuery = mysqli_prepare(
    $conn,
    "SELECT
        COALESCE(SUM(dbm.jumlah), 0) AS total_unit,
        COUNT(DISTINCT bm.id_masuk) AS total_transaksi,
        COUNT(DISTINCT dbm.id_barang) AS total_produk
     FROM barang_masuk bm
     INNER JOIN detail_barang_masuk dbm
        ON bm.id_masuk = dbm.id_masuk
     WHERE bm.id_supplier = ?"
);

if (!$totalQuery) {
    die("Gagal menghitung ringkasan supplier: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($totalQuery, "i", $id);
mysqli_stmt_execute($totalQuery);

$totalResult = mysqli_stmt_get_result($totalQuery);
$totalData = mysqli_fetch_assoc($totalResult);

mysqli_stmt_close($totalQuery);

$totalBarang = (int)$totalData["total_unit"];
$totalTransaksi = (int)$totalData["total_transaksi"];
$totalProduk = (int)$totalData["total_produk"];

mysqli_stmt_close($query);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Supplier | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <header class="page-header">

            <h1>Riwayat Supplier</h1>

            <p>Informasi dan riwayat pemasokan barang dari supplier.</p>

        </header>

        <!-- Informasi Supplier -->
        <section class="card">

            <h2>Informasi Supplier</h2>

            <h3><?= e($supplier["nama_supplier"]) ?></h3>

            <p>
                <strong>Alamat:</strong>
                <?= e($supplier["alamat"] ?: "-") ?>
            </p>

            <p>
                <strong>Nomor Telepon:</strong>
                <?= e($supplier["no_telp"] ?: "-") ?>
            </p>

            <p>
                <strong>Email:</strong>
                <?= e($supplier["email"] ?: "-") ?>
            </p>

            <p>
                <strong>Status:</strong>

                <?php if ($supplier["status"] === "AKTIF"): ?>

                    <span class="status aktif">AKTIF</span>

                <?php else: ?>

                    <span class="status nonaktif">NONAKTIF</span>

                <?php endif; ?>

            </p>

        </section>

        <br>

        <!-- Ringkasan Pemasokan -->
        <section class="card">

            <h2>Ringkasan Pemasokan</h2>

            <div class="summary-cards">

                <div class="summary-card">
                    <h3>Total Unit Diterima</h3>
                    <p>
                        <?= number_format($totalBarang, 0, ",", ".") ?>
                        unit
                    </p>
                </div>

                <div class="summary-card">
                    <h3>Total Transaksi</h3>
                    <p>
                        <?= number_format($totalTransaksi, 0, ",", ".") ?>
                        transaksi
                    </p>
                </div>

                <div class="summary-card">
                    <h3>Total Jenis Produk</h3>
                    <p>
                        <?= number_format($totalProduk, 0, ",", ".") ?>
                        produk
                    </p>
                </div>

            </div>

        </section>

        <br>

        <!-- Riwayat Barang Masuk -->
        <section class="card">

            <h2>Daftar Riwayat Barang Masuk</h2>

            <div class="table-responsive">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Masuk</th>
                            <th>Tanggal Masuk</th>
                            <th>Nama Barang</th>
                            <th>SKU</th>
                            <th>Jumlah</th>
                            <th>Harga Beli</th>
                            <th>Admin Penerima</th>
                            <th>Catatan</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($riwayat) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($data = mysqli_fetch_assoc($riwayat)): ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= e($data["kode_masuk"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["tanggal_masuk"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["nama_barang"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["sku"]) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            (int)$data["jumlah"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>
                                        unit
                                    </td>

                                    <td>
                                        Rp <?= number_format(
                                            (float)$data["harga_beli"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= e($data["nama_admin"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["catatan"] ?: "-") ?>
                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="9" class="data-kosong">
                                    Belum ada riwayat pemasokan dari supplier ini.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <br>

        <a href="index.php" class="btn btn-secondary">
            Kembali ke Daftar Supplier
        </a>

    </main>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

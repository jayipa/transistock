
<?php
session_start();

if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "kasir"
) {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";

$idTransaksi = (int) ($_GET["id"] ?? 0);
$idUser = (int) $_SESSION["id_user"];

if ($idTransaksi <= 0) {
    header("Location: index.php");
    exit;
}

// ==============================
// AMBIL DATA TRANSAKSI
// ==============================

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        t.id_transaksi,
        t.kode_transaksi,
        t.tanggal,
        t.total,
        t.metode_pembayaran,
        t.status,
        u.nama AS nama_kasir
     FROM transaksi t
     LEFT JOIN users u ON t.id_user = u.id_user
     WHERE t.id_transaksi = ?
     AND t.id_user = ?
     LIMIT 1"
);

mysqli_stmt_bind_param(
    $stmt,
    "ii",
    $idTransaksi,
    $idUser
);

mysqli_stmt_execute($stmt);

$resultTransaksi = mysqli_stmt_get_result($stmt);
$transaksi = mysqli_fetch_assoc($resultTransaksi);

mysqli_stmt_close($stmt);

if (!$transaksi) {
    header("Location: index.php");
    exit;
}

// ==============================
// AMBIL DETAIL PRODUK
// ==============================

$stmtDetail = mysqli_prepare(
    $conn,
    "SELECT
        d.id_detail,
        d.id_barang,
        d.qty,
        d.harga,
        d.harga_modal,
        d.subtotal,
        b.nama_barang,
        b.sku
     FROM detail_transaksi d
     LEFT JOIN barang b ON d.id_barang = b.id_barang
     WHERE d.id_transaksi = ?
     ORDER BY d.id_detail ASC"
);

mysqli_stmt_bind_param(
    $stmtDetail,
    "i",
    $idTransaksi
);

mysqli_stmt_execute($stmtDetail);

$resultDetail = mysqli_stmt_get_result($stmtDetail);

$detailTransaksi = [];
$totalItem = 0;

while ($row = mysqli_fetch_assoc($resultDetail)) {

    $detailTransaksi[] = $row;

    $totalItem += (int) $row["qty"];
}

mysqli_stmt_close($stmtDetail);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Detail Transaksi | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body class="kasir-page">

    <div class="dashboard-container">

        <!-- SIDEBAR -->
        <aside class="sidebar">

            <div class="sidebar-brand">

                <img
                    src="../../assets/images/logo-transistock.webp"
                    alt="Logo TransiStock"
                    class="sidebar-logo"
                >

                <h2>TransiStock</h2>

                <p>Kasir Panel</p>

            </div>

            <nav class="sidebar-menu">

                <a href="../dashboard.php">
                    Dashboard POS
                </a>

                <a href="../pos/index.php">
                    Cari Produk
                </a>

                <a href="../pos/keranjang.php">
                    Keranjang
                </a>

                <a href="index.php" class="active">
                    Riwayat Transaksi
                </a>

            </nav>

            <div class="sidebar-footer">

                <a href="../logout.php">
                    Logout
                </a>

            </div>

        </aside>


        <!-- KONTEN UTAMA -->
        <main class="main-content">

            <header class="dashboard-header">

                <div>

                    <h1>Detail Transaksi</h1>

                    <p>
                        Informasi lengkap transaksi penjualan.
                    </p>

                </div>

                <div class="admin-profile">

                    <span>
                        Kasir:
                        <?= htmlspecialchars(
                            $_SESSION["nama"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </span>

                </div>

            </header>


            <!-- INFORMASI TRANSAKSI -->
            <section class="dashboard-information">

                <div class="section-header">

                    <h2>Informasi Transaksi</h2>

                    <span>
                        <?= htmlspecialchars(
                            $transaksi["status"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </span>

                </div>

                <div class="transaction-information">

                    <div class="form-group">

                        <label>Kode Transaksi</label>

                        <input
                            type="text"
                            value="<?= htmlspecialchars(
                                $transaksi["kode_transaksi"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            readonly
                        >

                    </div>

                    <div class="form-group">

                        <label>Tanggal Transaksi</label>

                        <input
                            type="text"
                            value="<?= date(
                                "d-m-Y H:i:s",
                                strtotime($transaksi["tanggal"])
                            ) ?>"
                            readonly
                        >

                    </div>

                    <div class="form-group">

                        <label>Nama Kasir</label>

                        <input
                            type="text"
                            value="<?= htmlspecialchars(
                                $transaksi["nama_kasir"] ?? "-",
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            readonly
                        >

                    </div>

                    <div class="form-group">

                        <label>Metode Pembayaran</label>

                        <input
                            type="text"
                            value="<?= htmlspecialchars(
                                $transaksi["metode_pembayaran"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            readonly
                        >

                    </div>

                    <div class="form-group">

                        <label>Status Transaksi</label>

                        <input
                            type="text"
                            value="<?= htmlspecialchars(
                                $transaksi["status"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                            readonly
                        >

                    </div>

                </div>

            </section>


            <!-- DETAIL PRODUK -->
            <section class="dashboard-information">

                <div class="section-header">

                    <h2>Daftar Produk Terjual</h2>

                    <span>
                        <?= count($detailTransaksi) ?> jenis produk
                    </span>

                </div>

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Nama Produk</th>
                                <th>SKU</th>
                                <th>Harga Satuan</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($detailTransaksi)): ?>

                                <?php $no = 1; ?>

                                <?php foreach ($detailTransaksi as $detail): ?>

                                    <tr>

                                        <td>
                                            <?= $no++ ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $detail["nama_barang"] ?? "Produk dihapus",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $detail["sku"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format(
                                                $detail["harga"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                $detail["qty"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format(
                                                $detail["subtotal"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php else: ?>

                                <tr>

                                    <td colspan="6" class="text-center">
                                        Detail produk tidak ditemukan.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>


            <!-- RINGKASAN PEMBAYARAN -->
            <section class="dashboard-information">

                <h2>Ringkasan Pembayaran</h2>

                <p>
                    Total Jenis Produk:

                    <strong>
                        <?= count($detailTransaksi) ?>
                    </strong>
                </p>

                <p>
                    Total Barang Terjual:

                    <strong>
                        <?= number_format(
                            $totalItem,
                            0,
                            ",",
                            "."
                        ) ?>
                    </strong>
                </p>

                <h2>
                    Total Pembayaran:

                    Rp <?= number_format(
                        $transaksi["total"],
                        0,
                        ",",
                        "."
                    ) ?>
                </h2>

            </section>


            <!-- TOMBOL AKSI -->
            <section class="dashboard-information">

                <div class="form-actions">

                    <a
                        href="index.php"
                        class="btn btn-secondary"
                    >
                        Kembali ke Riwayat
                    </a>

                    <a
                        href="../pos/struk.php?id=<?= (int) $transaksi["id_transaksi"] ?>"
                        class="btn btn-primary"
                    >
                        Cetak Struk
                    </a>

                </div>

            </section>

        </main>

    </div>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

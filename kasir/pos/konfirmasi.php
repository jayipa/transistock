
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
    header("Location: ../dashboard.php");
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
        t.uang_diterima,
        t.kembalian,
        u.nama AS nama_kasir
     FROM transaksi t
     LEFT JOIN users u ON t.id_user = u.id_user
     WHERE t.id_transaksi = ?
     AND t.id_user = ?
     AND t.status = 'SELESAI'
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
    header("Location: ../dashboard.php");
    exit;
}

// ==============================
// AMBIL DETAIL TRANSAKSI
// ==============================

$stmtDetail = mysqli_prepare(
    $conn,
    "SELECT
        d.id_barang,
        d.qty,
        d.harga,
        d.harga_modal,
        d.subtotal,
        b.nama_barang,
        b.sku
     FROM detail_transaksi d
     LEFT JOIN barang b ON d.id_barang = b.id_barang
     WHERE d.id_transaksi = ?"
);

mysqli_stmt_bind_param($stmtDetail, "i", $idTransaksi);
mysqli_stmt_execute($stmtDetail);

$resultDetail = mysqli_stmt_get_result($stmtDetail);

$detailTransaksi = [];

while ($row = mysqli_fetch_assoc($resultDetail)) {
    $detailTransaksi[] = $row;
}

mysqli_stmt_close($stmtDetail);

// ==============================
// Nilai pembayaran dibaca permanen dari database.
$uangDiterima = (float) ($transaksi["uang_diterima"] ?? $transaksi["total"]);
$kembalian = (float) ($transaksi["kembalian"] ?? 0);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Konfirmasi Pembayaran | TransiStock</title>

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

                <a href="index.php">
                    Cari Produk
                </a>

                <a href="keranjang.php">
                    Keranjang
                </a>

                <a href="../riwayat/index.php">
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

                    <h1>Konfirmasi Pembayaran</h1>

                    <p>
                        Informasi transaksi yang berhasil diselesaikan.
                    </p>

                </div>

            </header>


            <section class="dashboard-information">

                <div class="payment-success">

                    <h2>Pembayaran Berhasil!</h2>

                    <p>
                        Transaksi berhasil disimpan ke dalam sistem TransiStock.
                    </p>

                </div>


                <!-- INFORMASI TRANSAKSI -->
                <div class="transaction-information">

                    <h2>Informasi Transaksi</h2>

                    <p>
                        <strong>Kode Transaksi:</strong>

                        <?= htmlspecialchars(
                            $transaksi["kode_transaksi"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </p>

                    <p>
                        <strong>Tanggal:</strong>

                        <?= date(
                            "d-m-Y H:i:s",
                            strtotime($transaksi["tanggal"])
                        ) ?>
                    </p>

                    <p>
                        <strong>Nama Kasir:</strong>

                        <?= htmlspecialchars(
                            $transaksi["nama_kasir"] ?? "-",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </p>

                    <p>
                        <strong>Status:</strong>

                        <?= htmlspecialchars(
                            $transaksi["status"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </p>

                    <p>
                        <strong>Metode Pembayaran:</strong>

                        <?= htmlspecialchars(
                            $transaksi["metode_pembayaran"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </p>

                </div>


                <!-- DETAIL PRODUK -->
                <div class="table-responsive">

                    <h2>Detail Pembelian</h2>

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Nama Produk</th>
                                <th>SKU</th>
                                <th>Harga</th>
                                <th>Jumlah</th>
                                <th>Subtotal</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($detailTransaksi)): ?>

                                <?php $no = 1; ?>

                                <?php foreach ($detailTransaksi as $detail): ?>

                                    <tr>

                                        <td><?= $no++ ?></td>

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
                                    <td colspan="6">
                                        Detail transaksi tidak ditemukan.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>


                <!-- TOTAL PEMBAYARAN -->
                <div class="payment-summary">

                    <h2>
                        Total:
                        Rp <?= number_format(
                            $transaksi["total"],
                            0,
                            ",",
                            "."
                        ) ?>
                    </h2>

                    <?php if (
                        strtoupper($transaksi["metode_pembayaran"]) === "TUNAI"
                    ): ?>

                        <p>
                            Uang Diterima:

                            Rp <?= number_format(
                                $uangDiterima,
                                0,
                                ",",
                                "."
                            ) ?>
                        </p>

                        <p>
                            Kembalian:

                            Rp <?= number_format(
                                $kembalian,
                                0,
                                ",",
                                "."
                            ) ?>
                        </p>

                    <?php endif; ?>

                </div>


                <!-- AKSI -->
                <div class="form-actions">

                    <a
                        href="../dashboard.php"
                        class="btn btn-secondary"
                    >
                        Kembali ke Dashboard
                    </a>

                    <a
                        href="struk.php?id=<?= (int) $transaksi["id_transaksi"] ?>"
                        class="btn btn-primary"
                    >
                        Cetak Struk
                    </a>

                    <a
                        href="index.php"
                        class="btn btn-primary"
                    >
                        Transaksi Baru
                    </a>

                </div>

            </section>

        </main>

    </div>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

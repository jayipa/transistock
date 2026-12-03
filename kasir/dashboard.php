
<?php
session_start();

if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "kasir"
) {
    header("Location: login.php");
    exit;
}

require_once "../config/koneksi.php";

$idUser = (int) $_SESSION["id_user"];

// TOTAL TRANSAKSI HARI INI
$queryTransaksi = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM transaksi
     WHERE DATE(tanggal) = CURDATE()
     AND status = 'SELESAI'"
);

$totalTransaksi = mysqli_fetch_assoc($queryTransaksi)["total"] ?? 0;

// PENDAPATAN HARI INI
$queryPendapatan = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(total), 0) AS total
     FROM transaksi
     WHERE DATE(tanggal) = CURDATE()
     AND status = 'SELESAI'"
);

$totalPendapatan = mysqli_fetch_assoc($queryPendapatan)["total"] ?? 0;

// PESANAN AKTIF
$queryPesanan = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS total
     FROM transaksi
     WHERE status = 'DIPROSES'"
);

$totalPesanan = mysqli_fetch_assoc($queryPesanan)["total"] ?? 0;

// TOTAL STOK KASIR
$queryStok = mysqli_query(
    $conn,
    "SELECT COALESCE(SUM(stok_kasir), 0) AS total
     FROM barang
     WHERE status = 'AKTIF'"
);

$totalStokKasir = mysqli_fetch_assoc($queryStok)["total"] ?? 0;

// TRANSAKSI TERBARU
$queryTerbaru = mysqli_query(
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
     WHERE t.id_user = '$idUser'
     ORDER BY t.tanggal DESC
     LIMIT 5"
);

if (!$queryTerbaru) {
    die("Gagal mengambil transaksi terbaru: " . mysqli_error($conn));
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard POS | TransiStock</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="kasir-page">

<div class="dashboard-container">

    <!-- SIDEBAR -->
    <aside class="sidebar">

        <div class="sidebar-brand">
            <img
                src="../assets/images/logo-transistock.webp"
                alt="Logo TransiStock"
                class="sidebar-logo"
            >

            <h2>TransiStock</h2>
            <p>Kasir Panel</p>
        </div>

        <nav class="sidebar-menu">
            <a href="dashboard.php" class="active">
                Dashboard POS
            </a>

            <a href="pos/index.php">
                Penjualan / POS
            </a>

            <a href="riwayat/index.php">
                Riwayat Transaksi
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="logout.php">Logout</a>
        </div>

    </aside>

    <!-- KONTEN UTAMA -->
    <main class="main-content">

        <!-- HEADER -->
        <header class="dashboard-header">
            <div>
                <h1>Dashboard POS</h1>
                <p>
                    Selamat datang,
                    <?= e($_SESSION["nama"] ?? "Kasir") ?>!
                </p>
            </div>

            <div class="manager-v2-user">
                <div class="manager-v2-user-avatar">K</div>
                <div>
                    <strong>Kasir</strong>
                    <small>TransiStock</small>
                </div>
            </div>
        </header>

        <!-- STATISTIK -->
        <section class="manager-v2-kpis">

            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top">
                    <span>Total Transaksi Hari Ini</span>
                    <span class="manager-v2-kpi-icon blue">▦</span>
                </div>

                <strong>
                    <?= number_format($totalTransaksi, 0, ",", ".") ?>
                </strong>

                <small>Transaksi selesai hari ini</small>
            </article>

            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top">
                    <span>Pendapatan Hari Ini</span>
                    <span class="manager-v2-kpi-icon green">↓</span>
                </div>

                <strong class="manager-v2-currency">
                    Rp <?= number_format($totalPendapatan, 0, ",", ".") ?>
                </strong>

                <small>Total pendapatan hari ini</small>
            </article>

            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top">
                    <span>Pesanan Aktif</span>
                    <span class="manager-v2-kpi-icon amber">!</span>
                </div>

                <strong>
                    <?= number_format($totalPesanan, 0, ",", ".") ?>
                </strong>

                <small>Pesanan yang sedang diproses</small>
            </article>

            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top">
                    <span>Total Stok Kasir</span>
                    <span class="manager-v2-kpi-icon blue">▦</span>
                </div>

                <strong>
                    <?= number_format($totalStokKasir, 0, ",", ".") ?>
                </strong>

                <small>Jumlah unit stok di kasir</small>
            </article>

        </section>

        <!-- MENU PENJUALAN -->
        <section class="dashboard-information">

            <div class="section-header">
                <h2>Menu Penjualan</h2>
            </div>

            <p>
                Mulai transaksi baru untuk melayani pembelian pelanggan.
            </p>

            <a href="pos/index.php" class="btn btn-primary">
                Mulai Transaksi
            </a>

        </section>

        <!-- TRANSAKSI TERBARU -->
        <section class="dashboard-information">

            <div class="section-header">
                <h2>Transaksi Terbaru</h2>

                <a href="riwayat/index.php">
                    Lihat Semua
                </a>
            </div>

            <div class="table-responsive">
                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Transaksi</th>
                            <th>Tanggal</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Metode Pembayaran</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if (mysqli_num_rows($queryTerbaru) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($transaksi = mysqli_fetch_assoc($queryTerbaru)): ?>

                            <tr>
                                <td><?= $no++ ?></td>

                                <td>
                                    <strong><?= e($transaksi["kode_transaksi"]) ?></strong>
                                </td>

                                <td>
                                    <?= date(
                                        "d-m-Y H:i",
                                        strtotime($transaksi["tanggal"])
                                    ) ?>
                                </td>

                                <td>
                                    <?= e($transaksi["nama_kasir"] ?? "-") ?>
                                </td>

                                <td>
                                    <strong>
                                        Rp <?= number_format(
                                            $transaksi["total"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= e($transaksi["metode_pembayaran"] ?? "-") ?>
                                </td>

                                <td>
                                    <span class="badge <?= 
                                        strtoupper($transaksi["status"]) === "SELESAI"
                                            ? "badge-success"
                                            : "badge-warning"
                                    ?>">
                                        <?= e($transaksi["status"]) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty-state">
                                Belum ada transaksi.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>
            </div>

        </section>

    </main>

</div>


<script src="../assets/js/card-tables.js"></script>
</body>
</html>

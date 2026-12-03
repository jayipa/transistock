<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["id_user"], $_SESSION["role"]) || $_SESSION["role"] !== "manager") {
    header("Location: login.php");
    exit;
}

function hManager($value) {
    return htmlspecialchars((string)($value ?? "-"), ENT_QUOTES, "UTF-8");
}
function rupiahManager($value) {
    return "Rp " . number_format((float)$value, 0, ",", ".");
}
function tanggalManager($value) {
    return date("d M, H:i", strtotime($value));
}
function jenisManager($value) {
    $labels = [
        "BARANG_MASUK" => "Barang Masuk",
        "DISTRIBUSI" => "Distribusi Stok",
        "PENJUALAN" => "Penjualan",
        "BARANG_KELUAR" => "Barang Keluar",
        "PENYESUAIAN" => "Penyesuaian"
    ];
    return $labels[$value] ?? $value;
}

$namaManager = hManager($_SESSION["nama"] ?? "Manager");

$sqlKpi = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total_produk,
        COALESCE(SUM(CASE WHEN stok_gudang BETWEEN 1 AND 10 THEN 1 ELSE 0 END), 0) AS stok_menipis,
        COALESCE(SUM(CASE WHEN stok_gudang = 0 THEN 1 ELSE 0 END), 0) AS stok_habis,
        COALESCE(SUM(harga_modal * stok_gudang), 0) AS nilai_inventaris
    FROM barang
");
if (!$sqlKpi) die("Gagal mengambil KPI dashboard: " . mysqli_error($conn));
$kpi = mysqli_fetch_assoc($sqlKpi);

$sqlTrend = mysqli_query($conn, "
    SELECT DATE(tanggal) AS hari,
           SUM(CASE WHEN jenis = 'BARANG_MASUK' THEN jumlah ELSE 0 END) AS masuk,
           SUM(CASE WHEN jenis = 'BARANG_KELUAR' THEN jumlah ELSE 0 END) AS keluar
    FROM riwayat_stok
    WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
      AND tanggal < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    GROUP BY DATE(tanggal)
    ORDER BY hari ASC
");
if (!$sqlTrend) die("Gagal mengambil grafik stok: " . mysqli_error($conn));

$trendByDate = [];
while ($row = mysqli_fetch_assoc($sqlTrend)) $trendByDate[$row["hari"]] = $row;
$trend = [];
$maxTrend = 1;
for ($i = 6; $i >= 0; $i--) {
    $date = date("Y-m-d", strtotime("-$i day"));
    $masuk = (int)($trendByDate[$date]["masuk"] ?? 0);
    $keluar = (int)($trendByDate[$date]["keluar"] ?? 0);
    $maxTrend = max($maxTrend, $masuk, $keluar);
    $trend[] = ["label" => date("D", strtotime($date)), "masuk" => $masuk, "keluar" => $keluar];
}

$sqlAktivitas = mysqli_query($conn, "
    SELECT rs.jenis, rs.lokasi, rs.jumlah, rs.keterangan, rs.tanggal,
           b.nama_barang, u.nama AS nama_user
    FROM riwayat_stok rs
    LEFT JOIN barang b ON rs.id_barang = b.id_barang
    LEFT JOIN users u ON rs.id_user = u.id_user
    ORDER BY rs.tanggal DESC, rs.id_riwayat DESC
    LIMIT 5
");
if (!$sqlAktivitas) die("Gagal mengambil aktivitas: " . mysqli_error($conn));

$sqlPrioritas = mysqli_query($conn, "
    SELECT nama_barang, sku, stok_gudang, stok_kasir
    FROM barang
    WHERE stok_gudang <= 10
    ORDER BY stok_gudang ASC, nama_barang ASC
    LIMIT 5
");
if (!$sqlPrioritas) die("Gagal mengambil stok prioritas: " . mysqli_error($conn));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Manager | TransiStock</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="manager-page manager-dashboard manager-dashboard-v2">
<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="../assets/images/logo-transistock.webp" alt="Logo TransiStock" class="sidebar-logo">
            <h2>TransiStock</h2><p>Manager Panel</p>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="monitoring_stok/index.php">Monitoring Stok</a>
            <a href="performa_produk/index.php">Performa Produk</a>
            <a href="laporan/index.php">Laporan Operasional</a>
            <a href="riwayat/index.php">Riwayat Operasional</a>
            <a href="export/index.php">Export Data</a>
            <a href="pengaturan/index.php">Pengaturan Akun</a>
        </nav>
        <div class="sidebar-footer"><a href="logout.php">Logout</a></div>
    </aside>

    <main class="main-content">
    <header class="dashboard-header manager-v2-header">
    <div>
        <h1>Dashboard</h1>
        <p>
            Selamat datang, <?= $namaManager ?>!
        </p>
    </div>

    <div class="manager-v2-user">
        <span class="manager-v2-avatar">
            <?= strtoupper(substr($namaManager, 0, 1)) ?>
        </span>
        <span>
            <strong><?= $namaManager ?></strong>
            <small>Manager</small>
        </span>
    </div>
</header>

        <section class="manager-v2-kpis">
            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top"><span>Total SKU Aktif</span><span class="manager-v2-kpi-icon blue">▦</span></div>
                <strong><?= number_format((int)$kpi["total_produk"], 0, ",", ".") ?></strong>
                <small>Produk terdaftar dalam inventaris</small>
            </article>
            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top"><span>Stok Menipis</span><span class="manager-v2-kpi-icon amber">!</span></div>
                <strong><?= number_format((int)$kpi["stok_menipis"], 0, ",", ".") ?></strong>
                <small>Stok gudang 1–10 unit</small>
            </article>
            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top"><span>Stok Habis</span><span class="manager-v2-kpi-icon red">⌁</span></div>
                <strong><?= number_format((int)$kpi["stok_habis"], 0, ",", ".") ?></strong>
                <small>Produk tanpa stok gudang</small>
            </article>
            <article class="manager-v2-kpi">
                <div class="manager-v2-kpi-top"><span>Nilai Inventaris</span><span class="manager-v2-kpi-icon green">↗</span></div>
                <strong class="manager-v2-currency"><?= rupiahManager($kpi["nilai_inventaris"]) ?></strong>
                <small>Estimasi harga modal × stok gudang</small>
            </article>
        </section>

        <section class="manager-v2-main-grid">
            <article class="manager-v2-panel manager-v2-chart-panel">
                <div class="manager-v2-panel-heading">
                    <div><h3>Arus Stok Produk</h3><p>Pergerakan stok masuk dan keluar · 7 hari terakhir</p></div>
                    <div class="manager-v2-legend"><span><i class="in"></i>Masuk</span><span><i class="out"></i>Keluar</span></div>
                </div>
                <div class="manager-v2-chart">
                    <?php foreach ($trend as $day): ?>
                    <div class="manager-v2-chart-day">
                        <div class="manager-v2-bars">
                            <span class="manager-v2-bar in" style="height:<?= max(3, (int)round($day["masuk"] / $maxTrend * 100)) ?>%" title="Masuk: <?= $day["masuk"] ?>"></span>
                            <span class="manager-v2-bar out" style="height:<?= max(3, (int)round($day["keluar"] / $maxTrend * 100)) ?>%" title="Keluar: <?= $day["keluar"] ?>"></span>
                        </div>
                        <small><?= hManager($day["label"]) ?></small>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="manager-v2-chart-foot"><span>Jumlah unit berdasarkan riwayat stok tercatat</span><a href="riwayat/index.php">Lihat riwayat</a></div>
            </article>

            <article class="manager-v2-panel manager-v2-activity-panel">
                <div class="manager-v2-panel-heading"><div><h3>Aktivitas Terkini</h3><p>Perubahan operasional terbaru</p></div><a href="riwayat/index.php">Lihat semua</a></div>
                <div class="manager-v2-activity-list">
                    <?php if (mysqli_num_rows($sqlAktivitas) > 0): ?>
                        <?php while ($a = mysqli_fetch_assoc($sqlAktivitas)): ?>
                        <div class="manager-v2-activity">
                            <span class="manager-v2-activity-dot"></span>
                            <div><strong><?= hManager(jenisManager($a["jenis"])) ?> · <?= hManager($a["nama_barang"]) ?></strong>
                                <p><?= number_format((int)$a["jumlah"], 0, ",", ".") ?> unit · <?= hManager($a["nama_user"]) ?></p>
                                <small><?= hManager(tanggalManager($a["tanggal"])) ?></small>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="manager-v2-empty">Belum ada aktivitas operasional.</div>
                    <?php endif; ?>
                </div>
            </article>
        </section>

        <section class="manager-v2-panel manager-v2-priority">
            <div class="manager-v2-panel-heading"><div><h3>Inventaris Prioritas</h3><p>Barang yang membutuhkan perhatian berdasarkan stok gudang</p></div><a href="monitoring_stok/index.php">Buka monitoring stok</a></div>
            <div class="table-responsive">
                <table class="manager-v2-table">
                    <thead><tr><th>Nama Barang</th><th>SKU</th><th>Stok Gudang</th><th>Stok Kasir</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (mysqli_num_rows($sqlPrioritas) > 0): ?>
                        <?php while ($p = mysqli_fetch_assoc($sqlPrioritas)): ?>
                        <tr>
                            <td><strong><?= hManager($p["nama_barang"]) ?></strong></td>
                            <td><?= hManager($p["sku"]) ?></td>
                            <td><?= number_format((int)$p["stok_gudang"], 0, ",", ".") ?></td>
                            <td><?= number_format((int)$p["stok_kasir"], 0, ",", ".") ?></td>
                            <td><span class="manager-v2-status <?= (int)$p["stok_gudang"] === 0 ? "critical" : "warning" ?>"><?= (int)$p["stok_gudang"] === 0 ? "Habis" : "Menipis" ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="manager-v2-empty">Tidak ada barang dengan stok gudang menipis atau habis.</td></tr>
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

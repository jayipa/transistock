<?php
session_start();
require_once "../config/koneksi.php";

if (!isset($_SESSION["id_user"], $_SESSION["role"]) || $_SESSION["role"] !== "admin") {
    header("Location: login.php");
    exit;
}

function hAdmin($value) {
    return htmlspecialchars((string)($value ?? "-"), ENT_QUOTES, "UTF-8");
}
function rupiahAdmin($value) {
    return "Rp " . number_format((float)$value, 0, ",", ".");
}
function labelAktivitasAdmin($jenis) {
    $labels = [
        "BARANG_MASUK" => "Barang Masuk",
        "DISTRIBUSI" => "Distribusi Stok",
        "PENJUALAN" => "Penjualan",
        "BARANG_KELUAR" => "Barang Keluar",
        "PENYESUAIAN" => "Penyesuaian Stok"
    ];
    return $labels[$jenis] ?? $jenis;
}
$namaAdmin = hAdmin($_SESSION["nama"] ?? "Admin");

$qTotalBarang = mysqli_query($conn, "SELECT COUNT(*) AS total FROM barang");
$qMasuk = mysqli_query($conn, "
    SELECT COALESCE(SUM(dbm.jumlah), 0) AS total
    FROM detail_barang_masuk dbm
    INNER JOIN barang_masuk bm ON bm.id_masuk = dbm.id_masuk
    WHERE MONTH(bm.tanggal_masuk) = MONTH(CURDATE()) AND YEAR(bm.tanggal_masuk) = YEAR(CURDATE())
");
$qKeluar = mysqli_query($conn, "
    SELECT COALESCE(SUM(dbk.jumlah), 0) AS total
    FROM detail_barang_keluar dbk
    INNER JOIN barang_keluar bk ON bk.id_keluar = dbk.id_keluar
    WHERE MONTH(bk.tanggal_keluar) = MONTH(CURDATE()) AND YEAR(bk.tanggal_keluar) = YEAR(CURDATE())
");
$qRevenue = mysqli_query($conn, "
    SELECT COALESCE(SUM(total), 0) AS total
    FROM transaksi
    WHERE status = 'SELESAI'
      AND MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())
");
foreach ([$qTotalBarang, $qMasuk, $qKeluar, $qRevenue] as $q) {
    if (!$q) die("Gagal mengambil ringkasan dashboard: " . mysqli_error($conn));
}
$totalBarang = (int)mysqli_fetch_assoc($qTotalBarang)["total"];
$totalMasuk = (int)mysqli_fetch_assoc($qMasuk)["total"];
$totalKeluar = (int)mysqli_fetch_assoc($qKeluar)["total"];
$totalRevenue = (float)mysqli_fetch_assoc($qRevenue)["total"];

$qAktivitas = mysqli_query($conn, "
    SELECT rs.jenis, rs.jumlah, rs.tanggal, rs.lokasi, b.nama_barang, u.nama AS nama_user
    FROM riwayat_stok rs
    LEFT JOIN barang b ON b.id_barang = rs.id_barang
    LEFT JOIN users u ON u.id_user = rs.id_user
    ORDER BY rs.tanggal DESC, rs.id_riwayat DESC
    LIMIT 6
");
$qPrioritas = mysqli_query($conn, "
    SELECT nama_barang, sku, stok_gudang, stok_kasir
    FROM barang
    WHERE stok_gudang <= 10
    ORDER BY stok_gudang ASC, nama_barang ASC
    LIMIT 5
");
$qTrend = mysqli_query($conn, "
    SELECT DATE(tanggal) AS hari,
           SUM(CASE WHEN jenis = 'BARANG_MASUK' THEN jumlah ELSE 0 END) AS masuk,
           SUM(CASE WHEN jenis = 'BARANG_KELUAR' THEN jumlah ELSE 0 END) AS keluar
    FROM riwayat_stok
    WHERE tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
      AND tanggal < DATE_ADD(CURDATE(), INTERVAL 1 DAY)
    GROUP BY DATE(tanggal)
    ORDER BY hari ASC
");
if (!$qAktivitas || !$qPrioritas || !$qTrend) die("Gagal mengambil data aktivitas dashboard: " . mysqli_error($conn));

$trendByDate = [];
while ($r = mysqli_fetch_assoc($qTrend)) $trendByDate[$r["hari"]] = $r;
$trend = [];
$maxTrend = 1;
for ($i = 6; $i >= 0; $i--) {
    $date = date("Y-m-d", strtotime("-$i day"));
    $masuk = (int)($trendByDate[$date]["masuk"] ?? 0);
    $keluar = (int)($trendByDate[$date]["keluar"] ?? 0);
    $maxTrend = max($maxTrend, $masuk, $keluar);
    $trend[] = ["label" => date("D", strtotime($date)), "masuk" => $masuk, "keluar" => $keluar];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | TransiStock</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="admin-page admin-dashboard-v2">
<div class="dashboard-container">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <img src="../assets/images/logo-transistock.webp" alt="Logo TransiStock" class="sidebar-logo">
            <h2>TransiStock</h2><p>Admin Panel</p>
        </div>
        <nav class="sidebar-menu">
            <a href="dashboard.php" class="active">Dashboard</a>
            <a href="kategori/index.php">Manajemen Kategori</a>
            <a href="supplier/index.php">Manajemen Supplier</a>
            <a href="barang/index.php">Manajemen Barang</a>
            <a href="barang_masuk/index.php">Barang Masuk</a>
            <a href="distribusi/index.php">Distribusi Stok</a>
            <a href="barang_keluar/index.php">Barang Keluar</a>
            <a href="notifikasi/index.php">Notifikasi</a>
            <a href="pengaturan/index.php">Profil & Pengaturan</a>
        </nav>
        <div class="sidebar-footer"><a href="logout.php">Logout</a></div>
    </aside>

    <main class="main-content">
     <header class="dashboard-header manager-v2-header">
    <div>
        <h1>Dashboard</h1>
        <p>
            Selamat datang, <?= $namaAdmin ?>!
        </p>
    </div>

    <div class="manager-v2-user">
        <span class="manager-v2-avatar">
            <?= strtoupper(substr($namaAdmin, 0, 1)) ?>
        </span>
        <span>
            <strong><?= $namaAdmin ?></strong>
            <small>Admin</small>
        </span>
    </div>
</header>
        <section class="manager-v2-kpis admin-v2-kpis">
            <article class="manager-v2-kpi"><div class="manager-v2-kpi-top"><span>Total Items</span><span class="manager-v2-kpi-icon blue">▦</span></div><strong><?= number_format($totalBarang, 0, ",", ".") ?></strong><small>Jumlah produk terdaftar</small></article>
            <article class="manager-v2-kpi"><div class="manager-v2-kpi-top"><span>Incoming</span><span class="manager-v2-kpi-icon green">↓</span></div><strong><?= number_format($totalMasuk, 0, ",", ".") ?></strong><small>Unit masuk bulan ini</small></article>
            <article class="manager-v2-kpi"><div class="manager-v2-kpi-top"><span>Outgoing</span><span class="manager-v2-kpi-icon amber">↑</span></div><strong><?= number_format($totalKeluar, 0, ",", ".") ?></strong><small>Unit keluar bulan ini</small></article>
            <article class="manager-v2-kpi"><div class="manager-v2-kpi-top"><span>Total Revenue</span><span class="manager-v2-kpi-icon blue">Rp</span></div><strong class="manager-v2-currency"><?= rupiahAdmin($totalRevenue) ?></strong><small>Pendapatan transaksi selesai bulan ini</small></article>
        </section>

        <section class="manager-v2-main-grid">
            <article class="manager-v2-panel manager-v2-chart-panel">
                <div class="manager-v2-panel-heading"><div><h3>Arus Stok Produk</h3><p>Pergerakan barang masuk dan keluar · 7 hari terakhir</p></div><div class="manager-v2-legend"><span><i class="in"></i>Masuk</span><span><i class="out"></i>Keluar</span></div></div>
                <div class="manager-v2-chart">
                    <?php foreach ($trend as $day): ?>
                    <div class="manager-v2-chart-day"><div class="manager-v2-bars"><span class="manager-v2-bar in" style="height:<?= max(3, (int)round($day["masuk"] / $maxTrend * 100)) ?>%" title="Masuk: <?= $day["masuk"] ?>"></span><span class="manager-v2-bar out" style="height:<?= max(3, (int)round($day["keluar"] / $maxTrend * 100)) ?>%" title="Keluar: <?= $day["keluar"] ?>"></span></div><small><?= hAdmin($day["label"]) ?></small></div>
                    <?php endforeach; ?>
                </div>
                <div class="manager-v2-chart-foot"><span>Jumlah unit dari riwayat stok tercatat</span><a href="barang_masuk/index.php">Kelola barang masuk</a></div>
            </article>
            <article class="manager-v2-panel manager-v2-activity-panel">
                <div class="manager-v2-panel-heading"><div><h3>Aktivitas Terkini</h3><p>Catatan perubahan stok terbaru</p></div><a href="notifikasi/index.php">Notifikasi</a></div>
                <div class="manager-v2-activity-list">
                    <?php if (mysqli_num_rows($qAktivitas) > 0): ?>
                        <?php while ($a = mysqli_fetch_assoc($qAktivitas)): ?>
                        <div class="manager-v2-activity"><span class="manager-v2-activity-dot"></span><div><strong><?= hAdmin(labelAktivitasAdmin($a["jenis"])) ?> · <?= hAdmin($a["nama_barang"]) ?></strong><p><?= number_format((int)$a["jumlah"], 0, ",", ".") ?> unit · <?= hAdmin($a["nama_user"]) ?></p><small><?= hAdmin(date("d M, H:i", strtotime($a["tanggal"]))) ?></small></div></div>
                        <?php endwhile; ?>
                    <?php else: ?><div class="manager-v2-empty">Belum ada aktivitas operasional.</div><?php endif; ?>
                </div>
            </article>
        </section>

        <section class="manager-v2-panel manager-v2-priority">
            <div class="manager-v2-panel-heading"><div><h3>Inventaris Prioritas</h3><p>Barang yang perlu segera diperiksa atau diisi ulang</p></div><a href="barang/index.php">Lihat semua barang</a></div>
            <div class="table-responsive"><table class="manager-v2-table"><thead><tr><th>Nama Barang</th><th>SKU</th><th>Stok Gudang</th><th>Stok Kasir</th><th>Status</th></tr></thead><tbody>
            <?php if (mysqli_num_rows($qPrioritas) > 0): ?>
                <?php while ($p = mysqli_fetch_assoc($qPrioritas)): ?>
                <tr><td><strong><?= hAdmin($p["nama_barang"]) ?></strong></td><td><?= hAdmin($p["sku"]) ?></td><td><?= number_format((int)$p["stok_gudang"], 0, ",", ".") ?></td><td><?= number_format((int)$p["stok_kasir"], 0, ",", ".") ?></td><td><span class="manager-v2-status <?= (int)$p["stok_gudang"] === 0 ? "critical" : "warning" ?>"><?= (int)$p["stok_gudang"] === 0 ? "Habis" : "Menipis" ?></span></td></tr>
                <?php endwhile; ?>
            <?php else: ?><tr><td colspan="5" class="manager-v2-empty">Tidak ada barang dengan stok gudang menipis atau habis.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>
    </main>
</div>

<script src="../assets/js/card-tables.js"></script>
</body>
</html>

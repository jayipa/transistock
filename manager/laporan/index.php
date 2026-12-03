
<?php
session_start();

require_once "../../config/koneksi.php";

// Proteksi halaman Manager
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "manager"
) {
    header("Location: ../login.php");
    exit;
}

// ==============================
// FILTER TANGGAL
// ==============================

$tanggalMulai = trim($_GET["tanggal_mulai"] ?? "");
$tanggalAkhir = trim($_GET["tanggal_akhir"] ?? "");

$error = "";
$filterAktif = false;

function validasiTanggalLaporan($tanggal)
{
    $date = DateTime::createFromFormat("!Y-m-d", $tanggal);

    return $date &&
        $date->format("Y-m-d") === $tanggal;
}

if ($tanggalMulai !== "" || $tanggalAkhir !== "") {

    if (
        $tanggalMulai === "" ||
        $tanggalAkhir === "" ||
        !validasiTanggalLaporan($tanggalMulai) ||
        !validasiTanggalLaporan($tanggalAkhir)
    ) {
        $error = "Silakan isi periode tanggal dengan benar.";

    } elseif ($tanggalMulai > $tanggalAkhir) {

        $error = "Tanggal mulai tidak boleh melebihi tanggal akhir.";

    } else {

        $filterAktif = true;
    }
}

// ==============================
// NAMA MANAGER
// ==============================

$namaManager = htmlspecialchars(
    $_SESSION["nama"] ?? "Manager",
    ENT_QUOTES,
    "UTF-8"
);

// ==============================
// NILAI AWAL RINGKASAN
// ==============================

$totalTransaksi = 0;
$totalPendapatan = 0;
$totalBarangMasuk = 0;
$totalDistribusi = 0;
$totalBarangKeluar = 0;

$totalItemMasuk = 0;
$totalItemDistribusi = 0;
$totalItemKeluar = 0;

$resultAktivitas = false;

// ==============================
// QUERY LAPORAN
// ==============================

if ($error === "") {

    $kondisiTanggal = "";

    if ($filterAktif) {
        $kondisiTanggal = " AND DATE(%s) BETWEEN ? AND ?";
    }

    // ------------------------------
    // LAPORAN PENJUALAN
    // ------------------------------

    $sqlPenjualan = "
        SELECT
            COUNT(*) AS total_transaksi,
            COALESCE(SUM(total), 0) AS total_pendapatan
        FROM transaksi
        WHERE status = 'SELESAI'
    ";

    if ($filterAktif) {
        $sqlPenjualan .= " AND DATE(tanggal) BETWEEN ? AND ?";
    }

    $stmtPenjualan = mysqli_prepare($conn, $sqlPenjualan);

    if (!$stmtPenjualan) {
        die("Gagal mengambil laporan penjualan: " . mysqli_error($conn));
    }

    if ($filterAktif) {
        mysqli_stmt_bind_param(
            $stmtPenjualan,
            "ss",
            $tanggalMulai,
            $tanggalAkhir
        );
    }

    mysqli_stmt_execute($stmtPenjualan);

    $resultPenjualan = mysqli_stmt_get_result($stmtPenjualan);
    $dataPenjualan = mysqli_fetch_assoc($resultPenjualan);

    $totalTransaksi = (int) $dataPenjualan["total_transaksi"];
    $totalPendapatan = (float) $dataPenjualan["total_pendapatan"];

    mysqli_stmt_close($stmtPenjualan);

    // ------------------------------
    // LAPORAN BARANG MASUK
    // ------------------------------

    $sqlMasuk = "
        SELECT
            COUNT(DISTINCT bm.id_masuk) AS total_transaksi,
            COALESCE(SUM(dbm.jumlah), 0) AS total_item
        FROM barang_masuk bm
        LEFT JOIN detail_barang_masuk dbm
            ON bm.id_masuk = dbm.id_masuk
        WHERE 1 = 1
    ";

    if ($filterAktif) {
        $sqlMasuk .= " AND DATE(bm.tanggal_masuk) BETWEEN ? AND ?";
    }

    $stmtMasuk = mysqli_prepare($conn, $sqlMasuk);

    if (!$stmtMasuk) {
        die("Gagal mengambil laporan barang masuk: " . mysqli_error($conn));
    }

    if ($filterAktif) {
        mysqli_stmt_bind_param(
            $stmtMasuk,
            "ss",
            $tanggalMulai,
            $tanggalAkhir
        );
    }

    mysqli_stmt_execute($stmtMasuk);

    $resultMasuk = mysqli_stmt_get_result($stmtMasuk);
    $dataMasuk = mysqli_fetch_assoc($resultMasuk);

    $totalBarangMasuk = (int) $dataMasuk["total_transaksi"];
    $totalItemMasuk = (int) $dataMasuk["total_item"];

    mysqli_stmt_close($stmtMasuk);

    // ------------------------------
    // LAPORAN DISTRIBUSI
    // ------------------------------

    $sqlDistribusi = "
        SELECT
            COUNT(DISTINCT d.id_distribusi) AS total_transaksi,
            COALESCE(SUM(dd.jumlah), 0) AS total_item
        FROM distribusi_stok d
        LEFT JOIN detail_distribusi dd
            ON d.id_distribusi = dd.id_distribusi
        WHERE 1 = 1
    ";

    if ($filterAktif) {
        $sqlDistribusi .= " AND DATE(d.tanggal_distribusi) BETWEEN ? AND ?";
    }

    $stmtDistribusi = mysqli_prepare($conn, $sqlDistribusi);

    if (!$stmtDistribusi) {
        die("Gagal mengambil laporan distribusi: " . mysqli_error($conn));
    }

    if ($filterAktif) {
        mysqli_stmt_bind_param(
            $stmtDistribusi,
            "ss",
            $tanggalMulai,
            $tanggalAkhir
        );
    }

    mysqli_stmt_execute($stmtDistribusi);

    $resultDistribusi = mysqli_stmt_get_result($stmtDistribusi);
    $dataDistribusi = mysqli_fetch_assoc($resultDistribusi);

    $totalDistribusi = (int) $dataDistribusi["total_transaksi"];
    $totalItemDistribusi = (int) $dataDistribusi["total_item"];

    mysqli_stmt_close($stmtDistribusi);

    // ------------------------------
    // LAPORAN BARANG KELUAR
    // ------------------------------

    $sqlKeluar = "
        SELECT
            COUNT(DISTINCT bk.id_keluar) AS total_transaksi,
            COALESCE(SUM(dbk.jumlah), 0) AS total_item
        FROM barang_keluar bk
        LEFT JOIN detail_barang_keluar dbk
            ON bk.id_keluar = dbk.id_keluar
        WHERE 1 = 1
    ";

    if ($filterAktif) {
        $sqlKeluar .= " AND DATE(bk.tanggal_keluar) BETWEEN ? AND ?";
    }

    $stmtKeluar = mysqli_prepare($conn, $sqlKeluar);

    if (!$stmtKeluar) {
        die("Gagal mengambil laporan barang keluar: " . mysqli_error($conn));
    }

    if ($filterAktif) {
        mysqli_stmt_bind_param(
            $stmtKeluar,
            "ss",
            $tanggalMulai,
            $tanggalAkhir
        );
    }

    mysqli_stmt_execute($stmtKeluar);

    $resultKeluar = mysqli_stmt_get_result($stmtKeluar);
    $dataKeluar = mysqli_fetch_assoc($resultKeluar);

    $totalBarangKeluar = (int) $dataKeluar["total_transaksi"];
    $totalItemKeluar = (int) $dataKeluar["total_item"];

    mysqli_stmt_close($stmtKeluar);

    // ------------------------------
    // RIWAYAT AKTIVITAS OPERASIONAL
    // ------------------------------

    $sqlAktivitas = "
        SELECT
            rs.jenis,
            rs.lokasi,
            rs.jumlah,
            rs.keterangan,
            rs.tanggal,
            b.nama_barang,
            u.nama AS nama_user
        FROM riwayat_stok rs
        LEFT JOIN barang b
            ON rs.id_barang = b.id_barang
        LEFT JOIN users u
            ON rs.id_user = u.id_user
        WHERE 1 = 1
    ";

    if ($filterAktif) {
        $sqlAktivitas .= " AND DATE(rs.tanggal) BETWEEN ? AND ?";
    }

    $sqlAktivitas .= "
        ORDER BY rs.tanggal DESC, rs.id_riwayat DESC
        LIMIT 100
    ";

    $stmtAktivitas = mysqli_prepare($conn, $sqlAktivitas);

    if (!$stmtAktivitas) {
        die("Gagal mengambil aktivitas operasional: " . mysqli_error($conn));
    }

    if ($filterAktif) {
        mysqli_stmt_bind_param(
            $stmtAktivitas,
            "ss",
            $tanggalMulai,
            $tanggalAkhir
        );
    }

    mysqli_stmt_execute($stmtAktivitas);

    $resultAktivitas = mysqli_stmt_get_result($stmtAktivitas);
}

// ==============================
// FORMAT DATA
// ==============================

function rupiahLaporan($angka)
{
    return "Rp " . number_format(
        (float) $angka,
        0,
        ",",
        "."
    );
}

function jenisAktivitasLaporan($jenis)
{
    $daftar = [
        "BARANG_MASUK" => "Barang Masuk",
        "DISTRIBUSI" => "Distribusi Stok",
        "PENJUALAN" => "Penjualan",
        "BARANG_KELUAR" => "Barang Keluar",
        "PENYESUAIAN" => "Penyesuaian Stok"
    ];

    return $daftar[$jenis] ?? $jenis;
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Operasional | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="manager-page">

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

                <p>Manager Panel</p>

            </div>

            <nav class="sidebar-menu">

                <a href="../dashboard.php">
                    Dashboard
                </a>

                <a href="../monitoring_stok/index.php">
                    Monitoring Stok
                </a>

                <a href="../performa_produk/index.php">
                    Performa Produk
                </a>

                <a href="index.php" class="active">
                    Laporan Operasional
                </a>

                <a href="../riwayat/index.php">
                    Riwayat Operasional
                </a>

                <a href="../export/index.php">
                    Export Data
                </a>

                <a href="../pengaturan/index.php">
                    Pengaturan Akun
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
                    <h1>Laporan Operasional</h1>
                    <p>
                        Ringkasan aktivitas penjualan dan inventaris TransiStock.
                    </p>
                </div>

                <div class="admin-profile">
                    <span>Manager: <?= $namaManager ?></span>
                </div>

            </header>

            <!-- FILTER PERIODE -->
            <section class="dashboard-information">

                <h2>Filter Periode Laporan</h2>

                <form method="GET" action="">

                    <div class="form-group">

                        <label for="tanggal_mulai">
                            Tanggal Mulai
                        </label>

                        <input
                            type="date"
                            id="tanggal_mulai"
                            name="tanggal_mulai"
                            value="<?= htmlspecialchars(
                                $tanggalMulai,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label for="tanggal_akhir">
                            Tanggal Akhir
                        </label>

                        <input
                            type="date"
                            id="tanggal_akhir"
                            name="tanggal_akhir"
                            value="<?= htmlspecialchars(
                                $tanggalAkhir,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="form-actions">

                        <button type="submit" class="btn btn-primary">
                            Tampilkan Laporan
                        </button>

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </form>

                <?php if ($error !== ""): ?>

                    <div class="notifikasi error">
                        <?= htmlspecialchars(
                            $error,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </div>

                <?php endif; ?>

            </section>

            <?php if ($error === ""): ?>

                <!-- RINGKASAN PENJUALAN -->
                <section class="dashboard-statistics">

                    <div class="stat-card">
                        <h3>Transaksi Selesai</h3>
                        <p>
                            <?= number_format(
                                $totalTransaksi,
                                0,
                                ",",
                                "."
                            ) ?>
                        </p>
                    </div>

                    <div class="stat-card">
                        <h3>Total Pendapatan</h3>
                        <p>
                            <?= rupiahLaporan($totalPendapatan) ?>
                        </p>
                    </div>

                    <div class="stat-card">
                        <h3>Barang Masuk</h3>
                        <p>
                            <?= number_format(
                                $totalItemMasuk,
                                0,
                                ",",
                                "."
                            ) ?>
                        </p>
                    </div>

                    <div class="stat-card">
                        <h3>Distribusi Stok</h3>
                        <p>
                            <?= number_format(
                                $totalItemDistribusi,
                                0,
                                ",",
                                "."
                            ) ?>
                        </p>
                    </div>

                    <div class="stat-card">
                        <h3>Barang Keluar</h3>
                        <p>
                            <?= number_format(
                                $totalItemKeluar,
                                0,
                                ",",
                                "."
                            ) ?>
                        </p>
                    </div>

                </section>

                <!-- DETAIL TRANSAKSI OPERASIONAL -->
                <section class="dashboard-information">

                    <h2>Ringkasan Aktivitas Operasional</h2>

                    <div class="table-container">

                        <table>

                            <thead>
                                <tr>
                                    <th>Jenis Aktivitas</th>
                                    <th>Jumlah Transaksi</th>
                                    <th>Total Barang</th>
                                </tr>
                            </thead>

                            <tbody>

                                <tr>
                                    <td>Penjualan Selesai</td>
                                    <td>
                                        <?= number_format($totalTransaksi, 0, ",", ".") ?>
                                    </td>
                                    <td>-</td>
                                </tr>

                                <tr>
                                    <td>Barang Masuk</td>
                                    <td>
                                        <?= number_format($totalBarangMasuk, 0, ",", ".") ?>
                                    </td>
                                    <td>
                                        <?= number_format($totalItemMasuk, 0, ",", ".") ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td>Distribusi Stok</td>
                                    <td>
                                        <?= number_format($totalDistribusi, 0, ",", ".") ?>
                                    </td>
                                    <td>
                                        <?= number_format($totalItemDistribusi, 0, ",", ".") ?>
                                    </td>
                                </tr>

                                <tr>
                                    <td>Barang Keluar</td>
                                    <td>
                                        <?= number_format($totalBarangKeluar, 0, ",", ".") ?>
                                    </td>
                                    <td>
                                        <?= number_format($totalItemKeluar, 0, ",", ".") ?>
                                    </td>
                                </tr>

                            </tbody>

                        </table>

                    </div>

                </section>

                <!-- RIWAYAT AKTIVITAS -->
                <section class="dashboard-information">

                    <h2>Detail Aktivitas Operasional</h2>

                    <p>
                        Menampilkan maksimal 100 aktivitas terbaru
                        berdasarkan periode yang dipilih.
                    </p>

                    <div class="table-container">

                        <table>

                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Aktivitas</th>
                                    <th>Nama Barang</th>
                                    <th>Lokasi</th>
                                    <th>Jumlah</th>
                                    <th>Pengguna</th>
                                    <th>Keterangan</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (
                                    $resultAktivitas &&
                                    mysqli_num_rows($resultAktivitas) > 0
                                ): ?>

                                    <?php $no = 1; ?>

                                    <?php while (
                                        $aktivitas = mysqli_fetch_assoc($resultAktivitas)
                                    ): ?>

                                        <tr>

                                            <td><?= $no++ ?></td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    jenisAktivitasLaporan($aktivitas["jenis"]),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $aktivitas["nama_barang"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $aktivitas["lokasi"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= number_format(
                                                    (int)$aktivitas["jumlah"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $aktivitas["nama_user"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $aktivitas["keterangan"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    date(
                                                        "d-m-Y H:i",
                                                        strtotime($aktivitas["tanggal"])
                                                    ),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="8">
                                            Belum ada aktivitas operasional pada periode ini.
                                        </td>
                                    </tr>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </section>

            <?php endif; ?>

        </main>

    </div>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

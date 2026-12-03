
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
// FILTER PERIODE
// ==============================

$tanggalMulai = trim($_GET["tanggal_mulai"] ?? "");
$tanggalAkhir = trim($_GET["tanggal_akhir"] ?? "");

$error = "";
$filterAktif = false;

$formatTanggal = '/^\d{4}-\d{2}-\d{2}$/';

if ($tanggalMulai !== "" || $tanggalAkhir !== "") {

    if (
        $tanggalMulai === "" ||
        $tanggalAkhir === "" ||
        !preg_match($formatTanggal, $tanggalMulai) ||
        !preg_match($formatTanggal, $tanggalAkhir)
    ) {
        $error = "Silakan isi tanggal mulai dan tanggal akhir dengan benar.";
    } else {

        $dateMulai = DateTime::createFromFormat("!Y-m-d", $tanggalMulai);
        $dateAkhir = DateTime::createFromFormat("!Y-m-d", $tanggalAkhir);

        if (
            !$dateMulai ||
            !$dateAkhir ||
            $dateMulai->format("Y-m-d") !== $tanggalMulai ||
            $dateAkhir->format("Y-m-d") !== $tanggalAkhir
        ) {
            $error = "Format tanggal tidak valid.";
        } elseif ($tanggalMulai > $tanggalAkhir) {
            $error = "Tanggal mulai tidak boleh melebihi tanggal akhir.";
        } else {
            $filterAktif = true;
        }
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
// QUERY RINGKASAN PENJUALAN
// ==============================

$totalTerjual = 0;
$totalPendapatan = 0;

if ($error === "") {

    $sqlRingkasan = "
        SELECT
            COALESCE(SUM(dt.qty), 0) AS total_terjual,
            COALESCE(SUM(dt.subtotal), 0) AS total_pendapatan
        FROM detail_transaksi dt
        INNER JOIN transaksi t
            ON dt.id_transaksi = t.id_transaksi
        WHERE t.status = 'SELESAI'
    ";

    if ($filterAktif) {
        $sqlRingkasan .= " AND DATE(t.tanggal) BETWEEN ? AND ?";

        $stmtRingkasan = mysqli_prepare($conn, $sqlRingkasan);

        if (!$stmtRingkasan) {
            die("Gagal menyiapkan ringkasan: " . mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmtRingkasan,
            "ss",
            $tanggalMulai,
            $tanggalAkhir
        );

    } else {
        $stmtRingkasan = mysqli_prepare($conn, $sqlRingkasan);

        if (!$stmtRingkasan) {
            die("Gagal menyiapkan ringkasan: " . mysqli_error($conn));
        }
    }

    mysqli_stmt_execute($stmtRingkasan);

    $resultRingkasan = mysqli_stmt_get_result($stmtRingkasan);
    $ringkasan = mysqli_fetch_assoc($resultRingkasan);

    $totalTerjual = (int) $ringkasan["total_terjual"];
    $totalPendapatan = (float) $ringkasan["total_pendapatan"];

    mysqli_stmt_close($stmtRingkasan);
}

// ==============================
// QUERY PERFORMA PRODUK
// ==============================

$sqlProduk = "
    SELECT
        b.id_barang,
        b.nama_barang,
        b.sku,
        COALESCE(SUM(dt.qty), 0) AS jumlah_terjual,
        COALESCE(SUM(dt.subtotal), 0) AS total_pendapatan
    FROM barang b
    INNER JOIN detail_transaksi dt
        ON b.id_barang = dt.id_barang
    INNER JOIN transaksi t
        ON dt.id_transaksi = t.id_transaksi
    WHERE t.status = 'SELESAI'
";

if ($filterAktif) {
    $sqlProduk .= " AND DATE(t.tanggal) BETWEEN ? AND ?";
}

$sqlProduk .= "
    GROUP BY b.id_barang, b.nama_barang, b.sku
    ORDER BY jumlah_terjual DESC, total_pendapatan DESC
";

if ($error === "") {

    $stmtProduk = mysqli_prepare($conn, $sqlProduk);

    if (!$stmtProduk) {
        die("Gagal menyiapkan data performa produk: " . mysqli_error($conn));
    }

    if ($filterAktif) {
        mysqli_stmt_bind_param(
            $stmtProduk,
            "ss",
            $tanggalMulai,
            $tanggalAkhir
        );
    }

    mysqli_stmt_execute($stmtProduk);

    $resultProduk = mysqli_stmt_get_result($stmtProduk);

} else {
    $resultProduk = false;
}

// ==============================
// AMBIL 5 PRODUK TERLARIS
// ==============================

$produkTerlaris = [];

if ($resultProduk) {

    $nomor = 0;

    while ($produk = mysqli_fetch_assoc($resultProduk)) {

        $nomor++;

        if ($nomor <= 5) {
            $produkTerlaris[] = $produk;
        }
    }
}

// ==============================
// FORMAT RUPIAH
// ==============================

function formatRupiahManager($angka)
{
    return "Rp " . number_format(
        (float) $angka,
        0,
        ",",
        "."
    );
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Performa Produk | TransiStock</title>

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

                <a href="index.php" class="active">
                    Performa Produk
                </a>

                <a href="../laporan/index.php">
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
                    <h1>Performa Produk</h1>
                    <p>
                        Analisis produk terlaris dan pendapatan penjualan.
                    </p>
                </div>

                <div class="admin-profile">
                    <span>Manager: <?= $namaManager ?></span>
                </div>

            </header>

            <!-- FILTER TANGGAL -->
            <section class="dashboard-information">

                <h2>Filter Periode Penjualan</h2>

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
                            Terapkan Filter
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

                        <h3>Total Produk Terjual</h3>

                        <p>
                            <?= number_format(
                                $totalTerjual,
                                0,
                                ",",
                                "."
                            ) ?>
                        </p>

                    </div>

                    <div class="stat-card">

                        <h3>Total Pendapatan</h3>

                        <p>
                            <?= formatRupiahManager($totalPendapatan) ?>
                        </p>

                    </div>

                    <div class="stat-card">

                        <h3>Produk Terlaris</h3>

                        <p>
                            <?= count($produkTerlaris) > 0
                                ? htmlspecialchars(
                                    $produkTerlaris[0]["nama_barang"],
                                    ENT_QUOTES,
                                    "UTF-8"
                                )
                                : "-" ?>
                        </p>

                    </div>

                </section>

                <!-- TABEL PRODUK TERLARIS -->
                <section class="dashboard-information">

                    <h2>5 Produk Terlaris</h2>

                    <div class="table-container">

                        <table>

                            <thead>
                                <tr>
                                    <th>Peringkat</th>
                                    <th>Nama Produk</th>
                                    <th>SKU</th>
                                    <th>Jumlah Terjual</th>
                                    <th>Total Pendapatan</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (count($produkTerlaris) > 0): ?>

                                    <?php $no = 1; ?>

                                    <?php foreach ($produkTerlaris as $produk): ?>

                                        <tr>

                                            <td>
                                                <?= $no++ ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $produk["nama_barang"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $produk["sku"],
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= number_format(
                                                    (int)$produk["jumlah_terjual"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= formatRupiahManager(
                                                    $produk["total_pendapatan"]
                                                ) ?>
                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="5">
                                            Belum ada data penjualan pada periode ini.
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

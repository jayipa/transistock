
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
// PENCARIAN BARANG
// ==============================

$pencarian = trim($_GET["cari"] ?? "");

if ($pencarian !== "") {

    $keyword = "%" . $pencarian . "%";

    $stmtBarang = mysqli_prepare(
        $conn,
        "SELECT
            b.id_barang,
            b.nama_barang,
            b.sku,
            b.stok_gudang,
            b.stok_kasir,
            k.nama_kategori
         FROM barang b
         LEFT JOIN kategori k
            ON b.id_kategori = k.id_kategori
         WHERE b.nama_barang LIKE ?
            OR b.sku LIKE ?
         ORDER BY b.nama_barang ASC"
    );

    if (!$stmtBarang) {
        die("Gagal menyiapkan pencarian barang: " . mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmtBarang,
        "ss",
        $keyword,
        $keyword
    );

    mysqli_stmt_execute($stmtBarang);

    $resultBarang = mysqli_stmt_get_result($stmtBarang);

} else {

    $resultBarang = mysqli_query(
        $conn,
        "SELECT
            b.id_barang,
            b.nama_barang,
            b.sku,
            b.stok_gudang,
            b.stok_kasir,
            k.nama_kategori
         FROM barang b
         LEFT JOIN kategori k
            ON b.id_kategori = k.id_kategori
         ORDER BY b.nama_barang ASC"
    );

    if (!$resultBarang) {
        die("Gagal mengambil data barang: " . mysqli_error($conn));
    }
}

// ==============================
// RINGKASAN STOK
// ==============================

$queryRingkasan = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total_produk,
        COALESCE(SUM(stok_gudang), 0) AS total_gudang,
        COALESCE(SUM(stok_kasir), 0) AS total_kasir,
        COALESCE(SUM(
            CASE
                WHEN stok_gudang = 0 THEN 1
                ELSE 0
            END
        ), 0) AS stok_habis,
        COALESCE(SUM(
            CASE
                WHEN stok_gudang BETWEEN 1 AND 10 THEN 1
                ELSE 0
            END
        ), 0) AS stok_menipis
     FROM barang"
);

if (!$queryRingkasan) {
    die("Gagal mengambil ringkasan stok: " . mysqli_error($conn));
}

$ringkasan = mysqli_fetch_assoc($queryRingkasan);

// ==============================
// NAMA MANAGER
// ==============================

$namaManager = htmlspecialchars(
    $_SESSION["nama"] ?? "Manager",
    ENT_QUOTES,
    "UTF-8"
);

// ==============================
// STATUS STOK
// ==============================

function statusStokManager($stok)
{
    $stok = (int) $stok;

    if ($stok === 0) {
        return [
            "label" => "Stok Habis",
            "class" => "status-habis"
        ];
    }

    if ($stok <= 10) {
        return [
            "label" => "Stok Menipis",
            "class" => "status-menipis"
        ];
    }

    return [
        "label" => "Stok Aman",
        "class" => "status-aman"
    ];
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Monitoring Stok | TransiStock</title>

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

                <a href="index.php" class="active">
                    Monitoring Stok
                </a>

                <a href="../performa_produk/index.php">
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
                    <h1>Monitoring Stok</h1>
                    <p>Pantau ketersediaan persediaan barang TransiStock.</p>
                </div>

                <div class="admin-profile">
                    <span>Manager: <?= $namaManager ?></span>
                </div>

            </header>

            <!-- RINGKASAN STOK -->
            <section class="dashboard-statistics">

                <div class="stat-card">
                    <h3>Total Produk</h3>
                    <p>
                        <?= number_format((int)$ringkasan["total_produk"], 0, ",", ".") ?>
                    </p>
                </div>

                <div class="stat-card">
                    <h3>Total Stok Gudang</h3>
                    <p>
                        <?= number_format((int)$ringkasan["total_gudang"], 0, ",", ".") ?>
                    </p>
                </div>

                <div class="stat-card">
                    <h3>Total Stok Kasir</h3>
                    <p>
                        <?= number_format((int)$ringkasan["total_kasir"], 0, ",", ".") ?>
                    </p>
                </div>

                <div class="stat-card">
                    <h3>Produk Stok Menipis</h3>
                    <p>
                        <?= number_format((int)$ringkasan["stok_menipis"], 0, ",", ".") ?>
                    </p>
                </div>

                <div class="stat-card">
                    <h3>Produk Stok Habis</h3>
                    <p>
                        <?= number_format((int)$ringkasan["stok_habis"], 0, ",", ".") ?>
                    </p>
                </div>

            </section>

            <!-- DAFTAR BARANG -->
            <section class="dashboard-information">

                <h2>Daftar Persediaan Barang</h2>

                <!-- PENCARIAN -->
                <form method="GET" action="" class="search-form">

                    <div class="form-group">

                        <input
                            type="text"
                            name="cari"
                            placeholder="Cari nama barang atau SKU..."
                            value="<?= htmlspecialchars(
                                $pencarian,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="form-actions">

                        <button type="submit" class="btn btn-primary">
                            Cari Barang
                        </button>

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </form>

                <!-- TABEL BARANG -->
                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Barang</th>
                                <th>SKU</th>
                                <th>Kategori</th>
                                <th>Stok Gudang</th>
                                <th>Stok Kasir</th>
                                <th>Total Stok</th>
                                <th>Status Stok Gudang</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($resultBarang) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($barang = mysqli_fetch_assoc($resultBarang)): ?>

                                    <?php
                                    $stokGudang = (int) $barang["stok_gudang"];
                                    $stokKasir = (int) $barang["stok_kasir"];
                                    $totalStok = $stokGudang + $stokKasir;

                                    $status = statusStokManager($stokGudang);
                                    ?>

                                    <tr>

                                        <td><?= $no++ ?></td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $barang["nama_barang"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $barang["sku"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $barang["nama_kategori"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= number_format($stokGudang, 0, ",", ".") ?>
                                        </td>

                                        <td>
                                            <?= number_format($stokKasir, 0, ",", ".") ?>
                                        </td>

                                        <td>
                                            <?= number_format($totalStok, 0, ",", ".") ?>
                                        </td>

                                        <td>
                                            <span class="<?= $status["class"] ?>">
                                                <?= $status["label"] ?>
                                            </span>
                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="8">
                                        <?= $pencarian !== ""
                                            ? "Barang yang dicari tidak ditemukan."
                                            : "Belum ada data barang." ?>
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <p>
                    <small>
                        Status stok ditentukan berdasarkan jumlah stok gudang.
                        Stok kasir tetap ditampilkan sebagai informasi tambahan.
                    </small>
                </p>

            </section>

        </main>

    </div>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>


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

$idUser = (int) $_SESSION["id_user"];

// ==============================
// FILTER RIWAYAT TRANSAKSI
// ==============================

$keyword = trim($_GET["keyword"] ?? "");
$tanggalMulai = trim($_GET["tanggal_mulai"] ?? "");
$tanggalAkhir = trim($_GET["tanggal_akhir"] ?? "");

$error = "";

$validTanggalMulai = $tanggalMulai === "" ||
    (DateTime::createFromFormat("Y-m-d", $tanggalMulai) &&
     DateTime::createFromFormat("Y-m-d", $tanggalMulai)->format("Y-m-d") === $tanggalMulai);

$validTanggalAkhir = $tanggalAkhir === "" ||
    (DateTime::createFromFormat("Y-m-d", $tanggalAkhir) &&
     DateTime::createFromFormat("Y-m-d", $tanggalAkhir)->format("Y-m-d") === $tanggalAkhir);

if (!$validTanggalMulai || !$validTanggalAkhir) {
    $error = "Format tanggal tidak valid.";
} elseif (
    $tanggalMulai !== "" &&
    $tanggalAkhir !== "" &&
    $tanggalMulai > $tanggalAkhir
) {
    $error = "Tanggal awal tidak boleh melebihi tanggal akhir.";
}

// ==============================
// DATA RINGKASAN TRANSAKSI
// ==============================

$stmtRingkasan = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS total_transaksi,
        COALESCE(SUM(total), 0) AS total_pendapatan
     FROM transaksi
     WHERE id_user = ?
     AND status = 'SELESAI'"
);

mysqli_stmt_bind_param($stmtRingkasan, "i", $idUser);
mysqli_stmt_execute($stmtRingkasan);

$resultRingkasan = mysqli_stmt_get_result($stmtRingkasan);
$ringkasan = mysqli_fetch_assoc($resultRingkasan);

mysqli_stmt_close($stmtRingkasan);

// ==============================
// DATA TRANSAKSI BERDASARKAN FILTER
// ==============================

$daftarTransaksi = [];

if ($error === "") {

    $pencarian = "%" . $keyword . "%";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            t.id_transaksi,
            t.kode_transaksi,
            t.tanggal,
            t.total,
            t.metode_pembayaran,
            t.status,
            COUNT(d.id_detail) AS jumlah_jenis_produk,
            COALESCE(SUM(d.qty), 0) AS total_item
         FROM transaksi t
         LEFT JOIN detail_transaksi d
            ON t.id_transaksi = d.id_transaksi
         WHERE t.id_user = ?
         AND t.kode_transaksi LIKE ?
         AND (? = '' OR DATE(t.tanggal) >= ?)
         AND (? = '' OR DATE(t.tanggal) <= ?)
         GROUP BY
            t.id_transaksi,
            t.kode_transaksi,
            t.tanggal,
            t.total,
            t.metode_pembayaran,
            t.status
         ORDER BY t.tanggal DESC
         LIMIT 100"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "isssss",
        $idUser,
        $pencarian,
        $tanggalMulai,
        $tanggalMulai,
        $tanggalAkhir,
        $tanggalAkhir
    );

    mysqli_stmt_execute($stmt);

    $resultTransaksi = mysqli_stmt_get_result($stmt);

    while ($row = mysqli_fetch_assoc($resultTransaksi)) {
        $daftarTransaksi[] = $row;
    }

    mysqli_stmt_close($stmt);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Transaksi | TransiStock</title>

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

                    <h1>Riwayat Transaksi</h1>

                    <p>
                        Lihat seluruh transaksi yang pernah Anda lakukan.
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


            <?php if ($error !== ""): ?>

                <div class="notifikasi error">

                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

            <?php endif; ?>


            <!-- RINGKASAN -->
            <section class="dashboard-stats">

                <div class="stat-card">

                    <div class="stat-card-info">

                        <p>Total Transaksi Selesai</p>

                        <h2>
                            <?= number_format(
                                $ringkasan["total_transaksi"] ?? 0,
                                0,
                                ",",
                                "."
                            ) ?>
                        </h2>

                    </div>

                </div>


                <div class="stat-card">

                    <div class="stat-card-info">

                        <p>Total Pendapatan</p>

                        <h2>
                            Rp <?= number_format(
                                $ringkasan["total_pendapatan"] ?? 0,
                                0,
                                ",",
                                "."
                            ) ?>
                        </h2>

                    </div>

                </div>

            </section>


            <!-- FILTER TRANSAKSI -->
            <section class="dashboard-information">

                <div class="section-header">

                    <h2>Cari Riwayat Transaksi</h2>

                </div>

                <form method="GET" action="index.php">

                    <div class="form-group">

                        <label for="keyword">
                            Kode Transaksi
                        </label>

                        <input
                            type="text"
                            name="keyword"
                            id="keyword"
                            placeholder="Masukkan kode transaksi..."
                            value="<?= htmlspecialchars(
                                $keyword,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label for="tanggal_mulai">
                            Dari Tanggal
                        </label>

                        <input
                            type="date"
                            name="tanggal_mulai"
                            id="tanggal_mulai"
                            value="<?= htmlspecialchars(
                                $tanggalMulai,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label for="tanggal_akhir">
                            Sampai Tanggal
                        </label>

                        <input
                            type="date"
                            name="tanggal_akhir"
                            id="tanggal_akhir"
                            value="<?= htmlspecialchars(
                                $tanggalAkhir,
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>"
                        >

                    </div>

                    <div class="form-actions">

                        <button
                            type="submit"
                            class="btn btn-primary"
                        >
                            Cari Transaksi
                        </button>

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Reset Filter
                        </a>

                    </div>

                </form>

            </section>


            <!-- DAFTAR TRANSAKSI -->
            <section class="dashboard-information">

                <div class="section-header">

                    <h2>Daftar Transaksi</h2>

                    <span>
                        Maksimal 100 transaksi terbaru
                    </span>

                </div>

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Kode Transaksi</th>
                                <th>Tanggal</th>
                                <th>Jenis Produk</th>
                                <th>Total Item</th>
                                <th>Total Pembayaran</th>
                                <th>Metode Pembayaran</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (!empty($daftarTransaksi) && $error === ""): ?>

                                <?php $no = 1; ?>

                                <?php foreach ($daftarTransaksi as $transaksi): ?>

                                    <tr>

                                        <td>
                                            <?= $no++ ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $transaksi["kode_transaksi"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= date(
                                                "d-m-Y H:i",
                                                strtotime($transaksi["tanggal"])
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                $transaksi["jumlah_jenis_produk"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                $transaksi["total_item"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format(
                                                $transaksi["total"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $transaksi["metode_pembayaran"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $transaksi["status"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>

                                            <a
                                                href="detail.php?id=<?= (int) $transaksi["id_transaksi"] ?>"
                                                class="btn btn-primary"
                                            >
                                                Detail
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php elseif ($error === ""): ?>

                                <tr>

                                    <td colspan="9" class="text-center">
                                        Belum ada transaksi yang ditemukan.
                                    </td>

                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>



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
// FILTER RIWAYAT
// ==============================

$jenis = trim($_GET["jenis"] ?? "");
$tanggalMulai = trim($_GET["tanggal_mulai"] ?? "");
$tanggalAkhir = trim($_GET["tanggal_akhir"] ?? "");
$pencarian = trim($_GET["cari"] ?? "");

$daftarJenis = [
    "BARANG_MASUK",
    "DISTRIBUSI",
    "PENJUALAN",
    "BARANG_KELUAR",
    "PENYESUAIAN"
];

$error = "";
$filterTanggal = false;

function validasiTanggalRiwayat($tanggal)
{
    $date = DateTime::createFromFormat("!Y-m-d", $tanggal);

    return $date && $date->format("Y-m-d") === $tanggal;
}

if ($jenis !== "" && !in_array($jenis, $daftarJenis, true)) {
    $error = "Jenis aktivitas tidak valid.";
}

if ($tanggalMulai !== "" || $tanggalAkhir !== "") {

    if (
        $tanggalMulai === "" ||
        $tanggalAkhir === "" ||
        !validasiTanggalRiwayat($tanggalMulai) ||
        !validasiTanggalRiwayat($tanggalAkhir)
    ) {
        $error = "Silakan isi tanggal mulai dan tanggal akhir dengan benar.";

    } elseif ($tanggalMulai > $tanggalAkhir) {

        $error = "Tanggal mulai tidak boleh melebihi tanggal akhir.";

    } else {

        $filterTanggal = true;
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
// QUERY RIWAYAT OPERASIONAL
// ==============================

$resultRiwayat = false;
$totalRiwayat = 0;

if ($error === "") {

    $sql = "
        SELECT
            rs.id_riwayat,
            rs.jenis,
            rs.lokasi,
            rs.jumlah,
            rs.stok_sebelum,
            rs.stok_sesudah,
            rs.referensi_tabel,
            rs.referensi_id,
            rs.keterangan,
            rs.tanggal,
            b.nama_barang,
            b.sku,
            u.nama AS nama_user
        FROM riwayat_stok rs
        LEFT JOIN barang b
            ON rs.id_barang = b.id_barang
        LEFT JOIN users u
            ON rs.id_user = u.id_user
        WHERE 1 = 1
    ";

    $types = "";
    $params = [];

    if ($jenis !== "") {
        $sql .= " AND rs.jenis = ?";
        $types .= "s";
        $params[] = $jenis;
    }

    if ($filterTanggal) {
        $sql .= " AND DATE(rs.tanggal) BETWEEN ? AND ?";
        $types .= "ss";
        $params[] = $tanggalMulai;
        $params[] = $tanggalAkhir;
    }

    if ($pencarian !== "") {
        $sql .= "
            AND (
                b.nama_barang LIKE ?
                OR b.sku LIKE ?
                OR u.nama LIKE ?
            )
        ";

        $keyword = "%" . $pencarian . "%";

        $types .= "sss";
        $params[] = $keyword;
        $params[] = $keyword;
        $params[] = $keyword;
    }

    $sql .= "
        ORDER BY rs.tanggal DESC, rs.id_riwayat DESC
        LIMIT 200
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Gagal menyiapkan riwayat operasional: " . mysqli_error($conn));
    }

    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);

    $resultRiwayat = mysqli_stmt_get_result($stmt);
    $totalRiwayat = mysqli_num_rows($resultRiwayat);
}

// ==============================
// FORMAT JENIS AKTIVITAS
// ==============================

function namaJenisRiwayat($jenis)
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

    <title>Riwayat Operasional | TransiStock</title>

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

                <a href="../laporan/index.php">
                    Laporan Operasional
                </a>

                <a href="index.php" class="active">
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
                    <h1>Riwayat Operasional</h1>

                    <p>
                        Pantau catatan aktivitas operasional TransiStock.
                    </p>
                </div>

                <div class="admin-profile">
                    <span>Manager: <?= $namaManager ?></span>
                </div>

            </header>

            <!-- FILTER RIWAYAT -->
            <section class="dashboard-information">

                <h2>Filter Riwayat</h2>

                <form method="GET" action="">

                    <div class="form-group">

                        <label for="jenis">
                            Jenis Aktivitas
                        </label>

                        <select name="jenis" id="jenis">

                            <option value="">
                                Semua Aktivitas
                            </option>

                            <option value="BARANG_MASUK"
                                <?= $jenis === "BARANG_MASUK" ? "selected" : "" ?>>
                                Barang Masuk
                            </option>

                            <option value="DISTRIBUSI"
                                <?= $jenis === "DISTRIBUSI" ? "selected" : "" ?>>
                                Distribusi Stok
                            </option>

                            <option value="PENJUALAN"
                                <?= $jenis === "PENJUALAN" ? "selected" : "" ?>>
                                Penjualan
                            </option>

                            <option value="BARANG_KELUAR"
                                <?= $jenis === "BARANG_KELUAR" ? "selected" : "" ?>>
                                Barang Keluar
                            </option>

                            <option value="PENYESUAIAN"
                                <?= $jenis === "PENYESUAIAN" ? "selected" : "" ?>>
                                Penyesuaian Stok
                            </option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="tanggal_mulai">
                            Tanggal Mulai
                        </label>

                        <input
                            type="date"
                            name="tanggal_mulai"
                            id="tanggal_mulai"
                            value="<?= htmlspecialchars($tanggalMulai, ENT_QUOTES, "UTF-8") ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label for="tanggal_akhir">
                            Tanggal Akhir
                        </label>

                        <input
                            type="date"
                            name="tanggal_akhir"
                            id="tanggal_akhir"
                            value="<?= htmlspecialchars($tanggalAkhir, ENT_QUOTES, "UTF-8") ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label for="cari">
                            Pencarian
                        </label>

                        <input
                            type="text"
                            name="cari"
                            id="cari"
                            placeholder="Nama barang, SKU, atau pengguna..."
                            value="<?= htmlspecialchars($pencarian, ENT_QUOTES, "UTF-8") ?>"
                        >

                    </div>

                    <div class="form-actions">

                        <button type="submit" class="btn btn-primary">
                            Terapkan Filter
                        </button>

                        <a href="index.php" class="btn btn-secondary">
                            Reset
                        </a>

                    </div>

                </form>

                <?php if ($error !== ""): ?>

                    <div class="notifikasi error">
                        <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
                    </div>

                <?php endif; ?>

            </section>

            <?php if ($error === ""): ?>

                <!-- JUMLAH RIWAYAT -->
                <section class="dashboard-statistics">

                    <div class="stat-card">

                        <h3>Jumlah Riwayat Ditampilkan</h3>

                        <p>
                            <?= number_format($totalRiwayat, 0, ",", ".") ?>
                        </p>

                    </div>

                </section>

                <!-- TABEL RIWAYAT -->
                <section class="dashboard-information">

                    <h2>Daftar Riwayat Operasional</h2>

                    <p>
                        Menampilkan maksimal 200 catatan terbaru
                        sesuai filter yang dipilih.
                    </p>

                    <div class="table-container">

                        <table>

                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Jenis Aktivitas</th>
                                    <th>Nama Barang</th>
                                    <th>SKU</th>
                                    <th>Lokasi</th>
                                    <th>Jumlah</th>
                                    <th>Stok Sebelum</th>
                                    <th>Stok Sesudah</th>
                                    <th>Pengguna</th>
                                    <th>Keterangan</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if ($totalRiwayat > 0): ?>

                                    <?php $no = 1; ?>

                                    <?php while ($riwayat = mysqli_fetch_assoc($resultRiwayat)): ?>

                                        <tr>

                                            <td><?= $no++ ?></td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    namaJenisRiwayat($riwayat["jenis"]),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $riwayat["nama_barang"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $riwayat["sku"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $riwayat["lokasi"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= number_format(
                                                    (int)$riwayat["jumlah"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= number_format(
                                                    (int)$riwayat["stok_sebelum"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= number_format(
                                                    (int)$riwayat["stok_sesudah"],
                                                    0,
                                                    ",",
                                                    "."
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $riwayat["nama_user"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    $riwayat["keterangan"] ?? "-",
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= htmlspecialchars(
                                                    date(
                                                        "d-m-Y H:i",
                                                        strtotime($riwayat["tanggal"])
                                                    ),
                                                    ENT_QUOTES,
                                                    "UTF-8"
                                                ) ?>
                                            </td>

                                        </tr>

                                    <?php endwhile; ?>

                                <?php else: ?>

                                    <tr>
                                        <td colspan="11">
                                            Tidak ada riwayat operasional yang ditemukan.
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

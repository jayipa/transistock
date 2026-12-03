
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
// FILTER EXPORT
// ==============================

$tanggalMulai = trim($_GET["tanggal_mulai"] ?? "");
$tanggalAkhir = trim($_GET["tanggal_akhir"] ?? "");
$jenis = trim($_GET["jenis"] ?? "");
$format = trim($_GET["format"] ?? "");

$daftarJenis = [
    "BARANG_MASUK",
    "DISTRIBUSI",
    "PENJUALAN",
    "BARANG_KELUAR",
    "PENYESUAIAN"
];

$error = "";

function validasiTanggalExport($tanggal)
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
        !validasiTanggalExport($tanggalMulai) ||
        !validasiTanggalExport($tanggalAkhir)
    ) {
        $error = "Tanggal mulai dan tanggal akhir harus diisi dengan benar.";

    } elseif ($tanggalMulai > $tanggalAkhir) {

        $error = "Tanggal mulai tidak boleh melebihi tanggal akhir.";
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
// FUNGSI FORMAT DATA
// ==============================

function namaJenisExport($jenis)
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

function amanExport($nilai)
{
    return htmlspecialchars(
        (string)($nilai ?? "-"),
        ENT_QUOTES,
        "UTF-8"
    );
}

// ==============================
// PROSES EXPORT
// ==============================

if ($format !== "") {

    if (!in_array($format, ["csv", "excel", "pdf"], true)) {
        die("Format export tidak valid.");
    }

    if ($error !== "") {
        die(htmlspecialchars($error, ENT_QUOTES, "UTF-8"));
    }

    $sql = "
        SELECT
            rs.id_riwayat,
            rs.jenis,
            rs.lokasi,
            rs.jumlah,
            rs.stok_sebelum,
            rs.stok_sesudah,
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

    if ($tanggalMulai !== "" && $tanggalAkhir !== "") {
        $sql .= " AND DATE(rs.tanggal) BETWEEN ? AND ?";
        $types .= "ss";
        $params[] = $tanggalMulai;
        $params[] = $tanggalAkhir;
    }

    $sql .= "
        ORDER BY rs.tanggal DESC, rs.id_riwayat DESC
    ";

    $stmt = mysqli_prepare($conn, $sql);

    if (!$stmt) {
        die("Gagal menyiapkan data export: " . mysqli_error($conn));
    }

    if ($types !== "") {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $dataExport = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $dataExport[] = $row;
    }

    mysqli_stmt_close($stmt);

    $namaFile = "Laporan_Operasional_TransiStock_" . date("Ymd_His");

    // ==============================
    // EXPORT CSV
    // ==============================

    if ($format === "csv") {

        header("Content-Type: text/csv; charset=UTF-8");
        header(
            "Content-Disposition: attachment; filename=\"" .
            $namaFile . ".csv\""
        );

        header("Pragma: no-cache");
        header("Expires: 0");

        $output = fopen("php://output", "w");

        // BOM agar karakter Indonesia terbaca dengan baik di Excel
        fwrite($output, "\xEF\xBB\xBF");

        fputcsv($output, [
            "No",
            "Jenis Aktivitas",
            "Nama Barang",
            "SKU",
            "Lokasi Stok",
            "Jumlah",
            "Stok Sebelum",
            "Stok Sesudah",
            "Pengguna",
            "Keterangan",
            "Tanggal"
        ], ";");

        $no = 1;

        foreach ($dataExport as $row) {

            fputcsv($output, [
                $no++,
                namaJenisExport($row["jenis"]),
                $row["nama_barang"] ?? "-",
                $row["sku"] ?? "-",
                $row["lokasi"],
                $row["jumlah"],
                $row["stok_sebelum"],
                $row["stok_sesudah"],
                $row["nama_user"] ?? "-",
                $row["keterangan"] ?? "-",
                $row["tanggal"]
            ], ";");
        }

        fclose($output);
        exit;
    }

    // ==============================
    // EXPORT EXCEL
    // ==============================

    if ($format === "excel") {

        header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
        header(
            "Content-Disposition: attachment; filename=\"" .
            $namaFile . ".xls\""
        );

        header("Pragma: no-cache");
        header("Expires: 0");

        echo "\xEF\xBB\xBF";
        ?>

        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <title>Laporan Operasional TransiStock</title>
        </head>

        <body>

            <h2>Laporan Operasional TransiStock</h2>

            <p>Tanggal Export: <?= date("d-m-Y H:i:s") ?></p>

            <table border="1" cellpadding="5" cellspacing="0">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Jenis Aktivitas</th>
                        <th>Nama Barang</th>
                        <th>SKU</th>
                        <th>Lokasi Stok</th>
                        <th>Jumlah</th>
                        <th>Stok Sebelum</th>
                        <th>Stok Sesudah</th>
                        <th>Pengguna</th>
                        <th>Keterangan</th>
                        <th>Tanggal</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($dataExport) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($dataExport as $row): ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= amanExport(namaJenisExport($row["jenis"])) ?></td>
                                <td><?= amanExport($row["nama_barang"]) ?></td>
                                <td><?= amanExport($row["sku"]) ?></td>
                                <td><?= amanExport($row["lokasi"]) ?></td>
                                <td><?= (int)$row["jumlah"] ?></td>
                                <td><?= (int)$row["stok_sebelum"] ?></td>
                                <td><?= (int)$row["stok_sesudah"] ?></td>
                                <td><?= amanExport($row["nama_user"]) ?></td>
                                <td><?= amanExport($row["keterangan"]) ?></td>
                                <td><?= amanExport($row["tanggal"]) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="11">Tidak ada data operasional.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        
<script src="../../assets/js/card-tables.js"></script>
</body>
        </html>

        <?php
        exit;
    }

    // ==============================
    // EXPORT PDF MELALUI PRINT BROWSER
    // ==============================

    if ($format === "pdf") {
        ?>
        <!DOCTYPE html>
        <html lang="id">

        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">

            <title>Laporan Operasional TransiStock</title>

            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 25px;
                    color: #222;
                }

                h2, p {
                    text-align: center;
                }

                table {
                    width: 100%;
                    border-collapse: collapse;
                    font-size: 10px;
                    margin-top: 20px;
                }

                th, td {
                    border: 1px solid #777;
                    padding: 6px;
                    text-align: left;
                }

                th {
                    background: #eeeeee;
                }

                .print-button {
                    margin-bottom: 20px;
                    padding: 10px 18px;
                    cursor: pointer;
                }

                @media print {
                    .print-button {
                        display: none;
                    }

                    body {
                        margin: 10mm;
                    }

                    table {
                        font-size: 8px;
                    }
                }
            </style>

        </head>

        <body>

            <button class="print-button" onclick="window.print()">
                Cetak / Simpan sebagai PDF
            </button>

            <h2>Laporan Operasional TransiStock</h2>

            <p>
                Tanggal Export:
                <?= date("d-m-Y H:i:s") ?>
            </p>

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

                    <?php if (count($dataExport) > 0): ?>

                        <?php $no = 1; ?>

                        <?php foreach ($dataExport as $row): ?>

                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= amanExport(namaJenisExport($row["jenis"])) ?></td>
                                <td><?= amanExport($row["nama_barang"]) ?></td>
                                <td><?= amanExport($row["sku"]) ?></td>
                                <td><?= amanExport($row["lokasi"]) ?></td>
                                <td><?= (int)$row["jumlah"] ?></td>
                                <td><?= (int)$row["stok_sebelum"] ?></td>
                                <td><?= (int)$row["stok_sesudah"] ?></td>
                                <td><?= amanExport($row["nama_user"]) ?></td>
                                <td><?= amanExport($row["keterangan"]) ?></td>
                                <td><?= amanExport($row["tanggal"]) ?></td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="11">Tidak ada data operasional.</td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

            <script>
                window.onload = function () {
                    window.print();
                };
            </script>

        </body>
        </html>

        <?php
        exit;
    }
}

// ==============================
// TAMPILAN HALAMAN EXPORT
// ==============================

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Export Data | TransiStock</title>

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

                <a href="../riwayat/index.php">
                    Riwayat Operasional
                </a>

                <a href="index.php" class="active">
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
                    <h1>Export Data</h1>

                    <p>
                        Unduh data aktivitas operasional TransiStock.
                    </p>
                </div>

                <div class="admin-profile">
                    <span>Manager: <?= $namaManager ?></span>
                </div>

            </header>

            <!-- FORM EXPORT -->
            <section class="dashboard-information">

                <h2>Pengaturan Export Data</h2>

                <p>
                    Pilih jenis aktivitas, periode tanggal,
                    dan format file yang ingin diunduh.
                </p>

                <?php if ($error !== ""): ?>

                    <div class="notifikasi error">
                        <?= amanExport($error) ?>
                    </div>

                <?php endif; ?>

                <form method="GET" action="">

                    <div class="form-group">

                        <label for="jenis">
                            Jenis Aktivitas
                        </label>

                        <select name="jenis" id="jenis">

                            <option value="">
                                Semua Aktivitas
                            </option>

                            <option value="BARANG_MASUK">
                                Barang Masuk
                            </option>

                            <option value="DISTRIBUSI">
                                Distribusi Stok
                            </option>

                            <option value="PENJUALAN">
                                Penjualan
                            </option>

                            <option value="BARANG_KELUAR">
                                Barang Keluar
                            </option>

                            <option value="PENYESUAIAN">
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
                            value="<?= amanExport($tanggalMulai) ?>"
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
                            value="<?= amanExport($tanggalAkhir) ?>"
                        >

                    </div>

                    <div class="form-group">

                        <label for="format">
                            Format File
                        </label>

                        <select name="format" id="format" required>

                            <option value="">
                                Pilih Format Export
                            </option>

                            <option value="pdf">
                                PDF
                            </option>

                            <option value="excel">
                                Excel (.xls)
                            </option>

                            <option value="csv">
                                CSV
                            </option>

                        </select>

                    </div>

                    <div class="form-actions">

                        <button type="submit" class="btn btn-primary">
                            Export Data
                        </button>

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Reset
                        </a>

                    </div>

                </form>

            </section>

            <!-- INFORMASI FORMAT -->
            <section class="dashboard-information">

                <h2>Informasi Format File</h2>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Format</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>

                        <tbody>

                            <tr>
                                <td>PDF</td>
                                <td>
                                    Membuka tampilan cetak browser.
                                    Pilih Save as PDF untuk menyimpan sebagai PDF.
                                </td>
                            </tr>

                            <tr>
                                <td>Excel (.xls)</td>
                                <td>
                                    File laporan yang dapat dibuka menggunakan Microsoft Excel.
                                </td>
                            </tr>

                            <tr>
                                <td>CSV</td>
                                <td>
                                    File data yang dapat dibuka menggunakan Excel
                                    atau aplikasi spreadsheet lainnya.
                                </td>
                            </tr>

                        </tbody>

                    </table>

                </div>

            </section>

        </main>

    </div>

</body>

</html>

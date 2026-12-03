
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
        d.subtotal,
        b.nama_barang,
        b.sku
     FROM detail_transaksi d
     LEFT JOIN barang b ON d.id_barang = b.id_barang
     WHERE d.id_transaksi = ?
     ORDER BY d.id_detail ASC"
);

mysqli_stmt_bind_param(
    $stmtDetail,
    "i",
    $idTransaksi
);

mysqli_stmt_execute($stmtDetail);

$resultDetail = mysqli_stmt_get_result($stmtDetail);

$detailTransaksi = [];

while ($row = mysqli_fetch_assoc($resultDetail)) {
    $detailTransaksi[] = $row;
}

mysqli_stmt_close($stmtDetail);

// ==============================
// Informasi pembayaran diambil dari database, bukan session.
$uangDiterima = (float) ($transaksi["uang_diterima"] ?? $transaksi["total"]);
$kembalian = (float) ($transaksi["kembalian"] ?? 0);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Struk <?= htmlspecialchars(
            $transaksi["kode_transaksi"],
            ENT_QUOTES,
            "UTF-8"
        ) ?>
    </title>

    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        .receipt-container {
            max-width: 420px;
            margin: 30px auto;
            padding: 25px;
            background: white;
            color: #222;
            border: 1px solid #ddd;
        }

        .receipt-header {
            text-align: center;
            margin-bottom: 20px;
        }

        .receipt-header img {
            max-width: 110px;
            margin-bottom: 10px;
        }

        .receipt-header h2 {
            margin: 5px 0;
        }

        .receipt-divider {
            border-top: 1px dashed #777;
            margin: 15px 0;
        }

        .receipt-info p {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin: 7px 0;
            font-size: 13px;
        }

        .receipt-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }

        .receipt-table th,
        .receipt-table td {
            padding: 7px 3px;
            text-align: left;
            border-bottom: 1px dashed #ddd;
        }

        .receipt-table th:last-child,
        .receipt-table td:last-child {
            text-align: right;
        }

        .receipt-total {
            margin-top: 15px;
        }

        .receipt-total p {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 14px;
        }

        .receipt-total .grand-total {
            font-weight: bold;
            font-size: 18px;
        }

        .receipt-footer {
            text-align: center;
            margin-top: 25px;
            font-size: 13px;
        }

        .receipt-actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin: 20px auto;
        }

        @media print {

            @page {
                size: 80mm auto;
                margin: 5mm;
            }

            body {
                background: white !important;
            }

            .sidebar,
            .dashboard-header,
            .receipt-actions {
                display: none !important;
            }

            .dashboard-container,
            .main-content {
                display: block !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .receipt-container {
                width: 100%;
                max-width: none;
                margin: 0;
                padding: 0;
                border: none;
            }
        }
    </style>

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

                    <h1>Cetak Struk</h1>

                    <p>
                        Bukti pembayaran transaksi pelanggan.
                    </p>

                </div>

            </header>


            <div class="receipt-container">

                <!-- HEADER STRUK -->
                <div class="receipt-header">

                    <img
                        src="../../assets/images/logo-transistock.webp"
                        alt="Logo TransiStock"
                    >

                    <h2>TransiStock</h2>

                    <p>Bukti Transaksi Penjualan</p>

                </div>


                <div class="receipt-divider"></div>


                <!-- INFORMASI TRANSAKSI -->
                <div class="receipt-info">

                    <p>
                        <span>Kode Transaksi</span>

                        <strong>
                            <?= htmlspecialchars(
                                $transaksi["kode_transaksi"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </strong>
                    </p>

                    <p>
                        <span>Tanggal</span>

                        <span>
                            <?= date(
                                "d-m-Y H:i:s",
                                strtotime($transaksi["tanggal"])
                            ) ?>
                        </span>
                    </p>

                    <p>
                        <span>Kasir</span>

                        <span>
                            <?= htmlspecialchars(
                                $transaksi["nama_kasir"] ?? "-",
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </span>
                    </p>

                    <p>
                        <span>Pembayaran</span>

                        <span>
                            <?= htmlspecialchars(
                                $transaksi["metode_pembayaran"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </span>
                    </p>

                </div>


                <div class="receipt-divider"></div>


                <!-- DETAIL PRODUK -->
                <table class="receipt-table">

                    <thead>

                        <tr>
                            <th>Produk</th>
                            <th>Jumlah</th>
                            <th>Subtotal</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($detailTransaksi as $detail): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars(
                                        $detail["nama_barang"] ?? "Produk dihapus",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                    <br>

                                    <small>
                                        Rp <?= number_format(
                                            $detail["harga"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>
                                    </small>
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

                    </tbody>

                </table>


                <div class="receipt-divider"></div>


                <!-- TOTAL -->
                <div class="receipt-total">

                    <p class="grand-total">

                        <span>Total</span>

                        <span>
                            Rp <?= number_format(
                                $transaksi["total"],
                                0,
                                ",",
                                "."
                            ) ?>
                        </span>

                    </p>

                    <?php if (
                        strtoupper($transaksi["metode_pembayaran"]) === "TUNAI"
                    ): ?>

                        <p>

                            <span>Uang Diterima</span>

                            <span>
                                <?= $uangDiterima !== null
                                    ? "Rp " . number_format($uangDiterima, 0, ",", ".")
                                    : "Tidak tersedia" ?>
                            </span>

                        </p>

                        <p>

                            <span>Kembalian</span>

                            <span>
                                <?= $kembalian !== null
                                    ? "Rp " . number_format($kembalian, 0, ",", ".")
                                    : "Tidak tersedia" ?>
                            </span>

                        </p>

                    <?php endif; ?>

                </div>


                <div class="receipt-divider"></div>


                <!-- FOOTER -->
                <div class="receipt-footer">

                    <p>Terima kasih telah berbelanja!</p>

                    <p>Semoga hari Anda menyenangkan.</p>

                    <p>Struk ini merupakan bukti transaksi yang sah.</p>

                </div>

            </div>


            <!-- TOMBOL AKSI -->
            <div class="receipt-actions">

                <button
                    type="button"
                    class="btn btn-primary"
                    onclick="window.print()"
                >
                    Cetak Struk
                </button>

                <a
                    href="../dashboard.php"
                    class="btn btn-secondary"
                >
                    Kembali ke Dashboard
                </a>

            </div>

        </main>

    </div>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

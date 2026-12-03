
<?php
session_start();
include "../../config/koneksi.php";

// Proteksi halaman Admin
if (
    !isset($_SESSION["id_user"]) ||
    !isset($_SESSION["role"]) ||
    $_SESSION["role"] !== "admin"
) {
    header("Location: ../login.php");
    exit;
}

// Fungsi pengamanan output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Format rupiah
function rupiah($angka) {
    return "Rp " . number_format(
        (float)$angka,
        0,
        ",",
        "."
    );
}

// Mengambil data barang, kategori, dan supplier
$query = mysqli_query(
    $conn,
    "SELECT
        b.id_barang,
        b.nama_barang,
        b.sku,
        b.harga_modal,
        b.harga_jual,
        b.foto,
        b.status,
        b.stok_gudang,
        b.stok_kasir,
        k.nama_kategori,
        COALESCE(pemasok.daftar_supplier, '-') AS daftar_supplier
    FROM barang b

    INNER JOIN kategori k
        ON b.id_kategori = k.id_kategori

    LEFT JOIN (
        SELECT
            dbm.id_barang,
            GROUP_CONCAT(
                DISTINCT s.nama_supplier
                ORDER BY s.nama_supplier
                SEPARATOR ', '
            ) AS daftar_supplier
        FROM detail_barang_masuk dbm

        INNER JOIN barang_masuk bm
            ON dbm.id_masuk = bm.id_masuk

        INNER JOIN supplier s
            ON bm.id_supplier = s.id_supplier

        GROUP BY dbm.id_barang
    ) pemasok
        ON b.id_barang = pemasok.id_barang

    ORDER BY b.id_barang DESC"
);

if (!$query) {
    die("Gagal mengambil data barang: " . mysqli_error($conn));
}

$totalBarang = mysqli_num_rows($query);

// Lokasi foto barang
function fotoBarang($foto) {
    if (empty($foto)) {
        return "";
    }

    return "../../uploads/barang/" .
        rawurlencode(basename($foto));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Barang | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        /* AREA DAFTAR PRODUK */
        .product-section {
            background: #ffffff;
            padding: 25px;
            border-radius: 18px;
            border: 1px solid #e9e9ef;
            margin-top: 25px;
        }

        .product-section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 22px;
            flex-wrap: wrap;
        }

        .product-section-header h2 {
            margin: 0;
            font-size: 21px;
            font-weight: 700;
        }

        .product-count {
            font-size: 13px;
            color: #777;
        }

        /* GRID CARD */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 20px;
        }

        /* CARD PRODUK */
        .product-card {
            background: #ffffff;
            border: 1px solid #e8e8ee;
            border-radius: 15px;
            overflow: hidden;
            transition: 0.25s ease;
            min-width: 0;
        }

        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.08);
            border-color: #d5d0ff;
        }

        /* FOTO PRODUK */
        .product-photo {
            width: 100%;
            height: 155px;
            background: #f5f5f8;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .product-photo img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 10px;
            display: block;
        }

        .no-photo {
            color: #999;
            font-size: 13px;
            text-align: center;
        }

        /* INFORMASI PRODUK */
        .product-info {
            padding: 16px;
        }

        .product-category {
            display: inline-block;
            background: #f0edff;
            color: #6550c8;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .product-name {
            font-size: 16px;
            font-weight: 700;
            color: #252535;
            margin: 0 0 5px;
            line-height: 1.4;
            min-height: 44px;
            overflow-wrap: anywhere;
        }

        .product-sku {
            color: #92929c;
            font-size: 12px;
            margin-bottom: 15px;
        }

        .product-divider {
            border: 0;
            border-top: 1px solid #eeeeF2;
            margin: 12px 0;
        }

        /* HARGA */
        .product-price {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 9px;
            font-size: 12px;
        }

        .product-price span:first-child {
            color: #858590;
        }

        .product-price strong {
            color: #333344;
            text-align: right;
            overflow-wrap: anywhere;
        }

        .selling-price {
            color: #6048d8 !important;
        }

        /* STOK */
        .product-stock {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 9px;
            margin-top: 15px;
        }

        .stock-box {
            background: #f7f7fa;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
        }

        .stock-label {
            display: block;
            font-size: 11px;
            color: #858590;
            margin-bottom: 5px;
        }

        .stock-value {
            font-size: 17px;
            font-weight: 700;
            color: #303040;
        }

        /* SUPPLIER */
        .product-supplier {
            margin-top: 14px;
            font-size: 11px;
            color: #858590;
            line-height: 1.5;
            min-height: 34px;
            overflow-wrap: anywhere;
        }

        .product-supplier strong {
            color: #555565;
        }

        /* STATUS */
        .product-status {
            margin-top: 12px;
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 600;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
        }

        .status-active {
            color: #16834b;
        }

        .status-active .status-dot {
            background: #20bd70;
        }

        .status-inactive {
            color: #d04444;
        }

        .status-inactive .status-dot {
            background: #e05252;
        }

        /* DATA KOSONG */
        .empty-products {
            grid-column: 1 / -1;
            padding: 55px 20px;
            text-align: center;
            background: #fafafd;
            border: 1px dashed #dcdce5;
            border-radius: 14px;
        }

        .empty-products h3 {
            color: #444;
            margin: 0 0 8px;
        }

        .empty-products p {
            color: #888;
            font-size: 13px;
            margin: 0;
        }

        /* RINGKASAN */
        .total-product-card {
            background: #ffffff;
            border: 1px solid #e9e9ef;
            border-radius: 15px;
            padding: 20px 24px;
            margin-top: 20px;
        }

        .total-product-card h2 {
            font-size: 14px;
            color: #777;
            margin: 0 0 8px;
        }

        .total-product-number {
            font-size: 28px;
            font-weight: 750;
            color: #28283a;
        }

        .total-product-caption {
            color: #999;
            font-size: 12px;
            margin-top: 3px;
        }

        /* NAVIGASI */
        .page-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 25px;
        }

        /* RESPONSIVE */
        @media (max-width: 1100px) {
            .product-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 760px) {
            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .product-section {
                padding: 15px;
            }

            .product-photo {
                height: 125px;
            }

            .product-info {
                padding: 12px;
            }

            .product-name {
                font-size: 14px;
            }
        }

        @media (max-width: 450px) {
            .product-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body class="admin-page">

<main class="main-content">

    <!-- HEADER -->
    <header class="page-header">

        <h1>Manajemen Barang</h1>

        <p>
            Lihat informasi seluruh produk dan pantau persediaan
            barang di gudang maupun kasir.
        </p>

    </header>

    <!-- TOTAL PRODUK -->
    <section class="total-product-card">

        <h2>Total Produk</h2>

        <div class="total-product-number">
            <?= number_format($totalBarang, 0, ",", ".") ?>
        </div>

        <div class="total-product-caption">
            Produk terdaftar dalam sistem
        </div>

    </section>

    <!-- DAFTAR PRODUK -->
    <section class="product-section">

        <div class="product-section-header">

            <h2>Daftar Produk</h2>

            <span class="product-count">
                <?= number_format($totalBarang, 0, ",", ".") ?>
                produk ditemukan
            </span>

        </div>

        <div class="product-grid">

            <?php if ($totalBarang > 0): ?>

                <?php while ($barang = mysqli_fetch_assoc($query)): ?>

                    <article class="product-card">

                        <!-- FOTO -->
                        <div class="product-photo">

                            <?php if (!empty($barang["foto"])): ?>

                                <img
                                    src="<?= e(fotoBarang($barang["foto"])) ?>"
                                    alt="<?= e($barang["nama_barang"]) ?>"
                                    loading="lazy"
                                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                                >

                                <span class="no-photo" style="display:none;">
                                    Foto tidak ditemukan
                                </span>

                            <?php else: ?>

                                <span class="no-photo">
                                    Tidak ada foto produk
                                </span>

                            <?php endif; ?>

                        </div>

                        <!-- INFORMASI -->
                        <div class="product-info">

                            <span class="product-category">
                                <?= e($barang["nama_kategori"]) ?>
                            </span>

                            <h3 class="product-name">
                                <?= e($barang["nama_barang"]) ?>
                            </h3>

                            <div class="product-sku">
                                SKU: <?= e($barang["sku"]) ?>
                            </div>

                            <hr class="product-divider">

                            <!-- HARGA MODAL -->
                            <div class="product-price">

                                <span>Harga Modal</span>

                                <strong>
                                    <?= rupiah($barang["harga_modal"]) ?>
                                </strong>

                            </div>

                            <!-- HARGA JUAL -->
                            <div class="product-price">

                                <span>Harga Jual</span>

                                <strong class="selling-price">
                                    <?= rupiah($barang["harga_jual"]) ?>
                                </strong>

                            </div>

                            <hr class="product-divider">

                            <!-- STOK -->
                            <div class="product-stock">

                                <div class="stock-box">

                                    <span class="stock-label">
                                        Stok Gudang
                                    </span>

                                    <span class="stock-value">
                                        <?= number_format(
                                            (int)$barang["stok_gudang"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>
                                    </span>

                                </div>

                                <div class="stock-box">

                                    <span class="stock-label">
                                        Stok Kasir
                                    </span>

                                    <span class="stock-value">
                                        <?= number_format(
                                            (int)$barang["stok_kasir"],
                                            0,
                                            ",",
                                            "."
                                        ) ?>
                                    </span>

                                </div>

                            </div>

                            <!-- SUPPLIER -->
                            <div class="product-supplier">

                                Supplier:
                                <strong>
                                    <?= e($barang["daftar_supplier"]) ?>
                                </strong>

                            </div>

                            <!-- STATUS -->
                            <div class="product-status
                                <?= $barang["status"] === "AKTIF"
                                    ? "status-active"
                                    : "status-inactive" ?>">

                                <span class="status-dot"></span>

                                <?= $barang["status"] === "AKTIF"
                                    ? "Aktif"
                                    : "Nonaktif" ?>

                            </div>

                        </div>

                    </article>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="empty-products">

                    <h3>Belum Ada Produk</h3>

                    <p>
                        Produk akan muncul setelah didaftarkan
                        melalui menu Barang Masuk.
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <!-- NAVIGASI -->
    <div class="page-actions">

        <a href="../dashboard.php" class="btn btn-secondary">
            Kembali ke Dashboard
        </a>

        <a href="../barang_masuk/index.php" class="btn btn-primary">
            Lihat Barang Masuk
        </a>

    </div>

</main>

</body>
</html>

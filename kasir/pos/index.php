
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

if (!isset($_SESSION["keranjang"])) {
    $_SESSION["keranjang"] = [];
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

// ==============================
// PROSES TAMBAH KE KERANJANG
// ==============================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";

    } else {

        $idBarang = (int) ($_POST["id_barang"] ?? 0);
        $jumlah = (int) ($_POST["jumlah"] ?? 1);

        if ($jumlah < 1) {

            $error = "Jumlah produk minimal 1.";

        } else {

            $stmtTambah = mysqli_prepare(
                $conn,
                "SELECT id_barang, nama_barang, stok_kasir
                 FROM barang
                 WHERE id_barang = ?
                 AND status = 'AKTIF'
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($stmtTambah, "i", $idBarang);
            mysqli_stmt_execute($stmtTambah);

            $resultTambah = mysqli_stmt_get_result($stmtTambah);
            $produkTambah = mysqli_fetch_assoc($resultTambah);

            mysqli_stmt_close($stmtTambah);

            if (!$produkTambah) {

                $error = "Produk tidak ditemukan atau sudah tidak aktif.";

            } elseif ((int) $produkTambah["stok_kasir"] <= 0) {

                $error = "Stok produk di kasir sedang habis.";

            } else {

                $jumlahSaatIni = (int) (
                    $_SESSION["keranjang"][$idBarang] ?? 0
                );

                $jumlahBaru = $jumlahSaatIni + $jumlah;

                if ($jumlahBaru > (int) $produkTambah["stok_kasir"]) {

                    $error = "Jumlah pembelian melebihi stok kasir.";

                } else {

                    $_SESSION["keranjang"][$idBarang] = $jumlahBaru;

                    $success = htmlspecialchars(
                        $produkTambah["nama_barang"],
                        ENT_QUOTES,
                        "UTF-8"
                    ) . " berhasil ditambahkan ke keranjang.";
                }
            }
        }
    }
}

// ==============================
// PENCARIAN PRODUK
// ==============================

$keyword = trim($_GET["keyword"] ?? "");

$query = "
    SELECT
        b.id_barang,
        b.nama_barang,
        b.sku,
        b.harga_jual,
        b.foto,
        b.stok_kasir,
        b.status,
        k.nama_kategori
    FROM barang b
    LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
    WHERE b.status = 'AKTIF'
";

if ($keyword !== "") {
    $query .= "
        AND (
            b.nama_barang LIKE ?
            OR b.sku LIKE ?
        )
    ";
}

$query .= " ORDER BY b.nama_barang ASC";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan pencarian produk.");
}

if ($keyword !== "") {

    $pencarian = "%" . $keyword . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $pencarian,
        $pencarian
    );
}

mysqli_stmt_execute($stmt);

$resultProduk = mysqli_stmt_get_result($stmt);

// ==============================
// DETAIL PRODUK
// ==============================

$detailProduk = null;
$idDetail = (int) ($_GET["detail"] ?? 0);

if ($idDetail > 0) {

    $stmtDetail = mysqli_prepare(
        $conn,
        "SELECT
            b.id_barang,
            b.nama_barang,
            b.sku,
            b.harga_jual,
            b.foto,
            b.stok_gudang,
            b.stok_kasir,
            b.status,
            k.nama_kategori
         FROM barang b
         LEFT JOIN kategori k ON b.id_kategori = k.id_kategori
         WHERE b.id_barang = ?
         AND b.status = 'AKTIF'
         LIMIT 1"
    );

    mysqli_stmt_bind_param($stmtDetail, "i", $idDetail);
    mysqli_stmt_execute($stmtDetail);

    $resultDetail = mysqli_stmt_get_result($stmtDetail);
    $detailProduk = mysqli_fetch_assoc($resultDetail);

    mysqli_stmt_close($stmtDetail);
}

$totalKeranjang = array_sum($_SESSION["keranjang"]);

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Penjualan POS | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="kasir-page">

    <div class="dashboard-container">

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

                <a href="index.php" class="active">
                    Cari Produk
                </a>

                <a href="keranjang.php">
                    Keranjang (<?= $totalKeranjang ?>)
                </a>

                <a href="../riwayat/index.php">
                    Riwayat Transaksi
                </a>

            </nav>

            <div class="sidebar-footer">
                <a href="../logout.php">Logout</a>
            </div>

        </aside>


        <main class="main-content">

            <header class="dashboard-header">

                <div>

                    <h1>Penjualan / POS</h1>

                    <p>
                        Cari produk dan tambahkan ke keranjang pelanggan.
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


            <!-- PESAN -->
            <?php if ($error !== ""): ?>

                <div class="notifikasi error">
                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </div>

            <?php endif; ?>

            <?php if ($success !== ""): ?>

                <div class="notifikasi success">
                    <?= $success ?>
                </div>

            <?php endif; ?>


            <!-- PENCARIAN -->
            <section class="dashboard-information">

                <div class="section-header">
                    <h2>Cari Produk</h2>
                </div>

                <form method="GET" action="index.php">

                    <div class="form-group">

                        <label for="keyword">
                            Nama Produk atau SKU
                        </label>

                        <input
                            type="text"
                            name="keyword"
                            id="keyword"
                            placeholder="Masukkan nama produk atau SKU..."
                            value="<?= htmlspecialchars(
                                $keyword,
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
                            Cari Produk
                        </button>

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Reset
                        </a>

                        <a
                            href="keranjang.php"
                            class="btn btn-primary"
                        >
                            Lihat Keranjang (<?= $totalKeranjang ?>)
                        </a>

                    </div>

                </form>

            </section>


            <!-- DETAIL PRODUK -->
            <?php if ($idDetail > 0): ?>

                <section class="dashboard-information">

                    <div class="section-header">
                        <h2>Detail Produk</h2>

                        <a href="index.php?keyword=<?= urlencode($keyword) ?>">
                            Tutup Detail
                        </a>
                    </div>

                    <?php if ($detailProduk): ?>

                        <div class="product-detail">

                            <?php if (!empty($detailProduk["foto"])): ?>

                                <div class="product-image">

                                    <img
                                        src="../../uploads/barang/<?= rawurlencode(
                                            basename($detailProduk["foto"])
                                        ) ?>"
                                        alt="Foto produk"
                                    >

                                </div>

                            <?php endif; ?>

                            <div class="product-info">

                                <h3>
                                    <?= htmlspecialchars(
                                        $detailProduk["nama_barang"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </h3>

                                <p>
                                    <strong>SKU:</strong>
                                    <?= htmlspecialchars(
                                        $detailProduk["sku"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </p>

                                <p>
                                    <strong>Kategori:</strong>
                                    <?= htmlspecialchars(
                                        $detailProduk["nama_kategori"] ?? "-",
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>
                                </p>

                                <p>
                                    <strong>Harga Jual:</strong>
                                    Rp <?= number_format(
                                        $detailProduk["harga_jual"],
                                        0,
                                        ",",
                                        "."
                                    ) ?>
                                </p>

                                <p>
                                    <strong>Stok Gudang:</strong>
                                    <?= number_format(
                                        $detailProduk["stok_gudang"],
                                        0,
                                        ",",
                                        "."
                                    ) ?>
                                </p>

                                <p>
                                    <strong>Stok Kasir:</strong>
                                    <?= number_format(
                                        $detailProduk["stok_kasir"],
                                        0,
                                        ",",
                                        "."
                                    ) ?>
                                </p>

                                <?php if ($detailProduk["stok_kasir"] > 0): ?>

                                    <form method="POST" action="index.php?detail=<?= $idDetail ?>">

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars(
                                                $_SESSION["csrf_token"],
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="id_barang"
                                            value="<?= (int) $detailProduk["id_barang"] ?>"
                                        >

                                        <div class="form-group">

                                            <label for="jumlah_detail">
                                                Jumlah Pembelian
                                            </label>

                                            <input
                                                type="number"
                                                name="jumlah"
                                                id="jumlah_detail"
                                                min="1"
                                                max="<?= (int) $detailProduk["stok_kasir"] ?>"
                                                value="1"
                                                required
                                            >

                                        </div>

                                        <button
                                            type="submit"
                                            class="btn btn-primary"
                                        >
                                            Tambahkan ke Keranjang
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <p class="text-danger">
                                        Stok kasir sedang habis.
                                    </p>

                                <?php endif; ?>

                            </div>

                        </div>

                    <?php else: ?>

                        <p>
                            Produk tidak ditemukan atau sudah tidak aktif.
                        </p>

                    <?php endif; ?>

                </section>

            <?php endif; ?>


            <!-- DAFTAR PRODUK -->
            <section class="dashboard-information">

                <div class="section-header">

                    <h2>Daftar Produk</h2>

                    <span>
                        <?= mysqli_num_rows($resultProduk) ?> produk ditemukan
                    </span>

                </div>

                <div class="table-responsive">

                    <table>

                        <thead>

                            <tr>
                                <th>No</th>
                                <th>Foto</th>
                                <th>Nama Produk</th>
                                <th>SKU</th>
                                <th>Kategori</th>
                                <th>Harga Jual</th>
                                <th>Stok Kasir</th>
                                <th>Aksi</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php if (mysqli_num_rows($resultProduk) > 0): ?>

                                <?php $no = 1; ?>

                                <?php while ($produk = mysqli_fetch_assoc($resultProduk)): ?>

                                    <tr>

                                        <td><?= $no++ ?></td>

                                        <td>

                                            <?php if (!empty($produk["foto"])): ?>

                                                <img
                                                    src="../../uploads/barang/<?= rawurlencode(
                                                        basename($produk["foto"])
                                                    ) ?>"
                                                    alt="Foto produk"
                                                    width="55"
                                                >

                                            <?php else: ?>

                                                -

                                            <?php endif; ?>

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
                                            <?= htmlspecialchars(
                                                $produk["nama_kategori"] ?? "-",
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format(
                                                $produk["harga_jual"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= number_format(
                                                $produk["stok_kasir"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>

                                            <?php if ($produk["stok_kasir"] <= 0): ?>
                                                <span class="text-danger">
                                                    (Habis)
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <td>

                                            <a
                                                href="index.php?keyword=<?= urlencode($keyword) ?>&detail=<?= (int) $produk["id_barang"] ?>"
                                                class="btn btn-secondary"
                                            >
                                                Detail
                                            </a>

                                            <?php if ($produk["stok_kasir"] > 0): ?>

                                                <form method="POST" action="index.php?keyword=<?= urlencode($keyword) ?>">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= htmlspecialchars(
                                                            $_SESSION["csrf_token"],
                                                            ENT_QUOTES,
                                                            "UTF-8"
                                                        ) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="id_barang"
                                                        value="<?= (int) $produk["id_barang"] ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="jumlah"
                                                        value="1"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="btn btn-primary"
                                                    >
                                                        + Keranjang
                                                    </button>

                                                </form>

                                            <?php else: ?>

                                                <span class="text-danger">
                                                    Stok Habis
                                                </span>

                                            <?php endif; ?>

                                        </td>

                                    </tr>

                                <?php endwhile; ?>

                            <?php else: ?>

                                <tr>
                                    <td colspan="8" class="text-center">
                                        Produk tidak ditemukan.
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

<?php
mysqli_stmt_close($stmt);
?>

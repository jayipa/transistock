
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

$error = "";
$success = "";

// Token keamanan form
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// ==============================
// PROSES TAMBAH / UBAH / HAPUS
// ==============================

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $token)) {

        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";

    } else {

        $aksi = $_POST["aksi"] ?? "";
        $idBarang = (int) ($_POST["id_barang"] ?? 0);

        // TAMBAH PRODUK
        if ($aksi === "tambah") {

            $jumlah = max(1, (int) ($_POST["jumlah"] ?? 1));

            $stmt = mysqli_prepare(
                $conn,
                "SELECT id_barang, nama_barang, stok_kasir
                 FROM barang
                 WHERE id_barang = ?
                 AND status = 'AKTIF'
                 LIMIT 1"
            );

            mysqli_stmt_bind_param($stmt, "i", $idBarang);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $produk = mysqli_fetch_assoc($result);

            mysqli_stmt_close($stmt);

            if (!$produk) {

                $error = "Produk tidak ditemukan atau sudah tidak aktif.";

            } elseif ((int) $produk["stok_kasir"] <= 0) {

                $error = "Stok produk di kasir sedang habis.";

            } else {

                $jumlahSaatIni = (int) (
                    $_SESSION["keranjang"][$idBarang] ?? 0
                );

                $jumlahBaru = $jumlahSaatIni + $jumlah;

                if ($jumlahBaru > (int) $produk["stok_kasir"]) {

                    $error = "Jumlah melebihi stok kasir yang tersedia.";

                } else {

                    $_SESSION["keranjang"][$idBarang] = $jumlahBaru;

                    $success = "Produk berhasil ditambahkan ke keranjang.";
                }
            }

        }

        // UBAH JUMLAH
        elseif ($aksi === "ubah") {

            $jumlah = (int) ($_POST["jumlah"] ?? 0);

            if (!isset($_SESSION["keranjang"][$idBarang])) {

                $error = "Produk tidak ditemukan di keranjang.";

            } elseif ($jumlah <= 0) {

                $error = "Jumlah produk minimal 1.";

            } else {

                $stmt = mysqli_prepare(
                    $conn,
                    "SELECT stok_kasir, status
                     FROM barang
                     WHERE id_barang = ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($stmt, "i", $idBarang);
                mysqli_stmt_execute($stmt);

                $result = mysqli_stmt_get_result($stmt);
                $produk = mysqli_fetch_assoc($result);

                mysqli_stmt_close($stmt);

                if (
                    !$produk ||
                    $produk["status"] !== "AKTIF"
                ) {

                    $error = "Produk tidak tersedia.";

                } elseif ($jumlah > (int) $produk["stok_kasir"]) {

                    $error = "Jumlah melebihi stok kasir yang tersedia.";

                } else {

                    $_SESSION["keranjang"][$idBarang] = $jumlah;

                    $success = "Jumlah produk berhasil diperbarui.";
                }
            }

        }

        // HAPUS PRODUK
        elseif ($aksi === "hapus") {

            if (isset($_SESSION["keranjang"][$idBarang])) {

                unset($_SESSION["keranjang"][$idBarang]);

                $success = "Produk berhasil dihapus dari keranjang.";

            } else {

                $error = "Produk tidak ditemukan di keranjang.";

            }

        }

        // KOSONGKAN KERANJANG
        elseif ($aksi === "kosongkan") {

            $_SESSION["keranjang"] = [];

            $success = "Keranjang berhasil dikosongkan.";

        } else {

            $error = "Aksi tidak dikenali.";

        }
    }
}

// ==============================
// AMBIL DATA PRODUK KERANJANG
// ==============================

$daftarKeranjang = [];
$totalBelanja = 0;
$totalItem = 0;

if (!empty($_SESSION["keranjang"])) {

    $stmtProduk = mysqli_prepare(
        $conn,
        "SELECT
            id_barang,
            nama_barang,
            sku,
            harga_jual,
            foto,
            stok_kasir,
            status
         FROM barang
         WHERE id_barang = ?"
    );

    foreach ($_SESSION["keranjang"] as $id => $jumlah) {

        $id = (int) $id;
        $jumlah = (int) $jumlah;

        mysqli_stmt_bind_param($stmtProduk, "i", $id);
        mysqli_stmt_execute($stmtProduk);

        $resultProduk = mysqli_stmt_get_result($stmtProduk);
        $produk = mysqli_fetch_assoc($resultProduk);

        if (
            !$produk ||
            $produk["status"] !== "AKTIF"
        ) {
            unset($_SESSION["keranjang"][$id]);
            continue;
        }

        $stok = (int) $produk["stok_kasir"];

        // Jika stok berubah dan lebih kecil dari jumlah keranjang
        if ($jumlah > $stok) {
            $jumlah = $stok;

            if ($jumlah > 0) {
                $_SESSION["keranjang"][$id] = $jumlah;
            } else {
                unset($_SESSION["keranjang"][$id]);
                continue;
            }
        }

        $subtotal = (float) $produk["harga_jual"] * $jumlah;

        $produk["jumlah"] = $jumlah;
        $produk["subtotal"] = $subtotal;

        $daftarKeranjang[] = $produk;

        $totalBelanja += $subtotal;
        $totalItem += $jumlah;
    }

    mysqli_stmt_close($stmtProduk);
}

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Keranjang Pesanan | TransiStock</title>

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

                <a href="index.php">
                    Cari Produk
                </a>

                <a href="keranjang.php" class="active">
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

                    <h1>Keranjang Pesanan</h1>

                    <p>
                        Kelola barang yang akan dibeli pelanggan.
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
                    <?= htmlspecialchars(
                        $success,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </div>

            <?php endif; ?>


            <!-- DAFTAR KERANJANG -->
            <section class="dashboard-information">

                <div class="section-header">

                    <h2>Daftar Pesanan</h2>

                    <span>
                        <?= count($daftarKeranjang) ?> jenis produk
                    </span>

                </div>

                <?php if (!empty($daftarKeranjang)): ?>

                    <div class="table-responsive">

                        <table>

                            <thead>

                                <tr>
                                    <th>No</th>
                                    <th>Produk</th>
                                    <th>SKU</th>
                                    <th>Harga</th>
                                    <th>Jumlah</th>
                                    <th>Stok Tersedia</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>

                            </thead>

                            <tbody>

                                <?php $no = 1; ?>

                                <?php foreach ($daftarKeranjang as $produk): ?>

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
                                            Rp <?= number_format(
                                                $produk["harga_jual"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>

                                            <form method="POST" action="">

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
                                                    name="aksi"
                                                    value="ubah"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_barang"
                                                    value="<?= (int) $produk["id_barang"] ?>"
                                                >

                                                <input
                                                    type="number"
                                                    name="jumlah"
                                                    min="1"
                                                    max="<?= (int) $produk["stok_kasir"] ?>"
                                                    value="<?= (int) $produk["jumlah"] ?>"
                                                    required
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-primary"
                                                >
                                                    Ubah
                                                </button>

                                            </form>

                                        </td>

                                        <td>
                                            <?= number_format(
                                                $produk["stok_kasir"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>
                                            Rp <?= number_format(
                                                $produk["subtotal"],
                                                0,
                                                ",",
                                                "."
                                            ) ?>
                                        </td>

                                        <td>

                                            <form
                                                method="POST"
                                                action=""
                                                onsubmit="return confirm('Hapus produk dari keranjang?')"
                                            >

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
                                                    name="aksi"
                                                    value="hapus"
                                                >

                                                <input
                                                    type="hidden"
                                                    name="id_barang"
                                                    value="<?= (int) $produk["id_barang"] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger"
                                                >
                                                    Hapus
                                                </button>

                                            </form>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>


                    <!-- RINGKASAN PESANAN -->
                    <div class="order-summary">

                        <h2>Ringkasan Pesanan</h2>

                        <p>
                            Total Jenis Produk:
                            <strong>
                                <?= count($daftarKeranjang) ?>
                            </strong>
                        </p>

                        <p>
                            Total Item:
                            <strong>
                                <?= number_format($totalItem, 0, ",", ".") ?>
                            </strong>
                        </p>

                        <h3>
                            Total Belanja:
                            Rp <?= number_format(
                                $totalBelanja,
                                0,
                                ",",
                                "."
                            ) ?>
                        </h3>

                    </div>


                    <!-- AKSI KERANJANG -->
                    <div class="form-actions">

                        <a
                            href="index.php"
                            class="btn btn-secondary"
                        >
                            Tambah Produk
                        </a>

                        <a
                            href="pembayaran.php"
                            class="btn btn-primary"
                        >
                            Lanjut ke Pembayaran
                        </a>

                        <form
                            method="POST"
                            action=""
                            onsubmit="return confirm('Kosongkan seluruh keranjang?')"
                        >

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
                                name="aksi"
                                value="kosongkan"
                            >

                            <button
                                type="submit"
                                class="btn btn-danger"
                            >
                                Kosongkan Keranjang
                            </button>

                        </form>

                    </div>

                <?php else: ?>

                    <div class="empty-state">

                        <h3>Keranjang Masih Kosong</h3>

                        <p>
                            Belum ada produk yang ditambahkan ke pesanan.
                        </p>

                        <a
                            href="index.php"
                            class="btn btn-primary"
                        >
                            Cari Produk
                        </a>

                    </div>

                <?php endif; ?>

            </section>

        </main>

    </div>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

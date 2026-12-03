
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

// Ambil ID supplier
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?pesan=id_tidak_valid");
    exit;
}

// Ambil data supplier
$stmt = mysqli_prepare(
    $conn,
    "SELECT
        id_supplier,
        nama_supplier,
        alamat,
        no_telp,
        email,
        status
     FROM supplier
     WHERE id_supplier = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Gagal menyiapkan query: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$supplier = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$supplier) {
    header("Location: index.php?pesan=data_tidak_ditemukan");
    exit;
}

$error = "";

// Isi awal form
$nama = $supplier["nama_supplier"];
$alamat = $supplier["alamat"] ?? "";
$no_telp = $supplier["no_telp"] ?? "";
$email = $supplier["email"] ?? "";
$status = $supplier["status"];

// Proses update supplier
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama_supplier"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");
    $no_telp = trim($_POST["no_telp"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $status = $_POST["status"] ?? "";

    if ($nama === "") {

        $error = "Nama supplier wajib diisi.";

    } elseif (mb_strlen($nama) > 100) {

        $error = "Nama supplier maksimal 100 karakter.";

    } elseif (mb_strlen($no_telp) > 30) {

        $error = "Nomor telepon maksimal 30 karakter.";

    } elseif (mb_strlen($email) > 150) {

        $error = "Email maksimal 150 karakter.";

    } elseif (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $error = "Format email tidak valid.";

    } elseif (!in_array($status, ["AKTIF", "NONAKTIF"], true)) {

        $error = "Status supplier tidak valid.";

    } else {

        $update = mysqli_prepare(
            $conn,
            "UPDATE supplier
             SET
                nama_supplier = ?,
                alamat = ?,
                no_telp = ?,
                email = ?,
                status = ?
             WHERE id_supplier = ?"
        );

        if ($update) {

            mysqli_stmt_bind_param(
                $update,
                "sssssi",
                $nama,
                $alamat,
                $no_telp,
                $email,
                $status,
                $id
            );

            if (mysqli_stmt_execute($update)) {

                mysqli_stmt_close($update);

                header("Location: index.php?pesan=berhasil_diubah");
                exit;

            } else {

                $error = "Gagal memperbarui supplier: " .
                    mysqli_stmt_error($update);

            }

            mysqli_stmt_close($update);

        } else {

            $error = "Gagal menyiapkan query: " .
                mysqli_error($conn);

        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Supplier | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <header class="page-header">

            <h1>Edit Supplier</h1>

            <p>Perbarui informasi dan status supplier TransiStock.</p>

        </header>

        <!-- Pesan Error -->
        <?php if ($error !== ""): ?>

            <div class="notifikasi error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- Form Edit Supplier -->
        <section class="card">

            <form method="POST" action="">

                <div class="form-group">

                    <label for="nama_supplier">
                        Nama Supplier
                    </label>

                    <input
                        type="text"
                        id="nama_supplier"
                        name="nama_supplier"
                        maxlength="100"
                        value="<?= e($nama) ?>"
                        placeholder="Masukkan nama supplier"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="alamat">
                        Alamat
                    </label>

                    <textarea
                        id="alamat"
                        name="alamat"
                        rows="4"
                        placeholder="Masukkan alamat supplier"
                    ><?= e($alamat) ?></textarea>

                </div>

                <div class="form-group">

                    <label for="no_telp">
                        Nomor Telepon
                    </label>

                    <input
                        type="text"
                        id="no_telp"
                        name="no_telp"
                        maxlength="30"
                        value="<?= e($no_telp) ?>"
                        placeholder="Masukkan nomor telepon"
                    >

                </div>

                <div class="form-group">

                    <label for="email">
                        Email
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="150"
                        value="<?= e($email) ?>"
                        placeholder="Masukkan email supplier"
                    >

                </div>

                <div class="form-group">

                    <label for="status">
                        Status Supplier
                    </label>

                    <select
                        id="status"
                        name="status"
                        required
                    >

                        <option
                            value="AKTIF"
                            <?= $status === "AKTIF" ? "selected" : "" ?>
                        >
                            AKTIF
                        </option>

                        <option
                            value="NONAKTIF"
                            <?= $status === "NONAKTIF" ? "selected" : "" ?>
                        >
                            NONAKTIF
                        </option>

                    </select>

                    <small>
                        Supplier NONAKTIF tidak akan muncul pada pilihan
                        supplier saat Admin melakukan Barang Masuk.
                    </small>

                </div>

                <div class="form-actions">

                    <button type="submit" class="btn btn-primary">
                        Simpan Perubahan
                    </button>

                    <a href="index.php" class="btn btn-secondary">
                        Batal
                    </a>

                </div>

            </form>

        </section>

    </main>

</body>

</html>

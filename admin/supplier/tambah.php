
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

$error = "";

$nama = "";
$alamat = "";
$no_telp = "";
$email = "";

// Proses penyimpanan supplier
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama_supplier"] ?? "");
    $alamat = trim($_POST["alamat"] ?? "");
    $no_telp = trim($_POST["no_telp"] ?? "");
    $email = trim($_POST["email"] ?? "");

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

    } else {

        // Supplier baru otomatis berstatus AKTIF
        // berdasarkan default pada database.
        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO supplier
            (nama_supplier, alamat, no_telp, email)
            VALUES (?, ?, ?, ?)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $alamat,
                $no_telp,
                $email
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: index.php?pesan=berhasil_ditambahkan");
                exit;

            } else {

                $error = "Gagal menyimpan supplier: " .
                    mysqli_stmt_error($stmt);

            }

            mysqli_stmt_close($stmt);

        } else {

            $error = "Gagal menyiapkan penyimpanan data: " .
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

    <title>Tambah Supplier | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <header class="page-header">

            <h1>Tambah Supplier</h1>

            <p>Masukkan informasi pemasok barang baru.</p>

        </header>

        <!-- Pesan Error -->
        <?php if ($error !== ""): ?>

            <div class="notifikasi error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- Form Tambah Supplier -->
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

                <div class="form-actions">

                    <button type="submit" class="btn btn-primary">
                        Simpan Supplier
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

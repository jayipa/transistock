
<?php
session_start();

if (!isset($_SESSION['id_user']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

require_once "../../config/koneksi.php";

$idUser = (int) $_SESSION['id_user'];
$error = "";
$success = "";

// Token keamanan form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Ambil data Admin
$stmtUser = mysqli_prepare(
    $conn,
    "SELECT id_user, nama, email, role, created_at, password
     FROM users
     WHERE id_user = ? AND role = 'admin'
     LIMIT 1"
);

mysqli_stmt_bind_param($stmtUser, "i", $idUser);
mysqli_stmt_execute($stmtUser);

$resultUser = mysqli_stmt_get_result($stmtUser);
$admin = mysqli_fetch_assoc($resultUser);

if (!$admin) {
    session_destroy();
    header("Location: ../login.php");
    exit;
}

// Proses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {

        $aksi = $_POST['aksi'] ?? '';

        // ==============================
        // UPDATE PROFIL
        // ==============================
        if ($aksi === 'update_profil') {

            $nama = trim($_POST['nama'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($nama === '' || $email === '') {
                $error = "Nama dan email wajib diisi.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Format email tidak valid.";
            } else {

                // Periksa email agar tidak digunakan akun lain
                $stmtCek = mysqli_prepare(
                    $conn,
                    "SELECT id_user FROM users
                     WHERE email = ? AND id_user != ?
                     LIMIT 1"
                );

                mysqli_stmt_bind_param($stmtCek, "si", $email, $idUser);
                mysqli_stmt_execute($stmtCek);

                $resultCek = mysqli_stmt_get_result($stmtCek);

                if (mysqli_num_rows($resultCek) > 0) {
                    $error = "Email sudah digunakan oleh akun lain.";
                } else {

                    $stmtUpdate = mysqli_prepare(
                        $conn,
                        "UPDATE users
                         SET nama = ?, email = ?
                         WHERE id_user = ? AND role = 'admin'"
                    );

                    mysqli_stmt_bind_param(
                        $stmtUpdate,
                        "ssi",
                        $nama,
                        $email,
                        $idUser
                    );

                    if (mysqli_stmt_execute($stmtUpdate)) {

                        $_SESSION['nama'] = $nama;

                        $success = "Profil berhasil diperbarui.";

                    } else {
                        $error = "Gagal memperbarui profil.";
                    }

                    mysqli_stmt_close($stmtUpdate);
                }

                mysqli_stmt_close($stmtCek);
            }

        }

        // ==============================
        // UPDATE PASSWORD
        // ==============================
        elseif ($aksi === 'update_password') {

            $passwordLama = $_POST['password_lama'] ?? '';
            $passwordBaru = $_POST['password_baru'] ?? '';
            $konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

            if (
                $passwordLama === '' ||
                $passwordBaru === '' ||
                $konfirmasiPassword === ''
            ) {
                $error = "Semua kolom password wajib diisi.";
            } elseif (!password_verify($passwordLama, $admin['password'])) {
                $error = "Password lama yang dimasukkan salah.";
            } elseif (strlen($passwordBaru) < 8) {
                $error = "Password baru minimal 8 karakter.";
            } elseif ($passwordBaru !== $konfirmasiPassword) {
                $error = "Konfirmasi password baru tidak cocok.";
            } elseif ($passwordLama === $passwordBaru) {
                $error = "Password baru harus berbeda dari password lama.";
            } else {

                $passwordHash = password_hash(
                    $passwordBaru,
                    PASSWORD_DEFAULT
                );

                $stmtPassword = mysqli_prepare(
                    $conn,
                    "UPDATE users
                     SET password = ?
                     WHERE id_user = ? AND role = 'admin'"
                );

                mysqli_stmt_bind_param(
                    $stmtPassword,
                    "si",
                    $passwordHash,
                    $idUser
                );

                if (mysqli_stmt_execute($stmtPassword)) {
                    $success = "Password berhasil diperbarui.";
                } else {
                    $error = "Gagal memperbarui password.";
                }

                mysqli_stmt_close($stmtPassword);
            }

        } else {
            $error = "Aksi tidak dikenali.";
        }
    }

    // Ambil kembali data terbaru
    mysqli_stmt_execute($stmtUser);
    $resultUser = mysqli_stmt_get_result($stmtUser);
    $admin = mysqli_fetch_assoc($resultUser);
}

mysqli_stmt_close($stmtUser);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Profil & Pengaturan | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

<div class="main-content">

    <div class="page-header">
        <div>
            <h1>Profil & Pengaturan</h1>
            <p>Kelola informasi profil dan keamanan akun Admin.</p>
        </div>

        <a href="../dashboard.php" class="btn btn-secondary">
            Kembali
        </a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>


    <!-- INFORMASI PROFIL -->
    <section class="content-card">

        <div class="section-header">
            <h2>Informasi Profil</h2>
        </div>

        <div class="profile-info">

            <div class="form-group">
                <label>Nama Lengkap</label>

                <input
                    type="text"
                    value="<?= htmlspecialchars($admin['nama']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Email</label>

                <input
                    type="email"
                    value="<?= htmlspecialchars($admin['email']) ?>"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Role Pengguna</label>

                <input
                    type="text"
                    value="Administrator"
                    readonly
                >
            </div>

            <div class="form-group">
                <label>Tanggal Bergabung</label>

                <input
                    type="text"
                    value="<?= date('d-m-Y', strtotime($admin['created_at'])) ?>"
                    readonly
                >
            </div>

        </div>

    </section>


    <!-- EDIT PROFIL -->
    <section class="content-card">

        <div class="section-header">
            <h2>Edit Profil</h2>
        </div>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <input
                type="hidden"
                name="aksi"
                value="update_profil"
            >

            <div class="form-group">
                <label for="nama">Nama Lengkap</label>

                <input
                    type="text"
                    name="nama"
                    id="nama"
                    value="<?= htmlspecialchars($admin['nama']) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Email</label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    value="<?= htmlspecialchars($admin['email']) ?>"
                    required
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan Profil
                </button>
            </div>

        </form>

    </section>


    <!-- KEAMANAN AKUN -->
    <section class="content-card">

        <div class="section-header">
            <h2>Keamanan Akun</h2>
        </div>

        <p>
            Ubah password secara berkala untuk menjaga keamanan akun TransiStock.
        </p>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>"
            >

            <input
                type="hidden"
                name="aksi"
                value="update_password"
            >

            <div class="form-group">
                <label for="password_lama">
                    Password Lama
                </label>

                <input
                    type="password"
                    name="password_lama"
                    id="password_lama"
                    placeholder="Masukkan password lama"
                    autocomplete="current-password"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password_baru">
                    Password Baru
                </label>

                <input
                    type="password"
                    name="password_baru"
                    id="password_baru"
                    placeholder="Minimal 8 karakter"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-group">
                <label for="konfirmasi_password">
                    Konfirmasi Password Baru
                </label>

                <input
                    type="password"
                    name="konfirmasi_password"
                    id="konfirmasi_password"
                    placeholder="Ulangi password baru"
                    minlength="8"
                    autocomplete="new-password"
                    required
                >
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Ubah Password
                </button>
            </div>

        </form>

    </section>
     <div style="margin-top: 25px;">
    <a href="../dashboard.php" class="btn-back-dashboard">
        Kembali ke Dashboard
    </a>

</div>

</body>
</html>

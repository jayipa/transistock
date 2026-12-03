
<?php
session_start();

require_once "../config/koneksi.php";

$error = "";

// Jika halaman login dibuka, tampilkan form login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Email dan password wajib diisi.";

    } else {

        // Cari akun khusus Kasir
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_user, nama, email, password, role
             FROM users
             WHERE email = ? AND role = 'kasir'
             LIMIT 1"
        );

        if (!$stmt) {

            $error = "Terjadi kesalahan pada sistem. Silakan coba lagi.";

        } else {

            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);
            $user = mysqli_fetch_assoc($result);

            if ($user && password_verify($password, $user["password"])) {

                $_SESSION = [];
                // Ganti ID session setelah autentikasi berhasil.
                session_regenerate_id(true);

                $_SESSION["id_user"] = $user["id_user"];
                $_SESSION["nama"] = $user["nama"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                header("Location: dashboard.php");
                exit;

            } else {

                $error = "Email atau password salah.";

            }

            mysqli_stmt_close($stmt);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Kasir | TransiStock</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="login-page">

    <div class="login-container">

        <div class="login-card">

            <div class="login-header">

                <img
                    src="../assets/images/logo-transistock.webp"
                    alt="Logo TransiStock"
                    class="login-logo"
                >

                <h1>TransiStock</h1>

                <p>Silakan masuk ke akun Kasir Anda</p>

            </div>

            <?php if ($error !== ""): ?>

                <div class="notifikasi error">
                    <?= htmlspecialchars(
                        $error,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="">

                <div class="form-group">

                    <label for="email">
                        Email
                    </label>

                    <input
                        type="email"
                        name="email"
                        id="email"
                        placeholder="Masukkan email Kasir"
                        value="<?= htmlspecialchars(
                            $_POST["email"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        autocomplete="username"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <input
                        type="password"
                        name="password"
                        id="password"
                        placeholder="Masukkan password"
                        autocomplete="current-password"
                        required
                    >

                </div>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    Login sebagai Kasir
                </button>

            </form>

        </div>

    </div>

</body>

</html>

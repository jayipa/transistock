
<?php
session_start();

include "../config/koneksi.php";

$error = "";

// Proses login
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_user, nama, email, password, role
         FROM users
         WHERE email = ? AND role = 'manager'
         LIMIT 1"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $manager = mysqli_fetch_assoc($result);

        if (
            $manager &&
            password_verify($password, $manager["password"])
        ) {

            $_SESSION = [];
            // Ganti ID sesi setelah autentikasi berhasil.
            session_regenerate_id(true);

            $_SESSION["id_user"] = $manager["id_user"];
            $_SESSION["nama"] = $manager["nama"];
            $_SESSION["role"] = $manager["role"];

            mysqli_stmt_close($stmt);

            header("Location: dashboard.php");
            exit;

        } else {

            $error = "Email atau password salah!";

        }

        mysqli_stmt_close($stmt);

    } else {

        $error = "Terjadi kesalahan saat mengakses database.";

    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login Manager | TransiStock</title>

    <!-- CSS UTAMA TRANSISTOCK -->
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body class="login-page">

    <main class="login-container">

        <div class="login-card">

            <div class="login-header">

                <img
                    src="../assets/images/logo-transistock.webp"
                    alt="Logo TransiStock"
                    class="login-logo"
                >

                <h2>Login Manager</h2>

                <p>Silakan masuk ke akun Manager TransiStock.</p>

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

                    <label for="email">Email</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="Masukkan email"
                        value="<?= htmlspecialchars(
                            $_POST["email"] ?? "",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="password">Password</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="Masukkan password"
                        required
                    >

                </div>

                <button type="submit" class="btn-login">
                    Masuk
                </button>

            </form>

        </div>

    </main>

</body>

</html>

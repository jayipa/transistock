
<?php
include "config/koneksi.php";

$nama = "Kasir TransiStock";
$email = "kasir@transistock.com";
$password = "Kasir123!";
$hashPassword = password_hash($password, PASSWORD_DEFAULT);

$cek = mysqli_prepare(
    $conn,
    "SELECT id_user FROM users WHERE email = ? LIMIT 1"
);

mysqli_stmt_bind_param($cek, "s", $email);
mysqli_stmt_execute($cek);

$result = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($result) > 0) {
    die("Email Kasir sudah terdaftar.");
}

mysqli_stmt_close($cek);

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users (nama, email, password, role)
     VALUES (?, ?, ?, 'kasir')"
);

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $nama,
    $email,
    $hashPassword
);

if (mysqli_stmt_execute($stmt)) {
    echo "Akun Kasir berhasil dibuat!";
    echo "<br>Email: " . $email;
    echo "<br>Password: " . $password;
} else {
    echo "Gagal membuat akun: " . mysqli_stmt_error($stmt);
}

mysqli_stmt_close($stmt);
?>

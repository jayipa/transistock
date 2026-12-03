
<?php
include "config/koneksi.php";

$nama = "Administrator";
$email = "admin@transistock.com";
$password = password_hash("Admin123!", PASSWORD_DEFAULT);
$role = "admin";

$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users (nama, email, password, role)
     VALUES (?, ?, ?, ?)"
);

mysqli_stmt_bind_param(
    $stmt,
    "ssss",
    $nama,
    $email,
    $password,
    $role
);

if (mysqli_stmt_execute($stmt)) {
    echo "Akun Admin berhasil dibuat!";
} else {
    echo "Gagal membuat akun: " . mysqli_stmt_error($stmt);
}

mysqli_stmt_close($stmt);
?>

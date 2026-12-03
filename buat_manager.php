
<?php
include "config/koneksi.php";

// DATA AKUN MANAGER
$nama = "Manager TransiStock";
$email = "manager@transistock.com";
$password = "Manager123!";

// Periksa apakah email sudah digunakan
$cek = mysqli_prepare(
    $conn,
    "SELECT id_user FROM users WHERE email = ? LIMIT 1"
);

mysqli_stmt_bind_param($cek, "s", $email);
mysqli_stmt_execute($cek);

$result = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($result) > 0) {
    die("Email Manager sudah terdaftar.");
}

mysqli_stmt_close($cek);

// Enkripsi password
$hashPassword = password_hash($password, PASSWORD_DEFAULT);

// Simpan akun Manager
$stmt = mysqli_prepare(
    $conn,
    "INSERT INTO users (nama, email, password, role)
     VALUES (?, ?, ?, 'manager')"
);

mysqli_stmt_bind_param(
    $stmt,
    "sss",
    $nama,
    $email,
    $hashPassword
);

if (mysqli_stmt_execute($stmt)) {

    echo "Akun Manager berhasil dibuat!<br>";
    echo "Email: " . htmlspecialchars($email) . "<br>";
    echo "Password: " . htmlspecialchars($password);

} else {

    echo "Gagal membuat akun Manager: " .
        htmlspecialchars(mysqli_stmt_error($stmt));

}

mysqli_stmt_close($stmt);
?>

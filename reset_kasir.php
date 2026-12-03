
<?php
include "config/koneksi.php";

$email = "kasir@transistock.com";
$passwordBaru = "Kasir123!";
$hash = password_hash($passwordBaru, PASSWORD_DEFAULT);

$stmt = mysqli_prepare(
    $conn,
    "UPDATE users
     SET password = ?
     WHERE email = ? AND role = 'kasir'"
);

mysqli_stmt_bind_param($stmt, "ss", $hash, $email);
mysqli_stmt_execute($stmt);

if (mysqli_stmt_affected_rows($stmt) >= 0) {
    echo "Password Kasir berhasil diperbarui!";
    echo "<br>Email: " . $email;
    echo "<br>Password: " . $passwordBaru;
} else {
    echo "Gagal memperbarui password.";
}

mysqli_stmt_close($stmt);
?>

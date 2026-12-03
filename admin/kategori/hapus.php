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

// Hanya menerima metode POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

// Ambil ID kategori
$id = filter_input(INPUT_POST, "id_kategori", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?pesan=id_tidak_valid");
    exit;
}

// Ambil data kategori
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_kategori, nama_kategori, foto
     FROM kategori
     WHERE id_kategori = ?"
);

if (!$stmt) {
    header("Location: index.php?pesan=gagal_dihapus");
    exit;
}

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$kategori = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$kategori) {
    header("Location: index.php?pesan=data_tidak_ditemukan");
    exit;
}

// Periksa apakah kategori sudah digunakan barang
$cek = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM barang
     WHERE id_kategori = ?"
);

if (!$cek) {
    header("Location: index.php?pesan=gagal_dihapus");
    exit;
}

mysqli_stmt_bind_param($cek, "i", $id);
mysqli_stmt_execute($cek);

$hasil = mysqli_stmt_get_result($cek);
$dataCek = mysqli_fetch_assoc($hasil);

mysqli_stmt_close($cek);

// Kategori tidak boleh dihapus jika sudah digunakan
if ((int)$dataCek["total"] > 0) {
    header("Location: index.php?pesan=kategori_digunakan");
    exit;
}

// Hapus kategori dari database
$hapus = mysqli_prepare(
    $conn,
    "DELETE FROM kategori
     WHERE id_kategori = ?"
);

if (!$hapus) {
    header("Location: index.php?pesan=gagal_dihapus");
    exit;
}

mysqli_stmt_bind_param($hapus, "i", $id);

if (mysqli_stmt_execute($hapus)) {

    mysqli_stmt_close($hapus);

    // Hapus foto setelah data berhasil dihapus
    if (!empty($kategori["foto"])) {

        $fotoPath = __DIR__
            . "/../../uploads/kategori/"
            . basename($kategori["foto"]);

        if (is_file($fotoPath)) {
            unlink($fotoPath);
        }
    }

    header("Location: index.php?pesan=berhasil_dihapus");
    exit;

} else {

    mysqli_stmt_close($hapus);

    header("Location: index.php?pesan=gagal_dihapus");
    exit;
}
?>

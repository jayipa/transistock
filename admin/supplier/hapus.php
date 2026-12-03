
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

// Ambil ID supplier
$id = filter_input(INPUT_POST, "id_supplier", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?pesan=id_tidak_valid");
    exit;
}

// Tentukan aksi
$aksi = $_POST["aksi"] ?? "hapus";

// Validasi aksi
if (!in_array($aksi, ["hapus", "nonaktifkan", "aktifkan"], true)) {
    header("Location: index.php?pesan=gagal_dihapus");
    exit;
}

// Mulai transaksi database
mysqli_begin_transaction($conn);

try {

    // Ambil data supplier dan kunci baris
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_supplier, status
         FROM supplier
         WHERE id_supplier = ?
         FOR UPDATE"
    );

    if (!$stmt) {
        throw new Exception("Gagal memeriksa supplier.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $supplier = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$supplier) {
        throw new Exception("data_tidak_ditemukan");
    }

    // Proses mengaktifkan kembali supplier
    if ($aksi === "aktifkan") {

        $aktifkan = mysqli_prepare(
            $conn,
            "UPDATE supplier
             SET status = 'AKTIF'
             WHERE id_supplier = ?"
        );

        if (!$aktifkan) {
            throw new Exception("Gagal mengaktifkan supplier.");
        }

        mysqli_stmt_bind_param($aktifkan, "i", $id);

        if (!mysqli_stmt_execute($aktifkan)) {
            mysqli_stmt_close($aktifkan);
            throw new Exception("Gagal mengaktifkan supplier.");
        }

        mysqli_stmt_close($aktifkan);

        mysqli_commit($conn);

        header("Location: index.php?pesan=berhasil_diaktifkan");
        exit;
    }

    // Periksa riwayat penerimaan barang
    $cekMasuk = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM barang_masuk
         WHERE id_supplier = ?"
    );

    if (!$cekMasuk) {
        throw new Exception("Gagal memeriksa riwayat supplier.");
    }

    mysqli_stmt_bind_param($cekMasuk, "i", $id);
    mysqli_stmt_execute($cekMasuk);

    $dataMasuk = mysqli_fetch_assoc(
        mysqli_stmt_get_result($cekMasuk)
    );

    mysqli_stmt_close($cekMasuk);

    $totalTransaksi = (int)$dataMasuk["total"];

    // Proses menonaktifkan supplier
    if ($aksi === "nonaktifkan") {

        if ($totalTransaksi === 0) {
            throw new Exception("gagal_dihapus");
        }

        $nonaktifkan = mysqli_prepare(
            $conn,
            "UPDATE supplier
             SET status = 'NONAKTIF'
             WHERE id_supplier = ?"
        );

        if (!$nonaktifkan) {
            throw new Exception("Gagal menonaktifkan supplier.");
        }

        mysqli_stmt_bind_param($nonaktifkan, "i", $id);

        if (!mysqli_stmt_execute($nonaktifkan)) {
            mysqli_stmt_close($nonaktifkan);
            throw new Exception("Gagal menonaktifkan supplier.");
        }

        mysqli_stmt_close($nonaktifkan);

        mysqli_commit($conn);

        header("Location: index.php?pesan=berhasil_dinonaktifkan");
        exit;
    }

    // Supplier yang memiliki riwayat tidak boleh dihapus permanen
    if ($totalTransaksi > 0) {
        throw new Exception("supplier_digunakan");
    }

    // Hapus permanen jika belum memiliki riwayat penerimaan
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM supplier
         WHERE id_supplier = ?"
    );

    if (!$hapus) {
        throw new Exception("Gagal menyiapkan penghapusan supplier.");
    }

    mysqli_stmt_bind_param($hapus, "i", $id);

    if (!mysqli_stmt_execute($hapus)) {
        mysqli_stmt_close($hapus);
        throw new Exception("Gagal menghapus supplier.");
    }

    mysqli_stmt_close($hapus);

    mysqli_commit($conn);

    header("Location: index.php?pesan=berhasil_dihapus");
    exit;

} catch (Exception $e) {

    mysqli_rollback($conn);

    $pesanError = $e->getMessage();

    if ($pesanError === "data_tidak_ditemukan") {
        header("Location: index.php?pesan=data_tidak_ditemukan");
    } elseif ($pesanError === "supplier_digunakan") {
        header("Location: index.php?pesan=supplier_digunakan");
    } else {
        header("Location: index.php?pesan=gagal_dihapus");
    }

    exit;
}
?>

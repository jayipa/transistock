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

// Ambil ID kategori
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    header("Location: index.php?pesan=id_tidak_valid");
    exit;
}

// Ambil data kategori
$stmt = mysqli_prepare(
    $conn,
    "SELECT id_kategori, nama_kategori, deskripsi, status, foto
     FROM kategori
     WHERE id_kategori = ?"
);

if (!$stmt) {
    die("Query kategori gagal disiapkan.");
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

$error = "";

// Proses update kategori
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama_kategori"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $status = $_POST["status"] ?? "";

    // Validasi input
    if ($nama === "") {
        $error = "Nama kategori wajib diisi.";

    } elseif (!in_array($status, ["AKTIF", "NONAKTIF"], true)) {
        $error = "Status kategori tidak valid.";
    }

    $fotoBaru = $kategori["foto"];
    $fotoUploadBaru = null;

    // Proses upload foto baru
    if (
        $error === "" &&
        isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {

        $file = $_FILES["foto"];

        if ($file["error"] !== UPLOAD_ERR_OK) {
            $error = "Upload foto gagal.";

        } elseif ($file["size"] > 10 * 1024 * 1024) {
            $error = "Ukuran foto maksimal 10 MB.";

        } else {

            $info = getimagesize($file["tmp_name"]);
            $mime = $info["mime"] ?? "";

            $format = [
                "image/jpeg" => "jpg",
                "image/png" => "png",
                "image/webp" => "webp"
            ];

            if (!isset($format[$mime])) {
                $error = "Format foto harus JPG, PNG, atau WEBP.";

            } else {

                $folder = __DIR__ . "/../../uploads/kategori/";

                if (!is_dir($folder)) {
                    if (!mkdir($folder, 0755, true)) {
                        $error = "Folder kategori gagal dibuat.";
                    }
                }

                if (
                    $error === "" &&
                    !is_writable($folder)
                ) {
                    $error = "Folder kategori tidak memiliki izin tulis.";
                }

                if ($error === "") {

                    $namaFile = bin2hex(random_bytes(16))
                        . "." . $format[$mime];

                    if (move_uploaded_file(
                        $file["tmp_name"],
                        $folder . $namaFile
                    )) {

                        $fotoBaru = $namaFile;
                        $fotoUploadBaru = $namaFile;

                    } else {
                        $error = "Foto baru gagal disimpan.";
                    }
                }
            }
        }
    }

    // Simpan perubahan kategori
    if ($error === "") {

        $update = mysqli_prepare(
            $conn,
            "UPDATE kategori
             SET nama_kategori = ?,
                 deskripsi = ?,
                 status = ?,
                 foto = ?
             WHERE id_kategori = ?"
        );

        if (!$update) {

            $error = "Query update gagal disiapkan.";

        } else {

            mysqli_stmt_bind_param(
                $update,
                "ssssi",
                $nama,
                $deskripsi,
                $status,
                $fotoBaru,
                $id
            );

            if (mysqli_stmt_execute($update)) {

                mysqli_stmt_close($update);

                // Hapus foto lama setelah update berhasil
                if (
                    $fotoUploadBaru !== null &&
                    !empty($kategori["foto"])
                ) {

                    $fotoLama = __DIR__
                        . "/../../uploads/kategori/"
                        . basename($kategori["foto"]);

                    if (is_file($fotoLama)) {
                        unlink($fotoLama);
                    }
                }

                header("Location: index.php?pesan=berhasil_diubah");
                exit;

            } else {

                if (mysqli_errno($conn) == 1062) {
                    $error = "Nama kategori sudah digunakan.";
                } else {
                    $error = "Gagal memperbarui kategori: "
                        . mysqli_stmt_error($update);
                }

                mysqli_stmt_close($update);

                // Hapus foto baru jika update gagal
                if ($fotoUploadBaru !== null) {

                    $fotoBaruPath = __DIR__
                        . "/../../uploads/kategori/"
                        . $fotoUploadBaru;

                    if (is_file($fotoBaruPath)) {
                        unlink($fotoBaruPath);
                    }
                }
            }
        }
    }

    // Pertahankan nilai form jika terjadi kesalahan
    $kategori["nama_kategori"] = $nama;
    $kategori["deskripsi"] = $deskripsi;
    $kategori["status"] = $status;

    if ($fotoUploadBaru !== null && $error !== "") {
        $kategori["foto"] = $fotoBaru;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Kategori | TransiStock</title>

    <!-- CSS Utama TransiStock -->
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <header class="page-header">

            <h1>Edit Kategori</h1>

            <p>Perbarui informasi kategori barang TransiStock.</p>

        </header>

        <!-- Notifikasi Error -->
        <?php if ($error !== ""): ?>

            <div class="notifikasi error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- Form Edit Kategori -->
        <section class="card">

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">

                    <label for="nama_kategori">Nama Kategori</label>

                    <input
                        type="text"
                        id="nama_kategori"
                        name="nama_kategori"
                        maxlength="100"
                        value="<?= e($kategori["nama_kategori"]) ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="deskripsi">Deskripsi</label>

                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="4"
                    ><?= e($kategori["deskripsi"]) ?></textarea>

                </div>

                <div class="form-group">

                    <label for="status">Status Kategori</label>

                    <select id="status" name="status" required>

                        <option value="AKTIF"
                            <?= $kategori["status"] === "AKTIF" ? "selected" : "" ?>>
                            Aktif
                        </option>

                        <option value="NONAKTIF"
                            <?= $kategori["status"] === "NONAKTIF" ? "selected" : "" ?>>
                            Nonaktif
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label>Foto Saat Ini</label>

                    <?php if (!empty($kategori["foto"])): ?>

                        <img
                            src="../../uploads/kategori/<?= rawurlencode(basename($kategori["foto"])) ?>"
                            alt="Foto kategori"
                            class="foto-preview"
                        >

                    <?php else: ?>

                        <p>Belum ada foto.</p>

                    <?php endif; ?>

                </div>

                <div class="form-group">

                    <label for="foto">Ganti Foto Kategori</label>

                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <p>Format JPG, PNG, atau WEBP. Maksimal 10 MB.</p>

                </div>

                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Batal
                </a>

            </form>

        </section>

    </main>

</body>

</html>

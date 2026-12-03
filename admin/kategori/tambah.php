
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

$error = "";

// Proses tambah kategori
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nama = trim($_POST["nama_kategori"] ?? "");
    $deskripsi = trim($_POST["deskripsi"] ?? "");
    $status = $_POST["status"] ?? "AKTIF";
    $foto = null;

    // Validasi input
    if ($nama === "") {
        $error = "Nama kategori wajib diisi.";

    } elseif (!in_array($status, ["AKTIF", "NONAKTIF"], true)) {
        $error = "Status kategori tidak valid.";
    }

    // Proses upload foto
    if ($error === "" && isset($_FILES["foto"])) {

        $file = $_FILES["foto"];

        if ($file["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($file["error"] !== UPLOAD_ERR_OK) {
                $error = "Upload foto gagal.";

            } elseif ($file["size"] > 10 * 1024 * 1024) {
                $error = "Ukuran foto maksimal 10 MB.";

            } else {

                $info = getimagesize($file["tmp_name"]);
                $mime = $info["mime"] ?? "";

                $format = [
                    "image/jpeg" => "jpg",
                    "image/png"  => "png",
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

                    if ($error === "" && !is_writable($folder)) {
                        $error = "Folder uploads/kategori tidak memiliki izin tulis.";
                    }

                    if ($error === "") {

                        $namaFile = bin2hex(random_bytes(16))
                            . "." . $format[$mime];

                        $tujuan = $folder . $namaFile;

                        if (move_uploaded_file($file["tmp_name"], $tujuan)) {
                            $foto = $namaFile;
                        } else {
                            $error = "Foto gagal disimpan.";
                        }
                    }
                }
            }
        }
    }

    // Simpan kategori ke database
    if ($error === "") {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO kategori
            (nama_kategori, deskripsi, status, foto)
            VALUES (?, ?, ?, ?)"
        );

        if (!$stmt) {

            $error = "Query database gagal disiapkan.";

        } else {

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $deskripsi,
                $status,
                $foto
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                header("Location: index.php?pesan=berhasil_ditambahkan");
                exit;

            } else {

                if (mysqli_errno($conn) == 1062) {
                    $error = "Nama kategori sudah digunakan.";
                } else {
                    $error = "Gagal menyimpan kategori: "
                        . mysqli_stmt_error($stmt);
                }

                // Hapus foto jika database gagal menyimpan
                if ($foto !== null) {

                    $path = __DIR__ . "/../../uploads/kategori/" . $foto;

                    if (file_exists($path)) {
                        unlink($path);
                    }
                }
            }

            mysqli_stmt_close($stmt);
        }
    }
}

// Fungsi pengamanan output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tambah Kategori | TransiStock</title>

    <!-- CSS Utama TransiStock -->
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <header class="page-header">

            <h1>Tambah Kategori</h1>

            <p>Tambahkan kategori baru untuk mengelompokkan produk.</p>

        </header>

        <!-- Pesan Error -->
        <?php if ($error !== ""): ?>

            <div class="notifikasi error">
                <?= e($error) ?>
            </div>

        <?php endif; ?>

        <!-- Form Tambah Kategori -->
        <section class="card">

            <form method="POST" enctype="multipart/form-data">

                <div class="form-group">

                    <label for="nama_kategori">Nama Kategori</label>

                    <input
                        type="text"
                        id="nama_kategori"
                        name="nama_kategori"
                        maxlength="100"
                        value="<?= e($_POST["nama_kategori"] ?? "") ?>"
                        required
                    >

                </div>

                <div class="form-group">

                    <label for="deskripsi">Deskripsi</label>

                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="4"
                    ><?= e($_POST["deskripsi"] ?? "") ?></textarea>

                </div>

                <div class="form-group">

                    <label for="status">Status Kategori</label>

                    <select id="status" name="status" required>

                        <option value="AKTIF"
                            <?= ($_POST["status"] ?? "AKTIF") === "AKTIF" ? "selected" : "" ?>>
                            Aktif
                        </option>

                        <option value="NONAKTIF"
                            <?= ($_POST["status"] ?? "") === "NONAKTIF" ? "selected" : "" ?>>
                            Nonaktif
                        </option>

                    </select>

                </div>

                <div class="form-group">

                    <label for="foto">Foto Kategori</label>

                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp"
                    >

                    <p>
                        Format JPG, PNG, atau WEBP.
                        Maksimal 10 MB.
                    </p>

                </div>

                <button type="submit" class="btn btn-primary">
                    Simpan Kategori
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Batal
                </a>

            </form>

        </section>

    </main>

</body>

</html>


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

// Pengamanan output
function e($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}

// Notifikasi
$pesan = $_GET["pesan"] ?? "";

$notifikasi = [
    "berhasil_ditambahkan" => "Kategori berhasil ditambahkan.",
    "berhasil_diubah" => "Kategori berhasil diperbarui.",
    "berhasil_dihapus" => "Kategori berhasil dihapus.",
    "kategori_digunakan" => "Kategori tidak bisa dihapus karena sudah digunakan oleh barang.",
    "gagal_dihapus" => "Kategori gagal dihapus.",
    "data_tidak_ditemukan" => "Kategori tidak ditemukan.",
    "id_tidak_valid" => "ID kategori tidak valid."
];

$pesanTampil = $notifikasi[$pesan] ?? "";

$pesanError = in_array($pesan, [
    "kategori_digunakan",
    "gagal_dihapus",
    "data_tidak_ditemukan",
    "id_tidak_valid"
], true);

// Ambil data kategori
$query = mysqli_query(
    $conn,
    "SELECT id_kategori, nama_kategori, deskripsi, status, foto
     FROM kategori
     ORDER BY id_kategori DESC"
);

if (!$query) {
    die("Gagal mengambil data kategori: " . mysqli_error($conn));
}

$totalKategori = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Kategori | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

    <style>
        /* HALAMAN MANAJEMEN KATEGORI */

        .category-page {
            width: 100%;
            max-width: 1500px;
            margin: 0 auto;
        }

        .category-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            margin-bottom: 28px;
        }

        .category-heading h1 {
            margin: 0 0 7px;
            color: #202124;
            font-size: 30px;
            font-weight: 800;
        }

        .category-heading p {
            margin: 0;
            color: #737b89;
            font-size: 15px;
        }

        .category-count {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 14px;
            border-radius: 10px;
            background: #eeedff;
            color: #5145e5;
            font-size: 14px;
            font-weight: 700;
            white-space: nowrap;
        }

        .category-actions {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 22px;
        }

        .category-alert {
            padding: 14px 18px;
            margin-bottom: 20px;
            border: 1px solid #bbf7d0;
            border-radius: 11px;
            background: #f0fdf4;
            color: #166534;
            font-size: 14px;
        }

        .category-alert.error {
            border-color: #fecaca;
            background: #fef2f2;
            color: #991b1b;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            align-items: stretch;
        }

        .category-item {
            display: flex;
            flex-direction: column;
            min-width: 0;
            overflow: hidden;
            border: 1px solid #e5e7eb;
            border-radius: 17px;
            background: #fff;
            box-shadow: 0 3px 14px rgba(15, 23, 42, .06);
            transition: transform .2s ease, box-shadow .2s ease;
        }

        .category-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 9px 24px rgba(15, 23, 42, .09);
        }

        .category-image {
            width: 100%;
            height: 155px;
            overflow: hidden;
            background: #f1f2f6;
        }

        .category-image img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform .3s ease;
        }

        .category-item:hover .category-image img {
            transform: scale(1.035);
        }

        .category-no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            color: #9299a5;
            font-size: 14px;
        }

        .category-content {
            display: flex;
            flex: 1;
            flex-direction: column;
            padding: 15px;
        }

        .category-title {
            margin: 0 0 7px;
            color: #202124;
            font-size: 19px;
            font-weight: 800;
            line-height: 1.3;
            overflow-wrap: anywhere;
        }

        .category-description {
            min-height: 44px;
            margin: 0 0 13px;
            color: #6b7280;
            font-size: 13px;
            line-height: 1.55;
            overflow-wrap: anywhere;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .category-divider {
            height: 1px;
            margin-bottom: 15px;
            background: #e9ebf0;
        }

        .category-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: auto;
            margin-bottom: 17px;
        }

        .category-status {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 11px;
            border-radius: 30px;
            background: #dcfce7;
            color: #15803d;
            font-size: 13px;
            font-weight: 700;
        }

        .category-status::before {
            content: "";
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #16a34a;
        }

        .category-status.inactive {
            background: #fee2e2;
            color: #b91c1c;
        }

        .category-status.inactive::before {
            background: #dc2626;
        }

        .category-id {
            color: #9299a5;
            font-size: 12px;
        }

        .category-card-actions {
            display: flex;
            gap: 10px;
            padding-top: 15px;
            border-top: 1px solid #e9ebf0;
        }

        .category-card-actions a,
        .category-card-actions button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-height: 35px;
            padding: 8px 13px;
            border: 0;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
        }

        .category-edit {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .category-edit:hover {
            background: #bfdbfe;
        }

        .category-delete {
            background: #fee2e2;
            color: #b91c1c;
        }

        .category-delete:hover {
            background: #fecaca;
        }

        .category-empty {
            padding: 65px 20px;
            border: 1px dashed #d1d5db;
            border-radius: 16px;
            background: #fff;
            color: #7b8493;
            text-align: center;
        }

        .category-empty h3 {
            margin: 0 0 8px;
            color: #374151;
            font-size: 20px;
        }

        .category-empty p {
            margin: 0 0 18px;
            font-size: 14px;
        }

        .category-back {
            margin-top: 25px;
        }

        @media (max-width: 1150px) {
            .category-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 850px) {
            .category-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 650px) {
            .category-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .category-heading h1 {
                font-size: 25px;
            }

            .category-actions {
                justify-content: flex-start;
            }

            .category-grid {
                grid-template-columns: 1fr;
            }

            .category-image {
                height: 220px;
            }

            .category-content {
                padding: 17px;
            }
        }
    </style>
</head>

<body class="admin-page">

<main class="main-content">

    <div class="category-page">

        <!-- HEADER -->
        <header class="category-heading">
            <div>
                <h1>Manajemen Kategori</h1>
                <p>Kelola dan atur kategori barang TransiStock.</p>
            </div>

            <div class="category-count">
                <?= $totalKategori ?> Kategori
            </div>
        </header>

        <!-- NOTIFIKASI -->
        <?php if ($pesanTampil !== ""): ?>
            <div class="category-alert <?= $pesanError ? 'error' : '' ?>">
                <?= e($pesanTampil) ?>
            </div>
        <?php endif; ?>

        <!-- TOMBOL TAMBAH -->
        <div class="category-actions">
            <a href="tambah.php" class="btn btn-primary">
                + Tambah Kategori
            </a>
        </div>

        <!-- KARTU KATEGORI -->
        <?php if ($totalKategori > 0): ?>

            <section class="category-grid">

                <?php while ($data = mysqli_fetch_assoc($query)): ?>

                    <?php
                        $foto = !empty($data["foto"])
                            ? "../../uploads/kategori/" . rawurlencode(basename($data["foto"]))
                            : null;

                        $aktif = strtoupper($data["status"]) === "AKTIF";
                    ?>

                    <article class="category-item">

                        <!-- FOTO -->
                        <div class="category-image">

                            <?php if ($foto): ?>

                                <img
                                    src="<?= e($foto) ?>"
                                    alt="Foto <?= e($data["nama_kategori"]) ?>"
                                    loading="lazy"
                                >

                            <?php else: ?>

                                <div class="category-no-image">
                                    Belum ada foto kategori
                                </div>

                            <?php endif; ?>

                        </div>

                        <!-- INFORMASI -->
                        <div class="category-content">

                            <h2 class="category-title">
                                <?= e($data["nama_kategori"]) ?>
                            </h2>

                            <p class="category-description">
                                <?= e($data["deskripsi"] ?: "Belum ada deskripsi kategori.") ?>
                            </p>

                            <div class="category-divider"></div>

                            <div class="category-meta">

                                <span class="category-status <?= $aktif ? '' : 'inactive' ?>">
                                    <?= e($data["status"]) ?>
                                </span>

                                <span class="category-id">
                                    ID #<?= (int)$data["id_kategori"] ?>
                                </span>

                            </div>

                            <!-- TOMBOL AKSI -->
                            <div class="category-card-actions">

                                <a
                                    href="edit.php?id=<?= (int)$data["id_kategori"] ?>"
                                    class="category-edit"
                                >
                                    Edit
                                </a>

                                <form
                                    method="POST"
                                    action="hapus.php"
                                    onsubmit="return confirm('Yakin ingin menghapus kategori <?= e($data["nama_kategori"]) ?>?')"
                                >

                                    <input
                                        type="hidden"
                                        name="id_kategori"
                                        value="<?= (int)$data["id_kategori"] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="category-delete"
                                    >
                                        Hapus
                                    </button>

                                </form>

                            </div>

                        </div>

                    </article>

                <?php endwhile; ?>

            </section>

        <?php else: ?>

            <div class="category-empty">
                <h3>Belum Ada Kategori</h3>
                <p>Tambahkan kategori pertama untuk mulai mengelompokkan barang.</p>

                <a href="tambah.php" class="btn btn-primary">
                    + Tambah Kategori
                </a>
            </div>

        <?php endif; ?>

        <!-- KEMBALI -->
        <div class="category-back">
            <a href="../dashboard.php" class="btn-back-dashboard">
                Kembali ke Dashboard
            </a>
        </div>

    </div>

</main>

</body>
</html>

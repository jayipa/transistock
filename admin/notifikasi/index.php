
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

$idUser = (int)$_SESSION["id_user"];

// Proses menandai notifikasi sebagai dibaca
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $idNotifikasi = filter_input(
        INPUT_POST,
        "id_notifikasi",
        FILTER_VALIDATE_INT
    );

    if ($idNotifikasi && $idNotifikasi > 0) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE notifikasi
             SET status = 'DIBACA'
             WHERE id_notifikasi = ?
             AND (id_user = ? OR id_user IS NULL)"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "ii",
                $idNotifikasi,
                $idUser
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        header("Location: index.php?pesan=berhasil_dibaca");
        exit;
    }

    // Tandai semua notifikasi milik Admin sebagai dibaca
    if (isset($_POST["tandai_semua"])) {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE notifikasi
             SET status = 'DIBACA'
             WHERE (id_user = ? OR id_user IS NULL)
             AND status = 'BELUM_DIBACA'"
        );

        if ($stmt) {

            mysqli_stmt_bind_param(
                $stmt,
                "i",
                $idUser
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }

        header("Location: index.php?pesan=semua_dibaca");
        exit;
    }
}

// Mengambil jumlah notifikasi belum dibaca
$queryJumlah = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM notifikasi
     WHERE (id_user = ? OR id_user IS NULL)
     AND status = 'BELUM_DIBACA'"
);

if (!$queryJumlah) {
    die("Gagal mengambil jumlah notifikasi: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($queryJumlah, "i", $idUser);
mysqli_stmt_execute($queryJumlah);

$dataJumlah = mysqli_fetch_assoc(
    mysqli_stmt_get_result($queryJumlah)
);

$totalBelumDibaca = (int)$dataJumlah["total"];

mysqli_stmt_close($queryJumlah);

// Mengambil seluruh notifikasi
$query = mysqli_prepare(
    $conn,
    "SELECT
        id_notifikasi,
        judul,
        pesan,
        kategori,
        tanggal,
        status
     FROM notifikasi
     WHERE id_user = ? OR id_user IS NULL
     ORDER BY tanggal DESC, id_notifikasi DESC"
);

if (!$query) {
    die("Gagal mengambil notifikasi: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($query, "i", $idUser);
mysqli_stmt_execute($query);

$result = mysqli_stmt_get_result($query);

$pesan = $_GET["pesan"] ?? "";

$notifikasiPesan = [
    "berhasil_dibaca" => "Notifikasi berhasil ditandai sebagai dibaca.",
    "semua_dibaca" => "Semua notifikasi berhasil ditandai sebagai dibaca."
];

?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Notifikasi Admin | TransiStock</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body class="admin-page">

    <main class="main-content">

        <header class="page-header">

            <h1>Notifikasi</h1>

            <p>
                Informasi stok, transaksi, dan aktivitas sistem TransiStock.
            </p>

        </header>

        <!-- Pesan -->
        <?php if (isset($notifikasiPesan[$pesan])): ?>

            <div class="notifikasi sukses">
                <?= e($notifikasiPesan[$pesan]) ?>
            </div>

        <?php endif; ?>

        <!-- Ringkasan Notifikasi -->
        <section class="card">

            <h2>Ringkasan Notifikasi</h2>

            <div class="summary-cards">

                <div class="summary-card">

                    <h3>Belum Dibaca</h3>

                    <p>
                        <?= number_format(
                            $totalBelumDibaca,
                            0,
                            ",",
                            "."
                        ) ?>
                    </p>

                </div>

                <div class="summary-card">

                    <h3>Total Notifikasi</h3>

                    <p>
                        <?= number_format(
                            mysqli_num_rows($result),
                            0,
                            ",",
                            "."
                        ) ?>
                    </p>

                </div>

            </div>

        </section>

        <br>

        <!-- Aksi Notifikasi -->
        <?php if ($totalBelumDibaca > 0): ?>

            <form method="POST" action="">

                <button
                    type="submit"
                    name="tandai_semua"
                    value="1"
                    class="btn btn-primary"
                    onclick="return confirm('Tandai semua notifikasi sebagai sudah dibaca?')"
                >
                    Tandai Semua Dibaca
                </button>

            </form>

        <?php endif; ?>

        <br>

        <!-- Daftar Notifikasi -->
        <section class="card">

            <h2>Daftar Notifikasi</h2>

            <div class="table-responsive">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Judul</th>
                            <th>Pesan</th>
                            <th>Kategori</th>
                            <th>Tanggal</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (mysqli_num_rows($result) > 0): ?>

                            <?php $no = 1; ?>

                            <?php while ($data = mysqli_fetch_assoc($result)): ?>

                                <tr>

                                    <td><?= $no++ ?></td>

                                    <td>
                                        <?= e($data["judul"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["pesan"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["kategori"]) ?>
                                    </td>

                                    <td>
                                        <?= e($data["tanggal"]) ?>
                                    </td>

                                    <td>

                                        <?php if ($data["status"] === "BELUM_DIBACA"): ?>

                                            <span class="status nonaktif">
                                                BELUM DIBACA
                                            </span>

                                        <?php else: ?>

                                            <span class="status aktif">
                                                DIBACA
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                    <td>

                                        <?php if ($data["status"] === "BELUM_DIBACA"): ?>

                                            <form method="POST" action="">

                                                <input
                                                    type="hidden"
                                                    name="id_notifikasi"
                                                    value="<?= (int)$data["id_notifikasi"] ?>"
                                                >

                                                <button
                                                    type="submit"
                                                    class="btn btn-secondary"
                                                >
                                                    Tandai Dibaca
                                                </button>

                                            </form>

                                        <?php else: ?>

                                            <span>-</span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="7" class="data-kosong">
                                    Belum ada notifikasi.
                                </td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <br>

      <div style="margin-top: 25px;">
    <a href="../dashboard.php" class="btn-back-dashboard">
        Kembali ke Dashboard
    </a>
    </main>


<script src="../../assets/js/card-tables.js"></script>
</body>

</html>

<?php
mysqli_stmt_close($query);
?>


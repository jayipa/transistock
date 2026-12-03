
<?php

/**
 * Membuat atau memperbarui notifikasi stok untuk seluruh Admin.
 *
 * Aturan:
 * - Stok 0      : STOK HABIS
 * - Stok 1-10   : STOK MENIPIS
 * - Stok > 10   : STOK NORMAL
 *
 * File ini tidak melakukan commit atau rollback.
 * Pemanggil dapat menjalankannya di dalam transaksi database.
 */

function perbaruiNotifikasiStok($conn, $idBarang) {

    $idBarang = (int)$idBarang;

    if ($idBarang < 1) {
        return false;
    }

    // Ambil informasi barang
    $stmtBarang = mysqli_prepare(
        $conn,
        "SELECT
            id_barang,
            nama_barang,
            sku,
            stok_gudang
         FROM barang
         WHERE id_barang = ?
         LIMIT 1"
    );

    if (!$stmtBarang) {
        return false;
    }

    mysqli_stmt_bind_param(
        $stmtBarang,
        "i",
        $idBarang
    );

    if (!mysqli_stmt_execute($stmtBarang)) {
        mysqli_stmt_close($stmtBarang);
        return false;
    }

    $resultBarang = mysqli_stmt_get_result($stmtBarang);
    $barang = mysqli_fetch_assoc($resultBarang);

    mysqli_stmt_close($stmtBarang);

    if (!$barang) {
        return false;
    }

    $namaBarang = $barang["nama_barang"];
    $sku = $barang["sku"];
    $stok = (int)$barang["stok_gudang"];

    // Tentukan kondisi stok
    if ($stok === 0) {

        $judul = "Stok Habis";

        $pesan = "Stok barang " . $namaBarang .
            " (SKU: " . $sku . ") telah habis. " .
            "Stok gudang saat ini: 0 unit.";

        $kondisi = "HABIS";

    } elseif ($stok >= 1 && $stok <= 10) {

        $judul = "Stok Menipis";

        $pesan = "Stok barang " . $namaBarang .
            " (SKU: " . $sku . ") sedang menipis. " .
            "Stok gudang saat ini: " . $stok . " unit.";

        $kondisi = "MENIPIS";

    } else {

        $judul = "Stok Kembali Normal";

        $pesan = "Stok barang " . $namaBarang .
            " (SKU: " . $sku . ") telah kembali normal. " .
            "Stok gudang saat ini: " . $stok . " unit.";

        $kondisi = "NORMAL";
    }

    // Penanda ID barang agar notifikasi tidak tercampur
    // dengan barang lain yang memiliki nama serupa.
    $penanda = "[ID_BARANG:" . $idBarang . "]";

    $pesanLengkap = $pesan . " " . $penanda;

    // Ambil seluruh akun Admin
    $queryAdmin = mysqli_prepare(
        $conn,
        "SELECT id_user
         FROM users
         WHERE role = 'admin'"
    );

    if (!$queryAdmin) {
        return false;
    }

    if (!mysqli_stmt_execute($queryAdmin)) {
        mysqli_stmt_close($queryAdmin);
        return false;
    }

    $resultAdmin = mysqli_stmt_get_result($queryAdmin);

    $berhasil = true;

    while ($admin = mysqli_fetch_assoc($resultAdmin)) {

        $idAdmin = (int)$admin["id_user"];

        // Cari notifikasi stok terakhir untuk barang ini
        $cari = mysqli_prepare(
            $conn,
            "SELECT
                id_notifikasi,
                judul,
                pesan,
                status
             FROM notifikasi
             WHERE id_user = ?
             AND kategori = 'STOK'
             AND pesan LIKE ?
             ORDER BY id_notifikasi DESC
             LIMIT 1"
        );

        if (!$cari) {
            $berhasil = false;
            continue;
        }

        $pola = "%" . $penanda . "%";

        mysqli_stmt_bind_param(
            $cari,
            "is",
            $idAdmin,
            $pola
        );

        if (!mysqli_stmt_execute($cari)) {
            mysqli_stmt_close($cari);
            $berhasil = false;
            continue;
        }

        $resultCari = mysqli_stmt_get_result($cari);
        $notifikasiLama = mysqli_fetch_assoc($resultCari);

        mysqli_stmt_close($cari);

        // Jika stok kembali normal
        if ($kondisi === "NORMAL") {

            // Tidak perlu membuat notifikasi normal
            // jika sebelumnya belum pernah ada peringatan.
            if (!$notifikasiLama) {
                continue;
            }

            // Jika sebelumnya sudah normal, tidak perlu diperbarui lagi.
            if ($notifikasiLama["judul"] === "Stok Kembali Normal") {
                continue;
            }

            $statusBaru = "DIBACA";

        } else {

            // Jika kondisi dan jumlah stok tidak berubah,
            // pertahankan status baca sebelumnya.
            if (
                $notifikasiLama &&
                $notifikasiLama["judul"] === $judul &&
                $notifikasiLama["pesan"] === $pesanLengkap
            ) {
                continue;
            }

            // Peringatan baru atau perubahan kondisi stok
            // harus ditampilkan sebagai belum dibaca.
            $statusBaru = "BELUM_DIBACA";
        }

        // Jika notifikasi sebelumnya sudah ada, perbarui.
        if ($notifikasiLama) {

            $idNotifikasi = (int)$notifikasiLama["id_notifikasi"];

            $update = mysqli_prepare(
                $conn,
                "UPDATE notifikasi
                 SET judul = ?,
                     pesan = ?,
                     tanggal = NOW(),
                     status = ?
                 WHERE id_notifikasi = ?
                 AND id_user = ?"
            );

            if (!$update) {
                $berhasil = false;
                continue;
            }

            mysqli_stmt_bind_param(
                $update,
                "sssii",
                $judul,
                $pesanLengkap,
                $statusBaru,
                $idNotifikasi,
                $idAdmin
            );

            if (!mysqli_stmt_execute($update)) {
                $berhasil = false;
            }

            mysqli_stmt_close($update);

        } else {

            // Buat notifikasi pertama untuk barang ini
            $insert = mysqli_prepare(
                $conn,
                "INSERT INTO notifikasi (
                    id_user,
                    judul,
                    pesan,
                    kategori,
                    tanggal,
                    status
                ) VALUES (?, ?, ?, 'STOK', NOW(), 'BELUM_DIBACA')"
            );

            if (!$insert) {
                $berhasil = false;
                continue;
            }

            mysqli_stmt_bind_param(
                $insert,
                "iss",
                $idAdmin,
                $judul,
                $pesanLengkap
            );

            if (!mysqli_stmt_execute($insert)) {
                $berhasil = false;
            }

            mysqli_stmt_close($insert);
        }
    }

    mysqli_stmt_close($queryAdmin);

    return $berhasil;
}

?>

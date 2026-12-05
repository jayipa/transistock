<?php
function perbaruiNotifikasiStok($conn, $idBarang)
{
    $idBarang = (int)$idBarang;

    $stmtBarang = mysqli_prepare(
        $conn,
        "SELECT id_barang, nama_barang, sku, stok_gudang
         FROM barang
         WHERE id_barang = ?
         LIMIT 1"
    );

    if (!$stmtBarang) {
        return false;
    }

    mysqli_stmt_bind_param($stmtBarang, "i", $idBarang);
    if (!mysqli_stmt_execute($stmtBarang)) {
        mysqli_stmt_close($stmtBarang);
        return false;
    }

    $barang = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtBarang));
    mysqli_stmt_close($stmtBarang);

    if (!$barang) {
        return false;
    }

    $stok = (int)$barang["stok_gudang"];
    $statusBaru = $stok <= 0 ? "HABIS" : ($stok <= 10 ? "MENIPIS" : "NORMAL");
    $namaBarang = $barang["nama_barang"];
    $sku = $barang["sku"] ?? "-";
    $marker = "[ID_BARANG:" . $idBarang . "]";

    $stmtAdmin = mysqli_prepare(
        $conn,
        "SELECT id_user FROM users WHERE LOWER(role) = 'admin'"
    );
    if (!$stmtAdmin || !mysqli_stmt_execute($stmtAdmin)) {
        if ($stmtAdmin) mysqli_stmt_close($stmtAdmin);
        return false;
    }

    $resultAdmin = mysqli_stmt_get_result($stmtAdmin);
    $berhasil = true;

    while ($admin = mysqli_fetch_assoc($resultAdmin)) {
        $idAdmin = (int)$admin["id_user"];
        $stmtLama = mysqli_prepare(
            $conn,
            "SELECT id_notifikasi, judul, pesan, status
             FROM notifikasi
             WHERE id_user = ? AND kategori = 'STOK' AND pesan LIKE ?
             ORDER BY tanggal DESC, id_notifikasi DESC
             LIMIT 1"
        );
        if (!$stmtLama) {
            $berhasil = false;
            break;
        }

        $pola = "%" . $marker . "%";
        mysqli_stmt_bind_param($stmtLama, "is", $idAdmin, $pola);
        if (!mysqli_stmt_execute($stmtLama)) {
            mysqli_stmt_close($stmtLama);
            $berhasil = false;
            break;
        }
        $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtLama));
        mysqli_stmt_close($stmtLama);

        if ($statusBaru === "NORMAL") {
            if ($lama && $lama["status"] !== "DIBACA") {
                $stmtPulih = mysqli_prepare(
                    $conn,
                    "UPDATE notifikasi SET status = 'DIBACA' WHERE id_notifikasi = ?"
                );
                if (!$stmtPulih) { $berhasil = false; break; }
                $idNotifikasi = (int)$lama["id_notifikasi"];
                mysqli_stmt_bind_param($stmtPulih, "i", $idNotifikasi);
                if (!mysqli_stmt_execute($stmtPulih)) $berhasil = false;
                mysqli_stmt_close($stmtPulih);
                if (!$berhasil) break;
            }
            continue;
        }

        $judul = $statusBaru === "HABIS" ? "Stok Barang Habis" : "Stok Barang Menipis";
        $pesan = "Stok gudang " . $namaBarang . " (SKU: " . $sku . ") " .
            ($statusBaru === "HABIS" ? "telah habis." : "tersisa " . $stok . " unit.") .
            " " . $marker;

        if ($lama) {
            // Perbarui notifikasi hanya jika kondisi stok berubah.
            $pesanLama = (string)$lama["pesan"];
            $statusLama = strpos($pesanLama, "telah habis") !== false ? "HABIS" : "MENIPIS";
            if ($statusLama !== $statusBaru || $lama["status"] === "DIBACA") {
                $stmtUpdate = mysqli_prepare(
                    $conn,
                    "UPDATE notifikasi
                     SET judul = ?, pesan = ?, tanggal = NOW(), status = 'BELUM_DIBACA'
                     WHERE id_notifikasi = ?"
                );
                if (!$stmtUpdate) { $berhasil = false; break; }
                $idNotifikasi = (int)$lama["id_notifikasi"];
                mysqli_stmt_bind_param($stmtUpdate, "ssi", $judul, $pesan, $idNotifikasi);
                if (!mysqli_stmt_execute($stmtUpdate)) $berhasil = false;
                mysqli_stmt_close($stmtUpdate);
                if (!$berhasil) break;
            }
        } else {
            $stmtInsert = mysqli_prepare(
                $conn,
                "INSERT INTO notifikasi (id_user, judul, pesan, kategori, tanggal, status)
                 VALUES (?, ?, ?, 'STOK', NOW(), 'BELUM_DIBACA')"
            );
            if (!$stmtInsert) { $berhasil = false; break; }
            mysqli_stmt_bind_param($stmtInsert, "iss", $idAdmin, $judul, $pesan);
            if (!mysqli_stmt_execute($stmtInsert)) $berhasil = false;
            mysqli_stmt_close($stmtInsert);
            if (!$berhasil) break;
        }
    }

    mysqli_stmt_close($stmtAdmin);
    return $berhasil;
}

/**
 * Membuat notifikasi aktivitas hanya untuk semua akun Admin.
 * Dipanggil sebelum COMMIT agar notifikasi ikut rollback jika transaksi gagal.
 */
function buatNotifikasiAdmin($conn, $judul, $pesan, $kategori)
{
    $stmtAdmin = mysqli_prepare(
        $conn,
        "SELECT id_user FROM users WHERE LOWER(role) = 'admin'"
    );
    if (!$stmtAdmin || !mysqli_stmt_execute($stmtAdmin)) {
        if ($stmtAdmin) mysqli_stmt_close($stmtAdmin);
        return false;
    }

    $resultAdmin = mysqli_stmt_get_result($stmtAdmin);
    $stmtInsert = mysqli_prepare(
        $conn,
        "INSERT INTO notifikasi (id_user, judul, pesan, kategori, tanggal, status)
         VALUES (?, ?, ?, ?, NOW(), 'BELUM_DIBACA')"
    );
    if (!$stmtInsert) {
        mysqli_stmt_close($stmtAdmin);
        return false;
    }

    $berhasil = true;
    while ($admin = mysqli_fetch_assoc($resultAdmin)) {
        $idAdmin = (int)$admin["id_user"];
        mysqli_stmt_bind_param($stmtInsert, "isss", $idAdmin, $judul, $pesan, $kategori);
        if (!mysqli_stmt_execute($stmtInsert)) {
            $berhasil = false;
            break;
        }
    }

    mysqli_stmt_close($stmtInsert);
    mysqli_stmt_close($stmtAdmin);
    return $berhasil;
}
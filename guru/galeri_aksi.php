<?php
/*
|--------------------------------------------------------------------------
| AKSI GALERI (tambah / ubah)
|--------------------------------------------------------------------------
| Menangani simpan & ubah foto galeri dari guru/kelolagaleri.php.
|
| Guru dapat langsung menayangkan foto (status 'publish')
| tanpa alur persetujuan, sesuai kebijakan aplikasi.
|
| Gambar disimpan di storage/galeri/ dengan nama acak supaya nama file
| asli tidak bisa ditebak pengunjung.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$akunGuru = wajib_login_panel($conn, 'guru');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    panel_redirect('kelolagaleri.php');
}

csrf_wajib('kelolagaleri.php');

$id_guru = (int) $_SESSION['id_guru'];
$aksi    = (string) ($_POST['aksi'] ?? 'tambah');

/*
 * Galeri murni foto: pengelola cukup mengunggah gambar. Kolom judul,
 * deskripsi, dan kategori tetap diisi nilai netral (tidak pernah
 * ditampilkan ke pengunjung) supaya skema tabel tetap valid.
 */
$judul     = 'Foto Galeri';
$deskripsi = '';
$kategori  = 'Sarana';
$status    = 'publish';

// Bila dikirim lewat jalur lama (form lengkap), tetap dihormati.
$kirimJudul = trim((string) ($_POST['judul'] ?? ''));
if ($kirimJudul !== '') {
    $judul = mb_substr($kirimJudul, 0, 150);
}

/* ---------- Utilitas unggah gambar ---------- */

$folderGaleri = __DIR__ . '/../storage/galeri/';
$gambarDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];

/**
 * Simpan file gambar yang diunggah, kembalikan nama file baru.
 * Mengembalikan null bila file tidak ada / tidak valid.
 */
function simpan_gambar_galeri(?array $file, string $folder, array $diizinkan): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        return null;
    }

    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $diizinkan, true)) {
        return null;
    }

    // Pastikan file benar-benar gambar yang valid (bukan skrip yang disamarkan).
    if (@getimagesize($file['tmp_name']) === false) {
        return null;
    }

    if (!is_dir($folder) && !mkdir($folder, 0775, true)) {
        return null;
    }

    $namaBaru = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], $folder . $namaBaru)) {
        return null;
    }

    return $namaBaru;
}

/* =========================================================
   AKSI: TAMBAH
========================================================= */

if ($aksi === 'tambah') {

    $namaGambar = simpan_gambar_galeri($_FILES['gambar'] ?? null, $folderGaleri, $gambarDiizinkan);

    if ($namaGambar === null) {
        panel_redirect('kelolagaleri.php', ['error' => 'gambar']);
    }

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO galeri (judul, deskripsi, kategori, gambar, status, id_guru)
         VALUES (?, ?, ?, ?, ?, ?)"
    );
    mysqli_stmt_bind_param($stmt, 'sssssi', $judul, $deskripsi, $kategori, $namaGambar, $status, $id_guru);
    mysqli_stmt_execute($stmt);
    $id_baru = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    catat_aktivitas($conn, 'tambah', 'galeri', $id_baru, $judul);

    panel_redirect('kelolagaleri.php', ['pesan' => 'ditambahkan']);
}

/* =========================================================
   AKSI: UBAH
========================================================= */

if ($aksi === 'ubah') {

    $id_galeri = (int) ($_POST['id_galeri'] ?? 0);
    if ($id_galeri <= 0) {
        panel_redirect('kelolagaleri.php', ['error' => 'tidak-ada']);
    }

    // Ambil data lama (perlu nama gambar lama bila foto diganti).
    $stmt = mysqli_prepare($conn, "SELECT gambar FROM galeri WHERE id_galeri = ? AND id_guru = ? LIMIT 1");
    mysqli_stmt_bind_param($stmt, 'ii', $id_galeri, $id_guru);
    mysqli_stmt_execute($stmt);
    $lama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$lama) {
        panel_redirect('kelolagaleri.php', ['error' => 'tidak-ada']);
    }

    $namaGambarBaru = simpan_gambar_galeri($_FILES['gambar'] ?? null, $folderGaleri, $gambarDiizinkan);

    if ($namaGambarBaru !== null) {
        // Foto diganti: perbarui kolom gambar, hapus file lama.
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE galeri SET judul = ?, deskripsi = ?, kategori = ?, status = ?, gambar = ?
             WHERE id_galeri = ? AND id_guru = ?"
        );
        mysqli_stmt_bind_param($stmt, 'sssssii', $judul, $deskripsi, $kategori, $status, $namaGambarBaru, $id_galeri, $id_guru);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $fileLama = $folderGaleri . basename((string) $lama['gambar']);
        if (is_file($fileLama)) {
            @unlink($fileLama);
        }
    } else {
        // Tanpa ganti foto.
        $stmt = mysqli_prepare(
            $conn,
            "UPDATE galeri SET judul = ?, deskripsi = ?, kategori = ?, status = ?
             WHERE id_galeri = ? AND id_guru = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ssssii', $judul, $deskripsi, $kategori, $status, $id_galeri, $id_guru);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    catat_aktivitas($conn, 'ubah', 'galeri', $id_galeri, $judul);

    panel_redirect('kelolagaleri.php', ['pesan' => 'diubah']);
}

panel_redirect('kelolagaleri.php');

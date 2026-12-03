<?php
/*
|--------------------------------------------------------------------------
| HAPUS FOTO GALERI
|--------------------------------------------------------------------------
| Menghapus baris galeri beserta file gambarnya di storage/galeri/.
|
| Hanya Guru yang dapat menghapus foto yang ia unggah sendiri.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    panel_redirect('kelolagaleri.php');
}

csrf_wajib('kelolagaleri.php');

$id_guru = (int) $_SESSION['id_guru'];
$id_galeri = (int) ($_POST['id_galeri'] ?? 0);

if ($id_galeri <= 0) {
    panel_redirect('kelolagaleri.php');
}

// Guru hanya boleh menghapus foto yang ia unggah sendiri.
$stmt = mysqli_prepare($conn, "SELECT judul, gambar FROM galeri WHERE id_galeri = ? AND id_guru = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'ii', $id_galeri, $id_guru);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    panel_redirect('kelolagaleri.php', ['error' => 'tidak-ada']);
}

// Hapus baris database lebih dulu, dengan pembatasan pemilik.
$stmt = mysqli_prepare($conn, "DELETE FROM galeri WHERE id_galeri = ? AND id_guru = ?");
mysqli_stmt_bind_param($stmt, 'ii', $id_galeri, $id_guru);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// Baru hapus file fisiknya.
$file = __DIR__ . '/../storage/galeri/' . basename((string) $data['gambar']);
if (is_file($file)) {
    @unlink($file);
}

catat_aktivitas($conn, 'hapus', 'galeri', $id_galeri, (string) $data['judul']);

panel_redirect('kelolagaleri.php', ['pesan' => 'dihapus']);

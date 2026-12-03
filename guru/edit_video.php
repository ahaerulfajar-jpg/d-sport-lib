<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/youtube_helper.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['update'])) {
    panel_redirect('kelolavideo.php');
}

csrf_wajib('kelolavideo.php');

$id_guru = (int)$_SESSION['id_guru'];
$id_video = (int)($_POST['id_video'] ?? 0);
$judul = trim($_POST['judul_video'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$id_kelas = (int)($_POST['id_kelas'] ?? 0);
$link_input = trim($_POST['link_video'] ?? '');
$durasi = trim($_POST['durasi'] ?? '');
$status = $_POST['status'] ?? 'draft';

if ($id_video <= 0 || $judul === '' || $id_kelas <= 0 || $link_input === '') {
    pesan_henti('Data video tidak lengkap.');
}

// Guru biasa hanya bisa draft / pending; publish hanya oleh admin.
$isAdminRole = (($_SESSION['role'] ?? 'guru') === 'admin');
if ($isAdminRole) {
    if (!in_array($status, ['publish', 'draft'], true)) $status = 'draft';
} else {
    if ($status === 'publish') $status = 'pending';
    if (!in_array($status, ['draft', 'pending'], true)) $status = 'draft';
}
if (youtube_video_id($link_input) === '') {
    pesan_henti('Link YouTube tidak valid.');
}

$link_video = youtube_canonical_url($link_input);
$thumbnail = youtube_thumbnail_url($link_input);

// Ownership
$stmtOwn = mysqli_prepare($conn, "SELECT id_video FROM video WHERE id_video=? AND id_guru=? LIMIT 1");
mysqli_stmt_bind_param($stmtOwn, 'ii', $id_video, $id_guru);
mysqli_stmt_execute($stmtOwn);
if (mysqli_num_rows(mysqli_stmt_get_result($stmtOwn)) === 0) {
    mysqli_stmt_close($stmtOwn);
    pesan_henti('Video tidak ditemukan atau bukan milik akun ini.', 404);
}
mysqli_stmt_close($stmtOwn);

$stmtKelas = mysqli_prepare($conn, "SELECT id_kelas FROM kelas WHERE id_kelas=? LIMIT 1");
mysqli_stmt_bind_param($stmtKelas, 'i', $id_kelas);
mysqli_stmt_execute($stmtKelas);
if (mysqli_num_rows(mysqli_stmt_get_result($stmtKelas)) === 0) {
    mysqli_stmt_close($stmtKelas);
    pesan_henti('Kelas tidak ditemukan.', 404);
}
mysqli_stmt_close($stmtKelas);

// Jika Guru mengirim ulang video yang pernah ditolak, hapus catatan
// penolakan sebelumnya agar antrean Admin hanya menampilkan status terbaru.
$clearPenolakan = $status === 'pending'
    ? ", id_admin_penolak = NULL, alasan_tolak = NULL, ditolak_pada = NULL"
    : '';

$stmt = mysqli_prepare($conn, "
    UPDATE video SET
        judul_video=?, deskripsi=?, id_kelas=?, thumbnail=?, link_video=?, durasi=?, status=?{$clearPenolakan}
    WHERE id_video=? AND id_guru=?
");
mysqli_stmt_bind_param($stmt, 'ssissssii', $judul, $deskripsi, $id_kelas, $thumbnail, $link_video, $durasi, $status, $id_video, $id_guru);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

catat_aktivitas($conn, 'ubah', 'video', $id_video, $judul);

panel_redirect('kelolavideo.php', ['pesan' => 'video-diperbarui']);
?>

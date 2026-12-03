<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    panel_redirect('kelolavideo.php');
}

// Tolak permintaan yang tidak berasal dari form di panel guru.
csrf_wajib('kelolavideo.php');

$id_guru = (int)$_SESSION['id_guru'];
$id_video = (int)($_POST['id_video'] ?? 0);

if ($id_video <= 0) {
    panel_redirect('kelolavideo.php');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT judul_video FROM video WHERE id_video = ? AND id_guru = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'ii', $id_video, $id_guru);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    panel_redirect('kelolavideo.php');
}

$stmt = mysqli_prepare($conn, "DELETE FROM video WHERE id_video=? AND id_guru=?");
mysqli_stmt_bind_param($stmt, 'ii', $id_video, $id_guru);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

catat_aktivitas($conn, 'hapus', 'video', $id_video, (string) $data['judul_video']);

panel_redirect('kelolavideo.php', ['pesan' => 'video-dihapus']);

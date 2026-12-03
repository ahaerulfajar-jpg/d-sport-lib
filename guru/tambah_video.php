<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/youtube_helper.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['simpan'])) {
    panel_redirect('kelolavideo.php');
}

csrf_wajib('kelolavideo.php');

$id_guru = (int)$_SESSION['id_guru'];
$judul = trim($_POST['judul_video'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$id_kelas = (int)($_POST['id_kelas'] ?? 0);
$link_input = trim($_POST['link_video'] ?? '');
$durasi = trim($_POST['durasi'] ?? '');
$statusInput = (string) ($_POST['status'] ?? 'pending');

// Endpoint ini khusus Guru (wajib_login_panel di atas).
// Guru tidak pernah boleh menerbitkan video secara langsung.
// Pilihan "publish" dari form lama atau request yang dimanipulasi
// tetap diarahkan ke antrean persetujuan Admin.
$status = in_array($statusInput, ['draft', 'pending'], true)
    ? $statusInput
    : 'pending';

if ($judul === '' || $id_kelas <= 0 || $link_input === '') {
    pesan_henti('Judul, kelas, dan link YouTube wajib diisi.');
}

$video_id = youtube_video_id($link_input);
if ($video_id === '') {
    pesan_henti('Link YouTube tidak valid. Gunakan link youtube.com atau youtu.be.');
}
$link_video = youtube_canonical_url($link_input);
$thumbnail = youtube_thumbnail_url($link_input);

// Pastikan kelas ada agar tidak terkena foreign key error
$stmtKelas = mysqli_prepare($conn, "SELECT id_kelas FROM kelas WHERE id_kelas=? LIMIT 1");
mysqli_stmt_bind_param($stmtKelas, 'i', $id_kelas);
mysqli_stmt_execute($stmtKelas);
if (mysqli_num_rows(mysqli_stmt_get_result($stmtKelas)) === 0) {
    pesan_henti('Kelas tidak ditemukan di database.', 404);
}
mysqli_stmt_close($stmtKelas);

$stmt = mysqli_prepare($conn, "
    INSERT INTO video
    (judul_video, deskripsi, id_kelas, thumbnail, link_video, durasi, status, id_guru, jumlah_view)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)
");
mysqli_stmt_bind_param($stmt, 'ssissssi', $judul, $deskripsi, $id_kelas, $thumbnail, $link_video, $durasi, $status, $id_guru);
mysqli_stmt_execute($stmt);
$id_video_baru = (int) mysqli_insert_id($conn);
mysqli_stmt_close($stmt);

catat_aktivitas($conn, 'tambah', 'video', $id_video_baru, $judul);

panel_redirect('kelolavideo.php', ['pesan' => 'video-ditambahkan']);
?>
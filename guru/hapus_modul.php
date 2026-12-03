<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    panel_redirect('kelolamodul.php');
}

// Tolak permintaan yang tidak berasal dari form di panel guru.
csrf_wajib('kelolamodul.php');

$id_guru = (int)$_SESSION['id_guru'];
$id_modul = (int)($_POST['id_modul'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT judul_modul, file_modul, cover FROM modul WHERE id_modul = ? AND id_guru = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'ii', $id_modul, $id_guru);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    pesan_henti('Modul tidak ditemukan atau bukan milik akun guru ini.', 404);
}

$stmtDelete = mysqli_prepare($conn, "DELETE FROM modul WHERE id_modul = ? AND id_guru = ?");
mysqli_stmt_bind_param($stmtDelete, 'ii', $id_modul, $id_guru);
mysqli_stmt_execute($stmtDelete);
mysqli_stmt_close($stmtDelete);

catat_aktivitas($conn, 'hapus', 'modul', $id_modul, (string) $data['judul_modul']);

$root = dirname(__DIR__);
$pdfName = basename((string)$data['file_modul']);
$coverName = basename((string)$data['cover']);

$pdfDirs = [
    $root . '/storage/modul/',
    $root . '/uploads/modul/',
    $root . '/guru/uploads/modul/',
    $root . '/guru/guru/uploads/modul/',
    $root . '/modul/',
];
$coverDirs = [
    $root . '/storage/cover/',
    $root . '/uploads/cover/',
    $root . '/guru/storage/cover/',
];

foreach ($pdfDirs as $dir) {
    $path = $dir . $pdfName;
    if ($pdfName !== '' && is_file($path)) @unlink($path);
}
foreach ($coverDirs as $dir) {
    $path = $dir . $coverName;
    if ($coverName !== '' && is_file($path)) @unlink($path);
}

panel_redirect('kelolamodul.php', ['pesan' => 'hapus']);
?>

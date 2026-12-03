<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['upload'])) {
    panel_redirect('kelolamodul.php');
}

// Tolak permintaan yang tidak berasal dari form di panel guru.
csrf_wajib('kelolamodul.php');

$judul = trim($_POST['judul'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$id_kelas = (int)($_POST['kelas'] ?? 0);
$id_guru = (int)$_SESSION['id_guru'];

// Modul baru: guru menyerahkan ke admin (status "pending" untuk ditinjau);
// admin bisa langsung publish.
$isAdminRole = (($_SESSION['role'] ?? 'guru') === 'admin');
$status = $_POST['status'] ?? ($isAdminRole ? 'publish' : 'pending');

if ($isAdminRole) {
    if (!in_array($status, ['publish', 'draft'], true)) $status = 'publish';
} else {
    if ($status === 'publish') $status = 'pending'; // guru tidak bisa tayang sendiri
    if (!in_array($status, ['draft', 'pending'], true)) $status = 'pending';
}

if ($judul === '' || $deskripsi === '' || $id_kelas <= 0) {
    pesan_henti('Data modul belum lengkap. Judul, deskripsi, dan kelas wajib diisi.');
}

// Pastikan kelas valid agar tidak terkena foreign key error.
$stmtKelas = mysqli_prepare($conn, "SELECT id_kelas FROM kelas WHERE id_kelas = ? LIMIT 1");
mysqli_stmt_bind_param($stmtKelas, "i", $id_kelas);
mysqli_stmt_execute($stmtKelas);
$hasilKelas = mysqli_stmt_get_result($stmtKelas);
if (mysqli_num_rows($hasilKelas) === 0) {
    mysqli_stmt_close($stmtKelas);
    pesan_henti('Kelas tidak ditemukan di database.', 404);
}
mysqli_stmt_close($stmtKelas);

$pdf = $_FILES['file'] ?? null;
$cover = $_FILES['cover'] ?? null;

if (!$pdf || $pdf['error'] !== UPLOAD_ERR_OK) {
    pesan_henti('File PDF gagal diterima dari komputer.');
}
if (!$cover || $cover['error'] !== UPLOAD_ERR_OK) {
    pesan_henti('File cover gagal diterima dari komputer.');
}

if ($pdf['size'] > 25 * 1024 * 1024) {
    pesan_henti('Ukuran PDF maksimal 25 MB.');
}
if ($cover['size'] > 5 * 1024 * 1024) {
    pesan_henti('Ukuran cover maksimal 5 MB.');
}

if (!is_uploaded_file($pdf['tmp_name']) || !is_uploaded_file($cover['tmp_name'])) {
    pesan_henti('File upload tidak dapat diverifikasi oleh server.', 400);
}

$extPdf = strtolower(pathinfo($pdf['name'], PATHINFO_EXTENSION));
if (!function_exists('finfo_open') || !function_exists('finfo_file')) {
    pesan_henti('Server belum mengaktifkan pemeriksaan tipe file (Fileinfo). Hubungi administrator.', 500);
}
$finfo = finfo_open(FILEINFO_MIME_TYPE);
if ($finfo === false) {
    pesan_henti('Server tidak dapat memeriksa tipe file. Hubungi administrator.', 500);
}
$mimePdf = finfo_file($finfo, $pdf['tmp_name']) ?: '';
$mimeCover = finfo_file($finfo, $cover['tmp_name']) ?: '';
finfo_close($finfo);

$pdfHeader = file_get_contents($pdf['tmp_name'], false, null, 0, 5);
if (
    $extPdf !== 'pdf'
    || $pdfHeader !== '%PDF-'
    || !in_array($mimePdf, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)
) {
    pesan_henti('File modul harus berupa PDF yang valid.');
}

$extCover = strtolower(pathinfo($cover['name'], PATHINFO_EXTENSION));
$coverMimeByExt = [
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'webp' => 'image/webp',
];
$coverInfo = @getimagesize($cover['tmp_name']);
if (
    !isset($coverMimeByExt[$extCover])
    || $coverInfo === false
    || ($coverInfo['mime'] ?? '') !== $coverMimeByExt[$extCover]
    || $mimeCover !== $coverMimeByExt[$extCover]
) {
    pesan_henti('Cover harus berupa gambar JPG, JPEG, PNG, atau WEBP yang valid.');
}

// Lokasi penyimpanan final yang konsisten.
$folderPdf = __DIR__ . '/../storage/modul/';
$folderCover = __DIR__ . '/../storage/cover/';

if (!is_dir($folderPdf) && !mkdir($folderPdf, 0775, true)) {
    pesan_henti('Folder penyimpanan modul tidak dapat dibuat.', 500, 'Gagal mkdir: ' . $folderPdf);
}
if (!is_dir($folderCover) && !mkdir($folderCover, 0775, true)) {
    pesan_henti('Folder penyimpanan cover tidak dapat dibuat.', 500, 'Gagal mkdir: ' . $folderCover);
}

$namaPdf = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.pdf';
$namaCover = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $extCover;

$pdfTersimpan = false;
$coverTersimpan = false;

try {
    if (!move_uploaded_file($pdf['tmp_name'], $folderPdf . $namaPdf)) {
        throw new Exception('PDF gagal disimpan ke storage/modul.');
    }
    $pdfTersimpan = true;

    if (!move_uploaded_file($cover['tmp_name'], $folderCover . $namaCover)) {
        throw new Exception('Cover gagal disimpan ke storage/cover.');
    }
    $coverTersimpan = true;

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO modul
        (judul_modul, deskripsi, id_kelas, file_modul, cover, status, id_guru)
        VALUES (?, ?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssisssi",
        $judul,
        $deskripsi,
        $id_kelas,
        $namaPdf,
        $namaCover,
        $status,
        $id_guru
    );

    mysqli_stmt_execute($stmt);
    $id_modul_baru = (int) mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    catat_aktivitas($conn, 'tambah', 'modul', $id_modul_baru, $judul);

    panel_redirect('kelolamodul.php', ['pesan' => 'upload']);

} catch (Throwable $e) {
    if ($pdfTersimpan && is_file($folderPdf . $namaPdf)) {
        @unlink($folderPdf . $namaPdf);
    }
    if ($coverTersimpan && is_file($folderCover . $namaCover)) {
        @unlink($folderCover . $namaCover);
    }

    pesan_henti(
        'Modul gagal disimpan. Silakan coba lagi.',
        500,
        'upload_modul: ' . $e->getMessage()
    );
}
?>

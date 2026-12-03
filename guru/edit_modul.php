<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['update'])) {
    panel_redirect('kelolamodul.php');
}

csrf_wajib('kelolamodul.php');

$id_guru = (int)$_SESSION['id_guru'];
$id_modul = (int)($_POST['id_modul'] ?? 0);
$judul = trim($_POST['judul'] ?? '');
$deskripsi = trim($_POST['deskripsi'] ?? '');
$id_kelas = (int)($_POST['kelas'] ?? 0);
$status = $_POST['status'] ?? 'draft';

if ($id_modul <= 0 || $judul === '' || $deskripsi === '' || $id_kelas <= 0) {
    pesan_henti('Data edit modul belum lengkap.');
}

// Guru biasa hanya bisa draft / menyerahkan ke admin (pending).
// Hanya admin yang bisa menayangkan konten.
$isAdminRole = (($_SESSION['role'] ?? 'guru') === 'admin');
if ($isAdminRole) {
    if (!in_array($status, ['publish', 'draft'], true)) $status = 'draft';
} else {
    if ($status === 'publish') $status = 'pending';
    if (!in_array($status, ['draft', 'pending'], true)) $status = 'draft';
}

$stmtKelas = mysqli_prepare($conn, "SELECT id_kelas FROM kelas WHERE id_kelas = ? LIMIT 1");
mysqli_stmt_bind_param($stmtKelas, "i", $id_kelas);
mysqli_stmt_execute($stmtKelas);
$hasilKelas = mysqli_stmt_get_result($stmtKelas);
if (mysqli_num_rows($hasilKelas) === 0) {
    mysqli_stmt_close($stmtKelas);
    pesan_henti('Kelas tidak ditemukan.', 404);
}
mysqli_stmt_close($stmtKelas);

$stmt = mysqli_prepare(
    $conn,
    "SELECT file_modul, cover
     FROM modul
     WHERE id_modul = ? AND id_guru = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, "ii", $id_modul, $id_guru);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    pesan_henti('Modul tidak ditemukan atau bukan milik akun guru ini.', 404);
}

$fileLama = (string)($data['file_modul'] ?? '');
$coverLama = (string)($data['cover'] ?? '');
$namaFile = $fileLama;
$namaCover = $coverLama;

$folderPdf = __DIR__ . '/../storage/modul/';
$folderCover = __DIR__ . '/../storage/cover/';
if (!is_dir($folderPdf)) mkdir($folderPdf, 0775, true);
if (!is_dir($folderCover)) mkdir($folderCover, 0775, true);

$newPdfPath = null;
$newCoverPath = null;
$pdfDiganti = false;
$coverDiganti = false;

function hapusFileLama(string $filename, string $jenis): void {
    if ($filename === '') return;
    $root = dirname(__DIR__);
    $name = basename($filename);

    if ($jenis === 'pdf') {
        $dirs = [
            $root . '/storage/modul/',
            $root . '/uploads/modul/',
            $root . '/guru/uploads/modul/',
            $root . '/guru/guru/uploads/modul/',
            $root . '/modul/',
        ];
    } else {
        $dirs = [
            $root . '/storage/cover/',
            $root . '/uploads/cover/',
            $root . '/guru/storage/cover/',
        ];
    }

    foreach ($dirs as $dir) {
        $path = $dir . $name;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}

try {
    // PDF baru opsional.
    if (isset($_FILES['file']) && $_FILES['file']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('PDF baru gagal diterima.');
        }
        if ($_FILES['file']['size'] > 25 * 1024 * 1024) {
            throw new Exception('Ukuran PDF maksimal 25 MB.');
        }
        $tmpPdf = $_FILES['file']['tmp_name'];
        if (!is_uploaded_file($tmpPdf)) {
            throw new Exception('File PDF tidak dapat diverifikasi oleh server.');
        }

        $ext = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
        if (!function_exists('finfo_open') || !function_exists('finfo_file')) {
            throw new Exception('Server belum mengaktifkan pemeriksaan tipe file (Fileinfo).');
        }
        $finfoPdf = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfoPdf === false) {
            throw new Exception('Server tidak mendukung pemeriksaan tipe file.');
        }
        $mimePdf = finfo_file($finfoPdf, $tmpPdf) ?: '';
        finfo_close($finfoPdf);
        $pdfHeader = file_get_contents($tmpPdf, false, null, 0, 5);

        if (
            $ext !== 'pdf'
            || $pdfHeader !== '%PDF-'
            || !in_array($mimePdf, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)
        ) {
            throw new Exception('File modul harus berupa PDF yang valid.');
        }

        $namaFile = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.pdf';
        $newPdfPath = $folderPdf . $namaFile;
        if (!move_uploaded_file($_FILES['file']['tmp_name'], $newPdfPath)) {
            throw new Exception('PDF baru gagal disimpan.');
        }
        $pdfDiganti = true;
    }

    // Cover baru opsional.
    if (isset($_FILES['cover']) && $_FILES['cover']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['cover']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Cover baru gagal diterima.');
        }
        if ($_FILES['cover']['size'] > 5 * 1024 * 1024) {
            throw new Exception('Ukuran cover maksimal 5 MB.');
        }
        $tmpCover = $_FILES['cover']['tmp_name'];
        if (!is_uploaded_file($tmpCover)) {
            throw new Exception('File cover tidak dapat diverifikasi oleh server.');
        }

        $extCover = strtolower(pathinfo($_FILES['cover']['name'], PATHINFO_EXTENSION));
        if (!function_exists('finfo_open') || !function_exists('finfo_file')) {
            throw new Exception('Server belum mengaktifkan pemeriksaan tipe gambar (Fileinfo).');
        }
        $coverMimeByExt = [
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'webp' => 'image/webp',
        ];
        $finfoCover = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfoCover === false) {
            throw new Exception('Server tidak mendukung pemeriksaan tipe gambar.');
        }
        $mimeCover = finfo_file($finfoCover, $tmpCover) ?: '';
        finfo_close($finfoCover);
        $coverInfo = @getimagesize($tmpCover);

        if (
            !isset($coverMimeByExt[$extCover])
            || $coverInfo === false
            || ($coverInfo['mime'] ?? '') !== $coverMimeByExt[$extCover]
            || $mimeCover !== $coverMimeByExt[$extCover]
        ) {
            throw new Exception('Cover harus JPG, JPEG, PNG, atau WEBP yang valid.');
        }

        $namaCover = date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $extCover;
        $newCoverPath = $folderCover . $namaCover;
        if (!move_uploaded_file($_FILES['cover']['tmp_name'], $newCoverPath)) {
            throw new Exception('Cover baru gagal disimpan.');
        }
        $coverDiganti = true;
    }

    // Saat Guru mengirim ulang konten yang pernah ditolak, catatan penolakan
    // lama dihapus agar Admin menilai pengajuan yang baru.
    $clearPenolakan = $status === 'pending'
        ? ", id_admin_penolak = NULL, alasan_tolak = NULL, ditolak_pada = NULL"
        : '';

    $stmtUpdate = mysqli_prepare(
        $conn,
        "UPDATE modul
         SET judul_modul = ?,
             deskripsi = ?,
             id_kelas = ?,
             file_modul = ?,
             cover = ?,
             status = ?{$clearPenolakan}
         WHERE id_modul = ? AND id_guru = ?"
    );

    mysqli_stmt_bind_param(
        $stmtUpdate,
        "ssisssii",
        $judul,
        $deskripsi,
        $id_kelas,
        $namaFile,
        $namaCover,
        $status,
        $id_modul,
        $id_guru
    );

    if (!mysqli_stmt_execute($stmtUpdate)) {
        throw new Exception('Gagal memperbarui modul.');
    }
    mysqli_stmt_close($stmtUpdate);

    if ($pdfDiganti) hapusFileLama($fileLama, 'pdf');
    if ($coverDiganti) hapusFileLama($coverLama, 'cover');

    catat_aktivitas($conn, 'ubah', 'modul', $id_modul, $judul);

    panel_redirect('kelolamodul.php', ['pesan' => 'update']);

} catch (Throwable $e) {
    if ($newPdfPath && is_file($newPdfPath)) @unlink($newPdfPath);
    if ($newCoverPath && is_file($newCoverPath)) @unlink($newCoverPath);
    pesan_henti(
        'Modul gagal diperbarui. Silakan coba lagi.',
        500,
        'edit_modul: ' . $e->getMessage()
    );
}
?>

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

$id_modul = (int) ($_GET['id'] ?? 0);
if ($id_modul <= 0) {
    http_response_code(404);
    exit('Modul tidak ditemukan.');
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_modul, judul_modul, file_modul, status, id_guru
     FROM modul
     WHERE id_modul = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'i', $id_modul);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data) {
    http_response_code(404);
    exit('Data modul tidak ditemukan.');
}

if (($data['status'] ?? '') !== 'publish') {
    $panel = $_GET['panel'] ?? '';
    if (!in_array($panel, ['admin', 'guru'], true)) {
        // Kompatibilitas tautan lama: inferensikan hanya jika tepat satu
        // cookie panel aktif. Jika dua cookie ada, helper mengembalikan null.
        $panel = panel_dari_request() ?? '';
    }

    if (!in_array($panel, ['admin', 'guru'], true)) {
        http_response_code(403);
        exit('Modul belum dipublikasikan. Silakan buka melalui panel Admin atau akun Guru pemilik.');
    }

    mulai_sesi(nama_sesi_panel($panel));
    $idPengguna = (int) ($_SESSION['id_guru'] ?? 0);

    if ($idPengguna <= 0) {
        session_write_close();
        header('Location: guru/login.php?panel=' . rawurlencode($panel));
        exit;
    }

    // Lepaskan session lock sebelum query dan pengiriman file PDF.
    session_write_close();

    $stmtAkun = mysqli_prepare(
        $conn,
        "SELECT role, status FROM guru WHERE id_guru = ? LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtAkun, 'i', $idPengguna);
    mysqli_stmt_execute($stmtAkun);
    $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAkun));
    mysqli_stmt_close($stmtAkun);

    $akunAktif = $akun && ($akun['status'] ?? '') === 'aktif';
    $bolehLihat = false;

    if ($akunAktif && $panel === 'admin') {
        $bolehLihat = ($akun['role'] ?? '') === 'admin';
    } elseif ($akunAktif && $panel === 'guru') {
        $bolehLihat = ($akun['role'] ?? '') === 'guru'
            && $idPengguna === (int) ($data['id_guru'] ?? 0);
    }

    if (!$bolehLihat) {
        http_response_code(403);
        exit('Anda tidak memiliki izin untuk melihat modul ini.');
    }
}

$namaFile = basename((string) ($data['file_modul'] ?? ''));
if ($namaFile === '' || $namaFile === '.' || $namaFile === '..') {
    http_response_code(404);
    exit('File modul tidak tersedia.');
}

// Folder utama adalah lokasi penyimpanan saat ini. Lokasi lain dipertahankan
// sebagai fallback untuk file yang diunggah oleh versi aplikasi sebelumnya.
$candidates = [
    __DIR__ . '/storage/modul/' . $namaFile,
    __DIR__ . '/uploads/modul/' . $namaFile,
    __DIR__ . '/guru/uploads/modul/' . $namaFile,
    __DIR__ . '/guru/guru/uploads/modul/' . $namaFile,
    __DIR__ . '/modul/' . $namaFile,
];

$file = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate)) {
        $file = $candidate;
        break;
    }
}

if ($file === null) {
    http_response_code(404);
    exit(
        'File PDF tidak ditemukan di penyimpanan server. '
        . 'Nama file database: ' . htmlspecialchars($namaFile, ENT_QUOTES, 'UTF-8')
    );
}

// Hanya modul publish yang menambah statistik unduhan.
if (($data['status'] ?? '') === 'publish') {
    $stmtCount = mysqli_prepare(
        $conn,
        "UPDATE modul
         SET jumlah_download = jumlah_download + 1
         WHERE id_modul = ? AND status = 'publish'"
    );
    mysqli_stmt_bind_param($stmtCount, 'i', $id_modul);
    mysqli_stmt_execute($stmtCount);
    mysqli_stmt_close($stmtCount);
}

$namaUnduh = str_replace(["\r", "\n", '"'], '', $namaFile);
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . $namaUnduh . '"');
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-store, max-age=0, must-revalidate');

readfile($file);
exit;

<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/helpers.php';

function placeholderCover(): void
{
    header('Content-Type: image/svg+xml; charset=UTF-8');
    header('Cache-Control: no-store, max-age=0');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="540" viewBox="0 0 900 540">'
       . '<rect width="900" height="540" fill="#eef4ff"/>'
       . '<rect x="315" y="120" width="270" height="270" rx="35" fill="#dbe7ff"/>'
       . '<path d="M382 205h136v130H382z" fill="#2f67e8" opacity=".12"/>'
       . '<text x="450" y="420" text-anchor="middle" font-family="Arial,sans-serif" font-size="32" font-weight="700" fill="#2f67e8">D-SPORT LIB</text>'
       . '<text x="450" y="460" text-anchor="middle" font-family="Arial,sans-serif" font-size="20" fill="#6b7b9c">Cover Modul</text>'
       . '</svg>';
    exit;
}

$id_modul = (int) ($_GET['id'] ?? 0);
if ($id_modul <= 0) {
    placeholderCover();
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT cover, status, id_guru FROM modul WHERE id_modul = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'i', $id_modul);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data || empty($data['cover'])) {
    placeholderCover();
}

$isPrivatePreview = ($data['status'] ?? '') !== 'publish';

if ($isPrivatePreview) {
    $panel = $_GET['panel'] ?? '';
    if (!in_array($panel, ['admin', 'guru'], true)) {
        $panel = panel_dari_request() ?? '';
    }

    if (!in_array($panel, ['admin', 'guru'], true)) {
        placeholderCover();
    }

    mulai_sesi(nama_sesi_panel($panel));
    $idPengguna = (int) ($_SESSION['id_guru'] ?? 0);

    if ($idPengguna <= 0) {
        session_write_close();
        placeholderCover();
    }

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
        placeholderCover();
    }
}

$namaCover = basename((string) $data['cover']);
if ($namaCover === '' || $namaCover === '.' || $namaCover === '..') {
    placeholderCover();
}

$candidates = [
    __DIR__ . '/storage/cover/' . $namaCover,
    __DIR__ . '/uploads/cover/' . $namaCover,
    __DIR__ . '/guru/storage/cover/' . $namaCover,
];

$file = null;
foreach ($candidates as $candidate) {
    if (is_file($candidate)) {
        $file = $candidate;
        break;
    }
}

if ($file === null) {
    placeholderCover();
}

$info = @getimagesize($file);
if ($info === false || empty($info['mime'])) {
    placeholderCover();
}

header('Content-Type: ' . $info['mime']);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($file));

if ($isPrivatePreview) {
    header('Cache-Control: private, no-store, max-age=0');
} else {
    header('Cache-Control: public, max-age=86400');
    header('Last-Modified: ' . gmdate('D, d M Y H:i:s', (int) @filemtime($file)) . ' GMT');

    $since = (string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '');
    if ($since !== '') {
        $timestampSince = strtotime($since);
        if ($timestampSince !== false && (int) @filemtime($file) <= $timestampSince) {
            http_response_code(304);
            exit;
        }
    }
}

readfile($file);
exit;

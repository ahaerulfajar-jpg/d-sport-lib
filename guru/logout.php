<?php
require_once __DIR__ . '/../config/helpers.php';

$panel = panel_dari_request();
if ($panel === null) {
    // Jika kedua panel aktif, parameter panel wajib ada agar logout tidak salah sasaran.
    header('Location: login.php?pesan=pilih-panel');
    exit;
}

mulai_sesi(nama_sesi_panel($panel));
$_SESSION = [];

$params = session_get_cookie_params();
$cookieOptions = [
    'expires'  => time() - 42000,
    'path'     => $params['path'] ?: '/',
    'secure'   => (bool) $params['secure'],
    'httponly' => (bool) $params['httponly'],
    'samesite' => $params['samesite'] ?? 'Lax',
];
if (!empty($params['domain'])) $cookieOptions['domain'] = $params['domain'];
setcookie(session_name(), '', $cookieOptions);

session_destroy();
header('Location: login.php?logout=1');
exit;

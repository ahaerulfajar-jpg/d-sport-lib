<?php
/*
|--------------------------------------------------------------------------
| GUARD ADMIN
|--------------------------------------------------------------------------
| Halaman admin_akun.php, admin_konten.php, admin_riwayat.php, dan admin_aksi.php.
| Admin hanya memperoleh akses administrasi; bukan akses fitur pengelolaan Guru.
*/

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/helpers.php';

$akunAdmin = wajib_login_panel($conn, 'admin');
$idGuruAdmin = (int) $akunAdmin['id_guru'];

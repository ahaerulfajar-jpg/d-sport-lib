<?php

/*
|--------------------------------------------------------------------------
| KONEKSI DATABASE
|--------------------------------------------------------------------------
| Saat dibuka lewat localhost / jaringan lokal, pesan error tetap tampil
| agar mudah didebug. Di server sungguhan (domain publik), error hanya
| ditulis ke log server supaya rincian database dan lokasi folder tidak
| bisa dibaca pengunjung.
*/

$namaHost = (string) ($_SERVER['HTTP_HOST'] ?? '');

$hostLokal = (
    PHP_SAPI === 'cli'
    || $namaHost === ''
    || str_starts_with($namaHost, 'localhost')
    || str_starts_with($namaHost, '127.0.0.1')
    || str_starts_with($namaHost, '192.168.')
    || str_starts_with($namaHost, '10.')
);

error_reporting(E_ALL);
ini_set('log_errors', '1');

if (!$hostLokal) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
}

// ==========================================================
// KREDENSIAL DATABASE
// ==========================================================
// Urutan prioritas:
//   1) Variabel lingkungan  : DB_HOST, DB_USER, DB_PASS, DB_NAME
//   2) File rahasia         : config/kredensial.local.php
//                             (atau file lain via DB_KREDENSIAL_FILE)
//   3) Nilai bawaan         : HANYA dipakai saat diakses lokal.
//
// Di server publik, aplikasi MENOLAK jalan bila kredensial belum
// diatur dengan aman, supaya tidak pernah memakai akun default
// (root tanpa sandi) — penyebab utama kebocoran data.
// ==========================================================

$kredensial = [];
$fileKredensial = (string) getenv('DB_KREDENSIAL_FILE');
if ($fileKredensial === '') {
    $fileKredensial = __DIR__ . '/kredensial.local.php';
}
if (is_file($fileKredensial)) {
    $isiKredensial = require $fileKredensial;
    if (is_array($isiKredensial)) {
        $kredensial = $isiKredensial;
    }
}

$host = (string) (getenv('DB_HOST') ?: ($kredensial['host'] ?? 'localhost'));

$user = getenv('DB_USER');
if ($user === false) {
    $user = $kredensial['user'] ?? ($hostLokal ? 'root' : '');
}

$password = getenv('DB_PASS');
if ($password === false) {
    $password = $kredensial['pass'] ?? '';
}

$database = (string) (getenv('DB_NAME') ?: ($kredensial['name'] ?? 'd_sport_lib'));

// Pagar keamanan: jangan pakai kredensial bawaan di server publik.
if (!$hostLokal && ($user === '' || ($user === 'root' && $password === ''))) {
    error_log('[D-SPORT LIB] Kredensial database produksi belum diatur dengan aman.');
    http_response_code(500);
    exit('Konfigurasi database belum lengkap.');
}

// mysqli akan melempar exception bila query gagal.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {

    $conn = mysqli_connect(
        $host,
        $user,
        $password,
        $database
    );

} catch (Throwable $e) {

    error_log('[D-SPORT LIB] Koneksi database gagal: ' . $e->getMessage());

    http_response_code(500);
    exit('Database gagal terhubung.');

}

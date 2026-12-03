<?php
/*
|--------------------------------------------------------------------------
| BACKUP DATABASE (khusus command line)
|--------------------------------------------------------------------------
| Jalankan:
|   php tools/backup_db.php
|
| Hasil backup disimpan DI LUAR webroot supaya tidak bisa diunduh
| lewat browser. Tentukan folder tujuan lewat variabel lingkungan
| DB_BACKUP_DIR, misalnya (Linux): DB_BACKUP_DIR=/home/user/backup
|
| Contoh penjadwalan otomatis:
|   Linux (cron), tiap hari pukul 01:00:
|     0 1 * * * /usr/bin/php /path/app/tools/backup_db.php >> /home/user/backup/backup.log 2>&1
|   Windows (Task Scheduler):
|     jalankan  tools\backup_db.bat
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya boleh dijalankan dari command line.\n");
}

$root = dirname(__DIR__);
require_once $root . '/config/database.php'; // menyediakan $host, $user, $password, $database

// --- Folder tujuan backup ---
$docRootRaw = (string) ($_SERVER['DOCUMENT_ROOT'] ?? '');
$docRoot = $docRootRaw !== '' ? realpath($docRootRaw) : false;

$tujuan = (string) getenv('DB_BACKUP_DIR');
if ($tujuan === '') {
    if ($docRoot) {
        $tujuan = dirname($docRoot) . DIRECTORY_SEPARATOR . '_backup_db';
    } else {
        fwrite(STDERR, "ERROR: Tentukan folder backup di luar webroot lewat variabel DB_BACKUP_DIR.\n");
        exit(1);
    }
}
$tujuan = rtrim($tujuan, "/\\");

if (!is_dir($tujuan) && !@mkdir($tujuan, 0700, true) && !is_dir($tujuan)) {
    fwrite(STDERR, "ERROR: Tidak bisa membuat folder backup: $tujuan\n");
    exit(1);
}
$tujuanReal = realpath($tujuan);
$appRoot = realpath($root);

$diDalam = static function (string $anak, ?string $induk): bool {
    if (!$induk) {
        return false;
    }
    $anak = rtrim($anak, "/\\") . DIRECTORY_SEPARATOR;
    $induk = rtrim($induk, "/\\") . DIRECTORY_SEPARATOR;
    return str_starts_with($anak, $induk);
};

// Pagar: folder backup TIDAK BOLEH berada di dalam folder aplikasi
// maupun webroot, agar hasil backup tidak bisa diunduh lewat browser.
// Pemeriksaan tetap berlaku walau DOCUMENT_ROOT kosong (mis. via cron).
if ($tujuanReal && ($diDalam($tujuanReal, $appRoot) || $diDalam($tujuanReal, $docRoot ?: null))) {
    fwrite(STDERR, "ERROR: Folder backup berada di dalam folder aplikasi/webroot ($tujuanReal).\n");
    @rmdir($tujuan); // hapus bila folder baru dibuat dan masih kosong
    exit(1);
}

// --- Lokasi mysqldump ---
$mysqldump = (string) getenv('MYSQLDUMP');
if ($mysqldump === '') {
    $mysqldump = 'mysqldump';
    if (DIRECTORY_SEPARATOR === '\\') {
        $xampp = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';
        if (is_file($xampp)) {
            $mysqldump = $xampp;
        }
    }
}

$namaFile = $tujuan . DIRECTORY_SEPARATOR . $database . '_' . date('Ymd_His') . '.sql';
$perintah = escapeshellarg($mysqldump)
    . ' --host=' . escapeshellarg((string) $host)
    . ' --user=' . escapeshellarg((string) $user)
    . ($password !== '' ? ' --password=' . escapeshellarg((string) $password) : '')
    . ' --single-transaction --routines --events --default-character-set=utf8mb4 '
    . escapeshellarg((string) $database);

$pipa = [];
$proses = @proc_open($perintah, [
    1 => ['file', $namaFile, 'w'],
    2 => ['pipe', 'w'],
], $pipa);

if (!is_resource($proses)) {
    fwrite(STDERR, "ERROR: Tidak bisa menjalankan mysqldump.\n");
    exit(1);
}

$pesanGagal = stream_get_contents($pipa[2]);
fclose($pipa[2]);
$kode = proc_close($proses);

if ($kode !== 0 || !is_file($namaFile) || filesize($namaFile) === 0) {
    fwrite(STDERR, "ERROR: Backup gagal (kode $kode).\n" . trim((string) $pesanGagal) . "\n");
    if (is_file($namaFile) && filesize($namaFile) === 0) {
        @unlink($namaFile);
    }
    exit(1);
}

echo 'OK: backup tersimpan -> ' . $namaFile . ' (' . round(filesize($namaFile) / 1024, 1) . " KB)\n";

// --- Simpan 14 backup terakhir, hapus sisanya ---
$semua = glob($tujuan . DIRECTORY_SEPARATOR . $database . '_*.sql') ?: [];
rsort($semua);
foreach (array_slice($semua, 14) as $lama) {
    if (@unlink($lama)) {
        echo 'Hapus backup lama: ' . basename($lama) . "\n";
    }
}

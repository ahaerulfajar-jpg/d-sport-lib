<?php
/*
|--------------------------------------------------------------------------
| RESET 2FA DARURAT (KHUSUS CLI)
|--------------------------------------------------------------------------
| Dipakai bila admin kehilangan aplikasi authenticator DAN kode pemulihan.
| Jalankan dari terminal server:
|
|   php tools/reset_2fa.php
|   php tools/reset_2fa.php <username> --yes
|
| Script ini hanya menonaktifkan 2FA. Password admin tidak diubah.
*/

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$username = trim((string) ($argv[1] ?? ''));
$konfirmasi = (string) ($argv[2] ?? '');

if ($username === '') {
    echo "RESET 2FA DARURAT\n";
    echo "==================\n\n";
    echo "Akun admin dan status 2FA:\n";

    $hasil = mysqli_query(
        $conn,
        "SELECT username, nama_guru, totp_enabled, totp_enabled_at
         FROM guru
         WHERE role = 'admin'
         ORDER BY username ASC"
    );

    while ($row = mysqli_fetch_assoc($hasil)) {
        $status = (int) ($row['totp_enabled'] ?? 0) === 1 ? 'AKTIF' : 'nonaktif';
        echo sprintf(
            "  - %-24s %-28s %s\n",
            (string) $row['username'],
            (string) $row['nama_guru'],
            $status
        );
    }

    echo "\nPemakaian:\n";
    echo "  php tools/reset_2fa.php <username> --yes\n";
    exit(0);
}

if ($konfirmasi !== '--yes') {
    echo "Konfirmasi diperlukan.\n";
    echo "Jalankan ulang dengan: php tools/reset_2fa.php " . $username . " --yes\n";
    exit(1);
}

$stmt = mysqli_prepare(
    $conn,
    "SELECT id_guru, username, nama_guru, totp_enabled
     FROM guru
     WHERE username = ? AND role = 'admin'
     LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: null;
mysqli_stmt_close($stmt);

if (!$akun) {
    echo "Akun admin dengan username '" . $username . "' tidak ditemukan.\n";
    exit(1);
}

$idGuru = (int) $akun['id_guru'];

$conn->begin_transaction();

try {
    $stmtUpdate = mysqli_prepare(
        $conn,
        "UPDATE guru
         SET totp_enabled = 0, totp_secret = NULL,
             totp_last_counter = NULL, totp_enabled_at = NULL
         WHERE id_guru = ? AND role = 'admin'"
    );
    mysqli_stmt_bind_param($stmtUpdate, 'i', $idGuru);
    mysqli_stmt_execute($stmtUpdate);
    mysqli_stmt_close($stmtUpdate);

    $stmtHapus = mysqli_prepare($conn, 'DELETE FROM guru_2fa_recovery WHERE id_guru = ?');
    mysqli_stmt_bind_param($stmtHapus, 'i', $idGuru);
    mysqli_stmt_execute($stmtHapus);
    mysqli_stmt_close($stmtHapus);

    $conn->commit();

    catat_aktivitas(
        $conn,
        'reset_2fa_darurat',
        'akun',
        $idGuru,
        (string) $akun['username'],
        '2FA dinonaktifkan melalui tools/reset_2fa.php (darurat).'
    );

    echo "2FA untuk admin '" . $akun['username'] . "' berhasil dinonaktifkan.\n";
    echo "Password tidak berubah. Segera aktifkan kembali 2FA setelah berhasil login.\n";
} catch (Throwable $e) {
    $conn->rollback();
    echo "Gagal menonaktifkan 2FA: " . $e->getMessage() . "\n";
    exit(1);
}

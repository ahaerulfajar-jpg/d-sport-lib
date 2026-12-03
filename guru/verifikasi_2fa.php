<?php
/*
|--------------------------------------------------------------------------
| VERIFIKASI 2FA ADMIN
|--------------------------------------------------------------------------
| Dipanggil setelah password admin benar. Sesi admin baru dibuka setelah
| kode authenticator atau kode pemulihan berhasil diverifikasi.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/totp.php';

mulai_sesi(DSPORT_SESSION_LOGIN);

$pending = $_SESSION['pending_2fa'] ?? null;
$error   = '';

// Batalkan alur 2FA.
if (isset($_GET['batal'])) {
    unset($_SESSION['pending_2fa']);
    header('Location: login.php');
    exit;
}

$pesanSesi = (string) ($_GET['pesan'] ?? '');
if ($pesanSesi === 'kedaluwarsa') {
    $error = 'Waktu verifikasi 2FA sudah habis. Silakan login ulang.';
} elseif ($pesanSesi === 'terlalu-banyak') {
    $error = 'Terlalu banyak kode 2FA yang salah. Silakan login ulang.';
} elseif ($pesanSesi === 'tidak-valid') {
    $error = 'Sesi verifikasi 2FA tidak valid. Silakan login ulang.';
} elseif ($pesanSesi === 'nonaktif') {
    $error = '2FA untuk akun ini sudah tidak aktif. Silakan login ulang.';
}

$pendingValid = (
    is_array($pending)
    && (int) ($pending['id_guru'] ?? 0) > 0
    && ($pending['role'] ?? '') === 'admin'
    && (int) ($pending['started'] ?? 0) > (time() - 600)
);

if (!$pendingValid) {
    unset($_SESSION['pending_2fa']);
    header('Location: login.php?pesan=2fa-kedaluwarsa');
    exit;
}

$idGuru = (int) $pending['id_guru'];
$stmtAkun = mysqli_prepare(
    $conn,
    "SELECT id_guru, nama_guru, username, mata_pelajaran, role, status,
            session_version, totp_enabled, totp_secret, totp_last_counter
     FROM guru
     WHERE id_guru = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmtAkun, 'i', $idGuru);
mysqli_stmt_execute($stmtAkun);
$akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAkun)) ?: null;
mysqli_stmt_close($stmtAkun);

$akunValid = (
    $akun
    && ($akun['role'] ?? '') === 'admin'
    && ($akun['status'] ?? '') === 'aktif'
    && (int) ($akun['totp_enabled'] ?? 0) === 1
    && trim((string) ($akun['totp_secret'] ?? '')) !== ''
    && (int) ($akun['session_version'] ?? 0) === (int) ($pending['session_version'] ?? -1)
);

if (!$akunValid) {
    unset($_SESSION['pending_2fa']);
    header('Location: login.php?pesan=2fa-tidak-valid');
    exit;
}

if (!function_exists('selesaikan_login_admin_2fa')) {
    function selesaikan_login_admin_2fa(array $akun, array $pending, bool $pakaiKodePemulihan = false): void
    {
        $namaSesi = nama_sesi_panel('admin');

        session_write_close();
        mulai_sesi($namaSesi);
        session_regenerate_id(true);

        $_SESSION = [
            'id_guru'         => (int) $akun['id_guru'],
            'nama_guru'       => (string) $akun['nama_guru'],
            'mapel'           => (string) ($akun['mata_pelajaran'] ?? 'Mata Pelajaran'),
            'role'            => 'admin',
            'session_version' => (int) ($akun['session_version'] ?? 0),
        ];

        if ($pakaiKodePemulihan) {
            $_SESSION['recovery_dipakai'] = true;
        }

        unset($_SESSION['pending_2fa']);

        header('Location: guru.php?panel=admin');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verifikasi'])) {

    if (!csrf_valid(DSPORT_SESSION_LOGIN)) {
        $error = 'Halaman sudah terlalu lama dibuka. Muat ulang halaman lalu coba lagi.';
    } else {
        $kode = trim((string) ($_POST['kode'] ?? ''));
        $percobaan = (int) ($pending['attempts'] ?? 0);

        if ($percobaan >= LOGIN_BATAS_PERCOBAAN) {
            unset($_SESSION['pending_2fa']);
            header('Location: login.php?pesan=2fa-terlalu-banyak');
            exit;
        }

        if ($kode === '') {
            $error = 'Masukkan kode 2FA dari aplikasi authenticator.';
        } else {

            $berhasil = false;

            // 1) Kode TOTP 6 digit.
            if (preg_match('/^\d{6}$/', $kode)) {
                $counter = totp_verifikasi((string) $akun['totp_secret'], $kode);

                if ($counter !== null && $counter > (int) ($akun['totp_last_counter'] ?? -1)) {
                    $stmtUpdate = mysqli_prepare(
                        $conn,
                        "UPDATE guru SET totp_last_counter = ? WHERE id_guru = ? AND totp_enabled = 1"
                    );
                    mysqli_stmt_bind_param($stmtUpdate, 'ii', $counter, $idGuru);
                    mysqli_stmt_execute($stmtUpdate);
                    mysqli_stmt_close($stmtUpdate);

                    catat_aktivitas(
                        $conn,
                        'verifikasi_2fa',
                        'akun',
                        $idGuru,
                        (string) $akun['username'],
                        'Berhasil login dengan verifikasi 2FA.'
                    );

                    catat_percobaan($conn, (string) $akun['username'], true);
                    $berhasil = true;
                    selesaikan_login_admin_2fa($akun, $pending, false);
                }
            }

            // 2) Kode pemulihan sekali pakai.
            if (!$berhasil && strlen(totp_recovery_normal($kode)) >= 8) {
                $hashPemulihan = totp_recovery_hash($kode);

                $stmtRecovery = mysqli_prepare(
                    $conn,
                    "SELECT id_recovery
                     FROM guru_2fa_recovery
                     WHERE id_guru = ? AND code_hash = ? AND used_at IS NULL
                     LIMIT 1"
                );
                mysqli_stmt_bind_param($stmtRecovery, 'is', $idGuru, $hashPemulihan);
                mysqli_stmt_execute($stmtRecovery);
                $recovery = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRecovery)) ?: null;
                mysqli_stmt_close($stmtRecovery);

                if ($recovery) {
                    $idRecovery = (int) $recovery['id_recovery'];
                    $stmtPakai = mysqli_prepare(
                        $conn,
                        "UPDATE guru_2fa_recovery SET used_at = NOW() WHERE id_recovery = ? AND used_at IS NULL"
                    );
                    mysqli_stmt_bind_param($stmtPakai, 'i', $idRecovery);
                    mysqli_stmt_execute($stmtPakai);
                    mysqli_stmt_close($stmtPakai);

                    catat_aktivitas(
                        $conn,
                        'pemulihan_2fa',
                        'akun',
                        $idGuru,
                        (string) $akun['username'],
                        'Login memakai kode pemulihan 2FA.'
                    );

                    catat_percobaan($conn, (string) $akun['username'], true);
                    selesaikan_login_admin_2fa($akun, $pending, true);
                }
            }

            if (!$berhasil) {
                $_SESSION['pending_2fa']['attempts'] = $percobaan + 1;

                catat_percobaan($conn, (string) $akun['username'], false);
                catat_aktivitas(
                    $conn,
                    'gagal_2fa',
                    'akun',
                    $idGuru,
                    (string) $akun['username'],
                    'Kode 2FA salah saat login.'
                );

                if ($percobaan + 1 >= LOGIN_BATAS_PERCOBAAN) {
                    unset($_SESSION['pending_2fa']);
                    header('Location: login.php?pesan=2fa-terlalu-banyak');
                    exit;
                }

                $sisa = LOGIN_BATAS_PERCOBAAN - ($percobaan + 1);
                $error = 'Kode 2FA salah atau sudah kedaluwarsa. Sisa percobaan: ' . $sisa . '.';
            }
        }
    }
}

$usernameTampil = (string) ($akun['username'] ?? '');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi 2FA | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="../guru/style/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">

        <div class="logo">
            <div class="logo-icon">
                <i class="fa-solid fa-volleyball"></i>
            </div>
            <h2>D-SPORT LIB</h2>
        </div>

        <h1>Kode 2FA</h1>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field(DSPORT_SESSION_LOGIN); ?>

            <div class="input-group">
                <i class="fa-solid fa-shield-halved"></i>
                <input
                    type="text"
                    name="kode"
                    maxlength="20"
                    placeholder="Kode 6 digit atau kode pemulihan"
                    autocomplete="one-time-code"
                    autofocus
                    required>
            </div>

            <button type="submit" name="verifikasi" value="1">
                <i class="fa-solid fa-unlock-keyhole"></i>
                Verifikasi
            </button>

            <p class="register-text">
                Kehilangan akses aplikasi?
                <a href="verifikasi_2fa.php?batal=1">Batalkan dan login ulang</a>
            </p>

            <p class="register-text">
                Gunakan salah satu kode pemulihan bila authenticator tidak bisa dibuka.
            </p>
        </form>

    </div>
</div>

</body>
</html>

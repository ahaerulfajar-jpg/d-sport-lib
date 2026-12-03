<?php
/*
|--------------------------------------------------------------------------
| RESET PASSWORD (TAUTAN DARI ADMIN)
|--------------------------------------------------------------------------
| Token sekali pakai, berlaku 60 menit, disimpan sebagai hash.
| Setelah berhasil, semua sesi lama akun tersebut otomatis berakhir.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

mulai_sesi(DSPORT_SESSION_LOGIN);

$token = (string) ($_GET['token'] ?? $_POST['token'] ?? '');
$tokenFormatValid = (bool) preg_match('/^[a-f0-9]{64}$/', $token);

$reset = null;
if ($tokenFormatValid) {
    $hashToken = hash('sha256', $token);

    $stmtReset = mysqli_prepare(
        $conn,
        "SELECT
            pr.id_reset,
            pr.id_guru,
            pr.expires_at,
            g.nama_guru,
            g.username,
            g.password
         FROM password_reset pr
         JOIN guru g ON g.id_guru = pr.id_guru
         WHERE pr.token_hash = ?
           AND pr.status = 'siap'
           AND pr.used_at IS NULL
           AND pr.expires_at > NOW()
           AND g.status = 'aktif'
         LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtReset, 's', $hashToken);
    mysqli_stmt_execute($stmtReset);
    $reset = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtReset)) ?: null;
    mysqli_stmt_close($stmtReset);
}

$error = '';
$sukses = false;

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {

    $passwordBaru = (string) ($_POST['password_baru'] ?? '');
    $konfirmasi   = (string) ($_POST['konfirmasi_password'] ?? '');

    if (!csrf_valid(DSPORT_SESSION_LOGIN)) {
        $error = 'Halaman sudah terlalu lama dibuka. Muat ulang halaman lalu coba lagi.';
    } elseif ($passwordBaru === '' || $konfirmasi === '') {
        $error = 'Semua kolom password wajib diisi.';
    } elseif (strlen($passwordBaru) < PASSWORD_MIN_PANJANG) {
        $error = 'Password baru minimal ' . PASSWORD_MIN_PANJANG . ' karakter.';
    } elseif (!hash_equals($passwordBaru, $konfirmasi)) {
        $error = 'Konfirmasi password tidak sama dengan password baru.';
    } elseif (password_verify($passwordBaru, (string) $reset['password'])) {
        $error = 'Password baru harus berbeda dari password sebelumnya.';
    } else {
        $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $idGuru   = (int) $reset['id_guru'];
        $idReset  = (int) $reset['id_reset'];

        $stmtUpdate = mysqli_prepare(
            $conn,
            "UPDATE guru
             SET password = ?, session_version = session_version + 1
             WHERE id_guru = ?"
        );
        mysqli_stmt_bind_param($stmtUpdate, 'si', $hashBaru, $idGuru);
        mysqli_stmt_execute($stmtUpdate);
        mysqli_stmt_close($stmtUpdate);

        // Tandai token ini selesai dan batalkan token lain milik akun yang sama.
        $stmtSelesai = mysqli_prepare(
            $conn,
            "UPDATE password_reset
             SET status = 'selesai', used_at = NOW()
             WHERE id_reset = ? AND status = 'siap'"
        );
        mysqli_stmt_bind_param($stmtSelesai, 'i', $idReset);
        mysqli_stmt_execute($stmtSelesai);
        mysqli_stmt_close($stmtSelesai);

        $stmtBatal = mysqli_prepare(
            $conn,
            "UPDATE password_reset
             SET status = 'dibatalkan'
             WHERE id_guru = ? AND status IN ('pending', 'siap')"
        );
        mysqli_stmt_bind_param($stmtBatal, 'i', $idGuru);
        mysqli_stmt_execute($stmtBatal);
        mysqli_stmt_close($stmtBatal);

        catat_aktivitas(
            $conn,
            'reset_password',
            'akun',
            $idGuru,
            (string) $reset['username'],
            'Password direset melalui tautan admin.'
        );

        $sukses = true;
    }
}

$tautanTidakValid = (!$reset && !$sukses);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password | D-SPORT LIB</title>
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

        <h1>Reset Password</h1>

        <?php if ($sukses): ?>

            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                Password berhasil diperbarui. Silakan login dengan password baru.
            </div>

            <p class="register-text">
                <a href="../guru/login.php">Masuk ke akun</a>
            </p>

        <?php elseif ($tautanTidakValid): ?>

            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                Tautan reset tidak valid, sudah kedaluwarsa, atau sudah pernah dipakai.
            </div>

            <p class="register-text">
                <a href="../guru/lupa_password.php">Ajukan reset baru</a>
            </p>

        <?php else: ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrf_field(DSPORT_SESSION_LOGIN); ?>
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">

                <div class="input-group password-group">
                    <i class="fa-solid fa-lock"></i>
                    <input
                        type="password"
                        name="password_baru"
                        id="password_baru"
                        placeholder="Password baru (min. <?= PASSWORD_MIN_PANJANG; ?> karakter)"
                        minlength="<?= PASSWORD_MIN_PANJANG; ?>"
                        maxlength="255"
                        autocomplete="new-password"
                        required>
                    <button type="button" class="toggle-password" data-target="password_baru" aria-label="Tampilkan password" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>

                <div class="input-group password-group">
                    <i class="fa-solid fa-shield-halved"></i>
                    <input
                        type="password"
                        name="konfirmasi_password"
                        id="konfirmasi_password"
                        placeholder="Konfirmasi password baru"
                        minlength="<?= PASSWORD_MIN_PANJANG; ?>"
                        maxlength="255"
                        autocomplete="new-password"
                        required>
                    <button type="button" class="toggle-password" data-target="konfirmasi_password" aria-label="Tampilkan konfirmasi password" aria-pressed="false">
                        <i class="fa-regular fa-eye"></i>
                    </button>
                </div>

                <button type="submit">
                    <i class="fa-solid fa-key"></i>
                    Simpan Password Baru
                </button>
            </form>

        <?php endif; ?>

    </div>
</div>

<script src="../js/password-toggle.js"></script>

</body>
</html>

<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

mulai_sesi('DSPORT_LOGIN');

$errorLogin  = '';
$usernameIsi = '';

$pesanSesi = (string) ($_GET['pesan'] ?? '');
if ($pesanSesi === 'sesi-berakhir') {
    $errorLogin = 'Sesi Anda berakhir karena password diubah. Silakan login kembali.';
} elseif ($pesanSesi === 'sesi-tidak-valid') {
    $errorLogin = 'Sesi tidak valid. Silakan login kembali.';
} elseif ($pesanSesi === '2fa-kedaluwarsa') {
    $errorLogin = 'Waktu verifikasi 2FA sudah habis. Silakan login kembali.';
} elseif ($pesanSesi === '2fa-terlalu-banyak') {
    $errorLogin = 'Terlalu banyak kode 2FA yang salah. Silakan coba lagi nanti.';
} elseif ($pesanSesi === '2fa-tidak-valid') {
    $errorLogin = 'Sesi verifikasi 2FA tidak valid. Silakan login kembali.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

    $username    = trim((string) ($_POST['username'] ?? ''));
    $password    = (string) ($_POST['password'] ?? '');
    $usernameIsi = $username;

    if (!csrf_valid()) {
        $errorLogin = 'Halaman login sudah kedaluwarsa. Silakan coba lagi.';
    } elseif ($username === '' || $password === '') {
        $errorLogin = 'Username dan password wajib diisi.';
    } elseif (login_terkunci($conn, $username)) {
        $errorLogin = 'Terlalu banyak percobaan login yang gagal. '
            . 'Silakan coba lagi dalam ' . LOGIN_JEDA_MENIT . ' menit.';
    } else {

        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_guru, nama_guru, mata_pelajaran, password, role, status,
                    session_version, totp_enabled, totp_secret
             FROM guru
             WHERE username = ?
             LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 's', $username);
        mysqli_stmt_execute($stmt);
        $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if ($data && password_verify($password, (string) $data['password'])) {

            $statusAkun = (string) ($data['status'] ?? 'aktif');

            if ($statusAkun === 'pending') {
                $errorLogin = 'Akun Anda masih menunggu persetujuan admin. Silakan coba lagi nanti.';
            } elseif ($statusAkun === 'ditolak') {
                $errorLogin = 'Pendaftaran akun ini ditolak oleh admin. Hubungi pengelola sekolah.';
            } elseif ($statusAkun !== 'aktif') {
                $errorLogin = 'Status akun belum aktif. Hubungi pengelola sekolah.';
            } else {

                $role = (string) ($data['role'] ?? '');
                if (!in_array($role, ['admin', 'guru'], true)) {
                    $errorLogin = 'Peran akun tidak dikenali. Hubungi pengelola sistem.';
                } else {

                    $perlu2fa = (
                        $role === 'admin'
                        && (int) ($data['totp_enabled'] ?? 0) === 1
                        && trim((string) ($data['totp_secret'] ?? '')) !== ''
                    );

                    if ($perlu2fa) {
                        // Password benar, tetapi sesi admin belum dibuka.
                        // Pengguna harus menyelesaikan verifikasi 2FA dahulu.
                        $_SESSION['pending_2fa'] = [
                            'id_guru'         => (int) $data['id_guru'],
                            'nama_guru'       => (string) $data['nama_guru'],
                            'mapel'           => (string) ($data['mata_pelajaran'] ?? 'Mata Pelajaran'),
                            'role'            => 'admin',
                            'session_version' => (int) ($data['session_version'] ?? 0),
                            'username'        => $username,
                            'started'         => time(),
                            'attempts'        => 0,
                        ];

                        header('Location: verifikasi_2fa.php');
                        exit;
                    }

                    unset($_SESSION['pending_2fa']);
                    catat_percobaan($conn, $username, true);

                    // Tutup sesi form login, lalu buka sesi sesuai role akun.
                    // Cookie DSPORT_ADMIN dan DSPORT_GURU berbeda sehingga tidak saling menimpa.
                    session_write_close();
                    mulai_sesi(nama_sesi_panel($role));
                    session_regenerate_id(true);
                    $_SESSION = [];
                    $_SESSION['id_guru']   = (int) $data['id_guru'];
                    $_SESSION['nama_guru'] = (string) $data['nama_guru'];
                    $_SESSION['mapel']     = (string) ($data['mata_pelajaran'] ?? 'Mata Pelajaran');
                    $_SESSION['role']      = $role;
                    $_SESSION['session_version'] = (int) ($data['session_version'] ?? 0);

                    header('Location: guru.php?panel=' . rawurlencode($role));
                    exit;
                }
            }
        } else {
            catat_percobaan($conn, $username, false);
            $errorLogin = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | D-SPORT LIB</title>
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

        <h1>Login D-SPORT LIB</h1>

        <?php if ($errorLogin !== ''): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($errorLogin, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field(); ?>

            <div class="input-group">

            <i class="fa-solid fa-user"></i>

            <input
            type="text"
            name="username"
            value="<?= htmlspecialchars($usernameIsi, ENT_QUOTES, 'UTF-8'); ?>"
            placeholder="Username"
            autocomplete="username"
            required>

            </div>

            <div class="input-group password-group">

            <i class="fa-solid fa-lock"></i>

            <input
            type="password"
            name="password"
            id="password"
            placeholder="Password"
            autocomplete="current-password"
            required>

            <button type="button" class="toggle-password" data-target="password" aria-label="Tampilkan password" aria-pressed="false">
                <i class="fa-regular fa-eye"></i>
            </button>

            </div>

            <button type="submit" name="login">
                <i class="fa-solid fa-right-to-bracket"></i>
                Masuk
            </button>

            <p class="register-text">
                Belum memiliki akun?
                <a href="../guru/registrasi.php">Daftar Guru</a>
            </p>

            <p class="register-text">
                <a href="../guru/lupa_password.php">Lupa password?</a>
            </p>

        </form>

    </div>

</div>

<script src="../js/password-toggle.js"></script>

</body>
</html>

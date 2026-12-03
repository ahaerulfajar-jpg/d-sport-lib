<?php
/*
|--------------------------------------------------------------------------
| LUPA PASSWORD
|--------------------------------------------------------------------------
| Mengajukan permintaan reset password ke admin.
| Tidak mengirim email: admin membuat tautan reset sekali pakai.
| Respons selalu generik agar tidak bisa dipakai menebak akun.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

mulai_sesi(DSPORT_SESSION_LOGIN);

$error = '';
$pesan = '';
$usernameIsi = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajukan_reset'])) {

    csrf_wajib('lupa_password.php', DSPORT_SESSION_LOGIN);

    $username    = trim((string) ($_POST['username'] ?? ''));
    $email       = email_normal((string) ($_POST['email'] ?? ''));
    $usernameIsi = $username;

    if ($username === '' || $email === '') {
        $error = 'Username dan email wajib diisi.';
    } else {
        $ip = ip_pengunjung();

        // Batasi maksimal 3 permintaan per IP dalam 15 menit.
        $stmtBatas = mysqli_prepare(
            $conn,
            "SELECT COUNT(*) AS total
             FROM password_reset
             WHERE requested_ip = ?
               AND created_at >= (NOW() - INTERVAL 15 MINUTE)"
        );
        mysqli_stmt_bind_param($stmtBatas, 's', $ip);
        mysqli_stmt_execute($stmtBatas);
        $batas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtBatas)) ?: [];
        mysqli_stmt_close($stmtBatas);

        if ((int) ($batas['total'] ?? 0) < 3) {

            // Cocokkan username + email pada akun yang aktif.
            $stmtAkun = mysqli_prepare(
                $conn,
                "SELECT id_guru
                 FROM guru
                 WHERE username = ?
                   AND status = 'aktif'
                   AND email IS NOT NULL
                   AND LOWER(TRIM(email)) = ?
                 LIMIT 1"
            );
            mysqli_stmt_bind_param($stmtAkun, 'ss', $username, $email);
            mysqli_stmt_execute($stmtAkun);
            $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAkun));
            mysqli_stmt_close($stmtAkun);

            if ($akun) {
                $idGuru = (int) $akun['id_guru'];

                // Jangan membuat permintaan ganda dalam 15 menit.
                $stmtGanda = mysqli_prepare(
                    $conn,
                    "SELECT id_reset
                     FROM password_reset
                     WHERE id_guru = ?
                       AND status IN ('pending', 'siap')
                       AND created_at >= (NOW() - INTERVAL 15 MINUTE)
                     LIMIT 1"
                );
                mysqli_stmt_bind_param($stmtGanda, 'i', $idGuru);
                mysqli_stmt_execute($stmtGanda);
                $sudahAda = mysqli_num_rows(mysqli_stmt_get_result($stmtGanda)) > 0;
                mysqli_stmt_close($stmtGanda);

                if (!$sudahAda) {
                    $stmtInsert = mysqli_prepare(
                        $conn,
                        "INSERT INTO password_reset (id_guru, status, requested_ip)
                         VALUES (?, 'pending', ?)"
                    );
                    mysqli_stmt_bind_param($stmtInsert, 'is', $idGuru, $ip);
                    mysqli_stmt_execute($stmtInsert);
                    mysqli_stmt_close($stmtInsert);

                    catat_aktivitas(
                        $conn,
                        'minta_reset_password',
                        'akun',
                        $idGuru,
                        $username,
                        'Guru mengajukan permintaan reset password.'
                    );
                }
            }
        }

        // Selalu pesan yang sama, baik akun ditemukan maupun tidak.
        $pesan = 'Permintaan sudah dicatat. Hubungi admin sekolah untuk mendapatkan tautan reset password.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Password | D-SPORT LIB</title>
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

        <h1>Lupa Password</h1>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?= csrf_field(DSPORT_SESSION_LOGIN); ?>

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

            <div class="input-group">
                <i class="fa-solid fa-at"></i>
                <input
                    type="email"
                    name="email"
                    placeholder="Email terdaftar"
                    autocomplete="email"
                    required>
            </div>

            <button type="submit" name="ajukan_reset">
                <i class="fa-solid fa-paper-plane"></i>
                Ajukan Reset
            </button>

            <p class="register-text">
                Ingat password?
                <a href="../guru/login.php">Masuk</a>
            </p>
        </form>

    </div>
</div>

</body>
</html>

<?php

require_once "../config/database.php";
require_once "../config/helpers.php";

mulai_sesi('DSPORT_LOGIN');

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['daftar'])) {

    csrf_wajib('registrasi.php');

    $nama = trim($_POST['nama_guru'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $mapel = trim($_POST['mata_pelajaran'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';

    if (
        $nama === '' ||
        $email === '' ||
        $username === '' ||
        $mapel === '' ||
        $password === '' ||
        $konfirmasi_password === ''
    ) {
        $error = "Semua field wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif ($password !== $konfirmasi_password) {
        $error = "Konfirmasi password tidak sama dengan password.";
    } elseif (strlen($password) < PASSWORD_MIN_PANJANG) {
        $error = "Password minimal " . PASSWORD_MIN_PANJANG . " karakter.";
    } else {

        $email = email_normal($email);

        // Cek username
        $stmtCek = mysqli_prepare(
            $conn,
            "SELECT id_guru FROM guru WHERE username = ? LIMIT 1"
        );

        mysqli_stmt_bind_param($stmtCek, "s", $username);
        mysqli_stmt_execute($stmtCek);
        $hasilCek = mysqli_stmt_get_result($stmtCek);

        if (mysqli_num_rows($hasilCek) > 0) {
            $error = "Username sudah digunakan.";
        } else {

            // Cek email unik (tanpa membedakan huruf besar/kecil)
            $stmtCekEmail = mysqli_prepare(
                $conn,
                "SELECT id_guru FROM guru
                 WHERE email IS NOT NULL AND LOWER(TRIM(email)) = ?
                 LIMIT 1"
            );
            mysqli_stmt_bind_param($stmtCekEmail, "s", $email);
            mysqli_stmt_execute($stmtCekEmail);
            $hasilCekEmail = mysqli_stmt_get_result($stmtCekEmail);
            $emailDipakai = mysqli_num_rows($hasilCekEmail) > 0;
            mysqli_stmt_close($stmtCekEmail);

            if ($emailDipakai) {
                $error = "Email sudah digunakan akun lain.";
            } else {

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = mysqli_prepare(
                    $conn,
                    "INSERT INTO guru
                    (nama_guru, email, username, mata_pelajaran, password)
                    VALUES (?, ?, ?, ?, ?)"
                );

                mysqli_stmt_bind_param(
                    $stmt,
                    "sssss",
                    $nama,
                    $email,
                    $username,
                    $mapel,
                    $passwordHash
                );

                if (mysqli_stmt_execute($stmt)) {
                    $success = "Pendaftaran berhasil! Akun Anda menunggu persetujuan admin sebelum bisa digunakan.";
                } else {
                    $error = "Registrasi gagal karena gangguan pada server. Silakan coba lagi.";
                }

                mysqli_stmt_close($stmt);
            }
        }

        mysqli_stmt_close($stmtCek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Guru | D-SPORT LIB</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../guru/style/auth.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>

<div class="auth-container">

    <div class="auth-card register-card">

        <div class="logo register-logo">
            <div class="logo-icon">
                <i class="fa-solid fa-volleyball"></i>
            </div>

            <h2>D-SPORT LIB</h2>
        </div>

        <h1>Registrasi Guru</h1>

        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-circle-check"></i>
                <?= htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="register-form">

            <?= csrf_field(); ?>

            <div class="form-columns">

                <!-- KIRI: 3 INPUT -->
                <div class="form-column">

                    <div class="input-group">
                        <i class="fa-solid fa-user-tie"></i>
                        <input
                            type="text"
                            name="nama_guru"
                            value="<?= htmlspecialchars($_POST['nama_guru'] ?? ''); ?>"
                            placeholder="Nama Lengkap Guru"
                            required>
                    </div>

                    <div class="input-group">
                        <i class="fa-solid fa-at"></i>
                        <input
                            type="email"
                            name="email"
                            value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>"
                            placeholder="Email Guru"
                            required>
                    </div>

                    <div class="input-group">
                        <i class="fa-solid fa-id-card"></i>
                        <input
                            type="text"
                            name="username"
                            value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>"
                            placeholder="Username"
                            required>
                    </div>

                </div>

                <!-- KANAN: 3 INPUT -->
                <div class="form-column">

                    <div class="input-group">
                        <i class="fa-solid fa-book"></i>
                        <input
                            type="text"
                            name="mata_pelajaran"
                            value="<?= htmlspecialchars($_POST['mata_pelajaran'] ?? ''); ?>"
                            placeholder="Mata Pelajaran"
                            required>
                    </div>

                    <div class="input-group password-group">
                        <i class="fa-solid fa-lock"></i>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            placeholder="Password"
                            minlength="8"
                            required>
                        <button type="button" class="toggle-password" data-target="password" aria-label="Tampilkan password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>

                    <div class="input-group password-group">
                        <i class="fa-solid fa-shield-halved"></i>
                        <input
                            type="password"
                            name="konfirmasi_password"
                            id="konfirmasi_password"
                            placeholder="Konfirmasi Password"
                            minlength="8"
                            required>
                        <button type="button" class="toggle-password" data-target="konfirmasi_password" aria-label="Tampilkan konfirmasi password">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>

                </div>

            </div>

            <button type="submit" name="daftar" class="submit-btn">
                <i class="fa-solid fa-user-plus"></i>
                Daftar
            </button>

            <p class="register-text">
                Sudah memiliki akun?
                <a href="../guru/login.php">Masuk Lagi</a>
            </p>

        </form>

    </div>

</div>

  <script src="../js/password-toggle.js"></script>

</body>
</html>

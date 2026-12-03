<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
$id_guru = (int) $_SESSION['id_guru'];
$nama_guru = $_SESSION['nama_guru'] ?? 'Guru';
$mapel = $_SESSION['mapel'] ?? 'Mata Pelajaran';

// Data profil terbaru dari database
$stmtProfil = mysqli_prepare($conn, "SELECT * FROM guru WHERE id_guru = ? LIMIT 1");
mysqli_stmt_bind_param($stmtProfil, "i", $id_guru);
mysqli_stmt_execute($stmtProfil);
$hasilProfil = mysqli_stmt_get_result($stmtProfil);
$profil = mysqli_fetch_assoc($hasilProfil);
mysqli_stmt_close($stmtProfil);

if (!$profil) {
    header('Location: ' . panel_url('logout.php'));
    exit;
}

$errorProfil = '';
$errorPass = '';
$posted = [];

// ---------- SIMPAN PERUBAHAN PROFIL ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['simpan_profil'])) {

    csrf_wajib('pengaturan.php');

    $posted['nama_guru']        = trim($_POST['nama_guru'] ?? '');
    $posted['email']            = trim($_POST['email'] ?? '');
    $posted['username']         = trim($_POST['username'] ?? '');
    $posted['mata_pelajaran']   = trim($_POST['mata_pelajaran'] ?? '');

    if (
        $posted['nama_guru'] === '' ||
        $posted['username'] === '' ||
        $posted['mata_pelajaran'] === ''
    ) {
        $errorProfil = "Nama, username, dan mata pelajaran wajib diisi.";
    } elseif ($posted['email'] !== '' && !filter_var($posted['email'], FILTER_VALIDATE_EMAIL)) {
        $errorProfil = "Format email tidak valid.";
    } else {

        $posted['email'] = $posted['email'] === '' ? '' : email_normal($posted['email']);

        // Cek username unik (tidak dipakai guru lain)
        $stmtCek = mysqli_prepare(
            $conn,
            "SELECT id_guru FROM guru WHERE username = ? AND id_guru <> ? LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtCek, "si", $posted['username'], $id_guru);
        mysqli_stmt_execute($stmtCek);
        $hasilCek = mysqli_stmt_get_result($stmtCek);

        if (mysqli_num_rows($hasilCek) > 0) {
            $errorProfil = "Username sudah digunakan guru lain.";
        } else {

            // Cek email unik (tanpa membedakan huruf besar/kecil)
            $emailDipakai = false;
            if ($posted['email'] !== '') {
                $stmtCekEmail = mysqli_prepare(
                    $conn,
                    "SELECT id_guru FROM guru
                     WHERE email IS NOT NULL
                       AND LOWER(TRIM(email)) = ?
                       AND id_guru <> ?
                     LIMIT 1"
                );
                mysqli_stmt_bind_param($stmtCekEmail, "si", $posted['email'], $id_guru);
                mysqli_stmt_execute($stmtCekEmail);
                $hasilCekEmail = mysqli_stmt_get_result($stmtCekEmail);
                $emailDipakai = mysqli_num_rows($hasilCekEmail) > 0;
                mysqli_stmt_close($stmtCekEmail);
            }

            if ($emailDipakai) {
                $errorProfil = "Email sudah digunakan akun lain.";
            } else {

                $stmtUpdate = mysqli_prepare(
                    $conn,
                    "UPDATE guru
                     SET nama_guru = ?, email = ?, username = ?, mata_pelajaran = ?
                     WHERE id_guru = ?"
                );
                mysqli_stmt_bind_param(
                    $stmtUpdate,
                    "ssssi",
                    $posted['nama_guru'],
                    $posted['email'],
                    $posted['username'],
                    $posted['mata_pelajaran'],
                    $id_guru
                );
                mysqli_stmt_execute($stmtUpdate);
                mysqli_stmt_close($stmtUpdate);

                // Perbarui data sesi agar tampil di header
                $_SESSION['nama_guru'] = $posted['nama_guru'];
                $_SESSION['mapel'] = $posted['mata_pelajaran'];

                panel_redirect('pengaturan.php', ['sukses' => 'profil']);
            }
        }
        mysqli_stmt_close($stmtCek);
    }
}

// ---------- GANTI KATA SANDI ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['ganti_password'])) {

    csrf_wajib('pengaturan.php');

    $passwordLama = $_POST['password_lama'] ?? '';
    $passwordBaru = $_POST['password_baru'] ?? '';
    $konfirmasi   = $_POST['konfirmasi_password'] ?? '';

    $hashLama = $profil['password'] ?? '';

    if (!password_verify($passwordLama, $hashLama)) {
        $errorPass = "Password lama tidak sesuai.";
    } elseif ($passwordBaru === '' || $konfirmasi === '') {
        $errorPass = "Semua field password wajib diisi.";
    } elseif (strlen($passwordBaru) < PASSWORD_MIN_PANJANG) {
        $errorPass = "Password baru minimal " . PASSWORD_MIN_PANJANG . " karakter.";
    } elseif ($passwordBaru !== $konfirmasi) {
        $errorPass = "Konfirmasi password tidak sama dengan password baru.";
    } elseif (password_verify($passwordBaru, $hashLama)) {
        $errorPass = "Password baru harus berbeda dari password lama.";
    } else {

        $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);

        $stmtPass = mysqli_prepare(
            $conn,
            "UPDATE guru
             SET password = ?, session_version = session_version + 1
             WHERE id_guru = ?"
        );
        mysqli_stmt_bind_param($stmtPass, "si", $hashBaru, $id_guru);
        mysqli_stmt_execute($stmtPass);
        mysqli_stmt_close($stmtPass);

        // Sesi saat ini tetap aktif; perangkat lain otomatis keluar.
        $stmtVersi = mysqli_prepare($conn, "SELECT session_version FROM guru WHERE id_guru = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtVersi, "i", $id_guru);
        mysqli_stmt_execute($stmtVersi);
        $rowVersi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtVersi)) ?: [];
        mysqli_stmt_close($stmtVersi);
        $_SESSION['session_version'] = (int) ($rowVersi['session_version'] ?? 0);

        panel_redirect('pengaturan.php', ['sukses' => 'password']);
    }
}

// ---------- Pesan setelah redirect (PRG) ----------
$pesanSukses = '';
$sukses = $_GET['sukses'] ?? '';
if ($sukses === 'profil') {
    $pesanSukses = "Profil berhasil diperbarui.";
} elseif ($sukses === 'password') {
    $pesanSukses = "Kata sandi berhasil diganti.";
}

// Nilai field (nilai POST saat gagal, atau nilai DB)
$valNama = $posted['nama_guru'] ?? ($profil['nama_guru'] ?? '');
$valEmail = $posted['email'] ?? ($profil['email'] ?? '');
$valUsername = $posted['username'] ?? ($profil['username'] ?? '');
$valMapel = $posted['mata_pelajaran'] ?? ($profil['mata_pelajaran'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Pengaturan | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../guru/style/guru.css">
    <link rel="stylesheet" href="../guru/style/akun.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>
<div class="layout">

    <?php
    $menuAktif = 'pengaturan';
    require __DIR__ . '/layout/sidebar.php';
    ?>

        <section class="content">

            <div class="akun-hero">
                <div class="akun-hero-icon"><i class="fa-solid fa-gear"></i></div>

                <div class="akun-hero-info">
                    <span>PENGATURAN AKUN</span>
                    <h1>Kelola Informasi &amp; Keamanan</h1>
                    <div class="akun-meta">
                        <span class="akun-badge">
                            <i class="fa-solid fa-user"></i>
                            <?= htmlspecialchars($nama_guru); ?>
                        </span>
                        <span class="akun-badge">
                            <i class="fa-solid fa-shield-halved"></i>
                            Kata sandi dienkripsi aman
                        </span>
                    </div>
                </div>

                <div class="akun-hero-actions">
                    <a href="<?= htmlspecialchars(panel_url('profil.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-hero">
                        <i class="fa-solid fa-user"></i> Lihat Profil
                    </a>
                </div>
            </div>

            <?php if ($pesanSukses !== ''): ?>
                <div class="alert alert-success" style="margin-top:20px;">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= htmlspecialchars($pesanSukses); ?>
                </div>
            <?php endif; ?>

            <div class="akun-grid">

                <div class="akun-card">
                    <div class="akun-card-header">
                        <div class="ic"><i class="fa-solid fa-id-card"></i></div>
                        <div>
                            <h3>Informasi Akun</h3>
                        </div>
                    </div>

                    <?php if ($errorProfil !== ''): ?>
                        <div class="alert alert-error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <?= htmlspecialchars($errorProfil); ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= htmlspecialchars(panel_url('pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>" class="akun-form">
                        <?= csrf_field(); ?>
                        <div class="field">
                            <label for="nama_guru">Nama Lengkap</label>
                            <input type="text" id="nama_guru" name="nama_guru" maxlength="100"
                                   value="<?= htmlspecialchars($valNama); ?>" required>
                        </div>

                        <div class="field">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" maxlength="50"
                                   value="<?= htmlspecialchars($valUsername); ?>" required>
                        </div>

                        <div class="field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" maxlength="100"
                                   value="<?= htmlspecialchars($valEmail); ?>">
                        </div>

                        <div class="field">
                            <label for="mata_pelajaran">Mata Pelajaran</label>
                            <input type="text" id="mata_pelajaran" name="mata_pelajaran" maxlength="100"
                                   value="<?= htmlspecialchars($valMapel); ?>" required>
                        </div>

                        <button type="submit" name="simpan_profil" class="btn btn-primary btn-full">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan
                        </button>

                        <p class="akun-note">
                            <i class="fa-solid fa-circle-info"></i>
                            Username bersifat unik dan digunakan untuk login.
                        </p>
                    </form>
                </div>

                <div class="akun-card">
                    <div class="akun-card-header">
                        <div class="ic green"><i class="fa-solid fa-shield-halved"></i></div>
                        <div>
                            <h3>Ganti Kata Sandi</h3>
                        </div>
                    </div>

                    <?php if ($errorPass !== ''): ?>
                        <div class="alert alert-error">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <?= htmlspecialchars($errorPass); ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" action="<?= htmlspecialchars(panel_url('pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>" class="akun-form">
                        <?= csrf_field(); ?>
                        <div class="field">
                            <label for="password_lama">Password Lama</label>
                            <div class="password-field">
                                <input type="password" id="password_lama" name="password_lama" maxlength="255" required>
                                <button type="button" class="toggle-password" data-target="password_lama" aria-label="Tampilkan password" aria-pressed="false">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="field">
                            <label for="password_baru">Password Baru</label>
                            <div class="password-field">
                                <input type="password" id="password_baru" name="password_baru" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" required>
                                <button type="button" class="toggle-password" data-target="password_baru" aria-label="Tampilkan password" aria-pressed="false">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="field">
                            <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                            <div class="password-field">
                                <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" required>
                                <button type="button" class="toggle-password" data-target="konfirmasi_password" aria-label="Tampilkan password" aria-pressed="false">
                                    <i class="fa-regular fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <button type="submit" name="ganti_password" class="btn btn-primary btn-full">
                            <i class="fa-solid fa-key"></i> Ganti Kata Sandi
                        </button>

                        <p class="akun-note">
                            <i class="fa-solid fa-circle-info"></i>
                            Minimal <?= PASSWORD_MIN_PANJANG; ?> karakter. Gunakan kombinasi huruf dan angka agar lebih aman.
                        </p>
                    </form>
                </div>

            </div>

        </section>
    </main>

</div>

<script src="../js/password-toggle.js"></script>

</body>
</html>
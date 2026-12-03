<?php
/*
|--------------------------------------------------------------------------
| PENGATURAN AKUN ADMIN
|--------------------------------------------------------------------------
| Admin dapat mengubah username dan password akunnya sendiri.
| Halaman ini memakai session DSPORT_ADMIN melalui guard_admin.php.
| Tidak mengubah atau memengaruhi session Guru.
*/
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

$idAdmin = (int) $idGuruAdmin;
$errorUsername = '';
$errorPassword = '';
$postedUsername = '';

$stmtAkun = mysqli_prepare(
    $conn,
    "SELECT id_guru, nama_guru, username, password
     FROM guru
     WHERE id_guru = ? AND role = 'admin' AND status = 'aktif'
     LIMIT 1"
);
if (!$stmtAkun) {
    pesan_henti('Data akun Admin tidak dapat dibaca.', 500, 'admin_pengaturan: prepare akun gagal.');
}
mysqli_stmt_bind_param($stmtAkun, 'i', $idAdmin);
mysqli_stmt_execute($stmtAkun);
$akunAdminLengkap = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAkun));
mysqli_stmt_close($stmtAkun);

if (!$akunAdminLengkap) {
    pesan_henti('Akun Admin tidak ditemukan atau tidak aktif.', 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib('admin_pengaturan.php', DSPORT_SESSION_ADMIN);

    $aksi = (string) ($_POST['aksi'] ?? '');
    $passwordSaatIni = (string) ($_POST['password_saat_ini'] ?? '');
    $hashSaatIni = (string) ($akunAdminLengkap['password'] ?? '');

    if (!password_verify($passwordSaatIni, $hashSaatIni)) {
        if ($aksi === 'ubah_username') {
            $errorUsername = 'Password saat ini tidak sesuai. Username tidak diubah.';
            $postedUsername = trim((string) ($_POST['username_baru'] ?? ''));
        } elseif ($aksi === 'ubah_password') {
            $errorPassword = 'Password saat ini tidak sesuai. Password tidak diubah.';
        }
    } elseif ($aksi === 'ubah_username') {
        $postedUsername = trim((string) ($_POST['username_baru'] ?? ''));

        if ($postedUsername === '') {
            $errorUsername = 'Username baru wajib diisi.';
        } elseif (mb_strlen($postedUsername) > 50) {
            $errorUsername = 'Username maksimal 50 karakter.';
        } elseif ($postedUsername === (string) $akunAdminLengkap['username']) {
            $errorUsername = 'Username baru sama dengan username saat ini.';
        } else {
            $stmtCek = mysqli_prepare(
                $conn,
                'SELECT id_guru FROM guru WHERE username = ? AND id_guru <> ? LIMIT 1'
            );
            if (!$stmtCek) {
                $errorUsername = 'Sistem belum dapat memeriksa ketersediaan username.';
            } else {
                mysqli_stmt_bind_param($stmtCek, 'si', $postedUsername, $idAdmin);
                mysqli_stmt_execute($stmtCek);
                $usernameDipakai = mysqli_num_rows(mysqli_stmt_get_result($stmtCek)) > 0;
                mysqli_stmt_close($stmtCek);

                if ($usernameDipakai) {
                    $errorUsername = 'Username sudah digunakan akun lain. Silakan pilih username berbeda.';
                } else {
                    $stmtUpdate = mysqli_prepare(
                        $conn,
                        "UPDATE guru SET username = ? WHERE id_guru = ? AND role = 'admin' AND status = 'aktif'"
                    );
                    if (!$stmtUpdate) {
                        $errorUsername = 'Username belum dapat diperbarui. Silakan coba kembali.';
                    } else {
                        mysqli_stmt_bind_param($stmtUpdate, 'si', $postedUsername, $idAdmin);
                        $berhasil = mysqli_stmt_execute($stmtUpdate);
                        mysqli_stmt_close($stmtUpdate);

                        if ($berhasil) {
                            catat_aktivitas(
                                $conn,
                                'ubah_username_admin',
                                'akun',
                                $idAdmin,
                                $postedUsername,
                                'Admin mengubah username akun sendiri.'
                            );
                            panel_redirect('admin_pengaturan.php', ['sukses' => 'username']);
                        }
                        $errorUsername = 'Username belum dapat diperbarui. Silakan coba kembali.';
                    }
                }
            }
        }
    } elseif ($aksi === 'ubah_password') {
        $passwordBaru = (string) ($_POST['password_baru'] ?? '');
        $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');

        if ($passwordBaru === '' || $konfirmasi === '') {
            $errorPassword = 'Semua kolom password wajib diisi.';
        } elseif (strlen($passwordBaru) < PASSWORD_MIN_PANJANG) {
            $errorPassword = 'Password baru minimal ' . PASSWORD_MIN_PANJANG . ' karakter.';
        } elseif (!hash_equals($passwordBaru, $konfirmasi)) {
            $errorPassword = 'Konfirmasi password tidak sama dengan password baru.';
        } elseif (password_verify($passwordBaru, $hashSaatIni)) {
            $errorPassword = 'Password baru harus berbeda dari password saat ini.';
        } else {
            $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
            $stmtUpdate = mysqli_prepare(
                $conn,
                "UPDATE guru
                 SET password = ?, session_version = session_version + 1
                 WHERE id_guru = ? AND role = 'admin' AND status = 'aktif'"
            );

            if (!$stmtUpdate) {
                $errorPassword = 'Password belum dapat diperbarui. Silakan coba kembali.';
            } else {
                mysqli_stmt_bind_param($stmtUpdate, 'si', $hashBaru, $idAdmin);
                $berhasil = mysqli_stmt_execute($stmtUpdate);
                mysqli_stmt_close($stmtUpdate);

                if ($berhasil) {
                    // Rotasi ID hanya untuk session Admin yang sedang aktif.
                    // Cookie/session Guru tidak disentuh.
                    session_regenerate_id(true);

                    // Sesi ini tetap aktif; perangkat lain otomatis keluar.
                    $stmtVersi = mysqli_prepare($conn, "SELECT session_version FROM guru WHERE id_guru = ? LIMIT 1");
                    mysqli_stmt_bind_param($stmtVersi, 'i', $idAdmin);
                    mysqli_stmt_execute($stmtVersi);
                    $rowVersi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtVersi)) ?: [];
                    mysqli_stmt_close($stmtVersi);
                    $_SESSION['session_version'] = (int) ($rowVersi['session_version'] ?? 0);

                    catat_aktivitas(
                        $conn,
                        'ubah_password_admin',
                        'akun',
                        $idAdmin,
                        (string) $akunAdminLengkap['nama_guru'],
                        'Admin mengubah password akun sendiri.'
                    );
                    panel_redirect('admin_pengaturan.php', ['sukses' => 'password']);
                }
                $errorPassword = 'Password belum dapat diperbarui. Silakan coba kembali.';
            }
        }
    } else {
        panel_redirect('admin_pengaturan.php');
    }
}

// Muat ulang username agar halaman menampilkan data terbaru.
$stmtRefresh = mysqli_prepare($conn, 'SELECT username FROM guru WHERE id_guru = ? LIMIT 1');
mysqli_stmt_bind_param($stmtRefresh, 'i', $idAdmin);
mysqli_stmt_execute($stmtRefresh);
$rowRefresh = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtRefresh)) ?: [];
mysqli_stmt_close($stmtRefresh);
$usernameSaatIni = (string) ($rowRefresh['username'] ?? $akunAdminLengkap['username']);
$namaAdmin = (string) ($akunAdminLengkap['nama_guru'] ?? 'Administrator');

$pesanSukses = '';
if (($_GET['sukses'] ?? '') === 'username') {
    $pesanSukses = 'Username Admin berhasil diperbarui.';
} elseif (($_GET['sukses'] ?? '') === 'password') {
    $pesanSukses = 'Password Admin berhasil diperbarui. Session Admin tetap aktif.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Pengaturan Akun Admin | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/guru.css">
    <link rel="stylesheet" href="style/akun.css">
    <link rel="stylesheet" href="style/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<div class="layout">
    <?php
    $menuAktif = 'pengaturan-admin';
    require __DIR__ . '/layout/sidebar.php';
    ?>

    <section class="content">
        <div class="akun-hero">
            <div class="akun-hero-icon"><i class="fa-solid fa-user-shield"></i></div>
            <div class="akun-hero-info">
                <span>ADMIN • PENGATURAN AKUN</span>
                <h1>Pengaturan Akun Admin</h1>
                <div class="akun-meta">
                    <span class="akun-badge"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($namaAdmin, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="akun-badge"><i class="fa-solid fa-shield-halved"></i> Verifikasi password diperlukan</span>
                </div>
            </div>
        </div>

        <?php if ($pesanSukses !== ''): ?>
            <div class="admin-alert admin-alert-success" style="margin-top:20px;">
                <i class="fa-solid fa-circle-check"></i>
                <div><b>Berhasil</b><span><?= htmlspecialchars($pesanSukses, ENT_QUOTES, 'UTF-8'); ?></span></div>
            </div>
        <?php endif; ?>

        <div class="akun-grid">
            <div class="akun-card">
                <div class="akun-card-header">
                    <div class="ic"><i class="fa-solid fa-user-pen"></i></div>
                    <div>
                        <h3>Ubah Username Admin</h3>
                        <p>Username baru digunakan pada login berikutnya.</p>
                    </div>
                </div>

                <?php if ($errorUsername !== ''): ?>
                    <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($errorUsername, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form method="post" action="<?= htmlspecialchars(panel_url('admin_pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>" class="akun-form">
                    <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                    <input type="hidden" name="aksi" value="ubah_username">
                    <div class="field">
                        <label>Username saat ini</label>
                        <input type="text" value="<?= htmlspecialchars($usernameSaatIni, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                    </div>
                    <div class="field">
                        <label for="username_baru">Username baru</label>
                        <input type="text" id="username_baru" name="username_baru" maxlength="50" value="<?= htmlspecialchars($postedUsername !== '' ? $postedUsername : $usernameSaatIni, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="password_verifikasi_username">Password saat ini</label>
                        <input type="password" id="password_verifikasi_username" name="password_saat_ini" maxlength="255" autocomplete="current-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full"><i class="fa-solid fa-floppy-disk"></i> Simpan Username</button>
                </form>
            </div>

            <div class="akun-card">
                <div class="akun-card-header">
                    <div class="ic green"><i class="fa-solid fa-key"></i></div>
                    <div>
                        <h3>Ganti Password Admin</h3>
                        <p>Gunakan password baru yang tidak dipakai pada akun lain.</p>
                    </div>
                </div>

                <?php if ($errorPassword !== ''): ?>
                    <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($errorPassword, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form method="post" action="<?= htmlspecialchars(panel_url('admin_pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>" class="akun-form">
                    <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                    <input type="hidden" name="aksi" value="ubah_password">
                    <div class="field">
                        <label for="password_saat_ini">Password saat ini</label>
                        <input type="password" id="password_saat_ini" name="password_saat_ini" maxlength="255" autocomplete="current-password" required>
                    </div>
                    <div class="field">
                        <label for="password_baru">Password baru</label>
                        <input type="password" id="password_baru" name="password_baru" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" autocomplete="new-password" required>
                    </div>
                    <div class="field">
                        <label for="konfirmasi_password">Konfirmasi password baru</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-primary btn-full"><i class="fa-solid fa-shield-halved"></i> Ganti Password</button>
                    <p class="akun-note"><i class="fa-solid fa-circle-info"></i> Minimal <?= PASSWORD_MIN_PANJANG; ?> karakter. Password disimpan menggunakan password_hash().</p>
                </form>
            </div>
        </div>
    </section>
</div>
</body>
</html>

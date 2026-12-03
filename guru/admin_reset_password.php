<?php
/*
|--------------------------------------------------------------------------
| RESET PASSWORD GURU OLEH ADMIN
|--------------------------------------------------------------------------
| Admin dapat mengatur ulang password akun ber-role Guru.
| Password Admin saat ini diminta sebagai verifikasi tindakan.
| Tidak mengubah role, status, atau session Admin/Guru.
*/
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

/** Kirim respons JSON lalu hentikan request (dipakai oleh popup reset password). */
function reset_password_json(array $payload, int $status = 200): void
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$isAjax = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest'
    || stripos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

$idTarget = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($idTarget <= 0) {
    if ($isAjax) {
        reset_password_json(['ok' => false, 'error' => 'Akun Guru yang dipilih tidak valid.'], 400);
    }
    panel_redirect('admin_akun.php');
}

$stmtTarget = mysqli_prepare(
    $conn,
    "SELECT id_guru, nama_guru, username, status, role, password
     FROM guru
     WHERE id_guru = ? AND role = 'guru'
     LIMIT 1"
);
if (!$stmtTarget) {
    pesan_henti('Data akun Guru tidak dapat dibaca.', 500, 'admin_reset_password: prepare target gagal.');
}
mysqli_stmt_bind_param($stmtTarget, 'i', $idTarget);
mysqli_stmt_execute($stmtTarget);
$target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtTarget));
mysqli_stmt_close($stmtTarget);

if (!$target) {
    if ($isAjax) {
        reset_password_json(['ok' => false, 'error' => 'Akun Guru yang dipilih tidak ditemukan atau tidak dapat direset.'], 404);
    }
    panel_redirect('admin_akun.php', ['pesan' => 'reset-gagal']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isAjax) {
        if (!csrf_valid(DSPORT_SESSION_ADMIN)) {
            reset_password_json([
                'ok' => false,
                'error' => 'Halaman sudah terlalu lama dibuka. Muat ulang halaman lalu coba lagi.'
            ], 400);
        }
    } else {
        csrf_wajib('admin_reset_password.php?id=' . $idTarget, DSPORT_SESSION_ADMIN);
    }

    $passwordAdmin = (string) ($_POST['password_admin'] ?? '');
    $passwordBaru = (string) ($_POST['password_baru'] ?? '');
    $konfirmasi = (string) ($_POST['konfirmasi_password'] ?? '');

    $stmtAdmin = mysqli_prepare(
        $conn,
        "SELECT password FROM guru WHERE id_guru = ? AND role = 'admin' AND status = 'aktif' LIMIT 1"
    );
    mysqli_stmt_bind_param($stmtAdmin, 'i', $idGuruAdmin);
    mysqli_stmt_execute($stmtAdmin);
    $dataAdmin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAdmin)) ?: [];
    mysqli_stmt_close($stmtAdmin);
    $hashAdmin = (string) ($dataAdmin['password'] ?? '');

    if (!password_verify($passwordAdmin, $hashAdmin)) {
        $error = 'Password Admin saat ini tidak sesuai. Reset password Guru dibatalkan.';
    } elseif ($passwordBaru === '' || $konfirmasi === '') {
        $error = 'Semua kolom password baru wajib diisi.';
    } elseif (strlen($passwordBaru) < PASSWORD_MIN_PANJANG) {
        $error = 'Password baru minimal ' . PASSWORD_MIN_PANJANG . ' karakter.';
    } elseif (!hash_equals($passwordBaru, $konfirmasi)) {
        $error = 'Konfirmasi password tidak sama dengan password baru.';
    } elseif (password_verify($passwordBaru, (string) $target['password'])) {
        $error = 'Password baru harus berbeda dari password Guru saat ini.';
    } else {
        $hashBaru = password_hash($passwordBaru, PASSWORD_DEFAULT);
        $stmtUpdate = mysqli_prepare(
            $conn,
            "UPDATE guru
             SET password = ?, session_version = session_version + 1
             WHERE id_guru = ? AND role = 'guru'"
        );

        if (!$stmtUpdate) {
            $error = 'Password Guru belum dapat diperbarui. Silakan coba kembali.';
        } else {
            mysqli_stmt_bind_param($stmtUpdate, 'si', $hashBaru, $idTarget);
            $berhasil = mysqli_stmt_execute($stmtUpdate);
            mysqli_stmt_close($stmtUpdate);

            if ($berhasil) {
                catat_aktivitas(
                    $conn,
                    'reset_password_guru',
                    'guru',
                    $idTarget,
                    (string) $target['nama_guru'],
                    'Admin melakukan reset password akun Guru.'
                );
                if ($isAjax) {
                    reset_password_json([
                        'ok' => true,
                        'redirect' => panel_url('admin_akun.php', ['pesan' => 'password-reset'])
                    ]);
                }
                panel_redirect('admin_akun.php', ['pesan' => 'password-reset']);
            }
            $error = 'Password Guru belum dapat diperbarui. Silakan coba kembali.';
        }
    }

    if ($isAjax) {
        reset_password_json([
            'ok' => false,
            'error' => $error !== '' ? $error : 'Password Guru belum dapat diperbarui. Silakan coba kembali.'
        ]);
    }
}

$statusLabel = (string) ($target['status'] ?? '-');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Reset Password Guru | D-SPORT LIB</title>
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
    $menuAktif = 'akun';
    require __DIR__ . '/layout/sidebar.php';
    ?>

    <section class="content">
        <div class="akun-hero">
            <div class="akun-hero-icon"><i class="fa-solid fa-key"></i></div>
            <div class="akun-hero-info">
                <span>ADMIN • KELOLA AKUN GURU</span>
                <h1>Reset Password Guru</h1>
                <div class="akun-meta">
                    <span class="akun-badge"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($target['nama_guru'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="akun-badge"><i class="fa-solid fa-at"></i> @<?= htmlspecialchars($target['username'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="akun-badge"><i class="fa-solid fa-circle-info"></i> <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span>
                </div>
            </div>
            <div class="akun-hero-actions">
                <a href="<?= htmlspecialchars(panel_url('admin_akun.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-hero"><i class="fa-solid fa-arrow-left"></i> Kembali</a>
            </div>
        </div>

        <div class="akun-grid" style="grid-template-columns:minmax(0,680px);">
            <div class="akun-card">
                <div class="akun-card-header">
                    <div class="ic green"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <h3>Atur Ulang Password Akun Guru</h3>
                        <p>Verifikasi dengan password Admin sebelum menyimpan password baru.</p>
                    </div>
                </div>

                <?php if ($error !== ''): ?>
                    <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>

                <form method="post" action="<?= htmlspecialchars(panel_url('admin_reset_password.php', ['id' => $idTarget]), ENT_QUOTES, 'UTF-8'); ?>" class="akun-form">
                    <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                    <input type="hidden" name="id" value="<?= $idTarget; ?>">

                    <div class="field">
                        <label for="password_admin">Password Admin saat ini</label>
                        <input type="password" id="password_admin" name="password_admin" maxlength="255" autocomplete="current-password" required>
                    </div>
                    <div class="field">
                        <label for="password_baru">Password baru untuk Guru</label>
                        <input type="password" id="password_baru" name="password_baru" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" autocomplete="new-password" required>
                    </div>
                    <div class="field">
                        <label for="konfirmasi_password">Konfirmasi password baru</label>
                        <input type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" autocomplete="new-password" required>
                    </div>

                    <button type="submit" class="btn btn-primary btn-full"><i class="fa-solid fa-key"></i> Simpan Password Baru</button>
                    <p class="akun-note"><i class="fa-solid fa-circle-info"></i> Reset hanya mengubah password akun Guru. Role dan status akun tidak berubah. Password baru tidak ditampilkan kembali setelah disimpan.</p>
                </form>
            </div>
        </div>
    </section>
</div>
</body>
</html>

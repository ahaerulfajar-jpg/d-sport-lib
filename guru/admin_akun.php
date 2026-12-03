<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

/* =========================================================
   AKSI PERMINTAAN RESET PASSWORD
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_reset'])) {
    csrf_wajib('admin_akun.php', DSPORT_SESSION_ADMIN);

    $aksiReset = (string) ($_POST['aksi_reset'] ?? '');
    $idReset   = (int) ($_POST['id_reset'] ?? 0);

    if ($idReset > 0 && $aksiReset === 'buat_tautan_reset') {

        $stmtCek = mysqli_prepare(
            $conn,
            "SELECT pr.id_reset, g.nama_guru
             FROM password_reset pr
             JOIN guru g ON g.id_guru = pr.id_guru
             WHERE pr.id_reset = ?
               AND pr.status IN ('pending', 'siap')
             LIMIT 1"
        );
        mysqli_stmt_bind_param($stmtCek, 'i', $idReset);
        mysqli_stmt_execute($stmtCek);
        $permintaan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCek)) ?: null;
        mysqli_stmt_close($stmtCek);

        if ($permintaan) {
            $token     = bin2hex(random_bytes(32));
            $hashToken = hash('sha256', $token);

            // Kedaluwarsa dihitung oleh MySQL agar tidak terpengaruh zona waktu PHP.
            $stmtUpdate = mysqli_prepare(
                $conn,
                "UPDATE password_reset
                 SET token_hash = ?, status = 'siap',
                     expires_at = DATE_ADD(NOW(), INTERVAL 60 MINUTE),
                     used_at = NULL
                 WHERE id_reset = ?"
            );
            mysqli_stmt_bind_param($stmtUpdate, 'si', $hashToken, $idReset);
            mysqli_stmt_execute($stmtUpdate);
            mysqli_stmt_close($stmtUpdate);

            // Baca kembali waktu kedaluwarsa yang tersimpan di database.
            $stmtExp = mysqli_prepare(
                $conn,
                "SELECT expires_at FROM password_reset WHERE id_reset = ? LIMIT 1"
            );
            mysqli_stmt_bind_param($stmtExp, 'i', $idReset);
            mysqli_stmt_execute($stmtExp);
            $rowExp = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtExp)) ?: [];
            mysqli_stmt_close($stmtExp);
            $kedaluwarsaTampil = (string) ($rowExp['expires_at'] ?? '');

            catat_aktivitas(
                $conn,
                'buat_tautan_reset',
                'akun',
                $idReset,
                (string) $permintaan['nama_guru'],
                'Admin membuat tautan reset password.'
            );

            $skema = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                ? 'https' : 'http';
            $host  = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
            $base  = str_replace(' ', '%20', rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/'));

            $_SESSION['reset_link_flash'] = [
                'nama'    => (string) $permintaan['nama_guru'],
                'url'     => $skema . '://' . $host . $base . '/reset_password.php?token=' . urlencode($token),
                'expires' => $kedaluwarsaTampil !== ''
                    ? date('d/m/Y H:i', strtotime($kedaluwarsaTampil))
                    : '-',
            ];
        }

        panel_redirect('admin_akun.php', ['pesan' => 'tautan-reset']);
    }

    if ($idReset > 0 && $aksiReset === 'batalkan_reset') {
        $stmtBatal = mysqli_prepare(
            $conn,
            "UPDATE password_reset
             SET status = 'dibatalkan'
             WHERE id_reset = ? AND status IN ('pending', 'siap')"
        );
        mysqli_stmt_bind_param($stmtBatal, 'i', $idReset);
        mysqli_stmt_execute($stmtBatal);
        mysqli_stmt_close($stmtBatal);

        panel_redirect('admin_akun.php', ['pesan' => 'reset-dibatalkan']);
    }

    panel_redirect('admin_akun.php');
}

$pesanFlash = [
    'akun-disetujui' => ['Sukses', 'Akun guru telah disetujui dan bisa login sekarang.', 'success'],
    'akun-ditolak'   => ['Sukses', 'Akun guru telah ditolak.', 'success'],
    'role-berubah'   => ['Sukses', 'Peran akun berhasil diubah.', 'success'],
    'password-reset' => ['Sukses', 'Password akun Guru berhasil direset.', 'success'],
    'reset-gagal'    => ['Informasi', 'Akun Guru yang dipilih tidak ditemukan atau tidak dapat direset.', 'error'],
    'tautan-reset'   => ['Sukses', 'Tautan reset berhasil dibuat. Salin dan kirimkan ke guru.', 'success'],
    'reset-dibatalkan' => ['Sukses', 'Permintaan reset password dibatalkan.', 'success'],
][$_GET['pesan'] ?? ''] ?? null;

$dataGuru = mysqli_query(
    $conn,
    "SELECT
        g.*,
        (SELECT COUNT(*) FROM modul m WHERE m.id_guru = g.id_guru) AS jml_modul,
        (SELECT COUNT(*) FROM video v WHERE v.id_guru = g.id_guru) AS jml_video
     FROM guru g
     ORDER BY (g.status = 'pending') DESC, g.id_guru ASC"
);

$jumlahPending = 0;
$jumlahAktif   = 0;
$jumlahAdmin   = 0;
$semuaGuru = [];
foreach ($dataGuru as $g) {
    $semuaGuru[] = $g;
    if ($g['status'] === 'pending') {
        $jumlahPending++;
    }
    if ($g['status'] === 'aktif') {
        $jumlahAktif++;
    }
    if ($g['role'] === 'admin') {
        $jumlahAdmin++;
    }
}

/* =========================================================
   PERMINTAAN RESET PASSWORD
   ========================================================= */
$permintaanReset = [];
$qPermintaanReset = mysqli_query(
    $conn,
    "SELECT
        pr.id_reset,
        pr.id_guru,
        pr.status,
        pr.expires_at,
        pr.created_at,
        pr.requested_ip,
        g.nama_guru,
        g.username,
        g.email,
        g.role
     FROM password_reset pr
     JOIN guru g ON g.id_guru = pr.id_guru
     WHERE pr.status IN ('pending', 'siap')
     ORDER BY pr.created_at ASC"
);
if ($qPermintaanReset) {
    while ($row = mysqli_fetch_assoc($qPermintaanReset)) {
        $permintaanReset[] = $row;
    }
}
$jumlahPermintaanReset = count($permintaanReset);

// Tautan yang baru dibuat hanya ditampilkan sekali (flash session).
$flashTautanReset = $_SESSION['reset_link_flash'] ?? null;
unset($_SESSION['reset_link_flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Kelola Akun Guru | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/guru.css">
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
            <div class="admin-head">
                <div>
                    <span class="admin-eyebrow">ADMIN • KELOLA AKUN GURU</span>
                    <h1>Kelola Akun Guru</h1>
                </div>
                <div class="admin-head-stats">
                    <div class="ahs-item"><b><?= (int) $jumlahPending; ?></b><span>Menunggu</span></div>
                    <div class="ahs-item"><b><?= (int) $jumlahAktif; ?></b><span>Aktif</span></div>
                    <div class="ahs-item"><b><?= (int) $jumlahAdmin; ?></b><span>Admin</span></div>
                </div>
            </div>

            <?php if ($pesanFlash): ?>
                <div class="admin-alert admin-alert-<?= htmlspecialchars($pesanFlash[2]); ?>">
                    <i class="fa-solid fa-circle-check"></i>
                    <div>
                        <b><?= htmlspecialchars($pesanFlash[0]); ?></b>
                        <span><?= htmlspecialchars($pesanFlash[1]); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($flashTautanReset): ?>
                <div class="admin-card" style="margin-bottom:18px;">
                    <div class="admin-card-head">
                        <div>
                            <h2>Tautan Reset Siap Dibagikan</h2>
                            <p>Tautan ini hanya ditampilkan sekali. Berlaku sampai <?= htmlspecialchars((string) $flashTautanReset['expires']); ?>.</p>
                        </div>
                    </div>
                    <div class="admin-alert admin-alert-success" style="align-items:flex-start;">
                        <i class="fa-solid fa-link"></i>
                        <div style="min-width:0;flex:1;">
                            <b><?= htmlspecialchars((string) $flashTautanReset['nama']); ?></b>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:8px;">
                                <input type="text" readonly id="tautanResetBaru"
                                       value="<?= htmlspecialchars((string) $flashTautanReset['url']); ?>"
                                       style="flex:1;min-width:240px;padding:10px 12px;border:1px solid #dbe3f0;border-radius:8px;font-size:11px;background:#fff;">
                                <button type="button" class="admin-btn primary" id="salinTautanReset">
                                    <i class="fa-solid fa-copy"></i> Salin
                                </button>
                            </div>
                            <span style="display:block;margin-top:6px;font-size:11px;">
                                Jika tautan hilang, buat ulang dari daftar permintaan di bawah.
                            </span>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($jumlahPermintaanReset > 0): ?>
                <div class="admin-card" id="permintaan-reset" style="margin-bottom:18px;">
                    <div class="admin-card-head">
                        <div>
                            <h2>Permintaan Reset Password</h2>
                        </div>
                        <span><?= (int) $jumlahPermintaanReset; ?> permintaan</span>
                    </div>

                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>AKUN</th>
                                    <th>KONTAK</th>
                                    <th>DIAJUKAN</th>
                                    <th>STATUS</th>
                                    <th>AKSI</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($permintaanReset as $pr): ?>
                                <tr>
                                    <td>
                                        <div class="admin-guru">
                                            <div class="admin-avatar"><?= htmlspecialchars(strtoupper(mb_substr((string) $pr['nama_guru'], 0, 1))); ?></div>
                                            <div>
                                                <b><?= htmlspecialchars((string) $pr['nama_guru']); ?></b>
                                                <small>@<?= htmlspecialchars((string) $pr['username']); ?> &middot; <?= $pr['role'] === 'admin' ? 'Admin' : 'Guru'; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="admin-kontak">
                                        <?= htmlspecialchars((string) ($pr['email'] ?: '-')); ?><br>
                                        <small><?= htmlspecialchars((string) ($pr['requested_ip'] ?: '-')); ?></small>
                                    </td>
                                    <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $pr['created_at']))); ?></td>
                                    <td>
                                        <?php if ($pr['status'] === 'siap'): ?>
                                            <span class="admin-badge aktif">Tautan siap</span>
                                            <small>s.d. <?= htmlspecialchars(date('d/m/Y H:i', strtotime((string) $pr['expires_at']))); ?></small>
                                        <?php else: ?>
                                            <span class="admin-badge pending">Menunggu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="admin-actions">
                                            <form method="POST" action="<?= htmlspecialchars(panel_url('admin_akun.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;">
                                                <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                                                <input type="hidden" name="aksi_reset" value="buat_tautan_reset">
                                                <input type="hidden" name="id_reset" value="<?= (int) $pr['id_reset']; ?>">
                                                <button class="admin-btn primary" type="submit">
                                                    <i class="fa-solid fa-link"></i>
                                                    <?= $pr['status'] === 'siap' ? 'Buat Ulang' : 'Buat Tautan'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" action="<?= htmlspecialchars(panel_url('admin_akun.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:inline;">
                                                <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                                                <input type="hidden" name="aksi_reset" value="batalkan_reset">
                                                <input type="hidden" name="id_reset" value="<?= (int) $pr['id_reset']; ?>">
                                                <button class="admin-btn neutral" type="submit">
                                                    <i class="fa-solid fa-xmark"></i> Batalkan
                                                </button>
                                            </form>
                                            <?php if (($pr['role'] ?? '') === 'guru'): ?>
                                                <a class="admin-btn neutral"
                                                   href="<?= htmlspecialchars(panel_url('admin_reset_password.php', ['id' => (int) $pr['id_guru']]), ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="fa-solid fa-key"></i> Reset Manual
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

            <div class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2>Daftar Guru</h2>
                    </div>
                    <span>Total <?= count($semuaGuru); ?> akun</span>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>GURU</th>
                                <th>KONTAK</th>
                                <th>MATA PELAJARAN</th>
                                <th>KONTEN</th>
                                <th>PERAN</th>
                                <th>STATUS</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($semuaGuru as $g): ?>
                            <?php
                            $stKelas = $g['status'] === 'aktif' ? 'aktif' : ($g['status'] === 'pending' ? 'pending' : 'ditolak');
                            $stLabel = $g['status'] === 'aktif' ? 'Aktif' : ($g['status'] === 'pending' ? 'Menunggu' : 'Ditolak');
                            $roleKelas = $g['role'] === 'admin' ? 'role-admin' : 'role-guru';
                            $roleLabel = $g['role'] === 'admin' ? 'Admin' : 'Guru';
                            $iniSaya   = ((int) $g['id_guru'] === (int) $idGuruAdmin);
                            ?>
                            <tr>
                                <td>
                                    <div class="admin-guru">
                                        <div class="admin-avatar"><?= htmlspecialchars(strtoupper(mb_substr($g['nama_guru'], 0, 1))); ?></div>
                                        <div>
                                            <b><?= htmlspecialchars($g['nama_guru']); ?></b>
                                            <small>@<?= htmlspecialchars($g['username']); ?></small>
                                            <?php if ($iniSaya): ?><span class="admin-saya">Anda</span><?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="admin-kontak"><?= htmlspecialchars($g['email'] ?: '-'); ?></td>
                                <td><?= htmlspecialchars($g['mata_pelajaran'] ?: '-'); ?></td>
                                <td class="admin-konten">
                                    <span><i class="fa-solid fa-book"></i> <?= (int) $g['jml_modul']; ?></span>
                                    <span><i class="fa-solid fa-video"></i> <?= (int) $g['jml_video']; ?></span>
                                </td>
                                <td><span class="admin-badge <?= $roleKelas; ?>"><?= $roleLabel; ?></span></td>
                                <td><span class="admin-badge <?= $stKelas; ?>"><?= $stLabel; ?></span></td>
                                <td>
                                    <?php if (!$iniSaya): ?>
                                        <div class="admin-actions">
                                            <?php if ($g['status'] === 'pending'): ?>
                                                <form method="POST" action="<?= htmlspecialchars(panel_url('admin_aksi.php'), ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="aksi" value="setujui_akun">
                                                    <input type="hidden" name="id" value="<?= (int) $g['id_guru']; ?>">
                                                    <button class="admin-btn success" title="Setujui akun"><i class="fa-solid fa-check"></i> Setujui</button>
                                                </form>
                                                <form method="POST" action="<?= htmlspecialchars(panel_url('admin_aksi.php'), ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="aksi" value="tolak_akun">
                                                    <input type="hidden" name="id" value="<?= (int) $g['id_guru']; ?>">
                                                    <button class="admin-btn danger" title="Tolak pendaftaran"><i class="fa-solid fa-xmark"></i> Tolak</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" action="<?= htmlspecialchars(panel_url('admin_aksi.php'), ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="aksi" value="<?= $g['role'] === 'guru' ? 'jadikan_admin' : 'jadikan_guru'; ?>">
                                                    <input type="hidden" name="id" value="<?= (int) $g['id_guru']; ?>">
                                                    <button class="admin-btn neutral" title="<?= $g['role'] === 'guru' ? 'Jadikan admin' : 'Jadikan guru biasa'; ?>">
                                                        <i class="fa-solid fa-user-shield"></i>
                                                        <?= $g['role'] === 'guru' ? 'Jadikan Admin' : 'Jadikan Guru'; ?>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if ($g['role'] === 'guru'): ?>
                                                <a class="admin-btn neutral btn-reset-password" title="Reset password akun Guru"
                                                   href="<?= htmlspecialchars(panel_url('admin_reset_password.php', ['id' => (int) $g['id_guru']]), ENT_QUOTES, 'UTF-8'); ?>"
                                                   data-id="<?= (int) $g['id_guru']; ?>"
                                                   data-nama="<?= htmlspecialchars($g['nama_guru'], ENT_QUOTES, 'UTF-8'); ?>"
                                                   data-username="<?= htmlspecialchars($g['username'], ENT_QUOTES, 'UTF-8'); ?>"
                                                   data-action="<?= htmlspecialchars(panel_url('admin_reset_password.php', ['id' => (int) $g['id_guru']]), ENT_QUOTES, 'UTF-8'); ?>">
                                                    <i class="fa-solid fa-key"></i> Reset Password
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="admin-muted">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <div class="admin-modal-overlay" id="modalResetPassword" aria-hidden="true">
        <div class="admin-modal-card reset-password-card" role="dialog" aria-modal="true" aria-labelledby="modalResetTitle">
            <button class="admin-modal-close" type="button" data-close-reset aria-label="Tutup popup"><i class="fa-solid fa-xmark"></i></button>
            <div class="admin-modal-head">
                <div class="admin-modal-icon key"><i class="fa-solid fa-key"></i></div>
                <div>
                    <h3 id="modalResetTitle">Reset Password Guru</h3>
                    <p>Verifikasi dengan password Admin sebelum menyimpan password baru.</p>
                </div>
            </div>
            <div class="admin-modal-info">
                <div class="ami-row"><span>Nama Guru</span><b id="resetTargetNama">-</b></div>
                <div class="ami-row"><span>Username</span><b id="resetTargetUsername">-</b></div>
            </div>
            <form method="POST" action="" id="formResetPassword" class="admin-reset-form">
                <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                <input type="hidden" name="id" id="resetTargetId" value="">
                <div class="admin-modal-body">
                    <div class="admin-alert admin-alert-error" id="resetPasswordError" hidden>
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <div><span id="resetPasswordErrorText"></span></div>
                    </div>
                    <div class="admin-modal-field">
                        <label for="resetPasswordAdmin">Password Admin saat ini</label>
                        <div class="admin-password-field">
                            <input type="password" id="resetPasswordAdmin" name="password_admin" maxlength="255" autocomplete="current-password" required>
                            <button type="button" class="admin-password-toggle toggle-password" data-target="resetPasswordAdmin" aria-label="Tampilkan password" aria-pressed="false">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="admin-modal-field">
                        <label for="resetPasswordBaru">Password baru untuk Guru</label>
                        <div class="admin-password-field">
                            <input type="password" id="resetPasswordBaru" name="password_baru" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" autocomplete="new-password" required>
                            <button type="button" class="admin-password-toggle toggle-password" data-target="resetPasswordBaru" aria-label="Tampilkan password" aria-pressed="false">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="admin-modal-field">
                        <label for="resetPasswordKonfirmasi">Konfirmasi password baru</label>
                        <div class="admin-password-field">
                            <input type="password" id="resetPasswordKonfirmasi" name="konfirmasi_password" minlength="<?= PASSWORD_MIN_PANJANG; ?>" maxlength="255" autocomplete="new-password" required>
                            <button type="button" class="admin-password-toggle toggle-password" data-target="resetPasswordKonfirmasi" aria-label="Tampilkan password" aria-pressed="false">
                                <i class="fa-solid fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <p class="admin-reset-note"><i class="fa-solid fa-circle-info"></i> Reset hanya mengubah password akun Guru. Role dan status akun tidak berubah.</p>
                </div>
                <div class="admin-modal-actions">
                    <button class="admin-btn neutral" type="button" data-close-reset>Batal</button>
                    <button class="admin-btn primary" type="submit" id="btnResetPassword"><i class="fa-solid fa-key"></i> Simpan Password Baru</button>
                </div>
            </form>
        </div>
    </div>

    <script src="../js/password-toggle.js"></script>
    <script>
        (function () {
            const modal       = document.getElementById('modalResetPassword');
            if (!modal) return;

            const form        = document.getElementById('formResetPassword');
            const idInput     = document.getElementById('resetTargetId');
            const namaEl      = document.getElementById('resetTargetNama');
            const usernameEl  = document.getElementById('resetTargetUsername');
            const errorBox    = document.getElementById('resetPasswordError');
            const errorText   = document.getElementById('resetPasswordErrorText');
            const submitBtn   = document.getElementById('btnResetPassword');
            const submitLabel = submitBtn.innerHTML;
            let triggerAktif  = null;

            function tampilkanError(pesan) {
                errorText.textContent = pesan;
                errorBox.hidden = false;
            }

            function sembunyikanError() {
                errorBox.hidden = true;
                errorText.textContent = '';
            }

            function setLoading(aktif) {
                submitBtn.disabled = aktif;
                submitBtn.innerHTML = aktif
                    ? '<i class="fa-solid fa-circle-notch fa-spin"></i> Menyimpan...'
                    : submitLabel;
            }

            function resetVisibilitasPassword() {
                form.querySelectorAll('.admin-password-field input').forEach(function (input) {
                    input.type = 'password';
                });
                form.querySelectorAll('.toggle-password').forEach(function (btn) {
                    btn.setAttribute('aria-pressed', 'false');
                    btn.setAttribute('aria-label', 'Tampilkan password');
                    const icon = btn.querySelector('i');
                    if (icon) {
                        icon.classList.add('fa-eye');
                        icon.classList.remove('fa-eye-slash');
                    }
                });
            }

            function bukaModal(btn) {
                triggerAktif = btn;
                form.reset();
                resetVisibilitasPassword();
                sembunyikanError();
                setLoading(false);
                idInput.value = btn.dataset.id || '';
                namaEl.textContent = btn.dataset.nama || '-';
                usernameEl.textContent = btn.dataset.username ? '@' + btn.dataset.username : '-';
                form.action = btn.dataset.action || '';
                modal.classList.add('show');
                modal.setAttribute('aria-hidden', 'false');
                setTimeout(function () {
                    document.getElementById('resetPasswordAdmin').focus();
                }, 150);
            }

            function tutupModal() {
                if (!modal.classList.contains('show')) return;
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
                sembunyikanError();
                form.reset();
                resetVisibilitasPassword();
                if (triggerAktif) triggerAktif.focus();
            }

            document.querySelectorAll('.btn-reset-password').forEach(function (btn) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    bukaModal(btn);
                });
            });

            document.querySelectorAll('[data-close-reset]').forEach(function (el) {
                el.addEventListener('click', tutupModal);
            });

            modal.addEventListener('click', function (e) {
                if (e.target === modal) tutupModal();
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') tutupModal();
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                sembunyikanError();
                setLoading(true);

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin'
                    });
                    const data = await response.json().catch(function () { return null; });

                    if (data && data.ok) {
                        window.location.assign(data.redirect || form.action);
                        return;
                    }

                    tampilkanError(
                        (data && data.error) ||
                        'Password belum dapat direset. Silakan coba kembali.'
                    );
                    setLoading(false);
                } catch (err) {
                    // Jika jaringan bermasalah, kirim form seperti biasa.
                    form.submit();
                }
            });
        })();

        (function () {
            const tombol = document.getElementById('salinTautanReset');
            const input  = document.getElementById('tautanResetBaru');
            if (!tombol || !input) return;

            tombol.addEventListener('click', async function () {
                const teks = input.value;
                try {
                    if (navigator.clipboard && window.isSecureContext) {
                        await navigator.clipboard.writeText(teks);
                    } else {
                        input.select();
                        input.setSelectionRange(0, teks.length);
                        document.execCommand('copy');
                    }
                    const labelAsli = tombol.innerHTML;
                    tombol.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
                    setTimeout(function () { tombol.innerHTML = labelAsli; }, 2000);
                } catch (err) {
                    input.select();
                    input.setSelectionRange(0, teks.length);
                    tombol.innerHTML = '<i class="fa-solid fa-hand-pointer"></i> Salin manual';
                }
            });
        })();
    </script>
</body>
</html>

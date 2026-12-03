<?php
/*
|--------------------------------------------------------------------------
| KEAMANAN AKUN ADMIN — 2FA (TOTP)
|--------------------------------------------------------------------------
| Admin dapat mengaktifkan verifikasi dua langkah berbasis aplikasi
| authenticator. Kode pemulihan ditampilkan sekali dan disimpan sebagai hash.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../config/totp.php';
require_once __DIR__ . '/layout/guard_admin.php';

$idAdmin = (int) $idGuruAdmin;
$error   = '';
$pesan   = '';

$pesanMap = [
    '2fa-aktif'    => 'Verifikasi dua langkah berhasil diaktifkan.',
    '2fa-nonaktif' => 'Verifikasi dua langkah telah dinonaktifkan.',
    'recovery'     => 'Kode pemulihan baru berhasil dibuat.',
];
if (isset($pesanMap[$_GET['sukses'] ?? ''])) {
    $pesan = $pesanMap[$_GET['sukses']];
}

if (!function_exists('admin_2fa_ambil_akun')) {
    function admin_2fa_ambil_akun(mysqli $conn, int $id): array
    {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_guru, nama_guru, username, password, role, status,
                    totp_secret, totp_enabled, totp_last_counter, totp_enabled_at
             FROM guru
             WHERE id_guru = ? AND role = 'admin' AND status = 'aktif'
             LIMIT 1"
        );
        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
        mysqli_stmt_close($stmt);
        return $data;
    }
}

if (!function_exists('admin_2fa_simpan_recovery')) {
    /** Ganti semua kode pemulihan lama dengan kode baru (hash SHA-256). */
    function admin_2fa_simpan_recovery(mysqli $conn, int $idGuru, array $kode): void
    {
        $stmtHapus = mysqli_prepare($conn, 'DELETE FROM guru_2fa_recovery WHERE id_guru = ?');
        mysqli_stmt_bind_param($stmtHapus, 'i', $idGuru);
        mysqli_stmt_execute($stmtHapus);
        mysqli_stmt_close($stmtHapus);

        $stmtInsert = mysqli_prepare(
            $conn,
            'INSERT INTO guru_2fa_recovery (id_guru, code_hash) VALUES (?, ?)'
        );

        foreach ($kode as $satu) {
            $hash = totp_recovery_hash($satu);
            mysqli_stmt_bind_param($stmtInsert, 'is', $idGuru, $hash);
            mysqli_stmt_execute($stmtInsert);
        }

        mysqli_stmt_close($stmtInsert);
    }
}

$akunAdmin = admin_2fa_ambil_akun($conn, $idAdmin);
if (!$akunAdmin) {
    pesan_henti('Akun Admin tidak ditemukan atau tidak aktif.', 403);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_wajib('admin_2fa.php', DSPORT_SESSION_ADMIN);

    $aksi            = (string) ($_POST['aksi'] ?? '');
    $passwordSaatIni = (string) ($_POST['password_saat_ini'] ?? '');
    $hashSaatIni     = (string) ($akunAdmin['password'] ?? '');

    if ($aksi === 'mulai_setup') {
        $_SESSION['totp_setup'] = [
            'secret'  => totp_secret_baru(),
            'started' => time(),
        ];
        panel_redirect('admin_2fa.php');
    }

    if ($aksi === 'batal_setup') {
        unset($_SESSION['totp_setup']);
        panel_redirect('admin_2fa.php');
    }

    if ($aksi === 'aktifkan_2fa') {
        $setup = $_SESSION['totp_setup'] ?? null;

        if (!is_array($setup) || (int) ($setup['started'] ?? 0) <= (time() - 900)) {
            unset($_SESSION['totp_setup']);
            $error = 'Sesi pengaturan 2FA sudah kedaluwarsa. Mulai ulang aktivasi.';
        } else {
            $secret = (string) ($setup['secret'] ?? '');
            $kode   = (string) ($_POST['kode'] ?? '');
            $counter = $secret !== '' ? totp_verifikasi($secret, $kode) : null;

            if ($counter === null) {
                $error = 'Kode 2FA tidak cocok. Pastikan waktu perangkat dan server akurat, lalu coba lagi.';
            } else {
                $conn->begin_transaction();
                try {
                    $stmtAktif = mysqli_prepare(
                        $conn,
                        "UPDATE guru
                         SET totp_secret = ?, totp_enabled = 1,
                             totp_last_counter = ?, totp_enabled_at = NOW()
                         WHERE id_guru = ? AND role = 'admin' AND status = 'aktif'"
                    );
                    mysqli_stmt_bind_param($stmtAktif, 'sii', $secret, $counter, $idAdmin);
                    mysqli_stmt_execute($stmtAktif);
                    mysqli_stmt_close($stmtAktif);

                    $kodePemulihan = totp_recovery_baru(10);
                    admin_2fa_simpan_recovery($conn, $idAdmin, $kodePemulihan);

                    $conn->commit();

                    unset($_SESSION['totp_setup']);
                    $_SESSION['recovery_flash'] = $kodePemulihan;

                    catat_aktivitas(
                        $conn,
                        'aktifkan_2fa',
                        'akun',
                        $idAdmin,
                        (string) $akunAdmin['username'],
                        'Admin mengaktifkan verifikasi dua langkah (TOTP).'
                    );

                    panel_redirect('admin_2fa.php', ['sukses' => '2fa-aktif']);
                } catch (Throwable $e) {
                    $conn->rollback();
                    error_log('[D-SPORT LIB] aktifkan_2fa: ' . $e->getMessage());
                    $error = '2FA belum dapat diaktifkan karena gangguan pada server. Silakan coba lagi.';
                }
            }
        }
    }

    if ($aksi === 'nonaktifkan_2fa') {
        if (!password_verify($passwordSaatIni, $hashSaatIni)) {
            $error = 'Password Admin tidak sesuai. 2FA tidak dinonaktifkan.';
        } else {
            $conn->begin_transaction();
            try {
                $stmtNonaktif = mysqli_prepare(
                    $conn,
                    "UPDATE guru
                     SET totp_enabled = 0, totp_secret = NULL,
                         totp_last_counter = NULL, totp_enabled_at = NULL
                     WHERE id_guru = ? AND role = 'admin' AND status = 'aktif'"
                );
                mysqli_stmt_bind_param($stmtNonaktif, 'i', $idAdmin);
                mysqli_stmt_execute($stmtNonaktif);
                mysqli_stmt_close($stmtNonaktif);

                $stmtHapus = mysqli_prepare($conn, 'DELETE FROM guru_2fa_recovery WHERE id_guru = ?');
                mysqli_stmt_bind_param($stmtHapus, 'i', $idAdmin);
                mysqli_stmt_execute($stmtHapus);
                mysqli_stmt_close($stmtHapus);

                $conn->commit();

                catat_aktivitas(
                    $conn,
                    'nonaktifkan_2fa',
                    'akun',
                    $idAdmin,
                    (string) $akunAdmin['username'],
                    'Admin menonaktifkan verifikasi dua langkah.'
                );

                panel_redirect('admin_2fa.php', ['sukses' => '2fa-nonaktif']);
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('[D-SPORT LIB] nonaktifkan_2fa: ' . $e->getMessage());
                $error = '2FA belum dapat dinonaktifkan karena gangguan pada server.';
            }
        }
    }

    if ($aksi === 'buat_ulang_recovery') {
        if (!password_verify($passwordSaatIni, $hashSaatIni)) {
            $error = 'Password Admin tidak sesuai. Kode pemulihan tidak diubah.';
        } else {
            $conn->begin_transaction();
            try {
                $kodePemulihan = totp_recovery_baru(10);
                admin_2fa_simpan_recovery($conn, $idAdmin, $kodePemulihan);

                $conn->commit();

                $_SESSION['recovery_flash'] = $kodePemulihan;

                catat_aktivitas(
                    $conn,
                    'regenerasi_kode_pemulihan',
                    'akun',
                    $idAdmin,
                    (string) $akunAdmin['username'],
                    'Admin membuat ulang kode pemulihan 2FA.'
                );

                panel_redirect('admin_2fa.php', ['sukses' => 'recovery']);
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('[D-SPORT LIB] buat_ulang_recovery: ' . $e->getMessage());
                $error = 'Kode pemulihan belum dapat dibuat ulang. Silakan coba lagi.';
            }
        }
    }
}

// Muat ulang data setelah aksi (misalnya bila terjadi error).
$akunAdmin = admin_2fa_ambil_akun($conn, $idAdmin);
$totpAktif = (
    (int) ($akunAdmin['totp_enabled'] ?? 0) === 1
    && trim((string) ($akunAdmin['totp_secret'] ?? '')) !== ''
);

$setup = $_SESSION['totp_setup'] ?? null;
if ($totpAktif) {
    // Jangan biarkan secret pengaturan lama menggantung setelah 2FA aktif.
    unset($_SESSION['totp_setup']);
    $setup = null;
} elseif (is_array($setup) && (int) ($setup['started'] ?? 0) <= (time() - 900)) {
    unset($_SESSION['totp_setup']);
    $setup = null;
}

$recoveryBaru = $_SESSION['recovery_flash'] ?? null;
unset($_SESSION['recovery_flash']);

$recoveryDipakai = !empty($_SESSION['recovery_dipakai']);
unset($_SESSION['recovery_dipakai']);

$jumlahRecovery = 0;
$stmtHitung = mysqli_prepare(
    $conn,
    'SELECT COUNT(*) AS total FROM guru_2fa_recovery WHERE id_guru = ? AND used_at IS NULL'
);
mysqli_stmt_bind_param($stmtHitung, 'i', $idAdmin);
mysqli_stmt_execute($stmtHitung);
$rowHitung = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtHitung)) ?: [];
mysqli_stmt_close($stmtHitung);
$jumlahRecovery = (int) ($rowHitung['total'] ?? 0);

$namaAdmin = (string) ($akunAdmin['nama_guru'] ?? 'Administrator');
$usernameAdmin = (string) ($akunAdmin['username'] ?? '');
$secretSetup = is_array($setup) ? (string) ($setup['secret'] ?? '') : '';
$uriSetup = $secretSetup !== '' ? totp_uri($secretSetup, $usernameAdmin) : '';
$secretKelompok = $secretSetup !== '' ? implode(' ', str_split($secretSetup, 4)) : '';
$tanggalAktif = !empty($akunAdmin['totp_enabled_at'])
    ? date('d/m/Y H:i', strtotime((string) $akunAdmin['totp_enabled_at']))
    : '-';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Keamanan 2FA | D-SPORT LIB</title>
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
    $menuAktif = 'keamanan-admin';
    require __DIR__ . '/layout/sidebar.php';
    ?>

    <section class="content">
        <div class="akun-hero">
            <div class="akun-hero-icon"><i class="fa-solid fa-shield-halved"></i></div>
            <div class="akun-hero-info">
                <span>ADMIN • KEAMANAN AKUN</span>
                <h1>Verifikasi Dua Langkah (2FA)</h1>
                <div class="akun-meta">
                    <span class="akun-badge"><i class="fa-solid fa-user"></i> <?= htmlspecialchars($namaAdmin, ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="akun-badge">
                        <i class="fa-solid fa-circle<?= $totpAktif ? '-check' : '-info'; ?>"></i>
                        <?= $totpAktif ? '2FA Aktif' : '2FA Belum Aktif'; ?>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($pesan !== ''): ?>
            <div class="admin-alert admin-alert-success" style="margin-top:20px;">
                <i class="fa-solid fa-circle-check"></i>
                <div><b>Berhasil</b><span><?= htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8'); ?></span></div>
            </div>
        <?php endif; ?>

        <?php if ($recoveryDipakai): ?>
            <div class="admin-alert admin-alert-warning" style="margin-top:20px;">
                <i class="fa-solid fa-key"></i>
                <div>
                    <b>Kode pemulihan dipakai</b>
                    <span>Satu kode pemulihan baru saja digunakan untuk login. Segera buat kode pemulihan baru.</span>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="admin-alert admin-alert-error" style="margin-top:20px;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div><b>Belum berhasil</b><span><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span></div>
            </div>
        <?php endif; ?>

        <?php if ($recoveryBaru): ?>
            <div class="akun-card" style="margin-top:20px;">
                <div class="akun-card-header">
                    <div class="ic green"><i class="fa-solid fa-life-ring"></i></div>
                    <div>
                        <h3>Simpan Kode Pemulihan Sekarang</h3>
                        <p>Kode ini hanya ditampilkan sekali. Simpan di tempat aman, bukan di dalam aplikasi ini.</p>
                    </div>
                </div>

                <div id="daftarKodePemulihan" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;margin:14px 0;font-family:ui-monospace,Consolas,monospace;font-size:13px;">
                    <?php foreach ($recoveryBaru as $satuKode): ?>
                        <span style="background:#f4f7fb;border:1px solid #dbe3f0;border-radius:8px;padding:8px 10px;text-align:center;letter-spacing:.5px;">
                            <?= htmlspecialchars((string) $satuKode, ENT_QUOTES, 'UTF-8'); ?>
                        </span>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <button type="button" class="btn btn-primary" id="salinKodePemulihan">
                        <i class="fa-solid fa-copy"></i> Salin Semua Kode
                    </button>
                </div>

                <p class="akun-note" style="margin-top:12px;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Setiap kode hanya bisa dipakai satu kali. Jika kode hilang, buat ulang dari halaman ini.
                </p>
            </div>
        <?php endif; ?>

        <div class="akun-grid" style="margin-top:20px;">
            <div class="akun-card">
                <div class="akun-card-header">
                    <div class="ic <?= $totpAktif ? 'green' : ''; ?>"><i class="fa-solid fa-shield-halved"></i></div>
                    <div>
                        <h3><?= $totpAktif ? '2FA Sedang Aktif' : 'Aktifkan 2FA'; ?></h3>
                        <p>
                            <?= $totpAktif
                                ? 'Login admin memerlukan password dan kode dari aplikasi authenticator.'
                                : 'Tambahkan lapisan keamanan kedua untuk akun admin.'; ?>
                        </p>
                    </div>
                </div>

                <?php if ($totpAktif): ?>
                    <div class="akun-form">
                        <div class="field">
                            <label>Status</label>
                            <input type="text" value="Aktif sejak <?= htmlspecialchars($tanggalAktif, ENT_QUOTES, 'UTF-8'); ?>" readonly>
                        </div>
                        <div class="field">
                            <label>Kode pemulihan tersisa</label>
                            <input type="text" value="<?= (int) $jumlahRecovery; ?> kode" readonly>
                        </div>

                        <form method="post" action="<?= htmlspecialchars(panel_url('admin_2fa.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:grid;gap:12px;">
                            <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                            <input type="hidden" name="aksi" value="buat_ulang_recovery">
                            <div class="field">
                                <label for="password_recovery">Password Admin saat ini</label>
                                <input type="password" id="password_recovery" name="password_saat_ini" maxlength="255" autocomplete="current-password" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-full">
                                <i class="fa-solid fa-rotate"></i> Buat Ulang Kode Pemulihan
                            </button>
                        </form>
                    </div>

                    <hr style="border:0;border-top:1px solid #e6ecf5;margin:18px 0;">

                    <form method="post" action="<?= htmlspecialchars(panel_url('admin_2fa.php'), ENT_QUOTES, 'UTF-8'); ?>" class="akun-form"
                          onsubmit="return confirm('Nonaktifkan 2FA? Akun admin akan kembali hanya memakai password.');">
                        <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                        <input type="hidden" name="aksi" value="nonaktifkan_2fa">
                        <div class="field">
                            <label for="password_nonaktif">Password Admin saat ini</label>
                            <input type="password" id="password_nonaktif" name="password_saat_ini" maxlength="255" autocomplete="current-password" required>
                        </div>
                        <button type="submit" class="btn btn-full" style="background:#fee2e2;color:#b91c1c;">
                            <i class="fa-solid fa-shield-slash"></i> Nonaktifkan 2FA
                        </button>
                    </form>
                <?php elseif ($setup !== null): ?>
                    <div class="akun-form">
                        <p class="akun-note">
                            <i class="fa-solid fa-mobile-screen"></i>
                            Buka aplikasi authenticator, pilih <b>Tambah akun</b> lalu masukkan kunci di bawah ini secara manual.
                        </p>

                        <div class="field">
                            <label>Kunci rahasia (secret)</label>
                            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                                <input type="text" id="secretTotp" value="<?= htmlspecialchars($secretKelompok, ENT_QUOTES, 'UTF-8'); ?>" readonly style="flex:1;min-width:220px;font-family:ui-monospace,Consolas,monospace;letter-spacing:1px;">
                                <button type="button" class="btn btn-primary" id="salinSecretTotp">
                                    <i class="fa-solid fa-copy"></i> Salin
                                </button>
                            </div>
                        </div>

                        <div class="field">
                            <label>Tautan otpauth</label>
                            <input type="text" value="<?= htmlspecialchars($uriSetup, ENT_QUOTES, 'UTF-8'); ?>" readonly style="font-size:11px;">
                        </div>

                        <p class="akun-note">
                            <i class="fa-solid fa-circle-info"></i>
                            Setelah akun ditambahkan, masukkan kode 6 digit yang muncul untuk menyelesaikan aktivasi.
                            Kunci ini berlaku 15 menit.
                        </p>

                        <form method="post" action="<?= htmlspecialchars(panel_url('admin_2fa.php'), ENT_QUOTES, 'UTF-8'); ?>" style="display:grid;gap:12px;">
                            <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                            <input type="hidden" name="aksi" value="aktifkan_2fa">
                            <div class="field">
                                <label for="kode_aktivasi">Kode 6 digit dari authenticator</label>
                                <input type="text" id="kode_aktivasi" name="kode" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                            </div>
                            <button type="submit" class="btn btn-primary btn-full">
                                <i class="fa-solid fa-circle-check"></i> Aktifkan 2FA
                            </button>
                        </form>

                        <form method="post" action="<?= htmlspecialchars(panel_url('admin_2fa.php'), ENT_QUOTES, 'UTF-8'); ?>">
                            <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                            <input type="hidden" name="aksi" value="batal_setup">
                            <button type="submit" class="btn btn-full" style="background:#eef2f8;color:#475569;">
                                <i class="fa-solid fa-xmark"></i> Batalkan Pengaturan
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="akun-form">
                        <p class="akun-note">
                            <i class="fa-solid fa-circle-info"></i>
                            Dengan 2FA aktif, pencuri password tetap tidak bisa masuk tanpa kode dari perangkat Anda.
                            Anda juga akan menerima 10 kode pemulihan sekali pakai.
                        </p>

                        <form method="post" action="<?= htmlspecialchars(panel_url('admin_2fa.php'), ENT_QUOTES, 'UTF-8'); ?>">
                            <?= csrf_field(DSPORT_SESSION_ADMIN); ?>
                            <input type="hidden" name="aksi" value="mulai_setup">
                            <button type="submit" class="btn btn-primary btn-full">
                                <i class="fa-solid fa-shield-halved"></i> Mulai Aktifkan 2FA
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <div class="akun-card">
                <div class="akun-card-header">
                    <div class="ic"><i class="fa-solid fa-circle-question"></i></div>
                    <div>
                        <h3>Tentang 2FA</h3>
                    </div>
                </div>

                <ul style="margin:0;padding-left:18px;line-height:1.8;font-size:13px;color:#475569;">
                    <li>Gunakan aplikasi seperti Google Authenticator, Microsoft Authenticator, atau Authy.</li>
                    <li>Kode berlaku sekitar 30 detik dan berubah otomatis.</li>
                    <li>Simpan kode pemulihan di tempat aman di luar perangkat utama.</li>
                    <li>Jika authenticator dan kode pemulihan hilang, minta pengelola server menjalankan <code>tools/reset_2fa.php</code>.</li>
                    <li>Jangan membagikan kunci rahasia atau kode pemulihan kepada siapa pun.</li>
                </ul>
            </div>
        </div>
    </section>
</div>

<script>
    (function () {
        function salinTeks(teks) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(teks);
            }
            return new Promise(function (resolve, reject) {
                const area = document.createElement('textarea');
                area.value = teks;
                area.style.position = 'fixed';
                area.style.opacity = '0';
                document.body.appendChild(area);
                area.select();
                try {
                    document.execCommand('copy');
                    resolve();
                } catch (err) {
                    reject(err);
                }
                document.body.removeChild(area);
            });
        }

        const salinSecret = document.getElementById('salinSecretTotp');
        const secret = document.getElementById('secretTotp');
        if (salinSecret && secret) {
            salinSecret.addEventListener('click', function () {
                salinTeks(secret.value.replace(/\s+/g, '')).then(function () {
                    const asli = salinSecret.innerHTML;
                    salinSecret.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
                    setTimeout(function () { salinSecret.innerHTML = asli; }, 2000);
                });
            });
        }

        const salinKode = document.getElementById('salinKodePemulihan');
        const daftar = document.getElementById('daftarKodePemulihan');
        if (salinKode && daftar) {
            salinKode.addEventListener('click', function () {
                const kode = Array.from(daftar.querySelectorAll('span')).map(function (el) {
                    return el.textContent.trim();
                }).join('\n');

                salinTeks(kode).then(function () {
                    const asli = salinKode.innerHTML;
                    salinKode.innerHTML = '<i class="fa-solid fa-check"></i> Tersalin';
                    setTimeout(function () { salinKode.innerHTML = asli; }, 2000);
                });
            });
        }
    })();
</script>

</body>
</html>

<?php
/*
|--------------------------------------------------------------------------
| HELPER BERSAMA
|--------------------------------------------------------------------------
| Berisi fungsi yang dipakai banyak halaman:
|  - Proteksi CSRF untuk semua form
|  - Pesan error yang aman (tidak membocorkan isi database / path server)
|  - Pembatas percobaan login (anti brute force)
|
| File ini TIDAK memanggil session_start() sendiri; gunakan mulai_sesi()
| atau fungsi csrf_*() yang akan memulainya otomatis bila perlu.
*/

if (!defined('LOGIN_BATAS_PERCOBAAN')) {
    define('LOGIN_BATAS_PERCOBAAN', 5);
}

if (!defined('LOGIN_JEDA_MENIT')) {
    define('LOGIN_JEDA_MENIT', 15);
}

if (!defined('RIWAYAT_SIMPAN_HARI')) {
    // Lama riwayat aktivitas (audit_log) disimpan, dalam hari.
    // Catatan yang lebih tua dari ini dibersihkan otomatis.
    // Isi 0 untuk mematikan retensi (riwayat disimpan selamanya).
    define('RIWAYAT_SIMPAN_HARI', 90);
}

if (!defined('PASSWORD_MIN_PANJANG')) {
    // Panjang minimum password untuk registrasi, reset, dan ubah password.
    define('PASSWORD_MIN_PANJANG', 8);
}

if (!function_exists('email_normal')) {
    /**
     * Bentuk baku email: tanpa spasi di ujung dan huruf kecil semua.
     * Dipakai agar "Guru@Sekolah.id" dan "guru@sekolah.id" dianggap sama.
     */
    function email_normal(string $email): string
    {
        return mb_strtolower(trim($email), 'UTF-8');
    }
}


/* =========================================================
   SESI TERPISAH: LOGIN, ADMIN, DAN GURU
========================================================= */

if (!defined('DSPORT_SESSION_LOGIN')) {
    define('DSPORT_SESSION_LOGIN', 'DSPORT_LOGIN');
}
if (!defined('DSPORT_SESSION_ADMIN')) {
    define('DSPORT_SESSION_ADMIN', 'DSPORT_ADMIN');
}
if (!defined('DSPORT_SESSION_GURU')) {
    define('DSPORT_SESSION_GURU', 'DSPORT_GURU');
}

if (!function_exists('nama_sesi_panel')) {
    function nama_sesi_panel(string $panel): string
    {
        if ($panel === 'admin') return DSPORT_SESSION_ADMIN;
        if ($panel === 'guru') return DSPORT_SESSION_GURU;
        throw new InvalidArgumentException('Panel D-Sport Lib tidak dikenal.');
    }
}

if (!function_exists('panel_dari_request')) {
    /**
     * Menentukan konteks tab dari parameter URL/form.
     * Jika parameter tidak ada, hanya boleh menebak bila tepat satu cookie panel aktif.
     * Bila kedua cookie tersedia, URL wajib membawa ?panel=admin atau ?panel=guru.
     */
    function panel_dari_request(): ?string
    {
        $panel = $_POST['panel'] ?? $_GET['panel'] ?? '';
        if (is_string($panel) && in_array($panel, ['admin', 'guru'], true)) {
            return $panel;
        }

        $adaAdmin = !empty($_COOKIE[DSPORT_SESSION_ADMIN] ?? '');
        $adaGuru  = !empty($_COOKIE[DSPORT_SESSION_GURU] ?? '');

        if ($adaAdmin && !$adaGuru) return 'admin';
        if ($adaGuru && !$adaAdmin) return 'guru';

        return null;
    }
}

if (!function_exists('mulai_sesi')) {
    /**
     * Memulai sesi yang ditentukan. Sesi login, Admin, dan Guru memakai cookie
     * berbeda sehingga dapat aktif bersamaan pada browser yang sama.
     * Pemanggilan tanpa argumen mempertahankan sesi aktif; jika belum aktif,
     * konteks diambil dari ?panel=... atau memakai sesi login publik.
     */
    function mulai_sesi(?string $namaSesi = null): void
    {
        if ($namaSesi === null && session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if ($namaSesi === null) {
            $panel = panel_dari_request();
            $namaSesi = $panel !== null ? nama_sesi_panel($panel) : DSPORT_SESSION_LOGIN;
        }

        $namaDiizinkan = [DSPORT_SESSION_LOGIN, DSPORT_SESSION_ADMIN, DSPORT_SESSION_GURU];
        if (!in_array($namaSesi, $namaDiizinkan, true)) {
            throw new InvalidArgumentException('Nama session D-Sport Lib tidak diizinkan.');
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            if (session_name() === $namaSesi) return;
            session_write_close();
            // Jangan mewarisi session ID sesi sebelumnya ketika berganti cookie name.
            session_id('');
        }

        if (session_status() !== PHP_SESSION_NONE) {
            return;
        }

        // session_write_close() tidak selalu mengosongkan session_id() di proses yang sama.
        // Kosongkan ID lama agar PHP membaca cookie sesuai nama session yang baru.
        if (session_id() !== '') {
            session_id('');
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        $https = (
            (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443)
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        );

        session_name($namaSesi);

        // Ambil ID hanya dari cookie dengan nama session yang sedang dipilih.
        // Ini penting ketika satu request berpindah dari sesi login ke sesi role.
        $cookieId = $_COOKIE[$namaSesi] ?? '';
        if (is_string($cookieId) && $cookieId !== '' && preg_match('/^[A-Za-z0-9,-]{1,256}$/', $cookieId)) {
            session_id($cookieId);
        } else {
            session_id('');
        }

        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $https,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            session_set_cookie_params(0, '/; samesite=Lax', '', $https, true);
        }

        session_start();
    }
}

if (!function_exists('wajib_login_panel')) {
    /**
     * Memastikan pengguna memiliki session dan role aktif yang cocok dengan panel.
     * Role/status selalu divalidasi ulang ke database, bukan hanya percaya session.
     */
    function wajib_login_panel(mysqli $conn, string $role): array
    {
        if (!in_array($role, ['admin', 'guru'], true)) {
            throw new InvalidArgumentException('Role panel tidak valid.');
        }

        mulai_sesi(nama_sesi_panel($role));

        if (empty($_SESSION['id_guru'])) {
            header('Location: login.php?panel=' . rawurlencode($role));
            exit;
        }

        $id = (int) $_SESSION['id_guru'];
        $stmt = mysqli_prepare(
            $conn,
            'SELECT id_guru, nama_guru, mata_pelajaran, role, status, session_version
             FROM guru
             WHERE id_guru = ? LIMIT 1'
        );
        if (!$stmt) {
            pesan_henti('Sistem tidak dapat memeriksa hak akses akun.', 500, 'wajib_login_panel: prepare gagal.');
        }

        mysqli_stmt_bind_param($stmt, 'i', $id);
        mysqli_stmt_execute($stmt);
        $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$akun || ($akun['role'] ?? '') !== $role || ($akun['status'] ?? '') !== 'aktif') {
            $_SESSION = [];
            header('Location: login.php?panel=' . rawurlencode($role) . '&pesan=sesi-tidak-valid');
            exit;
        }

        // Sesi lama otomatis berakhir setelah password diubah/direset.
        $versiDb  = (int) ($akun['session_version'] ?? 0);
        $versiSesi = isset($_SESSION['session_version']) ? (int) $_SESSION['session_version'] : null;
        if ($versiSesi !== null && $versiSesi !== $versiDb) {
            $_SESSION = [];
            header('Location: login.php?panel=' . rawurlencode($role) . '&pesan=sesi-berakhir');
            exit;
        }

        if (!defined('DSPORT_PANEL')) {
            define('DSPORT_PANEL', $role);
        }

        // Sinkronkan data dasar dari database agar perubahan akun segera berlaku.
        $_SESSION['id_guru']         = (int) $akun['id_guru'];
        $_SESSION['nama_guru']       = (string) $akun['nama_guru'];
        $_SESSION['mapel']           = (string) ($akun['mata_pelajaran'] ?? 'Mata Pelajaran');
        $_SESSION['role']            = $role;
        $_SESSION['session_version'] = $versiDb;

        return $akun;
    }
}

if (!function_exists('panel_url')) {
    /** Tambahkan konteks panel pada tautan internal agar setiap tab memilih session yang benar. */
    function panel_url(string $path, array $params = []): string
    {
        $panel = defined('DSPORT_PANEL') ? DSPORT_PANEL : panel_dari_request();
        if ($panel !== null) {
            $params['panel'] = $panel;
        }

        $parts = parse_url($path);
        $base = ($parts['path'] ?? $path);
        $query = [];
        if (!empty($parts['query'])) parse_str($parts['query'], $query);
        $query = array_merge($query, $params);

        if (!$query) return $base;
        return $base . '?' . http_build_query($query);
    }
}

if (!function_exists('panel_redirect')) {
    function panel_redirect(string $path, array $params = []): void
    {
        header('Location: ' . panel_url($path, $params));
        exit;
    }
}


/* =========================================================
   CSRF
========================================================= */

if (!function_exists('csrf_token')) {
    /** Token CSRF milik sesi aktif (atau sesi yang diminta). */
    function csrf_token(?string $namaSesi = null): string
    {
        mulai_sesi($namaSesi);

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /** Input hidden siap tempel di dalam form POST. */
    function csrf_field(?string $namaSesi = null): string
    {
        return '<input type="hidden" name="csrf_token" value="'
            . htmlspecialchars(csrf_token($namaSesi), ENT_QUOTES, 'UTF-8')
            . '">';
    }
}

if (!function_exists('csrf_valid')) {
    /** true bila token POST cocok dengan token pada sesi panel yang sedang aktif. */
    function csrf_valid(?string $namaSesi = null): bool
    {
        mulai_sesi($namaSesi);

        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || $token === '') return false;
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) return false;

        return hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('csrf_wajib')) {
    /** Hentikan request bila token CSRF tidak valid. */
    function csrf_wajib(?string $redirect = null, ?string $namaSesi = null): void
    {
        if (csrf_valid($namaSesi)) return;

        if ($redirect !== null) {
            if (function_exists('panel_url')) {
                header('Location: ' . panel_url($redirect));
            } else {
                header('Location: ' . $redirect);
            }
            exit;
        }

        pesan_henti(
            'Halaman ini sudah terlalu lama dibuka, jadi permintaan Anda tidak diproses. '
            . 'Silakan kembali ke halaman sebelumnya, muat ulang, lalu coba lagi.',
            419
        );
    }
}


/* =========================================================
   PESAN AMAN UNTUK PENGGUNA
========================================================= */

if (!function_exists('pesan_henti')) {
    /**
     * Tampilkan halaman pesan yang rapi lalu berhenti.
     * Detail teknis (jika ada) hanya ditulis ke log server.
     */
    function pesan_henti(string $pesan, int $kode = 400, string $detailTeknis = ''): void
    {
        if ($detailTeknis !== '') {
            error_log('[D-SPORT LIB] ' . $detailTeknis);
        }

        if (!headers_sent()) {
            http_response_code($kode);
            header('Content-Type: text/html; charset=UTF-8');
        }

        echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1.0">'
            . '<title>Informasi</title></head>'
            . '<body style="margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
            . 'background:#f5f7fb;font-family:Poppins,Segoe UI,Arial,sans-serif;color:#071735;padding:24px;">'
            . '<div style="max-width:460px;width:100%;background:#fff;border:1px solid #e2e7f0;border-radius:16px;'
            . 'padding:32px;box-shadow:0 12px 32px rgba(39,75,151,.07);">'
            . '<h1 style="margin:0 0 12px;font-size:18px;font-weight:700;">Informasi</h1>'
            . '<p style="margin:0 0 22px;font-size:13px;line-height:1.7;color:#5b6b8c;">'
            . htmlspecialchars($pesan, ENT_QUOTES, 'UTF-8') . '</p>'
            . '<a href="javascript:history.back()" style="display:inline-block;padding:11px 18px;border-radius:10px;'
            . 'background:#2f5dcc;color:#fff;font-size:12px;font-weight:600;text-decoration:none;">'
            . '&larr; Kembali</a>'
            . '</div></body></html>';

        exit;
    }
}


/* =========================================================
   ANTI BRUTE FORCE LOGIN
========================================================= */
if (!function_exists('ip_pengunjung')) {
    function ip_pengunjung(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
    }
}

if (!function_exists('login_terkunci')) {
    /**
     * Apakah username atau IP ini sedang diblokir karena terlalu
     * banyak percobaan login gagal.
     */
    function login_terkunci(mysqli $conn, string $username): bool
    {
        try {
            $stmt = mysqli_prepare(
                $conn,
                "SELECT COUNT(*) AS total
                 FROM login_attempt
                 WHERE berhasil = 0
                   AND waktu >= (NOW() - INTERVAL ? MINUTE)
                   AND (username = ? OR ip = ?)"
            );

            if (!$stmt) {
                return false;
            }

            $menit = LOGIN_JEDA_MENIT;
            $ip    = ip_pengunjung();

            mysqli_stmt_bind_param($stmt, 'iss', $menit, $username, $ip);
            mysqli_stmt_execute($stmt);

            $hasil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            return ((int) ($hasil['total'] ?? 0)) >= LOGIN_BATAS_PERCOBAAN;

        } catch (Throwable $e) {
            // Tabel belum ada / database bermasalah: jangan blokir login.
            error_log('[D-SPORT LIB] login_terkunci: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('catat_percobaan')) {
    /** Simpan hasil percobaan login untuk keperluan pembatasan. */
    function catat_percobaan(mysqli $conn, string $username, bool $berhasil): void
    {
        try {
            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO login_attempt (username, ip, berhasil) VALUES (?, ?, ?)"
            );

            if (!$stmt) {
                return;
            }

            $ip  = ip_pengunjung();
            $ok  = $berhasil ? 1 : 0;

            mysqli_stmt_bind_param($stmt, 'ssi', $username, $ip, $ok);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Bersihkan riwayat lama supaya tabel tidak membengkak.
            $conn->query("DELETE FROM login_attempt WHERE waktu < (NOW() - INTERVAL 1 DAY)");

        } catch (Throwable $e) {
            error_log('[D-SPORT LIB] catat_percobaan: ' . $e->getMessage());
        }
    }
}


/* =========================================================
   RIWAYAT AKTIVITAS (AUDIT LOG)
========================================================= */

if (!function_exists('catat_aktivitas')) {
    /**
     * Simpan jejak aktivitas guru ke tabel audit_log.
     * Kegagalan pencatatan tidak boleh mengganggu aksi utama.
     */
    function catat_aktivitas(
        mysqli $conn,
        string $aksi,
        string $jenis,
        ?int $id_item = null,
        string $judul = '',
        string $keterangan = ''
    ): void {
        try {
            // Gunakan session yang sudah dipilih oleh halaman/endpoint pemanggil.
            // Tidak ada lagi percobaan berpindah dari session Guru ke Admin.
            if (session_status() === PHP_SESSION_NONE) {
                mulai_sesi();
            }

            $idGuru = (int) ($_SESSION['id_guru'] ?? 0);
            $nama   = (string) ($_SESSION['nama_guru'] ?? '');
            $ip     = ip_pengunjung();

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO audit_log
                 (id_guru, nama_guru, aksi, jenis, id_item, judul, keterangan, ip)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
            );

            if (!$stmt) {
                return;
            }

            $idGuruNilai = $idGuru > 0 ? $idGuru : null;
            $judul       = mb_substr($judul, 0, 200);
            $keterangan  = mb_substr($keterangan, 0, 255);

            mysqli_stmt_bind_param(
                $stmt,
                'isssisss',
                $idGuruNilai,
                $nama,
                $aksi,
                $jenis,
                $id_item,
                $judul,
                $keterangan,
                $ip
            );

            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            // Materi publik berubah (tambah/ubah/hapus/approve) ->
            // invalidasi cache halaman publik supaya siswa melihat versi baru.
            if (in_array($aksi, ['tambah', 'ubah', 'hapus', 'publish_konten', 'tolak_konten'], true)) {
                require_once __DIR__ . '/cache.php';
                cache_publik_bersih();
            }

            // Retensi otomatis: buang riwayat yang terlalu tua
            // (dijalankan paling banyak sekali per hari).
            riwayat_bersihkan($conn);

        } catch (Throwable $e) {
            error_log('[D-SPORT LIB] catat_aktivitas: ' . $e->getMessage());
        }
    }
}

if (!function_exists('riwayat_bersihkan')) {
    /**
     * Retensi otomatis riwayat aktivitas (audit_log).
     *
     * Menghapus catatan yang lebih tua dari RIWAYAT_SIMPAN_HARI hari.
     * Aman dipanggil sesering apa pun: ada penanda waktu (throttle) supaya
     * penghapusan hanya berjalan paling banyak sekali per 24 jam, sehingga
     * tidak membebani server walau dipanggil pada setiap aksi.
     */
    function riwayat_bersihkan(mysqli $conn): void
    {
        try {
            $hari = (int) RIWAYAT_SIMPAN_HARI;
            if ($hari <= 0) {
                return; // retensi dimatikan
            }

            // File penanda waktu pembersihan terakhir (di folder yang
            // tidak bisa diakses dari browser).
            $dir = __DIR__ . '/../storage/cache';
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $penanda = $dir . '/riwayat_bersih.txt';

            $sekarang = time();
            if (is_file($penanda)) {
                $terakhir = (int) @file_get_contents($penanda);
                if ($terakhir > 0 && ($sekarang - $terakhir) < 86400) {
                    return; // sudah dibersihkan dalam 24 jam terakhir
                }
            }

            // Tandai lebih dulu agar beberapa permintaan bersamaan tidak
            // menjalankan DELETE berkali-kali (mirip anti-stampede).
            @file_put_contents($penanda, (string) $sekarang, LOCK_EX);

            $stmt = mysqli_prepare(
                $conn,
                "DELETE FROM audit_log WHERE waktu < (NOW() - INTERVAL ? DAY)"
            );
            if (!$stmt) {
                return;
            }

            mysqli_stmt_bind_param($stmt, 'i', $hari);
            mysqli_stmt_execute($stmt);
            $terhapus = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);

            if ($terhapus > 0) {
                error_log('[D-SPORT LIB] Retensi riwayat: ' . $terhapus
                    . ' catatan lebih tua dari ' . $hari . ' hari dihapus.');
            }

        } catch (Throwable $e) {
            error_log('[D-SPORT LIB] riwayat_bersihkan: ' . $e->getMessage());
        }
    }
}

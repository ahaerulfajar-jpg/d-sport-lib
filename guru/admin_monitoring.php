<?php
/*
|--------------------------------------------------------------------------
| MONITORING SISTEM — ADMIN
|--------------------------------------------------------------------------
| Halaman read-only untuk memantau kesehatan platform:
| - ringkasan akun & konten
| - antrean persetujuan
| - kinerja seluruh guru
| - kualitas data konten
| - aktivitas dan keamanan login
| - sebaran konten per kelas
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/youtube_helper.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

/* =========================================================
   HELPER
   ========================================================= */

if (!function_exists('ams_angka')) {
    function ams_angka($n): string
    {
        return number_format((int) $n, 0, ',', '.');
    }
}

if (!function_exists('ams_waktu')) {
    function ams_waktu($datetime): string
    {
        if (!$datetime) return '-';

        $waktu = strtotime((string) $datetime);
        if ($waktu === false) return '-';

        $selisih = time() - $waktu;

        if ($selisih < 60) return 'Baru saja';
        if ($selisih < 3600) return floor($selisih / 60) . ' menit lalu';
        if ($selisih < 86400) return floor($selisih / 3600) . ' jam lalu';
        if ($selisih < 604800) return floor($selisih / 86400) . ' hari lalu';

        return date('d M Y', $waktu);
    }
}

if (!function_exists('ams_hari')) {
    function ams_hari($datetime): int
    {
        if (!$datetime) return 0;

        $waktu = strtotime((string) $datetime);
        if ($waktu === false) return 0;

        return max(0, (int) floor((time() - $waktu) / 86400));
    }
}

if (!function_exists('ams_waktu_terbaru')) {
    function ams_waktu_terbaru(array $daftar): ?string
    {
        $terbaru = null;
        $terbaruTs = 0;

        foreach ($daftar as $waktu) {
            if (!$waktu) continue;

            $ts = strtotime((string) $waktu);
            if ($ts !== false && $ts > $terbaruTs) {
                $terbaruTs = $ts;
                $terbaru = (string) $waktu;
            }
        }

        return $terbaru;
    }
}

if (!function_exists('ams_berkas_modul_ada')) {
    function ams_berkas_modul_ada($nama): bool
    {
        $nama = basename((string) $nama);
        if ($nama === '') return false;

        $folder = [
            __DIR__ . '/../storage/modul/',
            __DIR__ . '/../uploads/modul/',
            __DIR__ . '/../guru/uploads/modul/',
            __DIR__ . '/../guru/guru/uploads/modul/',
            __DIR__ . '/../modul/',
        ];

        foreach ($folder as $f) {
            if (is_file($f . $nama)) return true;
        }

        return false;
    }
}

if (!function_exists('ams_berkas_cover_ada')) {
    function ams_berkas_cover_ada($nama): bool
    {
        $nama = basename((string) $nama);
        if ($nama === '') return false;

        $folder = [
            __DIR__ . '/../storage/cover/',
            __DIR__ . '/../uploads/cover/',
            __DIR__ . '/../guru/storage/cover/',
        ];

        foreach ($folder as $f) {
            if (is_file($f . $nama)) return true;
        }

        return false;
    }
}

if (!function_exists('ams_status_akun')) {
    function ams_status_akun(string $status): array
    {
        return match ($status) {
            'aktif'   => ['Aktif', 'aktif'],
            'pending' => ['Menunggu', 'pending'],
            default   => ['Ditolak', 'ditolak'],
        };
    }
}

if (!function_exists('ams_label_aksi')) {
    function ams_label_aksi(string $aksi): string
    {
        return match ($aksi) {
            'tambah'         => 'Menambah konten',
            'ubah'           => 'Mengubah konten',
            'hapus'          => 'Menghapus konten',
            'setujui_akun'   => 'Menyetujui akun',
            'tolak_akun'     => 'Menolak akun',
            'jadikan_admin'  => 'Menjadikan Admin',
            'jadikan_guru'   => 'Menjadikan Guru',
            'publish_konten' => 'Menyetujui konten',
            'tolak_konten'   => 'Menolak konten',
            default          => ucfirst(str_replace('_', ' ', $aksi ?: '-')),
        };
    }
}

if (!function_exists('ams_ikon_aksi')) {
    function ams_ikon_aksi(string $aksi): string
    {
        return match ($aksi) {
            'tambah'         => 'fa-plus',
            'ubah'           => 'fa-pen',
            'hapus'          => 'fa-trash',
            'setujui_akun'   => 'fa-user-check',
            'tolak_akun'     => 'fa-user-xmark',
            'jadikan_admin'  => 'fa-user-shield',
            'jadikan_guru'   => 'fa-user',
            'publish_konten' => 'fa-circle-check',
            'tolak_konten'   => 'fa-circle-xmark',
            default          => 'fa-circle-info',
        };
    }
}

if (!function_exists('ams_warna_aksi')) {
    function ams_warna_aksi(string $aksi): string
    {
        if (in_array($aksi, ['hapus', 'tolak_akun', 'tolak_konten'], true)) return 'danger';
        if (in_array($aksi, ['tambah', 'setujui_akun', 'publish_konten'], true)) return 'success';
        return 'neutral';
    }
}

/* =========================================================
   DATA AKUN
   ========================================================= */

$guruRows = [];
$qGuru = mysqli_query(
    $conn,
    "SELECT id_guru, nama_guru, username, email, mata_pelajaran, role, status, created_at
     FROM guru
     ORDER BY (status = 'pending') DESC, nama_guru ASC"
);
if ($qGuru) {
    while ($row = mysqli_fetch_assoc($qGuru)) {
        $guruRows[] = $row;
    }
}

$guruById = [];
$guruAktif = 0;
$guruPending = 0;
$guruDitolak = 0;
$adminAktif = 0;

foreach ($guruRows as $g) {
    $id = (int) $g['id_guru'];
    $guruById[$id] = $g;

    if ($g['role'] === 'admin') {
        if ($g['status'] === 'aktif') $adminAktif++;
        continue;
    }

    if ($g['status'] === 'aktif') {
        $guruAktif++;
    } elseif ($g['status'] === 'pending') {
        $guruPending++;
    } else {
        $guruDitolak++;
    }
}

/* =========================================================
   DATA KONTEN
   ========================================================= */

$modulRows = [];
$qModul = mysqli_query(
    $conn,
    "SELECT
        m.id_modul,
        m.judul_modul,
        m.id_kelas,
        m.file_modul,
        m.cover,
        m.status,
        COALESCE(m.jumlah_download, 0) AS jumlah_download,
        m.updated_at,
        m.created_at,
        m.alasan_tolak,
        k.nama_kelas,
        g.nama_guru
     FROM modul m
     LEFT JOIN kelas k ON k.id_kelas = m.id_kelas
     LEFT JOIN guru g ON g.id_guru = m.id_guru
     ORDER BY m.updated_at DESC, m.id_modul DESC"
);
if ($qModul) {
    while ($row = mysqli_fetch_assoc($qModul)) {
        $modulRows[] = $row;
    }
}

$videoRows = [];
$qVideo = mysqli_query(
    $conn,
    "SELECT
        v.id_video,
        v.judul_video,
        v.id_kelas,
        v.thumbnail,
        v.link_video,
        v.durasi,
        v.status,
        COALESCE(v.jumlah_view, 0) AS jumlah_view,
        v.created_at,
        v.alasan_tolak,
        k.nama_kelas,
        g.nama_guru
     FROM video v
     LEFT JOIN kelas k ON k.id_kelas = v.id_kelas
     LEFT JOIN guru g ON g.id_guru = v.id_guru
     ORDER BY v.created_at DESC, v.id_video DESC"
);
if ($qVideo) {
    while ($row = mysqli_fetch_assoc($qVideo)) {
        $videoRows[] = $row;
    }
}

/* =========================================================
   STATISTIK PER GURU + PEMERIKSAAN KONTEN
   ========================================================= */

$perGuru = [];
foreach ($guruRows as $g) {
    $perGuru[(int) $g['id_guru']] = [
        'modul_total'      => 0,
        'modul_publish'    => 0,
        'modul_pending'    => 0,
        'modul_draft'      => 0,
        'modul_ditolak'    => 0,
        'modul_akses'      => 0,
        'video_total'      => 0,
        'video_publish'    => 0,
        'video_pending'    => 0,
        'video_draft'      => 0,
        'video_ditolak'    => 0,
        'video_akses'      => 0,
        'file_hilang'      => 0,
        'cover_hilang'     => 0,
        'link_rusak'       => 0,
        'durasi_kosong'    => 0,
        'konten_terakhir'  => null,
    ];
}

$modulTotal = 0;
$modulPublish = 0;
$modulPending = 0;
$modulDraft = 0;
$modulDitolak = 0;
$aksesModul = 0;
$fileHilang = [];
$coverHilang = [];
$modulTanpaKelas = [];
$modulTanpaGuru = [];

foreach ($modulRows as $m) {
    $modulTotal++;
    $idg = (int) ($m['id_guru'] ?? 0);
    $status = strtolower(trim((string) ($m['status'] ?? 'draft')));
    $punyaAlasanTolak = trim((string) ($m['alasan_tolak'] ?? '')) !== '';

    if ($status === 'publish') {
        $modulPublish++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['modul_publish']++;
    } elseif ($status === 'pending') {
        $modulPending++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['modul_pending']++;
    } elseif ($status === 'draft' && $punyaAlasanTolak) {
        $modulDitolak++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['modul_ditolak']++;
    } else {
        $modulDraft++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['modul_draft']++;
    }

    $aksesModul += (int) $m['jumlah_download'];

    if (isset($perGuru[$idg])) {
        $perGuru[$idg]['modul_total']++;
        $perGuru[$idg]['modul_akses'] += (int) $m['jumlah_download'];
        $perGuru[$idg]['konten_terakhir'] = ams_waktu_terbaru([
            $perGuru[$idg]['konten_terakhir'],
            $m['updated_at'] ?: $m['created_at'],
        ]);
    }

    if (!ams_berkas_modul_ada($m['file_modul'])) {
        $fileHilang[] = $m;
        if (isset($perGuru[$idg])) $perGuru[$idg]['file_hilang']++;
    }

    if (!ams_berkas_cover_ada($m['cover'])) {
        $coverHilang[] = $m;
        if (isset($perGuru[$idg])) $perGuru[$idg]['cover_hilang']++;
    }

    if ((int) ($m['id_kelas'] ?? 0) <= 0) $modulTanpaKelas[] = $m;
    if ($idg <= 0) $modulTanpaGuru[] = $m;
}

$videoTotal = 0;
$videoPublish = 0;
$videoPending = 0;
$videoDraft = 0;
$videoDitolak = 0;
$aksesVideo = 0;
$linkRusak = [];
$durasiKosong = [];
$videoTanpaKelas = [];
$videoTanpaGuru = [];

foreach ($videoRows as $v) {
    $videoTotal++;
    $idg = (int) ($v['id_guru'] ?? 0);
    $status = strtolower(trim((string) ($v['status'] ?? 'draft')));
    $punyaAlasanTolak = trim((string) ($v['alasan_tolak'] ?? '')) !== '';

    if ($status === 'publish') {
        $videoPublish++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['video_publish']++;
    } elseif ($status === 'pending') {
        $videoPending++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['video_pending']++;
    } elseif ($status === 'draft' && $punyaAlasanTolak) {
        $videoDitolak++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['video_ditolak']++;
    } else {
        $videoDraft++;
        if (isset($perGuru[$idg])) $perGuru[$idg]['video_draft']++;
    }

    $aksesVideo += (int) $v['jumlah_view'];

    if (isset($perGuru[$idg])) {
        $perGuru[$idg]['video_total']++;
        $perGuru[$idg]['video_akses'] += (int) $v['jumlah_view'];
        $perGuru[$idg]['konten_terakhir'] = ams_waktu_terbaru([
            $perGuru[$idg]['konten_terakhir'],
            $v['created_at'],
        ]);
    }

    if (youtube_video_id((string) ($v['link_video'] ?? '')) === '') {
        $linkRusak[] = $v;
        if (isset($perGuru[$idg])) $perGuru[$idg]['link_rusak']++;
    }

    if (trim((string) ($v['durasi'] ?? '')) === '') {
        $durasiKosong[] = $v;
        if (isset($perGuru[$idg])) $perGuru[$idg]['durasi_kosong']++;
    }

    if ((int) ($v['id_kelas'] ?? 0) <= 0) $videoTanpaKelas[] = $v;
    if ($idg <= 0) $videoTanpaGuru[] = $v;
}

$kontenTotal = $modulTotal + $videoTotal;
$kontenPublish = $modulPublish + $videoPublish;
$kontenPending = $modulPending + $videoPending;
$kontenDraft = $modulDraft + $videoDraft;
$kontenDitolak = $modulDitolak + $videoDitolak;
$totalAkses = $aksesModul + $aksesVideo;
$tanpaKelas = count($modulTanpaKelas) + count($videoTanpaKelas);
$tanpaGuru = count($modulTanpaGuru) + count($videoTanpaGuru);

/* =========================================================
   AKTIVITAS TERAKHIR PER GURU
   ========================================================= */

$auditTerakhir = [];
$qAuditTerakhir = mysqli_query(
    $conn,
    "SELECT id_guru, MAX(waktu) AS terakhir
     FROM audit_log
     WHERE id_guru IS NOT NULL
     GROUP BY id_guru"
);
if ($qAuditTerakhir) {
    while ($row = mysqli_fetch_assoc($qAuditTerakhir)) {
        $auditTerakhir[(int) $row['id_guru']] = $row['terakhir'];
    }
}

$guruTanpaKonten = [];
$guruPerluPerhatian = 0;

foreach ($guruRows as $g) {
    $id = (int) $g['id_guru'];
    if (!isset($perGuru[$id])) continue;

    $s = $perGuru[$id];
    $s['total_konten'] = $s['modul_total'] + $s['video_total'];
    $s['total_akses'] = $s['modul_akses'] + $s['video_akses'];
    $s['masalah'] = $s['file_hilang'] + $s['cover_hilang'] + $s['link_rusak'] + $s['durasi_kosong'];
    $s['terakhir'] = ams_waktu_terbaru([
        $auditTerakhir[$id] ?? null,
        $s['konten_terakhir'],
        $g['created_at'],
    ]);
    $s['perlu_perhatian'] = ($g['role'] === 'guru' && $g['status'] === 'aktif' && $s['total_konten'] === 0) || $s['masalah'] > 0;

    if ($g['role'] === 'guru' && $g['status'] === 'aktif' && $s['total_konten'] === 0) {
        $guruTanpaKonten[] = $g;
    }

    if ($g['role'] === 'guru' && $g['status'] === 'aktif' && $s['perlu_perhatian']) {
        $guruPerluPerhatian++;
    }

    $perGuru[$id] = $s;
}

/* =========================================================
   ANTREAN PERSETUJUAN
   ========================================================= */

$antrean = [];

foreach ($modulRows as $m) {
    if (($m['status'] ?? '') !== 'pending') continue;
    $antrean[] = [
        'jenis'  => 'Modul',
        'judul'  => (string) ($m['judul_modul'] ?? '-'),
        'guru'   => (string) ($m['nama_guru'] ?? '-'),
        'kelas'  => (string) ($m['nama_kelas'] ?? 'Tanpa kelas'),
        'waktu'  => (string) ($m['updated_at'] ?: $m['created_at']),
    ];
}

foreach ($videoRows as $v) {
    if (($v['status'] ?? '') !== 'pending') continue;
    $antrean[] = [
        'jenis'  => 'Video',
        'judul'  => (string) ($v['judul_video'] ?? '-'),
        'guru'   => (string) ($v['nama_guru'] ?? '-'),
        'kelas'  => (string) ($v['nama_kelas'] ?? 'Tanpa kelas'),
        'waktu'  => (string) ($v['created_at'] ?? ''),
    ];
}

usort($antrean, static fn($a, $b) => strtotime($a['waktu']) <=> strtotime($b['waktu']));

$antreanTertuaHari = 0;
foreach ($antrean as $a) {
    $antreanTertuaHari = max($antreanTertuaHari, ams_hari($a['waktu']));
}

/* =========================================================
   AKTIVITAS & KEAMANAN LOGIN
   ========================================================= */

$auditStat = ['total' => 0, 'hari' => 0, 'pekan' => 0];
$qAuditStat = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(DATE(waktu) = CURDATE()), 0) AS hari,
        COALESCE(SUM(waktu >= (NOW() - INTERVAL 7 DAY)), 0) AS pekan
     FROM audit_log"
);
if ($qAuditStat && $row = mysqli_fetch_assoc($qAuditStat)) {
    $auditStat = [
        'total' => (int) $row['total'],
        'hari'  => (int) $row['hari'],
        'pekan' => (int) $row['pekan'],
    ];
}

$logTerbaru = [];
$qLog = mysqli_query(
    $conn,
    "SELECT aksi, jenis, judul, nama_guru, keterangan, waktu
     FROM audit_log
     ORDER BY waktu DESC, id_log DESC
     LIMIT 8"
);
if ($qLog) {
    while ($row = mysqli_fetch_assoc($qLog)) {
        $logTerbaru[] = $row;
    }
}

$aksiTeratas = [];
$qAksi = mysqli_query(
    $conn,
    "SELECT aksi, COUNT(*) AS jml
     FROM audit_log
     WHERE waktu >= (NOW() - INTERVAL 7 DAY)
     GROUP BY aksi
     ORDER BY jml DESC
     LIMIT 5"
);
if ($qAksi) {
    while ($row = mysqli_fetch_assoc($qAksi)) {
        $aksiTeratas[] = $row;
    }
}

$loginStat = ['total' => 0, 'sukses' => 0, 'gagal' => 0, 'gagal_hari' => 0];
$qLoginStat = mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS total,
        COALESCE(SUM(berhasil = 1), 0) AS sukses,
        COALESCE(SUM(berhasil = 0), 0) AS gagal,
        COALESCE(SUM(berhasil = 0 AND DATE(waktu) = CURDATE()), 0) AS gagal_hari
     FROM login_attempt
     WHERE waktu >= (NOW() - INTERVAL 7 DAY)"
);
if ($qLoginStat && $row = mysqli_fetch_assoc($qLoginStat)) {
    $loginStat = [
        'total'      => (int) $row['total'],
        'sukses'     => (int) $row['sukses'],
        'gagal'      => (int) $row['gagal'],
        'gagal_hari' => (int) $row['gagal_hari'],
    ];
}

$rasioGagal = $loginStat['total'] > 0
    ? (int) round(($loginStat['gagal'] / $loginStat['total']) * 100)
    : 0;

$gagalUsername = [];
$qGagalUser = mysqli_query(
    $conn,
    "SELECT username, COUNT(*) AS jml, MAX(waktu) AS terakhir
     FROM login_attempt
     WHERE berhasil = 0 AND waktu >= (NOW() - INTERVAL 7 DAY)
     GROUP BY username
     ORDER BY jml DESC, terakhir DESC
     LIMIT 5"
);
if ($qGagalUser) {
    while ($row = mysqli_fetch_assoc($qGagalUser)) {
        $gagalUsername[] = $row;
    }
}

$gagalIp = [];
$qGagalIp = mysqli_query(
    $conn,
    "SELECT ip, COUNT(*) AS jml, MAX(waktu) AS terakhir
     FROM login_attempt
     WHERE berhasil = 0 AND waktu >= (NOW() - INTERVAL 7 DAY)
     GROUP BY ip
     ORDER BY jml DESC, terakhir DESC
     LIMIT 5"
);
if ($qGagalIp) {
    while ($row = mysqli_fetch_assoc($qGagalIp)) {
        $gagalIp[] = $row;
    }
}

/* =========================================================
   SEBARAN KONTEN PER KELAS
   ========================================================= */

$kelasRows = [];
$qKelas = mysqli_query(
    $conn,
    "SELECT
        k.id_kelas,
        k.nama_kelas,
        k.tingkat,
        COALESCE(m.total, 0) AS modul_total,
        COALESCE(m.pub, 0) AS modul_publish,
        COALESCE(v.total, 0) AS video_total,
        COALESCE(v.pub, 0) AS video_publish,
        COALESCE(v.views, 0) AS video_views
     FROM kelas k
     LEFT JOIN (
        SELECT id_kelas, COUNT(*) AS total, SUM(status = 'publish') AS pub
        FROM modul
        GROUP BY id_kelas
     ) m ON m.id_kelas = k.id_kelas
     LEFT JOIN (
        SELECT id_kelas, COUNT(*) AS total, SUM(status = 'publish') AS pub, COALESCE(SUM(jumlah_view), 0) AS views
        FROM video
        GROUP BY id_kelas
     ) v ON v.id_kelas = k.id_kelas
     ORDER BY k.id_kelas ASC"
);
if ($qKelas) {
    while ($row = mysqli_fetch_assoc($qKelas)) {
        $kelasRows[] = $row;
    }
}

/* =========================================================
   PERMINTAAN RESET PASSWORD
   ========================================================= */

$resetPending = 0;
$qResetPending = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS t FROM password_reset WHERE status IN ('pending', 'siap')"
);
if ($qResetPending && $xReset = mysqli_fetch_assoc($qResetPending)) {
    $resetPending = (int) $xReset['t'];
}

/* Admin aktif yang belum mengaktifkan 2FA. */
$adminTanpa2fa = 0;
$qAdminTanpa2fa = mysqli_query(
    $conn,
    "SELECT COUNT(*) AS t
     FROM guru
     WHERE role = 'admin' AND status = 'aktif' AND totp_enabled = 0"
);
if ($qAdminTanpa2fa && $x2fa = mysqli_fetch_assoc($qAdminTanpa2fa)) {
    $adminTanpa2fa = (int) $x2fa['t'];
}

/* =========================================================
   PUSAT TINDAKAN
   ========================================================= */

$tindakan = [];

if ($resetPending > 0) {
    $tindakan[] = [
        'level'  => 'warning',
        'ikon'   => 'fa-key',
        'jumlah' => $resetPending,
        'judul'  => 'Permintaan reset password',
        'ket'    => 'Guru meminta bantuan reset password. Buat tautan sekali pakai.',
        'link'   => panel_url('admin_akun.php') . '#permintaan-reset',
        'aksi'   => 'Proses',
    ];
}

if ($adminTanpa2fa > 0) {
    $tindakan[] = [
        'level'  => 'info',
        'ikon'   => 'fa-shield-halved',
        'jumlah' => $adminTanpa2fa,
        'judul'  => 'Admin belum memakai 2FA',
        'ket'    => 'Aktifkan verifikasi dua langkah untuk melindungi akun admin.',
        'link'   => panel_url('admin_2fa.php'),
        'aksi'   => 'Atur',
    ];
}

if ($guruPending > 0) {
    $tindakan[] = [
        'level'  => 'info',
        'ikon'   => 'fa-user-clock',
        'jumlah' => $guruPending,
        'judul'  => 'Akun menunggu persetujuan',
        'ket'    => 'Pendaftaran guru baru yang belum disetujui.',
        'link'   => panel_url('admin_akun.php'),
        'aksi'   => 'Tinjau',
    ];
}

if ($kontenPending > 0) {
    $tindakan[] = [
        'level'  => 'warning',
        'ikon'   => 'fa-hourglass-half',
        'jumlah' => $kontenPending,
        'judul'  => 'Konten menunggu persetujuan',
        'ket'    => $antreanTertuaHari > 0
            ? 'Antrean terlama sudah ' . $antreanTertuaHari . ' hari.'
            : 'Ada konten baru yang perlu diputuskan.',
        'link'   => panel_url('admin_konten.php'),
        'aksi'   => 'Proses',
    ];
}

if (count($fileHilang) > 0) {
    $tindakan[] = [
        'level'  => 'danger',
        'ikon'   => 'fa-file-circle-xmark',
        'jumlah' => count($fileHilang),
        'judul'  => 'Modul tanpa file PDF',
        'ket'    => 'File modul tidak ditemukan di storage, siswa gagal membukanya.',
        'link'   => panel_url('admin_modul.php'),
        'aksi'   => 'Periksa',
    ];
}

if (count($linkRusak) > 0) {
    $tindakan[] = [
        'level'  => 'danger',
        'ikon'   => 'fa-link-slash',
        'jumlah' => count($linkRusak),
        'judul'  => 'Link YouTube tidak valid',
        'ket'    => 'Video tidak dapat diputar karena link kosong atau rusak.',
        'link'   => panel_url('admin_video.php'),
        'aksi'   => 'Periksa',
    ];
}

if (count($coverHilang) > 0) {
    $tindakan[] = [
        'level'  => 'warning',
        'ikon'   => 'fa-image',
        'jumlah' => count($coverHilang),
        'judul'  => 'Modul tanpa cover',
        'ket'    => 'Kartu modul akan memakai gambar placeholder.',
        'link'   => panel_url('admin_modul.php'),
        'aksi'   => 'Lihat',
    ];
}

if (count($durasiKosong) > 0) {
    $tindakan[] = [
        'level'  => 'info',
        'ikon'   => 'fa-clock',
        'jumlah' => count($durasiKosong),
        'judul'  => 'Durasi video belum diisi',
        'ket'    => 'Informasi durasi membantu siswa memperkirakan waktu belajar.',
        'link'   => panel_url('admin_video.php'),
        'aksi'   => 'Lengkapi',
    ];
}

if (count($guruTanpaKonten) > 0) {
    $tindakan[] = [
        'level'  => 'warning',
        'ikon'   => 'fa-user-slash',
        'jumlah' => count($guruTanpaKonten),
        'judul'  => 'Guru aktif belum punya konten',
        'ket'    => 'Akun sudah aktif tetapi belum mengunggah modul atau video.',
        'link'   => panel_url('admin_akun.php'),
        'aksi'   => 'Lihat',
    ];
}

if ($kontenDitolak > 0) {
    $tindakan[] = [
        'level'  => 'info',
        'ikon'   => 'fa-ban',
        'jumlah' => $kontenDitolak,
        'judul'  => 'Konten pernah ditolak',
        'ket'    => 'Konten yang perlu diperbaiki guru sebelum diajukan lagi.',
        'link'   => panel_url('admin_modul.php'),
        'aksi'   => 'Tinjau',
    ];
}

if ($tanpaKelas > 0) {
    $tindakan[] = [
        'level'  => 'info',
        'ikon'   => 'fa-diagram-project',
        'jumlah' => $tanpaKelas,
        'judul'  => 'Konten tanpa kelas',
        'ket'    => 'Konten tidak akan muncul pada halaman kelas tertentu.',
        'link'   => panel_url('admin_modul.php'),
        'aksi'   => 'Rapikan',
    ];
}

if ($tanpaGuru > 0) {
    $tindakan[] = [
        'level'  => 'danger',
        'ikon'   => 'fa-user-xmark',
        'jumlah' => $tanpaGuru,
        'judul'  => 'Konten tanpa pemilik',
        'ket'    => 'Data konten tidak terhubung ke akun guru.',
        'link'   => panel_url('admin_modul.php'),
        'aksi'   => 'Periksa',
    ];
}

$esc = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Monitoring Sistem | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/guru.css">
    <link rel="stylesheet" href="style/admin.css">
    <link rel="stylesheet" href="style/admin_monitoring.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
<div class="layout">
    <?php
    $menuAktif = 'monitoring-admin';
    require __DIR__ . '/layout/sidebar.php';
    ?>

    <section class="content">
        <div class="ams-head">
            <div>
                <span class="admin-eyebrow">ADMIN • MONITORING SISTEM</span>
                <h1>Monitoring Sistem</h1>
            </div>
            <div class="ams-live">
                <i class="fa-solid fa-satellite-dish"></i>
                <span>Diperbarui <?= date('d/m/Y H:i'); ?></span>
            </div>
        </div>

        <div class="ams-kpi-grid">
            <div class="ams-kpi">
                <div class="ams-kpi-icon blue"><i class="fa-solid fa-user-check"></i></div>
                <div>
                    <span>Guru Aktif</span>
                    <b><?= ams_angka($guruAktif); ?></b>
                    <small><?= ams_angka($guruPending); ?> menunggu &middot; <?= ams_angka($guruPerluPerhatian); ?> perlu dicek &middot; <?= ams_angka($adminAktif); ?> admin</small>
                </div>
            </div>

            <div class="ams-kpi">
                <div class="ams-kpi-icon green"><i class="fa-solid fa-book-open"></i></div>
                <div>
                    <span>Konten Tayang</span>
                    <b><?= ams_angka($kontenPublish); ?></b>
                    <small><?= ams_angka($kontenDraft); ?> draft &middot; <?= ams_angka($kontenDitolak); ?> ditolak</small>
                </div>
            </div>

            <div class="ams-kpi">
                <div class="ams-kpi-icon orange"><i class="fa-solid fa-hourglass-half"></i></div>
                <div>
                    <span>Menunggu Persetujuan</span>
                    <b><?= ams_angka($kontenPending); ?></b>
                    <small><?= ams_angka($guruPending); ?> akun baru &middot; antrean terlama <?= ams_angka($antreanTertuaHari); ?> hari</small>
                </div>
            </div>

            <div class="ams-kpi">
                <div class="ams-kpi-icon purple"><i class="fa-solid fa-eye"></i></div>
                <div>
                    <span>Total Akses Siswa</span>
                    <b><?= ams_angka($totalAkses); ?></b>
                    <small><?= ams_angka($aksesModul); ?> unduh modul &middot; <?= ams_angka($aksesVideo); ?> tonton video</small>
                </div>
            </div>

            <div class="ams-kpi">
                <div class="ams-kpi-icon red"><i class="fa-solid fa-shield-halved"></i></div>
                <div>
                    <span>Login Gagal (7 Hari)</span>
                    <b><?= ams_angka($loginStat['gagal']); ?></b>
                    <small>dari <?= ams_angka($loginStat['total']); ?> percobaan login</small>
                </div>
            </div>
        </div>

        <div class="ams-card">
            <div class="ams-card-head">
                <div>
                    <h2><i class="fa-solid fa-list-check"></i> Pusat Tindakan</h2>
                </div>
                <span class="ams-count-pill"><?= ams_angka(count($tindakan)); ?> item</span>
            </div>

            <?php if (!empty($tindakan)): ?>
                <div class="ams-action-grid">
                    <?php foreach ($tindakan as $t): ?>
                        <a class="ams-action <?= $esc($t['level']); ?>" href="<?= $esc($t['link']); ?>">
                            <div class="ams-action-icon"><i class="fa-solid <?= $esc($t['ikon']); ?>"></i></div>
                            <div class="ams-action-body">
                                <span class="ams-action-level">
                                    <?= $t['level'] === 'danger' ? 'Prioritas tinggi' : ($t['level'] === 'warning' ? 'Perlu perhatian' : 'Informasi'); ?>
                                </span>
                                <b><?= ams_angka($t['jumlah']); ?></b>
                                <h3><?= $esc($t['judul']); ?></h3>
                                <p><?= $esc($t['ket']); ?></p>
                            </div>
                            <span class="ams-action-link"><?= $esc($t['aksi']); ?> <i class="fa-solid fa-arrow-right"></i></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="ams-empty ams-empty-success">
                    <i class="fa-solid fa-circle-check"></i>
                    <b>Sistem dalam kondisi baik</b>
                    <span>Tidak ada antrean atau masalah data yang perlu ditindak.</span>
                </div>
            <?php endif; ?>

            <?php if (!empty($antrean)): ?>
                <div class="ams-list-label">ANTREAN TERLAMA</div>
                <div class="ams-mini-list">
                    <?php foreach (array_slice($antrean, 0, 5) as $a): ?>
                        <div class="ams-mini-row">
                            <span>
                                <i class="fa-solid <?= $a['jenis'] === 'Modul' ? 'fa-book' : 'fa-video'; ?>"></i>
                                <?= $esc($a['judul']); ?>
                                <em>&middot; <?= $esc($a['guru']); ?></em>
                            </span>
                            <b><?= ams_angka(ams_hari($a['waktu'])); ?> hari</b>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="ams-card">
            <div class="ams-card-head">
                <div>
                    <h2><i class="fa-solid fa-users-viewfinder"></i> Kinerja Guru</h2>
                </div>
                <div class="ams-tools">
                    <div class="ams-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="search" id="amsCariGuru" placeholder="Cari nama, username, mapel...">
                    </div>
                    <label class="ams-check">
                        <input type="checkbox" id="amsHanyaMasalah">
                        Hanya perlu perhatian
                    </label>
                </div>
            </div>

            <div class="ams-table-wrap">
                <table class="ams-table" id="amsTabelGuru">
                    <thead>
                        <tr>
                            <th>GURU</th>
                            <th>STATUS</th>
                            <th>MODUL</th>
                            <th>VIDEO</th>
                            <th>AKSES</th>
                            <th>AKTIVITAS TERAKHIR</th>
                            <th>KONDISI</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($guruRows as $g): ?>
                        <?php
                        $id = (int) $g['id_guru'];
                        $s = $perGuru[$id] ?? null;
                        if ($s === null) continue;

                        [$statusLabel, $statusKelas] = ams_status_akun((string) $g['status']);

                        $catatan = [];
                        if ($g['role'] === 'guru' && $g['status'] === 'aktif' && $s['total_konten'] === 0) $catatan[] = 'Belum punya konten';
                        if ($s['file_hilang'] > 0) $catatan[] = $s['file_hilang'] . ' file hilang';
                        if ($s['link_rusak'] > 0) $catatan[] = $s['link_rusak'] . ' link rusak';
                        if ($s['cover_hilang'] > 0) $catatan[] = $s['cover_hilang'] . ' cover hilang';
                        if ($s['durasi_kosong'] > 0) $catatan[] = $s['durasi_kosong'] . ' durasi kosong';
                        $catatanText = implode(' · ', $catatan);
                        ?>
                        <tr data-cari="<?= $esc($g['nama_guru'] . ' ' . $g['username'] . ' ' . ($g['mata_pelajaran'] ?? '') . ' ' . ($g['email'] ?? '')); ?>"
                            data-masalah="<?= $s['perlu_perhatian'] ? '1' : '0'; ?>">
                            <td>
                                <div class="ams-guru">
                                    <div class="ams-avatar"><?= $esc(strtoupper(mb_substr((string) $g['nama_guru'], 0, 1))); ?></div>
                                    <div>
                                        <b><?= $esc($g['nama_guru']); ?></b>
                                        <small>@<?= $esc($g['username']); ?><?= $g['role'] === 'admin' ? ' · Admin' : ''; ?></small>
                                    </div>
                                </div>
                            </td>
                            <td><span class="ams-badge <?= $esc($statusKelas); ?>"><?= $esc($statusLabel); ?></span></td>
                            <td>
                                <div class="ams-num">
                                    <b><?= ams_angka($s['modul_total']); ?></b>
                                    <small><?= ams_angka($s['modul_publish']); ?> tayang &middot; <?= ams_angka($s['modul_pending']); ?> pending</small>
                                </div>
                            </td>
                            <td>
                                <div class="ams-num">
                                    <b><?= ams_angka($s['video_total']); ?></b>
                                    <small><?= ams_angka($s['video_publish']); ?> tayang &middot; <?= ams_angka($s['video_pending']); ?> pending</small>
                                </div>
                            </td>
                            <td>
                                <div class="ams-num">
                                    <b><?= ams_angka($s['total_akses']); ?></b>
                                    <small><?= ams_angka($s['modul_akses']); ?> unduh &middot; <?= ams_angka($s['video_akses']); ?> tonton</small>
                                </div>
                            </td>
                            <td class="ams-muted"><?= $esc(ams_waktu($s['terakhir'])); ?></td>
                            <td>
                                <?php if ($s['perlu_perhatian']): ?>
                                    <span class="ams-badge masalah"><i class="fa-solid fa-triangle-exclamation"></i> Perlu dicek</span>
                                    <small class="ams-warning-text" title="<?= $esc($catatanText); ?>"><?= $esc($catatanText); ?></small>
                                <?php else: ?>
                                    <span class="ams-badge sehat"><i class="fa-solid fa-circle-check"></i> Sehat</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <p class="ams-empty" id="amsGuruKosong" hidden>Tidak ada guru yang cocok dengan filter.</p>
            </div>
        </div>

        <div class="ams-two-col">
            <div class="ams-card">
                <div class="ams-card-head">
                    <div>
                        <h2><i class="fa-solid fa-clock-rotate-left"></i> Aktivitas Terbaru</h2>
                        <p><?= ams_angka($auditStat['hari']); ?> aktivitas hari ini &middot; <?= ams_angka($auditStat['pekan']); ?> dalam 7 hari.</p>
                    </div>
                    <a class="ams-link" href="<?= $esc(panel_url('admin_riwayat.php')); ?>">
                        Riwayat <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                <?php if (!empty($logTerbaru)): ?>
                    <div class="ams-feed">
                        <?php foreach ($logTerbaru as $log): ?>
                            <div class="ams-feed-item">
                                <div class="ams-feed-icon <?= $esc(ams_warna_aksi((string) $log['aksi'])); ?>">
                                    <i class="fa-solid <?= $esc(ams_ikon_aksi((string) $log['aksi'])); ?>"></i>
                                </div>
                                <div class="ams-feed-text">
                                    <b>
                                        <?= $esc($log['nama_guru'] ?: 'Sistem'); ?>
                                        <span><?= $esc(ams_label_aksi((string) $log['aksi'])); ?></span>
                                    </b>
                                    <p><?= $esc($log['judul'] ?: ($log['keterangan'] ?: '-')); ?></p>
                                    <small><?= $esc(ams_waktu($log['waktu'])); ?></small>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="ams-empty">Belum ada aktivitas tercatat.</p>
                <?php endif; ?>

                <?php if (!empty($aksiTeratas)): ?>
                    <div class="ams-list-label">AKSI TERBANYAK (7 HARI)</div>
                    <div class="ams-mini-list">
                        <?php foreach ($aksiTeratas as $aksi): ?>
                            <div class="ams-mini-row">
                                <span><?= $esc(ams_label_aksi((string) $aksi['aksi'])); ?></span>
                                <b><?= ams_angka($aksi['jml']); ?></b>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="ams-card">
                <div class="ams-card-head">
                    <div>
                        <h2><i class="fa-solid fa-shield-halved"></i> Keamanan Login</h2>
                        <p>Percobaan login 7 hari terakhir.</p>
                    </div>
                    <span class="ams-badge <?= $loginStat['gagal'] > 0 ? 'masalah' : 'sehat'; ?>">
                        <?= $loginStat['gagal'] > 0 ? 'Ada percobaan gagal' : 'Aman'; ?>
                    </span>
                </div>

                <div class="ams-security-stats">
                    <div class="ams-security-stat">
                        <b><?= ams_angka($loginStat['total']); ?></b>
                        <span>Total percobaan</span>
                    </div>
                    <div class="ams-security-stat danger">
                        <b><?= ams_angka($loginStat['gagal']); ?></b>
                        <span>Gagal</span>
                    </div>
                    <div class="ams-security-stat">
                        <b><?= ams_angka($loginStat['sukses']); ?></b>
                        <span>Berhasil</span>
                    </div>
                </div>

                <p class="ams-security-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <?= ams_angka($rasioGagal); ?>% percobaan gagal.
                    <?= ams_angka($loginStat['gagal_hari']); ?> kegagalan terjadi hari ini.
                </p>

                <div class="ams-list-label">USERNAME PALING SERING GAGAL</div>
                <?php if (!empty($gagalUsername)): ?>
                    <div class="ams-mini-list">
                        <?php foreach ($gagalUsername as $item): ?>
                            <div class="ams-mini-row">
                                <span><i class="fa-solid fa-user"></i> <?= $esc($item['username']); ?></span>
                                <b><?= ams_angka($item['jml']); ?>x</b>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="ams-empty">Tidak ada login gagal.</p>
                <?php endif; ?>

                <div class="ams-list-label">IP PALING SERING GAGAL</div>
                <?php if (!empty($gagalIp)): ?>
                    <div class="ams-mini-list">
                        <?php foreach ($gagalIp as $item): ?>
                            <div class="ams-mini-row">
                                <span><i class="fa-solid fa-location-dot"></i> <?= $esc($item['ip']); ?></span>
                                <b><?= ams_angka($item['jml']); ?>x</b>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="ams-empty">Tidak ada IP dengan login gagal.</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="ams-card">
            <div class="ams-card-head">
                <div>
                    <h2><i class="fa-solid fa-layer-group"></i> Sebaran Konten per Kelas</h2>
                </div>
                <span class="ams-count-pill"><?= ams_angka(count($kelasRows)); ?> kelas</span>
            </div>

            <?php if (!empty($kelasRows)): ?>
                <div class="ams-table-wrap">
                    <table class="ams-table ams-table-kelas">
                        <thead>
                            <tr>
                                <th>KELAS</th>
                                <th>MODUL TAYANG</th>
                                <th>VIDEO TAYANG</th>
                                <th>TAYANGAN VIDEO</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($kelasRows as $k): ?>
                            <?php
                            $modulPub = (int) $k['modul_publish'];
                            $videoPub = (int) $k['video_publish'];
                            $lengkap = $modulPub > 0 && $videoPub > 0;
                            ?>
                            <tr>
                                <td>
                                    <b><?= $esc($k['nama_kelas']); ?></b>
                                    <?php if (!empty($k['tingkat'])): ?>
                                        <small>Tingkat <?= $esc($k['tingkat']); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><div class="ams-num"><b><?= ams_angka($modulPub); ?></b><small>dari <?= ams_angka($k['modul_total']); ?> modul</small></div></td>
                                <td><div class="ams-num"><b><?= ams_angka($videoPub); ?></b><small>dari <?= ams_angka($k['video_total']); ?> video</small></div></td>
                                <td><b><?= ams_angka($k['video_views']); ?></b></td>
                                <td>
                                    <span class="ams-badge <?= $lengkap ? 'sehat' : 'pending'; ?>">
                                        <i class="fa-solid <?= $lengkap ? 'fa-circle-check' : 'fa-circle-exclamation'; ?>"></i>
                                        <?= $lengkap ? 'Lengkap' : 'Perlu dilengkapi'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="ams-empty">Belum ada data kelas.</p>
            <?php endif; ?>

            <?php if ($tanpaKelas > 0): ?>
                <p class="ams-note">
                    <i class="fa-solid fa-circle-info"></i>
                    <?= ams_angka($tanpaKelas); ?> konten belum memiliki kelas sehingga tidak tampil pada halaman kelas tertentu.
                </p>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
    (function () {
        const cari = document.getElementById('amsCariGuru');
        const hanya = document.getElementById('amsHanyaMasalah');
        const tabel = document.getElementById('amsTabelGuru');
        const kosong = document.getElementById('amsGuruKosong');

        if (!cari || !hanya || !tabel || !kosong) return;

        const baris = Array.from(tabel.querySelectorAll('tbody tr'));

        function terapkanFilter() {
            const kata = (cari.value || '').toLowerCase().trim();
            const hanyaMasalah = hanya.checked;
            let tampil = 0;

            baris.forEach(function (row) {
                const teks = (row.dataset.cari || '').toLowerCase();
                const masalah = row.dataset.masalah === '1';
                const cocok = (kata === '' || teks.includes(kata)) && (!hanyaMasalah || masalah);

                row.style.display = cocok ? '' : 'none';
                if (cocok) tampil++;
            });

            kosong.hidden = tampil !== 0;
        }

        cari.addEventListener('input', terapkanFilter);
        hanya.addEventListener('change', terapkanFilter);
    })();
</script>
</body>
</html>

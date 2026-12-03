<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

riwayat_bersihkan($conn);

$q       = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80);
$fAksi   = (string) ($_GET['aksi'] ?? '');
$fJenis  = (string) ($_GET['jenis'] ?? '');
$perHal  = 20;
$hal     = max(1, (int) ($_GET['hal'] ?? 1));

$daftarAksi = [
    'tambah'        => 'Menambah',
    'ubah'          => 'Mengubah',
    'hapus'         => 'Menghapus',
    'setujui_akun'  => 'Menyetujui akun',
    'tolak_akun'    => 'Menolak akun',
    'jadikan_admin' => 'Jadikan Admin',
    'jadikan_guru'  => 'Jadikan Guru',
    'publish_konten'=> 'Menyetujui Konten',
    'tolak_konten'  => 'Menolak Konten',
    'minta_reset_password' => 'Minta Reset Password',
    'buat_tautan_reset'    => 'Membuat Tautan Reset',
    'reset_password'       => 'Reset Password',
    'aktifkan_2fa'         => 'Mengaktifkan 2FA',
    'nonaktifkan_2fa'      => 'Menonaktifkan 2FA',
    'verifikasi_2fa'       => 'Verifikasi 2FA',
    'pemulihan_2fa'        => 'Pemulihan 2FA',
    'gagal_2fa'            => 'Gagal 2FA',
    'regenerasi_kode_pemulihan' => 'Membuat Ulang Kode Pemulihan',
    'reset_2fa_darurat'    => 'Reset 2FA Darurat',
];

if ($fAksi !== '' && !array_key_exists($fAksi, $daftarAksi)) {
    $fAksi = '';
}
if ($fJenis !== '' && !in_array($fJenis, ['modul', 'video', 'guru'], true)) {
    $fJenis = '';
}

$where  = [];
$params = [];
$types  = '';

if ($q !== '') {
    $where[]  = "(judul LIKE ? OR nama_guru LIKE ? OR keterangan LIKE ?)";
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
    $types   .= 'sss';
}
if ($fAksi !== '') {
    $where[]  = "aksi = ?";
    $params[] = $fAksi;
    $types   .= 's';
}
if ($fJenis !== '') {
    $where[]  = "jenis = ?";
    $params[] = $fJenis;
    $types   .= 's';
}

$sqlWhere = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM audit_log $sqlWhere");
if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$resTotal = mysqli_stmt_get_result($stmt);
$totalRow = mysqli_fetch_assoc($resTotal);
$total    = (int) ($totalRow['total'] ?? 0);
mysqli_stmt_close($stmt);

$jmlHal = max(1, (int) ceil($total / $perHal));
if ($hal > $jmlHal) {
    $hal = $jmlHal;
}
$offset = ($hal - 1) * $perHal;

$stmt = mysqli_prepare($conn, "SELECT * FROM audit_log $sqlWhere ORDER BY waktu DESC, id_log DESC LIMIT ? OFFSET ?");
if ($params) {
    $params2 = array_merge($params, [$perHal, $offset]);
    mysqli_stmt_bind_param($stmt, $types . 'ii', ...$params2);
} else {
    mysqli_stmt_bind_param($stmt, 'ii', $perHal, $offset);
}
mysqli_stmt_execute($stmt);
$hasilRiwayat = mysqli_stmt_get_result($stmt);
$barisLog = [];
while ($r = mysqli_fetch_assoc($hasilRiwayat)) {
    $barisLog[] = $r;
}
mysqli_stmt_close($stmt);

$statTotal = 0;
$statHari  = 0;
$statPekan = 0;

$r1 = mysqli_query($conn, "SELECT COUNT(*) AS t FROM audit_log");
if ($r1 && $x = mysqli_fetch_assoc($r1)) {
    $statTotal = (int) $x['t'];
}
$r2 = mysqli_query($conn, "SELECT COUNT(*) AS t FROM audit_log WHERE DATE(waktu) = CURDATE()");
if ($r2 && $x = mysqli_fetch_assoc($r2)) {
    $statHari = (int) $x['t'];
}
$r3 = mysqli_query($conn, "SELECT COUNT(*) AS t FROM audit_log WHERE waktu >= (NOW() - INTERVAL 7 DAY)");
if ($r3 && $x = mysqli_fetch_assoc($r3)) {
    $statPekan = (int) $x['t'];
}

function badgeAksi(string $aksi): array
{
    return match ($aksi) {
        'setujui_akun', 'publish_konten', 'tambah', 'buat_tautan_reset' => ['sukses', 'fa-circle-check'],
        'tolak_akun', 'tolak_konten', 'hapus'     => ['danger', 'fa-circle-xmark'],
        'jadikan_admin', 'jadikan_guru', 'ubah'   => ['netral', 'fa-rotate'],
        'minta_reset_password', 'reset_password'  => ['netral', 'fa-key'],
        'aktifkan_2fa', 'verifikasi_2fa', 'pemulihan_2fa', 'regenerasi_kode_pemulihan' => ['sukses', 'fa-shield-halved'],
        'nonaktifkan_2fa', 'gagal_2fa', 'reset_2fa_darurat' => ['danger', 'fa-shield-slash'],
        default                                   => ['netral', 'fa-circle-info'],
    };
}

function badgeJenis(string $jenis): string
{
    return match ($jenis) {
        'modul' => 'modul',
        'video' => 'video',
        'guru'  => 'guru',
        default => 'lain',
    };
}

function labelJenis(string $jenis): string
{
    return match ($jenis) {
        'modul' => 'Modul',
        'video' => 'Video',
        'guru'  => 'Akun Guru',
        default => ucfirst($jenis ?: '-'),
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Riwayat Aktivitas | D-SPORT LIB</title>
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
        $menuAktif = 'riwayat';
        require __DIR__ . '/layout/sidebar.php';
        ?>

        <section class="content">
            <div class="admin-head">
                <div>
                    <span class="admin-eyebrow">ADMIN • RIWAYAT AKTIVITAS</span>
                    <h1>Riwayat Aktivitas</h1>
                </div>
                <div class="admin-head-stats">
                    <div class="ahs-item"><b><?= number_format($statTotal); ?></b><span>Total</span></div>
                    <div class="ahs-item"><b><?= number_format($statHari); ?></b><span>Hari Ini</span></div>
                    <div class="ahs-item"><b><?= number_format($statPekan); ?></b><span>7 Hari</span></div>
                </div>
            </div>

            <div class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2>Daftar Aktivitas</h2>
                    </div>
                    <span><?= number_format($total); ?> catatan ditemukan</span>
                </div>

                <form method="GET" action="<?= htmlspecialchars(panel_url('admin_riwayat.php'), ENT_QUOTES, 'UTF-8'); ?>" class="riwayat-filter">
                    <div class="rf-search">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" name="q" value="<?= htmlspecialchars($q); ?>" placeholder="Cari judul, nama guru, atau keterangan...">
                    </div>
                    <div class="rf-select">
                        <select name="aksi">
                            <option value="">Semua Aksi</option>
                            <?php foreach ($daftarAksi as $nilai => $label): ?>
                                <option value="<?= htmlspecialchars($nilai); ?>" <?= $fAksi === $nilai ? 'selected' : ''; ?>><?= htmlspecialchars($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="rf-select">
                        <select name="jenis">
                            <option value="">Semua Jenis</option>
                            <option value="modul" <?= $fJenis === 'modul' ? 'selected' : ''; ?>>Modul</option>
                            <option value="video" <?= $fJenis === 'video' ? 'selected' : ''; ?>>Video</option>
                            <option value="guru"  <?= $fJenis === 'guru'  ? 'selected' : ''; ?>>Akun Guru</option>
                        </select>
                    </div>
                    <button type="submit" class="admin-btn neutral"><i class="fa-solid fa-filter"></i> Terapkan</button>
                    <?php if ($q !== '' || $fAksi !== '' || $fJenis !== ''): ?>
                        <a href="<?= htmlspecialchars(panel_url('admin_riwayat.php'), ENT_QUOTES, 'UTF-8'); ?>" class="admin-btn neutral rf-reset"><i class="fa-solid fa-rotate-left"></i> Reset</a>
                    <?php endif; ?>
                </form>

                <?php if (count($barisLog) === 0): ?>
                    <div class="admin-kosong">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                        <h3>Belum ada catatan</h3>
                        <p>Aktivitas akan muncul otomatis setelah ada aksi di sistem.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>WAKTU</th>
                                    <th>GURU</th>
                                    <th>AKSI</th>
                                    <th>JENIS</th>
                                    <th>JUDUL / ITEM</th>
                                    <th>KETERANGAN</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($barisLog as $log): ?>
                                <?php
                                [$bKelas, $bIcon] = badgeAksi($log['aksi'] ?? '');
                                $jKelas = badgeJenis($log['jenis'] ?? '');
                                $jLabel = labelJenis($log['jenis'] ?? '');
                                $aksiLabel = $daftarAksi[$log['aksi'] ?? ''] ?? ucwords(str_replace('_', ' ', $log['aksi'] ?? '-'));
                                ?>
                                <tr>
                                    <td>
                                        <div class="admin-guru">
                                            <div class="admin-avatar"><i class="fa-regular fa-clock"></i></div>
                                            <div>
                                                <b><?= !empty($log['waktu']) ? htmlspecialchars(date('d M Y', strtotime($log['waktu']))) : '-'; ?></b>
                                                <small><?= !empty($log['waktu']) ? htmlspecialchars(date('H:i:s', strtotime($log['waktu']))) : '-'; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?= htmlspecialchars($log['nama_guru'] ?: '-'); ?></td>
                                    <td><span class="rw-badge <?= $bKelas; ?>"><i class="fa-solid <?= $bIcon; ?>"></i> <?= htmlspecialchars($aksiLabel); ?></span></td>
                                    <td><span class="rw-jenis <?= $jKelas; ?>"><?= htmlspecialchars($jLabel); ?></span></td>
                                    <td>
                                        <div>
                                            <b><?= htmlspecialchars($log['judul'] ?: '-'); ?></b>
                                            <?php if (!empty($log['id_item'])): ?>
                                                <div class="rw-id">ID: <?= (int) $log['id_item']; ?></div>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><span class="rw-ket"><?= htmlspecialchars($log['keterangan'] ?: '-'); ?></span></td>
                                    <td><span class="rw-ip"><?= htmlspecialchars($log['ip'] ?: '-'); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($jmlHal > 1): ?>
                        <div class="rw-pagination">
                            <?php
                            $qs = $_GET;
                            for ($i = 1; $i <= $jmlHal; $i++) {
                                $qs['hal'] = $i;
                                $url = panel_url('admin_riwayat.php', $qs);
                                if ($i === $hal) {
                                    echo '<span class="rw-page aktif">' . $i . '</span>';
                                } else {
                                    echo '<a class="rw-page" href="' . htmlspecialchars($url) . '">' . $i . '</a>';
                                }
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</body>
</html>

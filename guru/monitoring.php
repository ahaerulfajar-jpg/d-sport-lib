<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/youtube_helper.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
$id_guru   = (int) $_SESSION['id_guru'];
$nama_guru = $_SESSION['nama_guru'] ?? 'Guru';
$mapel     = $_SESSION['mapel'] ?? 'Mata Pelajaran';


/* =========================================================
   HELPER
========================================================= */

function angka($n) {
    return number_format((int) $n, 0, ',', '.');
}

function waktu_pantau($datetime) {
    if (!$datetime) return '-';

    $waktu   = strtotime($datetime);
    $selisih = time() - $waktu;

    if ($selisih < 60) return 'Baru saja';
    if ($selisih < 3600) return floor($selisih / 60) . ' menit lalu';
    if ($selisih < 86400) return floor($selisih / 3600) . ' jam lalu';
    if ($selisih < 604800) return floor($selisih / 86400) . ' hari lalu';

    return date('d M Y', $waktu);
}

/* Cek keberadaan file PDF modul di storage server.
   Urutan folder mengikuti lihat_modul.php supaya hasilnya sama. */
function berkas_modul_ada($nama) {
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

/* Cek keberadaan file cover modul (mengikuti lihat_cover.php). */
function berkas_cover_ada($nama) {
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


/* =========================================================
   AMBIL DATA KONTEN MILIK GURU YANG LOGIN
========================================================= */

// --- Modul ---
$modul_list = [];

$stmt = mysqli_prepare($conn, "
    SELECT
        m.id_modul,
        m.judul_modul,
        m.id_kelas,
        m.file_modul,
        m.cover,
        m.status,
        COALESCE(m.jumlah_download, 0) AS jumlah_download,
        m.updated_at,
        k.nama_kelas
    FROM modul m
    LEFT JOIN kelas k ON k.id_kelas = m.id_kelas
    WHERE m.id_guru = ?
    ORDER BY m.updated_at DESC, m.id_modul DESC
");
mysqli_stmt_bind_param($stmt, "i", $id_guru);
mysqli_stmt_execute($stmt);
$hasil_modul = mysqli_stmt_get_result($stmt);
while ($baris = mysqli_fetch_assoc($hasil_modul)) {
    $modul_list[] = $baris;
}
mysqli_stmt_close($stmt);

// --- Video ---
$video_list = [];

$stmt = mysqli_prepare($conn, "
    SELECT
        v.id_video,
        v.judul_video,
        v.id_kelas,
        v.thumbnail,
        v.link_video,
        v.durasi,
        v.status,
        COALESCE(v.jumlah_view, 0) AS jumlah_view,
        v.created_at,
        k.nama_kelas
    FROM video v
    LEFT JOIN kelas k ON k.id_kelas = v.id_kelas
    WHERE v.id_guru = ?
    ORDER BY v.created_at DESC, v.id_video DESC
");
mysqli_stmt_bind_param($stmt, "i", $id_guru);
mysqli_stmt_execute($stmt);
$hasil_video = mysqli_stmt_get_result($stmt);
while ($baris = mysqli_fetch_assoc($hasil_video)) {
    $video_list[] = $baris;
}
mysqli_stmt_close($stmt);


/* =========================================================
   RINGKASAN + PEMERIKSAAN KESEHATAN KONTEN
========================================================= */

$modul = [
    'total'          => 0,
    'publish'        => 0,
    'draft'          => 0,
    'akses'          => 0,
    'file_hilang'    => [],
    'cover_hilang'   => [],
    'belum_diakses'  => [],
];

foreach ($modul_list as $m) {
    $modul['total']++;

    if ($m['status'] === 'publish') {
        $modul['publish']++;
    } else {
        $modul['draft']++;
    }

    $modul['akses'] += (int) $m['jumlah_download'];

    // File PDF wajib ada, kalau hilang siswa tidak bisa membuka materi.
    if (!berkas_modul_ada($m['file_modul'])) {
        $modul['file_hilang'][] = $m;
    }

    // Cover hanya berpengaruh ke tampilan (ada placeholder otomatis).
    if (!berkas_cover_ada($m['cover'])) {
        $modul['cover_hilang'][] = $m;
    }

    if ($m['status'] === 'publish' && (int) $m['jumlah_download'] === 0) {
        $modul['belum_diakses'][] = $m;
    }
}

$video = [
    'total'           => 0,
    'publish'         => 0,
    'draft'           => 0,
    'view'            => 0,
    'link_rusak'      => [],
    'durasi_kosong'   => [],
    'belum_ditonton'  => [],
];

foreach ($video_list as $v) {
    $video['total']++;

    if ($v['status'] === 'publish') {
        $video['publish']++;
    } else {
        $video['draft']++;
    }

    $video['view'] += (int) $v['jumlah_view'];

    // Link YouTube tidak valid = video tidak bisa diputar siswa.
    if (youtube_video_id((string) $v['link_video']) === '') {
        $video['link_rusak'][] = $v;
    }

    if (trim((string) $v['durasi']) === '') {
        $video['durasi_kosong'][] = $v;
    }

    if ($v['status'] === 'publish' && (int) $v['jumlah_view'] === 0) {
        $video['belum_ditonton'][] = $v;
    }
}

// Skor kesehatan konten: persentase konten yang tidak bermasalah.
$konten_bermasalah = [];

foreach ($modul['file_hilang'] as $m)  $konten_bermasalah['m' . $m['id_modul']] = true;
foreach ($modul['cover_hilang'] as $m) $konten_bermasalah['m' . $m['id_modul']] = true;
foreach ($video['link_rusak'] as $v)   $konten_bermasalah['v' . $v['id_video']] = true;
foreach ($video['durasi_kosong'] as $v) $konten_bermasalah['v' . $v['id_video']] = true;

$total_konten = $modul['total'] + $video['total'];
$jumlah_masalah = count($konten_bermasalah);

$skor_sehat = $total_konten > 0
    ? (int) round(100 - ($jumlah_masalah / $total_konten) * 100)
    : 100;

// Capaian: warna bar + label mengikuti skor.
if ($skor_sehat >= 90) {
    $skor_warna = 'hijau';
    $skor_label = 'Sehat';
} elseif ($skor_sehat >= 70) {
    $skor_warna = 'kuning';
    $skor_label = 'Perlu dicek';
} else {
    $skor_warna = 'merah';
    $skor_label = 'Bermasalah';
}

$total_akses = $modul['akses'] + $video['view'];


/* =========================================================
   DAFTAR MASALAH YANG PERLU DITINDAK
========================================================= */

$masalah = [];

if (count($modul['file_hilang']) > 0) {
    $masalah[] = [
        'level' => 'tinggi',
        'ikon'  => 'fa-file-circle-xmark',
        'judul' => 'Modul tanpa file PDF',
        'ket'   => 'File modul tidak ditemukan di storage, siswa gagal membukanya.',
        'jumlah' => count($modul['file_hilang']),
        'link'  => 'kelolamodul.php',
        'aksi'  => 'Perbaiki',
    ];
}

if (count($video['link_rusak']) > 0) {
    $masalah[] = [
        'level' => 'tinggi',
        'ikon'  => 'fa-link-slash',
        'judul' => 'Link YouTube tidak valid',
        'ket'   => 'Video tidak bisa diputar karena linknya rusak atau kosong.',
        'jumlah' => count($video['link_rusak']),
        'link'  => 'kelolavideo.php',
        'aksi'  => 'Perbaiki',
    ];
}

if (count($modul['cover_hilang']) > 0) {
    $masalah[] = [
        'level' => 'sedang',
        'ikon'  => 'fa-image',
        'judul' => 'Modul tanpa cover',
        'ket'   => 'Cover tidak ditemukan, kartu modul memakai gambar placeholder.',
        'jumlah' => count($modul['cover_hilang']),
        'link'  => 'kelolamodul.php',
        'aksi'  => 'Lihat',
    ];
}

if (count($video['durasi_kosong']) > 0) {
    $masalah[] = [
        'level' => 'rendah',
        'ikon'  => 'fa-clock',
        'judul' => 'Durasi video belum diisi',
        'ket'   => 'Informasi durasi membantu siswa memperkirakan waktu belajar.',
        'jumlah' => count($video['durasi_kosong']),
        'link'  => 'kelolavideo.php',
        'aksi'  => 'Lengkapi',
    ];
}

if ($modul['draft'] > 0) {
    $masalah[] = [
        'level' => 'rendah',
        'ikon'  => 'fa-eye-slash',
        'judul' => 'Modul masih berstatus draft',
        'ket'   => 'Modul draft belum bisa diakses siswa di halaman publik.',
        'jumlah' => $modul['draft'],
        'link'  => 'kelolamodul.php',
        'aksi'  => 'Publish',
    ];
}

if ($video['draft'] > 0) {
    $masalah[] = [
        'level' => 'rendah',
        'ikon'  => 'fa-eye-slash',
        'judul' => 'Video masih berstatus draft',
        'ket'   => 'Video draft belum muncul di halaman Video Pembelajaran.',
        'jumlah' => $video['draft'],
        'link'  => 'kelolavideo.php',
        'aksi'  => 'Publish',
    ];
}


/* =========================================================
   SEBARAN KONTEN PER KELAS
========================================================= */

$per_kelas = [];
$hasil_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas, tingkat FROM kelas ORDER BY id_kelas ASC");

if ($hasil_kelas) {
    while ($k = mysqli_fetch_assoc($hasil_kelas)) {
        $per_kelas[(int) $k['id_kelas']] = [
            'nama'     => $k['nama_kelas'],
            'tingkat'  => $k['tingkat'],
            'modul'    => 0,
            'video'    => 0,
            'tayangan' => 0,
            'publish'  => 0,
        ];
    }
}

foreach ($modul_list as $m) {
    $idk = (int) $m['id_kelas'];
    if (!isset($per_kelas[$idk])) continue;

    $per_kelas[$idk]['modul']++;
    if ($m['status'] === 'publish') $per_kelas[$idk]['publish']++;
}

foreach ($video_list as $v) {
    $idk = (int) $v['id_kelas'];
    if (!isset($per_kelas[$idk])) continue;

    $per_kelas[$idk]['video']++;
    $per_kelas[$idk]['tayangan'] += (int) $v['jumlah_view'];
    if ($v['status'] === 'publish') $per_kelas[$idk]['publish']++;
}

$maks_konten = 1;
foreach ($per_kelas as $k) {
    $maks_konten = max($maks_konten, $k['modul'] + $k['video']);
}


/* =========================================================
   KONTEN TERPOPULER
========================================================= */

$top_video = array_values(array_filter($video_list, fn($v) => $v['status'] === 'publish'));
usort($top_video, fn($a, $b) => (int) $b['jumlah_view'] <=> (int) $a['jumlah_view']);
$top_video = array_slice($top_video, 0, 5);

$top_modul = array_values(array_filter($modul_list, fn($m) => $m['status'] === 'publish'));
usort($top_modul, fn($a, $b) => (int) $b['jumlah_download'] <=> (int) $a['jumlah_download']);
$top_modul = array_slice($top_modul, 0, 5);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Monitoring | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../guru/style/guru.css">
    <link rel="stylesheet" href="../guru/style/monitoring.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>
<div class="layout">

    <?php
    $menuAktif = 'monitoring';
    require __DIR__ . '/layout/sidebar.php';
    ?>

        <section class="content">

            <!-- BANNER -->
            <div class="welcome">
                <div>
                    <span>MONITORING SISTEM</span>
                    <h1>Pantau Konten &amp; Aktivitas Belajar</h1>
                </div>
                <i class="fa-solid fa-chart-simple"></i>
            </div>

            <!-- RINGKASAN -->
            <div class="stats">
                <div class="stat-card">
                    <div class="icon blue"><i class="fa-solid fa-book"></i></div>
                    <div>
                        <span>Modul Ajar</span>
                        <h2><?= angka($modul['total']); ?></h2>
                        <small><?= angka($modul['publish']); ?> tayang &middot; <?= angka($modul['draft']); ?> draft</small>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon green"><i class="fa-solid fa-video"></i></div>
                    <div>
                        <span>Video Pembelajaran</span>
                        <h2><?= angka($video['total']); ?></h2>
                        <small><?= angka($video['publish']); ?> tayang &middot; <?= angka($video['draft']); ?> draft</small>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon purple"><i class="fa-solid fa-eye"></i></div>
                    <div>
                        <span>Total Akses Siswa</span>
                        <h2><?= angka($total_akses); ?></h2>
                        <small><?= angka($modul['akses']); ?> modul dibuka &middot; <?= angka($video['view']); ?> video ditonton</small>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="icon <?= $skor_sehat >= 90 ? 'green' : ($skor_sehat >= 70 ? 'orange' : 'red'); ?>">
                        <i class="fa-solid fa-shield-heart"></i>
                    </div>
                    <div>
                        <span>Kesehatan Konten</span>
                        <h2><?= $skor_sehat; ?>%</h2>
                        <small><?= angka($jumlah_masalah); ?> dari <?= angka($total_konten); ?> konten perlu ditindak</small>
                    </div>
                </div>
            </div>

            <!-- PERLU PERHATIAN -->
            <div class="mon-card">
                <div class="mon-head">
                    <div>
                        <h3><i class="fa-solid fa-triangle-exclamation"></i> Perlu Perhatian</h3>
                    </div>

                    <div class="mon-score <?= $skor_warna; ?>">
                        <div class="mon-score-text">
                            <strong><?= $skor_sehat; ?>%</strong>
                            <span><?= $skor_label; ?></span>
                        </div>
                        <div class="mon-score-bar"><i style="width: <?= $skor_sehat; ?>%"></i></div>
                    </div>
                </div>

                <?php if (!empty($masalah)): ?>
                    <div class="mon-issues">
                        <?php foreach ($masalah as $item): ?>
                            <div class="mon-issue <?= $item['level']; ?>">
                                <div class="mon-issue-icon"><i class="fa-solid <?= $item['ikon']; ?>"></i></div>
                                <div class="mon-issue-text">
                                    <b><?= htmlspecialchars($item['judul']); ?></b>
                                    <span><?= htmlspecialchars($item['ket']); ?></span>
                                </div>
                                <em><?= angka($item['jumlah']); ?></em>
                                <a href="<?= $item['link']; ?>">
                                    <?= $item['aksi']; ?> <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="mon-issue bersih">
                        <div class="mon-issue-icon"><i class="fa-solid fa-circle-check"></i></div>
                        <div class="mon-issue-text">
                            <b>Semua konten sehat</b>
                            <span>Tidak ada masalah file, cover, atau link pada konten Anda.</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- SEBARAN PER KELAS + TERPOPULER -->
            <div class="mon-grid">

                <div class="mon-card">
                    <div class="mon-head">
                        <div>
                            <h3><i class="fa-solid fa-layer-group"></i> Sebaran Konten per Kelas</h3>
                            <p>Pastikan setiap kelas punya materi yang cukup.</p>
                        </div>
                    </div>

                    <?php if (!empty($per_kelas)): ?>
                        <div class="mon-table">
                            <div class="mon-tr mon-th">
                                <span>Kelas</span>
                                <span>Modul</span>
                                <span>Video</span>
                                <span>Ditonton</span>
                            </div>

                            <?php foreach ($per_kelas as $k): ?>
                                <?php $lebar = (int) round((($k['modul'] + $k['video']) / $maks_konten) * 100); ?>
                                <div class="mon-tr">
                                    <span class="mon-kelas">
                                        <b><?= htmlspecialchars($k['nama']); ?></b>
                                        <i><u style="width: <?= $lebar; ?>%"></u></i>
                                    </span>
                                    <span><?= angka($k['modul']); ?></span>
                                    <span><?= angka($k['video']); ?></span>
                                    <span><?= angka($k['tayangan']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="mon-empty">Belum ada data kelas.</p>
                    <?php endif; ?>
                </div>

                <div class="mon-card">
                    <div class="mon-head">
                        <div>
                            <h3><i class="fa-solid fa-fire"></i> Konten Terpopuler</h3>
                        </div>
                    </div>

                    <div class="mon-list-label">VIDEO PALING BANYAK DITONTON</div>

                    <?php if (!empty($top_video)): ?>
                        <div class="mon-rank-list">
                            <?php foreach ($top_video as $i => $v): ?>
                                <div class="mon-rank">
                                    <span class="mon-rank-no"><?= $i + 1; ?></span>
                                    <div>
                                        <b><?= htmlspecialchars($v['judul_video'] ?? '-'); ?></b>
                                        <small><?= htmlspecialchars($v['nama_kelas'] ?? 'Tanpa kelas'); ?></small>
                                    </div>
                                    <em><i class="fa-regular fa-eye"></i> <?= angka($v['jumlah_view']); ?></em>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="mon-empty">Belum ada video yang tayang.</p>
                    <?php endif; ?>

                    <div class="mon-list-label">MODUL PALING BANYAK DIBUKA</div>

                    <?php if (!empty($top_modul)): ?>
                        <div class="mon-rank-list">
                            <?php foreach ($top_modul as $i => $m): ?>
                                <div class="mon-rank">
                                    <span class="mon-rank-no"><?= $i + 1; ?></span>
                                    <div>
                                        <b><?= htmlspecialchars($m['judul_modul'] ?? '-'); ?></b>
                                        <small><?= htmlspecialchars($m['nama_kelas'] ?? 'Tanpa kelas'); ?></small>
                                    </div>
                                    <em><i class="fa-solid fa-file-arrow-down"></i> <?= angka($m['jumlah_download']); ?></em>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="mon-empty">Belum ada modul yang tayang.</p>
                    <?php endif; ?>
                </div>

            </div>

            <!-- BELUM PERNAH DIAKSES -->
            <div class="mon-card">
                <div class="mon-head">
                    <div>
                        <h3><i class="fa-solid fa-circle-question"></i> Konten Belum Pernah Diakses</h3>
                        <p>Sudah tayang, tetapi belum ada siswa yang membuka. Bisa jadi perlu ditinjau ulang judul atau deskripsinya.</p>
                    </div>
                </div>

                <div class="mon-grid-inner">

                    <div>
                        <div class="mon-list-label">MODUL (<?= angka(count($modul['belum_diakses'])); ?>)</div>

                        <?php if (!empty($modul['belum_diakses'])): ?>
                            <div class="mon-plain-list">
                                <?php foreach (array_slice($modul['belum_diakses'], 0, 6) as $m): ?>
                                    <div class="mon-plain">
                                        <i class="fa-solid fa-book"></i>
                                        <div>
                                            <b><?= htmlspecialchars($m['judul_modul'] ?? '-'); ?></b>
                                            <small>
                                                <?= htmlspecialchars($m['nama_kelas'] ?? 'Tanpa kelas'); ?>
                                                &middot; diperbarui <?= htmlspecialchars(waktu_pantau($m['updated_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="mon-empty">Semua modul sudah pernah dibuka siswa.</p>
                        <?php endif; ?>
                    </div>

                    <div>
                        <div class="mon-list-label">VIDEO (<?= angka(count($video['belum_ditonton'])); ?>)</div>

                        <?php if (!empty($video['belum_ditonton'])): ?>
                            <div class="mon-plain-list">
                                <?php foreach (array_slice($video['belum_ditonton'], 0, 6) as $v): ?>
                                    <div class="mon-plain">
                                        <i class="fa-solid fa-video"></i>
                                        <div>
                                            <b><?= htmlspecialchars($v['judul_video'] ?? '-'); ?></b>
                                            <small>
                                                <?= htmlspecialchars($v['nama_kelas'] ?? 'Tanpa kelas'); ?>
                                                &middot; ditambahkan <?= htmlspecialchars(waktu_pantau($v['created_at'])); ?>
                                            </small>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="mon-empty">Semua video sudah pernah ditonton siswa.</p>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

        </section>
    </main>

</div>
</body>
</html>

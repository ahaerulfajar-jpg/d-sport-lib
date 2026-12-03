<?php
require_once "config/cache.php";
if (cache_publik_start('kelas_' . (int) ($_GET['id'] ?? 0), 120)) { /* halaman dilayani dari cache */ }
require_once "config/database.php";
require_once "config/youtube_helper.php";

$id_kelas = (int)($_GET['id'] ?? 0);

if ($id_kelas <= 0) {
    header("Location: index.php");
    exit;
}

/* =========================
   DATA KELAS
========================= */
$stmtKelas = mysqli_prepare(
    $conn,
    "SELECT id_kelas, nama_kelas, tingkat
     FROM kelas
     WHERE id_kelas = ?
     LIMIT 1"
);
mysqli_stmt_bind_param($stmtKelas, 'i', $id_kelas);
mysqli_stmt_execute($stmtKelas);
$kelas = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtKelas));
mysqli_stmt_close($stmtKelas);

if (!$kelas) {
    http_response_code(404);
    die('Kelas tidak ditemukan.');
}

$nama_kelas = $kelas['nama_kelas'] ?: 'Kelas';
$tingkat = $kelas['tingkat'] ?: 'SMP';

/* =========================
   STATISTIK MODUL
========================= */
$stmtModulStat = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS total_modul,
        COALESCE(SUM(jumlah_download), 0) AS total_download
     FROM modul
     WHERE id_kelas = ?
     AND status = 'publish'"
);
mysqli_stmt_bind_param($stmtModulStat, 'i', $id_kelas);
mysqli_stmt_execute($stmtModulStat);
$stat_modul = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtModulStat)) ?: [];
mysqli_stmt_close($stmtModulStat);

/* =========================
   STATISTIK VIDEO
========================= */
$stmtVideoStat = mysqli_prepare(
    $conn,
    "SELECT
        COUNT(*) AS total_video,
        COALESCE(SUM(jumlah_view), 0) AS total_view
     FROM video
     WHERE id_kelas = ?
     AND status = 'publish'"
);
mysqli_stmt_bind_param($stmtVideoStat, 'i', $id_kelas);
mysqli_stmt_execute($stmtVideoStat);
$stat_video = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtVideoStat)) ?: [];
mysqli_stmt_close($stmtVideoStat);

$total_modul = (int)($stat_modul['total_modul'] ?? 0);
$total_video = (int)($stat_video['total_video'] ?? 0);
$total_download = (int)($stat_modul['total_download'] ?? 0);
$total_view = (int)($stat_video['total_view'] ?? 0);
$total_akses = $total_download + $total_view;

/* =========================
   JUMLAH GURU KONTRIBUTOR
========================= */
$stmtGuru = mysqli_prepare(
    $conn,
    "SELECT COUNT(DISTINCT sumber.id_guru) AS total_guru
     FROM (
        SELECT id_guru
        FROM modul
        WHERE id_kelas = ? AND status = 'publish' AND id_guru IS NOT NULL

        UNION

        SELECT id_guru
        FROM video
        WHERE id_kelas = ? AND status = 'publish' AND id_guru IS NOT NULL
     ) AS sumber"
);
mysqli_stmt_bind_param($stmtGuru, 'ii', $id_kelas, $id_kelas);
mysqli_stmt_execute($stmtGuru);
$stat_guru = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtGuru)) ?: [];
mysqli_stmt_close($stmtGuru);
$total_guru = (int)($stat_guru['total_guru'] ?? 0);

/* =========================
   AMBIL MODUL
========================= */
$stmtModul = mysqli_prepare(
    $conn,
    "SELECT
        m.id_modul,
        m.judul_modul,
        m.deskripsi,
        m.jumlah_download,
        m.created_at,
        g.nama_guru
     FROM modul m
     LEFT JOIN guru g ON m.id_guru = g.id_guru
     WHERE m.id_kelas = ?
     AND m.status = 'publish'
     ORDER BY m.created_at DESC, m.id_modul DESC"
);
mysqli_stmt_bind_param($stmtModul, 'i', $id_kelas);
mysqli_stmt_execute($stmtModul);
$resultModul = mysqli_stmt_get_result($stmtModul);

$materials = [];

while ($row = mysqli_fetch_assoc($resultModul)) {
    $guru = trim((string)($row['nama_guru'] ?? ''));

    $materials[] = [
        'type' => 'modul',
        'id' => (int)$row['id_modul'],
        'title' => $row['judul_modul'] ?: 'Modul PJOK',
        'description' => $row['deskripsi'] ?: 'Modul pembelajaran PJOK.',
        'teacher' => $guru !== '' ? $guru : 'Guru PJOK',
        'access' => (int)$row['jumlah_download'],
        'created_at' => $row['created_at'],
        'timestamp' => strtotime($row['created_at'] ?? 'now') ?: time(),
        'image' => 'lihat_cover.php?id=' . (int)$row['id_modul'],
        'url' => 'lihat_modul.php?id=' . (int)$row['id_modul'],
        'duration' => '',
    ];
}
mysqli_stmt_close($stmtModul);

/* =========================
   AMBIL VIDEO
========================= */
$stmtVideo = mysqli_prepare(
    $conn,
    "SELECT
        v.id_video,
        v.judul_video,
        v.deskripsi,
        v.thumbnail,
        v.link_video,
        v.durasi,
        v.jumlah_view,
        v.created_at,
        g.nama_guru
     FROM video v
     LEFT JOIN guru g ON v.id_guru = g.id_guru
     WHERE v.id_kelas = ?
     AND v.status = 'publish'
     ORDER BY v.created_at DESC, v.id_video DESC"
);
mysqli_stmt_bind_param($stmtVideo, 'i', $id_kelas);
mysqli_stmt_execute($stmtVideo);
$resultVideo = mysqli_stmt_get_result($stmtVideo);

while ($row = mysqli_fetch_assoc($resultVideo)) {
    $guru = trim((string)($row['nama_guru'] ?? ''));
    $thumbnail = trim((string)($row['thumbnail'] ?? ''));

    if ($thumbnail === '') {
        $thumbnail = youtube_thumbnail_url($row['link_video'] ?? '');
    }

    $materials[] = [
        'type' => 'video',
        'id' => (int)$row['id_video'],
        'title' => $row['judul_video'] ?: 'Video PJOK',
        'description' => $row['deskripsi'] ?: 'Video pembelajaran PJOK.',
        'teacher' => $guru !== '' ? $guru : 'Guru PJOK',
        'access' => (int)$row['jumlah_view'],
        'created_at' => $row['created_at'],
        'timestamp' => strtotime($row['created_at'] ?? 'now') ?: time(),
        'image' => $thumbnail,
        'url' => 'buka_youtube.php?id=' . (int)$row['id_video'],
        'duration' => trim((string)($row['durasi'] ?? '')),
    ];
}
mysqli_stmt_close($stmtVideo);

/* =========================
   POPULER & TERBARU
========================= */
$popular_materials = $materials;
usort($popular_materials, function ($a, $b) {
    if ($a['access'] === $b['access']) {
        return $b['timestamp'] <=> $a['timestamp'];
    }

    return $b['access'] <=> $a['access'];
});
$popular_materials = array_slice($popular_materials, 0, 3);

$latest_materials = $materials;
usort($latest_materials, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);
$latest_materials = array_slice($latest_materials, 0, 4);

/* Default daftar semua materi: terbaru */
usort($materials, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

/* =========================
   TEMA KELAS
========================= */
$theme_class = 'theme-vii';
$hero_icon = 'fa-person-running';

if ($id_kelas === 2) {
    $theme_class = 'theme-viii';
    $hero_icon = 'fa-volleyball';
} elseif ($id_kelas === 3) {
    $theme_class = 'theme-ix';
    $hero_icon = 'fa-medal';
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function materialTypeLabel(string $type): string
{
    return $type === 'video' ? 'Video Pembelajaran' : 'Modul Ajar';
}

function materialTypeIcon(string $type): string
{
    return $type === 'video' ? 'fa-circle-play' : 'fa-book-open';
}

function formatDateID(?string $date): string
{
    if (!$date) return '-';

    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y', $timestamp) : '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title><?= e($nama_kelas); ?> - D-SPORT LIB</title>
    <link rel="icon" type="image/png" href="assets/icon/android-chrome-192x192.png">
    <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style/kelas.css">
    <link rel="stylesheet" href="style/mobile.css">
</head>
<body class="<?= e($theme_class); ?>">

<div class="app">

    <!-- ================= SIDEBAR ================= -->
    <aside class="sidebar" id="sidebar">

        <!-- HEADER KHUSUS SIDEBAR MOBILE -->
        <div class="sidebar-mobile-header">
            <div class="sidebar-mobile-brand">
                <div class="logo-icon">
                    <i class="fa-solid fa-volleyball"></i>
                </div>
                <div class="logo-text">
                    <h2>D-SPORT LIB</h2>
                    <span>Digital Library of Sport</span>
                </div>
            </div>
            <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Tutup menu sidebar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="logo-area sidebar-desktop-logo">
            <div class="logo-icon">
                <i class="fa-solid fa-volleyball"></i>
            </div>

            <div class="logo-text">
                <h2>D-SPORT LIB</h2>
                <span>Digital Library of Sport</span>
            </div>
        </div>

        <nav class="sidebar-menu">
            <a href="index.php" class="menu-item">
                <i class="fa-solid fa-house"></i>
                <span>Dashboard</span>
            </a>

            <a href="modulajar.php" class="menu-item">
                <i class="fa-solid fa-book"></i>
                <span>Modul Ajar</span>
            </a>

            <a href="video.php" class="menu-item">
                <i class="fa-solid fa-circle-play"></i>
                <span>Video Pembelajaran</span>
            </a>

            <a href="sarana.php" class="menu-item">
                <i class="fa-solid fa-building"></i>
                <span>Sarana dan Prasarana</span>
            </a>

            <div class="menu-title">KELAS</div>

            <a href="kelas.php?id=1" class="menu-item <?= $id_kelas === 1 ? 'active' : ''; ?>">
                <i class="fa-solid fa-child-reaching"></i>
                <span>Class VII</span>
            </a>

            <a href="kelas.php?id=2" class="menu-item <?= $id_kelas === 2 ? 'active' : ''; ?>">
                <i class="fa-solid fa-person-running"></i>
                <span>Class VIII</span>
            </a>

            <a href="kelas.php?id=3" class="menu-item <?= $id_kelas === 3 ? 'active' : ''; ?>">
                <i class="fa-solid fa-medal"></i>
                <span>Class IX</span>
            </a>
        </nav>

        <div class="sidebar-bottom">
            <a href="tentang_kami.php" class="menu-item" id="infoButton">
                <i class="fa-solid fa-circle-info"></i>
                <span>Tentang Kami</span>
            </a>

            <a href="#" class="menu-item" id="helpButton">
                <i class="fa-solid fa-circle-question"></i>
                <span>Bantuan</span>
            </a>
        </div>
    </aside>

    <!-- Overlay khusus sidebar mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

    <!-- ================= MAIN ================= -->
    <main class="main">

        <header class="topbar">

            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu sidebar" aria-controls="sidebar" aria-expanded="false">
                    <i class="fa-solid fa-bars"></i>
                </button>

                <div class="mobile-logo">
                    <div class="logo-icon">
                        <i class="fa-solid fa-volleyball"></i>
                    </div>

                    <div>
                        <strong>D-SPORT LIB</strong>
                        <small>Digital Library of Sport</small>
                    </div>
                </div>
            </div>

            <div class="topbar-title">
                <span>Ruang Belajar</span>
                <strong><?= e($nama_kelas); ?></strong>
            </div>

            <a href="#semuaMateri" class="top-search-btn" aria-label="Cari materi">
                <i class="fa-solid fa-magnifying-glass"></i>
            </a>

        </header>

        <div class="content">

            <!-- ================= CLASS SWITCHER ================= -->
            <div class="class-switcher" aria-label="Pilih kelas">
                <a href="kelas.php?id=1" class="<?= $id_kelas === 1 ? 'active' : ''; ?>">VII</a>
                <a href="kelas.php?id=2" class="<?= $id_kelas === 2 ? 'active' : ''; ?>">VIII</a>
                <a href="kelas.php?id=3" class="<?= $id_kelas === 3 ? 'active' : ''; ?>">IX</a>
            </div>

            <!-- ================= HERO ================= -->
            <section class="class-hero">

                <div class="hero-copy">
                    <span class="eyebrow">RUANG BELAJAR PJOK</span>

                    <h1>
                        <?= e($nama_kelas); ?>
                        <small><?= e($tingkat); ?></small>
                    </h1>

                    <div class="hero-stats">
                        <div>
                            <strong><?= number_format($total_modul, 0, ',', '.'); ?></strong>
                            <span>Modul</span>
                        </div>

                        <div>
                            <strong><?= number_format($total_video, 0, ',', '.'); ?></strong>
                            <span>Video</span>
                        </div>

                        <div>
                            <strong><?= number_format($total_akses, 0, ',', '.'); ?></strong>
                            <span>Total Akses</span>
                        </div>
                    </div>

                    <a href="#semuaMateri" class="hero-button">
                        Mulai Belajar
                        <i class="fa-solid fa-arrow-down"></i>
                    </a>
                </div>

                <div class="hero-visual" aria-hidden="true">
                    <div class="hero-circle hero-circle-one"></div>
                    <div class="hero-circle hero-circle-two"></div>
                    <i class="fa-solid <?= e($hero_icon); ?>"></i>
                </div>

            </section>

            <!-- ================= QUICK LEARNING ================= -->
            <section class="quick-learning">

                <button type="button" class="quick-learning-card" data-quick-filter="modul">
                    <div class="quick-learning-icon blue">
                        <i class="fa-solid fa-book-open"></i>
                    </div>
                    <div>
                        <strong>Modul Ajar</strong>
                        <span><?= number_format($total_modul, 0, ',', '.'); ?> materi tersedia</span>
                    </div>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

                <button type="button" class="quick-learning-card" data-quick-filter="video">
                    <div class="quick-learning-icon red">
                        <i class="fa-solid fa-circle-play"></i>
                    </div>
                    <div>
                        <strong>Video Belajar</strong>
                        <span><?= number_format($total_video, 0, ',', '.'); ?> video tersedia</span>
                    </div>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>

                <a href="#materiPopuler" class="quick-learning-card">
                    <div class="quick-learning-icon orange">
                        <i class="fa-solid fa-fire"></i>
                    </div>
                    <div>
                        <strong>Paling Populer</strong>
                        <span>Materi yang sering diakses</span>
                    </div>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

                <a href="#materiTerbaru" class="quick-learning-card">
                    <div class="quick-learning-icon green">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                    </div>
                    <div>
                        <strong>Materi Terbaru</strong>
                        <span>Lihat pembaruan terbaru</span>
                    </div>
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </section>

            <!-- ================= TOPIK ================= -->
            <section class="section topic-section">
                <div class="section-heading">
                    <div>
                        <span class="section-label">JELAJAHI MATERI</span>
                        <h2>Mau belajar apa hari ini?</h2>
                    </div>
                </div>

                <div class="topic-list">
                    <button type="button" class="topic-chip" data-topic="sepak bola">
                        <i class="fa-solid fa-futbol"></i>
                        Sepak Bola
                    </button>

                    <button type="button" class="topic-chip" data-topic="bola voli">
                        <i class="fa-solid fa-volleyball"></i>
                        Bola Voli
                    </button>

                    <button type="button" class="topic-chip" data-topic="bola basket">
                        <i class="fa-solid fa-basketball"></i>
                        Bola Basket
                    </button>

                    <button type="button" class="topic-chip" data-topic="atletik">
                        <i class="fa-solid fa-person-running"></i>
                        Atletik
                    </button>

                    <button type="button" class="topic-chip" data-topic="senam">
                        <i class="fa-solid fa-person-walking"></i>
                        Senam
                    </button>

                    <button type="button" class="topic-chip" data-topic="kebugaran">
                        <i class="fa-solid fa-dumbbell"></i>
                        Kebugaran
                    </button>

                    <button type="button" class="topic-chip" data-topic="kesehatan">
                        <i class="fa-solid fa-heart-pulse"></i>
                        Kesehatan
                    </button>
                </div>
            </section>

            <!-- ================= POPULER ================= -->
            <section class="section" id="materiPopuler">
                <div class="section-heading inline-heading">
                    <div>
                        <span class="section-label">PALING SERING DIAKSES</span>
                        <h2>Materi Pilihan <?= e($nama_kelas); ?></h2>
                    </div>

                    <button type="button" class="text-action" data-sort-popular>
                        Lihat berdasarkan akses
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                <?php if ($popular_materials) { ?>
                    <div class="popular-grid">
                        <?php foreach ($popular_materials as $index => $item) { ?>
                            <a
                                href="<?= e($item['url']); ?>"
                                class="popular-card"
                                target="_blank"
                                rel="noopener noreferrer">

                                <div class="popular-rank">#<?= $index + 1; ?></div>

                                <div class="popular-media <?= $item['type'] === 'video' ? 'video-media' : ''; ?>">
                                    <?php if ($item['image'] !== '') { ?>
                                        <img src="<?= e($item['image']); ?>" alt="<?= e($item['title']); ?>" loading="lazy">
                                    <?php } else { ?>
                                        <div class="media-fallback">
                                            <i class="fa-solid <?= e(materialTypeIcon($item['type'])); ?>"></i>
                                        </div>
                                    <?php } ?>

                                    <span class="type-pill <?= e($item['type']); ?>">
                                        <?= $item['type'] === 'video' ? 'Video' : 'Modul'; ?>
                                    </span>

                                    <?php if ($item['type'] === 'video') { ?>
                                        <span class="play-overlay">
                                            <i class="fa-solid fa-play"></i>
                                        </span>
                                    <?php } ?>
                                </div>

                                <div class="popular-info">
                                    <h3><?= e($item['title']); ?></h3>

                                    <p><?= e($item['teacher']); ?></p>

                                    <span class="access-count">
                                        <i class="fa-solid <?= $item['type'] === 'video' ? 'fa-eye' : 'fa-arrow-up-right-from-square'; ?>"></i>
                                        <?= number_format($item['access'], 0, ',', '.'); ?> akses
                                    </span>
                                </div>
                            </a>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <div class="section-empty compact-empty">
                        <i class="fa-solid fa-fire-flame-curved"></i>
                        <div>
                            <strong>Belum ada materi populer</strong>
                            <span>Materi akan muncul setelah guru mempublikasikan modul atau video.</span>
                        </div>
                    </div>
                <?php } ?>
            </section>

            <!-- ================= TERBARU ================= -->
            <section class="section" id="materiTerbaru">
                <div class="section-heading inline-heading">
                    <div>
                        <span class="section-label">BARU DITAMBAHKAN</span>
                        <h2>Materi Terbaru</h2>
                    </div>

                    <button type="button" class="text-action" data-sort-newest>
                        Tampilkan semua
                        <i class="fa-solid fa-arrow-right"></i>
                    </button>
                </div>

                <?php if ($latest_materials) { ?>
                    <div class="latest-list">
                        <?php foreach ($latest_materials as $item) { ?>
                            <a
                                href="<?= e($item['url']); ?>"
                                class="latest-item"
                                target="_blank"
                                rel="noopener noreferrer">

                                <div class="latest-icon <?= e($item['type']); ?>">
                                    <i class="fa-solid <?= e(materialTypeIcon($item['type'])); ?>"></i>
                                </div>

                                <div class="latest-copy">
                                    <strong><?= e($item['title']); ?></strong>
                                    <span><?= e(materialTypeLabel($item['type'])); ?> • <?= e($item['teacher']); ?></span>
                                </div>

                                <time><?= e(formatDateID($item['created_at'])); ?></time>

                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        <?php } ?>
                    </div>
                <?php } else { ?>
                    <div class="section-empty compact-empty">
                        <i class="fa-solid fa-clock"></i>
                        <div>
                            <strong>Belum ada materi terbaru</strong>
                            <span>Materi yang dipublikasikan guru akan tampil di sini.</span>
                        </div>
                    </div>
                <?php } ?>
            </section>

            <!-- ================= SEMUA MATERI ================= -->
            <section class="section all-material-section" id="semuaMateri">

                <div class="section-heading">
                    <div>
                        <span class="section-label">PERPUSTAKAAN <?= e(strtoupper($nama_kelas)); ?></span>
                        <h2>Semua Materi Pembelajaran</h2>
                    </div>
                </div>

                <div class="material-tools">
                    <div class="search-material">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input
                            type="search"
                            id="classSearch"
                            placeholder="Cari materi <?= e($nama_kelas); ?>..."
                            autocomplete="off">
                        <button type="button" id="clearSearch" aria-label="Hapus pencarian">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>

                    <div class="material-filters" role="group" aria-label="Filter materi">
                        <button type="button" class="filter-btn active" data-filter="all">Semua</button>
                        <button type="button" class="filter-btn" data-filter="modul">Modul</button>
                        <button type="button" class="filter-btn" data-filter="video">Video</button>
                    </div>

                    <div class="sort-box">
                        <i class="fa-solid fa-arrow-down-wide-short"></i>
                        <select id="classSort" aria-label="Urutkan materi">
                            <option value="newest">Terbaru</option>
                            <option value="popular">Paling Banyak Diakses</option>
                            <option value="oldest">Terlama</option>
                            <option value="az">A - Z</option>
                            <option value="za">Z - A</option>
                        </select>
                    </div>
                </div>

                <div class="result-bar">
                    <div>
                        <strong id="classResultCount"><?= count($materials); ?> materi ditemukan</strong>
                        <span id="activeFilterText">Menampilkan semua materi <?= e($nama_kelas); ?></span>
                    </div>

                    <button type="button" id="resetFilters" class="reset-btn">
                        <i class="fa-solid fa-rotate-left"></i>
                        Reset Filter
                    </button>
                </div>

                <div class="material-grid" id="classMaterialGrid">

                    <?php foreach ($materials as $item) { ?>
                        <article
                            class="learning-card"
                            data-type="<?= e($item['type']); ?>"
                            data-title="<?= e(mb_strtolower($item['title'])); ?>"
                            data-search="<?= e(mb_strtolower($item['title'] . ' ' . $item['description'] . ' ' . $item['teacher'])); ?>"
                            data-access="<?= (int)$item['access']; ?>"
                            data-created="<?= (int)$item['timestamp']; ?>">

                            <div class="learning-media <?= $item['type'] === 'video' ? 'video-media' : ''; ?>">
                                <?php if ($item['image'] !== '') { ?>
                                    <img src="<?= e($item['image']); ?>" alt="<?= e($item['title']); ?>" loading="lazy">
                                <?php } else { ?>
                                    <div class="media-fallback">
                                        <i class="fa-solid <?= e(materialTypeIcon($item['type'])); ?>"></i>
                                    </div>
                                <?php } ?>

                                <span class="type-pill <?= e($item['type']); ?>">
                                    <i class="fa-solid <?= e(materialTypeIcon($item['type'])); ?>"></i>
                                    <?= $item['type'] === 'video' ? 'Video' : 'Modul'; ?>
                                </span>

                                <?php if ($item['type'] === 'video') { ?>
                                    <?php if ($item['duration'] !== '') { ?>
                                        <span class="duration-pill"><?= e($item['duration']); ?></span>
                                    <?php } ?>

                                    <a
                                        href="<?= e($item['url']); ?>"
                                        class="card-play"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        aria-label="Tonton <?= e($item['title']); ?>">
                                        <i class="fa-solid fa-play"></i>
                                    </a>
                                <?php } ?>
                            </div>

                            <div class="learning-content">
                                <span class="learning-category">
                                    <?= e(materialTypeLabel($item['type'])); ?>
                                </span>

                                <h3><?= e($item['title']); ?></h3>

                                <p><?= e($item['description']); ?></p>

                                <div class="learning-meta">
                                    <span>
                                        <i class="fa-solid fa-user"></i>
                                        <?= e($item['teacher']); ?>
                                    </span>

                                    <span>
                                        <i class="fa-solid <?= $item['type'] === 'video' ? 'fa-eye' : 'fa-arrow-up-right-from-square'; ?>"></i>
                                        <?= number_format($item['access'], 0, ',', '.'); ?> akses
                                    </span>
                                </div>

                                <a
                                    href="<?= e($item['url']); ?>"
                                    class="learn-btn"
                                    target="_blank"
                                    rel="noopener noreferrer">

                                    <?= $item['type'] === 'video' ? 'Tonton Video' : 'Pelajari Modul'; ?>

                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </div>

                        </article>
                    <?php } ?>

                </div>

                <div class="section-empty" id="classEmptyState" style="display:none;">
                    <div class="empty-icon">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <h3>Materi tidak ditemukan</h3>
                    <p>Coba gunakan kata kunci lain atau ubah filter jenis materi.</p>
                    <button type="button" id="emptyResetButton">Tampilkan Semua Materi</button>
                </div>

                <nav class="pagination" id="classPagination" aria-label="Pagination materi"></nav>

            </section>

            <!-- ================= STATISTIK ================= -->
            <section class="section class-stat-section">
                <div class="section-heading">
                    <div>
                        <span class="section-label"><?= e(strtoupper($nama_kelas)); ?> DALAM ANGKA</span>
                        <h2>Ringkasan Materi Belajar</h2>
                    </div>
                </div>

                <div class="class-stat-grid">
                    <div class="class-stat-card">
                        <div class="stat-symbol blue">
                            <i class="fa-solid fa-book-open"></i>
                        </div>
                        <div>
                            <strong><?= number_format($total_modul, 0, ',', '.'); ?></strong>
                            <span>Modul Ajar</span>
                        </div>
                    </div>

                    <div class="class-stat-card">
                        <div class="stat-symbol red">
                            <i class="fa-solid fa-circle-play"></i>
                        </div>
                        <div>
                            <strong><?= number_format($total_video, 0, ',', '.'); ?></strong>
                            <span>Video Pembelajaran</span>
                        </div>
                    </div>

                    <div class="class-stat-card">
                        <div class="stat-symbol green">
                            <i class="fa-solid fa-chalkboard-user"></i>
                        </div>
                        <div>
                            <strong><?= number_format($total_guru, 0, ',', '.'); ?></strong>
                            <span>Guru Kontributor</span>
                        </div>
                    </div>

                    <div class="class-stat-card">
                        <div class="stat-symbol orange">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>
                        <div>
                            <strong><?= number_format($total_akses, 0, ',', '.'); ?></strong>
                            <span>Total Akses</span>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ================= CTA ================= -->
            <section class="bottom-cta">
                <div>
                    <span>Terus bergerak, terus belajar.</span>
                    <h2>Siap lanjut belajar PJOK?</h2>
                </div>

                <a href="#semuaMateri">
                    Jelajahi Materi
                    <i class="fa-solid fa-arrow-up"></i>
                </a>
            </section>

        </div>

    </main>

</div>

<!-- HELP MODAL -->
<div class="help-modal" id="helpModal">
    <div class="help-card">
        <button type="button" class="help-close" id="helpClose" aria-label="Tutup bantuan">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div class="help-icon">
            <i class="fa-solid fa-circle-question"></i>
        </div>

        <h2>Bantuan D-SPORT LIB</h2>

        <div class="help-actions">
            <a href="modulajar.php">
                <i class="fa-solid fa-book"></i>
                Modul Ajar
            </a>

            <a href="video.php">
                <i class="fa-solid fa-circle-play"></i>
                Video
            </a>
        </div>
    </div>
</div>

<script src="js/dashboard.js"></script>
</body>
</html>
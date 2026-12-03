<?php
require_once "config/cache.php";
if (cache_publik_start('video', 120)) { /* halaman dilayani dari cache */ }
require_once "config/database.php";
require_once "config/youtube_helper.php";
require_once "config/notifikasi.php";
require_once "config/helpers.php";

// Data notifikasi lonceng (materi terbaru yang diunggah guru)
$daftar_notifikasi = notifikasiDaftar(5);
$jumlah_notifikasi = notifikasiJumlahBaru(7);

$query = mysqli_query($conn, "
    SELECT
        v.*,
        k.nama_kelas,
        g.nama_guru,
        g.mata_pelajaran
    FROM video v
    LEFT JOIN kelas k
        ON v.id_kelas = k.id_kelas
    LEFT JOIN guru g
        ON v.id_guru = g.id_guru
    WHERE v.status = 'publish'
    ORDER BY v.created_at DESC, v.id_video DESC
");

if (!$query) {
    pesan_henti('Data video sedang tidak dapat dimuat. Silakan muat ulang halaman.', 500);
}

$total_video = mysqli_num_rows($query);

// Penanda menu aktif di sidebar (halaman ini tidak punya kelas aktif)
$id_kelas = 0;
?>
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <title>Video Pembelajaran - D-SPORT LIB</title>
        <link rel="icon" type="image/png" href="assets/icon/android-chrome-192x192.png">
        <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
        <!-- Google Font -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <link rel="stylesheet" href="style/video.css">
        <link rel="stylesheet" href="style/mobile.css">
    </head>
    <body>
        <div class="app">
            <!-- ================= SIDEBAR ================== -->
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
                    <a href="video.php" class="menu-item active">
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
                        <i class="fa-solid fa-circle-info"></i></i>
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
            <!-- ================MAIN================== -->
            <main class="main">
                <!-- TOPBAR -->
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
                    <div class="topbar-right">
                        <div class="notification-wrapper">
                            <button class="icon-button" id="notificationButton" type="button" aria-label="Notifikasi materi terbaru">
                                <i class="fa-solid fa-bell"></i>
                                <?php if ($jumlah_notifikasi > 0) { ?>
                                    <span class="notification"><?= $jumlah_notifikasi > 99 ? '99+' : $jumlah_notifikasi; ?></span>
                                <?php } ?>
                            </button>

                            <div class="notification-panel" id="notificationPanel">
                                <div class="notification-panel-header">
                                    <strong>Materi Terbaru</strong>
                                    <span>Diunggah oleh guru</span>
                                </div>

                                <?php if (!empty($daftar_notifikasi)) { ?>
                                    <?php foreach ($daftar_notifikasi as $notifikasi) { ?>
                                        <a href="<?= notifikasiUrl($notifikasi['jenis'], (int) $notifikasi['id_materi']); ?>" class="notification-item" data-time="<?= (int) strtotime($notifikasi['created_at']); ?>">
                                            <i class="fa-solid <?= $notifikasi['jenis'] === 'video' ? 'fa-circle-play' : 'fa-book'; ?>"></i>
                                            <div>
                                                <strong><?= htmlspecialchars($notifikasi['judul']); ?></strong>
                                                <span><?= htmlspecialchars(implode(' · ', array_filter([$notifikasi['nama_kelas'] ?? '', $notifikasi['nama_guru'] ?? '', notifikasiWaktuLalu($notifikasi['created_at'])]))); ?></span>
                                            </div>
                                        </a>
                                    <?php } ?>
                                <?php } else { ?>
                                    <div class="notification-empty">Belum ada materi terbaru.</div>
                                <?php } ?>
                            </div>
                        </div>
                    </div>
                </header>
                <!-- =====================CONTENT======================= -->
                <div class="content">
                    <!-- BREADCRUMB -->
                    <div class="breadcrumb">
                        <a href="index.php">
                            Dashboard
                        </a>
                        <i class="fa-solid fa-chevron-right"></i>
                        <span>
                            Video Pembelajaran
                        </span>
                    </div>
                    <!-- PAGE HEADER -->
                    <section class="page-header">
                        <div>
                            <h1>
                                Video Pembelajaran
                            </h1>
                        </div>
                        <button class="filter-mobile">
                            <i class="fa-solid fa-filter"></i>
                            Filter
                        </button>
                    </section>
                    <!-- SEARCH -->
                    <div class="search-box">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <input type="text" id="videoSearch" placeholder="Cari video, materi, atau topik..." >
                    </div>
                    <!-- ==============FILTER=============== -->
                    <div class="filter-area">
                        <div class="filter-left">
                            <span class="filter-label">
                                Filter Kelas
                            </span>
                            <button class="filter-btn active" data-class="all">
                                Semua
                            </button>
                            <button class="filter-btn" data-class="Class VII">
                                Class VII
                            </button>
                            <button class="filter-btn" data-class="Class VIII">
                                Class VIII
                            </button>
                            <button class="filter-btn" data-class="Class IX">
                                Class IX
                            </button>
                        </div>
                        <div class="filter-right">
                            <label>
                                Urutkan:
                            </label>
                            <select id="videoSort">
                                <option value="newest">
                                    Terbaru
                                </option>
                                <option value="oldest">
                                    Terlama
                                </option>
                                <option value="az">
                                    A - Z
                                </option>
                                <option value="za">
                                    Z - A
                                </option>
                            </select>
                        </div>
                    </div>
                    <!-- RESULT -->
                    <div class="result-info">
                        <div>
                            <strong>
                                Video Pembelajaran
                            </strong>
                            <span>
                                <?= number_format($total_video, 0, ",", "."); ?> video tersedia
                            </span>
                        </div>
                    </div>
                    <!-- ========================================= VIDEO GRID ========================================== -->
                    <div class="video-grid" id="videoGrid">

                        <?php while ($data = mysqli_fetch_assoc($query)) { ?>

                            <?php
                            $embed_url = youtube_embed_url($data['link_video'] ?? '');
                            $youtube_url = youtube_canonical_url($data['link_video'] ?? '');

                            $thumbnail = trim((string)($data['thumbnail'] ?? ''));

                            if ($thumbnail === '') {
                                $thumbnail = youtube_thumbnail_url($data['link_video'] ?? '');
                            }

                            $nama_kelas = $data['nama_kelas'] ?? 'Tanpa Kelas';

                            $class_badge = '';

                            if (stripos($nama_kelas, 'VIII') !== false) {
                                $class_badge = 'class-viii';
                            }

                            if (stripos($nama_kelas, 'IX') !== false) {
                                $class_badge = 'class-ix';
                            }

                            /*
                             * Agar Class VIII tidak ikut terbaca sebagai IX,
                             * cek VII/VIII lebih spesifik.
                             */
                            if (stripos($nama_kelas, 'VIII') !== false) {
                                $class_badge = 'class-viii';
                            } elseif (
                                stripos($nama_kelas, 'IX') !== false
                                && stripos($nama_kelas, 'VIII') === false
                            ) {
                                $class_badge = 'class-ix';
                            }

                            $judul = $data['judul_video'] ?? 'Video Pembelajaran';
                            $deskripsi = $data['deskripsi'] ?? '';
                            $nama_guru = trim((string)($data['nama_guru'] ?? ''));

                            if ($nama_guru === '') {
                                $nama_guru = 'Guru PJOK';
                            }

                            $durasi = trim((string)($data['durasi'] ?? ''));

                            if ($durasi === '') {
                                $durasi = 'Video';
                            }

                            $created_timestamp = strtotime($data['created_at'] ?? 'now');
                            ?>

                            <article
                                class="video-card"
                                data-title="<?= htmlspecialchars(mb_strtolower($judul)); ?>"
                                data-description="<?= htmlspecialchars(mb_strtolower($deskripsi)); ?>"
                                data-class="<?= htmlspecialchars($nama_kelas); ?>"
                                data-created="<?= (int)$created_timestamp; ?>">

                                <div class="video-thumbnail">

                                    <?php if ($thumbnail !== '') { ?>
                                        <img
                                            src="<?= htmlspecialchars($thumbnail); ?>"
                                            alt="<?= htmlspecialchars($judul); ?>"
                                            loading="lazy"
                                            referrerpolicy="no-referrer">
                                    <?php } else { ?>
                                        <div class="thumbnail-fallback">
                                            <i class="fa-brands fa-youtube"></i>
                                        </div>
                                    <?php } ?>

                                    <span class="class-badge <?= $class_badge; ?>">
                                        <?= htmlspecialchars($nama_kelas); ?>
                                    </span>

                                    <span class="duration">
                                        <?= htmlspecialchars($durasi); ?>
                                    </span>

                                    <button
                                        type="button"
                                        class="play-button"
                                        onclick='openVideoPlayer(
                                            <?= (int)$data["id_video"]; ?>,
                                            <?= json_encode($embed_url, JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
                                            <?= json_encode($youtube_url, JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
                                            <?= json_encode($judul, JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                                        )'
                                        aria-label="Tonton <?= htmlspecialchars($judul); ?>">

                                        <i class="fa-solid fa-play"></i>

                                    </button>

                                </div>

                                <div class="video-content">

                                    <div class="video-type">
                                        <i class="fa-solid fa-circle-play"></i>
                                        Video Pembelajaran
                                    </div>

                                    <h2>
                                        <?= htmlspecialchars($judul); ?>
                                    </h2>

                                    <p>
                                        <?= htmlspecialchars($deskripsi ?: 'Video pembelajaran PJOK.'); ?>
                                    </p>

                                    <div class="video-meta">

                                        <span>
                                            <i class="fa-solid fa-user"></i>
                                            <?= htmlspecialchars($nama_guru); ?>
                                        </span>

                                        <span>
                                            <i class="fa-solid fa-eye"></i>
                                            <span
                                                class="view-number"
                                                id="viewCount<?= (int)$data['id_video']; ?>">
                                                <?= number_format((int)$data['jumlah_view'], 0, ",", "."); ?>
                                            </span>
                                        </span>

                                    </div>

                                    <a
                                        href="#"
                                        class="watch-btn"
                                        onclick='openVideoPlayer(
                                            <?= (int)$data["id_video"]; ?>,
                                            <?= json_encode($embed_url, JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
                                            <?= json_encode($youtube_url, JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
                                            <?= json_encode($judul, JSON_HEX_APOS | JSON_HEX_QUOT); ?>
                                        ); return false;'>

                                        <i class="fa-solid fa-play"></i>

                                        Tonton Video

                                    </a>

                                </div>

                            </article>

                        <?php } ?>

                    </div>

                    <div
                        class="empty-video-state"
                        id="emptyVideoState"
                        style="display:none;">

                        <i class="fa-solid fa-circle-play"></i>

                        <h3>Video tidak ditemukan</h3>

                        <p>
                            Coba gunakan kata kunci atau kelas yang berbeda.
                        </p>

                    </div>

                    <!-- ========================================= PAGINATION ========================================== -->
                    <div class="pagination" id="videoPagination"></div>
                </div>
            </main>
        </div>
    
                <!-- ================= VIDEO PLAYER MODAL ================= -->
                <div class="video-player-modal" id="videoPlayerModal">

                    <div class="video-player-card">

                        <div class="video-player-header">

                            <div>
                                <span>VIDEO PEMBELAJARAN</span>
                                <h3 id="videoPlayerTitle">
                                    Video Pembelajaran
                                </h3>
                            </div>

                            <button
                                type="button"
                                class="video-player-close"
                                onclick="closeVideoPlayer()"
                                aria-label="Tutup video">

                                <i class="fa-solid fa-xmark"></i>

                            </button>

                        </div>

                        <div class="video-player-frame">

                            <iframe
                                id="videoPlayerFrame"
                                src=""
                                title="Video Pembelajaran"
                                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allowfullscreen>
                            </iframe>

                        </div>

                        <div class="video-player-footer">

                            <div class="video-player-note">
                                <i class="fa-solid fa-circle-info"></i>
                                Video dapat ditonton di dashboard atau langsung melalui YouTube.
                            </div>

                            <a
                                href="#"
                                id="youtubeDirectLink"
                                class="youtube-direct-btn"
                                target="_blank"
                                rel="noopener noreferrer">

                                <i class="fa-brands fa-youtube"></i>

                                Buka di YouTube
                            </a>
                        </div>
                    </div>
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

<script src="js/video.js"></script>
        <script src="js/dashboard.js"></script>
    </body>
</html>
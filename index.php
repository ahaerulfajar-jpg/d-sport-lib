<?php
require_once "config/cache.php";
if (cache_publik_start('index', 60)) { /* halaman dilayani dari cache */ }
require_once "config/database.php";
require_once "config/youtube_helper.php";
require_once "config/notifikasi.php";

// Data notifikasi lonceng (materi terbaru yang diunggah guru)
$daftar_notifikasi = notifikasiDaftar(5);
$jumlah_notifikasi = notifikasiJumlahBaru(7);

function dbScalar(mysqli $conn, string $sql, string $field = 'total'): int
{
    $query = mysqli_query($conn, $sql);

    if (!$query) {
        return 0;
    }

    $data = mysqli_fetch_assoc($query);

    return (int)($data[$field] ?? 0);
}

function materialUrl(string $jenis, int $id): string
{
    return $jenis === 'video'
        ? 'buka_youtube.php?id=' . $id
        : 'lihat_modul.php?id=' . $id;
}

function materialImage(array $item): string
{
    $gambar = trim((string)($item['gambar'] ?? ''));

    if ($gambar === '') {
        return '';
    }

    if (($item['jenis'] ?? '') === 'video') {
        return $gambar;
    }

    return 'storage/cover/' . rawurlencode(basename($gambar));
}

function classCardStyle(int $index): string
{
    $styles = ['class-vii', 'class-viii', 'class-ix'];
    return $styles[$index % count($styles)];
}


$total_modul = dbScalar(
    $conn,
    "SELECT COUNT(*) AS total FROM modul WHERE status='publish'"
);

$total_video = dbScalar(
    $conn,
    "SELECT COUNT(*) AS total FROM video WHERE status='publish'"
);

$total_akses = dbScalar(
    $conn,
    "SELECT
        COALESCE((SELECT SUM(jumlah_download) FROM modul WHERE status='publish'), 0)
        +
        COALESCE((SELECT SUM(jumlah_view) FROM video WHERE status='publish'), 0)
        AS total"
);

$total_kelas = dbScalar(
    $conn,
    "SELECT COUNT(*) AS total FROM kelas"
);

$query_kelas = mysqli_query(
    $conn,
    "SELECT id_kelas, nama_kelas, tingkat
     FROM kelas
     ORDER BY id_kelas ASC"
);

$kelas_list = [];

if ($query_kelas) {
    while ($kelas = mysqli_fetch_assoc($query_kelas)) {
        $kelas_list[] = $kelas;
    }
}


$query_populer = mysqli_query(
    $conn,
    "SELECT *
     FROM (
        SELECT
            'modul' AS jenis,
            m.id_modul AS id_materi,
            m.judul_modul AS judul,
            m.deskripsi,
            k.nama_kelas,
            m.cover AS gambar,
            COALESCE(m.jumlah_download, 0) AS jumlah_akses,
            m.created_at
        FROM modul m
        LEFT JOIN kelas k ON m.id_kelas = k.id_kelas
        WHERE m.status = 'publish'

        UNION ALL

        SELECT
            'video' AS jenis,
            v.id_video AS id_materi,
            v.judul_video AS judul,
            v.deskripsi,
            k.nama_kelas,
            v.thumbnail AS gambar,
            COALESCE(v.jumlah_view, 0) AS jumlah_akses,
            v.created_at
        FROM video v
        LEFT JOIN kelas k ON v.id_kelas = k.id_kelas
        WHERE v.status = 'publish'
     ) AS materi
     ORDER BY jumlah_akses DESC, created_at DESC
     LIMIT 10"
);

$materi_populer = [];

if ($query_populer) {
    while ($materi = mysqli_fetch_assoc($query_populer)) {
        $materi_populer[] = $materi;
    }
}


$query_search = mysqli_query(
    $conn,
    "SELECT *
     FROM (
        SELECT
            'modul' AS jenis,
            m.id_modul AS id_materi,
            m.judul_modul AS judul,
            m.deskripsi,
            k.nama_kelas,
            COALESCE(m.jumlah_download, 0) AS jumlah_akses,
            m.created_at
        FROM modul m
        LEFT JOIN kelas k ON m.id_kelas = k.id_kelas
        WHERE m.status = 'publish'

        UNION ALL

        SELECT
            'video' AS jenis,
            v.id_video AS id_materi,
            v.judul_video AS judul,
            v.deskripsi,
            k.nama_kelas,
            COALESCE(v.jumlah_view, 0) AS jumlah_akses,
            v.created_at
        FROM video v
        LEFT JOIN kelas k ON v.id_kelas = k.id_kelas
        WHERE v.status = 'publish'
     ) AS materi
     ORDER BY created_at DESC
     LIMIT 40"
);

$search_items = [];

if ($query_search) {
    while ($materi = mysqli_fetch_assoc($query_search)) {
        $search_items[] = $materi;
    }
}


?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="theme-color" content="#2453c5">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>D-SPORT LIB - Digital Library of Sport</title>
    <link rel="icon" type="image/png" href="assets/icon/android-chrome-192x192.png">
    <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style/style.css">
    <link rel="stylesheet" href="style/mobile.css">
</head>

<body>

<div class="app">

     <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">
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
            <a href="index.php" class="menu-item active">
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

             <a href="kelas.php?id=1" class="menu-item <?= ($id_kelas ?? 0) === 1 ? 'active' : ''; ?>">
                <i class="fa-solid fa-child-reaching"></i>
                <span>Class VII</span>
            </a>

            <a href="kelas.php?id=2" class="menu-item <?= ($id_kelas ?? 0) === 2 ? 'active' : ''; ?>">
                <i class="fa-solid fa-person-running"></i>
                <span>Class VIII</span>
            </a>

            <a href="kelas.php?id=3" class="menu-item <?= ($id_kelas ?? 0) === 3 ? 'active' : ''; ?>">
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

    <!-- Overlay khusus sidebar mobile. Letakkan setelah </aside> dan sebelum <main>. -->
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

    <!-- MAIN CONTENT -->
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
                            <span class="notification">
                                <?= $jumlah_notifikasi > 99 ? '99+' : $jumlah_notifikasi; ?>
                            </span>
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

        <!-- CONTENT -->
        <div class="content">

            <!-- WELCOME -->
            <section class="welcome">
                <div class="welcome-text">
                    <span class="welcome-label">SELAMAT DATANG</span>
                    <h1>Akses Mudah Materi PJOK<br>untuk Semua</h1>
                </div>

                <div class="welcome-icon">
                    <i class="fa-solid fa-person-running"></i>
                </div>
            </section>

            <!-- SEARCH -->
            <div class="dashboard-search-wrap" id="dashboardSearch">
                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input
                        type="text"
                        id="dashboardSearchInput"
                        placeholder="Cari materi, topik, atau kata kunci..."
                        autocomplete="off">

                    <button type="button" class="search-clear" id="searchClear" aria-label="Hapus pencarian">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <div class="search-results" id="dashboardSearchResults">
                    <?php foreach ($search_items as $materi) { ?>
                        <?php
                        $search_text = strtolower(
                            trim(
                                ($materi['judul'] ?? '') . ' ' .
                                ($materi['deskripsi'] ?? '') . ' ' .
                                ($materi['nama_kelas'] ?? '') . ' ' .
                                ($materi['jenis'] ?? '')
                            )
                        );
                        ?>

                        <a
                            href="<?= materialUrl($materi['jenis'], (int)$materi['id_materi']); ?>"
                            class="search-result-item"
                            data-search="<?= htmlspecialchars($search_text, ENT_QUOTES, 'UTF-8'); ?>">

                            <div class="search-result-icon <?= $materi['jenis'] === 'video' ? 'video' : 'module'; ?>">
                                <i class="fa-solid <?= $materi['jenis'] === 'video' ? 'fa-circle-play' : 'fa-book'; ?>"></i>
                            </div>

                            <div class="search-result-info">
                                <strong><?= htmlspecialchars($materi['judul']); ?></strong>
                                <span>
                                    <?= $materi['jenis'] === 'video' ? 'Video Pembelajaran' : 'Modul Ajar'; ?>
                                    • <?= htmlspecialchars($materi['nama_kelas'] ?? 'Tanpa Kelas'); ?>
                                </span>
                            </div>

                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    <?php } ?>

                    <div class="search-no-result" id="searchNoResult">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        <span>Materi tidak ditemukan.</span>
                    </div>
                </div>
            </div>

            <!-- QUICK MENU -->
            <section class="quick-menu">
                <a href="modulajar.php" class="quick-card">
                    <div class="quick-icon">
                        <i class="fa-solid fa-book"></i>
                    </div>
                    <span>Modul Ajar</span>
                </a>

                <a href="video.php" class="quick-card">
                    <div class="quick-icon">
                        <i class="fa-solid fa-play"></i>
                    </div>
                    <span>Video Pembelajaran</span>
                </a>

                <a href="tentang_kami.php" class="quick-card quick-search" data-keyword="rangkuman">
                    <div class="quick-icon">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <span>Tentang Kami</span>
                </a>

                <a href="#dashboardSearch" class="quick-card quick-search" data-keyword="panduan guru">
                    <div class="quick-icon">
                        <i class="fa-solid fa-users-gear"></i>
                    </div>
                    <span>Panduan Guru</span>
                </a>
            </section>

            <!-- CLASS -->
            <section class="section" id="kelasSection">
                <div class="section-header">
                    <h2>JELAJAH BERDASARKAN KELAS</h2>
                    <a href="modulajar.php">
                        Lihat semua
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>
                </div>

                <div class="class-grid">
                    <?php if (!empty($kelas_list)) { ?>
                        <?php foreach ($kelas_list as $index => $kelas) { ?>
                            <a
                                href="kelas.php?id=<?= (int)$kelas['id_kelas']; ?>"
                                class="class-card <?= classCardStyle($index); ?>">

                                <div>
                                    <strong><?= htmlspecialchars($kelas['nama_kelas']); ?></strong>
                                    <span><?= htmlspecialchars($kelas['tingkat'] ?: 'SMP'); ?></span>
                                </div>

                                <i class="fa-solid fa-chevron-right"></i>
                            </a>
                        <?php } ?>
                    <?php } else { ?>
                        <div class="empty-inline">Belum ada data kelas.</div>
                    <?php } ?>
                </div>
            </section>

            <!-- POPULAR -->
            <section class="section" id="materiPopuler">
                <div class="section-header">
                    <h2>MATERI POPULER</h2>

                    <?php if (count($materi_populer) > 3) { ?>
                        <button type="button" class="section-link-button" id="showAllPopular">
                            Lihat semua
                            <i class="fa-solid fa-arrow-right"></i>
                        </button>
                    <?php } ?>
                </div>

                <div class="material-list" id="popularMaterialList">
                    <?php if (!empty($materi_populer)) { ?>
                        <?php foreach ($materi_populer as $index => $materi) { ?>
                            <?php $gambar = materialImage($materi); ?>

                            <a
                                href="<?= materialUrl($materi['jenis'], (int)$materi['id_materi']); ?>"
                                class="material-card <?= $index >= 3 ? 'popular-extra' : ''; ?>">

                                <div class="material-image">
                                    <?php if ($gambar !== '') { ?>
                                        <img
                                            src="<?= htmlspecialchars($gambar); ?>"
                                            alt="<?= htmlspecialchars($materi['judul']); ?>"
                                            loading="lazy"
                                            onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <?php } ?>

                                    <div class="material-image-fallback" <?= $gambar !== '' ? 'style="display:none"' : ''; ?>>
                                        <i class="fa-solid <?= $materi['jenis'] === 'video' ? 'fa-circle-play' : 'fa-book-open'; ?>"></i>
                                    </div>
                                </div>

                                <div class="material-info">
                                    <h3><?= htmlspecialchars($materi['judul']); ?></h3>

                                    <div class="material-meta">
                                        <span class="badge <?= $materi['jenis'] === 'video' ? 'badge-video' : ''; ?>">
                                            <?= $materi['jenis'] === 'video' ? 'Video' : 'Modul Ajar'; ?>
                                        </span>

                                        <span><?= htmlspecialchars($materi['nama_kelas'] ?? 'Tanpa Kelas'); ?></span>

                                        <span class="access-count">
                                            <i class="fa-solid <?= $materi['jenis'] === 'video' ? 'fa-eye' : 'fa-download'; ?>"></i>
                                            <?= number_format((int)$materi['jumlah_akses'], 0, ',', '.'); ?>
                                        </span>
                                    </div>
                                </div>

                                <i class="fa-solid fa-chevron-right material-arrow"></i>
                            </a>
                        <?php } ?>
                    <?php } else { ?>
                        <div class="empty-material">
                            <i class="fa-solid fa-book-open"></i>
                            <h3>Belum ada materi populer</h3>
                            <p>Materi akan tampil setelah guru mempublikasikan modul atau video.</p>
                        </div>
                    <?php } ?>
                </div>
            </section>

            <!-- STATISTICS -->
            <section class="section">
                <div class="section-header">
                    <h2>STATISTIK PEMBELAJARAN</h2>
                </div>

                <div class="statistics">
                    <a href="modulajar.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fa-solid fa-book"></i>
                        </div>

                        <div>
                            <span>Total Modul</span>
                            <strong><?= number_format($total_modul, 0, ',', '.'); ?></strong>
                        </div>
                    </a>

                    <a href="video.php" class="stat-card">
                        <div class="stat-icon">
                            <i class="fa-solid fa-video"></i>
                        </div>

                        <div>
                            <span>Total Video</span>
                            <strong><?= number_format($total_video, 0, ',', '.'); ?></strong>
                        </div>
                    </a>

                    <a href="#materiPopuler" class="stat-card">
                        <div class="stat-icon">
                            <i class="fa-solid fa-chart-line"></i>
                        </div>

                        <div>
                            <span>Total Akses</span>
                            <strong><?= number_format($total_akses, 0, ',', '.'); ?></strong>
                        </div>
                    </a>

                    <a href="#kelasSection" class="stat-card">
                        <div class="stat-icon">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>

                        <div>
                            <span>Total Kelas</span>
                            <strong><?= number_format($total_kelas, 0, ',', '.'); ?></strong>
                        </div>
                    </a>
                </div>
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
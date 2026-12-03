<?php

require_once "config/cache.php";
if (cache_publik_start('modulajar', 120)) { /* halaman dilayani dari cache */ }

include "config/database.php";
require_once "config/notifikasi.php";

// Data notifikasi lonceng (materi terbaru yang diunggah guru)
$daftar_notifikasi = notifikasiDaftar(5);
$jumlah_notifikasi = notifikasiJumlahBaru(7);

// Variabel penanda menu aktif di sidebar (halaman ini tidak punya kelas aktif)
$id_kelas = 0;


$query=mysqli_query($conn,"

SELECT 
modul.*,
kelas.nama_kelas,
guru.nama_guru

FROM modul

JOIN kelas
ON modul.id_kelas = kelas.id_kelas

JOIN guru
ON modul.id_guru = guru.id_guru

WHERE modul.status='publish'

ORDER BY modul.created_at DESC

");
?>

<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <title>Modul Ajar - D-SPORT LIB</title>
        <link rel="icon" type="image/png" href="assets/icon/android-chrome-192x192.png">
        <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
        <!-- Google Font -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
        <link rel="stylesheet" href="style/modulajar.css">
        <link rel="stylesheet" href="style/mobile.css">
    </head>
    <body>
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
                    <a href="modulajar.php" class="menu-item active">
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
            <!-- ================= MAIN ================= -->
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
                            <button class="icon-button notification-button" id="notificationButton" type="button" aria-label="Notifikasi materi terbaru">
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
                <!-- ================= CONTENT ================= -->
                <div class="content">
                    <!-- BREADCRUMB -->
                    <div class="breadcrumb">
                        <a href="index.php">
                            Dashboard
                        </a>
                        <i class="fa-solid fa-chevron-right"></i>
                        <span>Modul Ajar</span>
                    </div>
                    <!-- PAGE HEADER -->
                    <section class="page-header">
                        <div>
                            <h1>
                                Modul Ajar
                            </h1>
                        </div>
                        <button class="filter-mobile">
                            <i class="fa-solid fa-filter"></i>
                            Filter
                        </button>
                    </section>
                    <!-- SEARCH -->
                    <div class="search-section">
                        <div class="search-box">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input type="text" id="moduleSearch" placeholder="Cari modul, materi, atau topik..." >
                        </div>
                    </div>
                    <!-- FILTER -->
                    <div class="filter-area">
                        <div class="filter-left">
                            <span class="filter-label">
                                Filter Kelas
                            </span>
                            <button class="filter-btn active" data-kelas="all">
                                Semua
                            </button>
                            <button class="filter-btn" data-kelas="1">
                                Class VII
                            </button>
                            <button class="filter-btn" data-kelas="2">
                                Class VIII
                            </button>
                            <button class="filter-btn" data-kelas="3">
                                Class IX
                            </button>
                        </div>
                        <div class="filter-right">
                            <label for="sort">
                                Urutkan:
                            </label>
                            <select id="sort">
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
                    <!-- INFORMATION -->
                    <div class="result-info">
                        <div>
                            <strong>
                                Semua Modul Ajar
                            </strong>
                            <span id="moduleResultCount"></span>
                        </div>
                    </div>
                     <!-- ================= MODUL GRID ================= -->
                    <div class="module-grid" id="moduleGrid">
                       <?php while ($data = mysqli_fetch_assoc($query)) { ?>

                        <article class="module-card"
                            data-kelas="<?= (int)$data['id_kelas']; ?>"
                            data-title="<?= htmlspecialchars($data['judul_modul'], ENT_QUOTES, 'UTF-8'); ?>"
                            data-search="<?= htmlspecialchars(($data['judul_modul'] ?? '') . ' ' . ($data['deskripsi'] ?? '') . ' ' . ($data['nama_guru'] ?? '') . ' ' . ($data['nama_kelas'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                            data-created="<?= (int)strtotime($data['created_at'] ?? 'now'); ?>">

                            <div class="module-image">

                                <img src="lihat_cover.php?id=<?= (int)$data['id_modul']; ?>"
                                alt="<?= htmlspecialchars($data['judul_modul']); ?>">

                                <span class="class-label">
                                    <?= htmlspecialchars($data['nama_kelas']); ?>
                                </span>

                            </div>

                            <div class="module-content">

                                <div class="module-type">
                                    <i class="fa-solid fa-book"></i>
                                    Modul Ajar
                                </div>

                                <h2>
                                    <?= htmlspecialchars($data['judul_modul']); ?>
                                </h2>

                                <p>
                                    <?= htmlspecialchars($data['deskripsi']); ?>
                                </p>

                                <div class="module-meta">
                                    <span>
                                        <i class="fa-solid fa-user"></i>
                                        <?= htmlspecialchars($data['nama_guru']); ?>
                                    </span>
                                </div>

                            <a
                                href="lihat_modul.php?id=<?= (int)$data['id_modul']; ?>"
                                class="detail-btn"
                                target="_blank"
                                rel="noopener noreferrer">

                                Lihat / Download Modul

                                <i class="fa-solid fa-file-pdf"></i>
                            </a>

                            </div>
                        </article>
                        <?php } ?>
                    </div>
                    <div
                        class="module-empty-state"
                        id="moduleEmptyState"
                        style="display:none;">

                        <i class="fa-solid fa-book-open"></i>

                        <h3>Modul tidak ditemukan</h3>

                        <p>
                            Coba gunakan kata kunci atau kelas yang berbeda.
                        </p>

                    </div>

                    <!-- ================= PAGINATION ================= -->
                    <div class="pagination" id="modulePagination"></div>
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

<script src="js/materi.js"></script>
    </body>
</html>
<?php
/*
|--------------------------------------------------------------------------
| GALERI SARANA & PRASARANA
|--------------------------------------------------------------------------
| Halaman publik berisi galeri foto sarana prasarana sekolah yang
| diunggah oleh guru maupun admin (tabel `galeri`).
|
| Foto disajikan lewat lihat_galeri.php?id=.. supaya nama file asli di
| folder storage tidak pernah bocor ke pengunjung.
*/

require_once "config/cache.php";
if (cache_publik_start('galeri', 600)) { /* halaman dilayani dari cache */ }

require_once "config/database.php";
require_once "config/notifikasi.php";

// Data notifikasi lonceng (materi terbaru yang diunggah guru)
$daftar_notifikasi = notifikasiDaftar(5);
$jumlah_notifikasi = notifikasiJumlahBaru(7);

$menu = [
    ['index.php', 'fa-house', 'Dashboard'],
    ['modulajar.php', 'fa-book', 'Modul Ajar'],
    ['video.php', 'fa-circle-play', 'Video Pembelajaran'],
    ['sarana.php', 'fa-building', 'Sarana dan Prasarana'],
    ['galeri.php', 'fa-images', 'Galeri Sekolah']
];

$kelas = [
    ['kelas.php?id=1', 'fa-child-reaching', 'Class VII'],
    ['kelas.php?id=2', 'fa-person-running', 'Class VIII'],
    ['kelas.php?id=3', 'fa-medal', 'Class IX']
];

// Ambil semua foto galeri yang sudah ditayangkan.
$data_galeri = mysqli_query($conn, "
    SELECT id_galeri, judul, kategori, gambar, created_at
    FROM galeri
    WHERE status = 'publish'
    ORDER BY urutan ASC, created_at DESC, id_galeri DESC
");

$galeri_items = [];
if ($data_galeri) {
    while ($row = mysqli_fetch_assoc($data_galeri)) {
        $galeri_items[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Galeri Sarana Prasarana - D-SPORT LIB</title>
    <link rel="icon" type="image/png" href="assets/icon/android-chrome-192x192.png">
    <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style/sarana.css">
    <link rel="stylesheet" href="style/galeri.css">
    <link rel="stylesheet" href="style/mobile.css">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar">
        <!-- HEADER KHUSUS SIDEBAR MOBILE -->
        <div class="sidebar-mobile-header">
            <div class="sidebar-mobile-brand">
                <div class="logo-icon"><i class="fa-solid fa-volleyball"></i></div>
                <div class="logo-text"><h2>D-SPORT LIB</h2><span>Digital Library of Sport</span></div>
            </div>
            <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Tutup menu sidebar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="logo-area sidebar-desktop-logo">
            <div class="logo-icon"><i class="fa-solid fa-volleyball"></i></div>
            <div class="logo-text"><h2>D-SPORT LIB</h2><span>Digital Library of Sport</span></div>
        </div>

        <nav class="sidebar-menu">
            <?php foreach ($menu as $item): ?>
                <a href="<?= htmlspecialchars($item[0]) ?>" class="menu-item">
                    <i class="fa-solid <?= htmlspecialchars($item[1]) ?>"></i>
                    <span><?= htmlspecialchars($item[2]) ?></span>
                </a>
            <?php endforeach; ?>

            <div class="menu-title">KELAS</div>
            <?php foreach ($kelas as $item): ?>
                <a href="<?= htmlspecialchars($item[0]) ?>" class="menu-item">
                    <i class="fa-solid <?= htmlspecialchars($item[1]) ?>"></i>
                    <span><?= htmlspecialchars($item[2]) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <a href="tentang_kami.php" class="menu-item">
                <i class="fa-solid fa-circle-info"></i><span>Tentang Kami</span>
            </a>
            <a href="#" class="menu-item" id="helpButton">
                <i class="fa-solid fa-circle-question"></i><span>Bantuan</span>
            </a>
        </div>
    </aside>

    <!-- Overlay khusus sidebar mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

    <main class="main">
        <header class="topbar">
            <div class="topbar-left">
                <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu sidebar" aria-controls="sidebar" aria-expanded="false">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <div class="mobile-logo">
                    <div class="logo-icon"><i class="fa-solid fa-volleyball"></i></div>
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

        <div class="content">
            <div class="breadcrumb">
                <a href="index.php">Dashboard</a>
                <i class="fa-solid fa-chevron-right"></i>
                <a href="sarana.php">Sarana dan Prasarana</a>
                <i class="fa-solid fa-chevron-right"></i>
                <span>Galeri</span>
            </div>

            <section class="page-header">
                <div>
                    <span class="page-kicker">GALERI UPT SPF SMP Negeri 47 Makassar</span>
                    <h1>Galeri Sarana &amp; Prasarana</h1>
                </div>
            </section>

            <?php if (empty($galeri_items)): ?>
                <div class="galeri-empty">
                    <i class="fa-regular fa-images"></i>
                    <h3>Belum ada foto galeri</h3>
                    <p>Foto sarana prasarana akan muncul di sini setelah guru atau admin mengunggahnya.</p>
                </div>
            <?php else: ?>
                <div class="galeri-grid" id="galeriGrid">
                    <?php foreach ($galeri_items as $foto): ?>
                        <button type="button" class="galeri-photo"
                            data-galeri-src="lihat_galeri.php?id=<?= (int) $foto['id_galeri'] ?>"
                            data-galeri-alt="<?= htmlspecialchars((string) $foto['judul'], ENT_QUOTES) ?>">
                            <img src="lihat_galeri.php?id=<?= (int) $foto['id_galeri'] ?>"
                                 alt="<?= htmlspecialchars((string) $foto['judul']) ?>"
                                 loading="lazy">
                            <span class="galeri-zoom"><i class="fa-solid fa-up-right-and-down-left-from-center"></i></span>
                        </button>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- LIGHTBOX FOTO -->
<div class="galeri-lightbox" id="galeriLightbox" aria-hidden="true">
    <button type="button" class="galeri-lightbox-close" id="galeriLightboxClose" aria-label="Tutup foto">
        <i class="fa-solid fa-xmark"></i>
    </button>
    <div class="galeri-lightbox-body">
        <img id="galeriLightboxImg" src="" alt="">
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
            <a href="sarana.php">
                <i class="fa-solid fa-building"></i>
                Sarana
            </a>

            <a href="modulajar.php">
                <i class="fa-solid fa-book"></i>
                Modul Ajar
            </a>
        </div>
    </div>
</div>

<script src="js/sarana.js"></script>
<script src="js/galeri.js"></script>
</body>
</html>

<?php
require_once "config/cache.php";
if (cache_publik_start('tentang', 3600)) { /* halaman dilayani dari cache */ }
// Halaman statis. Ganti identitas dan isi berikut sesuai profil resmi sekolah.
$nama_sekolah = 'UPT SPF SMP Negeri 47 Makassar';
$alamat_sekolah = 'Jl. Urip Sumoharjo No.230, Maccini, Kec. Makassar, Kota Makassar, Sulawesi Selatan 90232';
$email_sekolah = 'smpn47mks@gmail.com';

// Gambar halaman Tentang Kami. Cukup ganti path di bawah ini jika ingin mengganti gambar.
$hero_image = 'assets/69988052-6.jpg';
$profile_images = [
    'assets/slide1.jpeg',
    'assets/slide2.jpg',
    'assets/slide3.jpeg',
    'assets/slide4.jpeg',
    'assets/slide5.jpeg',
    'assets/slide6.jpg',
];
$vision_image = 'assets/IMG-20240607-WA0029.jpg';
$mission_image = 'assets/IMG-20260817-WA0077.jpg';

// Slider foto pada card Profil.
// Anda bisa mengganti, menambah, atau menghapus path gambar di array ini.
$profile_images = array_values(array_unique($profile_images));

$maps_query = rawurlencode($nama_sekolah . ', ' . $alamat_sekolah);

// Penanda menu aktif di sidebar (halaman ini tidak punya kelas aktif)
$id_kelas = 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Informasi sekolah, profil, visi, misi, dan lokasi <?= htmlspecialchars($nama_sekolah, ENT_QUOTES, 'UTF-8') ?>.">
    <title>Tentang Kami | D-SPORT LIB</title>
    <link rel="icon" type="image/png" href="assets/icon/android-chrome-192x192.png">
    <link rel="apple-touch-icon" href="assets/icon/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style/tentangkami.css">
    <link rel="stylesheet" href="style/mobile.css">
</head>
<body>
<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Navigasi utama">

        <!-- HEADER KHUSUS SIDEBAR MOBILE -->
        <div class="sidebar-mobile-header">
            <div class="sidebar-mobile-brand">
                <div class="logo-icon"><i class="fa-solid fa-volleyball" aria-hidden="true"></i></div>
                <div class="logo-text"><h2>D-SPORT LIB</h2><span>Digital Library of Sport</span></div>
            </div>
            <button class="sidebar-close" id="sidebarClose" type="button" aria-label="Tutup menu sidebar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <a href="index.php" class="logo-area sidebar-desktop-logo">
            <div class="logo-icon"><i class="fa-solid fa-volleyball" aria-hidden="true"></i></div>
            <div class="logo-text"><h2>D-SPORT LIB</h2><span>Digital Library of Sport</span></div>
        </a>
        <nav class="sidebar-menu" aria-label="Menu utama">
            <a href="index.php" class="menu-item"><i class="fa-solid fa-house"></i><span>Dashboard</span></a>
            <a href="modulajar.php" class="menu-item"><i class="fa-solid fa-book"></i><span>Modul Ajar</span></a>
            <a href="video.php" class="menu-item"><i class="fa-solid fa-circle-play"></i><span>Video Pembelajaran</span></a>
            <a href="sarana.php" class="menu-item"><i class="fa-solid fa-building"></i><span>Sarana dan Prasarana</span></a>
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
            <a href="tentang_kami.php" class="menu-item active" aria-current="page"><i class="fa-solid fa-circle-info"></i><span>Tentang Kami</span></a>
            <a href="#" class="menu-item" id="helpButton"><i class="fa-solid fa-circle-question"></i><span>Bantuan</span></a>
        </div>
    </aside>

    <!-- Overlay khusus sidebar mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" aria-hidden="true"></div>

    <main class="main-content">

        <!-- TOPBAR KHUSUS MOBILE (hanya tampil di layar kecil) -->
        <header class="mobile-topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Buka menu sidebar" aria-controls="sidebar" aria-expanded="false">
                <i class="fa-solid fa-bars"></i>
            </button>
            <div class="mobile-logo">
                <div class="logo-icon"><i class="fa-solid fa-volleyball" aria-hidden="true"></i></div>
                <div>
                    <strong>D-SPORT LIB</strong>
                    <small>Digital Library of Sport</small>
                </div>
            </div>
        </header>

        <section class="hero" aria-labelledby="judul-halaman">
            <div class="hero-copy">
                <h1 id="judul-halaman"><span><?= htmlspecialchars($nama_sekolah, ENT_QUOTES, 'UTF-8') ?></span></h1>
                <a class="hero-link" href="#profil">Jelajahi Profil <i class="fa-solid fa-arrow-right"></i></a>
            </div>
            <div class="hero-art" aria-hidden="true">
                <div class="art-ring ring-one"></div><div class="art-ring ring-two"></div>
                <div class="art-main">
                    <i class="fa-solid fa-school"></i>
                    <img class="hero-card-image" src="<?= htmlspecialchars($hero_image, ENT_QUOTES, 'UTF-8') ?>" alt="" onerror="this.style.display='none'">
                </div>
            </div>
        </section>

        <section id="profil" class="section profile-section" aria-labelledby="judul-profil">
            <div class="section-heading"><div>
                <span class="section-kicker">TENTANG SEKOLAH</span>
                <h2 id="judul-profil">Informasi Sekolah</h2></div><span class="section-decoration">
            </div>
            
            <div class="profile-layout">
                <div class="profile-illustration" aria-hidden="true">
                    <div class="illustration-window"><i class="fa-solid fa-building-columns"></i><div class="illus-ground"></div></div>

                    <?php foreach ($profile_images as $index => $profile_slide): ?>
                        <img
                            class="profile-card-image profile-slide<?= $index === 0 ? ' active' : '' ?>"
                            src="<?= htmlspecialchars($profile_slide, ENT_QUOTES, 'UTF-8') ?>"
                            alt=""
                            loading="<?= $index === 0 ? 'eager' : 'lazy' ?>"
                            onerror="this.style.display='none'"
                        >
                    <?php endforeach; ?>

                    <?php if (count($profile_images) > 1): ?>
                        <div class="profile-slider-dots" aria-hidden="true">
                            <?php foreach ($profile_images as $index => $_): ?>
                                <span class="profile-dot<?= $index === 0 ? ' active' : '' ?>"></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <span class="illus-label"><i class="fa-solid fa-heart"></i> Belajar, tumbuh, berprestasi</span>
                </div>
                <div class="profile-description"><span class="mini-label">PROFIL KAMI</span><h3>Pendidikan berkualitas, generasi berkarakter</h3>
                <p><strong><?= htmlspecialchars($nama_sekolah, ENT_QUOTES, 'UTF-8') ?></strong> Aktif melaksanakan kegiatan akademik serta supervisi pembelajaran secara berkala untuk meningkatkan mutu pendidik. Sekolah ini juga pernah menjadi mitra program Kampus Mengajar dari Kementerian Pendidikan.Kesiswaan: Memiliki organisasi siswa (OSIS) yang aktif mengadakan kegiatan seperti Masa Pengenalan Lingkungan Sekolah (MPLS) ramah anak, porseni, hingga acara pelepasan siswa.Lokasi: Berada di akses jalan utama Jl. Urip Sumohardjo, berdekatan dengan kawasan Maccini dan fasilitas umum di sekitar pusat kota Makassar.</p>
                <p>Melalui <strong>D-SPORT LIB</strong>, kami menyediakan akses materi ajar, video pembelajaran, serta informasi sarana dan prasarana untuk mendukung pembelajaran pendidikan jasmani dan olahraga, berkomitmen menghadirkan pengalaman belajar yang mendukung pengembangan pengetahuan, karakter, kreativitas, dan keterampilan peserta didik.</p><div class="profile-info"><div><i class="fa-solid fa-location-dot"></i><span><small>Alamat sekolah</small><?= htmlspecialchars($alamat_sekolah, ENT_QUOTES, 'UTF-8') ?></span></div><div><i class="fa-solid fa-envelope"></i><span><small>Email</small><?= htmlspecialchars($email_sekolah, ENT_QUOTES, 'UTF-8') ?></span></div></div></div>
            </div>
        </section>

        <section class="section vision-section" aria-labelledby="judul-visi-misi"><div class="section-heading center-heading">
            <span class="section-kicker">
                ARAH DAN TUJUAN
            </span><h2 id="judul-visi-misi">Visi &amp; Misi D-SPORT LIB </h2></div>
            <div class="vision-grid">
            <article class="purpose-card vision-card">
                    <img class="purpose-bg-image" src="<?= htmlspecialchars($vision_image, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
                    <div class="purpose-icon"><i class="fa-solid fa-eye"></i>
                </div><span class="card-tag"></span><h3>VISI</h3>
                <p>Mewujudkan pembelajaran PJOK yang inklusif, mandiri, dan berbasis teknologi digital melalui Digital Library of Sport (D-SPORT LIB) 
                sebagai pusat rujukan visual gerak yang dapat diakses oleh seluruh peserta didik dan guru, kapan saja dan di mana saja.</p>
                <span class="purpose-watermark"></span>
            </article>
            <article class="purpose-card mission-card">
                <img class="purpose-bg-image" src="<?= htmlspecialchars($mission_image, ENT_QUOTES, 'UTF-8') ?>" alt="" aria-hidden="true">
                <div class="purpose-icon"><i class="fa-solid fa-bullseye"></i></div><span class="card-tag"></span><h3>MISI</h3><ul>
            <li>Menyediakan akses belajar yang merata — menghadirkan modul ajar dan video demonstrasi gerak PJOK yang gratis, ringan, dan mudah diakses tanpa terkendala keterbatasan buku fisik atau perangkat.</li>
            <li>Meningkatkan pemahaman visual gerak siswa — menyajikan pustaka video demonstrasi teknik gerak yang benar (correct posture & biomechanics) untuk mempercepat pembentukan motor memory dan mengurangi risiko cedera.</li>
            <li>Mendukung pembelajaran berdiferensiasi — mengembangkan modul ajar bertingkat (basic, intermediate, advanced) yang mengakomodasi gaya belajar visual, auditori, dan kinestetik sesuai prinsip Kurikulum Merdeka.</li>
            <li>Memperkuat kapasitas guru PJOK — menyediakan bank modul ajar, Alur Tujuan Pembelajaran (ATP), dan rubrik asesmen siap pakai untuk membantu guru mengajar secara lebih efektif dan efisien.</li>
            <li>Mengatasi keterbatasan sarana prasarana — menghadirkan panduan modifikasi alat olahraga berbahan daur ulang/lokal sebagai solusi tepat guna bagi sekolah dengan sarpras terbatas.</li>
        </ul><span class="purpose-watermark"></span></article></div>
        </section>

        <section class="section features-section" aria-labelledby="judul-layanan"><div class="section-heading"><div><span class="section-kicker">D-SPORT LIB</span><h2 id="judul-layanan">Apa yang Kami Sediakan?</h2></div></div><div class="feature-grid"><div class="feature-card"><div class="feature-icon feature-blue"><i class="fa-solid fa-book-open-reader"></i></div><h3>Modul Ajar</h3></div><div class="feature-card"><div class="feature-icon feature-orange"><i class="fa-solid fa-circle-play"></i></div><h3>Video Pembelajaran</h3></div><div class="feature-card"><div class="feature-icon feature-green"><i class="fa-solid fa-dumbbell"></i></div><h3>Sarana Olahraga</h3></div></div></section>

        <section class="section location-section" aria-labelledby="judul-lokasi"><div class="section-heading"><div><span class="section-kicker">KUNJUNGI KAMI</span><h2 id="judul-lokasi">Lokasi Sekolah</h2></div></div><div class="location-card"><div class="location-details"><div class="location-pin"><i class="fa-solid fa-location-dot"></i></div><h3>Alamat Sekolah</h3><p><?= htmlspecialchars($nama_sekolah, ENT_QUOTES, 'UTF-8') ?></p><p><?= htmlspecialchars($alamat_sekolah, ENT_QUOTES, 'UTF-8') ?></p><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= $maps_query ?>" target="_blank" rel="noopener noreferrer">Buka Google Maps <i class="fa-solid fa-arrow-up-right-from-square"></i></a></div><div class="map-wrap"><iframe title="Peta lokasi sekolah" src="https://maps.google.com/maps?q=<?= $maps_query ?>&amp;output=embed" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe></div></div></section>
        <footer class="footer"><span>&copy; <?= date('Y') ?> D-SPORT LIB. All rights reserved.</span><span>Digital Library of Sport Made with Irfan B, Khusnul Khatimah, Ramli, Ruswaldy, Riyadi Ramadani B</span></footer>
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
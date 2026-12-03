<?php
/*
|--------------------------------------------------------------------------
| KELOLA GALERI SARANA & PRASARANA
|--------------------------------------------------------------------------
| Halaman pengelolaan galeri untuk Guru — MURNI FOTO.
|
| Tidak ada judul, kategori, atau keterangan apa pun: cukup unggah foto
| dan foto itu langsung tampil di halaman galeri siswa.
|
| Gambar disimpan di storage/galeri/ dan disajikan lewat lihat_galeri.php.
*/

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$akunGuru = wajib_login_panel($conn, 'guru');
$id_guru   = (int) $_SESSION['id_guru'];
$nama_guru = (string) ($_SESSION['nama_guru'] ?? 'Guru');
$mapel     = (string) ($_SESSION['mapel'] ?? 'Mata Pelajaran');

/* ---------- Notifikasi hasil aksi ---------- */

$pesanSukses = '';
$pesanError  = '';

$kodePesan = (string) ($_GET['pesan'] ?? '');
$mapPesan = [
    'ditambahkan' => 'Foto berhasil diunggah dan langsung tampil di galeri.',
    'dihapus'     => 'Foto berhasil dihapus.',
];
if (isset($mapPesan[$kodePesan])) {
    $pesanSukses = $mapPesan[$kodePesan];
}

$kodeError = (string) ($_GET['error'] ?? '');
$mapError = [
    'gambar'    => 'Gagal mengunggah gambar. Pastikan format JPG, PNG, atau WEBP dan ukurannya di bawah 5 MB.',
    'tidak-ada' => 'Foto tidak ditemukan.',
];
if (isset($mapError[$kodeError])) {
    $pesanError = $mapError[$kodeError];
}

/* ---------- Statistik ---------- */

$stat = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(id_guru = $id_guru), 0) AS total_saya
    FROM galeri
")) ?: [];

$total_galeri = (int) ($stat['total'] ?? 0);
$total_saya   = (int) ($stat['total_saya'] ?? 0);

/* ---------- Daftar foto galeri ---------- */

$data_galeri = mysqli_query($conn, "
    SELECT g.id_galeri, g.gambar, g.created_at, g.id_guru, gr.nama_guru
    FROM galeri g
    LEFT JOIN guru gr ON g.id_guru = gr.id_guru
    ORDER BY g.urutan ASC, g.created_at DESC, g.id_galeri DESC
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Galeri | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="style/kelolavideo.css">
    <link rel="stylesheet" href="style/kelolagaleri.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo"><i class="fa-solid fa-volleyball"></i></div>
            <div class="brand-text">
                <h2>D-SPORT LIB</h2>
            </div>
        </div>
        <nav class="sidebar-menu">
            <a href="<?= htmlspecialchars(panel_url('guru.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></a>
            <a href="<?= htmlspecialchars(panel_url('kelolamodul.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-book"></i><span>Kelola Modul Ajar</span></a>
            <a href="<?= htmlspecialchars(panel_url('kelolavideo.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-video"></i><span>Kelola Video</span></a>
            <a href="<?= htmlspecialchars(panel_url('kelolagaleri.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item active"><i class="fa-solid fa-images"></i><span>Kelola Galeri</span></a>
            <a href="<?= htmlspecialchars(panel_url('monitoring.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-chart-simple"></i><span>Monitoring</span></a>

            

            <div class="menu-title">AKUN</div>

            <a href="<?= htmlspecialchars(panel_url('profil.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-user"></i><span>Profil Guru</span></a>
            <a href="<?= htmlspecialchars(panel_url('pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-gear"></i><span>Pengaturan</span></a>
        </nav>
        <div class="sidebar-footer">
            <a href="<?= htmlspecialchars(panel_url('logout.php'), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-right-from-bracket"></i><span>Keluar</span></a>
        </div>
    </aside>

    <main class="main-content">
        <header class="topbar">
            <div class="topbar-spacer"></div>
            <div class="teacher-profile">
                <div class="teacher-avatar"><i class="fa-solid fa-user"></i></div>
                <div class="teacher-info">
                    <strong><?= htmlspecialchars($nama_guru); ?></strong>
                    <span><?= htmlspecialchars($mapel); ?></span>
                </div>
            </div>
        </header>

        <div class="page-content">
            <section class="page-banner galeri-banner">
                <div class="banner-text">
                    <span>GALERI SEKOLAH</span>
                    <h1>Kelola Galeri Sarana &amp; Prasarana</h1>
                    <p>Cukup unggah foto sarana prasarana sekolah. Setiap foto yang diunggah langsung tampil di halaman galeri siswa.</p>
                </div>
                <div class="banner-icon"><i class="fa-solid fa-images"></i></div>
            </section>

            <?php if ($pesanSukses !== ''): ?>
                <div class="galeri-alert success">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?= htmlspecialchars($pesanSukses); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($pesanError !== ''): ?>
                <div class="galeri-alert error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span><?= htmlspecialchars($pesanError); ?></span>
                </div>
            <?php endif; ?>

            <section class="stats-grid galeri-stats">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fa-solid fa-images"></i></div>
                    <div class="stat-info">
                        <span>Total Foto</span>
                        <strong><?= number_format($total_galeri, 0, ",", "."); ?></strong>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fa-solid fa-user-check"></i></div>
                    <div class="stat-info">
                        <span>Diunggah oleh Saya</span>
                        <strong><?= number_format($total_saya, 0, ",", "."); ?></strong>
                    </div>
                </div>
            </section>

            <div class="section-heading">
                <div>
                    <h2>Foto Galeri</h2>
                    <p>Klik <strong>Tambah Foto</strong> untuk mengunggah. Klik ikon hapus untuk membuang foto.</p>
                </div>
                <div class="heading-actions">
                    <a href="../galeri.php" target="_blank" class="ghost-btn"><i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Galeri</a>
                    <button type="button" class="add-video-btn" onclick="openAddGaleriModal()"><i class="fa-solid fa-plus"></i> Tambah Foto</button>
                </div>
            </div>

            <?php if (mysqli_num_rows($data_galeri) === 0): ?>
                <div class="galeri-empty-cell galeri-empty-box">
                    <i class="fa-regular fa-images"></i>
                    <strong>Belum ada foto</strong>
                    <span>Klik "Tambah Foto" untuk mengunggah dokumentasi sarana prasarana sekolah.</span>
                </div>
            <?php else: ?>
                <div class="galeri-manage-grid" id="galeriManageGrid">
                    <?php while ($g = mysqli_fetch_assoc($data_galeri)): ?>
                        <?php
                            // Guru hanya boleh menghapus foto miliknya; admin boleh semua.
                            $bolehHapus = ((int) $g['id_guru'] === $id_guru);
                        ?>
                        <div class="galeri-manage-item">
                            <a class="galeri-manage-photo" href="../lihat_galeri.php?id=<?= (int) $g['id_galeri']; ?>" target="_blank" title="Lihat foto">
                                <img src="../lihat_galeri.php?id=<?= (int) $g['id_galeri']; ?>" alt="Foto galeri" loading="lazy">
                            </a>

                            <?php if ($bolehHapus): ?>
                                <form class="galeri-manage-delete" method="POST" action="<?= htmlspecialchars(panel_url('hapus_galeri.php'), ENT_QUOTES, 'UTF-8'); ?>" onsubmit="return confirm('Yakin ingin menghapus foto ini? Foto akan langsung hilang dari halaman galeri siswa.');">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="id_galeri" value="<?= (int) $g['id_galeri']; ?>">
                                    <button type="submit" title="Hapus foto"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            <?php else: ?>
                                <span class="galeri-manage-lock" title="Hanya pengunggah yang bisa menghapus"><i class="fa-solid fa-lock"></i></span>
                            <?php endif; ?>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- ===================== POPUP TAMBAH FOTO ===================== -->
<div class="video-modal-overlay" id="addGaleriModal">
    <div class="video-modal-card">
        <button type="button" class="video-modal-close" onclick="closeAddGaleriModal()"><i class="fa-solid fa-xmark"></i></button>
        <div class="video-modal-header">
            <div class="video-modal-icon"><i class="fa-solid fa-image"></i></div>
            <h2>Unggah Foto</h2>
            <p>Pilih satu foto sarana prasarana. Foto langsung tampil di halaman galeri siswa.</p>
        </div>

        <form action="<?= htmlspecialchars(panel_url('galeri_aksi.php'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" enctype="multipart/form-data" class="video-form">
            <?= csrf_field(); ?>
            <input type="hidden" name="aksi" value="tambah">

            <div class="video-form-group">
                <label class="galeri-dropzone galeri-dropzone-lg" for="addGaleriFile">
                    <i class="fa-solid fa-cloud-arrow-up"></i>
                    <strong>Klik untuk memilih foto</strong>
                    <span>Format JPG, PNG, atau WEBP · maksimal 5 MB</span>
                    <input type="file" id="addGaleriFile" name="gambar" accept="image/jpeg,image/png,image/webp" required>
                </label>
                <div class="galeri-preview" id="addGaleriPreview" hidden>
                    <img src="" alt="Pratinjau foto">
                </div>
            </div>

            <button type="submit" class="video-submit-btn"><i class="fa-solid fa-cloud-arrow-up"></i> Unggah Foto</button>
        </form>
    </div>
</div>

<script src="../js/kelolagaleri.js"></script>
</body>
</html>

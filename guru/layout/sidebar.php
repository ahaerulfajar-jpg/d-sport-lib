<?php
/*
|--------------------------------------------------------------------------
| SIDEBAR + HEADER BERSAMA
|--------------------------------------------------------------------------
| Panel ditentukan oleh guard halaman melalui konstanta DSPORT_PANEL.
| Admin hanya melihat fungsi administrasi; Guru melihat fungsi pembelajaran.
*/

if (!isset($menuAktif)) $menuAktif = '';

$namaSisi = (string) ($_SESSION['nama_guru'] ?? 'Pengguna');
$mapelSisi = (string) ($_SESSION['mapel'] ?? '');
$isAdmin = defined('DSPORT_PANEL') && DSPORT_PANEL === 'admin';

if (!function_exists('sidebarItem')) {
    function sidebarItem(string $menu, string $aktif): string
    {
        return $menu === $aktif ? ' class="active"' : '';
    }
}
?>
<aside class="sidebar">
    <div class="logo">
        <div class="logo-icon"><i class="fa-solid fa-volleyball"></i></div>
        <div><h3>D-SPORT LIB</h3><span><?= $isAdmin ? 'Administrator Panel' : 'Teacher Panel'; ?></span></div>
    </div>

    <nav>
        <a href="<?= htmlspecialchars(panel_url('guru.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('dashboard', $menuAktif); ?>><i class="fa-solid fa-chart-line"></i> Dashboard</a>

        <?php if ($isAdmin): ?>
            <a href="<?= htmlspecialchars(panel_url('admin_akun.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('akun', $menuAktif); ?>><i class="fa-solid fa-users-gear"></i> Kelola Akun Guru</a>
            <a href="<?= htmlspecialchars(panel_url('admin_modul.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('modul', $menuAktif); ?>><i class="fa-solid fa-book"></i> Data Modul Ajar</a>
            <a href="<?= htmlspecialchars(panel_url('admin_video.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('video', $menuAktif); ?>><i class="fa-solid fa-video"></i> Data Video Pembelajaran</a>
            <a href="<?= htmlspecialchars(panel_url('admin_konten.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('konten', $menuAktif); ?>><i class="fa-solid fa-check-double"></i> Persetujuan Konten</a>
            <a href="<?= htmlspecialchars(panel_url('admin_monitoring.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('monitoring-admin', $menuAktif); ?>><i class="fa-solid fa-chart-pie"></i> Monitoring Sistem</a>
            <a href="<?= htmlspecialchars(panel_url('admin_riwayat.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('riwayat', $menuAktif); ?>><i class="fa-solid fa-clock-rotate-left"></i> Riwayat Aktivitas</a>
            <h5>AKUN</h5>
            <a href="<?= htmlspecialchars(panel_url('admin_pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('pengaturan-admin', $menuAktif); ?>><i class="fa-solid fa-gear"></i> Pengaturan Akun</a>
            <a href="<?= htmlspecialchars(panel_url('admin_2fa.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('keamanan-admin', $menuAktif); ?>><i class="fa-solid fa-shield-halved"></i> Keamanan 2FA</a>
        <?php else: ?>
            <a href="<?= htmlspecialchars(panel_url('kelolamodul.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('modul', $menuAktif); ?>><i class="fa-solid fa-book"></i> Kelola Modul Ajar</a>
            <a href="<?= htmlspecialchars(panel_url('kelolavideo.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('video', $menuAktif); ?>><i class="fa-solid fa-video"></i> Kelola Video</a>
            <a href="<?= htmlspecialchars(panel_url('kelolagaleri.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('galeri', $menuAktif); ?>><i class="fa-solid fa-images"></i> Kelola Galeri</a>
            <a href="<?= htmlspecialchars(panel_url('monitoring.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('monitoring', $menuAktif); ?>><i class="fa-solid fa-chart-simple"></i> Monitoring</a>
            <h5>AKUN</h5>
            <a href="<?= htmlspecialchars(panel_url('profil.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('profil', $menuAktif); ?>><i class="fa-solid fa-user"></i> Profil Guru</a>
            <a href="<?= htmlspecialchars(panel_url('pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>"<?= sidebarItem('pengaturan', $menuAktif); ?>><i class="fa-solid fa-gear"></i> Pengaturan</a>
        <?php endif; ?>
    </nav>

    <div class="logout">
        <a href="<?= htmlspecialchars(panel_url('logout.php'), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
    </div>
</aside>

<main class="main">
    <header class="header">
        <div class="profile">
            <div class="avatar"><i class="fa-solid fa-user"></i></div>
            <div>
                <b><?= htmlspecialchars($namaSisi, ENT_QUOTES, 'UTF-8'); ?></b>
                <small><?= htmlspecialchars($isAdmin ? 'Administrator' : $mapelSisi, ENT_QUOTES, 'UTF-8'); ?></small>
            </div>
        </div>
    </header>

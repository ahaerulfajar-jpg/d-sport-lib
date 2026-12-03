<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

$panel = panel_dari_request();
if ($panel === null) {
    // Saat kedua sesi aktif, panel harus disebutkan pada URL agar tab tidak ambigu.
    header('Location: login.php?pesan=pilih-panel');
    exit;
}

$akunAktif = wajib_login_panel($conn, $panel);
$isAdmin = ($panel === 'admin');
$id_guru = (int) $_SESSION['id_guru'];
$nama_guru = (string) ($_SESSION['nama_guru'] ?? ($isAdmin ? 'Admin' : 'Guru'));
$mapel = (string) ($_SESSION['mapel'] ?? 'Mata Pelajaran');

function ambilSatu($conn, $sql, $id_guru = null) {
    if ($id_guru === null) {
        $result = mysqli_query($conn, $sql);
        if ($result && $row = mysqli_fetch_assoc($result)) {
            return (int) array_values($row)[0];
        }
        return 0;
    }

    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_guru);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $row ? (int) array_values($row)[0] : 0;
}

function waktuRelatif($datetime) {
    if (!$datetime) return "-";

    $waktu = strtotime($datetime);
    $selisih = time() - $waktu;

    if ($selisih < 60) return "Baru saja";
    if ($selisih < 3600) return floor($selisih / 60) . " menit lalu";
    if ($selisih < 86400) return floor($selisih / 3600) . " jam lalu";
    if ($selisih < 604800) return floor($selisih / 86400) . " hari lalu";

    return date("d M Y", $waktu);
}

// Muat data sesuai kewenangan panel yang sedang aktif.
if ($isAdmin) {
    $total_pending_akun = ambilSatu($conn, "SELECT COUNT(*) AS total FROM guru WHERE status = 'pending'");
    $total_pending_modul = ambilSatu($conn, "SELECT COUNT(*) AS total FROM modul WHERE status IN ('pending','menunggu')");
    $total_pending_video = ambilSatu($conn, "SELECT COUNT(*) AS total FROM video WHERE status IN ('pending','menunggu')");
    $total_riwayat = ambilSatu($conn, "SELECT COUNT(*) AS total FROM audit_log");
    $total_pending_konten = $total_pending_modul + $total_pending_video;
} else {
    $total_modul = ambilSatu(
        $conn,
        "SELECT COUNT(*) AS total FROM modul WHERE id_guru = ?",
        $id_guru
    );
    $total_video = ambilSatu(
        $conn,
        "SELECT COUNT(*) AS total FROM video WHERE id_guru = ?",
        $id_guru
    );
    $total_view = ambilSatu(
        $conn,
        "SELECT COALESCE(SUM(jumlah_view),0) AS total FROM video WHERE id_guru = ?",
        $id_guru
    );
    $total_kelas = ambilSatu($conn, "SELECT COUNT(*) AS total FROM kelas");

    $aktivitas = [];
    $sqlAktivitas = "
        SELECT 'modul' AS jenis, m.judul_modul AS judul, k.nama_kelas, m.updated_at AS waktu
        FROM modul m
        LEFT JOIN kelas k ON m.id_kelas = k.id_kelas
        WHERE m.id_guru = ?
        UNION ALL
        SELECT 'video' AS jenis, v.judul_video AS judul, k.nama_kelas, v.created_at AS waktu
        FROM video v
        LEFT JOIN kelas k ON v.id_kelas = k.id_kelas
        WHERE v.id_guru = ?
        ORDER BY waktu DESC
        LIMIT 5
    ";
    $stmt = mysqli_prepare($conn, $sqlAktivitas);
    mysqli_stmt_bind_param($stmt, "ii", $id_guru, $id_guru);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) $aktivitas[] = $row;
    mysqli_stmt_close($stmt);
}

?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title><?= $isAdmin ? 'Dashboard Admin' : 'Dashboard Guru'; ?> | D-SPORT LIB</title>
     <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/guru.css">
    <?php if ($isAdmin): ?><link rel="stylesheet" href="style/admin.css"><?php endif; ?>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>
<div class="layout">

    <?php
    $menuAktif = 'dashboard';
    require __DIR__ . '/layout/sidebar.php';
    ?>

        <section class="content">
            <?php if ($isAdmin): ?>
                <div class="welcome">
                    <div>
                        <span>ADMINISTRATOR</span>
                        <h1>Kelola Administrasi<br>D-SPORT LIB</h1>
                    </div>
                    <i class="fa-solid fa-shield-halved"></i>
                </div>

                <div class="stats">
                    <div class="stat-card">
                        <div class="icon blue"><i class="fa-solid fa-user-clock"></i></div>
                        <div><span>Akun Menunggu</span><h2><?= number_format($total_pending_akun); ?></h2></div>
                    </div>
                    <div class="stat-card">
                        <div class="icon green"><i class="fa-solid fa-file-circle-check"></i></div>
                        <div><span>Konten Menunggu</span><h2><?= number_format($total_pending_konten); ?></h2></div>
                    </div>
                    <div class="stat-card">
                        <div class="icon purple"><i class="fa-solid fa-book"></i></div>
                        <div><span>Modul Menunggu</span><h2><?= number_format($total_pending_modul); ?></h2></div>
                    </div>
                    <div class="stat-card">
                        <div class="icon orange"><i class="fa-solid fa-clock-rotate-left"></i></div>
                        <div><span>Total Riwayat</span><h2><?= number_format($total_riwayat); ?></h2></div>
                    </div>
                </div>

                <h2 class="title">Menu Administrasi</h2>
                <div class="menu-grid">
                    <a href="<?= htmlspecialchars(panel_url('admin_akun.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                        <i class="fa-solid fa-users-gear"></i>
                        <h3>Kelola Akun Guru</h3>
                    </a>
                    <a href="<?= htmlspecialchars(panel_url('admin_modul.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                        <i class="fa-solid fa-book-open"></i>
                        <h3>Data Modul Ajar</h3>
                    </a>
                    <a href="<?= htmlspecialchars(panel_url('admin_video.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                        <i class="fa-solid fa-video"></i>
                        <h3>Data Video Pembelajaran</h3>
                    </a>
                    <a href="<?= htmlspecialchars(panel_url('admin_konten.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                        <i class="fa-solid fa-check-double"></i>
                        <h3>Persetujuan Konten</h3>
                    </a>
                    <a href="<?= htmlspecialchars(panel_url('admin_riwayat.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                        <i class="fa-solid fa-clock-rotate-left"></i>
                        <h3>Riwayat Aktivitas</h3>
                    </a>
                </div>
            <?php else: ?>


            <div class="welcome">
                <div>
                    <span>SELAMAT DATANG</span>
                    <h1>Kelola Pembelajaran <?= htmlspecialchars($mapel); ?><br>Lebih Mudah</h1>
                </div>
                <i class="fa-solid fa-chalkboard-user"></i>
            </div>

            <div class="stats">
                <div class="stat-card">
                    <div class="icon blue"><i class="fa-solid fa-book"></i></div>
                    <div><span>Modul Ajar</span><h2><?= number_format($total_modul); ?></h2></div>
                </div>

                <div class="stat-card">
                    <div class="icon green"><i class="fa-solid fa-video"></i></div>
                    <div><span>Video Pembelajaran</span><h2><?= number_format($total_video); ?></h2></div>
                </div>

                <div class="stat-card">
                    <div class="icon purple"><i class="fa-solid fa-eye"></i></div>
                    <div><span>Total Ditonton</span><h2><?= number_format($total_view); ?></h2></div>
                </div>

                <div class="stat-card">
                    <div class="icon orange"><i class="fa-solid fa-school"></i></div>
                    <div><span>Kelas Aktif</span><h2><?= number_format($total_kelas); ?></h2></div>
                </div>
            </div>

            <h2 class="title">Menu Pengelolaan</h2>

            <div class="menu-grid">
                <a href="<?= htmlspecialchars(panel_url('kelolamodul.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                    <i class="fa-solid fa-upload"></i>
                    <h3>Upload Modul</h3>
                </a>

                <a href="<?= htmlspecialchars(panel_url('kelolavideo.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                    <i class="fa-solid fa-video"></i>
                    <h3>Tambah Video</h3>
                </a>

                <div class="menu-card">
                    <i class="fa-solid fa-file-circle-plus"></i>
                    <h3>Tambah Materi</h3>
                </div>

                <a href="<?= htmlspecialchars(panel_url('monitoring.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-card">
                    <i class="fa-solid fa-chart-simple"></i>
                    <h3>Monitoring</h3>
                </a>
            </div>

            <div class="section-header">
                <h2>Aktivitas Terbaru</h2>
                <a href="<?= htmlspecialchars(panel_url('monitoring.php'), ENT_QUOTES, 'UTF-8'); ?>">Lihat Semua</a>
            </div>

            <div class="activity">
                <?php if (!empty($aktivitas)): ?>
                    <?php foreach ($aktivitas as $item): ?>
                        <?php
                            $isModul = $item['jenis'] === 'modul';
                            $warna = $isModul ? 'blue-bg' : 'green-bg';
                            $ikon = $isModul ? 'fa-solid fa-book' : 'fa-solid fa-video';
                        ?>
                        <div class="activity-item">
                            <div class="circle <?= $warna; ?>">
                                <i class="<?= $ikon; ?>"></i>
                            </div>
                            <div>
                                <h4><?= htmlspecialchars($item['judul'] ?? '-'); ?></h4>
                                <p>
                                    <?= htmlspecialchars($item['nama_kelas'] ?? 'Tanpa kelas'); ?>
                                    • <?= htmlspecialchars(waktuRelatif($item['waktu'] ?? null)); ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="activity-item">
                        <div class="circle blue-bg">
                            <i class="fa-solid fa-circle-info"></i>
                        </div>
                        <div>
                            <h4>Belum ada aktivitas</h4>
                            <p>Upload modul atau video untuk memulai.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <?php endif; ?>
        </section>
    </main>

</div>
</body>
</html>
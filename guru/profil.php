<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
$id_guru = (int) $_SESSION['id_guru'];
$nama_guru = $_SESSION['nama_guru'] ?? 'Guru';
$mapel = $_SESSION['mapel'] ?? 'Mata Pelajaran';

// Data profil terbaru dari database
$stmtProfil = mysqli_prepare($conn, "SELECT * FROM guru WHERE id_guru = ? LIMIT 1");
mysqli_stmt_bind_param($stmtProfil, "i", $id_guru);
mysqli_stmt_execute($stmtProfil);
$hasilProfil = mysqli_stmt_get_result($stmtProfil);
$profil = mysqli_fetch_assoc($hasilProfil);
mysqli_stmt_close($stmtProfil);

if (!$profil) {
    header('Location: ' . panel_url('logout.php'));
    exit;
}

function hitungStatAkun($conn, $sql, $id_guru) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $id_guru);
    mysqli_stmt_execute($stmt);
    $r = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($r);
    mysqli_stmt_close($stmt);
    return $row ? (int) array_values($row)[0] : 0;
}

$jumlah_modul = hitungStatAkun(
    $conn,
    "SELECT COUNT(*) AS t FROM modul WHERE id_guru = ?",
    $id_guru
);
$jumlah_video = hitungStatAkun(
    $conn,
    "SELECT COUNT(*) AS t FROM video WHERE id_guru = ?",
    $id_guru
);
$jumlah_view = hitungStatAkun(
    $conn,
    "SELECT COALESCE(SUM(jumlah_view), 0) AS t FROM video WHERE id_guru = ?",
    $id_guru
);

$namaProfil   = $profil['nama_guru'] ?? $nama_guru;
$usernameProfil = $profil['username'] ?? '-';
$emailProfil  = $profil['email'] ?? '-';
$mapelProfil  = $profil['mata_pelajaran'] ?? '-';
$bergabung    = !empty($profil['created_at'])
    ? date("d M Y", strtotime($profil['created_at']))
    : '-';

$inisial = function_exists('mb_substr')
    ? mb_strtoupper(mb_substr(trim($namaProfil), 0, 1))
    : strtoupper(substr(trim($namaProfil), 0, 1));
if ($inisial === '') {
    $inisial = 'G';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Profil Guru | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../guru/style/guru.css">
    <link rel="stylesheet" href="../guru/style/akun.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>

<body>
<div class="layout">

    <?php
    $menuAktif = 'profil';
    require __DIR__ . '/layout/sidebar.php';
    ?>

        <section class="content">

            <div class="akun-hero">
                <div class="akun-avatar"><?= htmlspecialchars($inisial); ?></div>

                <div class="akun-hero-info">
                    <span>PROFIL GURU</span>
                    <h1><?= htmlspecialchars($namaProfil); ?></h1>
                    <div class="akun-meta">
                        <span class="akun-badge">
                            <i class="fa-solid fa-chalkboard-user"></i>
                            <?= htmlspecialchars($mapelProfil); ?>
                        </span>
                        <span class="akun-badge">
                            <i class="fa-solid fa-calendar-days"></i>
                            Bergabung <?= htmlspecialchars($bergabung); ?>
                        </span>
                    </div>
                </div>

                <div class="akun-hero-actions">
                    <a href="<?= htmlspecialchars(panel_url('pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-hero">
                        <i class="fa-solid fa-pen"></i> Ubah Profil
                    </a>
                </div>
            </div>

            <div class="akun-grid">

                <div class="akun-card">
                    <div class="akun-card-header">
                        <div class="ic"><i class="fa-solid fa-id-card"></i></div>
                        <div>
                            <h3>Informasi Profil</h3>
                        </div>
                    </div>

                    <div class="akun-rows">
                        <div class="akun-row">
                            <label><i class="fa-solid fa-user"></i> Nama Lengkap</label>
                            <b><?= htmlspecialchars($namaProfil); ?></b>
                        </div>
                        <div class="akun-row">
                            <label><i class="fa-solid fa-at"></i> Username</label>
                            <b><?= htmlspecialchars($usernameProfil); ?></b>
                        </div>
                        <div class="akun-row">
                            <label><i class="fa-solid fa-envelope"></i> Email</label>
                            <b><?= htmlspecialchars($emailProfil); ?></b>
                        </div>
                        <div class="akun-row">
                            <label><i class="fa-solid fa-chalkboard-user"></i> Mata Pelajaran</label>
                            <b><?= htmlspecialchars($mapelProfil); ?></b>
                        </div>
                        <div class="akun-row">
                            <label><i class="fa-solid fa-calendar-days"></i> Bergabung Sejak</label>
                            <b><?= htmlspecialchars($bergabung); ?></b>
                        </div>
                        <div class="akun-row">
                            <label><i class="fa-solid fa-hashtag"></i> ID Guru</label>
                            <b><?= $id_guru; ?></b>
                        </div>
                    </div>
                </div>

                <div class="akun-card">
                    <div class="akun-card-header">
                        <div class="ic green"><i class="fa-solid fa-chart-simple"></i></div>
                        <div>
                            <h3>Statistik Mengajar</h3>
                        </div>
                    </div>

                    <div class="akun-mini-stats">
                        <div class="akun-mini blue">
                            <i class="fa-solid fa-book"></i>
                            <strong><?= number_format($jumlah_modul); ?></strong>
                            <span>Modul Ajar</span>
                        </div>
                        <div class="akun-mini green">
                            <i class="fa-solid fa-video"></i>
                            <strong><?= number_format($jumlah_video); ?></strong>
                            <span>Video</span>
                        </div>
                        <div class="akun-mini purple">
                            <i class="fa-solid fa-eye"></i>
                            <strong><?= number_format($jumlah_view); ?></strong>
                            <span>Ditonton</span>
                        </div>
                    </div>

                    <div class="akun-quick">
                        <a href="<?= htmlspecialchars(panel_url('kelolamodul.php'), ENT_QUOTES, 'UTF-8'); ?>">
                            <i class="fa-solid fa-book-open"></i> Kelola Modul Ajar
                        </a>
                        <a href="<?= htmlspecialchars(panel_url('kelolavideo.php'), ENT_QUOTES, 'UTF-8'); ?>">
                            <i class="fa-solid fa-circle-play"></i> Kelola Video
                        </a>
                    </div>
                </div>

            </div>

        </section>
    </main>

</div>
</body>
</html>
<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/youtube_helper.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
$id_guru = (int) $_SESSION['id_guru'];
$nama_guru = $_SESSION['nama_guru'] ?? 'Guru';
$mapel = $_SESSION['mapel'] ?? 'Mata Pelajaran';

function kelas_badge_video($id_kelas) {
    $id = (int) $id_kelas;
    if ($id === 1) return 'vii';
    if ($id === 2) return 'viii';
    return 'ix';
}

function waktu_video($datetime) {
    if (!$datetime) return '-';
    $time = strtotime($datetime);
    $diff = time() - $time;
    if ($diff < 60) return 'Baru saja';
    if ($diff < 3600) return floor($diff / 60) . ' menit yang lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam yang lalu';
    if ($diff < 172800) return 'Kemarin';
    if ($diff < 604800) return floor($diff / 86400) . ' hari yang lalu';
    return floor($diff / 604800) . ' minggu yang lalu';
}

// Statistik video milik guru yang sedang login
$stmtStat = mysqli_prepare($conn, "
    SELECT
        COUNT(*) AS total_video,
        SUM(CASE WHEN status='publish' THEN 1 ELSE 0 END) AS total_publish,
        SUM(CASE WHEN status='draft' THEN 1 ELSE 0 END) AS total_draft,
        COALESCE(SUM(jumlah_view), 0) AS total_view
    FROM video
    WHERE id_guru = ?
");
mysqli_stmt_bind_param($stmtStat, 'i', $id_guru);
mysqli_stmt_execute($stmtStat);
$stat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtStat)) ?: [];
mysqli_stmt_close($stmtStat);

$total_video = (int)($stat['total_video'] ?? 0);
$total_publish = (int)($stat['total_publish'] ?? 0);
$total_draft = (int)($stat['total_draft'] ?? 0);
$total_view = (int)($stat['total_view'] ?? 0);

// Daftar video guru
$stmtVideo = mysqli_prepare($conn, "
    SELECT v.*, k.nama_kelas
    FROM video v
    LEFT JOIN kelas k ON v.id_kelas = k.id_kelas
    WHERE v.id_guru = ?
    ORDER BY v.created_at DESC, v.id_video DESC
");
mysqli_stmt_bind_param($stmtVideo, 'i', $id_guru);
mysqli_stmt_execute($stmtVideo);
$data_video = mysqli_stmt_get_result($stmtVideo);

// Data kelas untuk popup tambah/edit
$data_kelas = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY id_kelas ASC");
$kelas_options = [];
while ($k = mysqli_fetch_assoc($data_kelas)) {
    $kelas_options[] = $k;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Video | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../guru/style/kelolavideo.css">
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
            <a href="<?= htmlspecialchars(panel_url('kelolavideo.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item active"><i class="fa-solid fa-video"></i><span>Kelola Video</span></a>
            <a href="<?= htmlspecialchars(panel_url('kelolagaleri.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-images"></i><span>Kelola Galeri</span></a>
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
            <section class="page-banner">
                <div class="banner-text">
                    <span>VIDEO PEMBELAJARAN</span>
                    <h1>Kelola Video Pembelajaran</h1>
                </div>
                <div class="banner-icon"><i class="fa-solid fa-video"></i></div>
            </section>

            <section class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fa-solid fa-video"></i></div>
                    <div class="stat-info">
                        <span>Total Video</span>
                        <strong><?= number_format($total_video, 0, ",", "."); ?></strong>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
                    <div class="stat-info">
                        <span>Dipublikasikan</span>
                        <strong><?= number_format($total_publish, 0, ",", "."); ?></strong>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fa-solid fa-file-video"></i></div>
                    <div class="stat-info">
                        <span>Draft Video</span>
                        <strong><?= number_format($total_draft, 0, ",", "."); ?></strong>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fa-solid fa-eye"></i></div>
                    <div class="stat-info">
                        <span>Total Ditonton</span>
                        <strong><?= number_format($total_view, 0, ",", "."); ?></strong>
                    </div>
                </div>
            </section>

            <div class="section-heading">
                <div>
                    <h2>Daftar Video Pembelajaran</h2>
                </div>
                <button type="button" class="add-video-btn" onclick="openAddVideoModal()"><i class="fa-solid fa-plus"></i> Tambah Video</button>
            </div>

            <section class="filter-box">
                <div class="search-input">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" id="videoSearch" placeholder="Cari judul video...">
                </div>
                <div class="select-wrapper">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <select id="videoClassFilter">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelas_options as $kelas): ?>
                            <option value="<?= (int)$kelas['id_kelas']; ?>"><?= htmlspecialchars($kelas['nama_kelas']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <i class="fa-solid fa-chevron-down arrow"></i>
                </div>
                <div class="select-wrapper">
                    <i class="fa-solid fa-filter"></i>
                    <select id="videoStatusFilter">
                        <option value="">Semua Status</option>
                        <option value="publish">Dipublikasikan</option>
                        <option value="pending">Menunggu Persetujuan</option>
                        <option value="draft">Draft</option>
                    </select>
                    <i class="fa-solid fa-chevron-down arrow"></i>
                </div>
            </section>

            <section class="video-table-card">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>VIDEO</th>
                                <th>KELAS</th>
                                <th>DURASI</th>
                                <th>DITONTON</th>
                                <th>TERAKHIR DIPERBARUI</th>
                                <th>STATUS</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody id="videoTableBody">
                        <?php while ($v = mysqli_fetch_assoc($data_video)): ?>
                            <?php
                                $thumb = $v['thumbnail'];
                                if (!$thumb && !empty($v['link_video'])) {
                                    $thumb = youtube_thumbnail_url($v['link_video']);
                                }
                                $embed = youtube_embed_url($v['link_video'] ?? '');
                                $badge = kelas_badge_video($v['id_kelas']);
                                $statusClass = $v['status'] === 'publish' ? 'published' : ($v['status'] === 'pending' ? 'pending' : 'draft');
                                $statusLabel = $v['status'] === 'publish' ? 'Dipublikasikan' : ($v['status'] === 'pending' ? 'Menunggu Persetujuan' : 'Draft');
                                $adaAlasanTolakVideo = ($v['status'] === 'draft' && !empty(trim((string)($v['alasan_tolak'] ?? ''))));
                                $editPayload = htmlspecialchars(json_encode([
                                    'id_video' => (int)$v['id_video'],
                                    'judul_video' => $v['judul_video'],
                                    'deskripsi' => $v['deskripsi'],
                                    'id_kelas' => (int)$v['id_kelas'],
                                    'link_video' => $v['link_video'],
                                    'durasi' => $v['durasi'],
                                    'status' => $v['status'],
                                    'alasan_tolak' => $v['alasan_tolak'] ?? ''
                                ]), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr
                                class="video-row"
                                data-title="<?= htmlspecialchars(strtolower($v['judul_video'] ?? '')); ?>"
                                data-class="<?= (int)$v['id_kelas']; ?>"
                                data-status="<?= htmlspecialchars($v['status']); ?>">
                                <td>
                                    <div class="video-info">
                                        <button
                                            type="button"
                                            class="video-thumbnail video-thumbnail-button"
                                            onclick="openPreviewVideo('<?= htmlspecialchars($embed, ENT_QUOTES); ?>','<?= htmlspecialchars($v['link_video'] ?? '', ENT_QUOTES); ?>','<?= htmlspecialchars($v['judul_video'] ?? 'Video Pembelajaran', ENT_QUOTES); ?>')">
                                            <?php if ($thumb): ?>
                                                <img src="<?= htmlspecialchars($thumb); ?>" alt="<?= htmlspecialchars($v['judul_video'] ?? 'Video'); ?>">
                                            <?php else: ?>
                                                <div class="thumbnail-fallback"><i class="fa-solid fa-video"></i></div>
                                            <?php endif; ?>
                                            <div class="thumbnail-play"><i class="fa-solid fa-play"></i></div>
                                        </button>
                                        <div class="video-name">
                                            <strong><?= htmlspecialchars($v['judul_video'] ?? '-'); ?></strong>
                                            <span><?= htmlspecialchars($v['deskripsi'] ?: 'Video Pembelajaran'); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="class-badge <?= $badge; ?>"><?= htmlspecialchars($v['nama_kelas'] ?? '-'); ?></span></td>
                                <td><?= htmlspecialchars($v['durasi'] ?: '-'); ?></td>
                                <td><span class="view-count"><i class="fa-regular fa-eye"></i> <?= number_format((int)$v['jumlah_view'], 0, ',', '.'); ?></span></td>
                                <td>
                                    <div class="date-info">
                                        <strong><?= date('d M Y', strtotime($v['created_at'])); ?></strong>
                                        <span><?= htmlspecialchars(waktu_video($v['created_at'])); ?></span>
                                    </div>
                                </td>
                                <td>
                                    <span class="status <?= $statusClass; ?>"><i></i><?= $statusLabel; ?></span>
                                    <?php if($adaAlasanTolakVideo): ?>
                                        <div style="margin-top:6px; font-size:11px; color:#d33; font-weight:600;"><i class="fa-solid fa-circle-exclamation"></i> Ditolak Admin</div>
                                        <div style="margin-top:8px; padding:8px 10px; background:#fff7f7; border:1px solid #ffd6d6; border-radius:10px;">
                                            <div style="font-size:11px; font-weight:700; color:#d33; margin-bottom:4px;"><i class="fa-solid fa-triangle-exclamation"></i> Alasan Penolakan</div>
                                            <div style="font-size:11px; line-height:1.6; color:#7a1f1f; white-space:pre-line;"><?= nl2br(htmlspecialchars((string)$v['alasan_tolak'])); ?></div>
                                            <?php if(!empty($v['ditolak_pada'])): ?>
                                                <div style="margin-top:6px; font-size:10px; color:#a33;">Ditolak pada: <?= date('d M Y, H:i', strtotime($v['ditolak_pada'])); ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <button
                                            type="button"
                                            class="action view"
                                            title="Lihat"
                                            onclick="openPreviewVideo('<?= htmlspecialchars($embed, ENT_QUOTES); ?>','<?= htmlspecialchars($v['link_video'] ?? '', ENT_QUOTES); ?>','<?= htmlspecialchars($v['judul_video'] ?? 'Video Pembelajaran', ENT_QUOTES); ?>')">
                                            <i class="fa-solid fa-eye"></i>
                                        </button>
                                        <button type="button" class="action edit" title="Edit" data-video="<?= $editPayload; ?>" onclick="openEditVideoModal(this)"><i class="fa-solid fa-pen"></i></button>
                                        <form class="delete-video-form" method="POST" action="<?= htmlspecialchars(panel_url('hapus_video.php'), ENT_QUOTES, 'UTF-8'); ?>" onsubmit="return confirm('Yakin ingin menghapus video ini? Video publish juga akan langsung hilang dari halaman siswa.');">
                                            <?= csrf_field(); ?>
                                            <input type="hidden" name="id_video" value="<?= (int)$v['id_video']; ?>">
                                            <button type="submit" class="action delete" title="Hapus"><i class="fa-solid fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <span id="videoResultCount">Menampilkan <?= $total_video; ?> video</span>
                    <div class="pagination">
                        <button class="disabled"><i class="fa-solid fa-chevron-left"></i></button>
                        <button class="active">1</button>
                        <button>2</button>
                        <button>3</button>
                        <button><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>


<!-- ===================== POPUP TAMBAH VIDEO ===================== -->
<div class="video-modal-overlay" id="addVideoModal">
    <div class="video-modal-card">
        <button type="button" class="video-modal-close" onclick="closeAddVideoModal()"><i class="fa-solid fa-xmark"></i></button>
        <div class="video-modal-header">
            <div class="video-modal-icon"><i class="fa-brands fa-youtube"></i></div>
            <h2>Tambah Video Pembelajaran</h2>
            <p>Masukkan link YouTube. Thumbnail akan dibuat otomatis dari video YouTube.</p>
        </div>

        <form action="<?= htmlspecialchars(panel_url('tambah_video.php'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="video-form">
            <?= csrf_field(); ?>
            <div class="video-form-group">
                <label>Judul Video</label>
                <input type="text" name="judul_video" placeholder="Contoh: Teknik Dasar Bola Voli" required>
            </div>

            <div class="video-form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="3" placeholder="Deskripsi singkat video"></textarea>
            </div>

            <div class="video-form-grid">
                <div class="video-form-group">
                    <label>Kelas</label>
                    <select name="id_kelas" required>
                        <option value="">Pilih Kelas</option>
                        <?php foreach ($kelas_options as $kelas): ?>
                            <option value="<?= (int)$kelas['id_kelas']; ?>"><?= htmlspecialchars($kelas['nama_kelas']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="video-form-group">
                    <label>Durasi</label>
                    <input type="text" name="durasi" placeholder="Contoh: 08:24">
                </div>
            </div>

            <div class="video-form-group">
                <label>Link YouTube</label>
                <div class="youtube-input-wrap">
                    <i class="fa-brands fa-youtube"></i>
                    <input type="url" name="link_video" placeholder="https://www.youtube.com/watch?v=..." required>
                </div>
            </div>

            <div class="video-form-group">
                <label>Status</label>
                <select name="status" required>
                    <option value="pending" selected>Ajukan untuk persetujuan Admin</option>
                    <option value="draft">Simpan sebagai Draft</option>
                </select>
            </div>

            <button type="submit" name="simpan" class="video-submit-btn"><i class="fa-solid fa-cloud-arrow-up"></i> Simpan Video</button>
        </form>
    </div>
</div>

<!-- ===================== POPUP EDIT VIDEO ===================== -->
<div class="video-modal-overlay" id="editVideoModal">
    <div class="video-modal-card">
        <button type="button" class="video-modal-close" onclick="closeEditVideoModal()"><i class="fa-solid fa-xmark"></i></button>
        <div class="video-modal-header">
            <div class="video-modal-icon edit"><i class="fa-solid fa-pen-to-square"></i></div>
            <h2>Edit Video Pembelajaran</h2>
            <p>Perubahan pada video yang sudah dipublikasikan akan diajukan kembali untuk persetujuan Admin.</p>
        </div>

        <form action="<?= htmlspecialchars(panel_url('edit_video.php'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" class="video-form">
            <?= csrf_field(); ?>
            <input type="hidden" name="id_video" id="edit_id_video">
            <div class="video-form-group">
                <label>Judul Video</label>
                <input type="text" name="judul_video" id="edit_judul_video" required>
            </div>
            <div class="video-form-group">
                <label>Deskripsi</label>
                <textarea name="deskripsi" id="edit_deskripsi_video" rows="3"></textarea>
            </div>
            <div class="video-form-grid">
                <div class="video-form-group">
                    <label>Kelas</label>
                    <select name="id_kelas" id="edit_id_kelas" required>
                        <option value="">Pilih Kelas</option>
                        <?php foreach ($kelas_options as $kelas): ?>
                            <option value="<?= (int)$kelas['id_kelas']; ?>"><?= htmlspecialchars($kelas['nama_kelas']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="video-form-group">
                    <label>Durasi</label>
                    <input type="text" name="durasi" id="edit_durasi_video">
                </div>
            </div>
            <div class="video-form-group">
                <label>Link YouTube</label>
                <div class="youtube-input-wrap">
                    <i class="fa-brands fa-youtube"></i>
                    <input type="url" name="link_video" id="edit_link_video" required>
                </div>
            </div>
            <div class="video-form-group">
                <label>Status</label>
                <select name="status" id="edit_status_video" required>
                    <option value="pending">Kirim untuk persetujuan Admin</option>
                    <option value="draft">Simpan sebagai Draft</option>
                </select>
            </div>
            <button type="submit" name="update" class="video-submit-btn"><i class="fa-solid fa-floppy-disk"></i> Simpan Perubahan</button>
        </form>
    </div>
</div>

<script src="../js/management.js"></script>
</body>
</html>
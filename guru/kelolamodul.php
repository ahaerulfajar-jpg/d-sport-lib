<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
$akunGuru = wajib_login_panel($conn, 'guru');
$id_guru=(int)$_SESSION['id_guru'];
$nama_guru = $_SESSION['nama_guru'] ?? 'Guru';
$mapel = $_SESSION['mapel'] ?? 'Mata Pelajaran';

$data_modul=mysqli_query($conn,"
SELECT modul.*,kelas.nama_kelas
FROM modul
LEFT JOIN kelas ON modul.id_kelas=kelas.id_kelas
WHERE modul.id_guru='$id_guru'
ORDER BY modul.created_at DESC
");
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Modul Ajar | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="../guru/style/kelolamodul.css">
    <link rel="stylesheet" href="../guru/style/modal_upload.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-brand">
            <div class="brand-logo"><i class="fa-solid fa-volleyball"></i></div>
            <div class="brand-text"><h2>D-SPORT LIB</h2></div>
        </div>

        <nav class="sidebar-menu">
            <a href="<?= htmlspecialchars(panel_url('guru.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-chart-line"></i><span>Dashboard</span></a>
            <a href="<?= htmlspecialchars(panel_url('kelolamodul.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item active"><i class="fa-solid fa-book"></i><span>Kelola Modul Ajar</span></a>
            <a href="<?= htmlspecialchars(panel_url('kelolavideo.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-video"></i><span>Kelola Video</span></a>
            <a href="<?= htmlspecialchars(panel_url('kelolagaleri.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-images"></i><span>Kelola Galeri</span></a>
            <a href="<?= htmlspecialchars(panel_url('monitoring.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-chart-simple"></i><span>Monitoring</span></a>
<div class="menu-title">AKUN</div>
            <a href="<?= htmlspecialchars(panel_url('profil.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-user"></i><span>Profil Guru</span></a>
            <a href="<?= htmlspecialchars(panel_url('pengaturan.php'), ENT_QUOTES, 'UTF-8'); ?>" class="menu-item"><i class="fa-solid fa-gear"></i><span>Pengaturan</span></a>
        </nav>

        <div class="sidebar-footer">
            <a href="<?= htmlspecialchars(panel_url('logout.php'), ENT_QUOTES, 'UTF-8'); ?>"><i class="fa-solid fa-right-from-bracket"></i> Keluar</a>
        </div>
    </aside>

    <main class="main-content">
        <header class="header">
            <div class="profile">
                <div class="avatar">
                    <i class="fa-solid fa-user"></i>
                </div>
                <div class="profile-info">
                    <b>
                        <?= htmlspecialchars($nama_guru); ?>
                    </b>
                    <small>
                        <?= htmlspecialchars($mapel); ?>
                    </small>
                </div>
            </div>
        </header>

        <div class="page-content">
            <section class="page-banner">
                <div class="banner-text">
                    <span>MODUL PEMBELAJARAN</span>
                    <h1>Kelola Modul Ajar</h1>
                </div>
                <div class="banner-icon"><i class="fa-solid fa-book-open"></i></div>
            </section>

            <section class="stats-grid" id="statsGrid"></section>

                       <div class="section-heading">
                <div><h2>Daftar Modul Ajar</h2></div>
                <button class="add-module-btn" onclick="openModal()">
                    <i class="fa-solid fa-plus"></i>
                    Tambah Modul
                </button>

                <!-- POPUP UPLOAD MODUL -->
                <div class="modal-overlay" id="uploadModal">

                <div class="upload-card">

                <button class="close-modal" onclick="closeModal()">
                <i class="fa-solid fa-xmark"></i>
                </button>


                <div class="upload-header">
                <div class="upload-icon">
                <i class="fa-solid fa-book-open"></i>
                </div>

                <h2>Upload Modul Pembelajaran</h2>

                </div>


                <form method="POST"
                action="<?= htmlspecialchars(panel_url('upload_modul.php'), ENT_QUOTES, 'UTF-8'); ?>"
                enctype="multipart/form-data">

                <?= csrf_field(); ?>

                <div class="input-box">
                <i class="fa-solid fa-heading"></i>
                <input type="text"
                name="judul"
                placeholder="Judul Modul"
                required>
                </div>


                <div class="input-box textarea-box">
                <i class="fa-solid fa-align-left"></i>
                <textarea
                name="deskripsi"
                placeholder="Deskripsi Modul"
                required></textarea>
                </div>


                <div class="input-box">
                <i class="fa-solid fa-school"></i>

                <select name="kelas" required>
                <option value="">Pilih Kelas</option>
                <?php
                $kelasUpload = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY id_kelas ASC");
                while ($kelas = mysqli_fetch_assoc($kelasUpload)) {
                ?>
                    <option value="<?= (int)$kelas['id_kelas']; ?>">
                        <?= htmlspecialchars($kelas['nama_kelas']); ?>
                    </option>
                <?php } ?>
                </select>

                </div>

                <div class="input-box">
                <i class="fa-solid fa-flag"></i>

                <select name="status" required>
                    <option value="pending" selected>Ajukan untuk persetujuan Admin</option>
                    <option value="draft">Simpan sebagai Draft</option>
                </select>

                </div>

                <div class="file-upload">

                    <i class="fa-solid fa-image"></i>

                    <label>
                        Pilih Cover Modul

                        <input
                            type="file"
                            name="cover"
                            accept="image/jpeg,image/png,image/webp"
                            required>
                    </label>

                </div>


                <div class="file-upload">

                <i class="fa-solid fa-file-pdf"></i>

                <label>
                Pilih File Modul PDF
                <input type="file"
                name="file"
                accept=".pdf"
                required>
                </label>

                </div>


                <button class="upload-btn"
                name="upload">

                <i class="fa-solid fa-cloud-arrow-up"></i>
                Upload Modul

                </button>

                </form>

                </div>
                </div>
            </div>

            <section class="filter-box">
                <div class="search-input">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input type="text" placeholder="Cari judul modul...">
                </div>

                <div class="select-wrapper">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <select>
                        <option>Semua Kelas</option>
                        <option>Class VII</option>
                        <option>Class VIII</option>
                        <option>Class IX</option>
                    </select>
                    <i class="fa-solid fa-chevron-down arrow"></i>
                </div>

                <div class="select-wrapper">
                    <i class="fa-solid fa-filter"></i>
                    <select>
                        <option>Semua Status</option>
                        <option>Dipublikasikan</option>
                        <option>Draft</option>
                    </select>
                    <i class="fa-solid fa-chevron-down arrow"></i>
                </div>
            </section>

            <section class="module-table-card">
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>MODUL</th>
                                <th>KELAS</th>
                                <th>PERTEMUAN</th>
                                <th>TERAKHIR DIPERBARUI</th>
                                <th>STATUS</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                            <tbody id="moduleTableBody">
                            <?php while($m=mysqli_fetch_assoc($data_modul)){ ?>
                            <tr>
                            <td>
                            <b><?= htmlspecialchars($m['judul_modul']); ?></b>
                            <br>
                            <small><?= htmlspecialchars($m['deskripsi']); ?></small>
                            </td>
                            <td><?= htmlspecialchars($m['nama_kelas'] ?? '-'); ?></td>
                            <td>-</td>
                            <td><?= date('d M Y',strtotime($m['updated_at'])); ?></td>
                            <td>
                            <?php
                            $stModul = $m['status'] ?? 'draft';
                            $stKelas = $stModul === 'publish' ? 'published' : ($stModul === 'pending' ? 'pending' : 'draft');
                            $stLabel = $stModul === 'publish' ? 'Dipublikasikan' : ($stModul === 'pending' ? 'Menunggu Persetujuan' : 'Draft');
                            $adaAlasanTolakModul = ($stModul === 'draft' && !empty(trim((string)($m['alasan_tolak'] ?? ''))));
                            ?>
                            <span class="status <?= $stKelas; ?>"><span></span><?= htmlspecialchars($stLabel); ?></span>
                            <?php if($adaAlasanTolakModul): ?>
                                <div style="margin-top:6px; font-size:11px; color:#d33; font-weight:600;"><i class="fa-solid fa-circle-exclamation"></i> Ditolak Admin</div>
                            <?php endif; ?>
                            <?php if($adaAlasanTolakModul): ?>
                                <div class="alasan-tolak-box" style="margin-top:10px; padding:10px 12px; background:#fff7f7; border:1px solid #ffd6d6; border-radius:10px;">
                                    <div style="font-size:11px; font-weight:700; color:#d33; margin-bottom:4px;"><i class="fa-solid fa-triangle-exclamation"></i> Alasan Penolakan</div>
                                    <div style="font-size:11px; line-height:1.6; color:#7a1f1f; white-space:pre-line;"><?= nl2br(htmlspecialchars((string)$m['alasan_tolak'])); ?></div>
                                    <?php if(!empty($m['ditolak_pada'])): ?>
                                        <div style="margin-top:6px; font-size:10px; color:#a33;">Ditolak pada: <?= date('d M Y, H:i', strtotime($m['ditolak_pada'])); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                            </td>
                           <td>
                                <?php
                                $data_edit = htmlspecialchars(
                                    json_encode([
                                        'id_modul'    => (int)$m['id_modul'],
                                        'judul_modul' => $m['judul_modul'],
                                        'deskripsi'   => $m['deskripsi'],
                                        'id_kelas'    => (int)$m['id_kelas'],
                                        'status'      => $m['status'],
                                        'alasan_tolak' => $m['alasan_tolak'] ?? '',
                                        'file_modul'  => $m['file_modul']
                                    ]),
                                    ENT_QUOTES,
                                    'UTF-8'
                                );
                                ?>

                                <div class="module-actions">
                                    <!-- LIHAT -->
                                <a
                                    href="../lihat_modul.php?id=<?= (int)$m['id_modul']; ?>&amp;panel=guru"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="action-btn action-view"
                                    title="Preview Modul">

                                    <i class="fa-solid fa-eye"></i>

                                </a>

                                    <!-- EDIT -->
                                    <button
                                        type="button"
                                        class="action-btn action-edit"
                                        data-modul="<?= $data_edit; ?>"
                                        onclick="openEditModal(this)"
                                        title="Edit Modul">

                                        <i class="fa-solid fa-pen"></i>

                                    </button>

                                    <!-- Edit Modul -->
                                    <div class="modal-overlay" id="editModal">
                                        <div class="upload-card edit-module-card">
                                            <button type="button" class="close-modal" onclick="closeEditModal()">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>

                                            <div class="upload-header">
                                                <div class="upload-icon edit-module-icon">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </div>
                                                <h2>Edit Modul Pembelajaran</h2>
                                            </div>

                                            <form action="<?= htmlspecialchars(panel_url('edit_modul.php'), ENT_QUOTES, 'UTF-8'); ?>" method="POST" enctype="multipart/form-data">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="id_modul" id="edit_id_modul">

                                                <div class="input-box">
                                                    <i class="fa-solid fa-heading"></i>
                                                    <input type="text" name="judul" id="edit_judul" placeholder="Judul Modul" required>
                                                </div>

                                                <div class="input-box textarea-box">
                                                    <i class="fa-solid fa-align-left"></i>
                                                    <textarea name="deskripsi" id="edit_deskripsi" placeholder="Deskripsi Modul" required></textarea>
                                                </div>

                                                <div class="input-box">
                                                    <i class="fa-solid fa-school"></i>
                                                    <select name="kelas" id="edit_kelas" required>
                                                        <option value="">Pilih Kelas</option>
                                                        <?php
                                                        $kelasEdit = mysqli_query($conn, "SELECT id_kelas, nama_kelas FROM kelas ORDER BY id_kelas ASC");
                                                        while ($kelas = mysqli_fetch_assoc($kelasEdit)) {
                                                        ?>
                                                            <option value="<?= (int)$kelas['id_kelas']; ?>">
                                                                <?= htmlspecialchars($kelas['nama_kelas']); ?>
                                                            </option>
                                                        <?php } ?>
                                                    </select>
                                                </div>

                                                <div class="input-box">
                                                    <i class="fa-solid fa-toggle-on"></i>
                                                    <select name="status" id="edit_status" required>
                                                        <option value="pending">Kirim untuk persetujuan Admin</option>
                                                        <option value="draft">Simpan sebagai Draft</option>
                                                    </select>
                                                </div>

                                                <div class="current-file">
                                                    <i class="fa-solid fa-file-pdf"></i>
                                                    <div>
                                                        <span>PDF saat ini</span>
                                                        <strong id="edit_file_name">-</strong>
                                                    </div>
                                                </div>

                                                <div class="current-cover-box">
                                                    <img id="edit_cover_preview" src="" alt="Cover modul">
                                                    <div>
                                                        <span>Cover saat ini</span>
                                                        <strong id="edit_cover_name">-</strong>
                                                    </div>
                                                </div>

                                                <div class="file-upload">
                                                    <i class="fa-solid fa-file-arrow-up"></i>
                                                    <label>
                                                        Ganti PDF <small>(opsional)</small>
                                                        <input type="file" name="file" accept="application/pdf,.pdf">
                                                    </label>
                                                </div>

                                                <div class="file-upload">
                                                    <i class="fa-solid fa-image"></i>
                                                    <label>
                                                        Ganti Cover <small>(opsional)</small>
                                                        <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
                                                    </label>
                                                </div>

                                                <button type="submit" name="update" class="upload-btn">
                                                    <i class="fa-solid fa-floppy-disk"></i>
                                                    Simpan Perubahan
                                                </button>
                                            </form>
                                        </div>
                                    </div>


                                    <!-- HAPUS -->
                                    <form
                                        action="<?= htmlspecialchars(panel_url('hapus_modul.php'), ENT_QUOTES, 'UTF-8'); ?>"
                                        method="POST"
                                        class="delete-form"
                                        onsubmit="return confirm('Yakin ingin menghapus modul ini? Modul juga akan hilang dari halaman siswa.');">

                                        <?= csrf_field(); ?>

                                        <input
                                            type="hidden"
                                            name="id_modul"
                                            value="<?= (int)$m['id_modul']; ?>">

                                        <button
                                            type="submit"
                                            class="action-btn action-delete"
                                            title="Hapus Modul">

                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                                                        </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="table-footer">
                    <span>Menampilkan 1 - 6 dari 24 modul</span>
                    <div class="pagination">
                        <button class="disabled"><i class="fa-solid fa-chevron-left"></i></button>
                        <button class="active">1</button>
                        <button>2</button>
                        <button>3</button>
                        <button>4</button>
                        <button><i class="fa-solid fa-chevron-right"></i></button>
                    </div>
                </div>
            </section>
        </div>
    </main>
</div>

<script src="../js/management.js"></script>
</body>
</html>
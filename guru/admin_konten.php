<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

$pesanFlash = [
    'konten-disetujui' => ['Sukses', 'Konten berhasil disetujui dan dipublikasikan.', 'success'],
    'konten-ditolak'   => ['Sukses', 'Konten berhasil ditolak dengan alasan.', 'success'],
    'alasan-wajib'     => ['Gagal', 'Alasan penolakan wajib diisi.', 'danger'],
][$_GET['pesan'] ?? ''] ?? null;

// Struktur database D-Sport Lib menggunakan status ENUM:
// draft, pending, publish. Kelas disimpan melalui id_kelas dan
// waktu pengajuan menggunakan created_at.
$qModul = mysqli_query(
    $conn,
    "SELECT m.*, k.nama_kelas, g.nama_guru, g.username
     FROM modul m
     LEFT JOIN kelas k ON k.id_kelas = m.id_kelas
     LEFT JOIN guru g ON g.id_guru = m.id_guru
     WHERE m.status = 'pending'
     ORDER BY m.created_at DESC, m.id_modul DESC"
);

$qVideo = mysqli_query(
    $conn,
    "SELECT v.*, k.nama_kelas, g.nama_guru, g.username
     FROM video v
     LEFT JOIN kelas k ON k.id_kelas = v.id_kelas
     LEFT JOIN guru g ON g.id_guru = v.id_guru
     WHERE v.status = 'pending'
     ORDER BY v.created_at DESC, v.id_video DESC"
);

$jumlahModulMenunggu = mysqli_num_rows($qModul);
$jumlahVideoMenunggu = mysqli_num_rows($qVideo);
$totalMenunggu        = $jumlahModulMenunggu + $jumlahVideoMenunggu;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Persetujuan Konten | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/guru.css">
    <link rel="stylesheet" href="style/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>
    <div class="layout">
        <?php
        $menuAktif = 'konten';
        require __DIR__ . '/layout/sidebar.php';
        ?>

        <section class="content">
            <div class="admin-head">
                <div>
                    <span class="admin-eyebrow">ADMIN • PERSETUJUAN KONTEN</span>
                    <h1>Persetujuan Konten</h1>
                </div>
                <div class="admin-head-stats">
                    <div class="ahs-item"><b><?= (int) $totalMenunggu; ?></b><span>Menunggu</span></div>
                    <div class="ahs-item"><b><?= (int) $jumlahModulMenunggu; ?></b><span>Modul</span></div>
                    <div class="ahs-item"><b><?= (int) $jumlahVideoMenunggu; ?></b><span>Video</span></div>
                </div>
            </div>

            <?php if ($pesanFlash): ?>
                <div class="admin-alert admin-alert-<?= htmlspecialchars($pesanFlash[2]); ?>">
                    <i class="fa-solid fa-circle-info"></i>
                    <div>
                        <b><?= htmlspecialchars($pesanFlash[0]); ?></b>
                        <span><?= htmlspecialchars($pesanFlash[1]); ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <div class="admin-card">
                <div class="admin-card-head">
                    <div>
                        <h2>Pengajuan Modul</h2>
                    </div>
                    <span><?= (int) $jumlahModulMenunggu; ?> pengajuan</span>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>MODUL</th>
                                <th>DIAJUKAN OLEH</th>
                                <th>KELAS</th>
                                <th>TANGGAL PENGAJUAN</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jumlahModulMenunggu === 0): ?>
                                <tr>
                                    <td colspan="5" class="admin-empty">Tidak ada pengajuan modul yang menunggu persetujuan.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($m = mysqli_fetch_assoc($qModul)): ?>
                                    <tr>
                                        <td>
                                            <div class="admin-guru">
                                                <div class="admin-avatar"><i class="fa-solid fa-book"></i></div>
                                                <div>
                                                    <b><?= htmlspecialchars($m['judul_modul'] ?? '-'); ?></b>
                                                    <small><?= htmlspecialchars($m['file_modul'] ?? '-'); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="admin-guru">
                                                <div class="admin-avatar"><?= htmlspecialchars(strtoupper(mb_substr($m['nama_guru'] ?? '?', 0, 1))); ?></div>
                                                <div>
                                                    <b><?= htmlspecialchars($m['nama_guru'] ?? '-'); ?></b>
                                                    <small>@<?= htmlspecialchars($m['username'] ?? '-'); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($m['nama_kelas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= !empty($m['created_at']) ? htmlspecialchars(date('d M Y H:i', strtotime($m['created_at'])), ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                        <td>
                                            <div class="admin-actions">
                                                <a class="admin-btn neutral" href="../lihat_modul.php?id=<?= (int) $m['id_modul']; ?>&amp;panel=admin" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-eye"></i> Lihat</a>
                                                <form method="POST" action="<?= htmlspecialchars(panel_url('admin_aksi.php'), ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="aksi" value="publish_konten">
                                                    <input type="hidden" name="jenis" value="modul">
                                                    <input type="hidden" name="id" value="<?= (int) $m['id_modul']; ?>">
                                                    <button class="admin-btn success" type="submit"><i class="fa-solid fa-check"></i> Setujui</button>
                                                </form>
                                                <button class="admin-btn danger btn-tolak" type="button" data-jenis="modul" data-id="<?= (int) $m['id_modul']; ?>" data-judul="<?= htmlspecialchars($m['judul_modul'] ?? ''); ?>"><i class="fa-solid fa-xmark"></i> Tolak</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="admin-card" style="margin-top: 22px;">
                <div class="admin-card-head">
                    <div>
                        <h2>Pengajuan Video</h2>
                    </div>
                    <span><?= (int) $jumlahVideoMenunggu; ?> pengajuan</span>
                </div>

                <div class="table-responsive">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>VIDEO</th>
                                <th>DIAJUKAN OLEH</th>
                                <th>KELAS</th>
                                <th>TANGGAL PENGAJUAN</th>
                                <th>AKSI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($jumlahVideoMenunggu === 0): ?>
                                <tr>
                                    <td colspan="5" class="admin-empty">Tidak ada pengajuan video yang menunggu persetujuan.</td>
                                </tr>
                            <?php else: ?>
                                <?php while ($v = mysqli_fetch_assoc($qVideo)): ?>
                                    <?php
                                    $vlink = trim((string)($v['link_video'] ?? ''));
                                    $vid   = '';
                                    if (preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~', $vlink, $mvid)) {
                                        $vid = $mvid[1];
                                    }
                                    $vembed = $vid !== '' ? 'https://www.youtube.com/embed/' . $vid : $vlink;
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="admin-guru">
                                                <div class="admin-avatar"><i class="fa-solid fa-video"></i></div>
                                                <div>
                                                    <b><?= htmlspecialchars($v['judul_video'] ?? '-'); ?></b>
                                                    <small><?= htmlspecialchars($vlink ?: '-'); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="admin-guru">
                                                <div class="admin-avatar"><?= htmlspecialchars(strtoupper(mb_substr($v['nama_guru'] ?? '?', 0, 1))); ?></div>
                                                <div>
                                                    <b><?= htmlspecialchars($v['nama_guru'] ?? '-'); ?></b>
                                                    <small>@<?= htmlspecialchars($v['username'] ?? '-'); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= htmlspecialchars($v['nama_kelas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?= !empty($v['created_at']) ? htmlspecialchars(date('d M Y H:i', strtotime($v['created_at'])), ENT_QUOTES, 'UTF-8') : '-'; ?></td>
                                        <td>
                                            <div class="admin-actions">
                                                <button class="admin-btn neutral btn-lihat-video" type="button" data-embed="<?= htmlspecialchars($vembed, ENT_QUOTES); ?>" data-link="<?= htmlspecialchars($vlink, ENT_QUOTES); ?>" data-judul="<?= htmlspecialchars($v['judul_video'] ?? 'Video Pembelajaran', ENT_QUOTES); ?>"><i class="fa-solid fa-eye"></i> Lihat</button>
                                                <form method="POST" action="<?= htmlspecialchars(panel_url('admin_aksi.php'), ENT_QUOTES, 'UTF-8'); ?>">
                                                    <?= csrf_field(); ?>
                                                    <input type="hidden" name="aksi" value="publish_konten">
                                                    <input type="hidden" name="jenis" value="video">
                                                    <input type="hidden" name="id" value="<?= (int) $v['id_video']; ?>">
                                                    <button class="admin-btn success" type="submit"><i class="fa-solid fa-check"></i> Setujui</button>
                                                </form>
                                                <button class="admin-btn danger btn-tolak" type="button" data-jenis="video" data-id="<?= (int) $v['id_video']; ?>" data-judul="<?= htmlspecialchars($v['judul_video'] ?? ''); ?>"><i class="fa-solid fa-xmark"></i> Tolak</button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <div class="admin-modal-overlay" id="modalTolak">
        <div class="admin-modal-card">
            <button class="admin-modal-close" type="button" data-close-modal><i class="fa-solid fa-xmark"></i></button>
            <div class="admin-modal-head">
                <div class="admin-modal-icon danger"><i class="fa-solid fa-ban"></i></div>
                <div>
                    <h3>Tolak Pengajuan Konten</h3>
                    <p id="modalTolakJudul">Berikan alasan penolakan agar guru bisa memperbaiki kontennya.</p>
                </div>
            </div>
            <form method="POST" action="<?= htmlspecialchars(panel_url('admin_aksi.php'), ENT_QUOTES, 'UTF-8'); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="aksi" value="tolak_konten">
                <input type="hidden" name="jenis" id="tolakJenis" value="">
                <input type="hidden" name="id" id="tolakId" value="">
                <label class="admin-modal-label" for="alasanTolak">Alasan Penolakan <span>*</span></label>
                <textarea class="admin-modal-textarea" name="alasan_tolak" id="alasanTolak" required></textarea>
                <div class="admin-modal-actions">
                    <button class="admin-btn neutral" type="button" data-close-modal>Batal</button>
                    <button class="admin-btn danger" type="submit"><i class="fa-solid fa-ban"></i> Tolak Konten</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal" id="previewVideoModal" aria-hidden="true">
        <div class="modal-overlay" data-close-preview></div>
        <div class="modal-dialog modal-video">
            <button class="modal-close" type="button" data-close-preview><i class="fa-solid fa-xmark"></i></button>
            <div class="modal-header">
                <div>
                    <h3 id="previewVideoTitle">Pratinjau Video</h3>
                </div>
            </div>
            <div class="modal-body">
                <div class="video-frame">
                    <iframe id="previewVideoFrame" src="" title="Pratinjau Video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>
                </div>
                <div class="video-link-wrap">
                    <a id="previewVideoLink" href="#" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> Buka di tab baru</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        const modalTolak = document.getElementById('modalTolak');
        const tolakJenis = document.getElementById('tolakJenis');
        const tolakId    = document.getElementById('tolakId');
        const modalTolakJudul = document.getElementById('modalTolakJudul');
        const alasanTolak     = document.getElementById('alasanTolak');

        document.querySelectorAll('.btn-tolak').forEach(btn => {
            btn.addEventListener('click', () => {
                tolakJenis.value = btn.dataset.jenis || '';
                tolakId.value    = btn.dataset.id || '';
                const judul = btn.dataset.judul || '';
                modalTolakJudul.textContent = judul ? 'Tolak: ' + judul + '. Berikan alasan penolakan.' : 'Berikan alasan penolakan agar guru bisa memperbaiki kontennya.';
                if (alasanTolak) alasanTolak.value = '';
                modalTolak.classList.add('show');
                if (alasanTolak) setTimeout(() => alasanTolak.focus(), 150);
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach(el => {
            el.addEventListener('click', () => modalTolak.classList.remove('show'));
        });

        if (modalTolak) {
            modalTolak.addEventListener('click', (e) => {
                if (e.target.classList.contains('admin-modal-overlay')) {
                    modalTolak.classList.remove('show');
                }
            });
        }

        const previewModal = document.getElementById('previewVideoModal');
        const previewFrame = document.getElementById('previewVideoFrame');
        const previewTitle = document.getElementById('previewVideoTitle');
        const previewLink  = document.getElementById('previewVideoLink');

        document.querySelectorAll('.btn-lihat-video').forEach(btn => {
            btn.addEventListener('click', () => {
                if (!previewModal) return;
                if (previewFrame) previewFrame.src = btn.dataset.embed || '';
                if (previewTitle) previewTitle.textContent = btn.dataset.judul || 'Pratinjau Video';
                if (previewLink) {
                    previewLink.href = btn.dataset.link || btn.dataset.embed || '#';
                    previewLink.style.display = (btn.dataset.link || btn.dataset.embed) ? 'inline-flex' : 'none';
                }
                previewModal.classList.add('show');
                previewModal.setAttribute('aria-hidden', 'false');
            });
        });

        function closePreview() {
            if (!previewModal) return;
            previewModal.classList.remove('show');
            previewModal.setAttribute('aria-hidden', 'true');
            if (previewFrame) previewFrame.src = '';
        }

        document.querySelectorAll('[data-close-preview]').forEach(el => el.addEventListener('click', closePreview));
        if (previewModal) {
            previewModal.addEventListener('click', (e) => {
                if (e.target.classList.contains('modal-overlay')) closePreview();
            });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                modalTolak.classList.remove('show');
                closePreview();
            }
        });
    </script>
</body>
</html>

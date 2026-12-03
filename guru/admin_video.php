<?php
/*
|--------------------------------------------------------------------------
| DATA VIDEO — ADMIN (READ ONLY)
|--------------------------------------------------------------------------
| Admin dapat melihat seluruh video dari semua Guru dan memutarnya.
| Tidak ada form tambah, edit, atau hapus pada halaman ini.
*/
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

$daftarVideo = [];
$sqlVideo = "
    SELECT
        v.*,
        k.nama_kelas,
        g.nama_guru,
        g.username
    FROM video v
    LEFT JOIN kelas k ON k.id_kelas = v.id_kelas
    LEFT JOIN guru g ON g.id_guru = v.id_guru
    ORDER BY v.created_at DESC, v.id_video DESC
";
$qVideo = mysqli_query($conn, $sqlVideo);
if ($qVideo) {
    while ($row = mysqli_fetch_assoc($qVideo)) {
        $daftarVideo[] = $row;
    }
} else {
    error_log('[D-SPORT LIB] admin_video.php: ' . mysqli_error($conn));
}

$kelasList = [];
$qKelas = mysqli_query($conn, 'SELECT id_kelas, nama_kelas FROM kelas ORDER BY id_kelas ASC');
if ($qKelas) {
    while ($kelas = mysqli_fetch_assoc($qKelas)) {
        $kelasList[] = $kelas;
    }
}

$totalVideo = count($daftarVideo);
$totalPublish = 0;
$totalPending = 0;
$totalDraft = 0;
$totalView = 0;
foreach ($daftarVideo as $item) {
    $status = strtolower(trim((string)($item['status'] ?? 'draft')));
    if ($status === 'publish') {
        $totalPublish++;
    } elseif (in_array($status, ['pending', 'menunggu'], true)) {
        $totalPending++;
    } else {
        $totalDraft++;
    }
    $totalView += (int)($item['jumlah_view'] ?? 0);
}

$esc = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$statusInfo = static function (array $item): array {
    $status = strtolower(trim((string)($item['status'] ?? 'draft')));
    $alasan = trim((string)($item['alasan_tolak'] ?? ''));
    if ($status === 'publish') return ['Dipublikasikan', 'aktif', 'publish'];
    if (in_array($status, ['pending', 'menunggu'], true)) return ['Menunggu Persetujuan', 'pending', 'pending'];
    if ($status === 'ditolak' || ($status === 'draft' && $alasan !== '')) return ['Ditolak', 'ditolak', 'ditolak'];
    return ['Draft', 'draft', 'draft'];
};
$youtubeId = static function (string $url): string {
    $url = trim($url);
    if (preg_match('~(?:youtu\.be/|youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/))([A-Za-z0-9_-]{11})~i', $url, $match)) {
        return $match[1];
    }
    return '';
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Data Video Pembelajaran | D-SPORT LIB</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style/guru.css">
    <link rel="stylesheet" href="style/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .admin-readonly-note{display:flex;align-items:flex-start;gap:10px;padding:13px 16px;margin-bottom:18px;border:1px solid #dce7ff;border-radius:13px;background:#f3f7ff;color:#38558f;font-size:12px;line-height:1.65}
        .admin-readonly-note i{margin-top:2px;color:#2f5dcc}
        .admin-filter-row{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 16px}
        .admin-filter-control{min-height:42px;display:flex;align-items:center;gap:9px;padding:0 12px;border:1px solid #e2e7f0;border-radius:10px;background:#fff;color:#8a97ad;flex:1;min-width:180px}
        .admin-filter-control input,.admin-filter-control select{width:100%;border:0;outline:0;background:transparent;color:#2a3b5f;font:inherit;font-size:12px}
        .admin-filter-control select{cursor:pointer}
        .admin-readonly-count{font-size:11px;color:#8a97ad;margin-top:12px}
        .admin-badge.draft{background:#fff4df;color:#a56a00}
        .admin-preview-link{display:inline-flex;align-items:center;gap:7px}
        .admin-empty-cell{text-align:center!important;padding:36px 16px!important;color:#8a97ad!important}
        .admin-video-preview-overlay{display:none;position:fixed;inset:0;z-index:2000;background:rgba(5,15,35,.72);align-items:center;justify-content:center;padding:20px}
        .admin-video-preview-overlay.show{display:flex}
        .admin-video-preview-card{position:relative;width:min(850px,100%);background:#fff;border-radius:18px;padding:20px;box-shadow:0 24px 70px rgba(0,0,0,.25)}
        .admin-video-preview-card h3{margin:0 42px 14px 0;color:#071735;font-size:17px}
        .admin-video-preview-close{position:absolute;right:14px;top:12px;width:34px;height:34px;border:0;border-radius:9px;background:#eef1f6;color:#4b5b7c;font-size:17px}
        .admin-video-frame{position:relative;width:100%;aspect-ratio:16/9;background:#0b1220;border-radius:12px;overflow:hidden}
        .admin-video-frame iframe{width:100%;height:100%;border:0}
        .admin-video-open-link{display:inline-flex;margin-top:12px;align-items:center;gap:7px;color:#2f5dcc;font-size:12px;font-weight:600}
        @media(max-width:700px){.admin-filter-control{min-width:100%}.admin-head-stats{flex-wrap:wrap}.admin-video-preview-card{padding:14px}}
    </style>
</head>
<body>
<div class="layout">
    <?php $menuAktif = 'video'; require __DIR__ . '/layout/sidebar.php'; ?>

    <section class="content">
        <div class="admin-head">
            <div>
                <span class="admin-eyebrow">ADMIN • PENGAWASAN VIDEO</span>
                <h1>Data Video Pembelajaran</h1>
            </div>
            <div class="admin-head-stats">
                <div class="ahs-item"><b><?= number_format($totalVideo); ?></b><span>Total Video</span></div>
                <div class="ahs-item"><b><?= number_format($totalPublish); ?></b><span>Dipublikasikan</span></div>
                <div class="ahs-item"><b><?= number_format($totalPending); ?></b><span>Menunggu</span></div>
                <div class="ahs-item"><b><?= number_format($totalView); ?></b><span>Total Ditonton</span></div>
            </div>
        </div>

        <div class="admin-readonly-note">
            <i class="fa-solid fa-eye"></i>
            <div><b>Mode pengawasan (hanya melihat).</b> Admin dapat melihat dan memutar video dari seluruh Guru. Penambahan, pengeditan, dan penghapusan video tetap dilakukan oleh Guru. Persetujuan atau penolakan tersedia pada menu Persetujuan Konten.</div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Seluruh Video Pembelajaran</h2>
                </div>
                <a class="admin-btn neutral" href="<?= $esc(panel_url('admin_konten.php')); ?>"><i class="fa-solid fa-check-double"></i> Persetujuan Konten</a>
            </div>

            <div class="admin-filter-row">
                <label class="admin-filter-control"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="filterVideoSearch" placeholder="Cari judul video atau nama Guru..."></label>
                <label class="admin-filter-control"><i class="fa-solid fa-school"></i><select id="filterVideoKelas"><option value="">Semua Kelas</option><?php foreach ($kelasList as $kelas): ?><option value="<?= (int)$kelas['id_kelas']; ?>"><?= $esc($kelas['nama_kelas']); ?></option><?php endforeach; ?></select></label>
                <label class="admin-filter-control"><i class="fa-solid fa-filter"></i><select id="filterVideoStatus"><option value="">Semua Status</option><option value="publish">Dipublikasikan</option><option value="pending">Menunggu Persetujuan</option><option value="draft">Draft</option><option value="ditolak">Ditolak</option></select></label>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr><th>VIDEO</th><th>DIBUAT OLEH</th><th>KELAS</th><th>DURASI</th><th>DITONTON</th><th>STATUS</th><th>PRATINJAU</th></tr></thead>
                    <tbody id="adminVideoTable">
                    <?php if (!$daftarVideo): ?>
                        <tr><td colspan="7" class="admin-empty-cell"><i class="fa-solid fa-video"></i><br>Belum ada video pembelajaran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftarVideo as $v): ?>
                            <?php
                                [$labelStatus, $classStatus, $filterStatus] = $statusInfo($v);
                                $idVideo = (int)($v['id_video'] ?? 0);
                                $idKelas = (int)($v['id_kelas'] ?? 0);
                                $judul = (string)($v['judul_video'] ?? 'Tanpa judul');
                                $namaGuru = (string)($v['nama_guru'] ?? 'Guru tidak diketahui');
                                $linkVideo = trim((string)($v['link_video'] ?? ''));
                                $ytId = $youtubeId($linkVideo);
                                $embed = $ytId !== '' ? 'https://www.youtube-nocookie.com/embed/' . $ytId : '';
                                $validLink = filter_var($linkVideo, FILTER_VALIDATE_URL) && in_array(strtolower((string)parse_url($linkVideo, PHP_URL_SCHEME)), ['http', 'https'], true);
                                $alasan = trim((string)($v['alasan_tolak'] ?? ''));
                            ?>
                            <tr class="admin-video-row" data-search="<?= $esc(mb_strtolower($judul . ' ' . $namaGuru . ' ' . (string)($v['username'] ?? ''))); ?>" data-class="<?= $idKelas; ?>" data-status="<?= $esc($filterStatus); ?>">
                                <td><div class="admin-guru"><div class="admin-avatar"><i class="fa-solid fa-video"></i></div><div><b><?= $esc($judul); ?></b><small><?= $esc($v['deskripsi'] ?? 'Video pembelajaran'); ?></small><?php if ($alasan !== ''): ?><small style="color:#c24141">Catatan penolakan: <?= $esc($alasan); ?></small><?php endif; ?></div></div></td>
                                <td><div class="admin-guru"><div class="admin-avatar"><?= $esc(mb_strtoupper(mb_substr($namaGuru, 0, 1))); ?></div><div><b><?= $esc($namaGuru); ?></b><small>@<?= $esc($v['username'] ?? '-'); ?></small></div></div></td>
                                <td><?= $esc($v['nama_kelas'] ?? $v['kelas'] ?? '-'); ?></td>
                                <td><?= $esc($v['durasi'] ?? '-'); ?></td>
                                <td><?= number_format((int)($v['jumlah_view'] ?? 0), 0, ',', '.'); ?></td>
                                <td><span class="admin-badge <?= $esc($classStatus); ?>"><?= $esc($labelStatus); ?></span></td>
                                <td>
                                    <?php if ($embed !== ''): ?>
                                        <button type="button" class="admin-btn neutral admin-preview-link btn-preview-admin-video" data-embed="<?= $esc($embed); ?>" data-link="<?= $esc($linkVideo); ?>" data-title="<?= $esc($judul); ?>"><i class="fa-solid fa-play"></i> Putar Video</button>
                                    <?php elseif ($validLink): ?>
                                        <a class="admin-btn neutral admin-preview-link" href="<?= $esc($linkVideo); ?>" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Video</a>
                                    <?php else: ?>
                                        <span class="admin-muted">Tautan tidak tersedia</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="admin-readonly-count" id="adminVideoCount">Menampilkan <?= number_format($totalVideo); ?> video.</div>
        </div>
    </section>
</main>
</div>

<div class="admin-video-preview-overlay" id="adminVideoPreview" aria-hidden="true">
    <div class="admin-video-preview-card" role="dialog" aria-modal="true" aria-labelledby="adminVideoPreviewTitle">
        <button type="button" class="admin-video-preview-close" id="closeAdminVideoPreview" aria-label="Tutup pratinjau"><i class="fa-solid fa-xmark"></i></button>
        <h3 id="adminVideoPreviewTitle">Pratinjau Video</h3>
        <div class="admin-video-frame"><iframe id="adminVideoPreviewFrame" src="" title="Pratinjau video pembelajaran" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe></div>
        <a class="admin-video-open-link" id="adminVideoOpenLink" href="#" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-arrow-up-right-from-square"></i> Buka video di tab baru</a>
    </div>
</div>

<script>
(() => {
    const search = document.getElementById('filterVideoSearch');
    const kelas = document.getElementById('filterVideoKelas');
    const status = document.getElementById('filterVideoStatus');
    const rows = Array.from(document.querySelectorAll('.admin-video-row'));
    const count = document.getElementById('adminVideoCount');
    const filter = () => {
        const q = (search.value || '').trim().toLocaleLowerCase('id');
        let shown = 0;
        rows.forEach(row => {
            const match = (!q || (row.dataset.search || '').includes(q))
                && (!kelas.value || row.dataset.class === kelas.value)
                && (!status.value || row.dataset.status === status.value);
            row.hidden = !match;
            if (match) shown++;
        });
        count.textContent = `Menampilkan ${shown} dari ${rows.length} video.`;
    };
    [search, kelas, status].forEach(el => el.addEventListener('input', filter));

    const modal = document.getElementById('adminVideoPreview');
    const frame = document.getElementById('adminVideoPreviewFrame');
    const title = document.getElementById('adminVideoPreviewTitle');
    const openLink = document.getElementById('adminVideoOpenLink');
    const close = () => {
        modal.classList.remove('show');
        modal.setAttribute('aria-hidden', 'true');
        frame.src = '';
    };
    document.querySelectorAll('.btn-preview-admin-video').forEach(button => {
        button.addEventListener('click', () => {
            frame.src = button.dataset.embed || '';
            title.textContent = button.dataset.title || 'Pratinjau Video';
            openLink.href = button.dataset.link || '#';
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
        });
    });
    document.getElementById('closeAdminVideoPreview').addEventListener('click', close);
    modal.addEventListener('click', event => { if (event.target === modal) close(); });
    document.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
})();
</script>
</body>
</html>

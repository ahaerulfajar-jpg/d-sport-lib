<?php
/*
|--------------------------------------------------------------------------
| DATA MODUL AJAR — ADMIN (READ ONLY)
|--------------------------------------------------------------------------
| Admin dapat melihat seluruh modul dari semua Guru dan membuka pratinjau.
| Tidak ada form upload, edit, atau hapus pada halaman ini.
*/
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

$daftarModul = [];
$sqlModul = "
    SELECT
        m.*,
        k.nama_kelas,
        g.nama_guru,
        g.username
    FROM modul m
    LEFT JOIN kelas k ON k.id_kelas = m.id_kelas
    LEFT JOIN guru g ON g.id_guru = m.id_guru
    ORDER BY m.created_at DESC, m.id_modul DESC
";
$qModul = mysqli_query($conn, $sqlModul);
if ($qModul) {
    while ($row = mysqli_fetch_assoc($qModul)) {
        $daftarModul[] = $row;
    }
} else {
    error_log('[D-SPORT LIB] admin_modul.php: ' . mysqli_error($conn));
}

$kelasList = [];
$qKelas = mysqli_query($conn, 'SELECT id_kelas, nama_kelas FROM kelas ORDER BY id_kelas ASC');
if ($qKelas) {
    while ($kelas = mysqli_fetch_assoc($qKelas)) {
        $kelasList[] = $kelas;
    }
}

$totalModul = count($daftarModul);
$totalPublish = 0;
$totalPending = 0;
$totalDraft = 0;
foreach ($daftarModul as $item) {
    $status = strtolower(trim((string)($item['status'] ?? 'draft')));
    if ($status === 'publish') {
        $totalPublish++;
    } elseif (in_array($status, ['pending', 'menunggu'], true)) {
        $totalPending++;
    } else {
        $totalDraft++;
    }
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Data Modul Ajar | D-SPORT LIB</title>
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
        @media(max-width:700px){.admin-filter-control{min-width:100%}.admin-head-stats{flex-wrap:wrap}}
    </style>
</head>
<body>
<div class="layout">
    <?php $menuAktif = 'modul'; require __DIR__ . '/layout/sidebar.php'; ?>

    <section class="content">
        <div class="admin-head">
            <div>
                <span class="admin-eyebrow">ADMIN • PENGAWASAN MODUL</span>
                <h1>Data Modul Ajar</h1>
            </div>
            <div class="admin-head-stats">
                <div class="ahs-item"><b><?= number_format($totalModul); ?></b><span>Total Modul</span></div>
                <div class="ahs-item"><b><?= number_format($totalPublish); ?></b><span>Dipublikasikan</span></div>
                <div class="ahs-item"><b><?= number_format($totalPending); ?></b><span>Menunggu</span></div>
                <div class="ahs-item"><b><?= number_format($totalDraft); ?></b><span>Draft / Ditolak</span></div>
            </div>
        </div>

        <div class="admin-readonly-note">
            <i class="fa-solid fa-eye"></i>
            <div><b>Mode pengawasan (hanya melihat).</b> Admin dapat memeriksa daftar dan membuka pratinjau modul. Penambahan, pengeditan, dan penghapusan modul tetap dilakukan oleh Guru. Persetujuan atau penolakan tersedia pada menu Persetujuan Konten.</div>
        </div>

        <div class="admin-card">
            <div class="admin-card-head">
                <div>
                    <h2>Seluruh Modul Pembelajaran</h2>
                </div>
                <a class="admin-btn neutral" href="<?= $esc(panel_url('admin_konten.php')); ?>"><i class="fa-solid fa-check-double"></i> Persetujuan Konten</a>
            </div>

            <div class="admin-filter-row">
                <label class="admin-filter-control"><i class="fa-solid fa-magnifying-glass"></i><input type="search" id="filterModulSearch" placeholder="Cari judul modul atau nama Guru..."></label>
                <label class="admin-filter-control"><i class="fa-solid fa-school"></i><select id="filterModulKelas"><option value="">Semua Kelas</option><?php foreach ($kelasList as $kelas): ?><option value="<?= (int)$kelas['id_kelas']; ?>"><?= $esc($kelas['nama_kelas']); ?></option><?php endforeach; ?></select></label>
                <label class="admin-filter-control"><i class="fa-solid fa-filter"></i><select id="filterModulStatus"><option value="">Semua Status</option><option value="publish">Dipublikasikan</option><option value="pending">Menunggu Persetujuan</option><option value="draft">Draft</option><option value="ditolak">Ditolak</option></select></label>
            </div>

            <div class="table-responsive">
                <table class="admin-table">
                    <thead><tr><th>MODUL</th><th>DIBUAT OLEH</th><th>KELAS</th><th>TANGGAL</th><th>STATUS</th><th>PRATINJAU</th></tr></thead>
                    <tbody id="adminModulTable">
                    <?php if (!$daftarModul): ?>
                        <tr><td colspan="6" class="admin-empty-cell"><i class="fa-solid fa-book-open"></i><br>Belum ada modul pembelajaran.</td></tr>
                    <?php else: ?>
                        <?php foreach ($daftarModul as $m): ?>
                            <?php
                                [$labelStatus, $classStatus, $filterStatus] = $statusInfo($m);
                                $idModul = (int)($m['id_modul'] ?? 0);
                                $idKelas = (int)($m['id_kelas'] ?? 0);
                                $judul = (string)($m['judul_modul'] ?? 'Tanpa judul');
                                $namaGuru = (string)($m['nama_guru'] ?? 'Guru tidak diketahui');
                                $tanggal = $m['created_at'] ?? null;
                                $alasan = trim((string)($m['alasan_tolak'] ?? ''));
                            ?>
                            <tr class="admin-modul-row" data-search="<?= $esc(mb_strtolower($judul . ' ' . $namaGuru . ' ' . (string)($m['username'] ?? ''))); ?>" data-class="<?= $idKelas; ?>" data-status="<?= $esc($filterStatus); ?>">
                                <td><div class="admin-guru"><div class="admin-avatar"><i class="fa-solid fa-book"></i></div><div><b><?= $esc($judul); ?></b><small><?= $esc($m['file_modul'] ?? 'File modul'); ?></small><?php if ($alasan !== ''): ?><small style="color:#c24141">Catatan penolakan: <?= $esc($alasan); ?></small><?php endif; ?></div></div></td>
                                <td><div class="admin-guru"><div class="admin-avatar"><?= $esc(mb_strtoupper(mb_substr($namaGuru, 0, 1))); ?></div><div><b><?= $esc($namaGuru); ?></b><small>@<?= $esc($m['username'] ?? '-'); ?></small></div></div></td>
                                <td><?= $esc($m['nama_kelas'] ?? $m['kelas'] ?? '-'); ?></td>
                                <td><?= $tanggal ? $esc(date('d M Y', strtotime((string)$tanggal))) : '-'; ?></td>
                                <td><span class="admin-badge <?= $esc($classStatus); ?>"><?= $esc($labelStatus); ?></span></td>
                                <td><a class="admin-btn neutral admin-preview-link" href="../lihat_modul.php?id=<?= $idModul; ?>&amp;panel=admin" target="_blank" rel="noopener noreferrer"><i class="fa-solid fa-eye"></i> Lihat Modul</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="admin-readonly-count" id="adminModulCount">Menampilkan <?= number_format($totalModul); ?> modul.</div>
        </div>
    </section>
</main>
</div>
<script>
(() => {
    const search = document.getElementById('filterModulSearch');
    const kelas = document.getElementById('filterModulKelas');
    const status = document.getElementById('filterModulStatus');
    const rows = Array.from(document.querySelectorAll('.admin-modul-row'));
    const count = document.getElementById('adminModulCount');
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
        count.textContent = `Menampilkan ${shown} dari ${rows.length} modul.`;
    };
    [search, kelas, status].forEach(el => el.addEventListener('input', filter));
})();
</script>
</body>
</html>

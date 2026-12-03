<?php
/*
|--------------------------------------------------------------------------
| AKSI ADMIN
|--------------------------------------------------------------------------
| Semua aksi hanya boleh dijalankan melalui session Admin yang valid.
| Admin hanya mengelola akun, persetujuan konten, dan riwayat.
*/
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/layout/guard_admin.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    panel_redirect('guru.php');
}
csrf_wajib('guru.php');

$aksi  = (string) ($_POST['aksi'] ?? '');
$id    = (int) ($_POST['id'] ?? 0);
$jenis = (string) ($_POST['jenis'] ?? '');
$idAdmin = $idGuruAdmin;

function ambil_judul_konten(mysqli $conn, string $jenis, int $id): string
{
    if ($jenis === 'modul') {
        $stmt = mysqli_prepare($conn, 'SELECT judul_modul AS judul FROM modul WHERE id_modul = ? LIMIT 1');
    } elseif ($jenis === 'video') {
        $stmt = mysqli_prepare($conn, 'SELECT judul_video AS judul FROM video WHERE id_video = ? LIMIT 1');
    } else {
        return '';
    }
    mysqli_stmt_bind_param($stmt, 'i', $id);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt)) ?: [];
    mysqli_stmt_close($stmt);
    return (string) ($row['judul'] ?? '');
}

function ubah_status_konten(
    mysqli $conn,
    string $jenis,
    int $id,
    string $status,
    ?string $alasan = null,
    ?int $idAdmin = null
): bool {
    if ($jenis === 'modul') {
        $table = 'modul';
        $key = 'id_modul';
    } elseif ($jenis === 'video') {
        $table = 'video';
        $key = 'id_video';
    } else {
        return false;
    }

    // Database menggunakan ENUM status draft/pending/publish.
    // Hanya item pending yang dapat diputuskan dari antrean Admin.
    if ($status === 'publish') {
        $sql = "UPDATE {$table}
                SET status = 'publish',
                    id_admin_penolak = NULL,
                    alasan_tolak = NULL,
                    ditolak_pada = NULL
                WHERE {$key} = ? AND status = 'pending'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'i', $id);
    } else {
        if ($idAdmin === null || $idAdmin <= 0 || trim((string)$alasan) === '') {
            return false;
        }

        $sql = "UPDATE {$table}
                SET status = 'draft',
                    id_admin_penolak = ?,
                    alasan_tolak = ?,
                    ditolak_pada = NOW()
                WHERE {$key} = ? AND status = 'pending'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, 'isi', $idAdmin, $alasan, $id);
    }

    mysqli_stmt_execute($stmt);
    $berhasil = mysqli_stmt_affected_rows($stmt) > 0;
    mysqli_stmt_close($stmt);
    return $berhasil;
}

switch ($aksi) {
    case 'setujui_akun':
    case 'tolak_akun':
        if ($id <= 0) panel_redirect('admin_akun.php');

        $statusBaru = $aksi === 'setujui_akun' ? 'aktif' : 'ditolak';
        $stmt = mysqli_prepare($conn, "UPDATE guru SET status = ? WHERE id_guru = ? AND status = 'pending'");
        mysqli_stmt_bind_param($stmt, 'si', $statusBaru, $id);
        mysqli_stmt_execute($stmt);
        $berubah = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if ($berubah) {
            $st = mysqli_prepare($conn, 'SELECT nama_guru FROM guru WHERE id_guru = ? LIMIT 1');
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: [];
            mysqli_stmt_close($st);
            catat_aktivitas($conn, $aksi, 'guru', $id, (string) ($row['nama_guru'] ?? ''));
        }

        panel_redirect('admin_akun.php', ['pesan' => $aksi === 'setujui_akun' ? 'akun-disetujui' : 'akun-ditolak']);

    case 'jadikan_admin':
    case 'jadikan_guru':
        if ($id <= 0 || $id === $idAdmin) panel_redirect('admin_akun.php');
        $roleBaru = $aksi === 'jadikan_admin' ? 'admin' : 'guru';
        $stmt = mysqli_prepare($conn, "UPDATE guru SET role = ? WHERE id_guru = ? AND status = 'aktif'");
        mysqli_stmt_bind_param($stmt, 'si', $roleBaru, $id);
        mysqli_stmt_execute($stmt);
        $berubah = mysqli_stmt_affected_rows($stmt) > 0;
        mysqli_stmt_close($stmt);

        if ($berubah) {
            $st = mysqli_prepare($conn, 'SELECT nama_guru FROM guru WHERE id_guru = ? LIMIT 1');
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($st)) ?: [];
            mysqli_stmt_close($st);
            catat_aktivitas($conn, $aksi, 'guru', $id, (string) ($row['nama_guru'] ?? ''));
        }
        panel_redirect('admin_akun.php', ['pesan' => 'role-berubah']);

    case 'publish_konten':
        if ($id <= 0 || !in_array($jenis, ['modul', 'video'], true)) {
            panel_redirect('admin_konten.php');
        }
        $judul = ambil_judul_konten($conn, $jenis, $id);
        if ($judul !== '' && ubah_status_konten($conn, $jenis, $id, 'publish')) {
            catat_aktivitas($conn, 'publish_konten', $jenis, $id, $judul);
        }
        panel_redirect('admin_konten.php', ['pesan' => 'konten-disetujui']);

    case 'tolak_konten':
        $alasan = trim((string) ($_POST['alasan_tolak'] ?? ''));
        if ($id <= 0 || !in_array($jenis, ['modul', 'video'], true)) {
            panel_redirect('admin_konten.php');
        }
        if ($alasan === '') {
            panel_redirect('admin_konten.php', ['pesan' => 'alasan-wajib']);
        }
        $judul = ambil_judul_konten($conn, $jenis, $id);
        if ($judul !== '' && ubah_status_konten($conn, $jenis, $id, 'draft', $alasan, $idAdmin)) {
            catat_aktivitas($conn, 'tolak_konten', $jenis, $id, $judul, $alasan);
        }
        panel_redirect('admin_konten.php', ['pesan' => 'konten-ditolak']);

    default:
        panel_redirect('guru.php');
}

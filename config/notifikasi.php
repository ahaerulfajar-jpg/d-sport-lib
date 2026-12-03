<?php

require_once __DIR__ . '/database.php';

/*
|--------------------------------------------------------------------------
| NOTIFIKASI LONCENG (Materi Terbaru)
|--------------------------------------------------------------------------
| Sumber data: tabel `modul` & `video` yang sudah berstatus publish.
| Setiap guru mengunggah modul/video baru (created_at baru), item
| otomatis muncul di lonceng semua halaman tanpa tabel tambahan.
|
| Dipakai oleh: index.php, modulajar.php, video.php, sarana.php
*/

if (!function_exists('notifikasiDaftar')) {

    /**
     * Daftar materi terbaru (modul + video) untuk panel lonceng.
     */
    function notifikasiDaftar(int $limit = 5): array
    {
        global $conn;

        if (!($conn instanceof mysqli)) {
            return [];
        }

        $limit = max(1, min(20, $limit));

        // Catatan: setiap SELECT dalam UNION dibungkus kurung karena MariaDB
        // tidak mengizinkan ORDER BY/LIMIT di tengah UNION tanpa kurung.
        $sql = "
            SELECT * FROM (
                (SELECT
                    'modul' AS jenis,
                    m.id_modul AS id_materi,
                    m.judul_modul AS judul,
                    m.created_at,
                    k.nama_kelas,
                    g.nama_guru
                FROM modul m
                LEFT JOIN kelas k ON m.id_kelas = k.id_kelas
                LEFT JOIN guru g ON m.id_guru = g.id_guru
                WHERE m.status = 'publish'
                ORDER BY m.created_at DESC
                LIMIT {$limit})

                UNION ALL

                (SELECT
                    'video' AS jenis,
                    v.id_video AS id_materi,
                    v.judul_video AS judul,
                    v.created_at,
                    k.nama_kelas,
                    g.nama_guru
                FROM video v
                LEFT JOIN kelas k ON v.id_kelas = k.id_kelas
                LEFT JOIN guru g ON v.id_guru = g.id_guru
                WHERE v.status = 'publish'
                ORDER BY v.created_at DESC
                LIMIT {$limit})
            ) AS materi
            ORDER BY created_at DESC
            LIMIT {$limit}
        ";

        $query = mysqli_query($conn, $sql);

        if (!$query) {
            return [];
        }

        $daftar = [];

        while ($baris = mysqli_fetch_assoc($query)) {
            $daftar[] = $baris;
        }

        return $daftar;
    }

    /**
     * Jumlah materi yang diunggah/guru publikasikan dalam N hari terakhir
     * (dipakai sebagai angka badge bila JavaScript belum jalan).
     */
    function notifikasiJumlahBaru(int $hari = 7): int
    {
        global $conn;

        if (!($conn instanceof mysqli)) {
            return 0;
        }

        $hari = max(1, $hari);

        $query = mysqli_query(
            $conn,
            "SELECT COUNT(*) AS total
             FROM (
                SELECT created_at FROM modul
                WHERE status = 'publish'
                AND created_at >= NOW() - INTERVAL {$hari} DAY

                UNION ALL

                SELECT created_at FROM video
                WHERE status = 'publish'
                AND created_at >= NOW() - INTERVAL {$hari} DAY
             ) AS materi_baru"
        );

        if (!$query) {
            return 0;
        }

        $baris = mysqli_fetch_assoc($query);

        return (int) ($baris['total'] ?? 0);
    }

    /**
     * Tautan detail materi sesuai jenisnya.
     */
    function notifikasiUrl(string $jenis, int $id): string
    {
        return $jenis === 'video'
            ? 'buka_youtube.php?id=' . $id
            : 'lihat_modul.php?id=' . $id;
    }

    /**
     * Waktu relatif: "Baru saja", "10 menit lalu", "3 jam lalu", dst.
     */
    function notifikasiWaktuLalu(string $waktu): string
    {
        $timestamp = strtotime($waktu);

        if ($timestamp <= 0) {
            return '';
        }

        $selisih = time() - $timestamp;

        if ($selisih < 60) {
            return 'Baru saja';
        }

        if ($selisih < 3600) {
            return floor($selisih / 60) . ' menit lalu';
        }

        if ($selisih < 86400) {
            return floor($selisih / 3600) . ' jam lalu';
        }

        if ($selisih < 604800) {
            return floor($selisih / 86400) . ' hari lalu';
        }

        return date('d M Y', $timestamp);
    }
}

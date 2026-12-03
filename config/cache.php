<?php

/*
|--------------------------------------------------------------------------
| CACHE HALAMAN PUBLIK (file-based)
|--------------------------------------------------------------------------
| Cara kerja:
|   1. Halaman publik memanggil cache_publik_start($kunci, $ttl) PALING
|      ATAS, bahkan sebelum koneksi database dibuat.
|   2. Bila file cache masih segar (< $ttl), server membaca file statis dan
|      menghentikan request — TANPA koneksi DB, query, atau render ulang.
|   3. Bila cache basi/belum ada, halaman dirender normal; hasil render
|      otomatis disimpan ke storage/cache/ via register_shutdown_function.
|
| Invalidasi: cache_publik_bersih() dihapus setiap guru mengunggah,
| mengubah, atau menghapus modul/video (lihat fungsi di helpers.php),
| jadi materi baru tetap cepat muncul (maksimal 1-2 menit).
|
| Catatan: cache hanya untuk halaman publik. Halaman guru/admin TIDAK
| pernah memakai cache ini.
*/

if (!function_exists('cache_publik_dir')) {
    function cache_publik_dir(): string
    {
        return __DIR__ . '/../storage/cache';
    }
}

if (!function_exists('cache_publik_start')) {
    /**
     * Mulai sesi cache halaman publik.
     * Bila cache segar, kirim file dan exit (tidak menyentuh database).
     *
     * Mekanisme anti-stampede:
     *  - Kunci flock dipakai pada FILE KUNCI terpisah (lock_*.lock),
     *    bukan pada file konten, sehingga mtime file konten hanya berubah
     *    saat halaman benar-benar tersimpan (tidak tertipu file kosong).
     *  - Saat cache kadaluarsa, hanya SATU request yang memperbarui (memegang
     *    kunci eksklusif); request lain menunggu maks. 1 detik.
     *  - Bila antrean ramai (kunci tidak didapat), request dilayani dengan
     *    cache lama yang basi agar beban re-render tidak berlipat-lipat.
     *  - Penyimpanan memakai "tulis ke file sementara + rename" supaya
     *    pembaca selalu melihat file utuh (tidak pernah setengah tertulis).
     *
     * @return bool true jika halaman dilayani langsung dari cache (sudah exit).
     */
    function cache_publik_start(string $kunci, int $ttl = 60): bool
    {
        $ttl = max(10, (int) $ttl);

        $dir = cache_publik_dir();
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file     = $dir . '/pub_' . md5($kunci) . '.html';
        $lockFile = $dir . '/lock_' . md5($kunci) . '.lock';

        // Sebuah cache dianggap segar bila ada isi (bukan 0 byte) dan
        // belum melewati TTL.
        $cacheSegar = function () use ($file, $ttl): bool {
            return is_file($file)
                && (int) @filesize($file) > 0
                && (time() - (int) @filemtime($file)) < $ttl;
        };

        // ----- 1. JALUR CEPAT: cache masih segar ---------------------------
        if ($cacheSegar()) {
            header('Content-Type: text/html; charset=UTF-8');
            header('Cache-Control: public, max-age=' . $ttl);
            readfile($file);
            exit;
        }

        // ----- 2. JALUR LAMBAT: cache kosong/basi --------------------------
        $fp = @fopen($lockFile, 'c'); // kunci terpisah; 'c': buat bila perlu
        $kunciDapat = false;

        if ($fp) {
            // Tunggu kunci eksklusif maksimal ~1 detik.
            $batas = microtime(true) + 1.0;
            while (!$kunciDapat) {
                $kunciDapat = flock($fp, LOCK_EX | LOCK_NB);
                if ($kunciDapat || microtime(true) >= $batas) {
                    break;
                }
                usleep(20000); // 20 ms
            }

            // Double-check: sambil menunggu kunci, request lain mungkin
            // sudah selesai merender ulang cache.
            if ($cacheSegar()) {
                flock($fp, LOCK_UN);
                fclose($fp);
                header('Content-Type: text/html; charset=UTF-8');
                header('Cache-Control: public, max-age=' . $ttl);
                readfile($file);
                exit;
            }

            // Tidak kebagian kunci karena ramai: layani cache lama (basi)
            // daripada ikut merender ulang bersama-sama (stampede).
            if (!$kunciDapat && is_file($file)) {
                fclose($fp);
                header('Content-Type: text/html; charset=UTF-8');
                header('Cache-Control: public, max-age=10');
                readfile($file);
                exit;
            }

            if (!$kunciDapat) {
                fclose($fp); // kasus ekstrem: file konten belum ada
                $fp = null;
            }
        }

        // Simpan referensi untuk ditulis saat render selesai.
        $GLOBALS['_cache_pub_file'] = $file;
        $GLOBALS['_cache_pub_fp']   = $fp;

        register_shutdown_function(function () {
            $fp   = $GLOBALS['_cache_pub_fp'] ?? null;
            $file = $GLOBALS['_cache_pub_file'] ?? '';
            if ($file === '' || ob_get_level() === 0) {
                if (is_resource($fp)) {
                    flock($fp, LOCK_UN);
                    fclose($fp);
                }
                return;
            }

            // Jangan pernah meng-cache halaman error/fatal.
            $errorTerakhir = error_get_last();
            if ($errorTerakhir !== null && in_array(
                $errorTerakhir['type'],
                [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR],
                true
            )) {
                if (is_resource($fp)) {
                    flock($fp, LOCK_UN);
                    fclose($fp);
                }
                return;
            }

            $html = ob_get_flush();

            if ($html === false || strlen($html) <= 200) {
                if (is_resource($fp)) {
                    flock($fp, LOCK_UN);
                    fclose($fp);
                }
                return;
            }

            // Tulis ke file sementara lalu rename (atomik di filesystem
            // yang sama) — pembaca tidak pernah melihat file setengah jadi.
            $tmp = $file . '.' . getmypid() . '.tmp';
            $ok  = @file_put_contents($tmp, $html, LOCK_EX);

            if ($ok !== false) {
                @rename($tmp, $file);
            }

            if (is_resource($fp)) {
                flock($fp, LOCK_UN);
                fclose($fp);
            }

            if ($ok === false) {
                error_log('[D-SPORT LIB] Gagal menyimpan cache halaman publik.');
            }
        });

        ob_start();
        return false;
    }
}

if (!function_exists('cache_publik_bersih')) {
    /**
     * Hapus semua cache halaman publik (dipanggil saat materi diubah).
     */
    function cache_publik_bersih(): void
    {
        $dir = cache_publik_dir();
        if (!is_dir($dir)) {
            return;
        }

        $terhapus = 0;
        foreach ((array) glob($dir . '/pub_*.html') as $berkas) {
            if (@unlink($berkas)) {
                $terhapus++;
            }
        }

        // Bersihkan juga file tulis sisa (bila request terputus di tengah).
        foreach ((array) glob($dir . '/pub_*.tmp') as $fileTmp) {
            @unlink($fileTmp);
        }

        if ($terhapus > 0) {
            error_log('[D-SPORT LIB] Cache halaman publik dibersihkan (' . $terhapus . ' file).');
        }
    }
}
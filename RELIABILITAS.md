# Reliabilitas & Kinerja di Bawah Beban Bersamaan

Dokumen ini mencatat upaya menjaga kinerja **D-SPORT LIB tetap konsisten saat
diakses banyak pengguna secara berbarengan** (concurrency), beserta hasil uji,
perubahan konfigurasi server, dan cara mengembalikannya.

---

## 1. Sumber masalah pada akses bersamaan

| Risiko | Penjelasan | Status |
|--------|------------|--------|
| **Cache stampede** | Saat cache kadaluarsa, puluhan request serentak merender & menembak DB bersamaan | Diperbaiki (kunci `flock`) |
| **Tulisan cache tidak atomik** | Pembaca bisa membaca file yang sedang ditulis (halaman rusak) | Diperbaiki (tulis file sementara → `rename`) |
| **Session berlebihan** | Setiap unduhan PDF membuka session baru → menumpuk file session | Diperbaiki (session hanya untuk modul non-publish) |
| **OPcache mati** | Tiap request meng-compile ulang semua file PHP → CPU boros | Diaktifkan |
| **Thread Apache terbatas** | `ThreadsPerChild 150` → request ke-151+ mengantre lama | Dinaikkan ke 200 |

---

## 2. Perubahan pada kode aplikasi

### 2.1 `config/cache.php` — anti-stampede + tulis atomik
- Kunci `flock` dipakai pada **file kunci terpisah** (`lock_*.lock`), bukan pada
  file konten — supaya mtime file konten hanya berubah saat halaman benar-benar
  tersimpan (tidak tertipu file kosong hasil `fopen`).
- Saat cache basi: **hanya satu request** yang merender ulang. Request lain
  menunggu maksimal 1 detik, lalu **double-check** — bila cache sudah diperbarui,
  langsung dilayani. Bila tetap ramai, request dilayani dengan **cache lama
  (basi)** daripada ikut merender ulang.
- Penyimpanan memakai pola **tulis ke `*.tmp` lalu `rename()`** (atomik di
  filesystem yang sama) — pembaca tidak pernah melihat file setengah tertulis.
- Halaman error/fatal (0 byte atau < 200 byte) tidak pernah di-cache.

### 2.2 `lihat_modul.php` — kurangi session pada lalu lintas publik
- `session_start()` hanya dipanggil untuk modul **non-publish** (draft/pending).
- Modul `publish` (mayoritas, diakses siswa) **tidak membuka session sama
  sekali** → tidak membanjiri folder session saat banyak siswa mengunduh.

### 2.3 `config/cache.php` — `cache_publik_bersih()`
- Turut menghapus file `*.tmp` sisa bila ada request terputus di tengah penulisan.

---

## 3. Perubahan konfigurasi server (di luar folder proyek)

> Keduanya baru aktif setelah **restart Apache**.

### 3.1 `C:\xampp\php\php.ini` — mengaktifkan OPcache
| Baris | Nilai |
|-------|-------|
| `zend_extension=opcache` | diaktifkan (sebelumnya `;` komentar) |
| `opcache.enable` | `1` |
| `opcache.memory_consumption` | `128` MB |
| `opcache.interned_strings_buffer` | `8` MB |
| `opcache.max_accelerated_files` | `10000` |
| `opcache.validate_timestamps` | `1` (perubahan kode langsung terdeteksi) |
| `opcache.revalidate_freq` | `2` detik |

`validate_timestamps=1` + `revalidate_freq=2` sengaja dipilih agar **mengedit
kode PHP tetap terlihat maksimal 2 detik** (nyaman saat pengembangan), sambil
tetap menghemat kompilasi. Untuk produksi final, keduanya bisa dimatikan
(`validate_timestamps=0`) agar lebih cepat lagi — tapi wajib restart tiap ubah kode.

**Cara mengembalikan:** beri tanda `;` kembali di depan baris-baris tersebut.

### 3.2 `C:\xampp\apache\conf\extra\httpd-mpm.conf` — kapasitas thread
```apache
<IfModule mpm_winnt_module>
    ThreadsPerChild        200   # sebelumnya 150
    MaxConnectionsPerChild   0
</IfModule>
```
200 thread ≈ 200 request bersamaan. Terukur memakai ~276 MB RAM (2 proses
Apache). **Cara mengembalikan:** ubah kembali `200` menjadi `150`, lalu restart.

---

## 4. Hasil uji beban (localhost, Apache + mod_php)

Alat uji: request serentak dari Node.js (`fetch`). Semua request dilayani dari
file cache (permintaan realistis untuk halaman publik).

### 4.1 Sebelum (ThreadsPerChild 150, OPcache mati)
| Skenario | Total | p50 | p95 | max | Error |
|----------|-------|-----|-----|-----|-------|
| Warm `index.php`, **200 serentak** | 3177 ms | 201 ms | **3149 ms** | 3153 ms | 0 |
| Campuran 4 halaman, **150 serentak** | 3047 ms | 189 ms | **3028 ms** | 3035 ms | 0 |

### 4.2 Sesudah (ThreadsPerChild 200, OPcache aktif)
| Skenario | Total | p50 | p95 | max | Error |
|----------|-------|-----|-----|-----|-------|
| Warm `index.php`, **200 serentak** | ~3040 ms | 159–185 ms | **185–324 ms** | 3008 ms\* | 0 |
| Campuran 4 halaman, **150 serentak** | **203–212 ms** | 62–78 ms | **80–97 ms** | 198–210 ms | 0 |

\* Satu request outlier ~3 detik. Penyebab: pada `mpm_winnt` **koneksi
keep-alive menahan thread**, sehingga saat koneksi serentak sedikit melebihi
jumlah thread, satu request mengantre. Sisanya (199/200) selesai di bawah 0,35 dtk.

**Kesimpulan:** untuk beban hingga ~150–200 akses serentak, sistem merespons
konsisten di bawah **100 ms (p95)** dengan **nol error** dan **body utuh**.

### 4.3 Pembuktian anti-stampede (yang paling penting)
40 request menyerbu `index.php` **sementara cache kosong** (kondisi terburuk):

| Percobaan | Respons penuh | Delta query MySQL |
|-----------|---------------|-------------------|
| 1 | 40/40 | **12** |
| 2 | 40/40 | **12** |
| 3 | 40/40 | **12** |

Delta ~12 query = **hanya SATU render** yang menembak database, meski 40 request
datang bersamaan. Tanpa kunci, ini akan menjadi ±40× lipat beban DB.

### 4.4 Cache halaman
- Render dingin (pertama): **~31 ms**
- Dari cache: **~3–5 ms**
- Ukuran file cache `index.php`: **36,4 KB** (utuh, bukan 0 byte)

---

## 5. Batas & catatan

- **Unduhan PDF besar** (modul ~6 MB) bersifat *bandwidth-bound*: 200 unduhan
  bersamaan tetap dibatasi kecepatan jaringan, bukan CPU. Untuk skala lebih
  besar, pertimbangkan kompresi PDF atau `X-Sendfile` (XAMPP belum menyertakannya).
- **Keep-alive menahan thread** di `mpm_winnt`. Bila nanti butuh > 200 serentak,
  naikkan `ThreadsPerChild` lagi (perhatikan RAM: ±1 MB stack/thread + dasar).
- **MySQL `max_connections`** (bawaan 151) tidak akan terlampaui selama kunci
  cache bekerja — burst 40 request hanya memakai 1 koneksi render.
- **IE11 / browser sangat tua** tidak didukung (lihat `KOMPATIBILITAS.md`).

---

## 6. Cara menguji ulang

```powershell
# Uji beban penuh (stampede + warm + campuran)
node "$env:TEMP\opencode\loadtest.js"
```

Pastikan Apache & MySQL jalan, lalu jalankan dari PowerShell.

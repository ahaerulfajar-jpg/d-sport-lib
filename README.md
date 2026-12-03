# D-SPORT LIB

Sistem perpustakaan olahraga digital untuk mengelola modul, video pembelajaran,
galeri, sarana olahraga, dan akun guru/admin. Dibangun dengan **PHP native**
dan **MySQL**, dirancang untuk berjalan di XAMPP maupun hosting Apache/PHP.

## Fitur utama

- Halaman publik: beranda, modul ajar, video, galeri, sarana, kelas, dan tentang kami.
- Panel guru/admin: unggah modul dan cover, kelola video YouTube, galeri, sarana, akun, serta monitoring.
- Keamanan: prepared statement, hash password, CSRF token, session hardening, dan 2FA (TOTP) untuk admin.
- Cache halaman publik berbasis file untuk mengurangi beban database.
- Modul PDF dan cover hanya dikirim lewat skrip aplikasi, bukan akses langsung.

## Kebutuhan

- PHP **8.0+** (menggunakan `str_starts_with` dan fitur PHP 8 lainnya)
- MySQL / MariaDB
- Apache dengan `mod_rewrite`, `mod_headers`, dan `.htaccess` diaktifkan
- Ekstensi PHP: `mysqli`, `gd` atau `fileinfo` (untuk validasi gambar), `curl` (opsional)

## Menjalankan di XAMPP (lokal)

1. Letakkan folder proyek di `C:\xampp\htdocs\Project kepemimpinan`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buat database `d_sport_lib` di phpMyAdmin, lalu impor skema/dump database yang Anda miliki.
4. Buka `http://localhost/Project%20kepemimpinan/`.
5. Untuk panel pengelola, buka `http://localhost/Project%20kepemimpinan/guru/`.

> Secara bawaan aplikasi memakai koneksi lokal `localhost` / `root` tanpa sandi.
> Jangan gunakan konfigurasi ini di server publik.

## Konfigurasi database

Urutan prioritas konfigurasi:

1. **Variabel lingkungan**: `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`.
2. **File rahasia**: salin `config/kredensial.contoh.php` menjadi
   `config/kredensial.local.php`, lalu isi kredensial asli.
3. Nilai bawaan lokal (hanya untuk pengembangan).

File `config/kredensial.local.php` sudah dikecualikan oleh `.gitignore` dan
tidak boleh di-commit.

## Struktur folder

| Folder | Keterangan |
|---|---|
| `assets/` | Gambar dan aset statis aplikasi |
| `config/` | Koneksi database, helper, cache, notifikasi, TOTP |
| `guru/` | Panel guru dan admin |
| `js/`, `style/` | JavaScript dan CSS |
| `storage/` | Data runtime: cache, modul PDF, cover, dan galeri (tidak di-commit) |
| `tools/` | Skrip backup database |

Folder `storage/` tetap menyimpan `.htaccess` sebagai pelindung, sedangkan isi
unggahan pengguna tidak dimasukkan ke repositori.

## Keamanan sebelum hosting

Baca dan ikuti **[KEAMANAN_HOSTING.md](KEAMANAN_HOSTING.md)**. Poin terpenting:

- Ganti kredensial database, jangan memakai `root` tanpa sandi.
- Aktifkan HTTPS, lalu cookie `Secure` dan HSTS.
- Pastikan `.htaccess` aktif dan folder `config/`, `tools/`, serta file `.sql` tidak dapat diakses.
- Jadwalkan backup otomatis di luar webroot.

Dokumen pendukung lain:

- [KOMPATIBILITAS.md](KOMPATIBILITAS.md) — dukungan browser dan fallback.
- [RELIABILITAS.md](RELIABILITAS.md) — catatan performa dan akses bersamaan.

## Lisensi

Belum ditentukan. Tambahkan file `LICENSE` bila proyek akan dipublikasikan.

# KEAMANAN & KESIAPAN HOSTING — D-SPORT LIB

Dokumen ini menjelaskan pengamanan yang sudah terpasang dan langkah yang
**wajib dijalankan saat aplikasi dipindah ke hosting (internet publik)**,
supaya tidak terjadi kebocoran data.

---

## 1. Pengamanan yang sudah terpasang

| Area | Perlindungan |
|---|---|
| Login | Prepared statement (anti SQL injection), password di-hash, regenerasi ID sesi, anti brute-force |
| Password | Minimal 8 karakter; email akun unik (tanpa membedakan huruf besar/kecil) |
| Lupa password | Diajukan lewat form, lalu admin membuat tautan reset sekali pakai (berlaku 60 menit) |
| Sesi setelah reset | `session_version` dinaikkan sehingga sesi lama otomatis berakhir |
| 2FA Admin | TOTP berbasis aplikasi authenticator + 10 kode pemulihan sekali pakai |
| Form | Token CSRF di semua aksi tulis |
| Cookie sesi | `HttpOnly`, `SameSite=Lax`, `use_strict_mode` (anti XSS/CSRF/session fixation) |
| Header HTTP | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` |
| Versi PHP | Disembunyikan (`expose_php off`, `X-Powered-By` dihapus) |
| File sensitif | `.sql`, `.log`, `.md`, `.env`, `.json`, folder `config/`, `tools/`, `storage/modul`, `storage/cache` ditolak lewat `.htaccess` |
| Upload | Validasi ukuran, ekstensi, dan isi gambar; nama file diacak |
| Modul PDF | Hanya dikirim lewat `lihat_modul.php` (cek status + catat unduhan); unduhan langsung ditolak |
| Error DB | Disembunyikan dari pengunjung saat diakses dari domain publik |
| Kredensial DB | Tidak boleh memakai akun default saat di server publik (aplikasi menolak jalan) |
| Backup | Skrip CLI `tools/backup_db.php` menulis ke luar webroot |

---

## 2. Langkah WAJIB saat pindah ke hosting

### a. Ganti kredensial database (JANGAN pakai root tanpa sandi)
- Buat user MySQL khusus untuk aplikasi dengan **sandi kuat**, mis.:
  ```sql
  CREATE USER 'dsport_app'@'localhost' IDENTIFIED BY 'sandi_panjang_unik';
  GRANT SELECT, INSERT, UPDATE, DELETE ON d_sport_lib.* TO 'dsport_app'@'localhost';
  FLUSH PRIVILEGES;
  ```
- Isi kredensial di server. Pilih salah satu:
  - **Variabel lingkungan** (paling aman): `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`.
  - **File rahasia**: salin `config/kredensial.contoh.php` menjadi
    `config/kredensial.local.php`, lalu isi nilai asli.
- Kalau kredensial belum diatur, aplikasi akan menampilkan
  “Konfigurasi database belum lengkap.” (sengaja, demi keamanan).

### b. Aktifkan HTTPS lalu cookie Secure + HSTS
- Pasang sertifikat SSL (mis. Let's Encrypt) di domain.
- Buka komentar blok **KHUSUS PRODUKSI** di `.htaccess`:
  1. redirect otomatis ke HTTPS,
  2. `session.cookie_secure 1`,
  3. HSTS (aktifkan setelah HTTPS terbukti stabil).

### c. Pastikan `.htaccess` aktif
- Hosting harus mengizinkan `.htaccess` (`AllowOverride All`).
- Uji: buka `https://domain/anda/config/database.php` → harus **403**,
  bukan menampilkan apa pun.

### d. Jadwalkan backup otomatis
- Tentukan folder tujuan **di luar webroot**, mis. `/home/user/backup`.
- **Linux (cron)** tiap hari pukul 01:00:
  ```
  0 1 * * * DB_BACKUP_DIR=/home/user/backup /usr/bin/php /path/app/tools/backup_db.php >> /home/user/backup/backup.log 2>&1
  ```
- **Windows (Task Scheduler)**: jalankan `tools\backup_db.bat`
  (menyimpan ke `C:\xampp\_backup_db`).
- Skrip otomatis menyimpan 14 backup terakhir dan menolak menulis
  ke dalam webroot.

### e. Bersihkan sebelum rilis
- Hapus file uji / dump `.sql` dari folder proyek.
- Pastikan `d_sport_lib (1).sql` (dan dump lain) **tidak ada** di webroot.
- Jangan unggah `config/kredensial.local.php` ke repositori publik.

---

## 3. Cara menguji cepat setelah dipasang

| Uji | Hasil yang benar |
|---|---|
| `https://domain/config/database.php` | 403 |
| `https://domain/storage/modul/` | 403 |
| `https://domain/tools/backup_db.php` | 403 |
| `https://domain/d_sport_lib.sql` (contoh dump) | 403 |
| Login guru | berhasil, cookie `HttpOnly; SameSite=Lax; Secure` |
| Login admin dengan 2FA | meminta kode 6 digit setelah password benar |
| `php tools/reset_2fa.php` (via SSH) | menampilkan daftar admin dan status 2FA |
| `php tools/backup_db.php` (via SSH/cron) | “OK: backup tersimpan …” |

---

## 4. Pemulihan 2FA darurat

Jika admin kehilangan aplikasi authenticator **dan** seluruh kode pemulihan:

1. Masuk ke server lewat SSH/terminal.
2. Jalankan `php tools/reset_2fa.php` untuk melihat daftar akun admin.
3. Jalankan `php tools/reset_2fa.php <username> --yes` untuk menonaktifkan 2FA akun tersebut.
4. Login dengan password, lalu segera aktifkan kembali 2FA dan simpan kode pemulihan baru.

Script ini hanya bisa dijalankan dari CLI (bukan lewat browser) dan tidak mengubah password.

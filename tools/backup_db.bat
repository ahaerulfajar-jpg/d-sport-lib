@echo off
REM =========================================================
REM BACKUP DATABASE D-SPORT LIB
REM =========================================================
REM Hasil disimpan di C:\xampp\_backup_db (DI LUAR htdocs,
REM jadi tidak bisa diunduh lewat browser).
REM
REM Bisa dijalankan manual, atau dijadwalkan lewat Windows
REM Task Scheduler: arahkan ke file ini.
REM =========================================================

set "DB_BACKUP_DIR=C:\xampp\_backup_db"
"C:\xampp\php\php.exe" "%~dp0backup_db.php"

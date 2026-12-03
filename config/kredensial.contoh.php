<?php
/*
|--------------------------------------------------------------------------
| CONTOH FILE KREDENSIAL DATABASE
|--------------------------------------------------------------------------
| CARA PAKAI (saat pindah ke hosting):
|
|   1. Salin file ini menjadi:  config/kredensial.local.php
|   2. Isi nilai asli (host/user/pass/name) di file salinan itu.
|   3. Jangan unggah kredensial.local.php ke repositori publik.
|
| Selama file config/kredensial.local.php tidak ada, sistem memakai
| nilai bawaan (khusus lokal). Saat diakses dari luar lokal TANPA
| kredensial yang benar, aplikasi akan MENOLAK jalan — supaya tidak
| pernah memakai akun default (root tanpa sandi) di server publik.
|
| Alternatif: atur lewat variabel lingkungan (lebih aman):
|   DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_KREDENSIAL_FILE
*/

return [
    'host' => 'localhost',
    'user' => 'isi_user_mysql_kuat',
    'pass' => 'isi_sandi_mysql_kuat',
    'name' => 'd_sport_lib',
];

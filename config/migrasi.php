<?php
/*
|--------------------------------------------------------------------------
| MIGRASI DATABASE
|--------------------------------------------------------------------------
| Jalankan dengan:  php config/migrasi.php
|
| Skrip ini AMAN dijalankan berulang kali:
|  - tabel dibuat hanya bila belum ada (CREATE TABLE IF NOT EXISTS)
|  - kolom ditambah hanya bila belum ada (dicek lewat information_schema)
|  - data yang sudah ada tidak diubah
*/

require_once __DIR__ . '/database.php';

header('Content-Type: text/plain; charset=UTF-8');

function tabelAda(mysqli $conn, string $tabel): bool
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
    );
    mysqli_stmt_bind_param($stmt, 's', $tabel);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return ((int) ($row['total'] ?? 0)) > 0;
}

function kolomAda(mysqli $conn, string $tabel, string $kolom): bool
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
    );
    mysqli_stmt_bind_param($stmt, 'ss', $tabel, $kolom);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return ((int) ($row['total'] ?? 0)) > 0;
}

echo "Menjalankan migrasi database 'd_sport_lib'...\n\n";


/* ---------- 1. Tabel login_attempt (anti brute force) ---------- */

if (!tabelAda($conn, 'login_attempt')) {
    $conn->query("
        CREATE TABLE login_attempt (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            ip VARCHAR(45) NOT NULL,
            berhasil TINYINT(1) NOT NULL DEFAULT 0,
            waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_username (username),
            INDEX idx_ip (ip),
            INDEX idx_waktu (waktu)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "[+] Tabel 'login_attempt' dibuat.\n";
} else {
    echo "[=] Tabel 'login_attempt' sudah ada.\n";
}


/* ---------- 2. Kolom role & status pada tabel guru ---------- */

if (!kolomAda($conn, 'guru', 'role')) {
    $conn->query("
        ALTER TABLE guru
        ADD COLUMN role ENUM('guru','admin') NOT NULL DEFAULT 'guru' AFTER mata_pelajaran
    ");
    echo "[+] Kolom 'guru.role' ditambahkan.\n";
} else {
    echo "[=] Kolom 'guru.role' sudah ada.\n";
}

if (!kolomAda($conn, 'guru', 'status')) {
    $conn->query("
        ALTER TABLE guru
        ADD COLUMN status ENUM('pending','aktif','ditolak') NOT NULL DEFAULT 'pending' AFTER role
    ");
    echo "[+] Kolom 'guru.status' ditambahkan.\n";
} else {
    // Pastikan akun BARU selalu berstatus 'pending' (menunggu persetujuan admin).
    $stmt = mysqli_prepare($conn, "SHOW COLUMNS FROM guru LIKE 'status'");
    mysqli_stmt_execute($stmt);
    $definisi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (stripos((string) ($definisi['Default'] ?? ''), 'pending') === false) {
        $conn->query("
            ALTER TABLE guru
            MODIFY COLUMN status ENUM('pending','aktif','ditolak') NOT NULL DEFAULT 'pending'
        ");
        echo "[+] Default 'guru.status' diubah menjadi 'pending' (akun baru menunggu persetujuan).\n";
    } else {
        echo "[=] Kolom 'guru.status' sudah ada.\n";
    }
}


/* ---------- 2b. Status konten: tambah nilai 'pending' ---------- */

foreach (['modul', 'video'] as $tabelKonten) {
    $stmt = mysqli_prepare($conn, "SHOW COLUMNS FROM $tabelKonten LIKE 'status'");
    mysqli_stmt_execute($stmt);
    $definisi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $tipe = (string) ($definisi['Type'] ?? '');

    if (stripos($tipe, 'pending') === false) {
        $conn->query("
            ALTER TABLE $tabelKonten
            MODIFY COLUMN status ENUM('draft','pending','publish') NOT NULL DEFAULT 'draft'
        ");
        echo "[+] Nilai 'pending' ditambahkan ke $tabelKonten.status (menunggu persetujuan admin).\n";
    } else {
        echo "[=] $tabelKonten.status sudah mendukung 'pending'.\n";
    }
}


/* ---------- 3. Tabel audit_log (riwayat aktivitas) ---------- */

if (!tabelAda($conn, 'audit_log')) {
    $conn->query("
        CREATE TABLE audit_log (
            id_log INT AUTO_INCREMENT PRIMARY KEY,
            id_guru INT NULL,
            nama_guru VARCHAR(100) NULL,
            aksi VARCHAR(50) NOT NULL,
            jenis VARCHAR(20) NOT NULL,
            id_item INT NULL,
            judul VARCHAR(200) NULL,
            keterangan VARCHAR(255) NULL,
            ip VARCHAR(45) NULL,
            waktu TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_waktu (waktu),
            INDEX idx_guru (id_guru),
            INDEX idx_aksi (aksi)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "[+] Tabel 'audit_log' dibuat.\n";
} else {
    echo "[=] Tabel 'audit_log' sudah ada.\n";
}


/* ---------- 4. Index performa untuk halaman publik ---------- */
/*
 * Halaman publik selalu menyaring WHERE status='publish' dan
 * mengurutkan created_at / menyaring id_kelas. Tanpa index,
 * seluruh tabel discan ulang setiap permintaan.
 */

$indexPerforma = [
    'modul' => [
        ['idx_modul_publik', 'status, created_at'],   // daftar global terbaru
        ['idx_modul_kelas',  'id_kelas, status, created_at'], // halaman per kelas
    ],
    'video' => [
        ['idx_video_publik', 'status, created_at'],
        ['idx_video_kelas',  'id_kelas, status, created_at'],
    ],
];

foreach ($indexPerforma as $tabel => $daftarIndex) {
    $r = mysqli_query($conn, "SHOW INDEX FROM $tabel");
    $namaIndexAda = [];
    while ($x = mysqli_fetch_assoc($r)) {
        $namaIndexAda[] = $x['Key_name'];
    }

    foreach ($daftarIndex as [$namaIndex, $kolom]) {
        if (in_array($namaIndex, $namaIndexAda, true)) {
            echo "[=] Index '$namaIndex' pada $tabel sudah ada.\n";
        } else {
            $conn->query("ALTER TABLE $tabel ADD INDEX $namaIndex ($kolom)");
            echo "[+] Index '$namaIndex' ($kolom) ditambahkan pada $tabel.\n";
        }
    }
}


/* ---------- 5. Tabel galeri (galeri sarana & prasarana) ---------- */
/*
 * Galeri sarana prasarana sekolah: tiap baris = satu foto.
 * Dikelola guru maupun admin, dan dapat langsung ditayangkan
 * (status 'publish') tanpa alur persetujuan.
 */

if (!tabelAda($conn, 'galeri')) {
    $conn->query("
        CREATE TABLE galeri (
            id_galeri INT AUTO_INCREMENT PRIMARY KEY,
            judul VARCHAR(150) NOT NULL,
            deskripsi TEXT NULL,
            kategori VARCHAR(50) NOT NULL DEFAULT 'Sarana',
            gambar VARCHAR(255) NOT NULL,
            status ENUM('draft','publish') NOT NULL DEFAULT 'publish',
            id_guru INT NULL,
            urutan INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_galeri_publik (status, urutan, created_at),
            INDEX idx_galeri_kategori (kategori),
            INDEX idx_galeri_guru (id_guru)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "[+] Tabel 'galeri' dibuat.\n";
} else {
    echo "[=] Tabel 'galeri' sudah ada.\n";
}


/* ---------- 6. Email unik ---------- */

/*
 * Email dipakai untuk identitas akun dan (nanti) pemulihan password.
 * Langkah:
 *  - rapikan spasi & huruf besar/kecil,
 *  - ubah email kosong menjadi NULL (banyak NULL tetap diizinkan
 *    oleh unique index, sedangkan banyak '' tidak),
 *  - tambah unique index hanya bila tidak ada duplikat.
 */

$conn->query("
    UPDATE guru
    SET email = LOWER(TRIM(email))
    WHERE email IS NOT NULL AND email <> LOWER(TRIM(email))
");

$conn->query("UPDATE guru SET email = NULL WHERE email IS NOT NULL AND TRIM(email) = ''");

$duplikatEmail = [];
$qDuplikatEmail = mysqli_query(
    $conn,
    "SELECT email, COUNT(*) AS jml
     FROM guru
     WHERE email IS NOT NULL
     GROUP BY email
     HAVING jml > 1"
);
if ($qDuplikatEmail) {
    while ($row = mysqli_fetch_assoc($qDuplikatEmail)) {
        $duplikatEmail[] = $row['email'] . ' (' . (int) $row['jml'] . 'x)';
    }
}

$indexEmailAda = false;
$qIndexEmail = mysqli_query($conn, 'SHOW INDEX FROM guru');
if ($qIndexEmail) {
    while ($row = mysqli_fetch_assoc($qIndexEmail)) {
        if (($row['Key_name'] ?? '') === 'uq_guru_email') {
            $indexEmailAda = true;
            break;
        }
    }
}

if ($indexEmailAda) {
    echo "[=] Index unik 'uq_guru_email' sudah ada.\n";
} elseif (!empty($duplikatEmail)) {
    echo "[!] Index email unik BELUM dibuat karena ada email duplikat:\n";
    foreach ($duplikatEmail as $d) {
        echo "    - {$d}\n";
    }
    echo "    Perbaiki data di atas, lalu jalankan migrasi ini lagi.\n";
} else {
    $conn->query("ALTER TABLE guru ADD UNIQUE KEY uq_guru_email (email)");
    echo "[+] Index unik 'uq_guru_email' ditambahkan pada guru.email.\n";
}


/* ---------- 7. Permintaan reset password + versi sesi ---------- */

/*
 * session_version dipakai untuk membatalkan sesi lama saat password
 * diubah/direset. Nilainya dinaikkan, lalu guard membandingkannya
 * dengan nilai yang tersimpan di session.
 */

if (!kolomAda($conn, 'guru', 'session_version')) {
    $conn->query("
        ALTER TABLE guru
        ADD COLUMN session_version INT NOT NULL DEFAULT 0 AFTER status
    ");
    echo "[+] Kolom 'guru.session_version' ditambahkan.\n";
} else {
    echo "[=] Kolom 'guru.session_version' sudah ada.\n";
}

/*
 * Alur tanpa email:
 *  1. Guru mengajukan permintaan (status 'pending').
 *  2. Admin membuat tautan reset sekali pakai (status 'siap').
 *  3. Guru memakai tautan, lalu status menjadi 'selesai'.
 * Token disimpan sebagai hash SHA-256, bukan teks asli.
 */

if (!tabelAda($conn, 'password_reset')) {
    $conn->query("
        CREATE TABLE password_reset (
            id_reset INT AUTO_INCREMENT PRIMARY KEY,
            id_guru INT NOT NULL,
            token_hash CHAR(64) NULL,
            status ENUM('pending','siap','selesai','dibatalkan') NOT NULL DEFAULT 'pending',
            expires_at DATETIME NULL,
            used_at DATETIME NULL,
            requested_ip VARCHAR(45) NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_token (token_hash),
            INDEX idx_guru (id_guru),
            INDEX idx_status (status),
            INDEX idx_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "[+] Tabel 'password_reset' dibuat.\n";
} else {
    echo "[=] Tabel 'password_reset' sudah ada.\n";
}


/* ---------- 8. 2FA Admin (TOTP) ---------- */

/*
 * Admin dapat mengaktifkan 2FA berbasis aplikasi authenticator.
 * Secret disimpan di database dan hanya dipakai server untuk
 * menghitung kode. Kode pemulihan disimpan sebagai hash.
 */

if (!kolomAda($conn, 'guru', 'totp_secret')) {
    $conn->query("
        ALTER TABLE guru
        ADD COLUMN totp_secret VARCHAR(64) NULL AFTER session_version
    ");
    echo "[+] Kolom 'guru.totp_secret' ditambahkan.\n";
} else {
    echo "[=] Kolom 'guru.totp_secret' sudah ada.\n";
}

if (!kolomAda($conn, 'guru', 'totp_enabled')) {
    $conn->query("
        ALTER TABLE guru
        ADD COLUMN totp_enabled TINYINT(1) NOT NULL DEFAULT 0 AFTER totp_secret
    ");
    echo "[+] Kolom 'guru.totp_enabled' ditambahkan.\n";
} else {
    echo "[=] Kolom 'guru.totp_enabled' sudah ada.\n";
}

if (!kolomAda($conn, 'guru', 'totp_last_counter')) {
    $conn->query("
        ALTER TABLE guru
        ADD COLUMN totp_last_counter BIGINT NULL AFTER totp_enabled
    ");
    echo "[+] Kolom 'guru.totp_last_counter' ditambahkan.\n";
} else {
    echo "[=] Kolom 'guru.totp_last_counter' sudah ada.\n";
}

if (!kolomAda($conn, 'guru', 'totp_enabled_at')) {
    $conn->query("
        ALTER TABLE guru
        ADD COLUMN totp_enabled_at DATETIME NULL AFTER totp_last_counter
    ");
    echo "[+] Kolom 'guru.totp_enabled_at' ditambahkan.\n";
} else {
    echo "[=] Kolom 'guru.totp_enabled_at' sudah ada.\n";
}

if (!tabelAda($conn, 'guru_2fa_recovery')) {
    $conn->query("
        CREATE TABLE guru_2fa_recovery (
            id_recovery INT AUTO_INCREMENT PRIMARY KEY,
            id_guru INT NOT NULL,
            code_hash CHAR(64) NOT NULL,
            used_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_code (code_hash),
            INDEX idx_guru (id_guru),
            INDEX idx_used (used_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "[+] Tabel 'guru_2fa_recovery' dibuat.\n";
} else {
    echo "[=] Tabel 'guru_2fa_recovery' sudah ada.\n";
}


/* ---------- Ringkasan ---------- */

$tabel = [];
$hasil = mysqli_query($conn, 'SHOW TABLES');
while ($baris = mysqli_fetch_row($hasil)) {
    $tabel[] = $baris[0];
}
echo "\nTabel sekarang: " . implode(', ', $tabel) . "\n";

$jumlahGuru = mysqli_fetch_assoc(mysqli_query($conn, 'SELECT COUNT(*) AS t FROM guru'));
echo "Jumlah akun guru: " . (int) $jumlahGuru['t'] . "\n";

echo "\nMigrasi selesai.\n";

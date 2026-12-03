<?php
/*
|--------------------------------------------------------------------------
| TOTP (TIME-BASED ONE-TIME PASSWORD)
|--------------------------------------------------------------------------
| Implementasi mandiri tanpa Composer, cocok untuk XAMPP.
| Dipakai untuk 2FA admin dengan aplikasi authenticator (Google
| Authenticator, Microsoft Authenticator, Authy, dsb).
|
| Standar: RFC 4226 (HOTP) + RFC 6238 (TOTP), SHA-1, 6 digit, 30 detik.
*/

if (!defined('TOTP_PERIODE')) {
    define('TOTP_PERIODE', 30);
}

if (!defined('TOTP_DIGIT')) {
    define('TOTP_DIGIT', 6);
}

if (!defined('TOTP_JENDELA')) {
    // Toleransi geser waktu: 1 langkah sebelum/sesudah (±30 detik).
    define('TOTP_JENDELA', 1);
}

if (!function_exists('base32_encode')) {
    /** Ubah data biner menjadi teks Base32 tanpa padding. */
    function base32_encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits     = '';

        for ($i = 0, $n = strlen($data); $i < $n; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $hasil = '';
        for ($i = 0, $n = strlen($bits); $i < $n; $i += 5) {
            $potong = substr($bits, $i, 5);
            $potong = str_pad($potong, 5, '0', STR_PAD_RIGHT);
            $hasil .= $alphabet[bindec($potong)];
        }

        return $hasil;
    }
}

if (!function_exists('base32_decode')) {
    /** Ubah teks Base32 menjadi data biner. Null bila tidak valid. */
    function base32_decode(string $b32): ?string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $b32      = strtoupper(preg_replace('/[^A-Z2-7]/i', '', $b32) ?? '');
        $b32      = rtrim($b32, '=');

        if ($b32 === '') {
            return null;
        }

        $bits = '';
        for ($i = 0, $n = strlen($b32); $i < $n; $i++) {
            $pos = strpos($alphabet, $b32[$i]);
            if ($pos === false) {
                return null;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $hasil = '';
        for ($i = 0, $n = strlen($bits); $i + 8 <= $n; $i += 8) {
            $hasil .= chr(bindec(substr($bits, $i, 8)));
        }

        return $hasil;
    }
}

if (!function_exists('totp_secret_baru')) {
    /** Buat secret acak 160-bit dalam format Base32 (32 karakter). */
    function totp_secret_baru(int $byte = 20): string
    {
        return base32_encode(random_bytes($byte));
    }
}

if (!function_exists('totp_hotp')) {
    /** Hitung kode HOTP untuk counter tertentu. */
    function totp_hotp(string $secretB32, int $counter, int $digit = TOTP_DIGIT): string
    {
        $kunci = base32_decode($secretB32);
        if ($kunci === null || $kunci === '' || $counter < 0) {
            return '';
        }

        $counterHi = ($counter >> 32) & 0xFFFFFFFF;
        $counterLo = $counter & 0xFFFFFFFF;

        $hash = hash_hmac('sha1', pack('N2', $counterHi, $counterLo), $kunci, true);
        $offset = ord($hash[19]) & 0x0F;

        $nilai = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        $modulo = 10 ** $digit;

        return str_pad((string) ($nilai % $modulo), $digit, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('totp_kode')) {
    /** Kode TOTP untuk waktu tertentu (default sekarang). */
    function totp_kode(string $secretB32, ?int $waktu = null, int $digit = TOTP_DIGIT): string
    {
        $waktu = $waktu ?? time();
        return totp_hotp($secretB32, (int) floor($waktu / TOTP_PERIODE), $digit);
    }
}

if (!function_exists('totp_verifikasi')) {
    /**
     * Verifikasi kode TOTP.
     * Mengembalikan counter yang cocok, atau null bila kode salah.
     */
    function totp_verifikasi(string $secretB32, string $kode, int $jendela = TOTP_JENDELA): ?int
    {
        $kode = preg_replace('/\D/', '', $kode) ?? '';
        if (strlen($kode) !== TOTP_DIGIT) {
            return null;
        }

        $sekarang = (int) floor(time() / TOTP_PERIODE);

        for ($i = -$jendela; $i <= $jendela; $i++) {
            $counter = $sekarang + $i;
            if ($counter < 0) {
                continue;
            }

            $kodeUji = totp_hotp($secretB32, $counter);
            if ($kodeUji !== '' && hash_equals($kodeUji, $kode)) {
                return $counter;
            }
        }

        return null;
    }
}

if (!function_exists('totp_uri')) {
    /** URI otpauth:// untuk dimasukkan ke aplikasi authenticator. */
    function totp_uri(string $secretB32, string $akun, string $penerbit = 'D-SPORT LIB'): string
    {
        $label = rawurlencode($penerbit) . ':' . rawurlencode($akun);

        return 'otpauth://totp/' . $label
            . '?secret=' . rawurlencode($secretB32)
            . '&issuer=' . rawurlencode($penerbit)
            . '&algorithm=SHA1&digits=' . TOTP_DIGIT
            . '&period=' . TOTP_PERIODE;
    }
}

if (!function_exists('totp_recovery_baru')) {
    /**
     * Buat kode pemulihan sekali pakai.
     * Format: XXXX-XXXX-XXXX (tanpa huruf/angka yang mudah tertukar).
     */
    function totp_recovery_baru(int $jumlah = 10): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $panjang  = strlen($alphabet);
        $hasil    = [];

        for ($i = 0; $i < $jumlah; $i++) {
            $kode = '';
            for ($j = 0; $j < 12; $j++) {
                $kode .= $alphabet[random_int(0, $panjang - 1)];
            }
            $hasil[] = implode('-', str_split($kode, 4));
        }

        return $hasil;
    }
}

if (!function_exists('totp_recovery_normal')) {
    /** Bentuk baku kode pemulihan: huruf besar, tanpa spasi/tanda hubung. */
    function totp_recovery_normal(string $kode): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9]/i', '', $kode) ?? '');
    }
}

if (!function_exists('totp_recovery_hash')) {
    /** Hash kode pemulihan; yang disimpan di database hanya hash-nya. */
    function totp_recovery_hash(string $kode): string
    {
        return hash('sha256', totp_recovery_normal($kode));
    }
}

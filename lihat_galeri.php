<?php
/*
|--------------------------------------------------------------------------
| PENYAJI GAMBAR GALERI
|--------------------------------------------------------------------------
| Menyajikan foto galeri sarana & prasarana sekolah dari folder
| storage/galeri/. Nama file diambil dari database sehingga pengunjung
| tidak pernah bisa menebak / membuka file lain di folder storage.
|
| Dipakai oleh halaman publik galeri.php.
*/

require_once __DIR__ . '/config/cache.php';
require_once __DIR__ . '/config/database.php';

$id_galeri = (int) ($_GET['id'] ?? 0);

function placeholderGaleri(): void
{
    header('Content-Type: image/svg+xml; charset=UTF-8');
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="600" viewBox="0 0 900 600">'
       . '<rect width="900" height="600" fill="#eef4ff"/>'
       . '<rect x="300" y="150" width="300" height="300" rx="38" fill="#dbe7ff"/>'
       . '<circle cx="390" cy="255" r="26" fill="#2f67e8" opacity=".35"/>'
       . '<path d="M330 400l90-110 70 80 60-52 90 82z" fill="#2f67e8" opacity=".28"/>'
       . '<text x="450" y="510" text-anchor="middle" font-family="Arial,sans-serif" font-size="30" font-weight="700" fill="#2f67e8">D-SPORT LIB</text>'
       . '<text x="450" y="548" text-anchor="middle" font-family="Arial,sans-serif" font-size="20" fill="#6b7b9c">Foto Galeri</text>'
       . '</svg>';
    exit;
}

if ($id_galeri <= 0) {
    placeholderGaleri();
}

$stmt = mysqli_prepare($conn, "SELECT gambar FROM galeri WHERE id_galeri = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, 'i', $id_galeri);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$data || empty($data['gambar'])) {
    placeholderGaleri();
}

$namaGambar = basename((string) $data['gambar']);
$file = __DIR__ . '/storage/galeri/' . $namaGambar;

if (!is_file($file)) {
    placeholderGaleri();
}

$info = @getimagesize($file);
if ($info === false || empty($info['mime'])) {
    placeholderGaleri();
}

header('Content-Type: ' . $info['mime']);
header('Content-Length: ' . filesize($file));
header('Cache-Control: public, max-age=86400');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', (int) @filemtime($file)) . ' GMT');

// Bila browser sudah punya salinan yang sama, jawab 304 (tanpa transfer ulang).
$since = (string) ($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? '');
if ($since !== '') {
    $timestampSince = strtotime($since);
    if ($timestampSince !== false && (int) @filemtime($file) <= $timestampSince) {
        http_response_code(304);
        exit;
    }
}

readfile($file);
exit;

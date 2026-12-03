<?php
require_once "config/database.php";
require_once "config/youtube_helper.php";

$id_video =
(int)($_GET['id'] ?? 0);

if ($id_video <= 0) {

    http_response_code(404);

    die(
        'Video tidak ditemukan.'
    );
}

$stmt = mysqli_prepare(
    $conn,
    "
    SELECT link_video
    FROM video
    WHERE id_video = ?
    AND status = 'publish'
    LIMIT 1
    "
);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $id_video
);

mysqli_stmt_execute($stmt);

$data =
mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$data) {

    http_response_code(404);

    die(
        'Video tidak ditemukan.'
    );
}

$youtube_url =
youtube_canonical_url(
    $data['link_video'] ?? ''
);

if ($youtube_url === '') {

    http_response_code(400);

    die(
        'Link YouTube tidak valid.'
    );
}

$stmt = mysqli_prepare(
    $conn,
    "
    UPDATE video
    SET jumlah_view = jumlah_view + 1
    WHERE id_video = ?
    "
);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $id_video
);

mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);

header(
    'Location: ' . $youtube_url
);

exit;
?>
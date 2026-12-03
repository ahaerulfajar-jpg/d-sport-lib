<?php
require_once "config/database.php";

header(
    'Content-Type: application/json; charset=utf-8'
);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    http_response_code(405);

    echo json_encode([
        'ok' => false
    ]);

    exit;
}

$id_video =
(int)($_POST['id_video'] ?? 0);

if ($id_video <= 0) {

    echo json_encode([
        'ok' => false
    ]);

    exit;
}

$stmt = mysqli_prepare(
    $conn,
    "
    UPDATE video
    SET jumlah_view = jumlah_view + 1
    WHERE id_video = ?
    AND status = 'publish'
    "
);

mysqli_stmt_bind_param(
    $stmt,
    'i',
    $id_video
);

mysqli_stmt_execute($stmt);

$ok =
mysqli_stmt_affected_rows($stmt) > 0;

mysqli_stmt_close($stmt);

echo json_encode([
    'ok' => $ok
]);
?>
<?php
require_once __DIR__ . '/../config/helpers.php';

$panel = panel_dari_request();
if ($panel !== null) {
    header('Location: guru.php?panel=' . rawurlencode($panel));
} else {
    header('Location: login.php');
}
exit;

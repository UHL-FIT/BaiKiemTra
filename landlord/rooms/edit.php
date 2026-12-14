<?php
$room_id = (int)($_GET['id'] ?? 0);
if ($room_id < 1) {
    header('Location: list.php');
    exit;
}
require __DIR__ . '/form.php';

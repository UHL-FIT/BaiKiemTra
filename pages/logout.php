<?php
require_once __DIR__ . '/../config/auth.php';

logout_user();                              // xóa session
header('Location: ' . BASE_URL . 'index.php');
exit;
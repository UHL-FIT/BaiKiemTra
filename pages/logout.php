<?php
require_once __DIR__ . '/../config/auth.php';
require_post();
logout_user();
redirect('pages/home.php');

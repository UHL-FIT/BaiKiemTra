<?php
require_once __DIR__ . '/../config/auth.php';
require_role('landlord');
redirect('landlord/rooms/list.php');

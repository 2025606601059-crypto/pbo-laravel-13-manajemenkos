<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../autoload.php';

use App\Core\Database;

$config = require __DIR__ . '/../config/database.php';
$database = Database::getInstance($config);

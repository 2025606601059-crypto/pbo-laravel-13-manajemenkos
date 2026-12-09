<?php
require_once __DIR__ . '/bootstrap.php';

use App\Core\Auth;

$auth = new Auth($database);
$auth->logout();
header('Location: login.php');
exit;

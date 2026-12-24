<?php
// logout.php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';
session_destroy();
header('Location: index.php');
exit;
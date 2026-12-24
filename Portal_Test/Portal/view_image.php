<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

if (empty($_SESSION['user'])) {
    http_response_code(403);
    exit('Chưa đăng nhập');
}

$filename = basename((string)($_GET['file'] ?? '')); // Chặn path traversal (../)
$path = UPLOAD_DIR . '/' . $filename;

if ($filename === '' || !is_file($path)) {
    http_response_code(404);
    exit('Không tìm thấy ảnh');
}

$user = $_SESSION['user'];
if ($user['role'] !== 'admin') {
    $regs = read_json(REG_FILE);
    $owned = false;
    foreach ($regs as $r) {
        if ($r['id_card'] === $filename && $r['owner'] === $user['username']) {
            $owned = true;
            break;
        }
    }
    if (!$owned) {
        http_response_code(403);
        exit('Bạn không có quyền xem ảnh này');
    }
}

$mime = (new finfo(FILEINFO_MIME_TYPE))->file($path);
header('Content-Type: ' . $mime);
readfile($path);
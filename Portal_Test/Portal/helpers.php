<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

const DATA_DIR = __DIR__ . '/data';
const UPLOAD_DIR = __DIR__ . '/uploads';
const USERS_FILE = DATA_DIR . '/users.json';
const REG_FILE = DATA_DIR . '/registrations.json';

// Tạo thư mục nếu chưa có
if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
if (!is_dir(UPLOAD_DIR)) mkdir(UPLOAD_DIR, 0755, true);

// 1. Chống XSS
function e(string|int|float $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// 2. Chống CSRF
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// 3. Flash Message
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!isset($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

// 4. Đọc / Ghi JSON có khoá file flock()
function read_json(string $file): array {
    if (!file_exists($file)) return [];
    $fp = fopen($file, 'rb');
    if (!$fp) return [];
    flock($fp, LOCK_SH); // Khoá chia sẻ khi đọc
    $content = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    $data = json_decode($content ?: '[]', true);
    return is_array($data) ? $data : [];
}

function write_json(string $file, array $data): bool {
    $fp = fopen($file, 'c+');
    if (!$fp) return false;
    if (!flock($fp, LOCK_EX)) { // Khoá độc quyền khi ghi
        fclose($fp);
        return false;
    }
    ftruncate($fp, 0);
    rewind($fp);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    $ok = fwrite($fp, $json) !== false;
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);
    return $ok;
}

// Khởi tạo tài khoản mẫu nếu chưa có users.json
if (!file_exists(USERS_FILE)) {
    write_json(USERS_FILE, [
        [
            'username' => 'admin',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'role' => 'admin',
            'name' => 'Quản trị viên',
        ],
        [
            'username' => 'hocvien1',
            'password' => password_hash('123456', PASSWORD_DEFAULT),
            'role' => 'student',
            'name' => 'Nguyễn Văn A',
        ],
    ]);
}
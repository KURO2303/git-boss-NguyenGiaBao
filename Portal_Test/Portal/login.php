<?php
// login.php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sai CSRF token.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $users = read_json(USERS_FILE);

        foreach ($users as $u) {
            if ($u['username'] === $username && password_verify($password, $u['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'username' => $u['username'],
                    'role' => $u['role'],
                    'name' => $u['name'],
                ];
                header('Location: dashboard.php');
                exit;
            }
        }
        $error = 'Sai tài khoản hoặc mật khẩu.';
    }
}
?>
<!doctype html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Đăng nhập</title></head>
<body style="font-family:system-ui;background:#0f172a;color:#f8fafc;max-width:400px;margin:3rem auto;">
    <h2>Đăng nhập Codestar</h2>
    <?php if ($error): ?><p style="color:#fca5a5;"><?= e($error) ?></p><?php endif; ?>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <p><input name="username" placeholder="Username" required style="width:100%;padding:0.5rem;"></p>
        <p><input name="password" type="password" placeholder="Password" required style="width:100%;padding:0.5rem;"></p>
        <button type="submit" style="padding:0.6rem 1.2rem;">Đăng nhập</button>
    </form>
    <p><a href="index.php" style="color:#38bdf8;">← Quay lại trang đăng ký</a></p>
</body>
</html>
<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

if (empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}

$user = $_SESSION['user'];
$allRegs = read_json(REG_FILE);

// Admin xem tất cả; học viên chỉ xem đơn của mình
$regs = ($user['role'] === 'admin')
    ? $allRegs
    : array_filter($allRegs, fn($r) => $r['owner'] === $user['username']);
?>
<!doctype html>
<html lang="vi">
<head><meta charset="UTF-8"><title>Danh sách đơn đăng ký</title></head>
<body style="font-family:system-ui;background:#0f172a;color:#f8fafc;max-width:900px;margin:2rem auto;padding:0 1rem;">
    <h2>Xin chào, <?= e($user['name']) ?> (<?= e($user['role']) ?>)</h2>
    <p><a href="index.php" style="color:#38bdf8;">+ Đăng ký mới</a> | <a href="logout.php" style="color:#f87171;">Đăng xuất</a></p>
    <table border="1" cellpadding="8" cellspacing="0" style="width:100%;border-collapse:collapse;border-color:#334155;">
        <tr style="background:#1e293b;">
            <th>Họ tên</th><th>Email</th><th>SĐT</th><th>Khoá</th><th>Ảnh CCCD</th><th>Thời gian</th>
        </tr>
        <?php foreach ($regs as $r): ?>
            <tr>
                <td><?= e($r['fullname']) ?></td>
                <td><?= e($r['email']) ?></td>
                <td><?= e($r['phone']) ?></td>
                <td><?= e($r['course']) ?></td>
                <td><a href="view_image.php?file=<?= e(urlencode($r['id_card'])) ?>" target="_blank" style="color:#38bdf8;">Xem ảnh</a></td>
                <td><?= e($r['created_at']) ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
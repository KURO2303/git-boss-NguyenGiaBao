<?php
declare(strict_types=1);
require_once __DIR__ . '/helpers.php';

$errors = [];
$old = ['fullname' => '', 'email' => '', 'phone' => '', 'course' => 'FE'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Kiểm tra CSRF token
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Yêu cầu không hợp lệ (sai CSRF token).');
        header('Location: index.php');
        exit;
    }

    $old['fullname'] = trim((string)($_POST['fullname'] ?? ''));
    $old['email']    = trim((string)($_POST['email'] ?? ''));
    $old['phone']    = trim((string)($_POST['phone'] ?? ''));
    $old['course']   = trim((string)($_POST['course'] ?? ''));
    $password        = (string)($_POST['password'] ?? '');
    $ownerUsername   = $_SESSION['user']['username'] ?? $old['email'];

    // 2. Validate bằng Regex
    if (!preg_match('/^[\p{L}\s]{2,60}$/u', $old['fullname'])) {
        $errors[] = 'Họ tên chỉ gồm chữ cái và khoảng trắng (2–60 ký tự).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không đúng định dạng.';
    }
    if (!preg_match('/^(0|\+84)[35789][0-9]{8}$/', $old['phone'])) {
        $errors[] = 'Số điện thoại Việt Nam không hợp lệ (VD: 0912345678).';
    }
    if (!in_array($old['course'], ['FE', 'BE', 'Fullstack'], true)) {
        $errors[] = 'Khoá học không hợp lệ.';
    }

    // 3. Kiểm tra mật khẩu nếu chưa đăng nhập
    if (empty($_SESSION['user'])) {
        if (strlen($password) < 6) {
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        } else {
            $users = read_json(USERS_FILE);
            foreach ($users as $u) {
                if ($u['username'] === $old['email']) {
                    $errors[] = 'Email này đã có tài khoản. Vui lòng đăng nhập trước khi nộp đơn mới.';
                    break;
                }
            }
        }
    }

    // 4. Upload ảnh CCCD / thẻ sinh viên an toàn
    $savedFileName = '';
    if (!isset($_FILES['id_card']) || $_FILES['id_card']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Vui lòng đính kèm ảnh CCCD hoặc thẻ sinh viên.';
    } else {
        $file = $_FILES['id_card'];
        $maxSize = 2 * 1024 * 1024; // 2MB

        if ($file['size'] > $maxSize) {
            $errors[] = 'Ảnh vượt quá kích thước tối đa (2MB).';
        } else {
            // Kiểm tra MIME thực tế bằng finfo (không tin đuôi file hay $_FILES['type'])
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png'  => 'png',
                'image/webp' => 'webp',
            ];

            if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
                $errors[] = 'Chỉ chấp nhận file ảnh hợp lệ (JPG, PNG, WEBP).';
            } else {
                // Đổi tên file ngẫu nhiên để chống path traversal & ghi đè
                $savedFileName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                $dest = UPLOAD_DIR . '/' . $savedFileName;
                if (!move_uploaded_file($file['tmp_name'], $dest)) {
                    $errors[] = 'Không thể lưu file ảnh.';
                }
            }
        }
    }

    // 5. Lưu tài khoản (nếu chưa đăng nhập) và đơn đăng ký vào JSON có flock()
    if (empty($errors)) {
        if (empty($_SESSION['user'])) {
            $users = read_json(USERS_FILE);
            $users[] = [
                'username' => $old['email'],
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role'     => 'student',
                'name'     => $old['fullname'],
            ];
            write_json(USERS_FILE, $users);
        }

        $regs = read_json(REG_FILE);
        $regs[] = [
            'id'         => uniqid('REG_', true),
            'owner'      => $ownerUsername,
            'fullname'   => $old['fullname'],
            'email'      => $old['email'],
            'phone'      => $old['phone'],
            'course'     => $old['course'],
            'id_card'    => $savedFileName,
            'created_at' => date('Y-m-d H:i:s'),
        ];
        write_json(REG_FILE, $regs);

        set_flash('success', 'Đăng ký khoá học thành công! Bạn có thể đăng nhập bằng email và mật khẩu vừa tạo để xem đơn.');
        header('Location: index.php');
        exit;
    }
}

$flash = get_flash();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cổng đăng ký học Codestar</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #f8fafc; max-width: 600px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #1e293b; padding: 1.5rem; border-radius: 12px; }
        label { display: block; margin-top: 1rem; font-weight: 500; }
        input, select { width: 100%; padding: 0.6rem; margin-top: 0.3rem; border-radius: 6px; border: 1px solid #475569; background: #0f172a; color: #f8fafc; box-sizing: border-box; }
        button { width: 100%; margin-top: 1.2rem; padding: 0.75rem; background: #38bdf8; color: #0f172a; font-weight: bold; border: none; border-radius: 6px; cursor: pointer; }
        .flash-success { background: #064e3b; color: #a7f3d0; padding: 0.8rem; border-radius: 8px; margin-bottom: 1rem; }
        .flash-error { background: #7f1d1d; color: #fecaca; padding: 0.8rem; border-radius: 8px; margin-bottom: 1rem; }
        a { color: #38bdf8; }
        nav { display: flex; justify-content: space-between; margin-bottom: 1rem; }
    </style>
</head>
<body>
    <nav>
        <strong>Codestar Portal</strong>
        <div>
            <?php if (!empty($_SESSION['user'])): ?>
                <a href="dashboard.php">Quản lý đơn (<?= e($_SESSION['user']['username']) ?>)</a> |
                <a href="logout.php">Đăng xuất</a>
            <?php else: ?>
                <a href="login.php">Đăng nhập</a>
            <?php endif; ?>
        </div>
    </nav>

    <?php if ($flash): ?>
        <div class="<?= $flash['type'] === 'success' ? 'flash-success' : 'flash-error' ?>">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="flash-error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="card">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <label>Họ và tên:</label>
        <input type="text" name="fullname" value="<?= e($old['fullname']) ?>" required>

        <label>Email:</label>
        <input type="email" name="email" value="<?= e($old['email']) ?>" required>

        <label>Số điện thoại:</label>
        <input type="text" name="phone" value="<?= e($old['phone']) ?>" placeholder="0912345678" required>

        <label>Khoá học:</label>
        <select name="course">
            <option value="FE" <?= $old['course'] === 'FE' ? 'selected' : '' ?>>Frontend (FE)</option>
            <option value="BE" <?= $old['course'] === 'BE' ? 'selected' : '' ?>>Backend (BE)</option>
            <option value="Fullstack" <?= $old['course'] === 'Fullstack' ? 'selected' : '' ?>>Fullstack</option>
        </select>

        <?php if (empty($_SESSION['user'])): ?>
            <label>Đặt mật khẩu tài khoản (tối thiểu 6 ký tự):</label>
            <input type="password" name="password" minlength="6" required>
        <?php endif; ?>

        <label>Ảnh CCCD / Thẻ sinh viên (JPG, PNG, WEBP, tối đa 2MB):</label>
        <input type="file" name="id_card" accept=".jpg,.jpeg,.png,.webp" required>

        <button type="submit">Gửi đăng ký</button>
    </form>
</body>
</html>
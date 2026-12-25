<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use App\Exceptions\AppException;
use App\Exceptions\ValidationException;
use App\Repositories\JsonStudentRepository;
use App\Services\RegistrationService;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(string $v): string {
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Khởi tạo Monolog (Checklist #2 & #4)
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) {
    mkdir($logDir, 0755, true);
}
$logger = new Logger('codestar_portal');
$logger->pushHandler(new StreamHandler($logDir . '/app.log', Level::Warning));

// Dependency Injection: sau này chỉ cần đổi JsonStudentRepository -> PdoStudentRepository
$repo = new JsonStudentRepository(__DIR__ . '/../data/students.json');
$service = new RegistrationService($repo);

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $student = $service->register($_POST);
        $success = "Đăng ký thành công cho {$student->fullname}!";
    } catch (ValidationException $ex) {
        $errors = $ex->errors;
        $logger->warning('Validation failed', ['errors' => $errors, 'email' => $_POST['email'] ?? '']);
    } catch (AppException $ex) {
        $errors = [$ex->getMessage()];
        $logger->error('Application error', ['message' => $ex->getMessage()]);
    } catch (\Throwable $ex) {
        $errors = ['Đã xảy ra lỗi hệ thống. Vui lòng thử lại sau.'];
        $logger->critical('Unhandled exception', ['exception' => $ex->getMessage()]);
    }
}

$students = $service->listAll();
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cổng đăng ký học Codestar (OOP)</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #f8fafc; max-width: 720px; margin: 2rem auto; padding: 0 1rem; }
        .card { background: #1e293b; padding: 1.5rem; border-radius: 12px; margin-bottom: 1.5rem; }
        label { display: block; margin-top: 0.9rem; font-weight: 500; }
        input, select { width: 100%; padding: 0.6rem; margin-top: 0.3rem; border-radius: 6px; border: 1px solid #475569; background: #0f172a; color: #f8fafc; box-sizing: border-box; }
        button { width: 100%; margin-top: 1.2rem; padding: 0.75rem; background: #38bdf8; color: #0f172a; font-weight: bold; border: none; border-radius: 6px; cursor: pointer; }
        .ok { background: #064e3b; color: #a7f3d0; padding: 0.8rem; border-radius: 8px; margin-bottom: 1rem; }
        .err { background: #7f1d1d; color: #fecaca; padding: 0.8rem; border-radius: 8px; margin-bottom: 1rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 0.5rem; }
        th, td { padding: 0.6rem; border-bottom: 1px solid #334155; text-align: left; }
    </style>
</head>
<body>
    <h1>Cổng đăng ký học Codestar (OOP)</h1>

    <?php if ($success): ?><div class="ok"><?= e($success) ?></div><?php endif; ?>
    <?php if ($errors): ?>
        <div class="err"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST" class="card">
        <label>Họ và tên:</label>
        <input type="text" name="fullname" required>

        <label>Email:</label>
        <input type="email" name="email" required>

        <label>Số điện thoại:</label>
        <input type="text" name="phone" placeholder="0912345678" required>

        <label>Khoá học:</label>
        <select name="course">
            <option value="FE">Frontend (FE)</option>
            <option value="BE">Backend (BE)</option>
            <option value="Fullstack">Fullstack</option>
        </select>

        <label>Mật khẩu (tối thiểu 6 ký tự):</label>
        <input type="password" name="password" minlength="6" required>

        <button type="submit">Đăng ký</button>
    </form>

    <div class="card">
        <h2>Danh sách học viên đã đăng ký</h2>
        <table>
            <thead><tr><th>Họ tên</th><th>Email</th><th>SĐT</th><th>Khoá</th></tr></thead>
            <tbody>
                <?php foreach ($students as $s): ?>
                    <tr>
                        <td><?= e($s->fullname) ?></td>
                        <td><?= e($s->email) ?></td>
                        <td><?= e($s->phone) ?></td>
                        <td><?= e($s->course) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</body>
</html>
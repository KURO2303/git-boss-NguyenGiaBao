<?php
declare(strict_types=1);

$dbPath = __DIR__ . '/coupons.sqlite';
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tạo bảng coupons nếu chưa có
$pdo->exec('
    CREATE TABLE IF NOT EXISTS coupons (
        code TEXT PRIMARY KEY,
        discount_rate REAL NOT NULL,
        is_active INTEGER NOT NULL DEFAULT 1
    )
');

// Thêm dữ liệu mẫu (INSERT OR IGNORE để chạy lại không bị lỗi trùng)
$stmt = $pdo->prepare('
    INSERT OR IGNORE INTO coupons (code, discount_rate, is_active)
    VALUES (:code, :rate, :active)
');

$samples = [
    ['code' => 'CODESTAR10', 'rate' => 0.10, 'active' => 1],
    ['code' => 'SINHVIEN15', 'rate' => 0.15, 'active' => 1],
    ['code' => 'VIP20',      'rate' => 0.20, 'active' => 1],
];

foreach ($samples as $row) {
    $stmt->execute([
        ':code'   => $row['code'],
        ':rate'   => $row['rate'],
        ':active' => $row['active'],
    ]);
}

echo "Khởi tạo thành công tại: " . $dbPath . PHP_EOL;
<?php
declare(strict_types=1);

header('Content-Type: text/html; charset=utf-8');

// Helper escape mọi dữ liệu trước khi in ra HTML (chống XSS)
function e(string|int|float $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// 1. Lấy học phí gốc theo khoá bằng match (PHP 8+)
function getCoursePrice(string $course): ?int {
    return match ($course) {
        'FE' => 8_000_000,
        'BE' => 9_000_000,
        'Fullstack' => 15_000_000,
        default => null,
    };
}

// 2. Lấy tên hiển thị của khoá bằng match
function getCourseName(string $course): string {
    return match ($course) {
        'FE' => 'Frontend (FE)',
        'BE' => 'Backend (BE)',
        'Fullstack' => 'Fullstack (FE + BE)',
        default => 'Không xác định',
    };
}

// 3. Lấy phần trăm giảm giá (mã hợp lệ)
function getDiscountRate(string $code): ?float {
    if ($code === '') {
        return 0.0; // Không nhập mã -> không giảm
    }

    $dbPath = __DIR__ . '/coupons.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->prepare('
        SELECT discount_rate
        FROM coupons
        WHERE code = :code AND is_active = 1
        LIMIT 1
    ');
    $stmt->execute([':code' => strtoupper($code)]);

    $rate = $stmt->fetchColumn();
    return $rate !== false ? (float)$rate : null;
}


// 4. Tính bảng chi tiết trả góp từng tháng
function calculateInstallments(int $finalPrice, int $months): array {
    $rows = [];
    $basePerMonth = intdiv($finalPrice, $months);
    $remainder = $finalPrice % $months; // Cộng phần dư vào tháng cuối cho tròn tiền

    for ($m = 1; $m <= $months; $m++) {
        $amount = ($m === $months) ? ($basePerMonth + $remainder) : $basePerMonth;
        $rows[] = [
            'month' => $m,
            'amount' => $amount,
        ];
    }
    return $rows;
}

function formatVnd(int $amount): string {
    return number_format($amount, 0, ',', '.') . ' ₫';
}

// --- XỬ LÝ REQUEST POST ---
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo '<div class="rounded-lg bg-rose-950/50 border border-rose-700 p-4 text-rose-300">Chỉ chấp nhận phương thức POST.</div>';
    exit;
}

$course = trim((string)($_POST['course'] ?? ''));
$discountCode = trim((string)($_POST['discount'] ?? ''));
$paymentType = trim((string)($_POST['payment_type'] ?? ''));

$errors = [];

if ($course === '') {
    $errors[] = 'Vui lòng chọn khoá học.';
} elseif (getCoursePrice($course) === null) {
    $errors[] = 'Khoá học "' . $course . '" không hợp lệ.';
}

if ($paymentType === '' || !in_array($paymentType, ['full', 'installment_3'], true)) {
    $errors[] = 'Vui lòng chọn hình thức thanh toán.';
}

$discountRate = getDiscountRate($discountCode);
if ($discountRate === null) {
    // Nếu người dùng nhập <script>alert(1)</script>, hàm e() bên dưới sẽ escape an toàn
    $errors[] = 'Mã giảm giá "' . $discountCode . '" không hợp lệ.';
}

// Hiển thị lỗi nếu có
if (!empty($errors)) {
    echo '<div class="rounded-xl bg-rose-950/50 border border-rose-800 p-5 text-rose-200">';
    echo '<h3 class="font-semibold text-rose-300 mb-2">Có lỗi xảy ra:</h3>';
    echo '<ul class="list-disc pl-5 space-y-1 text-sm">';
    foreach ($errors as $err) {
        echo '<li>' . e($err) . '</li>';
    }
    echo '</ul>';
    echo '</div>';
    exit;
}

// Tính toán học phí
$basePrice = getCoursePrice($course);
$discountAmount = (int)round($basePrice * $discountRate);
$finalPrice = $basePrice - $discountAmount;
$months = ($paymentType === 'installment_3') ? 3 : 1;
$schedule = calculateInstallments($finalPrice, $months);
?>

<div class="rounded-2xl bg-slate-900 border border-slate-800 p-6 space-y-5">
  <div class="flex items-center justify-between border-b border-slate-800 pb-4">
    <div>
      <p class="text-sm text-slate-400">Khoá học đã chọn</p>
      <h3 class="text-xl font-bold text-sky-400"><?= e(getCourseName($course)) ?></h3>
    </div>
    <span class="rounded-full bg-emerald-500/20 text-emerald-300 px-3 py-1 text-sm font-medium">
      <?= $months === 3 ? 'Trả góp 3 tháng' : 'Thanh toán 1 lần' ?>
    </span>
  </div>

  <div class="space-y-2 text-sm">
    <div class="flex justify-between">
      <span class="text-slate-400">Học phí gốc:</span>
      <span class="font-medium"><?= e(formatVnd($basePrice)) ?></span>
    </div>
    <div class="flex justify-between">
      <span class="text-slate-400">
        Giảm giá <?= $discountCode !== '' ? '(' . e(strtoupper($discountCode)) . ' - ' . e((int)($discountRate * 100)) . '%)' : '' ?>:
      </span>
      <span class="font-medium text-emerald-400">-<?= e(formatVnd($discountAmount)) ?></span>
    </div>
    <div class="flex justify-between text-base pt-2 border-t border-slate-800">
      <span class="font-semibold">Tổng thanh toán:</span>
      <span class="font-bold text-sky-400"><?= e(formatVnd($finalPrice)) ?></span>
    </div>
  </div>

  <?php if ($months === 3): ?>
    <div>
      <h4 class="font-semibold mb-3 text-slate-200">Bảng chi tiết trả góp 3 tháng</h4>
      <div class="overflow-hidden rounded-lg border border-slate-800">
        <table class="w-full text-sm text-left">
          <thead class="bg-slate-800/70 text-slate-300">
            <tr>
              <th class="px-4 py-2.5">Kỳ thanh toán</th>
              <th class="px-4 py-2.5 text-right">Số tiền</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-800">
            <?php foreach ($schedule as $row): ?>
              <tr class="bg-slate-900">
                <td class="px-4 py-2.5 text-slate-300">Tháng thứ <?= e($row['month']) ?></td>
                <td class="px-4 py-2.5 text-right font-semibold text-amber-300"><?= e(formatVnd($row['amount'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>
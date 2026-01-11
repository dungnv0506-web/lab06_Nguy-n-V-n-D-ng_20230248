<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: create_invoice.php');
    exit;
}

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

// Lấy dữ liệu
$customer_name = trim($_POST['customer_name'] ?? '');
$customer_email = trim($_POST['customer_email'] ?? '');
$customer_phone = trim($_POST['customer_phone'] ?? '');

$item_names = $_POST['item_name'] ?? [];
$item_qtys = $_POST['item_qty'] ?? [];
$item_prices = $_POST['item_price'] ?? [];

$discount = $_POST['discount'] ?? '0';
$vat = $_POST['vat'] ?? '0';
$payment_method = $_POST['payment_method'] ?? 'Tiền mặt';

$errors = [];

// Validate phone
if ($customer_phone === '') $errors[] = 'Số điện thoại là bắt buộc.';

// Validate discount & vat numeric ranges
if ($discount === '' || !is_numeric($discount)) $errors[] = 'Giảm giá phải là số.';
else {
    $discount_f = (float)$discount;
    if ($discount_f < 0 || $discount_f > 30) $errors[] = 'Giảm giá phải trong khoảng 0–30%.';
}
if ($vat === '' || !is_numeric($vat)) $errors[] = 'VAT phải là số.';
else {
    $vat_f = (float)$vat;
    if ($vat_f < 0 || $vat_f > 15) $errors[] = 'VAT phải trong khoảng 0–15%.';
}

// Validate at least one valid item
$items = [];
for ($i = 0; $i < max(count($item_names), count($item_qtys), count($item_prices)); $i++) {
    $n = trim($item_names[$i] ?? '');
    $qraw = $item_qtys[$i] ?? '';
    $praw = $item_prices[$i] ?? '';

    // consider valid only when name not empty AND qty>0 AND price>0
    if ($n !== '' || $qraw !== '' || $praw !== '') {
        // if any field filled, validate fields
        if ($n === '') {
            $errors[] = "Dòng " . ($i+1) . ": Tên hàng không được để trống.";
            continue;
        }
        if ($qraw === '' || !is_numeric($qraw) || (float)$qraw <= 0) {
            $errors[] = "Dòng " . ($i+1) . ": Số lượng phải lớn hơn 0.";
            continue;
        }
        if ($praw === '' || !is_numeric($praw) || (float)$praw <= 0) {
            $errors[] = "Dòng " . ($i+1) . ": Đơn giá phải lớn hơn 0.";
            continue;
        }
        $qty = (float)$qraw;
        $price = (float)$praw;
        $items[] = [
            'name' => $n,
            'qty' => $qty,
            'price' => $price,
            'line_total' => $qty * $price
        ];
    }
}

// If no item valid
if (count($items) === 0) {
    $errors[] = 'Phải có ít nhất 1 dòng hàng hợp lệ (tên, số lượng>0, đơn giá>0).';
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    header('Location: create_invoice.php');
    exit;
}

// Tính toán
$subtotal = 0.0;
foreach ($items as $it) $subtotal += $it['line_total'];

$discount_f = (float)$discount;
$vat_f = (float)$vat;

$discount_amount = $subtotal * ($discount_f / 100.0);
$after_discount = $subtotal - $discount_amount;
$vat_amount = $after_discount * ($vat_f / 100.0);
$total = $after_discount + $vat_amount;

// Lưu invoice vào data/invoices/invoice_<timestamp>.json
$dir = __DIR__ . '/../data/invoices';
if (!is_dir($dir)) {
    mkdir($dir, 0755, true);
}
$timestamp = date('YmdHis');
$invoice_id = 'INV' . $timestamp . rand(100,999);
$invoice = [
    'id' => $invoice_id,
    'customer' => [
        'name' => $customer_name,
        'email' => $customer_email,
        'phone' => $customer_phone
    ],
    'items' => $items,
    'subtotal' => $subtotal,
    'discount_percent' => $discount_f,
    'discount_amount' => $discount_amount,
    'after_discount' => $after_discount,
    'vat_percent' => $vat_f,
    'vat_amount' => $vat_amount,
    'total' => $total,
    'payment_method' => $payment_method,
    'created_at' => date('Y-m-d H:i:s')
];

$filename = $dir . '/invoice_' . $timestamp . '.json';
file_put_contents($filename, json_encode($invoice, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);

// Hiển thị hóa đơn
function fmt($v) { return number_format($v, 0, ',', '.') . ' VND'; }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Hóa đơn - <?= e($invoice_id) ?></title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:900px; margin:2rem auto; padding:0 1rem; }
    h1,h2 { margin:0 0 0.5rem 0; }
    table { width:100%; border-collapse:collapse; margin-top:1rem; }
    th,td { border:1px solid #ddd; padding:8px; text-align:left; }
    th { background:#f4f4f4; }
    .right { text-align:right; }
    .totals td { border:none; padding:6px; }
    .box { border:1px solid #ddd; padding:12px; margin-top:1rem; background:#fafafa; }
    a.button { display:inline-block; padding:8px 12px; background:#007bff; color:#fff; text-decoration:none; border-radius:4px; }
  </style>
</head>
<body>
  <h1>HÓA ĐƠN BÁN HÀNG</h1>
  <div class="box">
    <strong>Mã hóa đơn:</strong> <?= e($invoice_id) ?> <br>
    <strong>Ngày:</strong> <?= e($invoice['created_at']) ?><br>
    <strong>Khách hàng:</strong> <?= e($customer_name ?: '(khách lẻ)') ?> — <?= e($customer_phone) ?> <?= $customer_email ? '— ' . e($customer_email) : '' ?><br>
    <strong>Phương thức:</strong> <?= e($payment_method) ?>
  </div>

  <table>
    <thead>
      <tr>
        <th>#</th><th>Mặt hàng</th><th class="right">SL</th><th class="right">Đơn giá</th><th class="right">Thành tiền</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($items as $i => $it): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><?= e($it['name']) ?></td>
          <td class="right"><?= e((string)$it['qty']) ?></td>
          <td class="right"><?= e(fmt($it['price'])) ?></td>
          <td class="right"><?= e(fmt($it['line_total'])) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <table style="width:100%; margin-top:0.5rem;">
    <tbody>
      <tr><td style="width:70%"></td>
        <td>
          <table class="totals" style="width:100%;">
            <tr><td>Tạm tính:</td><td class="right"><?= e(fmt($subtotal)) ?></td></tr>
            <tr><td>Giảm giá (<?= e((string)$discount_f) ?>%):</td><td class="right">- <?= e(fmt($discount_amount)) ?></td></tr>
            <tr><td>Sau giảm:</td><td class="right"><?= e(fmt($after_discount)) ?></td></tr>
            <tr><td>VAT (<?= e((string)$vat_f) ?>%):</td><td class="right">+ <?= e(fmt($vat_amount)) ?></td></tr>
            <tr><td><strong>Tổng thanh toán:</strong></td><td class="right"><strong><?= e(fmt($total)) ?></strong></td></tr>
          </table>
        </td>
      </tr>
    </tbody>
  </table>

  <p style="margin-top:1rem;">
    <a class="button" href="create_invoice.php">Tạo hóa đơn khác</a>
    &nbsp;
    <a class="button" href="<?= e(str_replace($_SERVER['DOCUMENT_ROOT'], '', realpath($filename))) ?>" target="_blank" style="background:#28a745;">Xem file JSON</a>
  </p>
</body>
</html>
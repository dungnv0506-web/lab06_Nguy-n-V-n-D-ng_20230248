<?php
session_start();

$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

function old($k, $def = '') {
    global $old;
    return isset($old[$k]) ? htmlspecialchars($old[$k], ENT_QUOTES, 'UTF-8') : $def;
}
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Tạo hóa đơn</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:900px; margin:2rem auto; padding:0 1rem; }
    label { display:block; margin-top:0.6rem; }
    input[type="text"], input[type="email"], input[type="tel"], input[type="number"], select { width:100%; padding:8px; box-sizing:border-box; }
    table { width:100%; border-collapse: collapse; margin-top:0.5rem; }
    th, td { border:1px solid #ddd; padding:8px; text-align:left; }
    th { background:#f4f4f4; }
    .error { background:#ffe6e6; border:1px solid #ff8080; padding:10px; margin-bottom:1rem; }
    .actions { margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Tạo hóa đơn bán hàng</h1>

  <?php if (!empty($errors)): ?>
    <div class="error" role="alert">
      <strong>Có lỗi:</strong>
      <ul>
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form action="invoice_result.php" method="post" novalidate>
    <h2>Thông tin khách</h2>
    <label>Họ tên:
      <input type="text" name="customer_name" value="<?= old('customer_name') ?>">
    </label>

    <label>Email:
      <input type="email" name="customer_email" value="<?= old('customer_email') ?>">
    </label>

    <label>Số điện thoại *:
      <input type="tel" name="customer_phone" required value="<?= old('customer_phone') ?>">
    </label>

    <h2>Hàng hóa (tối đa 3 dòng)</h2>
    <table>
      <thead>
        <tr><th>#</th><th>Tên hàng</th><th>Số lượng</th><th>Đơn giá (VND)</th></tr>
      </thead>
      <tbody>
        <?php for ($i = 0; $i < 3; $i++): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td><input type="text" name="item_name[]" value="<?= old("item_name") ? e((is_array($old['item_name']) && isset($old['item_name'][$i]) ? $old['item_name'][$i] : '')) : '' ?>"></td>
          <td><input type="number" name="item_qty[]" min="0" step="1" value="<?= old("item_qty") ? e((is_array($old['item_qty']) && isset($old['item_qty'][$i]) ? $old['item_qty'][$i] : '')) : '' ?>"></td>
          <td><input type="number" name="item_price[]" min="0" step="0.01" value="<?= old("item_price") ? e((is_array($old['item_price']) && isset($old['item_price'][$i]) ? $old['item_price'][$i] : '')) : '' ?>"></td>
        </tr>
        <?php endfor; ?>
      </tbody>
    </table>

    <label>Giảm giá (%) :
      <input type="number" name="discount" min="0" max="30" step="0.01" value="<?= old('discount', '0') ?>">
    </label>

    <label>VAT (%) :
      <input type="number" name="vat" min="0" max="15" step="0.01" value="<?= old('vat', '0') ?>">
    </label>

    <label>Phương thức thanh toán:
      <?php $pm = old('payment_method', 'Tiền mặt'); ?>
      <div>
        <label><input type="radio" name="payment_method" value="Tiền mặt" <?= $pm === 'Tiền mặt' ? 'checked' : '' ?>> Tiền mặt</label>
        <label style="margin-left:1rem;"><input type="radio" name="payment_method" value="Chuyển khoản" <?= $pm === 'Chuyển khoản' ? 'checked' : '' ?>> Chuyển khoản</label>
      </div>
    </label>

    <div class="actions">
      <button type="submit">Tạo hóa đơn</button>
      <button type="reset">Reset</button>
    </div>
  </form>
</body>
</html>
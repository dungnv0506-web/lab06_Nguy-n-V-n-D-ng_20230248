<?php
session_start();

// Lấy lỗi / dữ liệu cũ (nếu có)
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
  <title>Phiếu mượn sách</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:800px; margin:2rem auto; padding:0 1rem; }
    label { display:block; margin-top:0.75rem; }
    input, select { width:100%; padding:8px; box-sizing:border-box; }
    .error { background:#ffe6e6; border:1px solid #ff8080; padding:10px; margin-bottom:1rem; }
    .buttons { margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Lập phiếu mượn</h1>

  <?php if (!empty($errors)): ?>
    <div class="error" role="alert">
      <strong>Có lỗi:</strong>
      <ul>
        <?php foreach ($errors as $err): ?>
          <li><?= e($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form action="borrow_process.php" method="post" novalidate>
    <label>
      Mã thành viên (email đã đăng ký) *:
      <input type="text" name="member_code" required value="<?= old('member_code') ?>" placeholder="ví dụ: user@example.com">
    </label>

    <label>
      Mã sách *:
      <input type="text" name="book_code" required value="<?= old('book_code') ?>" placeholder="ví dụ: B001">
    </label>

    <label>
      Ngày mượn *:
      <input type="date" name="borrow_date" required value="<?= old('borrow_date', date('Y-m-d')) ?>">
    </label>

    <label>
      Số ngày mượn * (1–30):
      <input type="number" name="days" required min="1" max="30" value="<?= old('days', '14') ?>">
    </label>

    <div class="buttons">
      <button type="submit">Lập phiếu</button>
      <button type="reset">Reset</button>
    </div>
  </form>

  <p style="margin-top:1rem;"><a href="../bai2/list_books.php">Xem danh sách sách</a> | <a href="../bai1/register_member.php">Đăng ký thành viên</a></p>
</body>
</html>
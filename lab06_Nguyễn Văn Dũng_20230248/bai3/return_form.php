<?php
session_start();
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

function old($k, $def='') {
    global $old;
    return isset($old[$k]) ? htmlspecialchars($old[$k], ENT_QUOTES, 'UTF-8') : $def;
}
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Trả sách</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:800px; margin:2rem auto; padding:0 1rem; }
    label { display:block; margin-top:0.75rem; }
    input { width:100%; padding:8px; box-sizing:border-box; }
    .note { font-size:0.95em; color:#333; }
    .error { background:#ffe6e6; border:1px solid #ff8080; padding:10px; margin-bottom:1rem; }
    .buttons { margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Trả sách</h1>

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

  <p class="note">Bạn có thể nhập Mã phiếu (ưu tiên) hoặc nhập Mã thành viên + Mã sách để tìm phiếu đang mượn.</p>

  <form action="return_process.php" method="post" novalidate>
    <label>
      Mã phiếu mượn:
      <input type="text" name="borrow_id" value="<?= old('borrow_id') ?>" placeholder="ví dụ: BR1612345678">
    </label>

    <fieldset style="margin-top:0.75rem;padding:0.75rem;border:1px solid #ddd;">
      <legend>Hoặc</legend>
      <label>
        Mã thành viên (email):
        <input type="text" name="member_code" value="<?= old('member_code') ?>">
      </label>
      <label>
        Mã sách:
        <input type="text" name="book_code" value="<?= old('book_code') ?>">
      </label>
    </fieldset>

    <label>
      Ngày trả *:
      <input type="date" name="return_date" required value="<?= old('return_date', date('Y-m-d')) ?>">
    </label>

    <div class="buttons">
      <button type="submit">Xác nhận trả</button>
      <button type="reset">Reset</button>
    </div>
  </form>

  <p style="margin-top:1rem;"><a href="borrow_form.php">Lập phiếu mượn</a> | <a href="../bai2/list_books.php">Danh sách sách</a></p>
</body>
</html>
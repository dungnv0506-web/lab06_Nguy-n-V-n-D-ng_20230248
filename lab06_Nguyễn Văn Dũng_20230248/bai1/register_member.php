<?php
session_start();

// Lấy lỗi và dữ liệu cũ (nếu có) từ session rồi xóa chúng
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
unset($_SESSION['errors'], $_SESSION['old']);

// Hàm tiện để lấy giá trị cũ và escape
function old($key, $default = '') {
    global $old;
    return isset($old[$key]) ? htmlspecialchars($old[$key], ENT_QUOTES, 'UTF-8') : $default;
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Đăng ký thẻ thư viện</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width: 800px; margin: 2rem auto; padding: 0 1rem; }
    .error { background:#ffe6e6; border:1px solid #ff8080; padding:10px; margin-bottom:1rem; }
    label { display:block; margin-top:0.75rem; }
    input[type="text"], input[type="email"], input[type="date"], textarea { width:100%; padding:8px; box-sizing:border-box; }
    .radios { display:flex; gap:1rem; align-items:center; margin-top:0.5rem; }
    .buttons { margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Đăng ký thẻ thư viện</h1>

  <?php if (!empty($errors)): ?>
    <div class="error" role="alert">
      <strong>Vui lòng sửa các lỗi sau:</strong>
      <ul>
        <?php foreach ($errors as $e): ?>
          <li><?= htmlspecialchars($e, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form action="member_result.php" method="post" novalidate>
    <label>
      Họ tên *:
      <input type="text" name="fullname" required value="<?= old('fullname') ?>">
    </label>

    <label>
      Email *:
      <input type="email" name="email" required value="<?= old('email') ?>">
    </label>

    <label>
      Số điện thoại *:
      <input type="text" name="phone" required pattern="[0-9]{9,11}" maxlength="11" value="<?= old('phone') ?>">
      <small>Chỉ gồm chữ số, 9–11 ký tự.</small>
    </label>

    <label>
      Ngày sinh *:
      <input type="date" name="dob" required value="<?= old('dob') ?>">
    </label>

    <label>
      Giới tính:
      <div class="radios">
        <?php $gender = $old['gender'] ?? 'Nam'; ?>
        <label><input type="radio" name="gender" value="Nam" <?= $gender === 'Nam' ? 'checked' : '' ?>> Nam</label>
        <label><input type="radio" name="gender" value="Nữ" <?= $gender === 'Nữ' ? 'checked' : '' ?>> Nữ</label>
        <label><input type="radio" name="gender" value="Khác" <?= $gender === 'Khác' ? 'checked' : '' ?>> Khác</label>
      </div>
    </label>

    <label>
      Địa chỉ:
      <textarea name="address" rows="4"><?= old('address') ?></textarea>
    </label>

    <div class="buttons">
      <button type="submit">Submit</button>
      <button type="reset">Reset</button>
    </div>
  </form>

</body>
</html>
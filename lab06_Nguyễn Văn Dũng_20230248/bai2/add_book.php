<?php
session_start();

// Lấy lỗi/cũ/thông báo từ session
$errors = $_SESSION['errors'] ?? [];
$old = $_SESSION['old'] ?? [];
$success = $_SESSION['success'] ?? '';
unset($_SESSION['errors'], $_SESSION['old'], $_SESSION['success']);

function old($key, $default = '') {
    global $old;
    return isset($old[$key]) ? htmlspecialchars($old[$key], ENT_QUOTES, 'UTF-8') : $default;
}

// Xử lý POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim($_POST['code'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $year = trim($_POST['year'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $quantity = trim($_POST['quantity'] ?? '');

    $errors = [];

    // Required
    if ($code === '') $errors[] = 'Mã sách là bắt buộc.';
    if ($title === '') $errors[] = 'Tên sách là bắt buộc.';
    if ($author === '') $errors[] = 'Tác giả là bắt buộc.';
    if ($year === '') $errors[] = 'Năm xuất bản là bắt buộc.';
    if ($quantity === '') $errors[] = 'Số lượng là bắt buộc.';

    // Year validation
    if ($year !== '') {
        if (!preg_match('/^\d{4}$/', $year)) {
            $errors[] = 'Năm xuất bản phải là số 4 chữ số.';
        } else {
            $y = (int)$year;
            $current = (int)date('Y');
            if ($y < 1900 || $y > $current) {
                $errors[] = "Năm xuất bản phải nằm trong khoảng 1900–{$current}.";
            }
        }
    }

    // Quantity validation
    if ($quantity !== '') {
        if (!preg_match('/^-?\d+$/', $quantity)) {
            $errors[] = 'Số lượng phải là một số nguyên.';
        } else {
            $q = (int)$quantity;
            if ($q < 0) $errors[] = 'Số lượng phải lớn hơn hoặc bằng 0.';
        }
    }

    // Category normalization: chỉ chấp nhận các option đưa ra
    $validCategories = ['Giáo trình', 'Kỹ năng', 'Văn học', 'Khoa học', 'Khác'];
    if ($category === '') $category = 'Khác';
    if (!in_array($category, $validCategories, true)) $category = 'Khác';

    // Nếu chưa có lỗi, kiểm tra file JSON và trùng mã
    if (empty($errors)) {
        $jsonDir = __DIR__ . '/../data';
        if (!is_dir($jsonDir)) {
            mkdir($jsonDir, 0755, true);
        }
        $jsonFile = $jsonDir . '/books.json';

        $books = [];
        if (file_exists($jsonFile)) {
            $txt = file_get_contents($jsonFile);
            $decoded = json_decode($txt, true);
            if (is_array($decoded)) $books = $decoded;
        }

        // Kiểm tra trùng mã (không phân biệt hoa thường)
        $duplicate = false;
        foreach ($books as $b) {
            if (isset($b['code']) && strcasecmp($b['code'], $code) === 0) {
                $duplicate = true;
                break;
            }
        }
        if ($duplicate) {
            $errors[] = 'Mã sách đã tồn tại. Vui lòng sử dụng mã khác.';
        } else {
            // Thêm sách mới
            $newBook = [
                'code' => $code,
                'title' => $title,
                'author' => $author,
                'year' => (int)$year,
                'category' => $category,
                'quantity' => (int)$quantity,
                'created_at' => date('Y-m-d H:i:s')
            ];
            $books[] = $newBook;
            $jsonOptions = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE;
            $jsonData = json_encode($books, $jsonOptions);
            if (file_put_contents($jsonFile, $jsonData, LOCK_EX) === false) {
                $errors[] = 'Không thể ghi file data/books.json. Kiểm tra quyền ghi của thư mục data.';
            } else {
                $_SESSION['success'] = 'Thêm sách thành công.';
                header('Location: list_books.php');
                exit;
            }
        }
    }

    // Nếu có lỗi -> lưu vào session và redirect để repopulate
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    header('Location: add_book.php');
    exit;
}

function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Thêm sách - Thư viện</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:900px; margin:2rem auto; padding:0 1rem; }
    label { display:block; margin-top:0.75rem; }
    input[type="text"], input[type="number"], select { width:100%; padding:8px; box-sizing:border-box; }
    .error { background:#ffe6e6; border:1px solid #ff8080; padding:10px; margin-bottom:1rem; }
    .buttons { margin-top:1rem; }
    table { border-collapse: collapse; width:100%; margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Thêm sách vào kho</h1>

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

  <?php if ($success): ?>
    <div class="success" style="background:#e6ffe6;border:1px solid #80ff80;padding:10px;margin-bottom:1rem;">
      <?= e($success) ?>
    </div>
  <?php endif; ?>

  <form action="add_book.php" method="post" novalidate>
    <label>
      Mã sách (ISBN / mã nội bộ) *:
      <input type="text" name="code" required value="<?= old('code') ?>">
    </label>

    <label>
      Tên sách *:
      <input type="text" name="title" required value="<?= old('title') ?>">
    </label>

    <label>
      Tác giả *:
      <input type="text" name="author" required value="<?= old('author') ?>">
    </label>

    <label>
      Năm xuất bản *:
      <input type="number" name="year" min="1900" max="<?= date('Y') ?>" required value="<?= old('year') ?>">
    </label>

    <label>
      Thể loại:
      <select name="category">
        <?php
        $cats = ['Giáo trình','Kỹ năng','Văn học','Khoa học','Khác'];
        $sel = $old['category'] ?? '';
        foreach ($cats as $c): ?>
          <option value="<?= e($c) ?>" <?= $sel === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
      </select>
    </label>

    <label>
      Số lượng *:
      <input type="number" name="quantity" min="0" required value="<?= old('quantity', '0') ?>">
    </label>

    <div class="buttons">
      <button type="submit">Thêm sách</button>
      <button type="reset">Reset</button>
      <a href="list_books.php" style="margin-left:1rem;">Xem danh sách sách</a>
    </div>
  </form>
</body>
</html>
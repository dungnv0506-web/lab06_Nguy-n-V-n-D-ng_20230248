<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: borrow_form.php');
    exit;
}

require_once __DIR__ . '/helpers_bai3.php';

// Lấy input
$member_code = trim($_POST['member_code'] ?? '');
$book_code = trim($_POST['book_code'] ?? '');
$borrow_date = trim($_POST['borrow_date'] ?? '');
$days = trim($_POST['days'] ?? '');

$errors = [];

// Validate required
if ($member_code === '') $errors[] = 'Mã thành viên (email) là bắt buộc.';
if ($book_code === '') $errors[] = 'Mã sách là bắt buộc.';
if ($borrow_date === '') $errors[] = 'Ngày mượn là bắt buộc.';
if ($days === '') $errors[] = 'Số ngày mượn là bắt buộc.';

// Validate member exists (members.csv - match email)
if ($member_code !== '' && !member_exists($member_code)) {
    $errors[] = 'Mã thành viên không tồn tại trong hệ thống (không tìm thấy email trong members.csv).';
}

// Validate borrow_date format
if ($borrow_date !== '') {
    $d = DateTime::createFromFormat('Y-m-d', $borrow_date);
    if (!$d || $d->format('Y-m-d') !== $borrow_date) $errors[] = 'Ngày mượn không hợp lệ (định dạng YYYY-MM-DD).';
}

// Validate days 1-30
if ($days !== '') {
    if (!ctype_digit($days)) $errors[] = 'Số ngày mượn phải là số nguyên.';
    else {
        $di = (int)$days;
        if ($di < 1 || $di > 30) $errors[] = 'Số ngày mượn phải nằm trong khoảng 1–30.';
    }
}

// Load books and check book existence & quantity
$books = read_books();
$bookIndex = find_book_index($books, $book_code);
if ($bookIndex === -1) {
    $errors[] = 'Mã sách không tồn tại trong kho.';
} else {
    if (isset($books[$bookIndex]['quantity']) && (int)$books[$bookIndex]['quantity'] <= 0) {
        $errors[] = 'Sách hiện không còn trong kho (quantity = 0).';
    }
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    header('Location: borrow_form.php');
    exit;
}

// Tạo phiếu mượn
$borrowId = 'BR' . time() . rand(100,999);
$borrowDateObj = new DateTime($borrow_date);
$dueDateObj = (clone $borrowDateObj)->modify('+' . (int)$days . ' days');
$due_date = $dueDateObj->format('Y-m-d');

$borrowRecord = [
    'id' => $borrowId,
    'member_code' => $member_code,
    'book_code' => $books[$bookIndex]['code'],
    'borrow_date' => $borrow_date,
    'days' => (int)$days,
    'due_date' => $due_date,
    'status' => 'Đang mượn',
    'created_at' => date('Y-m-d H:i:s')
];

// Lưu borrows.json (append) và giảm số lượng sách trong books.json (ghi lại toàn bộ)
$borrows = read_borrows();
$borrows[] = $borrowRecord;

if (!write_borrows($borrows)) {
    $errors[] = 'Không thể lưu borrows.json (kiểm tra quyền ghi).';
}

// Giảm số lượng sách
$books[$bookIndex]['quantity'] = (int)$books[$bookIndex]['quantity'] - 1;
if (!write_books($books)) {
    $errors[] = 'Không thể cập nhật books.json (kiểm tra quyền ghi).';
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    header('Location: borrow_form.php');
    exit;
}

// Hiển thị tóm tắt phiếu mượn
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Phiếu mượn - Kết quả</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style> body{font-family:Arial, sans-serif; max-width:800px;margin:2rem auto;padding:0 1rem;} table{border-collapse:collapse;width:100%} th,td{padding:8px;border:1px solid #ddd;text-align:left;} th{background:#f4f4f4;} </style>
</head>
<body>
  <h1>Phiếu mượn thành công</h1>
  <p>Phiếu mượn đã được lưu với mã: <strong><?= e($borrowId) ?></strong></p>

  <table>
    <tr><th>Mã phiếu</th><td><?= e($borrowRecord['id']) ?></td></tr>
    <tr><th>Mã thành viên</th><td><?= e($borrowRecord['member_code']) ?></td></tr>
    <tr><th>Mã sách</th><td><?= e($borrowRecord['book_code']) ?></td></tr>
    <tr><th>Ngày mượn</th><td><?= e($borrowRecord['borrow_date']) ?></td></tr>
    <tr><th>Số ngày</th><td><?= e((string)$borrowRecord['days']) ?></td></tr>
    <tr><th>Hạn trả</th><td><?= e($borrowRecord['due_date']) ?></td></tr>
    <tr><th>Trạng thái</th><td><?= e($borrowRecord['status']) ?></td></tr>
  </table>

  <p style="margin-top:1rem;"><a href="borrow_form.php">Lập phiếu khác</a> | <a href="return_form.php">Trả sách</a></p>
</body>
</html>
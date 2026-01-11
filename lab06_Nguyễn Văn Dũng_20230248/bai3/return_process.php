<?php
session_start();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: return_form.php');
    exit;
}

require_once __DIR__ . '/helpers_bai3.php';

$borrow_id = trim($_POST['borrow_id'] ?? '');
$member_code = trim($_POST['member_code'] ?? '');
$book_code = trim($_POST['book_code'] ?? '');
$return_date = trim($_POST['return_date'] ?? '');

$errors = [];

// Validate return_date
if ($return_date === '') $errors[] = 'Ngày trả là bắt buộc.';
else {
    $d = DateTime::createFromFormat('Y-m-d', $return_date);
    if (!$d || $d->format('Y-m-d') !== $return_date) $errors[] = 'Ngày trả không hợp lệ (YYYY-MM-DD).';
}

// Load borrows
$borrows = read_borrows();
$targetIndex = -1;

// If borrow_id provided, find it
if ($borrow_id !== '') {
    foreach ($borrows as $i => $b) {
        if (isset($b['id']) && $b['id'] === $borrow_id) {
            $targetIndex = $i;
            break;
        }
    }
} else {
    // find by member+book with status "Đang mượn" (lấy phiếu mới nhất nếu có nhiều)
    if ($member_code === '' || $book_code === '') {
        $errors[] = 'Nếu không có Mã phiếu, phải nhập cả Mã thành viên và Mã sách để tìm phiếu.';
    } else {
        // tìm phiếu đang mượn khớp member_code + book_code; lấy phiếu có created_at muộn nhất
        $bestIdx = -1; $bestTime = 0;
        foreach ($borrows as $i => $b) {
            if (($b['member_code'] ?? '') === $member_code && ($b['book_code'] ?? '') === $book_code && ($b['status'] ?? '') === 'Đang mượn') {
                $t = isset($b['created_at']) ? strtotime($b['created_at']) : 0;
                if ($t >= $bestTime) { $bestTime = $t; $bestIdx = $i; }
            }
        }
        if ($bestIdx === -1) $errors[] = 'Không tìm thấy phiếu đang mượn cho tổ hợp Mã thành viên + Mã sách.';
        else $targetIndex = $bestIdx;
    }
}

// Nếu không tìm phiếu
if ($targetIndex === -1 && empty($errors)) {
    $errors[] = 'Không tìm thấy phiếu mượn tương ứng.';
}

// Kiểm tra trạng thái phiếu
if ($targetIndex !== -1 && empty($errors)) {
    if (($borrows[$targetIndex]['status'] ?? '') !== 'Đang mượn') {
        $errors[] = 'Phiếu mượn đã không ở trạng thái "Đang mượn".';
    }
}

if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = $_POST;
    header('Location: return_form.php');
    exit;
}

// Cập nhật phiếu: status -> Đã trả, returned_date
$borrows[$targetIndex]['status'] = 'Đã trả';
$borrows[$targetIndex]['returned_date'] = $return_date;
$borrows[$targetIndex]['updated_at'] = date('Y-m-d H:i:s');

// Lưu borrows
if (!write_borrows($borrows)) {
    $_SESSION['errors'] = ['Không thể ghi borrows.json (kiểm tra quyền ghi).'];
    $_SESSION['old'] = $_POST;
    header('Location: return_form.php');
    exit;
}

// Tăng số lượng sách trong books.json
$books = read_books();
$bookIndex = find_book_index($books, $borrows[$targetIndex]['book_code']);
if ($bookIndex === -1) {
    // kỳ lạ: sách không tồn tại trong books.json, thông báo lỗi nhưng phiếu đã được cập nhật
    $_SESSION['errors'] = ['Phiếu đã được đánh dấu trả, nhưng không tìm thấy sách trong books.json để cập nhật quantity. Hãy kiểm tra thủ công.'];
    header('Location: return_form.php');
    exit;
} else {
    $books[$bookIndex]['quantity'] = (int)$books[$bookIndex]['quantity'] + 1;
    if (!write_books($books)) {
        $_SESSION['errors'] = ['Phiếu đã được đánh dấu trả, nhưng không thể cập nhật books.json (kiểm tra quyền ghi).'];
        header('Location: return_form.php');
        exit;
    }
}

// Hiển thị tóm tắt phiếu trả
$rec = $borrows[$targetIndex];
function e($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Trả sách - Kết quả</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style> body{font-family:Arial, sans-serif; max-width:800px;margin:2rem auto;padding:0 1rem;} table{border-collapse:collapse;width:100%} th,td{padding:8px;border:1px solid #ddd;text-align:left;} th{background:#f4f4f4;} </style>
</head>
<body>
  <h1>Trả sách thành công</h1>
  <table>
    <tr><th>Mã phiếu</th><td><?= e($rec['id']) ?></td></tr>
    <tr><th>Mã thành viên</th><td><?= e($rec['member_code']) ?></td></tr>
    <tr><th>Mã sách</th><td><?= e($rec['book_code']) ?></td></tr>
    <tr><th>Ngày mượn</th><td><?= e($rec['borrow_date']) ?></td></tr>
    <tr><th>Hạn trả</th><td><?= e($rec['due_date'] ?? '') ?></td></tr>
    <tr><th>Ngày trả</th><td><?= e($rec['returned_date']) ?></td></tr>
    <tr><th>Trạng thái</th><td><?= e($rec['status']) ?></td></tr>
  </table>

  <p style="margin-top:1rem;"><a href="return_form.php">Trả sách khác</a> | <a href="borrow_form.php">Lập phiếu mượn</a></p>
</body>
</html>
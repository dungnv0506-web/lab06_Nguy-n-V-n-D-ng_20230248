<?php
session_start();

// Nếu không phải POST, chuyển hướng về form
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: register_member.php');
    exit;
}

// Lấy dữ liệu
$fullname = trim($_POST['fullname'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$dob = trim($_POST['dob'] ?? '');
$gender = $_POST['gender'] ?? '';
$address = trim($_POST['address'] ?? '');

// Validate
$errors = [];

// Required checks
if ($fullname === '') {
    $errors[] = 'Họ tên là bắt buộc.';
}
if ($email === '') {
    $errors[] = 'Email là bắt buộc.';
}
if ($phone === '') {
    $errors[] = 'Số điện thoại là bắt buộc.';
}
if ($dob === '') {
    $errors[] = 'Ngày sinh là bắt buộc.';
}

// Email format
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Email không đúng định dạng.';
}

// Phone: chỉ gồm số và độ dài 9–11
if ($phone !== '' && !preg_match('/^\d{9,11}$/', $phone)) {
    $errors[] = 'Số điện thoại phải gồm 9–11 chữ số và không chứa ký tự khác.';
}

// Ngày sinh có thể kiểm tra định dạng Y-m-d
if ($dob !== '') {
    $d = DateTime::createFromFormat('Y-m-d', $dob);
    if (!$d || $d->format('Y-m-d') !== $dob) {
        $errors[] = 'Ngày sinh không hợp lệ.';
    }
}

// Nếu có lỗi -> lưu lỗi và dữ liệu cũ vào session, chuyển về form
if (!empty($errors)) {
    $_SESSION['errors'] = $errors;
    $_SESSION['old'] = [
        'fullname' => $fullname,
        'email' => $email,
        'phone' => $phone,
        'dob' => $dob,
        'gender' => $gender,
        'address' => $address
    ];
    header('Location: register_member.php');
    exit;
}

// Nếu hợp lệ -> lưu vào data/members.csv
// Đường dẫn file: thư mục data nằm ở cấp trên của bai1
$csvDir = __DIR__ . '/../data';
if (!is_dir($csvDir)) {
    mkdir($csvDir, 0755, true);
}
$csvFile = $csvDir . '/members.csv';

// Nếu file mới tạo, thêm header
$needHeader = !file_exists($csvFile);

// Mở file append
if (($fp = fopen($csvFile, 'a')) !== false) {
    if ($needHeader) {
        fputcsv($fp, ['fullname', 'email', 'phone', 'dob', 'gender', 'address', 'created_at']);
    }
    $createdAt = date('Y-m-d H:i:s');
    $row = [$fullname, $email, $phone, $dob, $gender, $address, $createdAt];
    fputcsv($fp, $row);
    fclose($fp);
} else {
    // Không thể ghi file
    $_SESSION['errors'] = ['Không thể lưu dữ liệu vào file. Vui lòng kiểm tra quyền ghi (write) thư mục data.'];
    $_SESSION['old'] = [
        'fullname' => $fullname,
        'email' => $email,
        'phone' => $phone,
        'dob' => $dob,
        'gender' => $gender,
        'address' => $address
    ];
    header('Location: register_member.php');
    exit;
}

// Hiển thị thông tin thành viên vừa đăng ký
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Kết quả đăng ký</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:800px; margin:2rem auto; padding:0 1rem; }
    table { border-collapse: collapse; width:100%; margin-top:1rem; }
    th, td { text-align:left; padding:8px; border:1px solid #ddd; }
    .actions { margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Đăng ký thành công</h1>
  <p>Thông tin thành viên đã được lưu.</p>

  <table>
    <tr><th>Họ tên</th><td><?= e($fullname) ?></td></tr>
    <tr><th>Email</th><td><?= e($email) ?></td></tr>
    <tr><th>Số điện thoại</th><td><?= e($phone) ?></td></tr>
    <tr><th>Ngày sinh</th><td><?= e($dob) ?></td></tr>
    <tr><th>Giới tính</th><td><?= e($gender) ?></td></tr>
    <tr><th>Địa chỉ</th><td><?= nl2br(e($address)) ?></td></tr>
    <tr><th>Thời gian đăng ký</th><td><?= e($createdAt) ?></td></tr>
  </table>

  <div class="actions">
    <a href="register_member.php">Đăng ký thêm</a>
  </div>
</body>
</html>
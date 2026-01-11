<?php
// Trang hiển thị danh sách sách
function e($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$jsonFile = __DIR__ . '/../data/books.json';
$books = [];
if (file_exists($jsonFile)) {
    $txt = file_get_contents($jsonFile);
    $decoded = json_decode($txt, true);
    if (is_array($decoded)) $books = $decoded;
}
?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Danh sách sách - Thư viện</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:1000px; margin:2rem auto; padding:0 1rem; }
    table { border-collapse: collapse; width:100%; margin-top:1rem; }
    th, td { text-align:left; padding:8px; border:1px solid #ddd; }
    th { background:#f4f4f4; }
    .actions { margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Danh sách sách</h1>

  <div class="actions">
    <a href="add_book.php">Thêm sách mới</a>
  </div>

  <?php if (empty($books)): ?>
    <p>Chưa có sách nào trong kho.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>Mã</th>
          <th>Tên</th>
          <th>Tác giả</th>
          <th>Năm</th>
          <th>Thể loại</th>
          <th>Số lượng</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($books as $b): ?>
          <tr>
            <td><?= e($b['code'] ?? '') ?></td>
            <td><?= e($b['title'] ?? '') ?></td>
            <td><?= e($b['author'] ?? '') ?></td>
            <td><?= e((string)($b['year'] ?? '')) ?></td>
            <td><?= e($b['category'] ?? '') ?></td>
            <td><?= e((string)($b['quantity'] ?? '')) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</body>
</html>
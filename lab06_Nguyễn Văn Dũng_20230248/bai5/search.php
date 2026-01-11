<?php
// Bai 5 - search.php
// Tìm kiếm / lọc sách từ data/books.json bằng GET (bookmarkable URL)

declare(strict_types=1);

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

$dataFile = __DIR__ . '/../data/books.json';
$books = [];
if (file_exists($dataFile)) {
    $txt = file_get_contents($dataFile);
    $decoded = json_decode($txt, true);
    if (is_array($decoded)) $books = $decoded;
}

// Lấy danh sách thể loại hiện có từ dữ liệu (unique)
$categories = ['Tất cả'];
foreach ($books as $b) {
    if (!empty($b['category']) && !in_array($b['category'], $categories, true)) {
        $categories[] = $b['category'];
    }
}

// Lấy tham số GET
$kw = trim((string)($_GET['kw'] ?? ''));
$category = (string)($_GET['category'] ?? 'all');
$year_from = trim((string)($_GET['year_from'] ?? ''));
$year_to = trim((string)($_GET['year_to'] ?? ''));
$price_from = trim((string)($_GET['price_from'] ?? ''));
$price_to = trim((string)($_GET['price_to'] ?? ''));

// Normalize category param: if user selects 'Tất cả' or 'all' treat as all
$categoryParam = strtolower($category);
$categoryAll = ($categoryParam === '' || $categoryParam === 'all' || $categoryParam === 'tất cả' || $categoryParam === 'tat ca');

// Convert numeric filters when valid
$yf = is_numeric($year_from) ? (int)$year_from : null;
$yt = is_numeric($year_to) ? (int)$year_to : null;
$pf = is_numeric($price_from) ? (float)$price_from : null;
$pt = is_numeric($price_to) ? (float)$price_to : null;

// Filtering
$results = array_filter($books, function($b) use ($kw, $categoryParam, $categoryAll, $yf, $yt, $pf, $pt) {
    // keyword search in code, title, author (case-insensitive)
    if ($kw !== '') {
        $k = mb_strtolower($kw);
        $hay = '';
        if (isset($b['code'])) $hay .= ' ' . $b['code'];
        if (isset($b['title'])) $hay .= ' ' . $b['title'];
        if (isset($b['author'])) $hay .= ' ' . $b['author'];
        if (mb_strpos(mb_strtolower($hay), $k) === false) return false;
    }

    // category
    if (!$categoryAll) {
        $cat = isset($b['category']) ? mb_strtolower((string)$b['category']) : '';
        if ($cat !== $categoryParam) return false;
    }

    // year range (if filter provided, book must have numeric year)
    if ($yf !== null || $yt !== null) {
        if (!isset($b['year']) || !is_numeric($b['year'])) return false;
        $year = (int)$b['year'];
        if ($yf !== null && $year < $yf) return false;
        if ($yt !== null && $year > $yt) return false;
    }

    // price range (only apply if book has numeric price)
    if ($pf !== null || $pt !== null) {
        if (!isset($b['price']) || !is_numeric($b['price'])) return false;
        $price = (float)$b['price'];
        if ($pf !== null && $price < $pf) return false;
        if ($pt !== null && $price > $pt) return false;
    }

    return true;
});

// Determine whether any book has a price field (to show price column)
$hasPrice = false;
foreach ($books as $b) {
    if (isset($b['price']) && is_numeric($b['price'])) { $hasPrice = true; break; }
}

// Helper to build query string parts for form persistence when needed
function val($key) {
    return e($_GET[$key] ?? '');
}

?>
<!doctype html>
<html lang="vi">
<head>
  <meta charset="utf-8">
  <title>Tìm kiếm sách</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <style>
    body { font-family: Arial, sans-serif; max-width:1000px; margin:2rem auto; padding:0 1rem; }
    form .row { display:flex; gap:1rem; flex-wrap:wrap; align-items:center; }
    label { display:block; margin-bottom:0.25rem; font-weight:600; }
    input[type="text"], input[type="number"], select { padding:8px; width:100%; box-sizing:border-box; }
    .col { flex:1 1 200px; min-width:160px; }
    .actions { margin-top:0.75rem; }
    table { width:100%; border-collapse:collapse; margin-top:1rem; }
    th, td { border:1px solid #ddd; padding:8px; text-align:left; }
    th { background:#f4f4f4; }
    .muted { color:#666; font-size:0.95rem; }
    .no-results { background:#fff3cd; border:1px solid #ffeeba; padding:10px; margin-top:1rem; }
  </style>
</head>
<body>
  <h1>Tìm kiếm & lọc sách</h1>

  <form method="get" action="<?php echo e($_SERVER['PHP_SELF']); ?>">
    <div class="row">
      <div class="col">
        <label for="kw">Từ khóa (mã / tên / tác giả)</label>
        <input id="kw" name="kw" type="text" value="<?php echo val('kw'); ?>" placeholder="ví dụ: PHP, Nguyễn, B001">
      </div>

      <div class="col">
        <label for="category">Thể loại</label>
        <select id="category" name="category">
          <option value="all"<?php echo ($categoryAll ? ' selected' : ''); ?>>Tất cả</option>
          <?php foreach ($categories as $c): if ($c === 'Tất cả') continue; ?>
            <option value="<?php echo e(mb_strtolower($c)); ?>"<?php echo (mb_strtolower($category) === mb_strtolower($c) ? ' selected' : ''); ?>><?php echo e($c); ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="col">
        <label>Năm xuất bản (từ - đến)</label>
        <div style="display:flex; gap:0.5rem;">
          <input name="year_from" type="number" min="0" placeholder="Từ" value="<?php echo val('year_from'); ?>">
          <input name="year_to" type="number" min="0" placeholder="Đến" value="<?php echo val('year_to'); ?>">
        </div>
      </div>

      <div class="col">
        <label>Giá (VND) (từ - đến)</label>
        <div style="display:flex; gap:0.5rem;">
          <input name="price_from" type="number" min="0" step="0.01" placeholder="Từ" value="<?php echo val('price_from'); ?>">
          <input name="price_to" type="number" min="0" step="0.01" placeholder="Đến" value="<?php echo val('price_to'); ?>">
        </div>
        <div class="muted">Lưu ý: bộ dữ liệu cần có trường "price" để lọc theo giá.</div>
      </div>
    </div>

    <div class="actions">
      <button type="submit">Search</button>
      <a href="<?php echo e($_SERVER['PHP_SELF']); ?>" style="margin-left:1rem;">Reset</a>
    </div>
  </form>

  <hr>

  <?php if ($kw === '' && ($categoryAll) && $yf === null && $yt === null && $pf === null && $pt === null): ?>
    <p class="muted">Không có bộ lọc đang áp dụng — hiển thị toàn bộ sách (<?php echo count($books); ?> mục).</p>
  <?php endif; ?>

  <?php if (count($results) === 0): ?>
    <div class="no-results">Không tìm thấy sách nào phù hợp với điều kiện tìm kiếm.</div>
  <?php else: ?>
    <p>Kết quả: <?php echo count($results); ?> bản ghi</p>
    <table>
      <thead>
        <tr>
          <th>Mã</th>
          <th>Tên</th>
          <th>Tác giả</th>
          <th>Năm</th>
          <th>Thể loại</th>
          <th>Số lượng</th>
          <?php if ($hasPrice): ?><th>Giá (VND)</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($results as $r): ?>
          <tr>
            <td><?php echo e($r['code'] ?? ''); ?></td>
            <td><?php echo e($r['title'] ?? ''); ?></td>
            <td><?php echo e($r['author'] ?? ''); ?></td>
            <td><?php echo e(isset($r['year']) ? (string)$r['year'] : ''); ?></td>
            <td><?php echo e($r['category'] ?? ''); ?></td>
            <td><?php echo e(isset($r['quantity']) ? (string)$r['quantity'] : ''); ?></td>
            <?php if ($hasPrice): ?>
              <td style="text-align:right;"><?php
                  if (isset($r['price']) && is_numeric($r['price'])) {
                      echo e(number_format((float)$r['price'], 0, ',', '.')) . ' VND';
                  } else { echo '-'; }
              ?></td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>

</body>
</html>
<?php
// Helper dùng chung cho bai3: đọc/ghi books.json và borrows.json, kiểm tra members.csv
// Trả về mảng sách, mảng borrows; sử dụng đường dẫn data ở ../data

function data_dir() {
    return __DIR__ . '/../data';
}

function books_file() {
    return data_dir() . '/books.json';
}

function borrows_file() {
    return data_dir() . '/borrows.json';
}

function members_file() {
    return data_dir() . '/members.csv';
}

// Đọc books.json, trả về mảng (mỗi phần tử là assoc array)
function read_books() {
    $f = books_file();
    if (!file_exists($f)) return [];
    $txt = file_get_contents($f);
    $arr = json_decode($txt, true);
    return is_array($arr) ? $arr : [];
}

// Ghi books.json (ghi toàn bộ mảng)
function write_books($books) {
    $f = books_file();
    if (!is_dir(dirname($f))) {
        if (!mkdir(dirname($f), 0755, true)) return false;
    }
    $json = json_encode($books, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return (file_put_contents($f, $json, LOCK_EX) !== false);
}

// Tìm index sách theo code (so sánh không phân biệt hoa thường). Trả về -1 nếu không tìm.
function find_book_index($books, $code) {
    $code_l = mb_strtolower($code);
    foreach ($books as $i => $b) {
        if (isset($b['code']) && mb_strtolower($b['code']) === $code_l) return $i;
    }
    return -1;
}

// Đọc borrows.json
function read_borrows() {
    $f = borrows_file();
    if (!file_exists($f)) return [];
    $txt = file_get_contents($f);
    $arr = json_decode($txt, true);
    return is_array($arr) ? $arr : [];
}

// Ghi borrows.json
function write_borrows($borrows) {
    $f = borrows_file();
    if (!is_dir(dirname($f))) {
        if (!mkdir(dirname($f), 0755, true)) return false;
    }
    $json = json_encode($borrows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    return (file_put_contents($f, $json, LOCK_EX) !== false);
}

// Kiểm tra thành viên tồn tại trong members.csv (so sánh email - cột 1 index 1 if header present)
function member_exists($email) {
    $f = members_file();
    if (!file_exists($f)) return false;
    if (($fp = fopen($f, 'r')) === false) return false;
    $found = false;
    // đọc dòng theo fgetcsv
    while (($row = fgetcsv($fp)) !== false) {
        // row columns: fullname,email,phone,dob,gender,address,created_at  (theo bai1)
        if (isset($row[1]) && mb_strtolower(trim($row[1])) === mb_strtolower($email)) {
            $found = true;
            break;
        }
    }
    fclose($fp);
    return $found;
}
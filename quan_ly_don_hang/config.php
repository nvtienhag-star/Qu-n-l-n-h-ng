<?php
session_start();

$DB_FILE = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'qldonhang.sqlite';

try {
    $conn = new PDO('sqlite:' . $DB_FILE, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $conn->exec('PRAGMA foreign_keys = ON');
    $conn->exec('PRAGMA busy_timeout = 5000');
} catch (PDOException $ex) {
    http_response_code(500);
    die('Khong mo duoc SQLite: ' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8') .
        '<br>Hay chay <a href="install.php">install.php</a> va kiem tra PHP co extension pdo_sqlite.');
}

$TRANG_THAI = [
    'cho_xu_ly'  => 'Chờ xử lý',
    'dang_giao'  => 'Đang giao',
    'hoan_thanh' => 'Hoàn thành',
    'da_huy'     => 'Đã hủy',
];

function q($sql, $params = []) {
    global $conn;
    $st = $conn->prepare($sql);
    $st->execute(array_values($params));
    return $st;
}
function rows($st) { return $st->fetchAll(); }
function row($st)  { return $st->fetch() ?: null; }
function val($st)  { $r = $st->fetch(PDO::FETCH_NUM); return $r ? $r[0] : null; }

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return number_format((float)$n, 0, ',', '.') . ' đ'; }

function flash($msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    if (isset($_SESSION['flash'])) { $m = $_SESSION['flash']; unset($_SESSION['flash']); return $m; }
    return null;
}

function requireAdmin() {
    if (empty($_SESSION['admin_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
        header('Location: login.php');
        exit;
    }
}

function requireCustomer() {
    if (empty($_SESSION['customer_id']) || ($_SESSION['user_role'] ?? '') !== 'khach_hang') {
        header('Location: login.php');
        exit;
    }
}

function csrfToken() {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verifyCsrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(419);
        exit('Phiên làm việc đã hết hạn. Hãy tải lại trang và thử lại.');
    }
}

function validate($d, $id = 0) {
    global $TRANG_THAI;
    $err = [];
    if ($d['ma_don'] === '') $err['ma_don'] = 'Vui lòng nhập mã đơn';
    elseif (val(q('SELECT COUNT(*) FROM don_hang WHERE ma_don = ? AND id <> ?', [$d['ma_don'], $id])) > 0)
        $err['ma_don'] = 'Mã đơn đã tồn tại';
    if ($d['ten_khach'] === '') $err['ten_khach'] = 'Vui lòng nhập tên khách hàng';
    if (!preg_match('/^0\d{9,10}$/', $d['sdt'])) $err['sdt'] = 'Số điện thoại không hợp lệ (10-11 số, bắt đầu bằng 0)';
    if ($d['dia_chi'] === '') $err['dia_chi'] = 'Vui lòng nhập địa chỉ';
    if ($d['san_pham'] === '') $err['san_pham'] = 'Vui lòng nhập sản phẩm';
    if (!ctype_digit((string)$d['so_luong']) || (int)$d['so_luong'] < 1) $err['so_luong'] = 'Số lượng phải là số nguyên >= 1';
    if (!is_numeric($d['don_gia']) || $d['don_gia'] < 0) $err['don_gia'] = 'Đơn giá không hợp lệ';
    if (!isset($TRANG_THAI[$d['trang_thai']])) $err['trang_thai'] = 'Trạng thái không hợp lệ';
    return $err;
}

function layDuLieuForm() {
    $d = [];
    foreach (['ma_don','ten_khach','sdt','dia_chi','san_pham','so_luong','don_gia','trang_thai','ghi_chu'] as $f)
        $d[$f] = trim($_POST[$f] ?? '');
    return $d;
}

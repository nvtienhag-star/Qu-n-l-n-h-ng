<?php
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ====== SỬA THÔNG TIN MYSQL CỦA BẠN Ở ĐÂY ======
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = 'admin123';      // mật khẩu root MySQL đã đặt lại
$DB_NAME = 'qldonhang';
// ================================================

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    $conn->set_charset('utf8mb4');
    $stockColumn = $conn->query("SHOW COLUMNS FROM san_pham LIKE 'so_luong_ton'");
    if (!$stockColumn->num_rows) $conn->query('ALTER TABLE san_pham ADD so_luong_ton INT NOT NULL DEFAULT 0 AFTER don_gia');
} catch (mysqli_sql_exception $ex) {
    die('Không kết nối được MySQL: ' . $ex->getMessage() .
        '<br>Nếu chưa tạo database, hãy mở <a href="install.php">install.php</a> trước.');
}

$TRANG_THAI = [
    'cho_xu_ly'  => 'Chờ xử lý',
    'dang_giao'  => 'Đang giao',
    'hoan_thanh' => 'Hoàn thành',
    'da_huy'     => 'Đã hủy',
];

// Chạy câu lệnh có tham số (prepared statement)
function q($sql, $params = []) {
    global $conn;
    $st = $conn->prepare($sql);
    if ($params) $st->bind_param(str_repeat('s', count($params)), ...$params);
    $st->execute();
    return $st;
}
function rows($st) { return $st->get_result()->fetch_all(MYSQLI_ASSOC); }
function row($st)  { return $st->get_result()->fetch_assoc(); }
function val($st)  { $r = $st->get_result()->fetch_row(); return $r ? $r[0] : null; }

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

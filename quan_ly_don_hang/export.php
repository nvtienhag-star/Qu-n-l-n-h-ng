<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(ma_don LIKE ? OR ten_khach LIKE ? OR sdt LIKE ? OR san_pham LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
}
if (isset($TRANG_THAI[$status])) {
    $where[] = 'trang_thai = ?';
    $params[] = $status;
}
$condition = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$orders = rows(q("SELECT * FROM don_hang $condition ORDER BY id DESC", $params));
$safeCell = static function ($value) {
    $value = (string)$value;
    return preg_match('/^[=+@\-\t\r]/u', $value) ? "'" . $value : $value;
};

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="don-hang-' . date('Y-m-d') . '.csv"');
$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Mã đơn', 'Khách hàng', 'Số điện thoại', 'Địa chỉ', 'Sản phẩm', 'Số lượng', 'Đơn giá', 'Thành tiền', 'Trạng thái', 'Ngày đặt', 'Ghi chú']);
foreach ($orders as $order) {
    fputcsv($output, array_map($safeCell, [
        $order['ma_don'], $order['ten_khach'], $order['sdt'], $order['dia_chi'], $order['san_pham'],
        $order['so_luong'], $order['don_gia'], $order['so_luong'] * $order['don_gia'],
        $TRANG_THAI[$order['trang_thai']] ?? $order['trang_thai'], $order['ngay_dat'], $order['ghi_chu']
    ]));
}
fclose($output);

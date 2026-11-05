<?php
require_once __DIR__ . '/config.php';
requireCustomer();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: shop.php'); exit; }
verifyCsrf();
$customerId = (int)$_SESSION['customer_id'];
$customer = row(q('SELECT id, ten_khach, sdt, dia_chi FROM khach_hang WHERE id = ?', [$customerId]));
$productId = (int)($_POST['product_id'] ?? 0); $qty = (int)($_POST['so_luong'] ?? 0); $note = trim($_POST['ghi_chu'] ?? '');
if (!$customer || $qty < 1 || $qty > 99 || strlen($note) > 2000) { flash('Thông tin đơn hàng không hợp lệ.'); header('Location: shop.php'); exit; }
$code = 'DH' . date('ymd') . strtoupper(bin2hex(random_bytes(2)));
$conn->begin_transaction();
try {
    $product = row(q('SELECT id, ten_san_pham, don_gia, so_luong_ton FROM san_pham WHERE id = ? AND dang_ban = 1 FOR UPDATE', [$productId]));
    if (!$product || (int)$product['so_luong_ton'] < $qty) {
        $conn->rollback(); flash(!$product ? 'Sản phẩm không còn khả dụng.' : 'Số lượng hàng trong kho không đủ. Vui lòng chọn ít hơn.'); header('Location: shop.php'); exit;
    }
    q('UPDATE san_pham SET so_luong_ton = so_luong_ton - ? WHERE id = ? AND so_luong_ton >= ?', [$qty,$productId,$qty]);
    q('INSERT INTO don_hang (ma_don,ten_khach,sdt,dia_chi,san_pham,so_luong,don_gia,trang_thai,ghi_chu,khach_hang_id) VALUES (?,?,?,?,?,?,?,\'cho_xu_ly\',?,?)', [$code,$customer['ten_khach'],$customer['sdt'],$customer['dia_chi'],$product['ten_san_pham'],$qty,$product['don_gia'],$note,$customerId]);
    $orderId = $conn->insert_id;
    q('INSERT INTO chi_tiet_don_hang (don_hang_id,san_pham_id,ten_san_pham,so_luong,don_gia) VALUES (?,?,?,?,?)', [$orderId,$productId,$product['ten_san_pham'],$qty,$product['don_gia']]);
    $conn->commit();
} catch (Throwable $e) { $conn->rollback(); throw $e; }
$_SESSION['order_success'] = "Đặt hàng thành công! Mã đơn của bạn: $code";
header('Location: customer-orders.php'); exit;

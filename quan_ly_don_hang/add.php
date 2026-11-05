<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$don = ['ma_don'=>'','ten_khach'=>'','sdt'=>'','dia_chi'=>'','san_pham'=>'','so_luong'=>1,'don_gia'=>0,'trang_thai'=>'cho_xu_ly','ghi_chu'=>''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $don = layDuLieuForm();
    $errors = validate($don);
    if (!$errors) {
        $conn->begin_transaction();
        try {
            $product = row(q('SELECT id,so_luong_ton FROM san_pham WHERE ten_san_pham=? AND dang_ban=1 LIMIT 1 FOR UPDATE', [$don['san_pham']]));
            if ($product && $don['trang_thai'] !== 'da_huy' && (int)$product['so_luong_ton'] < (int)$don['so_luong']) {
                $conn->rollback(); $errors['so_luong'] = 'Tồn kho sản phẩm này không đủ.';
            } else {
                if ($product && $don['trang_thai'] !== 'da_huy') q('UPDATE san_pham SET so_luong_ton=so_luong_ton-? WHERE id=?', [$don['so_luong'],$product['id']]);
                q('INSERT INTO don_hang (ma_don, ten_khach, sdt, dia_chi, san_pham, so_luong, don_gia, trang_thai, ghi_chu) VALUES (?,?,?,?,?,?,?,?,?)', array_values($don));
                if ($product) q('INSERT INTO chi_tiet_don_hang (don_hang_id,san_pham_id,ten_san_pham,so_luong,don_gia) VALUES (?,?,?,?,?)', [$conn->insert_id,$product['id'],$don['san_pham'],$don['so_luong'],$don['don_gia']]);
                $conn->commit(); flash('Thêm đơn hàng thành công!'); header('Location: orders.php'); exit;
            }
        } catch (Throwable $e) { $conn->rollback(); throw $e; }
    }
}

$tieuDe = 'Tạo đơn hàng';
$pageTitle = $tieuDe;
$pageSubtitle = 'Nhập thông tin khách hàng và sản phẩm cần giao.';
require 'header.php';
require 'form.php';
require 'footer.php';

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
        q('INSERT INTO don_hang (ma_don, ten_khach, sdt, dia_chi, san_pham, so_luong, don_gia, trang_thai, ghi_chu) VALUES (?,?,?,?,?,?,?,?,?)', array_values($don));
        flash('Thêm đơn hàng thành công!');
        header('Location: orders.php');
        exit;
    }
}

$tieuDe = 'Tạo đơn hàng';
$pageTitle = $tieuDe;
$pageSubtitle = 'Nhập thông tin khách hàng và sản phẩm cần giao.';
require 'header.php';
require 'form.php';
require 'footer.php';

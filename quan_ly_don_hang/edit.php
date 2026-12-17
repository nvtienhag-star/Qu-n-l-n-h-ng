<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$don = row(q('SELECT * FROM don_hang WHERE id = ?', [$id]));
if (!$don) { flash('Không tìm thấy đơn hàng!'); header('Location: index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $don = layDuLieuForm();
    $errors = validate($don, $id);
    if (!$errors) {
        q('UPDATE don_hang SET ma_don=?, ten_khach=?, sdt=?, dia_chi=?, san_pham=?, so_luong=?, don_gia=?, trang_thai=?, ghi_chu=? WHERE id=?',
          [...array_values($don), $id]);
        flash('Cập nhật đơn hàng thành công!');
        header('Location: orders.php');
        exit;
    }
}

$tieuDe = 'Chỉnh sửa đơn hàng';
$pageTitle = $tieuDe;
$pageSubtitle = 'Cập nhật thông tin đơn hàng ' . $don['ma_don'] . '.';
require 'header.php';
require 'form.php';
require 'footer.php';

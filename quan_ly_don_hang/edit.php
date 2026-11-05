<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$don = row(q('SELECT * FROM don_hang WHERE id = ?', [$id]));
if (!$don) { flash('Không tìm thấy đơn hàng!'); header('Location: index.php'); exit; }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $oldStatus = $don['trang_thai'];
    $don = layDuLieuForm();
    $errors = validate($don, $id);
    if (!$errors) {
        $conn->begin_transaction();
        try {
            $details = rows(q('SELECT san_pham_id,so_luong FROM chi_tiet_don_hang WHERE don_hang_id=?', [$id]));
            $inventoryError = false;
            if ($oldStatus === 'da_huy' && $don['trang_thai'] !== 'da_huy') {
                foreach ($details as $item) {
                    if (!$item['san_pham_id']) continue;
                    $product = row(q('SELECT so_luong_ton FROM san_pham WHERE id=? FOR UPDATE', [$item['san_pham_id']]));
                    if (!$product || (int)$product['so_luong_ton'] < (int)$item['so_luong']) { $inventoryError = true; break; }
                }
            }
            if ($inventoryError) {
                $conn->rollback();
                $errors['so_luong'] = 'Không thể khôi phục đơn: tồn kho hiện không đủ.';
            } else {
                foreach ($details as $item) {
                    if (!$item['san_pham_id']) continue;
                    if ($oldStatus !== 'da_huy' && $don['trang_thai'] === 'da_huy') q('UPDATE san_pham SET so_luong_ton=so_luong_ton+? WHERE id=?', [$item['so_luong'],$item['san_pham_id']]);
                    if ($oldStatus === 'da_huy' && $don['trang_thai'] !== 'da_huy') q('UPDATE san_pham SET so_luong_ton=so_luong_ton-? WHERE id=?', [$item['so_luong'],$item['san_pham_id']]);
                }
            q('UPDATE don_hang SET ma_don=?, ten_khach=?, sdt=?, dia_chi=?, san_pham=?, so_luong=?, don_gia=?, trang_thai=?, ghi_chu=? WHERE id=?',
              [...array_values($don), $id]);
            $conn->commit();
            }
        } catch (Throwable $e) { $conn->rollback(); throw $e; }
        if ($errors) { /* Keep the form open and show inventory validation. */ }
        else {
        flash('Cập nhật đơn hàng thành công!');
        header('Location: orders.php');
        exit;
        }
    }
}

$tieuDe = 'Chỉnh sửa đơn hàng';
$pageTitle = $tieuDe;
$pageSubtitle = 'Cập nhật thông tin đơn hàng ' . $don['ma_don'] . '.';
require 'header.php';
require 'form.php';
require 'footer.php';

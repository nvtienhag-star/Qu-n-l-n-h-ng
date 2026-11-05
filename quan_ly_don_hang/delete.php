<?php
require_once __DIR__ . '/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $id = (int)($_POST['id'] ?? 0);
    $conn->begin_transaction();
    try {
        $order = row(q('SELECT trang_thai FROM don_hang WHERE id=? FOR UPDATE', [$id]));
        if ($order && $order['trang_thai'] === 'cho_xu_ly') {
            foreach (rows(q('SELECT san_pham_id,so_luong FROM chi_tiet_don_hang WHERE don_hang_id=?', [$id])) as $item) {
                if ($item['san_pham_id']) q('UPDATE san_pham SET so_luong_ton=so_luong_ton+? WHERE id=?', [$item['so_luong'],$item['san_pham_id']]);
            }
        }
        q('DELETE FROM don_hang WHERE id = ?', [$id]);
        $conn->commit();
        flash('Đã xóa đơn hàng.');
    } catch (Throwable $e) { $conn->rollback(); throw $e; }
}
header('Location: orders.php');
exit;

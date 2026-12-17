<?php
require_once __DIR__ . '/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    q('DELETE FROM don_hang WHERE id = ?', [(int)($_POST['id'] ?? 0)]);
    flash('Đã xóa đơn hàng.');
}
header('Location: orders.php');
exit;

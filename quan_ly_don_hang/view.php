<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$d = row(q('SELECT * FROM don_hang WHERE id = ?', [$id]));
if (!$d) { flash('Không tìm thấy đơn hàng.'); header('Location: orders.php'); exit; }
$pageTitle = 'Chi tiết đơn hàng';
$pageSubtitle = 'Xem đầy đủ thông tin và trạng thái xử lý đơn.';

require 'header.php';
?>
<div class="detail-toolbar"><a href="orders.php" class="back-link">← Quay lại danh sách</a><div class="detail-actions"><a href="edit.php?id=<?= (int)$d['id'] ?>" class="btn btn-light">✎ Chỉnh sửa</a><form method="post" action="delete.php" onsubmit="return confirm('Xóa đơn hàng <?= e($d['ma_don']) ?>?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>"><button class="btn btn-outline-danger">Xóa đơn</button></form></div></div>
<section class="detail-layout">
    <article class="panel detail-main">
        <div class="detail-order-heading"><div><span class="eyebrow">MÃ ĐƠN HÀNG</span><h2><?= e($d['ma_don']) ?></h2><small>Đặt lúc <?= e(date('H:i · d/m/Y', strtotime($d['ngay_dat']))) ?></small></div><span class="badge <?= e($d['trang_thai']) ?> badge-large"><?= e($TRANG_THAI[$d['trang_thai']]) ?></span></div>
        <div class="detail-section"><h3>Thông tin sản phẩm</h3><div class="product-line"><span class="product-icon">▧</span><div class="product-copy"><strong><?= e($d['san_pham']) ?></strong><small><?= (int)$d['so_luong'] ?> sản phẩm × <?= money($d['don_gia']) ?></small></div><strong><?= money($d['so_luong'] * $d['don_gia']) ?></strong></div><div class="total-line"><span>Tổng thanh toán</span><strong><?= money($d['so_luong'] * $d['don_gia']) ?></strong></div></div>
        <div class="detail-section"><h3>Ghi chú đơn hàng</h3><p class="note-box"><?= $d['ghi_chu'] !== null && $d['ghi_chu'] !== '' ? nl2br(e($d['ghi_chu'])) : 'Không có ghi chú.' ?></p></div>
    </article>
    <aside class="panel customer-detail">
        <div class="panel-heading"><div><h2>Thông tin khách hàng</h2><p>Chi tiết người nhận hàng</p></div></div>
        <div class="customer-profile"><span class="customer-avatar customer-avatar-large"><?= e(preg_match('/^./u', $d['ten_khach'], $initial) ? $initial[0] : '?') ?></span><strong><?= e($d['ten_khach']) ?></strong></div>
        <div class="contact-row"><span class="contact-icon">☎</span><div><small>Số điện thoại</small><a href="tel:<?= e($d['sdt']) ?>"><?= e($d['sdt']) ?></a></div></div>
        <div class="contact-row"><span class="contact-icon">⌖</span><div><small>Địa chỉ giao hàng</small><strong><?= e($d['dia_chi']) ?></strong></div></div>
    </aside>
</section>
<?php require 'footer.php'; ?>

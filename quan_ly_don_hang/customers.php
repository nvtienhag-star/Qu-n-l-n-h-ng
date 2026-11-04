<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Khách hàng';
$pageSubtitle = 'Danh sách khách đã đặt hàng và tổng giá trị mua hàng.';
$search = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE ten_khach LIKE ? OR sdt LIKE ?';
    $params = ["%$search%", "%$search%"];
}
$customerCount = (int)val(q("SELECT COUNT(*) FROM (SELECT sdt, ten_khach FROM don_hang $where GROUP BY sdt, ten_khach) AS customer_list", $params));
$pages = max(1, (int)ceil($customerCount / $limit));
$page = min($page, $pages);
$offset = ($page - 1) * $limit;
$customers = rows(q("SELECT ten_khach, sdt, COUNT(*) AS so_don,
    COALESCE(SUM(CASE WHEN trang_thai <> 'da_huy' THEN so_luong * don_gia ELSE 0 END), 0) AS da_mua,
    MAX(ngay_dat) AS don_gan_nhat
    FROM don_hang $where GROUP BY ten_khach, sdt ORDER BY don_gan_nhat DESC LIMIT $limit OFFSET $offset", $params));
$customerStats = row(q("SELECT COUNT(DISTINCT sdt) AS tong,
    COALESCE(SUM(CASE WHEN trang_thai <> 'da_huy' THEN so_luong * don_gia ELSE 0 END), 0) AS doanhthu
    FROM don_hang"));

require 'header.php';
?>
<section class="mini-stats">
    <div class="mini-stat"><span class="mini-stat-icon blue-icon">♙</span><div><small>Tổng khách hàng</small><strong><?= (int)$customerStats['tong'] ?></strong></div></div>
    <div class="mini-stat"><span class="mini-stat-icon green-icon">₫</span><div><small>Doanh thu từ khách hàng</small><strong><?= money($customerStats['doanhthu']) ?></strong></div></div>
</section>
<section class="panel orders-panel">
    <form method="get" class="toolbar-filter customer-filter">
        <label class="search-box"><span>⌕</span><input type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm theo tên hoặc số điện thoại..."></label>
        <button class="btn btn-primary" type="submit">Tìm khách hàng</button>
        <?php if ($search !== ''): ?><a href="customers.php" class="btn btn-light">Xóa lọc</a><?php endif; ?>
    </form>
    <div class="table-meta"><span><strong><?= $customerCount ?></strong> khách hàng</span></div>
    <div class="table-scroll"><table class="data-table">
        <thead><tr><th>Khách hàng</th><th>Số điện thoại</th><th>Số đơn hàng</th><th>Tổng đã mua</th><th>Đơn gần nhất</th></tr></thead>
        <tbody>
        <?php if (!$customers): ?><tr><td colspan="5" class="empty-state">Chưa có khách hàng phù hợp.</td></tr><?php endif; ?>
        <?php foreach ($customers as $customer): preg_match('/^./u', $customer['ten_khach'], $initial); ?>
            <tr><td><span class="customer-avatar"><?= e($initial[0] ?? '?') ?></span><strong><?= e($customer['ten_khach']) ?></strong></td><td><?= e($customer['sdt']) ?></td><td><span class="order-count-pill"><?= (int)$customer['so_don'] ?> đơn</span></td><td><strong><?= money($customer['da_mua']) ?></strong></td><td><?= e(date('d/m/Y', strtotime($customer['don_gan_nhat']))) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php if ($pages > 1): ?><nav class="pager" aria-label="Phân trang khách hàng">
    <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?><a href="?<?= http_build_query(['q' => $search, 'page' => $p]) ?>" class="<?= $p === $page ? 'on' : '' ?>"><?= $p ?></a><?php endfor; ?>
</nav><?php endif; ?>
<?php require 'footer.php'; ?>

<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$pageTitle = 'Báo cáo';
$pageSubtitle = 'Theo dõi doanh thu, đơn hàng và sản phẩm nổi bật.';
$monthRows = rows(q("SELECT DATE_FORMAT(ngay_dat, '%Y-%m') AS thang,
    COUNT(*) AS so_don,
    COALESCE(SUM(CASE WHEN trang_thai <> 'da_huy' THEN so_luong * don_gia ELSE 0 END), 0) AS doanhthu,
    COALESCE(SUM(trang_thai = 'hoan_thanh'), 0) AS hoan_thanh,
    COALESCE(SUM(trang_thai = 'da_huy'), 0) AS da_huy
    FROM don_hang
    WHERE ngay_dat >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL 5 MONTH), '%Y-%m-01')
    GROUP BY DATE_FORMAT(ngay_dat, '%Y-%m') ORDER BY thang DESC"));
$monthsByKey = [];
foreach ($monthRows as $monthRow) $monthsByKey[$monthRow['thang']] = $monthRow;
$months = [];
for ($i = 0; $i < 6; $i++) {
    $monthKey = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
    $months[] = $monthsByKey[$monthKey] ?? ['thang' => $monthKey, 'so_don' => 0, 'doanhthu' => 0, 'hoan_thanh' => 0, 'da_huy' => 0];
}
$maxMonthRevenue = max(array_map(static fn($m) => (float)$m['doanhthu'], $months)) ?: 0;
$products = rows(q("SELECT san_pham, SUM(so_luong) AS da_ban,
    COUNT(*) AS so_don,
    COALESCE(SUM(so_luong * don_gia), 0) AS doanhthu
    FROM don_hang WHERE trang_thai <> 'da_huy'
    GROUP BY san_pham ORDER BY doanhthu DESC LIMIT 5"));
$summary = row(q("SELECT COUNT(*) AS tong_don,
    COALESCE(SUM(CASE WHEN trang_thai <> 'da_huy' THEN so_luong * don_gia ELSE 0 END), 0) AS doanhthu,
    COALESCE(SUM(trang_thai = 'hoan_thanh'), 0) AS hoan_thanh,
    COALESCE(SUM(trang_thai = 'da_huy'), 0) AS da_huy
    FROM don_hang WHERE ngay_dat >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"));

require 'header.php';
?>
<section class="report-kpis">
    <article class="report-kpi"><span>Doanh thu tháng này</span><strong><?= money($summary['doanhthu']) ?></strong><small>Tính từ đầu tháng đến hiện tại</small></article>
    <article class="report-kpi"><span>Đơn hàng tháng này</span><strong><?= (int)$summary['tong_don'] ?></strong><small><?= (int)$summary['hoan_thanh'] ?> hoàn thành · <?= (int)$summary['da_huy'] ?> đã hủy</small></article>
</section>
<section class="panel report-panel">
    <div class="panel-heading"><div><h2>Doanh thu theo tháng</h2><p>Thống kê 6 tháng gần nhất</p></div></div>
    <div class="table-scroll"><table class="data-table report-table">
        <thead><tr><th>Tháng</th><th>Doanh thu</th><th>Đơn hàng</th><th>Hoàn thành</th><th>Đã hủy</th><th>So sánh doanh thu</th></tr></thead>
        <tbody>
        <?php foreach ($months as $month): $monthPercent = $maxMonthRevenue > 0 ? round((float)$month['doanhthu'] / $maxMonthRevenue * 100) : 0; ?>
            <tr><td><strong><?= e(date('m/Y', strtotime($month['thang'] . '-01'))) ?></strong></td><td><strong><?= money($month['doanhthu']) ?></strong></td><td><?= (int)$month['so_don'] ?></td><td><?= (int)$month['hoan_thanh'] ?></td><td><?= (int)$month['da_huy'] ?></td><td><div class="report-bar"><i style="width:<?= $monthPercent ?>%"></i></div></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<section class="panel report-panel">
    <div class="panel-heading"><div><h2>Sản phẩm nổi bật</h2><p>Xếp theo doanh thu, không tính đơn đã hủy</p></div></div>
    <div class="table-scroll"><table class="data-table">
        <thead><tr><th>#</th><th>Sản phẩm</th><th>Đã bán</th><th>Số đơn</th><th>Doanh thu</th></tr></thead>
        <tbody>
        <?php if (!$products): ?><tr><td colspan="5" class="empty-state">Chưa có dữ liệu sản phẩm.</td></tr><?php endif; ?>
        <?php foreach ($products as $i => $product): ?><tr><td><span class="rank-number"><?= $i + 1 ?></span></td><td><strong><?= e($product['san_pham']) ?></strong></td><td><?= (int)$product['da_ban'] ?></td><td><?= (int)$product['so_don'] ?></td><td><strong><?= money($product['doanhthu']) ?></strong></td></tr><?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require 'footer.php'; ?>

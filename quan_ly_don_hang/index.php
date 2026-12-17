<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$pageTitle = 'Tổng quan';
$pageSubtitle = 'Xin chào! Đây là tình hình đơn hàng của cửa hàng hôm nay.';
$tk = row(q("SELECT COUNT(*) AS tong,
    COALESCE(SUM(CASE WHEN trang_thai <> 'da_huy' THEN so_luong * don_gia ELSE 0 END), 0) AS doanhthu,
    COALESCE(SUM(trang_thai = 'cho_xu_ly'), 0) AS cho,
    COALESCE(SUM(trang_thai = 'dang_giao'), 0) AS dang_giao,
    COALESCE(SUM(trang_thai = 'hoan_thanh'), 0) AS hoan_thanh,
    COALESCE(SUM(date(ngay_dat) = date('now','localtime')), 0) AS hom_nay
    FROM don_hang"));
$recentOrders = rows(q('SELECT * FROM don_hang ORDER BY id DESC LIMIT 6'));

$weeklyRows = rows(q("SELECT DATE(ngay_dat) AS ngay,
    COALESCE(SUM(CASE WHEN trang_thai <> 'da_huy' THEN so_luong * don_gia ELSE 0 END), 0) AS doanhthu
    FROM don_hang WHERE date(ngay_dat) >= date('now','localtime','-6 days')
    GROUP BY DATE(ngay_dat)"));
$revenueByDay = [];
foreach ($weeklyRows as $dayRow) $revenueByDay[$dayRow['ngay']] = (float)$dayRow['doanhthu'];
$chartDays = [];
$maxRevenue = 0;
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $value = $revenueByDay[$date] ?? 0;
    $chartDays[] = ['date' => $date, 'value' => $value, 'weekday' => ['CN', 'T2', 'T3', 'T4', 'T5', 'T6', 'T7'][(int)date('w', strtotime($date))]];
    $maxRevenue = max($maxRevenue, $value);
}

require 'header.php';
?>
<section class="sales-slider panel" aria-label="Gợi ý bán hàng">
    <div class="sales-slide active"><div class="sales-slide-copy"><span class="sales-eyebrow">ORDERLY · GỢI Ý HÔM NAY</span><blockquote>“Mỗi đơn hàng được chăm chút là một lý do để khách quay lại.”</blockquote><p>Trải nghiệm tốt bắt đầu từ những chi tiết nhỏ.</p></div><div class="sales-art sales-art-one" aria-hidden="true"><span class="art-spark">✦</span><span class="art-box">O</span><span class="art-ring"></span></div></div>
    <div class="sales-slide"><div class="sales-slide-copy"><span class="sales-eyebrow">ORDERLY · TRẢI NGHIỆM KHÁCH HÀNG</span><blockquote>“Bán hàng bắt đầu từ lời hứa, giữ khách bằng trải nghiệm.”</blockquote><p>Phản hồi nhanh, thông tin rõ ràng, giao hàng đúng hẹn.</p></div><div class="sales-art sales-art-two" aria-hidden="true"><span class="art-spark">✳</span><span class="art-chat">Xin chào!<br><b>Cảm ơn bạn.</b></span><span class="art-ring"></span></div></div>
    <div class="sales-slide"><div class="sales-slide-copy"><span class="sales-eyebrow">ORDERLY · VẬN HÀNH HIỆU QUẢ</span><blockquote>“Hàng sẵn trong kho, đơn đi đúng lúc, khách vui nhận hàng.”</blockquote><p>Cập nhật tồn kho để luôn chủ động trong từng đơn bán.</p></div><div class="sales-art sales-art-three" aria-hidden="true"><span class="art-spark">↗</span><span class="art-bars"><i></i><i></i><i></i><i></i></span><span class="art-ring"></span></div></div>
    <div class="sales-slider-controls"><span id="salesSlideLabel">01 / 03</span><button type="button" id="salesPrev" aria-label="Slide trước">‹</button><button type="button" id="salesNext" aria-label="Slide tiếp">›</button></div>
</section>

<section class="stats-grid">
    <article class="metric-card metric-blue"><div class="metric-top"><span class="metric-icon">▤</span><span class="metric-caption">Tất cả đơn hàng</span></div><strong><?= (int)$tk['tong'] ?></strong><small><?= (int)$tk['hom_nay'] ?> đơn được tạo hôm nay</small></article>
    <article class="metric-card metric-amber"><div class="metric-top"><span class="metric-icon">◷</span><span class="metric-caption">Chờ xử lý</span></div><strong><?= (int)$tk['cho'] ?></strong><a href="orders.php?status=cho_xu_ly">Cần được xác nhận <span>→</span></a></article>
    <article class="metric-card metric-violet"><div class="metric-top"><span class="metric-icon">➜</span><span class="metric-caption">Đang giao</span></div><strong><?= (int)$tk['dang_giao'] ?></strong><a href="orders.php?status=dang_giao">Theo dõi vận chuyển <span>→</span></a></article>
    <article class="metric-card metric-green"><div class="metric-top"><span class="metric-icon">₫</span><span class="metric-caption">Doanh thu tạm tính</span></div><strong class="metric-money"><?= money($tk['doanhthu']) ?></strong><small>Không tính đơn đã hủy</small></article>
</section>

<section class="dashboard-grid">
    <article class="panel revenue-panel">
        <div class="panel-heading"><div><h2>Doanh thu 7 ngày</h2><p>Giá trị đơn hàng, không bao gồm đơn đã hủy</p></div><span class="panel-chip">7 ngày gần nhất</span></div>
        <div class="chart-summary"><strong><?= money(array_sum(array_column($chartDays, 'value'))) ?></strong><span>Tổng doanh thu trong tuần</span></div>
        <div class="bar-chart" role="img" aria-label="Biểu đồ doanh thu trong 7 ngày gần nhất">
            <?php foreach ($chartDays as $day): $height = $maxRevenue > 0 ? max(5, (int)round($day['value'] / $maxRevenue * 100)) : 5; ?>
                <div class="bar-column" title="<?= e(date('d/m', strtotime($day['date']))) ?> · <?= e(money($day['value'])) ?>">
                    <span class="bar-value"><?= $day['value'] > 0 ? e(money($day['value'])) : '' ?></span>
                    <div class="bar-track"><div class="bar-fill <?= $day['date'] === date('Y-m-d') ? 'today' : '' ?>" style="height:<?= $height ?>%"></div></div>
                    <span class="bar-label"><?= e($day['weekday']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </article>

    <article class="panel status-panel">
        <div class="panel-heading"><div><h2>Tình trạng đơn hàng</h2><p>Tổng quan theo trạng thái</p></div><span class="status-total"><?= (int)$tk['tong'] ?></span></div>
        <?php foreach ($TRANG_THAI as $key => $label): $count = $statusCounts[$key] ?? 0; $percent = (int)$tk['tong'] > 0 ? round($count / (int)$tk['tong'] * 100) : 0; ?>
            <a href="orders.php?status=<?= e($key) ?>" class="status-summary-row">
                <span class="status-summary-label"><i class="status-dot <?= e($key) ?>"></i><?= e($label) ?></span><strong><?= $count ?></strong>
                <span class="progress-track"><i class="progress-fill <?= e($key) ?>" style="width:<?= $percent ?>%"></i></span>
            </a>
        <?php endforeach; ?>
    </article>
</section>

<section class="panel recent-panel">
    <div class="panel-heading"><div><h2>Đơn hàng mới nhất</h2><p>Các đơn vừa được tạo gần đây</p></div><a href="orders.php" class="btn btn-light">Quản lý đơn hàng <span>→</span></a></div>
    <div class="table-scroll"><table class="data-table">
        <thead><tr><th>Mã đơn hàng</th><th>Khách hàng</th><th>Sản phẩm</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php if (!$recentOrders): ?><tr><td colspan="7" class="empty-state">Chưa có đơn hàng. <a href="add.php">Tạo đơn đầu tiên →</a></td></tr><?php endif; ?>
        <?php foreach ($recentOrders as $order): ?>
            <tr>
                <td><a class="order-code" href="view.php?id=<?= (int)$order['id'] ?>"><?= e($order['ma_don']) ?></a></td>
                <td><strong><?= e($order['ten_khach']) ?></strong><small class="table-subtext"><?= e($order['sdt']) ?></small></td>
                <td><?= e($order['san_pham']) ?><small class="table-subtext">Số lượng: <?= (int)$order['so_luong'] ?></small></td>
                <td><?= e(date('d/m/Y', strtotime($order['ngay_dat']))) ?></td>
                <td><strong><?= money($order['so_luong'] * $order['don_gia']) ?></strong></td>
                <td><span class="badge <?= e($order['trang_thai']) ?>"><?= e($TRANG_THAI[$order['trang_thai']]) ?></span></td>
                <td><a class="icon-action" href="view.php?id=<?= (int)$order['id'] ?>" aria-label="Xem đơn hàng">→</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<script>
(()=>{const slides=[...document.querySelectorAll('.sales-slide')];if(!slides.length)return;let current=0;const label=document.getElementById('salesSlideLabel');function show(n){current=(n+slides.length)%slides.length;slides.forEach((s,i)=>s.classList.toggle('active',i===current));label.textContent=String(current+1).padStart(2,'0')+' / '+String(slides.length).padStart(2,'0')}document.getElementById('salesPrev').addEventListener('click',()=>show(current-1));document.getElementById('salesNext').addEventListener('click',()=>show(current+1));let timer=setInterval(()=>show(current+1),6500);document.querySelector('.sales-slider').addEventListener('mouseenter',()=>clearInterval(timer));document.querySelector('.sales-slider').addEventListener('mouseleave',()=>timer=setInterval(()=>show(current+1),6500))})();
</script>
<?php require 'footer.php'; ?>

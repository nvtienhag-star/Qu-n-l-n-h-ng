<?php
require_once __DIR__ . '/config.php';
requireAdmin();

$pageTitle = 'Đơn hàng';
$pageSubtitle = 'Tìm kiếm, theo dõi và cập nhật toàn bộ đơn hàng.';
$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 10;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = '(ma_don LIKE ? OR ten_khach LIKE ? OR sdt LIKE ? OR san_pham LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
}
if (isset($TRANG_THAI[$status])) {
    $where[] = 'trang_thai = ?';
    $params[] = $status;
} else {
    $status = '';
}
$condition = $where ? 'WHERE ' . implode(' AND ', $where) : '';
$total = (int)val(q("SELECT COUNT(*) FROM don_hang $condition", $params));
$pages = max(1, (int)ceil($total / $limit));
$page = min($page, $pages);
$offset = ($page - 1) * $limit;
$orders = rows(q("SELECT * FROM don_hang $condition ORDER BY id DESC LIMIT $limit OFFSET $offset", $params));
$queryString = http_build_query(array_filter(['q' => $search, 'status' => $status], static fn($value) => $value !== ''));

require 'header.php';
?>
<section class="panel orders-panel">
    <form method="get" class="toolbar-filter">
        <label class="search-box"><span>⌕</span><input id="orderSearch" type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm mã đơn, khách hàng, SĐT..."></label>
        <select id="orderStatus" name="status" aria-label="Lọc theo trạng thái">
            <option value="">Tất cả trạng thái</option>
            <?php foreach ($TRANG_THAI as $key => $label): ?><option value="<?= e($key) ?>" <?= $status === $key ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-primary" type="submit">Lọc đơn hàng</button>
        <?php if ($search !== '' || $status !== ''): ?><a href="orders.php" class="btn btn-light">Xóa lọc</a><?php endif; ?>
        <a href="export.php?<?= e($queryString) ?>" class="btn btn-light export-btn">↓ Xuất CSV</a>
    </form>

    <div class="table-meta"><span>Hiển thị <strong><?= $total ? $offset + 1 : 0 ?>–<?= min($offset + $limit, $total) ?></strong> trong <strong><?= $total ?></strong> đơn hàng</span><a href="add.php" class="btn btn-primary btn-compact">+ Tạo đơn mới</a></div>
    <div class="table-scroll"><table class="data-table orders-table">
        <thead><tr><th>Mã đơn hàng</th><th>Khách hàng</th><th>Sản phẩm</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody id="ordersBody">
        <?php if (!$orders): ?><tr><td colspan="7" class="empty-state">Không tìm thấy đơn hàng phù hợp.</td></tr><?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><a class="order-code" href="view.php?id=<?= (int)$order['id'] ?>"><?= e($order['ma_don']) ?></a></td>
                <td><strong><?= e($order['ten_khach']) ?></strong><small class="table-subtext"><?= e($order['sdt']) ?></small></td>
                <td><?= e($order['san_pham']) ?><small class="table-subtext">SL: <?= (int)$order['so_luong'] ?></small></td>
                <td><?= e(date('d/m/Y', strtotime($order['ngay_dat']))) ?><small class="table-subtext"><?= e(date('H:i', strtotime($order['ngay_dat']))) ?></small></td>
                <td><strong><?= money($order['so_luong'] * $order['don_gia']) ?></strong></td>
                <td><span class="badge <?= e($order['trang_thai']) ?>"><?= e($TRANG_THAI[$order['trang_thai']]) ?></span></td>
                <td><div class="row-actions"><a class="icon-action" href="view.php?id=<?= (int)$order['id'] ?>" title="Chi tiết">↗</a><a class="icon-action" href="edit.php?id=<?= (int)$order['id'] ?>" title="Chỉnh sửa">✎</a>
                    <form method="post" action="delete.php" onsubmit="return confirm('Xóa đơn hàng <?= e($order['ma_don']) ?>?')"><input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$order['id'] ?>"><button class="icon-action danger-action" title="Xóa" aria-label="Xóa đơn hàng">×</button></form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php if ($pages > 1): ?><nav class="pager" aria-label="Phân trang">
    <?php if ($page > 1): ?><a href="?<?= e($queryString) ?>&page=<?= $page - 1 ?>" aria-label="Trang trước">‹</a><?php endif; ?>
    <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?><a href="?<?= e($queryString) ?>&page=<?= $p ?>" class="<?= $p === $page ? 'on' : '' ?>"><?= $p ?></a><?php endfor; ?>
    <?php if ($page < $pages): ?><a href="?<?= e($queryString) ?>&page=<?= $page + 1 ?>" aria-label="Trang sau">›</a><?php endif; ?>
</nav><?php endif; ?>

<script>
(() => {
 const input=document.getElementById('orderSearch'), status=document.getElementById('orderStatus'), body=document.getElementById('ordersBody'); if(!input||!body)return; let timer;
 async function search(){const params=new URLSearchParams({q:input.value,status:status.value});const response=await fetch('ajax.php?type=orders&'+params);if(!response.ok)return;const data=await response.json();body.replaceChildren();if(!data.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=7;td.className='empty-state';td.textContent='Không tìm thấy đơn hàng phù hợp.';tr.append(td);body.append(tr);return;}const labels=<?= json_encode($TRANG_THAI, JSON_UNESCAPED_UNICODE) ?>;for(const o of data){const tr=document.createElement('tr');for(const value of [o.ma_don,o.ten_khach+' · '+o.sdt,o.san_pham+' · SL: '+o.so_luong,new Date(o.ngay_dat).toLocaleDateString('vi-VN'),new Intl.NumberFormat('vi-VN').format(o.so_luong*o.don_gia)+' ₫']){const td=document.createElement('td');td.textContent=String(value??'');tr.append(td);}const td=document.createElement('td'),badge=document.createElement('span');badge.className='badge '+o.trang_thai;badge.textContent=labels[o.trang_thai]||o.trang_thai;td.append(badge);tr.append(td);const action=document.createElement('td'),link=document.createElement('a');link.className='icon-action';link.href='view.php?id='+encodeURIComponent(o.id);link.textContent='→';action.append(link);tr.append(action);body.append(tr);}}
 input.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(search,250)});status.addEventListener('change',search);
})();
</script>
<?php require 'footer.php'; ?>

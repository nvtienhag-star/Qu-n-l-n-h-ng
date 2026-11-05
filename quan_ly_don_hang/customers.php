<?php
require_once __DIR__ . '/config.php';
requireAdmin();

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
        <label class="search-box"><span>⌕</span><input id="customerSearch" type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm theo tên hoặc số điện thoại..."></label>
        <button class="btn btn-primary" type="submit">Tìm khách hàng</button>
        <?php if ($search !== ''): ?><a href="customers.php" class="btn btn-light">Xóa lọc</a><?php endif; ?>
    </form>
    <div class="table-meta"><span id="customerCount"><strong><?= $customerCount ?></strong> khách hàng</span><small id="customerSearchNote"></small></div>
    <div class="table-scroll"><table class="data-table">
        <thead><tr><th>Khách hàng</th><th>Số điện thoại</th><th>Số đơn hàng</th><th>Tổng đã mua</th><th>Đơn gần nhất</th></tr></thead>
        <tbody id="customerRows">
        <?php if (!$customers): ?><tr><td colspan="5" class="empty-state">Chưa có khách hàng phù hợp.</td></tr><?php endif; ?>
        <?php foreach ($customers as $customer): preg_match('/^./u', $customer['ten_khach'], $initial); ?>
            <tr><td><span class="customer-avatar"><?= e($initial[0] ?? '?') ?></span><strong><?= e($customer['ten_khach']) ?></strong></td><td><?= e($customer['sdt']) ?></td><td><span class="order-count-pill"><?= (int)$customer['so_don'] ?> đơn</span></td><td><strong><?= money($customer['da_mua']) ?></strong></td><td><?= e(date('d/m/Y', strtotime($customer['don_gan_nhat']))) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php if ($pages > 1): ?><nav class="pager" id="customerPager" aria-label="Phân trang khách hàng">
    <?php for ($p = max(1, $page - 2); $p <= min($pages, $page + 2); $p++): ?><a href="?<?= http_build_query(['q' => $search, 'page' => $p]) ?>" class="<?= $p === $page ? 'on' : '' ?>"><?= $p ?></a><?php endfor; ?>
</nav><?php endif; ?>
<script>
(()=>{const input=document.getElementById('customerSearch'),form=input?.closest('form'),body=document.getElementById('customerRows'),count=document.getElementById('customerCount'),note=document.getElementById('customerSearchNote'),pager=document.getElementById('customerPager');if(!input||!body)return;let timer=0,controller;
function makeCell(row,text){const td=document.createElement('td');td.textContent=text;row.append(td);return td}
function render(customers,total){body.replaceChildren();count.textContent=total+' khách hàng';note.textContent=total>50?' · Đang hiển thị 50 kết quả đầu':'';if(pager)pager.hidden=true;if(!customers.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=5;td.className='empty-state';td.textContent='Chưa có khách hàng phù hợp.';tr.append(td);body.append(tr);return}for(const c of customers){const tr=document.createElement('tr'),name=makeCell(tr,'');const avatar=document.createElement('span');avatar.className='customer-avatar';avatar.textContent=Array.from(c.ten_khach||'?')[0]||'?';name.append(avatar);const strong=document.createElement('strong');strong.textContent=c.ten_khach;name.append(strong);makeCell(tr,c.sdt);const orders=makeCell(tr,'');const pill=document.createElement('span');pill.className='order-count-pill';pill.textContent=c.so_don+' đơn';orders.append(pill);const amount=makeCell(tr,'');const amountStrong=document.createElement('strong');amountStrong.textContent=new Intl.NumberFormat('vi-VN').format(Number(c.da_mua))+' đ';amount.append(amountStrong);const dt=new Date(String(c.don_gan_nhat).replace(' ','T'));makeCell(tr,Number.isNaN(dt.getTime())?'—':dt.toLocaleDateString('vi-VN'));body.append(tr)}}
async function search(){const term=input.value.trim();if(!term){location.href='customers.php';return}controller?.abort();controller=new AbortController();try{const response=await fetch('ajax.php?type=customers&q='+encodeURIComponent(term),{signal:controller.signal});const data=await response.json();if(!response.ok)throw new Error(data.error||'Không thể tìm khách hàng.');render(data.customers,data.total)}catch(error){if(error.name!=='AbortError')note.textContent=error.message}}
input.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(search,220)});form.addEventListener('submit',event=>{event.preventDefault();clearTimeout(timer);search()});if(input.value.trim())search()})();
</script>
<?php require 'footer.php'; ?>

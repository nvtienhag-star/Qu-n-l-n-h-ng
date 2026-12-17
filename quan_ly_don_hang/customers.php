<?php
require_once __DIR__ . '/config.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf(); $action = $_POST['action'] ?? ''; $redirect = 'customers.php?tab=accounts';
    if ($action === 'create_account') {
        $customerId=(int)($_POST['customer_id']??0); $username=trim($_POST['username']??''); $password=(string)($_POST['password']??'');
        $profile=row(q('SELECT id,ten_khach FROM khach_hang WHERE id=?',[$customerId]));
        if (!$profile || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/',$username) || strlen($password)<8) flash('Chọn hồ sơ khách hợp lệ, tên đăng nhập 3–50 ký tự và mật khẩu tối thiểu 8 ký tự.');
        elseif ((int)val(q('SELECT COUNT(*) FROM nguoi_dung WHERE ten_dang_nhap=?',[$username]))>0) flash('Tên đăng nhập đã được sử dụng.');
        elseif ((int)val(q("SELECT COUNT(*) FROM nguoi_dung WHERE khach_hang_id=? AND vai_tro='khach_hang'",[$customerId]))>0) flash('Hồ sơ này đã có tài khoản đăng nhập.');
        else { q("INSERT INTO nguoi_dung (ten_dang_nhap,mat_khau,ten_hien_thi,vai_tro,khach_hang_id) VALUES (?,?,?,'khach_hang',?)",[$username,password_hash($password,PASSWORD_DEFAULT),$profile['ten_khach'],$customerId]); flash('Đã tạo tài khoản khách hàng.'); }
    } elseif ($action === 'update_username') {
        $id=(int)($_POST['account_id']??0); $username=trim($_POST['username']??''); $account=row(q("SELECT id FROM nguoi_dung WHERE id=? AND vai_tro='khach_hang'",[$id]));
        if (!$account || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/',$username)) flash('Tên đăng nhập không hợp lệ.');
        elseif ((int)val(q('SELECT COUNT(*) FROM nguoi_dung WHERE ten_dang_nhap=? AND id<>?',[$username,$id]))>0) flash('Tên đăng nhập đã được sử dụng.');
        else { q('UPDATE nguoi_dung SET ten_dang_nhap=? WHERE id=?',[$username,$id]); flash('Đã cập nhật tên đăng nhập.'); }
    } elseif ($action === 'reset_password') {
        $id=(int)($_POST['account_id']??0); $password=(string)($_POST['password']??'');
        if ((int)val(q("SELECT COUNT(*) FROM nguoi_dung WHERE id=? AND vai_tro='khach_hang'",[$id]))<1 || strlen($password)<8) flash('Mật khẩu mới phải có ít nhất 8 ký tự.');
        else { q("UPDATE nguoi_dung SET mat_khau=? WHERE id=? AND vai_tro='khach_hang'",[password_hash($password,PASSWORD_DEFAULT),$id]); flash('Đã đặt lại mật khẩu khách hàng.'); }
    } elseif ($action === 'delete_account') {
        $id=(int)($_POST['account_id']??0); q("DELETE FROM nguoi_dung WHERE id=? AND vai_tro='khach_hang'",[$id]); flash('Đã xóa tài khoản đăng nhập. Hồ sơ và đơn hàng của khách vẫn được giữ.');
    }
    header('Location: '.$redirect); exit;
}

$pageTitle = 'Khách hàng';
$pageSubtitle = 'Danh sách khách đã đặt hàng và tổng giá trị mua hàng.';
$tab = ($_GET['tab'] ?? '') === 'accounts' ? 'accounts' : 'customers';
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
$customerAccounts = rows(q("SELECT u.id,u.ten_dang_nhap,u.ten_hien_thi,u.ngay_tao,k.ten_khach,k.sdt FROM nguoi_dung u LEFT JOIN khach_hang k ON k.id=u.khach_hang_id WHERE u.vai_tro='khach_hang' ORDER BY u.id DESC"));
$availableProfiles = rows(q("SELECT k.id,k.ten_khach,k.sdt FROM khach_hang k WHERE NOT EXISTS (SELECT 1 FROM nguoi_dung u WHERE u.khach_hang_id=k.id AND u.vai_tro='khach_hang') ORDER BY k.ten_khach"));

require 'header.php';
?>
<section class="mini-stats">
    <div class="mini-stat"><span class="mini-stat-icon blue-icon">♙</span><div><small>Tổng khách hàng</small><strong><?= (int)$customerStats['tong'] ?></strong></div></div>
    <div class="mini-stat"><span class="mini-stat-icon green-icon">₫</span><div><small>Doanh thu từ khách hàng</small><strong><?= money($customerStats['doanhthu']) ?></strong></div></div>
</section>
<style>.customer-tabs{display:flex;gap:7px;margin:0 0 15px}.customer-tabs a{padding:9px 13px;border-radius:7px;background:#fff;border:1px solid #e7ebf1;color:#687487;font-size:11px;font-weight:700}.customer-tabs a.active{background:#fff0e2;color:#a95717;border-color:#f3d4bb}@media(max-width:600px){.customer-tabs a{flex:1;text-align:center}}</style>
<nav class="customer-tabs" aria-label="Quản lý khách hàng"><a class="<?=$tab==='customers'?'active':''?>" href="customers.php">Danh sách khách hàng</a><a class="<?=$tab==='accounts'?'active':''?>" href="customers.php?tab=accounts">Tài khoản khách</a></nav>
<?php if ($tab === 'customers'): ?>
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
<?php else: ?>
<style>.customer-tabs{display:flex;gap:7px;margin:0 0 15px}.customer-tabs a{padding:9px 13px;border-radius:7px;background:#fff;border:1px solid #e7ebf1;color:#687487;font-size:11px;font-weight:700}.customer-tabs a.active{background:#fff0e2;color:#a95717;border-color:#f3d4bb}.account-create{padding:20px;margin-bottom:15px}.account-create h2{font:700 14px Arial,sans-serif;margin:0;color:#263246}.account-create p{font-size:10px;color:#8993a2;margin:5px 0 14px}.account-create-grid{display:grid;grid-template-columns:1.3fr 1fr 1fr auto;gap:10px;align-items:end}.account-create label,.account-action-form label{display:block;color:#536074;font-size:10px;font-weight:700}.account-create input,.account-create select,.account-action-form input{width:100%;margin-top:5px;padding:9px 10px;border:1px solid #e0e5ec;border-radius:7px;font-size:11px}.account-actions{display:grid;gap:7px;min-width:195px}.account-action-form{display:flex;gap:5px;align-items:end}.account-action-form input{min-width:0}.account-action-form .btn{min-height:33px;padding:6px 8px;font-size:10px}.account-delete{border:1px solid #f1d3d3;background:#fff;color:#c15353;border-radius:6px;padding:6px 9px;font-size:10px;font-weight:700}.account-muted{color:#929baa;font-size:10px}.@media(max-width:850px){.account-create-grid{grid-template-columns:1fr 1fr}.account-create-grid .btn{align-self:end}.account-actions{min-width:180px}}@media(max-width:600px){.account-create-grid{grid-template-columns:1fr}.customer-tabs a{flex:1;text-align:center}}</style>
<section class="panel account-create"><h2>Tạo tài khoản khách hàng</h2><p>Liên kết tài khoản đăng nhập với hồ sơ khách hàng có sẵn.</p><form method="post" class="account-create-grid"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="create_account"><label>Hồ sơ khách<select name="customer_id" required><option value="">Chọn khách hàng</option><?php foreach($availableProfiles as $profile): ?><option value="<?= (int)$profile['id'] ?>"><?=e($profile['ten_khach'])?> · <?=e($profile['sdt'])?></option><?php endforeach; ?></select></label><label>Tên đăng nhập<input name="username" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]+" required></label><label>Mật khẩu tạm<input type="password" name="password" minlength="8" required></label><button class="btn btn-primary" type="submit" <?= !$availableProfiles?'disabled':'' ?>>Tạo tài khoản</button></form><?php if(!$availableProfiles): ?><p class="account-muted">Tất cả hồ sơ khách hàng hiện đã có tài khoản.</p><?php endif; ?></section>
<section class="panel orders-panel"><div class="table-meta"><span><strong><?=count($customerAccounts)?></strong> tài khoản khách</span></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Tài khoản</th><th>Hồ sơ khách</th><th>Ngày tạo</th><th>Quản lý đăng nhập</th></tr></thead><tbody><?php if(!$customerAccounts): ?><tr><td colspan="4" class="empty-state">Chưa có tài khoản khách hàng.</td></tr><?php endif; ?><?php foreach($customerAccounts as $account): ?><tr><td><strong><?=e($account['ten_dang_nhap'])?></strong><small class="table-subtext"><?=e($account['ten_hien_thi'])?></small></td><td><?=e($account['ten_khach']??'Chưa liên kết')?><small class="table-subtext"><?=e($account['sdt']??'')?></small></td><td><?=e(date('d/m/Y',strtotime($account['ngay_tao'])))?></td><td><div class="account-actions"><form method="post" class="account-action-form"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="update_username"><input type="hidden" name="account_id" value="<?= (int)$account['id'] ?>"><label>Tên đăng nhập<input name="username" value="<?=e($account['ten_dang_nhap'])?>" minlength="3" maxlength="50" pattern="[A-Za-z0-9_.-]+" required></label><button class="btn btn-light" type="submit">Lưu</button></form><form method="post" class="account-action-form"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="account_id" value="<?= (int)$account['id'] ?>"><label>Mật khẩu mới<input type="password" name="password" minlength="8" placeholder="Tối thiểu 8 ký tự" required></label><button class="btn btn-light" type="submit">Đặt lại</button></form><form method="post" onsubmit="return confirm('Xóa tài khoản đăng nhập này? Hồ sơ và đơn hàng vẫn được giữ.')"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><input type="hidden" name="action" value="delete_account"><input type="hidden" name="account_id" value="<?= (int)$account['id'] ?>"><button class="account-delete" type="submit">Xóa tài khoản</button></form></div></td></tr><?php endforeach; ?></tbody></table></div></section>
<?php endif; ?>
<script>
(()=>{const input=document.getElementById('customerSearch'),form=input?.closest('form'),body=document.getElementById('customerRows'),count=document.getElementById('customerCount'),note=document.getElementById('customerSearchNote'),pager=document.getElementById('customerPager');if(!input||!body)return;let timer=0,controller;
function makeCell(row,text){const td=document.createElement('td');td.textContent=text;row.append(td);return td}
function render(customers,total){body.replaceChildren();count.textContent=total+' khách hàng';note.textContent=total>50?' · Đang hiển thị 50 kết quả đầu':'';if(pager)pager.hidden=true;if(!customers.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=5;td.className='empty-state';td.textContent='Chưa có khách hàng phù hợp.';tr.append(td);body.append(tr);return}for(const c of customers){const tr=document.createElement('tr'),name=makeCell(tr,'');const avatar=document.createElement('span');avatar.className='customer-avatar';avatar.textContent=Array.from(c.ten_khach||'?')[0]||'?';name.append(avatar);const strong=document.createElement('strong');strong.textContent=c.ten_khach;name.append(strong);makeCell(tr,c.sdt);const orders=makeCell(tr,'');const pill=document.createElement('span');pill.className='order-count-pill';pill.textContent=c.so_don+' đơn';orders.append(pill);const amount=makeCell(tr,'');const amountStrong=document.createElement('strong');amountStrong.textContent=new Intl.NumberFormat('vi-VN').format(Number(c.da_mua))+' đ';amount.append(amountStrong);const dt=new Date(String(c.don_gan_nhat).replace(' ','T'));makeCell(tr,Number.isNaN(dt.getTime())?'—':dt.toLocaleDateString('vi-VN'));body.append(tr)}}
async function search(){const term=input.value.trim();if(!term){location.href='customers.php';return}controller?.abort();controller=new AbortController();try{const response=await fetch('ajax.php?type=customers&q='+encodeURIComponent(term),{signal:controller.signal});const data=await response.json();if(!response.ok)throw new Error(data.error||'Không thể tìm khách hàng.');render(data.customers,data.total)}catch(error){if(error.name!=='AbortError')note.textContent=error.message}}
input.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(search,220)});form.addEventListener('submit',event=>{event.preventDefault();clearTimeout(timer);search()});if(input.value.trim())search()})();
</script>
<?php require 'footer.php'; ?>

<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json; charset=utf-8');
if (empty($_SESSION['admin_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    http_response_code(401); echo json_encode(['error'=>'Vui lòng đăng nhập quản trị.'], JSON_UNESCAPED_UNICODE); exit;
}
$type = $_GET['type'] ?? $_POST['type'] ?? '';
$respond = static function ($data, $status = 200) { http_response_code($status); echo json_encode($data, JSON_UNESCAPED_UNICODE); exit; };

if ($type === 'orders' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $term = trim($_GET['q'] ?? ''); $like = '%' . $term . '%'; $status = $_GET['status'] ?? '';
    if (isset($TRANG_THAI[$status])) $data = rows(q('SELECT id,ma_don,ten_khach,sdt,san_pham,so_luong,don_gia,trang_thai,ngay_dat FROM don_hang WHERE (ma_don LIKE ? OR ten_khach LIKE ? OR sdt LIKE ? OR san_pham LIKE ?) AND trang_thai=? ORDER BY id DESC LIMIT 50', [$like,$like,$like,$like,$status]));
    else $data = rows(q('SELECT id,ma_don,ten_khach,sdt,san_pham,so_luong,don_gia,trang_thai,ngay_dat FROM don_hang WHERE ma_don LIKE ? OR ten_khach LIKE ? OR sdt LIKE ? OR san_pham LIKE ? ORDER BY id DESC LIMIT 50', [$like,$like,$like,$like]));
    $respond($data);
}

if ($type === 'customers' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $term = trim($_GET['q'] ?? '');
    if ($term === '') $respond(['customers'=>[],'total'=>0]);
    $like = '%' . $term . '%'; $where = 'WHERE ten_khach LIKE ? OR sdt LIKE ?';
    $total = (int)val(q("SELECT COUNT(*) FROM (SELECT ten_khach,sdt FROM don_hang $where GROUP BY ten_khach,sdt) AS customer_list", [$like,$like]));
    $customers = rows(q("SELECT ten_khach,sdt,COUNT(*) AS so_don,COALESCE(SUM(CASE WHEN trang_thai <> 'da_huy' THEN so_luong*don_gia ELSE 0 END),0) AS da_mua,MAX(ngay_dat) AS don_gan_nhat FROM don_hang $where GROUP BY ten_khach,sdt ORDER BY don_gan_nhat DESC LIMIT 50", [$like,$like]));
    $respond(['customers'=>$customers,'total'=>$total]);
}

if ($type === 'products' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $search = trim($_GET['q'] ?? '');
    if ($search !== '') { $like = '%' . $search . '%'; $products = rows(q('SELECT id,ten_san_pham,mo_ta,don_gia,so_luong_ton,dang_ban FROM san_pham WHERE ten_san_pham LIKE ? OR mo_ta LIKE ? ORDER BY id DESC', [$like,$like])); }
    else $products = rows(q('SELECT id,ten_san_pham,mo_ta,don_gia,so_luong_ton,dang_ban FROM san_pham ORDER BY id DESC'));
    $summary = row(q('SELECT COUNT(*) AS total,COALESCE(SUM(so_luong_ton),0) AS stock,COALESCE(SUM(so_luong_ton=0 AND dang_ban=1),0) AS empty_stock FROM san_pham'));
    $respond(['products'=>$products,'summary'=>$summary]);
}

if ($type === 'products' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf(); $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['id'] ?? 0); $name = trim($_POST['ten_san_pham'] ?? ''); $desc = trim($_POST['mo_ta'] ?? ''); $price = $_POST['don_gia'] ?? ''; $stock = filter_var($_POST['so_luong_ton'] ?? null, FILTER_VALIDATE_INT);
        if ($name === '' || strlen($name)>450 || strlen($desc)>765 || !is_numeric($price) || (float)$price<0 || $stock===false || $stock===null || $stock<0) $respond(['error'=>'Vui lòng nhập tên, giá và tồn kho hợp lệ.'],422);
        if ($id>0) q('UPDATE san_pham SET ten_san_pham=?,mo_ta=?,don_gia=?,so_luong_ton=? WHERE id=?',[$name,$desc,$price,$stock,$id]);
        else q('INSERT INTO san_pham (ten_san_pham,mo_ta,don_gia,so_luong_ton,dang_ban) VALUES (?,?,?,?,1)',[$name,$desc,$price,$stock]);
        $respond(['ok'=>true,'message'=>$id?'Đã cập nhật sản phẩm.':'Đã thêm sản phẩm.']);
    }
    if ($action === 'stock') {
        $id=(int)($_POST['id']??0); $stock=filter_var($_POST['so_luong_ton']??null,FILTER_VALIDATE_INT);
        if (!$id || $stock===false || $stock===null || $stock<0) $respond(['error'=>'Số lượng tồn không hợp lệ.'],422);
        q('UPDATE san_pham SET so_luong_ton=? WHERE id=?',[$stock,$id]); $respond(['ok'=>true,'message'=>'Đã cập nhật tồn kho.']);
    }
    if ($action === 'toggle') {
        $id=(int)($_POST['id']??0); $product=row(q('SELECT dang_ban FROM san_pham WHERE id=?',[$id]));
        if (!$product) $respond(['error'=>'Không tìm thấy sản phẩm.'],404);
        $active=(int)!$product['dang_ban']; q('UPDATE san_pham SET dang_ban=? WHERE id=?',[$active,$id]);
        $respond(['ok'=>true,'message'=>$active?'Đã mở bán sản phẩm.':'Đã tạm ngừng bán sản phẩm.']);
    }
    $respond(['error'=>'Thao tác không hợp lệ.'],400);
}
$respond(['error'=>'Yêu cầu không hợp lệ.'],400);

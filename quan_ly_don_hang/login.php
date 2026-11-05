<?php
require_once __DIR__ . '/config.php';
if (($_SESSION['user_role'] ?? '') === 'admin') { header('Location: index.php'); exit; }
if (($_SESSION['user_role'] ?? '') === 'khach_hang') { header('Location: shop.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $user = trim($_POST['username'] ?? '');
    $pass = (string)($_POST['password'] ?? '');
    $account = row(q('SELECT id, ten_hien_thi, mat_khau, vai_tro, khach_hang_id FROM nguoi_dung WHERE ten_dang_nhap = ?', [$user]));
    if ($account && password_verify($pass, $account['mat_khau'])) {
        if ($account['vai_tro'] === 'khach_hang' && empty($account['khach_hang_id'])) {
            $error = 'Tài khoản khách hàng chưa được liên kết hồ sơ. Vui lòng liên hệ cửa hàng.';
        } else {
            session_regenerate_id(true);
            unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['customer_id'], $_SESSION['customer_user_id'], $_SESSION['customer_name']);
            $_SESSION['user_role'] = $account['vai_tro'];
            if ($account['vai_tro'] === 'admin') {
                $_SESSION['admin_id'] = (int)$account['id']; $_SESSION['admin_name'] = $account['ten_hien_thi'];
                header('Location: index.php'); exit;
            }
            $_SESSION['customer_id'] = (int)$account['khach_hang_id'];
            $_SESSION['customer_user_id'] = (int)$account['id'];
            $_SESSION['customer_name'] = $account['ten_hien_thi'];
            header('Location: shop.php'); exit;
        }
    } else $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Đăng nhập · Orderly</title><link rel="stylesheet" href="style.css"><style>.login-wrap{max-width:460px;margin:8vh auto;padding:20px}.login-wrap .panel{padding:28px}.login-wrap label{display:block;margin:14px 0}.login-wrap input{width:100%;padding:11px;border:1px solid #dce2eb;border-radius:7px}.login-actions{display:flex;gap:10px;align-items:center;margin-top:18px}</style></head><body><main class="login-wrap"><section class="panel"><h1>Đăng nhập</h1><p>Đăng nhập bằng tài khoản khách hàng hoặc quản trị viên.</p><?php if($error): ?><p class="alert"><?=e($error)?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrfToken())?>"><label>Tên đăng nhập<input name="username" required autocomplete="username"></label><label>Mật khẩu<input type="password" name="password" required autocomplete="current-password"></label><div class="login-actions"><button class="btn btn-primary" type="submit">Đăng nhập</button></div></form></section></main></body></html>

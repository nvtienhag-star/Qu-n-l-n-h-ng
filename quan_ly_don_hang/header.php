<?php
require_once __DIR__ . '/config.php';

$pageTitle = $pageTitle ?? 'Tổng quan';
$pageSubtitle = $pageSubtitle ?? 'Theo dõi hoạt động kinh doanh của bạn.';
$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$statusCounts = array_fill_keys(array_keys($TRANG_THAI), 0);
foreach (rows(q('SELECT trang_thai, COUNT(*) AS so_luong FROM don_hang GROUP BY trang_thai')) as $statusRow) {
    $statusCounts[$statusRow['trang_thai']] = (int)$statusRow['so_luong'];
}
$ordersActive = in_array($currentPage, ['orders.php', 'view.php', 'edit.php'], true);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5f7fb">
    <title><?= e($pageTitle) ?> · Orderly</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="app-shell" id="appShell">
    <aside class="sidebar" id="sidebar">
        <a class="brand" href="index.php">
            <span class="brand-mark">O</span>
            <span><strong>orderly</strong><small>QUẢN LÝ BÁN HÀNG</small></span>
        </a>

        <div class="workspace-label">KHÔNG GIAN LÀM VIỆC</div>
        <nav class="side-nav" aria-label="Điều hướng chính">
            <a class="nav-link <?= $currentPage === 'index.php' ? 'active' : '' ?>" href="index.php"><span class="nav-icon">⌂</span><span>Tổng quan</span></a>
            <a class="nav-link <?= $ordersActive ? 'active' : '' ?>" href="orders.php"><span class="nav-icon">▤</span><span>Đơn hàng</span><span class="nav-count"><?= array_sum($statusCounts) ?></span></a>
            <a class="nav-link <?= $currentPage === 'add.php' ? 'active' : '' ?>" href="add.php"><span class="nav-icon">＋</span><span>Tạo đơn hàng</span></a>
            <a class="nav-link <?= $currentPage === 'customers.php' ? 'active' : '' ?>" href="customers.php"><span class="nav-icon">♙</span><span>Khách hàng</span></a>
            <a class="nav-link <?= $currentPage === 'products.php' ? 'active' : '' ?>" href="products.php"><span class="nav-icon">▣</span><span>Sản phẩm</span></a>
            <a class="nav-link <?= $currentPage === 'reports.php' ? 'active' : '' ?>" href="reports.php"><span class="nav-icon">▥</span><span>Báo cáo</span></a>
        </nav>

        <div class="sidebar-section-title">TRẠNG THÁI ĐƠN</div>
        <nav class="side-nav status-nav" aria-label="Lọc theo trạng thái">
            <?php foreach ($TRANG_THAI as $key => $label): ?>
                <a class="status-link" href="orders.php?status=<?= e($key) ?>">
                    <span class="status-dot <?= e($key) ?>"></span><span><?= e($label) ?></span><span class="status-count"><?= $statusCounts[$key] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-bottom">
            <div class="online-dot"></div>
            <div><strong>Hệ thống đang hoạt động</strong><small>PHP · SQLite</small></div>
        </div>
    </aside>

    <button type="button" class="sidebar-backdrop" id="sidebarBackdrop" aria-label="Đóng menu"></button>
    <div class="app-main">
        <header class="topbar">
            <div class="topbar-left">
                <button type="button" class="menu-toggle" id="menuToggle" aria-label="Mở menu" aria-expanded="false">☰</button>
                <div class="breadcrumb"><span>Quản lý bán hàng</span><b>/</b><strong><?= e($pageTitle) ?></strong></div>
            </div>
            <div class="topbar-actions">

                <a class="btn btn-light" href="logout.php">Đăng xuất</a>
                <span class="today-label"><?= date('d/m/Y') ?></span>
                <a href="add.php" class="btn btn-primary top-create"><span>＋</span> Tạo đơn mới</a>
            </div>
        </header>

        <main class="content">
            <div class="page-heading">
                <div><h1><?= e($pageTitle) ?></h1><p><?= e($pageSubtitle) ?></p></div>
                <?php if ($currentPage === 'index.php'): ?><a href="orders.php" class="text-link">Xem tất cả đơn <span>→</span></a><?php endif; ?>
            </div>
            <?php if ($m = flash()): ?><div class="alert"><span class="alert-icon">✓</span><?= e($m) ?><button type="button" class="alert-close" aria-label="Đóng">×</button></div><?php endif; ?>

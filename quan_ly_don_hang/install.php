<?php
// Chay an toan nhieu lan: tao cac bang neu chua co va giu nguyen du lieu hien tai.
session_start();
$dataDir = __DIR__ . DIRECTORY_SEPARATOR . 'data';
$databaseFile = $dataDir . DIRECTORY_SEPARATOR . 'qldonhang.sqlite';
$freshDatabase = !is_file($databaseFile);
if (!is_dir($dataDir) && !mkdir($dataDir, 0775, true) && !is_dir($dataDir)) {
    http_response_code(500);
    exit('Khong tao duoc thu muc data. Hay giai nen du an vao thu muc ban co quyen ghi.');
}

try {
    $db = new PDO('sqlite:' . $databaseFile);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->exec('PRAGMA foreign_keys = ON');
    $db->beginTransaction();
    $db->exec("CREATE TABLE IF NOT EXISTS don_hang (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ma_don TEXT NOT NULL UNIQUE,
        ten_khach TEXT NOT NULL,
        sdt TEXT NOT NULL,
        dia_chi TEXT NOT NULL,
        san_pham TEXT NOT NULL,
        so_luong INTEGER NOT NULL DEFAULT 1,
        don_gia NUMERIC NOT NULL DEFAULT 0,
        trang_thai TEXT NOT NULL DEFAULT 'cho_xu_ly' CHECK (trang_thai IN ('cho_xu_ly','dang_giao','hoan_thanh','da_huy')),
        ghi_chu TEXT,
        ngay_dat TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        khach_hang_id INTEGER NULL
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS khach_hang (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ten_khach TEXT NOT NULL,
        sdt TEXT NOT NULL UNIQUE,
        dia_chi TEXT NOT NULL DEFAULT '',
        ngay_tao TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS san_pham (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ten_san_pham TEXT NOT NULL,
        mo_ta TEXT NOT NULL DEFAULT '',
        don_gia NUMERIC NOT NULL DEFAULT 0,
        so_luong_ton INTEGER NOT NULL DEFAULT 0,
        dang_ban INTEGER NOT NULL DEFAULT 1,
        ngay_tao TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS chi_tiet_don_hang (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        don_hang_id INTEGER NOT NULL,
        san_pham_id INTEGER NULL,
        ten_san_pham TEXT NOT NULL,
        so_luong INTEGER NOT NULL,
        don_gia NUMERIC NOT NULL,
        FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE CASCADE,
        FOREIGN KEY (san_pham_id) REFERENCES san_pham(id) ON DELETE SET NULL
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS nguoi_dung (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ten_dang_nhap TEXT NOT NULL UNIQUE,
        mat_khau TEXT NOT NULL,
        ten_hien_thi TEXT NOT NULL,
        vai_tro TEXT NOT NULL CHECK (vai_tro IN ('admin','khach_hang')),
        khach_hang_id INTEGER NULL,
        ngay_tao TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (khach_hang_id) REFERENCES khach_hang(id) ON DELETE SET NULL
    )");

    if ($freshDatabase) {
        $insertCustomer = $db->prepare('INSERT OR IGNORE INTO khach_hang (ten_khach,sdt,dia_chi) VALUES (?,?,?)');
        $insertCustomer->execute(['Khách hàng thử nghiệm','0900000001','Địa chỉ mẫu']);
        $customerId = (int)$db->query("SELECT id FROM khach_hang WHERE sdt='0900000001'")->fetchColumn();

        $insertUser = $db->prepare('INSERT OR IGNORE INTO nguoi_dung (ten_dang_nhap,mat_khau,ten_hien_thi,vai_tro,khach_hang_id) VALUES (?,?,?,?,?)');
        $insertUser->execute(['admin', password_hash('admin12345', PASSWORD_DEFAULT), 'Quản trị viên', 'admin', null]);
        $insertUser->execute(['KH01', password_hash('1', PASSWORD_DEFAULT), 'Khách hàng KH01', 'khach_hang', $customerId]);

        $insertOrder = $db->prepare('INSERT INTO don_hang (ma_don,ten_khach,sdt,dia_chi,san_pham,so_luong,don_gia,trang_thai) VALUES (?,?,?,?,?,?,?,?)');
        $samples = [
            ['DH001','Nguyễn Văn An','0901234567','12 Lê Lợi, Hà Đông, Hà Nội','Bàn phím cơ',1,850000,'hoan_thanh'],
            ['DH002','Trần Thị Bình','0912345678','45 Quang Trung, Hà Đông, Hà Nội','Chuột không dây',2,250000,'dang_giao'],
            ['DH003','Lê Minh Cường','0987654321','8 Nguyễn Trãi, Thanh Xuân, Hà Nội','Tai nghe Bluetooth',1,1200000,'cho_xu_ly'],
            ['DH004','Phạm Thu Hà','0977123456','99 Trần Phú, Hà Đông, Hà Nội','Màn hình 24 inch',1,3200000,'da_huy'],
        ];
        foreach ($samples as $sample) $insertOrder->execute($sample);

        $insertProduct = $db->prepare('INSERT OR IGNORE INTO san_pham (id,ten_san_pham,mo_ta,don_gia) VALUES (?,?,?,?)');
        foreach ([
            [1,'Bàn phím cơ','Bàn phím cơ',850000],
            [2,'Chuột không dây','Chuột không dây',250000],
            [3,'Tai nghe Bluetooth','Tai nghe Bluetooth',1200000],
            [4,'Màn hình 24 inch','Màn hình 24 inch',3200000],
        ] as $product) $insertProduct->execute($product);
    }

    $db->commit();
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Cài đặt hoàn tất</title><body>';
    echo '<h2>Cài đặt hoàn tất!</h2><p>SQLite đã sẵn sàng. Dữ liệu được lưu trong thư mục data.</p>';
    echo '<p>Admin: admin / admin12345</p><p>Khách thử nghiệm: KH01 / 1</p><a href="login.php">Đăng nhập</a></body></html>';
} catch (Throwable $ex) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    http_response_code(500);
    echo '<!doctype html><html lang="vi"><meta charset="utf-8"><title>Lỗi cài đặt</title><body>';
    echo '<h2>Lỗi cài đặt</h2><p>' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Kiểm tra PHP có extension pdo_sqlite và thư mục dự án có quyền ghi.</p></body></html>';
    exit(1);
}

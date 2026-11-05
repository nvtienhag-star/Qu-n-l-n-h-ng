<?php
// Chạy 1 lần để tự tạo database + bảng + dữ liệu mẫu
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$DB_HOST = 'localhost'; $DB_USER = 'root'; $DB_PASS = 'admin123'; $DB_NAME = 'qldonhang';

try {
    $c = new mysqli($DB_HOST, $DB_USER, $DB_PASS);
    $c->set_charset('utf8mb4');
    $c->query("CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $c->select_db($DB_NAME);
    $c->query("CREATE TABLE IF NOT EXISTS don_hang (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ma_don VARCHAR(20) NOT NULL UNIQUE,
        ten_khach VARCHAR(100) NOT NULL,
        sdt VARCHAR(15) NOT NULL,
        dia_chi VARCHAR(255) NOT NULL,
        san_pham VARCHAR(150) NOT NULL,
        so_luong INT NOT NULL DEFAULT 1,
        don_gia DECIMAL(12,0) NOT NULL DEFAULT 0,
        trang_thai ENUM('cho_xu_ly','dang_giao','hoan_thanh','da_huy') NOT NULL DEFAULT 'cho_xu_ly',
        ghi_chu TEXT NULL,
        ngay_dat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
    $c->query("CREATE TABLE IF NOT EXISTS khach_hang (id INT AUTO_INCREMENT PRIMARY KEY, ten_khach VARCHAR(100) NOT NULL, sdt VARCHAR(15) NOT NULL UNIQUE, dia_chi VARCHAR(255) NOT NULL DEFAULT '', ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $c->query("CREATE TABLE IF NOT EXISTS san_pham (id INT AUTO_INCREMENT PRIMARY KEY, ten_san_pham VARCHAR(150) NOT NULL, mo_ta VARCHAR(255) NOT NULL DEFAULT '', don_gia DECIMAL(12,0) NOT NULL DEFAULT 0, so_luong_ton INT NOT NULL DEFAULT 0, dang_ban TINYINT(1) NOT NULL DEFAULT 1, ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $stockColumn = $c->query("SHOW COLUMNS FROM san_pham LIKE 'so_luong_ton'");
    if (!$stockColumn->num_rows) $c->query('ALTER TABLE san_pham ADD so_luong_ton INT NOT NULL DEFAULT 0 AFTER don_gia');
    $c->query('ALTER TABLE don_hang ENGINE=InnoDB');
    $c->query('ALTER TABLE don_hang CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $c->query('ALTER TABLE khach_hang CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $c->query('ALTER TABLE san_pham CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $c->query("CREATE TABLE IF NOT EXISTS chi_tiet_don_hang (id INT AUTO_INCREMENT PRIMARY KEY, don_hang_id INT NOT NULL, san_pham_id INT NULL, ten_san_pham VARCHAR(150) NOT NULL, so_luong INT NOT NULL, don_gia DECIMAL(12,0) NOT NULL, CONSTRAINT fk_ctdh_order FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE CASCADE, CONSTRAINT fk_ctdh_product FOREIGN KEY (san_pham_id) REFERENCES san_pham(id) ON DELETE SET NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $c->query("CREATE TABLE IF NOT EXISTS nguoi_dung (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
        mat_khau VARCHAR(255) NOT NULL,
        ten_hien_thi VARCHAR(100) NOT NULL,
        vai_tro ENUM('admin','khach_hang') NOT NULL,
        khach_hang_id INT NULL,
        ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_user_customer FOREIGN KEY (khach_hang_id) REFERENCES khach_hang(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $columns = $c->query("SHOW COLUMNS FROM don_hang LIKE 'khach_hang_id'");
    if (!$columns->num_rows) $c->query('ALTER TABLE don_hang ADD khach_hang_id INT NULL');
    $legacyAccounts = $c->query("SHOW TABLES LIKE 'tai_khoan_admin'");
    if ($legacyAccounts->num_rows) {
        $c->query("INSERT IGNORE INTO nguoi_dung (ten_dang_nhap,mat_khau,ten_hien_thi,vai_tro) SELECT ten_dang_nhap,mat_khau,ten_hien_thi,'admin' FROM tai_khoan_admin");
        $c->query('DROP TABLE tai_khoan_admin');
    }
    $adminHash = $c->real_escape_string(password_hash('admin12345', PASSWORD_DEFAULT));
    $c->query("INSERT IGNORE INTO nguoi_dung (ten_dang_nhap,mat_khau,ten_hien_thi,vai_tro) VALUES ('admin','$adminHash','Quản trị viên','admin')");
    $c->query("INSERT IGNORE INTO khach_hang (ten_khach,sdt,dia_chi) VALUES ('Khách hàng thử nghiệm','0900000001','Địa chỉ mẫu')");
    $testCustomer = $c->query("SELECT id FROM khach_hang WHERE sdt='0900000001' LIMIT 1")->fetch_assoc();
    $customerHash = $c->real_escape_string(password_hash('1', PASSWORD_DEFAULT));
    $c->query("INSERT IGNORE INTO nguoi_dung (ten_dang_nhap,mat_khau,ten_hien_thi,vai_tro,khach_hang_id) VALUES ('KH01','$customerHash','Khách hàng KH01','khach_hang'," . (int)$testCustomer['id'] . ")");
    $c->query("INSERT IGNORE INTO san_pham (id,ten_san_pham,mo_ta,don_gia) VALUES (1,'Bàn phím cơ','Bàn phím cơ',850000),(2,'Chuột không dây','Chuột không dây',250000),(3,'Tai nghe Bluetooth','Tai nghe Bluetooth',1200000),(4,'Màn hình 24 inch','Màn hình 24 inch',3200000)");
    $c->query("UPDATE san_pham SET ten_san_pham=CASE id WHEN 1 THEN 'Bàn phím cơ' WHEN 2 THEN 'Chuột không dây' WHEN 3 THEN 'Tai nghe Bluetooth' WHEN 4 THEN 'Màn hình 24 inch' END, mo_ta=CASE id WHEN 1 THEN 'Bàn phím cơ' WHEN 2 THEN 'Chuột không dây' WHEN 3 THEN 'Tai nghe Bluetooth' WHEN 4 THEN 'Màn hình 24 inch' END WHERE id BETWEEN 1 AND 4");
    $c->query("INSERT IGNORE INTO khach_hang (ten_khach,sdt,dia_chi) SELECT ten_khach,sdt,MAX(dia_chi) FROM don_hang GROUP BY sdt,ten_khach");
    $c->query("UPDATE don_hang d JOIN khach_hang k ON k.sdt=d.sdt SET d.khach_hang_id=k.id WHERE d.khach_hang_id IS NULL");
    $fk = $c->query("SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS WHERE BINARY CONSTRAINT_SCHEMA = BINARY '$DB_NAME' AND BINARY TABLE_NAME = BINARY 'don_hang' AND BINARY CONSTRAINT_NAME = BINARY 'fk_order_customer'");
    if (!$fk->num_rows) $c->query('ALTER TABLE don_hang ADD CONSTRAINT fk_order_customer FOREIGN KEY (khach_hang_id) REFERENCES khach_hang(id) ON DELETE SET NULL');
    $c->query("INSERT INTO chi_tiet_don_hang (don_hang_id,san_pham_id,ten_san_pham,so_luong,don_gia) SELECT d.id,p.id,d.san_pham,d.so_luong,d.don_gia FROM don_hang d LEFT JOIN san_pham p ON p.ten_san_pham=d.san_pham WHERE NOT EXISTS (SELECT 1 FROM chi_tiet_don_hang x WHERE x.don_hang_id=d.id)");
    $n = $c->query('SELECT COUNT(*) FROM don_hang')->fetch_row()[0];
    if ($n == 0) {
        $c->query("INSERT INTO don_hang (ma_don, ten_khach, sdt, dia_chi, san_pham, so_luong, don_gia, trang_thai) VALUES
        ('DH001','Nguyễn Văn An','0901234567','12 Lê Lợi, Hà Đông, Hà Nội','Bàn phím cơ',1,850000,'hoan_thanh'),
        ('DH002','Trần Thị Bình','0912345678','45 Quang Trung, Hà Đông, Hà Nội','Chuột không dây',2,250000,'dang_giao'),
        ('DH003','Lê Minh Cường','0987654321','8 Nguyễn Trãi, Thanh Xuân, Hà Nội','Tai nghe Bluetooth',1,1200000,'cho_xu_ly'),
        ('DH004','Phạm Thu Hà','0977123456','99 Trần Phú, Hà Đông, Hà Nội','Màn hình 24 inch',1,3200000,'da_huy')");
    }
    $c->query("INSERT IGNORE INTO khach_hang (ten_khach,sdt,dia_chi) SELECT ten_khach,sdt,MAX(dia_chi) FROM don_hang GROUP BY sdt,ten_khach");
    $c->query("UPDATE don_hang d JOIN khach_hang k ON k.sdt=d.sdt SET d.khach_hang_id=k.id WHERE d.khach_hang_id IS NULL");
    $c->query("INSERT INTO chi_tiet_don_hang (don_hang_id,san_pham_id,ten_san_pham,so_luong,don_gia) SELECT d.id,p.id,d.san_pham,d.so_luong,d.don_gia FROM don_hang d LEFT JOIN san_pham p ON p.ten_san_pham=d.san_pham WHERE NOT EXISTS (SELECT 1 FROM chi_tiet_don_hang x WHERE x.don_hang_id=d.id)");
    echo '<meta charset="utf-8"><h2>Cài đặt thành công!</h2><p>Admin: admin / admin12345</p><p>Khách thử nghiệm: KH01 / 1</p><a href="login.php">Đăng nhập</a> · <a href="shop.php">Trang cửa hàng</a>';
} catch (mysqli_sql_exception $ex) {
    echo '<!doctype html><html lang="vi"><head><meta charset="utf-8"><title>Lỗi cài đặt</title></head><body>';
    echo '<h2>Lỗi cài đặt</h2><p>' . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p>Kiểm tra MySQL đang chạy và tài khoản/mật khẩu trong install.php và config.php.</p></body></html>';
}

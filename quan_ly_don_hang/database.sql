CREATE DATABASE IF NOT EXISTS qldonhang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE qldonhang;

CREATE TABLE IF NOT EXISTS don_hang (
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
);

INSERT INTO don_hang (ma_don, ten_khach, sdt, dia_chi, san_pham, so_luong, don_gia, trang_thai) VALUES
('DH001','Nguyễn Văn An','0901234567','12 Lê Lợi, Hà Đông, Hà Nội','Bàn phím cơ',1,850000,'hoan_thanh'),
('DH002','Trần Thị Bình','0912345678','45 Quang Trung, Hà Đông, Hà Nội','Chuột không dây',2,250000,'dang_giao'),
('DH003','Lê Minh Cường','0987654321','8 Nguyễn Trãi, Thanh Xuân, Hà Nội','Tai nghe Bluetooth',1,1200000,'cho_xu_ly'),
('DH004','Phạm Thu Hà','0977123456','99 Trần Phú, Hà Đông, Hà Nội','Màn hình 24 inch',1,3200000,'da_huy');

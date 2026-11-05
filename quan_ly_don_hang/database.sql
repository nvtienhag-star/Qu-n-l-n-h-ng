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
    ngay_dat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    khach_hang_id INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS khach_hang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_khach VARCHAR(100) NOT NULL,
    sdt VARCHAR(15) NOT NULL UNIQUE,
    dia_chi VARCHAR(255) NOT NULL DEFAULT '',
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS san_pham (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_san_pham VARCHAR(150) NOT NULL,
    mo_ta VARCHAR(255) NOT NULL DEFAULT '',
    don_gia DECIMAL(12,0) NOT NULL DEFAULT 0,
    so_luong_ton INT NOT NULL DEFAULT 0,
    dang_ban TINYINT(1) NOT NULL DEFAULT 1,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS chi_tiet_don_hang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    don_hang_id INT NOT NULL,
    san_pham_id INT NULL,
    ten_san_pham VARCHAR(150) NOT NULL,
    so_luong INT NOT NULL,
    don_gia DECIMAL(12,0) NOT NULL,
    CONSTRAINT fk_ctdh_order FOREIGN KEY (don_hang_id) REFERENCES don_hang(id) ON DELETE CASCADE,
    CONSTRAINT fk_ctdh_product FOREIGN KEY (san_pham_id) REFERENCES san_pham(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS nguoi_dung (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ten_dang_nhap VARCHAR(50) NOT NULL UNIQUE,
    mat_khau VARCHAR(255) NOT NULL,
    ten_hien_thi VARCHAR(100) NOT NULL,
    vai_tro ENUM('admin','khach_hang') NOT NULL,
    khach_hang_id INT NULL,
    CONSTRAINT fk_user_customer FOREIGN KEY (khach_hang_id) REFERENCES khach_hang(id) ON DELETE SET NULL,
    ngay_tao TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO san_pham (ten_san_pham,mo_ta,don_gia) VALUES
('Bàn phím cơ','Bàn phím cơ cho văn phòng và chơi game',850000),
('Chuột không dây','Chuột không dây tiện dụng',250000),
('Tai nghe Bluetooth','Tai nghe Bluetooth',1200000),
('Màn hình 24 inch','Màn hình máy tính 24 inch',3200000);

-- Tài khoản admin và khách test được tạo an toàn bằng password_hash() khi chạy install.php.

ALTER TABLE don_hang ADD CONSTRAINT fk_order_customer FOREIGN KEY (khach_hang_id) REFERENCES khach_hang(id) ON DELETE SET NULL;

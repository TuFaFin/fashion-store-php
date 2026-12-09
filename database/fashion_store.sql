-- ============================================================================
-- CƠ SỞ DỮ LIỆU WEBSITE BÁN QUẦN ÁO LUMIÈRE (MySQL / WampServer)
-- Đủ 12 bảng chuẩn hóa + Indexes + Seed data mẫu
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `fashion_store`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `fashion_store`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `PHIEU_KHO`;
DROP TABLE IF EXISTS `PHIEU_SHIP`;
DROP TABLE IF EXISTS `DOI_TRA`;
DROP TABLE IF EXISTS `BINH_LUAN`;
DROP TABLE IF EXISTS `CT_DON_HANG`;
DROP TABLE IF EXISTS `DON_HANG`;
DROP TABLE IF EXISTS `CT_GIO_HANG`;
DROP TABLE IF EXISTS `GIO_HANG`;
DROP TABLE IF EXISTS `SAN_PHAM`;
DROP TABLE IF EXISTS `PHONG_CACH`;
DROP TABLE IF EXISTS `LOAI_SP`;
DROP TABLE IF EXISTS `TAI_KHOAN`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. TAI_KHOAN
CREATE TABLE `TAI_KHOAN` (
  `MaTK` INT NOT NULL AUTO_INCREMENT,
  `TenDN` VARCHAR(50) NOT NULL,
  `MatKhau` VARCHAR(255) NOT NULL,
  `HoTen` VARCHAR(120) NOT NULL,
  `Email` VARCHAR(120) NOT NULL,
  `SDT` VARCHAR(20) DEFAULT NULL,
  `DiaChi` VARCHAR(255) DEFAULT NULL,
  `VaiTro` ENUM('KhachHang', 'NhanVien') NOT NULL DEFAULT 'KhachHang',
  `TrangThai` ENUM('Hoạt động', 'Khóa') NOT NULL DEFAULT 'Hoạt động',
  PRIMARY KEY (`MaTK`),
  UNIQUE KEY `uq_taikhoan_tendn` (`TenDN`),
  UNIQUE KEY `uq_taikhoan_email` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. LOAI_SP
CREATE TABLE `LOAI_SP` (
  `MaLoai` INT NOT NULL AUTO_INCREMENT,
  `TenLoai` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`MaLoai`),
  UNIQUE KEY `uq_loaisp_ten` (`TenLoai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. PHONG_CACH
CREATE TABLE `PHONG_CACH` (
  `MaPC` INT NOT NULL AUTO_INCREMENT,
  `TenPC` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`MaPC`),
  UNIQUE KEY `uq_phongcach_ten` (`TenPC`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. SAN_PHAM (Size và Màu nằm trực tiếp trong mỗi biến thể sản phẩm)
CREATE TABLE `SAN_PHAM` (
  `MaSP` INT NOT NULL AUTO_INCREMENT,
  `TenSP` VARCHAR(200) NOT NULL,
  `Gia` INT NOT NULL,
  `MoTa` TEXT DEFAULT NULL,
  `HinhAnh` VARCHAR(255) DEFAULT NULL,
  `Size` VARCHAR(20) NOT NULL,
  `Mau` VARCHAR(50) NOT NULL,
  `SoLuong` INT NOT NULL DEFAULT 0,
  `MaLoai` INT NOT NULL,
  `MaPC` INT NOT NULL,
  PRIMARY KEY (`MaSP`),
  KEY `idx_sanpham_tensp` (`TenSP`),
  KEY `idx_sanpham_gia` (`Gia`),
  KEY `idx_sanpham_loai` (`MaLoai`),
  KEY `idx_sanpham_pc` (`MaPC`),
  CONSTRAINT `fk_sanpham_loai` FOREIGN KEY (`MaLoai`) REFERENCES `LOAI_SP` (`MaLoai`),
  CONSTRAINT `fk_sanpham_pc` FOREIGN KEY (`MaPC`) REFERENCES `PHONG_CACH` (`MaPC`),
  CONSTRAINT `chk_sanpham_soluong` CHECK (`SoLuong` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. GIO_HANG (BR07: mỗi khách hàng đúng 1 giỏ)
CREATE TABLE `GIO_HANG` (
  `MaGH` INT NOT NULL AUTO_INCREMENT,
  `MaTK` INT NOT NULL,
  `NgayTao` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`MaGH`),
  UNIQUE KEY `uq_giohang_matk` (`MaTK`),
  CONSTRAINT `fk_giohang_tk` FOREIGN KEY (`MaTK`) REFERENCES `TAI_KHOAN` (`MaTK`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. CT_GIO_HANG (PK kép MaGH, MaSP)
CREATE TABLE `CT_GIO_HANG` (
  `MaGH` INT NOT NULL,
  `MaSP` INT NOT NULL,
  `SoLuong` INT NOT NULL,
  `Size` VARCHAR(20) NOT NULL,
  `Mau` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`MaGH`, `MaSP`),
  CONSTRAINT `fk_ctgh_gh` FOREIGN KEY (`MaGH`) REFERENCES `GIO_HANG` (`MaGH`) ON DELETE CASCADE,
  CONSTRAINT `fk_ctgh_sp` FOREIGN KEY (`MaSP`) REFERENCES `SAN_PHAM` (`MaSP`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. DON_HANG
CREATE TABLE `DON_HANG` (
  `MaDH` INT NOT NULL AUTO_INCREMENT,
  `MaTK` INT NOT NULL,
  `NgayDat` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `NgayHoanThanh` DATETIME DEFAULT NULL,
  `TenNguoiNhan` VARCHAR(120) NOT NULL,
  `DiaChi` VARCHAR(255) NOT NULL,
  `SDT` VARCHAR(20) NOT NULL,
  `HinhThucTT` ENUM('Online', 'COD') NOT NULL,
  `TrangThai` ENUM('Chờ xác nhận', 'Đang giao', 'Hoàn thành', 'Đã hủy') NOT NULL DEFAULT 'Chờ xác nhận',
  `TongTien` INT NOT NULL,
  PRIMARY KEY (`MaDH`),
  KEY `idx_donhang_matk` (`MaTK`),
  KEY `idx_donhang_trangthai` (`TrangThai`),
  KEY `idx_donhang_ngaydat` (`NgayDat`),
  CONSTRAINT `fk_donhang_tk` FOREIGN KEY (`MaTK`) REFERENCES `TAI_KHOAN` (`MaTK`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. CT_DON_HANG (PK kép MaDH, MaSP)
CREATE TABLE `CT_DON_HANG` (
  `MaDH` INT NOT NULL,
  `MaSP` INT NOT NULL,
  `SoLuong` INT NOT NULL,
  `DonGia` INT NOT NULL,
  PRIMARY KEY (`MaDH`, `MaSP`),
  CONSTRAINT `fk_ctdh_dh` FOREIGN KEY (`MaDH`) REFERENCES `DON_HANG` (`MaDH`) ON DELETE CASCADE,
  CONSTRAINT `fk_ctdh_sp` FOREIGN KEY (`MaSP`) REFERENCES `SAN_PHAM` (`MaSP`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. BINH_LUAN
CREATE TABLE `BINH_LUAN` (
  `MaBL` INT NOT NULL AUTO_INCREMENT,
  `MaTK` INT NOT NULL,
  `MaSP` INT NOT NULL,
  `TieuDe` VARCHAR(150) NOT NULL,
  `NoiDung` TEXT NOT NULL,
  `NgayBL` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `TrangThai` ENUM('Hiển thị', 'Khóa') NOT NULL DEFAULT 'Hiển thị',
  PRIMARY KEY (`MaBL`),
  KEY `idx_bl_masp` (`MaSP`),
  KEY `idx_bl_matk` (`MaTK`),
  CONSTRAINT `fk_bl_tk` FOREIGN KEY (`MaTK`) REFERENCES `TAI_KHOAN` (`MaTK`),
  CONSTRAINT `fk_bl_sp` FOREIGN KEY (`MaSP`) REFERENCES `SAN_PHAM` (`MaSP`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. DOI_TRA
CREATE TABLE `DOI_TRA` (
  `MaDT` INT NOT NULL AUTO_INCREMENT,
  `MaDH` INT NOT NULL,
  `MaSP` INT NOT NULL,
  `SoLuong` INT NOT NULL,
  `LyDo` TEXT NOT NULL,
  `NgayYeuCau` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `HinhThuc` ENUM('Đổi hàng', 'Hoàn tiền') NOT NULL,
  `TrangThai` ENUM('Chờ duyệt', 'Đã duyệt', 'Từ chối', 'Hoàn tất') NOT NULL DEFAULT 'Chờ duyệt',
  `SoTienHoan` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`MaDT`),
  KEY `idx_dt_madh` (`MaDH`),
  KEY `idx_dt_trangthai` (`TrangThai`),
  CONSTRAINT `fk_dt_dh` FOREIGN KEY (`MaDH`) REFERENCES `DON_HANG` (`MaDH`),
  CONSTRAINT `fk_dt_sp` FOREIGN KEY (`MaSP`) REFERENCES `SAN_PHAM` (`MaSP`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. PHIEU_SHIP
CREATE TABLE `PHIEU_SHIP` (
  `MaPS` INT NOT NULL AUTO_INCREMENT,
  `MaDT` INT NOT NULL,
  `LoaiShip` ENUM('Lấy hàng hoàn', 'Giao hàng đổi') NOT NULL,
  `DonViVC` VARCHAR(100) NOT NULL,
  `MaVanDon` VARCHAR(50) NOT NULL,
  `NgayShip` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `TrangThai` ENUM('Chờ lấy', 'Đang vận chuyển', 'Hoàn tất') NOT NULL DEFAULT 'Chờ lấy',
  PRIMARY KEY (`MaPS`),
  KEY `idx_ps_madt` (`MaDT`),
  CONSTRAINT `fk_ps_dt` FOREIGN KEY (`MaDT`) REFERENCES `DOI_TRA` (`MaDT`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. PHIEU_KHO
CREATE TABLE `PHIEU_KHO` (
  `MaPK` INT NOT NULL AUTO_INCREMENT,
  `MaDT` INT NOT NULL,
  `MaTK` INT NOT NULL,
  `LoaiPhieu` ENUM('Nhập lại kho', 'Hàng hư hỏng', 'Hủy') NOT NULL,
  `SoLuong` INT NOT NULL,
  `NgayLap` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `GhiChu` TEXT DEFAULT NULL,
  PRIMARY KEY (`MaPK`),
  KEY `idx_pk_madt` (`MaDT`),
  CONSTRAINT `fk_pk_dt` FOREIGN KEY (`MaDT`) REFERENCES `DOI_TRA` (`MaDT`),
  CONSTRAINT `fk_pk_tk` FOREIGN KEY (`MaTK`) REFERENCES `TAI_KHOAN` (`MaTK`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- SEED DATA MẪU
-- Admin:     admin / Admin@123
-- Khách:     khachhang / Khach@123
-- ============================================================================

INSERT INTO `TAI_KHOAN` (`MaTK`, `TenDN`, `MatKhau`, `HoTen`, `Email`, `SDT`, `DiaChi`, `VaiTro`, `TrangThai`) VALUES
(1, 'admin', '$2a$10$vJGRiz9orH1V3hLuw/YT9.mKi5ZSA5k1YFC0TQ8QzCcb.PwfIwqCS', 'Nguyễn Quản Trị', 'admin@lumiere.vn', '0901234567', '123 Nguyễn Huệ, Quận 1, TP. Hồ Chí Minh', 'NhanVien', 'Hoạt động'),
(2, 'khachhang', '$2a$10$6MVAfczotS.qbEYC9genSeogHio7EJwxNthNivRgTvAxcvjYAqQIW', 'Trần Minh Anh', 'khachhang@lumiere.vn', '0912345678', '45 Lê Lợi, Quận 1, TP. Hồ Chí Minh', 'KhachHang', 'Hoạt động');

INSERT INTO `GIO_HANG` (`MaTK`) VALUES (1), (2);

INSERT INTO `LOAI_SP` (`MaLoai`, `TenLoai`) VALUES
(1, 'Áo thun'),
(2, 'Áo sơ mi'),
(3, 'Quần jeans'),
(4, 'Váy đầm'),
(5, 'Áo khoác');

INSERT INTO `PHONG_CACH` (`MaPC`, `TenPC`) VALUES
(1, 'Tối giản'),
(2, 'Đường phố'),
(3, 'Công sở'),
(4, 'Thể thao');

INSERT INTO `SAN_PHAM` (`TenSP`, `Gia`, `MoTa`, `HinhAnh`, `Size`, `Mau`, `SoLuong`, `MaLoai`, `MaPC`) VALUES
('Áo thun Cotton Compact Basic', 249000, 'Chất liệu 100% cotton co giãn 4 chiều, thấm hút mồ hôi tốt, form regular fit dễ phối đồ hằng ngày.', 'public/images/sp-1.jpg', 'M', 'Trắng', 35, 1, 1),
('Áo thun Cotton Compact Basic', 249000, 'Phiên bản màu đen cơ bản, giữ form tốt sau nhiều lần giặt.', 'public/images/sp-2.jpg', 'L', 'Đen', 28, 1, 1),
('Áo thun Oversize Graphic Street', 320000, 'Dáng rộng trẻ trung phong cách streetwear, vải cotton dày dặn 250gsm.', 'public/images/sp-3.jpg', 'L', 'Đen', 20, 1, 2),
('Áo thun Oversize Graphic Street', 320000, 'Dáng rộng thoải mái, tông màu be trung tính nổi bật.', 'public/images/sp-4.jpg', 'XL', 'Be', 15, 1, 2),
('Áo thun Thể thao Dry-Fit', 279000, 'Vải thể thao thoáng khí nhanh khô, phù hợp tập gym và chạy bộ.', 'public/images/sp-5.jpg', 'M', 'Xanh navy', 40, 1, 4),
('Áo thun Polo Pique Lịch Lãm', 359000, 'Áo polo cổ bẻ dệt mắt chim sang trọng, phù hợp đi làm và dạo phố.', 'public/images/sp-6.jpg', 'L', 'Xám', 22, 1, 3),

('Áo sơ mi Oxford Dài Tay', 450000, 'Vải Oxford đứng form, ít nhăn, đường may tỉ mỉ dành cho môi trường công sở.', 'public/images/sp-7.jpg', 'M', 'Trắng', 25, 2, 3),
('Áo sơ mi Oxford Dài Tay', 450000, 'Tông xanh navy lịch thiệp, dễ kết hợp cùng quần tây hoặc chinos.', 'public/images/sp-8.jpg', 'L', 'Xanh navy', 18, 2, 3),
('Áo sơ mi Linen Thoáng Mát', 490000, 'Chất liệu linen pha cotton mềm mịn, mang lại cảm giác nhẹ nhàng tối giản.', 'public/images/sp-9.jpg', 'M', 'Be', 20, 2, 1),
('Áo sơ mi Flannel Kẻ Caro', 420000, 'Áo sơ mi khoác ngoài phong cách đường phố năng động.', 'public/images/sp-10.jpg', 'L', 'Nâu', 16, 2, 2),
('Áo sơ mi Cổ Trụ Minimalist', 430000, 'Thiết kế cổ trụ hiện đại, không cầu kỳ nhưng tinh tế.', 'public/images/sp-11.jpg', 'S', 'Đen', 14, 2, 1),

('Quần jeans Slimfit Classic', 580000, 'Denim co giãn nhẹ thoải mái cả ngày, ống ôm vừa vặn tôn dáng.', 'public/images/sp-12.jpg', '30', 'Xanh denim', 30, 3, 1),
('Quần jeans Slimfit Classic', 580000, 'Màu đen tuyền bền màu, dễ phối từ áo thun đến áo sơ mi.', 'public/images/sp-13.jpg', '31', 'Đen', 24, 3, 1),
('Quần jeans Baggy Carpenter', 650000, 'Dáng rộng túi hộp phong cách đường phố cá tính.', 'public/images/sp-14.jpg', '32', 'Xanh denim', 19, 3, 2),
('Quần jeans Ống Đứng Straight', 590000, 'Form ống đứng cổ điển phù hợp mọi vóc dáng.', 'public/images/sp-15.jpg', '29', 'Xám', 22, 3, 3),

('Váy đầm Midi Xếp Ly Thanh Lịch', 690000, 'Thiết kế xếp ly nhẹ nhàng, tôn vòng eo, phù hợp đi làm và dự tiệc nhẹ.', 'public/images/sp-16.jpg', 'S', 'Be', 18, 4, 3),
('Váy đầm Midi Xếp Ly Thanh Lịch', 690000, 'Phiên bản màu đen sang trọng, chất liệu voan lụa có lớp lót.', 'public/images/sp-17.jpg', 'M', 'Đen', 15, 4, 3),
('Váy đầm Suông Cotton Tối Giản', 520000, 'Đầm suông thoải mái, đường cắt tinh gọn mang lại vẻ đẹp thanh thoát.', 'public/images/sp-18.jpg', 'M', 'Hồng pastel', 20, 4, 1),
('Váy đầm Tennis Thể Thao', 460000, 'Chân váy liền quần bảo hộ bên trong, năng động cho các hoạt động ngoài trời.', 'public/images/sp-19.jpg', 'S', 'Trắng', 25, 4, 4),

('Áo khoác Bomber Streetwear', 780000, 'Áo khoác dù 2 lớp chống gió nhẹ, bo cổ tay co giãn.', 'public/images/sp-20.jpg', 'L', 'Đen', 17, 5, 2),
('Áo khoác Bomber Streetwear', 780000, 'Màu xanh rêu cá tính, túi khóa kéo tiện dụng.', 'public/images/sp-21.jpg', 'XL', 'Xanh rêu', 12, 5, 2),
('Áo khoác Blazer Công Sở', 950000, 'Blazer 1 khuy dáng suông hiện đại, tôn phong thái chuyên nghiệp.', 'public/images/sp-22.jpg', 'M', 'Be', 14, 5, 3),
('Áo khoác Gió Thể Thao UV', 540000, 'Siêu nhẹ, chống tia UV và kháng nước nhẹ, có mũ trùm tiện lợi.', 'public/images/sp-23.jpg', 'L', 'Xám', 30, 5, 4),
('Áo khoác Cardigan Len Mỏng', 620000, 'Len dệt kim mềm mại, phong cách tối giản dễ khoác ngoài.', 'public/images/sp-24.jpg', 'M', 'Nâu', 16, 5, 1);

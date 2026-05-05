-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: localhost
-- Thời gian đã tạo: Th4 18, 2026 lúc 05:36 AM
-- Phiên bản máy phục vụ: 10.4.28-MariaDB
-- Phiên bản PHP: 8.0.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `aura`
--
CREATE DATABASE IF NOT EXISTS `aura` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `aura`;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_don_hang`
--

CREATE TABLE `chi_tiet_don_hang` (
  `id_chi_tiet` int(11) NOT NULL,
  `id_don_hang` int(11) NOT NULL,
  `id_variant` int(11) NOT NULL,
  `giaThueTaiThoiDiem` int(11) NOT NULL,
  `ngayThue` date DEFAULT NULL,
  `ngayTraDuKien` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_don_hang`
--

INSERT INTO `chi_tiet_don_hang` (`id_chi_tiet`, `id_don_hang`, `id_variant`, `giaThueTaiThoiDiem`, `ngayThue`, `ngayTraDuKien`) VALUES
(1, 8, 32, 180000, '2026-04-30', '2026-04-30'),
(2, 8, 31, 350000, '2026-05-02', '2026-05-02'),
(3, 9, 32, 180000, '2026-04-23', '2026-04-23'),
(4, 16, 31, 350000, '2026-04-15', '2026-04-15'),
(5, 17, 28, 110000, '2026-05-08', '2026-05-08'),
(6, 18, 31, 350000, '2026-05-09', '2026-05-10'),
(7, 19, 23, 120000, '2026-05-09', '2026-05-09'),
(8, 20, 31, 350000, '2026-04-24', '2026-04-24'),
(9, 23, 26, 100000, '2026-04-17', '2026-04-18'),
(10, 23, 23, 120000, '2026-04-17', '2026-04-18'),
(11, 24, 29, 300000, '2026-04-17', '2026-04-18'),
(12, 25, 17, 200000, '2026-04-17', '2026-04-18'),
(13, 26, 16, 150000, '2026-04-17', '2026-04-19'),
(14, 27, 25, 210000, '2026-04-10', '2026-04-11'),
(15, 28, 31, 350000, '2026-04-18', '2026-04-18'),
(16, 29, 30, 300000, '2026-04-18', '2026-04-19'),
(17, 30, 26, 100000, '2026-04-18', '2026-04-20'),
(18, 31, 29, 300000, '2026-04-18', '2026-04-18'),
(19, 32, 26, 100000, '2026-04-19', '2026-04-19');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `dia_chi_giao_hang`
--

CREATE TABLE `dia_chi_giao_hang` (
  `id_dia_chi` int(11) NOT NULL,
  `tenDangNhap` varchar(50) NOT NULL,
  `hoTenNguoiNhan` varchar(100) NOT NULL,
  `soDienThoai` varchar(15) NOT NULL,
  `diaChiChiTiet` text NOT NULL,
  `is_default` tinyint(1) DEFAULT 0 COMMENT '1 là địa chỉ mặc định'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `don_hang`
--

CREATE TABLE `don_hang` (
  `id_don_hang` int(11) NOT NULL,
  `tenDangNhap` varchar(50) NOT NULL,
  `hinhThucDat` enum('Online','TaiTiem') NOT NULL DEFAULT 'Online',
  `phuongThucNhan` enum('TaiTiem','GiaoHang') NOT NULL DEFAULT 'TaiTiem',
  `ngayTao` datetime DEFAULT current_timestamp(),
  `ngayThue` date NOT NULL,
  `ngayTraDuKien` date NOT NULL,
  `ngayTraThucTe` date DEFAULT NULL,
  `tongTienThue` int(11) DEFAULT 0,
  `tienCoc` int(11) DEFAULT 0,
  `loaiCoc` enum('TienMat','GiayTo') NOT NULL DEFAULT 'TienMat',
  `trangThaiCoc` enum('ChuaCoc','DaNhanCoc','DaHoanCoc') NOT NULL DEFAULT 'ChuaCoc',
  `tienPhat` int(11) DEFAULT 0,
  `trangThai` enum('ChoXacNhanCoc','DaDuyet','DangThue','DaTra','QuaHan','DaHuy') DEFAULT 'ChoXacNhanCoc',
  `ghiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `don_hang`
--

INSERT INTO `don_hang` (`id_don_hang`, `tenDangNhap`, `hinhThucDat`, `phuongThucNhan`, `ngayTao`, `ngayThue`, `ngayTraDuKien`, `ngayTraThucTe`, `tongTienThue`, `tienCoc`, `loaiCoc`, `trangThaiCoc`, `tienPhat`, `trangThai`, `ghiChu`) VALUES
(1, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-10 10:00:00', '2026-04-15', '2026-04-18', '2026-04-14', 450000, 200000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'Khách hàng: Nguyễn Văn A\nSĐT: 0901234567\nĐến lấy tại cửa hàng'),
(2, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-09 14:30:00', '2026-04-12', '2026-04-14', '2026-04-14', 150000, 100000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'Khách hàng: Trần Thị B\nSĐT: 0987654321\nĐã chuyển khoản cọc'),
(3, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-08 09:15:00', '2026-04-09', '2026-04-11', NULL, 350000, 150000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'Khách hàng: Lê Văn C\nSĐT: 0912345678'),
(4, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-05 16:45:00', '2026-04-06', '2026-04-08', NULL, 210000, 100000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'Đã trả đồ đủ, tình trạng đồ tốt'),
(5, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-11 08:00:00', '2026-04-20', '2026-04-22', NULL, 500000, 250000, 'TienMat', 'ChuaCoc', 0, 'DaHuy', 'Khách báo hủy do đổi lịch trình'),
(8, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-12 22:49:01', '2026-04-30', '2026-05-02', '2026-04-14', 530000, 265000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'NHẬN ĐỒ: Nhận tại cửa hàng | Tên: Mỹ lệ | SĐT: 0352261327 | ĐC: Tại tiệm: 1267 Phạm Văn Đồng, Thủ Đức, TP HCM | Phí ship: 0 VNĐ | Thanh toán: Chuyển khoản (Đã thanh toán trước) | Ghi chú: '),
(9, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-12 23:58:48', '2026-04-23', '2026-04-23', '2026-04-13', 180000, 90000, 'TienMat', 'ChuaCoc', 20003, 'DaTra', 'NHẬN ĐỒ: Nhận tại cửa hàng | Tên: myle | SĐT: 0352261327 | ĐC: Tại tiệm: 1267 Phạm Văn Đồng, Thủ Đức, TP HCM | Phí ship: 0 VNĐ | Thanh toán: Chuyển khoản (Đã thanh toán trước) | Ghi chú: '),
(16, 'Mỹ Lệ', 'Online', 'TaiTiem', '2026-04-13 22:44:09', '2026-04-15', '2026-04-15', '2026-04-13', 350000, 175000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'NHẬN ĐỒ: Nhận tại cửa hàng | Tên: myle | SĐT: 0352261327 | ĐC: Tại tiệm: 1267 Phạm Văn Đồng, Thủ Đức, TP HCM | Phí ship: 0 VNĐ | Thanh toán: Chuyển khoản (Đã thanh toán trước) | Ghi chú: '),
(17, 'Mỹ Lệ', 'Online', 'TaiTiem', '2026-04-13 23:01:15', '2026-05-08', '2026-05-08', NULL, 110000, 330000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'NHẬN ĐỒ: Nhận tại cửa hàng | Tên: ml | SĐT: 0352261327 | ĐC: Tại tiệm: 1267 Phạm Văn Đồng, Thủ Đức, TP HCM | Phí ship: 0đ | Tổng: 440,000đ | Thanh toán: Chuyển khoản (Bắt buộc) | Ghi chú: '),
(18, 'Mỹ Lệ', 'Online', 'TaiTiem', '2026-04-13 23:08:32', '2026-05-09', '2026-05-10', '2026-04-14', 700000, 1050000, 'TienMat', 'ChuaCoc', 0, 'DaTra', 'NHẬN ĐỒ: Giao hàng tận nơi | Tên: myle | SĐT: 0352261327 | ĐC:  | Phí ship: 30,000đ | Tổng: 1,780,000đ | Thanh toán: Chuyển khoản (Đã thanh toán trước) | Ghi chú: '),
(19, 'user@gmail.com', 'Online', 'TaiTiem', '2026-04-14 09:27:55', '2026-05-09', '2026-05-09', '2026-04-14', 120000, 360000, 'TienMat', 'ChuaCoc', 300000, 'DaHuy', 'NHẬN ĐỒ: Giao hàng tận nơi\nTên: myle\nSĐT: 0352261327\nĐC: \nPhí ship: 30,000 VNĐ\nTổng cộng: 510,000 VNĐ\nThanh toán: COD (Tiền mặt)\nGhi chú thêm: '),
(20, 'admin@gmail.com', 'Online', 'TaiTiem', '2026-04-15 10:59:31', '2026-04-24', '2026-04-24', '2026-04-17', 350000, 1050000, 'TienMat', 'ChuaCoc', 50000, 'DaTra', 'NHẬN ĐỒ: Nhận tại cửa hàng\nTên: ml\nSĐT: 0352261327\nĐC: Tại tiệm: 1267 Phạm Văn Đồng, Thủ Đức, TP HCM\nPhí ship: 0 VNĐ\nTổng cộng: 1,400,000 VNĐ\nThanh toán: Chuyển khoản (Đã thanh toán trước)\nGhi chú thêm: \n'),
(21, '0352261327', 'Online', 'TaiTiem', '2026-04-17 05:07:41', '2026-04-17', '2026-04-18', '2026-04-17', 650000, 300000, 'TienMat', 'DaHoanCoc', 0, 'DaTra', ''),
(22, '0352261327', 'Online', 'TaiTiem', '2026-04-17 05:08:07', '2026-04-17', '2026-04-18', NULL, 220000, 100001, 'TienMat', 'ChuaCoc', 0, 'DangThue', ''),
(23, '0352261327', 'Online', 'TaiTiem', '2026-04-17 05:12:08', '2026-04-17', '2026-04-18', NULL, 220000, 100001, 'TienMat', 'ChuaCoc', 0, 'DangThue', ''),
(24, '0352261327', 'Online', 'TaiTiem', '2026-04-17 05:12:39', '2026-04-17', '2026-04-18', '2026-04-17', 300000, 600000, 'TienMat', 'DaHoanCoc', 30000, 'DaTra', '\n[Phạt: 30,000đ - Lý do: bị rách phần lai quần]'),
(25, '0352261327', 'Online', 'TaiTiem', '2026-04-17 10:23:25', '2026-04-17', '2026-04-18', NULL, 200000, 400000, 'TienMat', 'ChuaCoc', 0, 'DangThue', ''),
(26, '0352261327', 'TaiTiem', 'TaiTiem', '2026-04-17 10:53:28', '2026-04-17', '2026-04-19', NULL, 300000, 0, 'GiayTo', 'DaNhanCoc', 0, 'DangThue', ''),
(27, '0352261327', 'TaiTiem', 'TaiTiem', '2026-04-17 10:53:56', '2026-04-10', '2026-04-11', '2026-04-17', 210000, 0, 'GiayTo', 'DaHoanCoc', 40000, 'DaTra', ''),
(28, 'user@gmail.com', 'Online', 'GiaoHang', '2026-04-17 16:08:19', '2026-04-18', '2026-04-18', NULL, 350000, 1050000, 'TienMat', 'DaNhanCoc', 0, 'DangThue', 'Tên: ml\nSĐT: 0352261327\nĐC: \nPhí ship: 30,000đ\nLời nhắn: '),
(29, '0352261327', 'TaiTiem', 'TaiTiem', '2026-04-18 05:07:54', '2026-04-18', '2026-04-19', NULL, 300000, 0, 'GiayTo', 'DaNhanCoc', 0, 'DangThue', ''),
(30, '0352261327', 'TaiTiem', 'TaiTiem', '2026-04-18 05:17:53', '2026-04-18', '2026-04-20', NULL, 200000, 0, 'GiayTo', 'DaNhanCoc', 0, 'DangThue', ''),
(31, 'user@gmail.com', 'Online', 'GiaoHang', '2026-04-18 10:19:19', '2026-04-18', '2026-04-18', NULL, 300000, 900000, 'TienMat', 'ChuaCoc', 0, 'ChoXacNhanCoc', 'Tên: Trần Châu Chấu\nSĐT: 0336655748\nĐC: 2a bình chiểu, thủ đức\nPhí ship: 30,000đ\nLời nhắn: '),
(32, 'user@gmail.com', 'Online', 'GiaoHang', '2026-04-18 10:29:14', '2026-04-19', '2026-04-19', NULL, 100000, 300000, 'TienMat', 'DaNhanCoc', 0, 'DaDuyet', 'Tên: Trần Châu Chấu\nSĐT: 0336655748\nĐC: 345 vo van ngan\nPhí ship: 30,000đ\nLời nhắn: ');

--
-- Bẫy `don_hang`
--
DELIMITER $$
CREATE TRIGGER `cap_nhat_kho_khi_thue_tra` AFTER UPDATE ON `don_hang` FOR EACH ROW BEGIN
    IF NEW.trangThai = 'DangThue' AND OLD.trangThai != 'DangThue' THEN
        UPDATE quanao_variants v
        JOIN chi_tiet_don_hang ct ON v.id_variant = ct.id_variant
        SET v.soLuong_CoSan = v.soLuong_CoSan - 1,
            v.soLuong_DangThue = v.soLuong_DangThue + 1
        WHERE ct.id_don_hang = NEW.id_don_hang;
    END IF;
    IF NEW.trangThai = 'DaTra' AND OLD.trangThai != 'DaTra' THEN
        UPDATE quanao_variants v
        JOIN chi_tiet_don_hang ct ON v.id_variant = ct.id_variant
        SET v.soLuong_DangThue = v.soLuong_DangThue - 1,
            v.soLuong_BaoTri = v.soLuong_BaoTri + 1
        WHERE ct.id_don_hang = NEW.id_don_hang;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lich_thue`
--

CREATE TABLE `lich_thue` (
  `id_thue` int(11) NOT NULL,
  `maQuanAo` varchar(10) NOT NULL,
  `ngayThue` date NOT NULL,
  `tenDangNhap` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `lich_thue`
--

INSERT INTO `lich_thue` (`id_thue`, `maQuanAo`, `ngayThue`, `tenDangNhap`) VALUES
(3, 'QA03', '2026-04-05', 'user@gmail.com');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `loaiqa`
--

CREATE TABLE `loaiqa` (
  `maLoaiQuanAo` varchar(10) NOT NULL,
  `tenLoaiQuanAo` varchar(255) NOT NULL,
  `hinhLoaiQuanAo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `loaiqa`
--

INSERT INTO `loaiqa` (`maLoaiQuanAo`, `tenLoaiQuanAo`, `hinhLoaiQuanAo`) VALUES
('L01', 'Đồ đám tiệc', 'L01'),
('L02', 'Đồ đi biển', 'b4.webp'),
('L03', 'Vest nam/ nữ', ''),
('L04', 'Đồ check-in', ''),
('L05', 'Áo dài', '');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `mau_sac`
--

CREATE TABLE `mau_sac` (
  `maMau` varchar(20) NOT NULL,
  `tenMau` varchar(50) NOT NULL,
  `maHex` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `mau_sac`
--

INSERT INTO `mau_sac` (`maMau`, `tenMau`, `maHex`) VALUES
('BLACK', 'Màu Đen', '#000000'),
('CL01', 'Hồng Pastel', '#ffd1dc'),
('CL02', 'Xanh Navy', '#000080'),
('RED', 'Màu Đỏ', '#ff0000'),
('WHITE', 'Màu Trắng', '#ffffff');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoidung`
--

CREATE TABLE `nguoidung` (
  `id_user` int(11) NOT NULL,
  `tenDangNhap` varchar(50) NOT NULL,
  `hoTen` varchar(255) DEFAULT NULL,
  `matKhau` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL,
  `quyen` enum('admin','user') NOT NULL DEFAULT 'user',
  `soDienThoai` varchar(15) DEFAULT NULL,
  `gioiTinh` enum('Nam','Nữ','Khác') DEFAULT NULL,
  `ngaySinh` date DEFAULT NULL,
  `anhDaiDien` varchar(255) DEFAULT 'default_avatar.png',
  `diaChi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoidung`
--

INSERT INTO `nguoidung` (`id_user`, `tenDangNhap`, `hoTen`, `matKhau`, `email`, `quyen`, `soDienThoai`, `gioiTinh`, `ngaySinh`, `anhDaiDien`, `diaChi`) VALUES
(1, 'admin@gmail.com', 'Users', 'Aura@Admin99', 'admin@gmail.com', 'admin', '012345678', 'Nam', '2026-02-12', 't6.webp', 'tổ 5, 56,tổ7'),
(2, 'user@gmail.com', 'Trần Châu Chấu', 'Aura@Admin91', 'user@gmail.com', 'user', '0336655748', NULL, NULL, 'default_avatar.png', '345 vo van ngan'),
(3, 'caohuy15112020@gmail.com', NULL, 'Caohuy1234_', 'caohuy15112020@gmail.com', 'user', '0987654321', NULL, NULL, 'default_avatar.png', '33 tổ 3'),
(7, 'Cao Huy Hoàng', 'Cao Huy Hoàng', 'Caohuy12121@', 'caohuy141111@gmail.com', 'user', '0123456789', 'Nam', '2005-04-12', 't6.webp', '212, tổ 4, ấp xuân, thủ đức, hồ chí mình'),
(8, 'Mỹ Lệ', NULL, 'Myle@123', 'tranthimyle0510@gmail.com', 'user', NULL, NULL, NULL, 'default_avatar.png', NULL),
(9, '0352261327', 'Mai Linh', '2a05aee0b295c7d027fdc71d9e30889f', '', 'user', '0352261327', NULL, NULL, 'default_avatar.png', '');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `quanao`
--

CREATE TABLE `quanao` (
  `maQuanAo` varchar(10) NOT NULL,
  `tenQuanAo` varchar(255) NOT NULL,
  `hinhQuanAo` varchar(50) NOT NULL,
  `mauSac` varchar(50) DEFAULT NULL,
  `thuongHieu` varchar(100) DEFAULT NULL,
  `giaQuanAo` int(11) NOT NULL,
  `namSanXuat` int(11) NOT NULL,
  `tinhTrang` enum('Kinh Doanh','Ngừng Kinh Doanh') NOT NULL DEFAULT 'Kinh Doanh',
  `moTa` text DEFAULT NULL,
  `maLoaiQuanAo` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `quanao`
--

INSERT INTO `quanao` (`maQuanAo`, `tenQuanAo`, `hinhQuanAo`, `mauSac`, `thuongHieu`, `giaQuanAo`, `namSanXuat`, `tinhTrang`, `moTa`, `maLoaiQuanAo`) VALUES
('QA07', 'Váy Dạ Hội Đuôi Cáo', 'aodainumautrang.jpg', '#ffd700', 'Luxury Queen', 2500000, 2024, 'Kinh Doanh', 'Thiết kế sang trọng với dáng đuôi cá ôm sát.', 'L01'),
('QA22', 'Váy lụa dự tiệc', 't6.webp', '#ecd0a7', 'Silkdress', 150000, 2026, 'Kinh Doanh', NULL, 'L01'),
('QA23', 'Váy dự tiệc đỏ quý phái', 't4.webp', '#d11010', 'Ononmade', 200000, 2026, 'Kinh Doanh', NULL, 'L01'),
('QA24', 'Váy đính đá dự tiệc sang chảnh', 't1.jpeg', '#141414', 'Silkdress', 200000, 2026, 'Kinh Doanh', NULL, 'L01'),
('QA25', 'Váy dạ cao cấp', 't3.jpeg', '#fbf3e5', 'Váy dạ Thiên Châu', 120000, 2026, 'Kinh Doanh', NULL, 'L01'),
('QA26', 'Váy maxi đi biển vải thô', 'b4.webp', '#ffffff', 'Aguja', 210000, 2026, 'Kinh Doanh', NULL, 'L02'),
('QA27', 'Set sơ mi đi biển xinh màu xanh', 'b2.webp', '#a0f2f8', 'BBeach', 100000, 2026, 'Kinh Doanh', NULL, 'L02'),
('QA28', 'Set chụp biển trắng', 'b1.webp', '#fffbf5', 'BBeach', 110000, 2026, 'Kinh Doanh', NULL, 'L02'),
('QA29', 'Vest nam màu be lịch lãm', 'v1.jpeg', '#b59f7d', 'Vest Ngô Hoà', 300000, 2026, 'Kinh Doanh', NULL, 'L03'),
('QA30', 'Bộ vest nam đen lịch sự', 'v2.jpeg', '#080807', 'Vest Ngô Hoà', 350000, 2026, 'Kinh Doanh', NULL, 'L03'),
('QA31', 'Vest nữ công sở xanh đen', 'v4.webp', 'Xanh đen', 'Vest Bảo Ngọc Trần', 180000, 2026, 'Kinh Doanh', NULL, 'L03');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `quanao_variants`
--

CREATE TABLE `quanao_variants` (
  `id_variant` int(11) NOT NULL,
  `maQuanAo` varchar(10) NOT NULL,
  `kichThuoc` varchar(10) NOT NULL,
  `soLuong_CoSan` int(11) NOT NULL DEFAULT 0,
  `soLuong_DangThue` int(11) NOT NULL DEFAULT 0,
  `soLuong_BaoTri` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `quanao_variants`
--

INSERT INTO `quanao_variants` (`id_variant`, `maQuanAo`, `kichThuoc`, `soLuong_CoSan`, `soLuong_DangThue`, `soLuong_BaoTri`) VALUES
(15, 'QA22', 'M', 1, 0, 0),
(16, 'QA22', 'S', 1, 1, 0),
(17, 'QA23', 'M', 1, 1, 0),
(18, 'QA23', 'S', 1, 0, 0),
(19, 'QA23', 'L', 1, 0, 0),
(20, 'QA24', 'M', 1, 0, 0),
(21, 'QA24', 'S', 1, 0, 0),
(22, 'QA24', 'L', 1, 0, 0),
(23, 'QA25', 'M', 1, 0, 1),
(24, 'QA26', 'M', 1, 0, 0),
(25, 'QA26', 'S', 1, -1, 2),
(26, 'QA27', 'M', 0, 3, 0),
(27, 'QA27', 'S', 1, 0, 0),
(28, 'QA28', 'M', 0, 0, 1),
(29, 'QA29', 'M', 1, -1, 2),
(30, 'QA29', 'XL', 1, 1, 0),
(31, 'QA30', 'M', -3, 2, 2),
(32, 'QA31', 'S', 0, 0, 1),
(33, 'QA31', 'M', 1, 0, 0);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD PRIMARY KEY (`id_chi_tiet`),
  ADD KEY `id_don_hang` (`id_don_hang`),
  ADD KEY `id_variant` (`id_variant`);

--
-- Chỉ mục cho bảng `dia_chi_giao_hang`
--
ALTER TABLE `dia_chi_giao_hang`
  ADD PRIMARY KEY (`id_dia_chi`),
  ADD KEY `tenDangNhap` (`tenDangNhap`);

--
-- Chỉ mục cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD PRIMARY KEY (`id_don_hang`),
  ADD KEY `tenDangNhap` (`tenDangNhap`);

--
-- Chỉ mục cho bảng `loaiqa`
--
ALTER TABLE `loaiqa`
  ADD PRIMARY KEY (`maLoaiQuanAo`);

--
-- Chỉ mục cho bảng `mau_sac`
--
ALTER TABLE `mau_sac`
  ADD PRIMARY KEY (`maMau`);

--
-- Chỉ mục cho bảng `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `tenDangNhap` (`tenDangNhap`);

--
-- Chỉ mục cho bảng `quanao`
--
ALTER TABLE `quanao`
  ADD PRIMARY KEY (`maQuanAo`),
  ADD KEY `fk_quanao_loai` (`maLoaiQuanAo`);

--
-- Chỉ mục cho bảng `quanao_variants`
--
ALTER TABLE `quanao_variants`
  ADD PRIMARY KEY (`id_variant`),
  ADD KEY `maQuanAo` (`maQuanAo`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  MODIFY `id_chi_tiet` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT cho bảng `dia_chi_giao_hang`
--
ALTER TABLE `dia_chi_giao_hang`
  MODIFY `id_dia_chi` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  MODIFY `id_don_hang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT cho bảng `nguoidung`
--
ALTER TABLE `nguoidung`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `quanao_variants`
--
ALTER TABLE `quanao_variants`
  MODIFY `id_variant` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `chi_tiet_don_hang`
--
ALTER TABLE `chi_tiet_don_hang`
  ADD CONSTRAINT `fk_chitiet_donhang` FOREIGN KEY (`id_don_hang`) REFERENCES `don_hang` (`id_don_hang`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_chitiet_variant` FOREIGN KEY (`id_variant`) REFERENCES `quanao_variants` (`id_variant`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `dia_chi_giao_hang`
--
ALTER TABLE `dia_chi_giao_hang`
  ADD CONSTRAINT `dia_chi_giao_hang_ibfk_1` FOREIGN KEY (`tenDangNhap`) REFERENCES `nguoidung` (`tenDangNhap`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `don_hang`
--
ALTER TABLE `don_hang`
  ADD CONSTRAINT `fk_donhang_nguoidung` FOREIGN KEY (`tenDangNhap`) REFERENCES `nguoidung` (`tenDangNhap`) ON DELETE CASCADE;

--
-- Các ràng buộc cho bảng `quanao`
--
ALTER TABLE `quanao`
  ADD CONSTRAINT `fk_quanao_loai` FOREIGN KEY (`maLoaiQuanAo`) REFERENCES `loaiqa` (`maLoaiQuanAo`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `quanao_variants`
--
ALTER TABLE `quanao_variants`
  ADD CONSTRAINT `quanao_variants_ibfk_1` FOREIGN KEY (`maQuanAo`) REFERENCES `quanao` (`maQuanAo`) ON DELETE CASCADE;

--
-- Bảng tin nhắn chat giữa khách hàng và admin
--
CREATE TABLE IF NOT EXISTS `tin_nhan` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `tenDangNhap` VARCHAR(100) NOT NULL COMMENT 'Tên đăng nhập khách hàng (chủ hội thoại)',
  `nguoiGui` VARCHAR(100) NOT NULL COMMENT 'Người gửi: tenDangNhap khách hoặc "admin"',
  `noiDung` TEXT NOT NULL,
  `thoiGian` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `daDoc` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_tenDangNhap` (`tenDangNhap`),
  KEY `idx_thoiGian` (`thoiGian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

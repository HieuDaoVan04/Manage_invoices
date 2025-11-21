-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th10 14, 2025 lúc 06:56 AM
-- Phiên bản máy phục vụ: 10.4.32-MariaDB
-- Phiên bản PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `quanlybanhang`
--
CREATE DATABASE IF NOT EXISTS `quanlybanhang` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_vietnamese_ci;
USE `quanlybanhang`;

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chitiethoadon`
--

CREATE TABLE `chitiethoadon` (
  `MaCTHD` int(11) NOT NULL,
  `MaHD` int(11) NOT NULL,
  `MaSP` varchar(50) NOT NULL,
  `SL` int(11) NOT NULL,
  `GiaBan` decimal(18,2) NOT NULL,
  `GiaNhap` decimal(18,2) NOT NULL,
  `ThanhTien` decimal(18,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `chitiethoadon`
--

INSERT INTO `chitiethoadon` (`MaCTHD`, `MaHD`, `MaSP`, `SL`, `GiaBan`, `GiaNhap`, `ThanhTien`) VALUES
(49, 48, 'SP004', 1, 1800000.00, 100000.00, 1800000.00),
(50, 49, 'SP002', 2, 600000.00, 100000.00, 1200000.00),
(51, 50, 'SP007', 1, 200000.00, 100000.00, 200000.00),
(52, 51, 'SP004', 1, 1800000.00, 100000.00, 1800000.00),
(53, 52, 'SP007', 1, 200000.00, 100000.00, 200000.00);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `doitac`
--

CREATE TABLE `doitac` (
  `MaDT` varchar(50) NOT NULL,
  `TenDT` varchar(255) NOT NULL,
  `Loai` enum('KH','NCC') NOT NULL COMMENT 'Loại đối tác: KH (Khách hàng) hoặc NCC (Nhà cung cấp)',
  `DiaChi` varchar(255) DEFAULT NULL,
  `SDT` varchar(20) NOT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `GhiChu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `doitac`
--

INSERT INTO `doitac` (`MaDT`, `TenDT`, `Loai`, `DiaChi`, `SDT`, `Email`, `GhiChu`) VALUES
('KH001', 'Công Ty AB1', 'KH', '', '1234567890', '', ''),
('KH002', 'Công Ty AB2', 'KH', '', '1234567890', '', ''),
('KH005', 'Nguyễn Văn Thắng', 'KH', NULL, '0901112223', NULL, NULL),
('KH007', 'Dự án Xây Dựng Số 1', 'KH', NULL, '0904445556', NULL, NULL),
('NCC001', 'Công ty Cung Cấp Gạch A', 'NCC', NULL, '0912345678', NULL, NULL),
('NCC002', 'Công ty Xi Măng Miền Nam', 'NCC', NULL, '0987654321', NULL, NULL),
('NCC003', 'Công Ty Accc', 'NCC', '', '12345678901', '', ''),
('NCC004', 'Công Ty Accc22', 'NCC', '', '1234567890', '', '');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `hoadon`
--

CREATE TABLE `hoadon` (
  `MaHD` int(11) NOT NULL,
  `LoaiHD` enum('Bán','Nhập') NOT NULL,
  `MaHD_Text` varchar(50) DEFAULT NULL,
  `MaDT` varchar(50) DEFAULT NULL,
  `NgayLap` datetime NOT NULL DEFAULT current_timestamp(),
  `MaNV` varchar(10) DEFAULT NULL,
  `TrangThai` enum('Đã thanh toán','Đang chờ xác nhận','Hủy') DEFAULT NULL,
  `TongTien` decimal(18,2) DEFAULT NULL,
  `NgayHoanTat` datetime DEFAULT NULL,
  `GiaNhap` decimal(18,2) DEFAULT NULL,
  `GhiChu` text DEFAULT NULL,
  `NgayCapNhat` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `hoadon`
--

INSERT INTO `hoadon` (`MaHD`, `LoaiHD`, `MaHD_Text`, `MaDT`, `NgayLap`, `MaNV`, `TrangThai`, `TongTien`, `NgayHoanTat`, `GiaNhap`, `GhiChu`, `NgayCapNhat`) VALUES
(48, 'Bán', 'HD0048', 'KH002', '2025-11-13 23:02:44', 'NV001', 'Đã thanh toán', 1800000.00, NULL, 100000.00, NULL, '2025-11-13 23:02:57'),
(49, 'Bán', 'HD0049', 'KH007', '2025-11-13 23:03:23', 'NV001', 'Đã thanh toán', 1200000.00, NULL, 200000.00, NULL, '2025-11-13 23:03:27'),
(50, 'Bán', 'HD0050', 'KH001', '2025-11-14 00:48:47', 'NV002', 'Đang chờ xác nhận', 200000.00, NULL, 100000.00, NULL, '2025-11-14 00:48:47'),
(51, 'Bán', 'HD0051', 'KH007', '2025-11-14 12:01:51', 'NV001', 'Đã thanh toán', 1800000.00, NULL, 100000.00, NULL, '2025-11-14 12:02:01'),
(52, 'Bán', 'HD0052', 'KH002', '2025-11-14 12:02:26', 'NV001', 'Đang chờ xác nhận', 200000.00, NULL, 100000.00, NULL, '2025-11-14 12:02:26');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `khosanpham`
--

CREATE TABLE `khosanpham` (
  `MaSP` varchar(50) NOT NULL,
  `TenSP` varchar(255) DEFAULT NULL,
  `SL` int(11) DEFAULT NULL,
  `DV` varchar(50) DEFAULT NULL,
  `HA` varchar(255) DEFAULT NULL,
  `NgayNhap` date DEFAULT NULL,
  `GiaNhap` decimal(18,2) DEFAULT NULL,
  `GiaBan` decimal(18,2) DEFAULT NULL,
  `GhiChu` varchar(500) DEFAULT NULL,
  `MaDT_NCC` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `khosanpham`
--

INSERT INTO `khosanpham` (`MaSP`, `TenSP`, `SL`, `DV`, `HA`, `NgayNhap`, `GiaNhap`, `GiaBan`, `GhiChu`, `MaDT_NCC`) VALUES
('SP001', 'Gạch Ốp Lát 60x60', 300, 'Viên', '0', '2025-11-09', 10000.00, 12000.00, '', 'NCC001'),
('SP002', 'Cát Xây Dựng Vàng', 100, 'Tấn', '0', '2025-11-09', 100000.00, 600000.00, '', 'NCC001'),
('SP003', 'Xi Măng Holcim', 98, 'Bao', '0', '2025-11-09', 80000.00, 95000.00, '', 'NCC002'),
('SP004', 'Thép Xây Dựng phi 16', 98, 'Cây', '0', '2025-11-09', 100000.00, 1800000.00, '', 'NCC001'),
('SP007', 'ádjasyds8a98', 89, 'viên', '0', '2025-11-13', 100000.00, 200000.00, '', 'NCC003');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `lichsuhoatdong`
--

CREATE TABLE `lichsuhoatdong` (
  `LogID` int(11) NOT NULL,
  `MaNV` varchar(10) DEFAULT NULL,
  `ThoiGian` timestamp NOT NULL DEFAULT current_timestamp(),
  `LoaiHanhDong` varchar(50) DEFAULT NULL,
  `ChiTiet` text DEFAULT NULL,
  `Link` varchar(255) DEFAULT NULL,
  `BanAnh` longtext DEFAULT NULL,
  `BanSau` longtext DEFAULT NULL,
  `TrangThai` varchar(20) DEFAULT NULL,
  `TrangThaiXem` enum('Chua xem','Da xem') DEFAULT NULL,
  `MucDo` enum('Info','Warning','Error','Success') DEFAULT 'Info'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `lichsuhoatdong`
--

INSERT INTO `lichsuhoatdong` (`LogID`, `MaNV`, `ThoiGian`, `LoaiHanhDong`, `ChiTiet`, `Link`, `BanAnh`, `BanSau`, `TrangThai`, `TrangThaiXem`, `MucDo`) VALUES
(1, 'NV001', '2025-11-14 04:07:30', 'Đăng nhập', 'Tài khoản Nguyễn Văn A đã đăng nhập thành công.', NULL, NULL, NULL, NULL, NULL, 'Success'),
(2, 'NV001', '2025-11-14 04:07:38', 'Đăng xuất', 'Tài khoản Nguyễn Văn A đã đăng xuất.', NULL, NULL, NULL, NULL, NULL, 'Info'),
(3, 'NV002', '2025-11-14 04:07:46', 'Đăng nhập', 'Tài khoản Nguyễn Văn Kho đã đăng nhập thành công.', NULL, NULL, NULL, NULL, NULL, 'Success'),
(4, 'NV002', '2025-11-14 04:08:13', 'Đăng xuất', 'Tài khoản Nguyễn Văn Kho đã đăng xuất.', NULL, NULL, NULL, NULL, NULL, 'Info'),
(5, 'NV001', '2025-11-14 04:08:19', 'Đăng nhập', 'Tài khoản Nguyễn Văn A đã đăng nhập thành công.', NULL, NULL, NULL, NULL, NULL, 'Success'),
(6, 'NV001', '2025-11-14 04:38:57', 'Đăng xuất', 'Tài khoản Nguyễn Văn A đã đăng xuất.', NULL, NULL, NULL, NULL, NULL, 'Info'),
(7, 'NV002', '2025-11-14 04:39:04', 'Đăng nhập', 'Tài khoản Nguyễn Văn Kho đã đăng nhập thành công.', NULL, NULL, NULL, NULL, NULL, 'Success'),
(8, 'NV002', '2025-11-14 04:39:22', 'Đăng xuất', 'Tài khoản Nguyễn Văn Kho đã đăng xuất.', NULL, NULL, NULL, NULL, NULL, 'Info'),
(9, 'NV001', '2025-11-14 04:39:25', 'Đăng nhập', 'Tài khoản Nguyễn Văn A đã đăng nhập thành công.', NULL, NULL, NULL, NULL, NULL, 'Success');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nhanvien`
--

CREATE TABLE `nhanvien` (
  `MaNV` varchar(10) NOT NULL,
  `TenNV` varchar(100) DEFAULT NULL,
  `GioiTinh` enum('Nam','Nữ','Khác') DEFAULT NULL,
  `NgaySinh` date DEFAULT NULL,
  `SDT` varchar(20) DEFAULT NULL,
  `DiaChi` varchar(255) DEFAULT NULL,
  `Email` varchar(100) DEFAULT NULL,
  `HinhAnh` varchar(255) DEFAULT NULL,
  `ChucVu` varchar(50) DEFAULT NULL,
  `NgayVaoLam` date DEFAULT NULL,
  `LuongCoBan` decimal(10,2) DEFAULT NULL,
  `TrangThai` enum('Đang làm','Nghỉ việc') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `nhanvien`
--

INSERT INTO `nhanvien` (`MaNV`, `TenNV`, `GioiTinh`, `NgaySinh`, `SDT`, `DiaChi`, `Email`, `HinhAnh`, `ChucVu`, `NgayVaoLam`, `LuongCoBan`, `TrangThai`, `created_at`, `updated_at`) VALUES
('NV001', 'Nguyễn Văn A', '', '0000-00-00', '', '', '1@gmail.com', '', 'Quản Lý', '2025-11-13', 0.00, 'Đang làm', '2025-11-13 14:44:27', '2025-11-13 14:44:27'),
('NV002', 'Nguyễn Văn Kho', 'Nam', '0000-00-00', '', '', '2@gmail.com', '', 'Nhân Viên Kho', '2025-11-13', 0.00, 'Đang làm', '2025-11-13 16:33:54', '2025-11-13 16:33:54');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `taikhoan`
--

CREATE TABLE `taikhoan` (
  `MaTK` int(11) NOT NULL,
  `TenDangNhap` varchar(50) NOT NULL,
  `MatKhauHash` varchar(255) NOT NULL,
  `MaNV` varchar(10) DEFAULT NULL,
  `ChucVu` varchar(50) DEFAULT NULL,
  `Quyen` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL,
  `TrangThai` enum('Active','Inactive') DEFAULT 'Active',
  `LastLogin` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `taikhoan`
--

INSERT INTO `taikhoan` (`MaTK`, `TenDangNhap`, `MatKhauHash`, `MaNV`, `ChucVu`, `Quyen`, `TrangThai`, `LastLogin`, `created_at`) VALUES
(3, 'NV001', '$2y$10$F0IV1UYYkf8YYV5YL7lcM.Aq5uVBv3SByN.04RHIPA3WH.96wU7Ga', 'NV001', 'Quản Lý', NULL, 'Active', '2025-11-14 04:39:25', '2025-11-13 14:44:27'),
(4, 'NV002', '$2y$10$fsJKaDaLFqR.CL1DEGitHeYUsPEOu5OXuQdTb8SyHkPzBSy0RiIPi', 'NV002', 'Nhân Viên Kho', NULL, 'Active', '2025-11-14 04:39:03', '2025-11-13 16:33:54');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `thongbao`
--

CREATE TABLE `thongbao` (
  `ID` int(11) NOT NULL,
  `TieuDe` varchar(255) NOT NULL,
  `NoiDung` text NOT NULL,
  `NguoiTao` varchar(100) NOT NULL,
  `MaNV_Tao` varchar(50) NOT NULL,
  `NgayTao` datetime DEFAULT current_timestamp(),
  `HienThi` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_vietnamese_ci;

--
-- Đang đổ dữ liệu cho bảng `thongbao`
--

INSERT INTO `thongbao` (`ID`, `TieuDe`, `NoiDung`, `NguoiTao`, `MaNV_Tao`, `NgayTao`, `HienThi`) VALUES
(1, 'Báo cáo tuần 1', '12', 'Nguyễn Văn A', 'NV001', '2025-11-14 11:50:54', 1);

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `chitiethoadon`
--
ALTER TABLE `chitiethoadon`
  ADD PRIMARY KEY (`MaCTHD`),
  ADD UNIQUE KEY `uq_chitiethoadon` (`MaHD`,`MaSP`),
  ADD KEY `fk_cthd_kho` (`MaSP`);

--
-- Chỉ mục cho bảng `doitac`
--
ALTER TABLE `doitac`
  ADD PRIMARY KEY (`MaDT`);

--
-- Chỉ mục cho bảng `hoadon`
--
ALTER TABLE `hoadon`
  ADD PRIMARY KEY (`MaHD`),
  ADD UNIQUE KEY `MaHD_Text` (`MaHD_Text`),
  ADD KEY `FK_HoaDon_MaNV` (`MaNV`),
  ADD KEY `FK_HoaDon_MaDT` (`MaDT`);

--
-- Chỉ mục cho bảng `khosanpham`
--
ALTER TABLE `khosanpham`
  ADD PRIMARY KEY (`MaSP`),
  ADD KEY `FK_KhoSanPham_NCC` (`MaDT_NCC`);

--
-- Chỉ mục cho bảng `lichsuhoatdong`
--
ALTER TABLE `lichsuhoatdong`
  ADD PRIMARY KEY (`LogID`),
  ADD KEY `FK_Log_MaNV` (`MaNV`);

--
-- Chỉ mục cho bảng `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD PRIMARY KEY (`MaNV`),
  ADD UNIQUE KEY `Email` (`Email`);

--
-- Chỉ mục cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD PRIMARY KEY (`MaTK`),
  ADD UNIQUE KEY `TenDangNhap` (`TenDangNhap`),
  ADD UNIQUE KEY `MaNV` (`MaNV`);

--
-- Chỉ mục cho bảng `thongbao`
--
ALTER TABLE `thongbao`
  ADD PRIMARY KEY (`ID`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `chitiethoadon`
--
ALTER TABLE `chitiethoadon`
  MODIFY `MaCTHD` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;

--
-- AUTO_INCREMENT cho bảng `hoadon`
--
ALTER TABLE `hoadon`
  MODIFY `MaHD` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT cho bảng `lichsuhoatdong`
--
ALTER TABLE `lichsuhoatdong`
  MODIFY `LogID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `MaTK` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT cho bảng `thongbao`
--
ALTER TABLE `thongbao`
  MODIFY `ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Các ràng buộc cho các bảng đã đổ
--

--
-- Các ràng buộc cho bảng `chitiethoadon`
--
ALTER TABLE `chitiethoadon`
  ADD CONSTRAINT `fk_cthd_hoadon` FOREIGN KEY (`MaHD`) REFERENCES `hoadon` (`MaHD`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cthd_kho` FOREIGN KEY (`MaSP`) REFERENCES `khosanpham` (`MaSP`) ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `hoadon`
--
ALTER TABLE `hoadon`
  ADD CONSTRAINT `FK_HoaDon_MaDT` FOREIGN KEY (`MaDT`) REFERENCES `doitac` (`MaDT`) ON DELETE NO ACTION ON UPDATE CASCADE,
  ADD CONSTRAINT `FK_HoaDon_MaNV` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);

--
-- Các ràng buộc cho bảng `khosanpham`
--
ALTER TABLE `khosanpham`
  ADD CONSTRAINT `FK_KhoSanPham_NCC` FOREIGN KEY (`MaDT_NCC`) REFERENCES `doitac` (`MaDT`) ON DELETE NO ACTION ON UPDATE CASCADE;

--
-- Các ràng buộc cho bảng `lichsuhoatdong`
--
ALTER TABLE `lichsuhoatdong`
  ADD CONSTRAINT `FK_Log_MaNV` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);

--
-- Các ràng buộc cho bảng `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD CONSTRAINT `FK_TaiKhoan_MaNV` FOREIGN KEY (`MaNV`) REFERENCES `nhanvien` (`MaNV`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

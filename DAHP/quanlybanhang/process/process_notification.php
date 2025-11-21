<?php
session_start();

// INCLUDE
include __DIR__ . '/../database/connection.php';
include __DIR__ . '/../includes/log_activity.php';

if (!isset($conn)) {
    $_SESSION['crud_message'] = "Lỗi kết nối cơ sở dữ liệu.";
    $_SESSION['crud_message_type'] = "danger";
    header('Location: ../manage_notifications.php');
    exit();
}

$action = $_REQUEST['action'] ?? '';

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $tieude = trim($_POST['tieude'] ?? '');
    $noidung = trim($_POST['noidung'] ?? '');
    $hienthi = isset($_POST['hienthi']) ? 1 : 0;

    if ($tieude && $noidung) {
        $stmt = $conn->prepare("INSERT INTO thongbao (TieuDe, NoiDung, HienThi, NguoiTao, NgayTao) VALUES (?, ?, ?, ?, NOW())");
        if ($stmt) {
            $nguoi_tao = $_SESSION['TenNV'] ?? 'Admin';
            $stmt->bind_param("ssiss", $tieude, $noidung, $hienthi, $nguoi_tao);
            if ($stmt->execute()) {
                // Ghi lịch sử
                if (isset($_SESSION['MaNV'], $_SESSION['TenNV'])) {
                    log_activity($conn, $_SESSION['MaNV'], $_SESSION['TenNV'], 'Thêm thông báo', "Thêm thông báo: {$tieude}", '../manage_notifications.php', 'Success');
                }
                $_SESSION['crud_message'] = "Thêm thông báo '{$tieude}' thành công!";
                $_SESSION['crud_message_type'] = "success";
            } else {
                $_SESSION['crud_message'] = "Lỗi thêm thông báo: " . $stmt->error;
                $_SESSION['crud_message_type'] = "danger";
            }
            $stmt->close();
        }
    } else {
        $_SESSION['crud_message'] = "Vui lòng nhập tiêu đề và nội dung.";
        $_SESSION['crud_message_type'] = "warning";
    }
} elseif ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $tieude = trim($_POST['tieude'] ?? '');
    $noidung = trim($_POST['noidung'] ?? '');
    $hienthi = isset($_POST['hienthi']) ? 1 : 0;

    if ($id && $tieude && $noidung) {
        $stmt = $conn->prepare("UPDATE thongbao SET TieuDe=?, NoiDung=?, HienThi=? WHERE ID=?");
        if ($stmt) {
            $stmt->bind_param("ssii", $tieude, $noidung, $hienthi, $id);
            if ($stmt->execute()) {
                if (isset($_SESSION['MaNV'], $_SESSION['TenNV'])) {
                    log_activity($conn, $_SESSION['MaNV'], $_SESSION['TenNV'], 'Sửa thông báo', "Sửa thông báo: {$tieude}", '../manage_notifications.php', 'Success');
                }
                $_SESSION['crud_message'] = "Cập nhật thông báo '{$tieude}' thành công!";
                $_SESSION['crud_message_type'] = "success";
            } else {
                $_SESSION['crud_message'] = "Lỗi cập nhật thông báo: " . $stmt->error;
                $_SESSION['crud_message_type'] = "danger";
            }
            $stmt->close();
        }
    } else {
        $_SESSION['crud_message'] = "Vui lòng nhập đầy đủ thông tin.";
        $_SESSION['crud_message_type'] = "warning";
    }
} elseif ($action === 'delete') {
    $id = intval($_GET['id'] ?? 0);
    if ($id) {
        $stmt = $conn->prepare("DELETE FROM thongbao WHERE ID=?");
        if ($stmt) {
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                $_SESSION['crud_message'] = "Xóa thông báo thành công!";
                $_SESSION['crud_message_type'] = "success";
            } else {
                $_SESSION['crud_message'] = "Lỗi xóa thông báo: " . $stmt->error;
                $_SESSION['crud_message_type'] = "danger";
            }
            $stmt->close();
        }
    } else {
        $_SESSION['crud_message'] = "ID thông báo không hợp lệ.";
        $_SESSION['crud_message_type'] = "warning";
    }
} else {
    $_SESSION['crud_message'] = "Yêu cầu không hợp lệ.";
    $_SESSION['crud_message_type'] = "danger";
}

// Redirect về trang quản lý
header('Location: ../manage_notifications.php');
exit();
<?php
// File: process/delete_material.php - Xử lý xóa sản phẩm

// BẮT ĐẦU SESSION: Quan trọng để truyền thông báo Toast
session_start();
$stmt = null; // Khởi tạo an toàn

// 1. Kết nối CSDL
include '../database/connection.php'; 

// 2. Kiểm tra yêu cầu POST và lấy Mã SP
$ma_sp_to_delete = trim($_POST['ma_sp_to_delete'] ?? '');

if ($_SERVER["REQUEST_METHOD"] != "POST" || !isset($_POST['delete_material']) || empty($ma_sp_to_delete)) {
    $_SESSION['crud_message'] = "Truy cập không hợp lệ hoặc thiếu Mã Sản Phẩm.";
    $_SESSION['crud_message_type'] = "warning";
    header('Location: ../materials.php');
    exit();
}

try {
    
    // 3. Chuẩn bị truy vấn DELETE sử dụng Prepared Statements
    $sql = "DELETE FROM khosanpham WHERE MaSP = ?";
    $stmt = $conn->prepare($sql);
    
    // Kiểm tra chuẩn bị truy vấn
    if (!$stmt) {
        $error_message = "Lỗi chuẩn bị truy vấn SQL. Vui lòng kiểm tra câu lệnh SQL. Lỗi chi tiết: " . $conn->error;
        throw new Exception($error_message);
    }
    
    // 4. Bind tham số và Thực thi
    $stmt->bind_param("s", $ma_sp_to_delete);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            // Xóa thành công
            $_SESSION['crud_message'] = "Đã xóa sản phẩm có mã **" . htmlspecialchars($ma_sp_to_delete) . "** khỏi kho hàng thành công!";
            $_SESSION['crud_message_type'] = "success";
        } else {
            // Không tìm thấy/đã bị xóa
            $_SESSION['crud_message'] = "Không tìm thấy sản phẩm có mã **" . htmlspecialchars($ma_sp_to_delete) . "** để xóa.";
            $_SESSION['crud_message_type'] = "warning";
        }
    } else {
        // 5. BẮT LỖI THỰC THI CHI TIẾT
        $error_message = $stmt->error;
        
        if (strpos($error_message, 'foreign key constraint fails') !== false) {
             // Lỗi Khóa Ngoại
             $_SESSION['crud_message'] = 'Lỗi XÓA DỮ LIỆU: Sản phẩm **' . htmlspecialchars($ma_sp_to_delete) . '** đang được sử dụng trong một bảng khác (Foreign Key). Vui lòng kiểm tra lại dữ liệu liên quan.';
             $_SESSION['crud_message_type'] = 'danger';
        } else {
             // Lỗi SQL không xác định
             $_SESSION['crud_message'] = 'Lỗi SQL KHÔNG XÁC ĐỊNH: Xóa thất bại. Lỗi chi tiết: ' . htmlspecialchars($error_message);
             $_SESSION['crud_message_type'] = 'danger';
        }
    }

} catch (Exception $e) {
    // Bắt các lỗi PHP hoặc lỗi chuẩn bị SQL
    $_SESSION['crud_message'] = 'Lỗi HỆ THỐNG: ' . $e->getMessage();
    $_SESSION['crud_message_type'] = 'danger';
} finally {
    // Đóng Statement an toàn
    if ($stmt instanceof mysqli_stmt) {
        $stmt->close();
    }
    // Đóng kết nối
    if ($conn && $conn->ping()) {
        $conn->close();
    }
}

// 6. Chuyển hướng
header('Location: ../materials.php');
exit();
?>
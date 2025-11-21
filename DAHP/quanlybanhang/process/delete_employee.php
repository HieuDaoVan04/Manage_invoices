<?php
// File: process/delete_employee.php - Xử lý Xóa Nhân Viên
session_start();

// Kiểm tra xem yêu cầu có phải là POST và có dữ liệu cần thiết không
if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['delete_employee']) || !isset($_POST['ma_nv_to_delete'])) {
    $_SESSION['crud_message'] = "Yêu cầu không hợp lệ.";
    $_SESSION['crud_message_type'] = "danger";
    header("Location: ../employees.php");
    exit();
}

$maNVToDelete = trim($_POST['ma_nv_to_delete']);
$tenNV = null; // Biến lưu Tên nhân viên

// Kết nối CSDL (Đường dẫn ra khỏi process)
include '../database/connection.php'; 

/** @var mysqli|null $conn Đối tượng kết nối MySQLi, null nếu lỗi. */

// Kiểm tra lỗi kết nối CSDL từ file connection.php
if (!$conn) {
    $_SESSION['crud_message'] = "Xóa thất bại. Lỗi kết nối CSDL: " . $db_error;
    $_SESSION['crud_message_type'] = "danger";
    header("Location: ../employees.php");
    exit();
}

// Bắt đầu Transaction
$conn->begin_transaction();
$success = false;

try {
    // 1. TRUY VẤN TÊN NHÂN VIÊN TRƯỚC KHI XÓA (để dùng cho thông báo Toast)
    $sql_get_name = "SELECT TenNV FROM nhanvien WHERE MaNV = ?";
    $stmt_name = $conn->prepare($sql_get_name);
    $stmt_name->bind_param("s", $maNVToDelete);
    $stmt_name->execute();
    $result_name = $stmt_name->get_result();
    
    if ($row = $result_name->fetch_assoc()) {
        $tenNV = $row['TenNV'];
    } else {
        // Nếu không tìm thấy, đặt tên dự phòng hoặc báo lỗi
        $tenNV = $maNVToDelete;
        // Có thể chọn throw exception tại đây nếu muốn bắt buộc phải tìm thấy
    }
    $stmt_name->close();


    // 2. XÓA TÀI KHOẢN LIÊN QUAN TRƯỚC (để tránh lỗi khóa ngoại)
    $sql_tk = "DELETE FROM taikhoan WHERE MaNV = ?";
    $stmt_tk = $conn->prepare($sql_tk);
    $stmt_tk->bind_param("s", $maNVToDelete);
    $stmt_tk->execute();
    $stmt_tk->close();
    
    // 3. XÓA NHÂN VIÊN
    $sql_nv = "DELETE FROM nhanvien WHERE MaNV = ?";
    $stmt_nv = $conn->prepare($sql_nv);
    $stmt_nv->bind_param("s", $maNVToDelete);
    
    if (!$stmt_nv->execute()) {
        throw new Exception("Lỗi khi xóa nhân viên: " . $stmt_nv->error);
    }
    $stmt_nv->close();
    
    // Commit transaction
    $conn->commit();
    $success = true;

} catch (Exception $e) {
    // Rollback và hiển thị lỗi
    $conn->rollback();
    $_SESSION['crud_message'] = "Xóa thất bại. " . $e->getMessage();
    $_SESSION['crud_message_type'] = "danger";
}

$conn->close();

// Nếu xóa thành công
if ($success) {
    // 1. Lưu thông báo thành công
    $_SESSION['crud_message'] = "Xóa nhân viên (**" . htmlspecialchars($maNV_to_delete) . "**) thành công!";
    // 2. Lưu loại thông báo (success)
    $_SESSION['crud_message_type'] = "success";
    
    // 3. Chuyển hướng về trang danh sách (employees.php)
    header("Location: ../employees.php");
    exit();
}
// Chuyển hướng về trang danh sách nhân viên (nếu lỗi, thông báo đã được lưu trong SESSION)
header("Location: ../employees.php");
exit();
?>
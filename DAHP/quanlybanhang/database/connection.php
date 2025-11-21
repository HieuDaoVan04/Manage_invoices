<?php
/**
 * File: database/connection.php
 * Chức năng: Thiết lập kết nối đến MySQLi Database.
 * Quan trọng: Đã thêm logic bắt lỗi chi tiết và lưu vào biến $db_error.
 */

// THÔNG TIN KẾT NỐI - BẠN CẦN THAY ĐỔI CÁC GIÁ TRỊ NÀY CHO PHÙ HỢP VỚI MÔI TRƯỜNG CỦA BẠN
$servername = "localhost";
$username = "root";       // Thay bằng username CSDL của bạn
$password = "";           // Thay bằng mật khẩu CSDL của bạn (thường là rỗng nếu dùng XAMPP)
$dbname = "quanlybanhang"; // Thay bằng tên CSDL chính xác của bạn

// Biến global để lưu đối tượng kết nối và lỗi
global $conn; 
global $db_error; 
$db_error = '';

// Mở kết nối MySQLi
$conn = new mysqli($servername, $username, $password, $dbname);

// KIỂM TRA KẾT NỐI
if ($conn->connect_error) {
    // 1. Lưu thông báo lỗi chi tiết vào biến global $db_error
    $db_error = "Connection failed: " . $conn->connect_error;
    
    // 2. Đặt $conn về null để file gọi (ví dụ: save_invoice.php) biết lỗi
    $conn = null; 
    
    // Ghi log lỗi ra console máy chủ (dùng để kiểm tra trong log của Apache/PHP)
    error_log("Database connection error: " . $db_error);
    
    // KHÔNG die/exit ở đây, để file gọi xử lý việc thoát
} else {
    // Nếu kết nối thành công:
    // Thiết lập charset để hiển thị tiếng Việt và lưu trữ Unicode
    $conn->set_charset("utf8mb4");
}
<?php
session_start();
include 'database/connection.php';

if (isset($_SESSION['MaNV'], $_SESSION['TenNV'])) {
    $detail = "Tài khoản {$_SESSION['TenNV']} đã đăng xuất.";
    $stmt_log = $conn->prepare("
        INSERT INTO lichsuhoatdong (MaNV, LoaiHanhDong, ChiTiet, MucDo)
        VALUES (?, 'Đăng xuất', ?, 'Info')
    ");
    if ($stmt_log) {
        $stmt_log->bind_param("ss", $_SESSION['MaNV'], $detail);
        $stmt_log->execute();
        $stmt_log->close();
    } else {
        error_log("Lỗi prepare logout: " . $conn->error);
    }
}

// Xóa session
$_SESSION = [];
session_destroy();

header('Location: login.php');
exit;
?>
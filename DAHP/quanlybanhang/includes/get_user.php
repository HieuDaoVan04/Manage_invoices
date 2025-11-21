<?php
// File: includes/get_user.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Nếu chưa đăng nhập
if (!isset($_SESSION['MaNV'])) {
    $user_name = "Guest";
    $user_role = "";
    return;
}

// Lấy đúng thông tin đã lưu trong login.php
$user_name = $_SESSION['TenNV'] ?? 'Guest';
$user_role = $_SESSION['ChucVu'] ?? '';
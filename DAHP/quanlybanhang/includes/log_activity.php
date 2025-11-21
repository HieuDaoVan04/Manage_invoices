<?php
function log_activity($conn, $MaNV, $TenNV, $LoaiHanhDong, $ChiTiet, $Link = null, $MucDo = 'Info') {
    $stmt = $conn->prepare("
        INSERT INTO lichsuhoatdong (MaNV, TenNV, LoaiHanhDong, ChiTiet, Link, MucDo)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    if ($stmt) {
        $stmt->bind_param("ssssss", $MaNV, $TenNV, $LoaiHanhDong, $ChiTiet, $Link, $MucDo);
        $stmt->execute();
        $stmt->close();
    } else {
        error_log("Lỗi prepare log_activity: " . $conn->error);
    }
}
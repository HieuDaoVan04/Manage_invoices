<?php
session_start();
include '../database/connection.php';

header('Content-Type: application/json');

$response = ['success'=>false,'message'=>'','ma_dt'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ma_dt = $_POST['ma_dt'] ?? '';
    $ten_dt = $_POST['ten_dt'] ?? '';
    $loai = $_POST['loai'] ?? '';
    $dia_chi = $_POST['dia_chi'] ?? '';
    $sdt = $_POST['sdt'] ?? '';
    $email = $_POST['email'] ?? '';
    $ghi_chu = $_POST['ghi_chu'] ?? '';

    if (!$ma_dt || !$ten_dt || !$sdt || !in_array($loai,['KH','NCC'])) {
        $response['message'] = 'Dữ liệu không hợp lệ.';
        echo json_encode($response); exit;
    }

    $stmt = $conn->prepare("UPDATE doitac SET TenDT=?, Loai=?, DiaChi=?, SDT=?, Email=?, GhiChu=? WHERE MaDT=?");
    $stmt->bind_param("sssssss",$ten_dt,$loai,$dia_chi,$sdt,$email,$ghi_chu,$ma_dt);
    if ($stmt->execute()) {
        $response['success'] = true;
        $response['message'] = "Cập nhật Đối Tác thành công!";
        $response['ma_dt'] = $ma_dt;
    } else {
        $response['message'] = "Lỗi: ".$stmt->error;
    }
    $stmt->close();
} else {
    $response['message'] = 'Phương thức không hợp lệ.';
}

$conn->close();
echo json_encode($response);
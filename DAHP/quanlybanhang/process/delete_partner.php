<?php
session_start();
include '../database/connection.php';

header('Content-Type: application/json');

$response = ['success'=>false,'message'=>''];

$ma_dt = $_GET['id'] ?? '';
if (!$ma_dt) {
    $response['message'] = 'Không tìm thấy Mã Đối Tác.';
    echo json_encode($response); exit;
}

$stmt = $conn->prepare("DELETE FROM doitac WHERE MaDT=?");
$stmt->bind_param("s",$ma_dt);

if ($stmt->execute()) {
    if ($stmt->affected_rows>0) {
        $response['success']=true;
        $response['message']="Xóa Đối Tác thành công!";
    } else {
        $response['message']="Không tìm thấy hoặc đã xóa trước đó.";
    }
} else {
    if(strpos($stmt->error,'foreign key')!==false){
        $response['message']="Đối Tác đang được sử dụng, không thể xóa.";
    } else {
        $response['message']="Lỗi SQL: ".$stmt->error;
    }
}

$stmt->close();
$conn->close();
echo json_encode($response);
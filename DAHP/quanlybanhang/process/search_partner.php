<?php
// File: process/search_partner.php
// Mục đích: Xử lý tìm kiếm đối tác theo tên hoặc mã (cho dropdown chọn KH/NCC)

header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

include '../database/connection.php';

$response = [
    'success' => false,
    'query' => '',
    'count' => 0,
    'partners' => [],
    'message' => ''
];

$query = $_GET['query'] ?? '';
$type = $_GET['type'] ?? 'KH'; // KH = Khách hàng, NCC = Nhà cung cấp
$response['query'] = $query;

if (strlen(trim($query)) >= 2) {
    $search_param = "%" . $conn->real_escape_string($query) . "%";
    $type_param = $conn->real_escape_string($type);

    try {
        $sql = "
            SELECT MaDT, TenDT, SDT, DiaChi, Email
            FROM doitac 
            WHERE Loai = ? AND (TenDT LIKE ? OR MaDT LIKE ?)
            ORDER BY TenDT ASC
            LIMIT 10
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $type_param, $search_param, $search_param);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $response['partners'][] = $row;
        }

        $response['count'] = count($response['partners']);
        $response['success'] = true;

        $stmt->close();
    } catch (Exception $e) {
        $response['message'] = "Lỗi truy vấn CSDL: " . $e->getMessage();
    }
} else {
    $response['message'] = "Từ khóa tìm kiếm phải có ít nhất 2 ký tự.";
}

$conn->close();
echo json_encode($response, JSON_UNESCAPED_UNICODE);
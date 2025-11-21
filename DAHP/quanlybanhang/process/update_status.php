<?php
/**
 * File: process/update_status.php
 * Cập nhật trạng thái hóa đơn (Đang chờ → Đã thanh toán hoặc Hủy)
 * Nếu Hủy thì khôi phục tồn kho
 */

header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once '../database/connection.php';

// === Hàm phản hồi JSON chuẩn ===
function respond($status, $message, $extra = []) {
    if(ob_get_length()) ob_clean();
    echo json_encode(array_merge([
        'status' => $status,
        'success' => ($status === 'success'),
        'message' => $message
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

// === Kiểm tra kết nối ===
if (!isset($conn) || !$conn instanceof mysqli) {
    respond('error', 'Không thể kết nối cơ sở dữ liệu.');
}
$conn->set_charset('utf8mb4');

// === Lấy dữ liệu từ AJAX POST ===
$MaHD = intval($_POST['mahd'] ?? 0);
$newStatus = trim($_POST['new_status'] ?? '');

if (!$MaHD || !$newStatus) {
    respond('error', 'Thiếu mã hóa đơn hoặc trạng thái mới.');
}

// === Kiểm tra trạng thái hiện tại ===
$stmt = $conn->prepare("SELECT TrangThai, LoaiHD FROM hoadon WHERE MaHD=?");
if (!$stmt) respond('error', 'Lỗi chuẩn bị truy vấn: ' . $conn->error);

$stmt->bind_param("i", $MaHD);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    respond('error', "Không tìm thấy hóa đơn #{$MaHD}.");
}

$invoice = $result->fetch_assoc();
$currentStatus = $invoice['TrangThai'];
$LoaiHD = strtolower(trim($invoice['LoaiHD'])); // 'bán' hoặc 'nhập'
$stmt->close();

// Nếu đã thanh toán hoặc hủy rồi thì không xử lý
if (in_array($currentStatus, ['Đã thanh toán','Hủy'])) {
    respond('error', "Hóa đơn #{$MaHD} đã ở trạng thái '{$currentStatus}', không thể thay đổi.");
}

try {
    $conn->begin_transaction();

    // === Nếu Hủy: khôi phục tồn kho ===
    if ($newStatus === 'Hủy') {
        $stmt_ct = $conn->prepare("SELECT MaSP, SL FROM chitiethoadon WHERE MaHD=?");
        if (!$stmt_ct) throw new Exception("Lỗi chuẩn bị truy vấn chi tiết hóa đơn: " . $conn->error);
        $stmt_ct->bind_param("i", $MaHD);
        $stmt_ct->execute();
        $res_ct = $stmt_ct->get_result();

        while($row = $res_ct->fetch_assoc()) {
            $MaSP = $row['MaSP'];
            $SL = intval($row['SL']);
            if ($SL <= 0) continue;

            if ($LoaiHD === 'bán') {
                // Hóa đơn bán hủy -> cộng lại SL kho
                $stmt_up = $conn->prepare("UPDATE khosanpham SET SL = SL + ? WHERE MaSP=?");
            } elseif ($LoaiHD === 'nhập') {
                // Hóa đơn nhập hủy -> trừ SL kho
                $stmt_up = $conn->prepare("UPDATE khosanpham SET SL = SL - ? WHERE MaSP=?");
            } else {
                continue;
            }

            if ($stmt_up) {
                $stmt_up->bind_param("is", $SL, $MaSP);
                $stmt_up->execute();
                $stmt_up->close();
            }
        }
        $stmt_ct->close();
    }

    // === Cập nhật trạng thái hóa đơn ===
    $stmt_upd = $conn->prepare("UPDATE hoadon SET TrangThai=? WHERE MaHD=?");
    if (!$stmt_upd) throw new Exception("Lỗi chuẩn bị cập nhật trạng thái: " . $conn->error);
    $stmt_upd->bind_param("si", $newStatus, $MaHD);
    if (!$stmt_upd->execute()) throw new Exception("Không thể cập nhật trạng thái: " . $stmt_upd->error);
    $stmt_upd->close();

    $conn->commit();

    $msg = ($newStatus === 'Đã thanh toán') 
        ? "✅ Hóa đơn #{$MaHD} đã xác nhận & thanh toán thành công."
        : "⚠️ Hóa đơn #{$MaHD} đã hủy và cập nhật kho.";

    respond('success', $msg, [
        'MaHD' => $MaHD,
        'TrangThai' => $newStatus
    ]);

} catch(Exception $e) {
    if($conn->in_transaction) $conn->rollback();
    respond('error', 'Lỗi xử lý: ' . $e->getMessage());
} finally {
    if($conn) $conn->close();
}
?>
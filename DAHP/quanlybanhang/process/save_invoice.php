<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
ob_start();
header('Content-Type: application/json');

function respond($success, $message, $extra = []) {
    if (ob_get_length()) ob_clean();
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

include '../database/connection.php';
if (!$conn || $conn->connect_errno) {
    respond(false, "Lỗi kết nối CSDL: " . $conn->connect_error);
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);
if ($data === null) respond(false, "Dữ liệu JSON không hợp lệ hoặc bị thiếu.");

$LoaiHD    = trim($data['LoaiHD'] ?? '');
$MaDT      = trim($data['MaDoiTac'] ?? '');
$MaNV      = trim($data['MaNV'] ?? '');
$ChiTietHD = $data['ChiTiet'] ?? [];

if (empty($LoaiHD) || empty($MaDT) || empty($MaNV) || empty($ChiTietHD)) {
    respond(false, "Thiếu thông tin bắt buộc của hóa đơn hoặc chi tiết hóa đơn.");
}

try {
    $conn->begin_transaction();

    $TongTien = 0;
    $TongGiaNhap = 0;

    // Tính tổng và chuẩn hóa giá nhập
    foreach ($ChiTietHD as &$item) {
        $MaSP = $item['MaSP'] ?? '';
        $SL = max(0, intval($item['SL'] ?? 0));
        $GiaBan = max(0, floatval($item['GiaBan'] ?? 0));

        if (isset($item['GiaNhap'])) {
            $GiaNhap = max(0, floatval($item['GiaNhap']));
        } else {
            $resSP = $conn->query("SELECT GiaNhap FROM KhoSanPham WHERE MaSP='" . $conn->real_escape_string($MaSP) . "'");
            $GiaNhap = ($resSP && $rowSP = $resSP->fetch_assoc()) ? floatval($rowSP['GiaNhap'] ?? 0) : 0;
        }

        $ThanhTien = $SL * $GiaBan;
        $item['GiaNhap'] = $GiaNhap;
        $item['ThanhTien'] = $ThanhTien;

        $TongTien += $ThanhTien;
        $TongGiaNhap += $SL * $GiaNhap;
    }
    unset($item);

    $TrangThai = 'Đang chờ xác nhận';

    // Lưu hóa đơn
    $sql = "INSERT INTO hoadon (LoaiHD, MaDT, MaNV, NgayLap, TongTien, TrangThai, GiaNhap)
            VALUES (?, ?, ?, NOW(), ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    if (!$stmt) throw new Exception("Lỗi prepare HOADON: " . $conn->error);
    $stmt->bind_param("sssdss", $LoaiHD, $MaDT, $MaNV, $TongTien, $TrangThai, $TongGiaNhap);
    if (!$stmt->execute()) throw new Exception("Lỗi insert HOADON: " . $stmt->error);
    $MaHD = $conn->insert_id;
    $stmt->close();

    $MaHD_Text = 'HD' . str_pad($MaHD, 4, '0', STR_PAD_LEFT);
    $conn->query("UPDATE hoadon SET MaHD_Text = '$MaHD_Text' WHERE MaHD = $MaHD");

    // Lưu chi tiết hóa đơn
    $sql_ct = "INSERT INTO chitiethoadon (MaHD, MaSP, SL, GiaBan, GiaNhap, ThanhTien)
               VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_ct = $conn->prepare($sql_ct);
    if (!$stmt_ct) throw new Exception("Lỗi prepare CHITIETHOADON: " . $conn->error);

    foreach ($ChiTietHD as $item) {
        $MaSP = $item['MaSP'];
        $SL = intval($item['SL']);
        $GiaBan = floatval($item['GiaBan']);
        $GiaNhap = floatval($item['GiaNhap']);
        $ThanhTien = floatval($item['ThanhTien']);

        if (empty($MaSP) || $SL <= 0) continue;

        $stmt_ct->bind_param("isiddd", $MaHD, $MaSP, $SL, $GiaBan, $GiaNhap, $ThanhTien);
        if (!$stmt_ct->execute()) throw new Exception("Lỗi insert CHITIETHOADON ($MaSP): " . $stmt_ct->error);

        // Cập nhật tồn kho
        if ($LoaiHD === 'Ban') {
            $conn->query("UPDATE KhoSanPham SET SL = SL - $SL WHERE MaSP = '$MaSP'");
        } else if ($LoaiHD === 'Nhap') {
            $conn->query("UPDATE KhoSanPham SET SL = SL + $SL, GiaNhap = $GiaNhap WHERE MaSP = '$MaSP'");
        }
    }
    $stmt_ct->close();

    $conn->commit();

    respond(true, "Tạo hóa đơn $MaHD_Text thành công!", [
        'MaHD' => $MaHD,
        'MaHD_Text' => $MaHD_Text,
        'TongTien' => $TongTien,
        'TongGiaNhap' => $TongGiaNhap
    ]);

} catch (Exception $e) {
    if ($conn->in_transaction) $conn->rollback();
    respond(false, "Lỗi: " . $e->getMessage());
} finally {
    if ($conn) $conn->close();
}
?>
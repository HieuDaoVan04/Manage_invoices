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

$MaHD      = intval($data['MaHD'] ?? 0);
$LoaiHD    = trim($data['LoaiHD'] ?? '');
$MaDT      = trim($data['MaDoiTac'] ?? '');
$ChiTietHD = $data['ChiTiet'] ?? [];

if ($MaHD <= 0 || empty($LoaiHD) || empty($MaDT) || empty($ChiTietHD)) {
    respond(false, "Thiếu thông tin bắt buộc để cập nhật hóa đơn.");
}

try {
    $conn->begin_transaction();

    // 1. Lấy danh sách chi tiết hóa đơn cũ để khôi phục kho
    $oldDetails = [];
    $res_old = $conn->query("SELECT MaSP, SL, GiaNhap FROM chitiethoadon WHERE MaHD = $MaHD");
    if ($res_old) {
        while ($row = $res_old->fetch_assoc()) {
            $oldDetails[$row['MaSP']] = $row;
        }
    }

    // 2. Khôi phục tồn kho trước khi cập nhật
    foreach ($oldDetails as $MaSP => $item) {
        $SL = intval($item['SL']);
        if ($LoaiHD === 'Ban') {
            $conn->query("UPDATE KhoSanPham SET SL = SL + $SL WHERE MaSP = '$MaSP'");
        } else if ($LoaiHD === 'Nhap') {
            $conn->query("UPDATE KhoSanPham SET SL = SL - $SL WHERE MaSP = '$MaSP'");
        }
    }

    // Xóa chi tiết hóa đơn cũ
    $conn->query("DELETE FROM chitiethoadon WHERE MaHD = $MaHD");

    $TongTien = 0;
    $TongGiaNhap = 0;

    // 3. Chèn chi tiết hóa đơn mới
    $sql_ct = "INSERT INTO chitiethoadon (MaHD, MaSP, SL, GiaBan, GiaNhap, ThanhTien)
               VALUES (?, ?, ?, ?, ?, ?)";
    $stmt_ct = $conn->prepare($sql_ct);
    if (!$stmt_ct) throw new Exception("Lỗi prepare CHITIETHOADON: " . $conn->error);

    foreach ($ChiTietHD as $item) {
        $MaSP = $item['MaSP'] ?? '';
        $SL = max(0, intval($item['SL'] ?? 0));
        $GiaBan = max(0, floatval($item['GiaBan'] ?? 0));

        // Lấy GiaNhap từ KhoSanPham nếu client không gửi
        $GiaNhap = isset($item['GiaNhap']) ? floatval($item['GiaNhap']) : 0;
        if ($GiaNhap <= 0) {
            $resSP = $conn->query("SELECT GiaNhap FROM KhoSanPham WHERE MaSP='" . $conn->real_escape_string($MaSP) . "'");
            $GiaNhap = ($resSP && $rowSP = $resSP->fetch_assoc()) ? floatval($rowSP['GiaNhap'] ?? 0) : 0;
        }

        $ThanhTien = $SL * $GiaBan;

        if (empty($MaSP) || $SL <= 0) continue;

        $stmt_ct->bind_param("isiddd", $MaHD, $MaSP, $SL, $GiaBan, $GiaNhap, $ThanhTien);
        if (!$stmt_ct->execute()) throw new Exception("Lỗi insert CHITIETHOADON ($MaSP): " . $stmt_ct->error);

        // Cập nhật tồn kho mới
        if ($LoaiHD === 'Ban') {
            $conn->query("UPDATE KhoSanPham SET SL = SL - $SL WHERE MaSP = '$MaSP'");
        } else if ($LoaiHD === 'Nhap') {
            $conn->query("UPDATE KhoSanPham SET SL = SL + $SL, GiaNhap = $GiaNhap WHERE MaSP = '$MaSP'");
        }

        $TongTien += $ThanhTien;
        $TongGiaNhap += $SL * $GiaNhap;
    }
    $stmt_ct->close();

    // 4. Cập nhật hóa đơn chính
    $sql_hd = "UPDATE hoadon SET MaDT=?, TongTien=?, GiaNhap=?, NgayCapNhat=NOW() WHERE MaHD=?";
    $stmt_hd = $conn->prepare($sql_hd);
    if (!$stmt_hd) throw new Exception("Lỗi prepare HOADON update: " . $conn->error);
    $stmt_hd->bind_param("sddi", $MaDT, $TongTien, $TongGiaNhap, $MaHD);
    if (!$stmt_hd->execute()) throw new Exception("Lỗi update HOADON: " . $stmt_hd->error);
    $stmt_hd->close();

    $conn->commit();

    respond(true, "Cập nhật hóa đơn thành công!", [
        'MaHD' => $MaHD,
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
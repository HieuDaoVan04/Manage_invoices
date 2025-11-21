<?php
// Tên File: edit_material.php
// Chức năng: Hiển thị và xử lý form sửa sản phẩm, sử dụng DROPDOWN cho MaDT_NCC.

session_start();
// ĐƯỜNG DẪN ĐẾN CSDL: Lùi lại một cấp thư mục để tìm database/connection.php
include '../database/connection.php'; 
include '../includes/log_activity.php';
// Thiết lập tiêu đề trang cho header template (nếu head.php của bạn sử dụng biến này)
$page_title = 'Sửa Thông Tin Sản Phẩm';

$message = '';
$message_type = '';
$ma_sp_hien_tai = '';

// --- 1. Lấy danh sách Nhà Cung Cấp (MaDT và TenDT) ---
$suppliers = [];

// KIỂM TRA $conn trước khi sử dụng
if (isset($conn)) {
    // SỬA: Thay LoaiDT thành Loai, và chỉ lấy 'NCC' dựa trên cấu trúc bảng doitac mới.
    // Lùi lại 1 cấp từ process/ để tìm includes/
    $sql_ncc = "SELECT MaDT, TenDT FROM doitac WHERE Loai = 'NCC' ORDER BY TenDT ASC"; 
    $result_ncc = $conn->query($sql_ncc);

    if ($result_ncc === false) {
        $message = "Lỗi truy vấn danh sách Nhà Cung Cấp: " . $conn->error;
        $message_type = "danger";
    } elseif ($result_ncc->num_rows > 0) {
        while ($row = $result_ncc->fetch_assoc()) {
            $suppliers[] = $row;
        }
    } 
} else {
    $message = "Lỗi kết nối CSDL: Không tìm thấy \$conn. Vui lòng kiểm tra lại file connection.php.";
    $message_type = "danger";
}


// Khởi tạo product_data
$product_data = [
    'MaSP' => '', 'TenSP' => '', 'SL' => 0, 'DV' => '', 'HA' => '', 
    'GiaNhap' => 0.0, 'GiaBan' => 0.0, 'GhiChu' => '',
    'MaDT_NCC' => '', 
    'NgayNhap' => date('Y-m-d') 
];

// ===========================================
// BƯỚC 2: XỬ LÝ POST (CẬP NHẬT DỮ LIỆU) 
// ===========================================
if (isset($conn) && $_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Lấy dữ liệu từ form
    $ma_sp_hien_tai = trim($_POST['original_ma_sp'] ?? '');
    $ma_sp_moi = trim($_POST['ma_sp'] ?? '');
    $ten_sp = trim($_POST['ten_sp'] ?? '');
    $so_luong = trim($_POST['so_luong'] ?? 0);
    $don_vi = trim($_POST['don_vi'] ?? '');
    $hinh_anh = trim($_POST['hinh_anh'] ?? ''); 
    $gia_nhap = trim($_POST['gia_nhap'] ?? 0); 
    $gia_ban = trim($_POST['gia_ban'] ?? 0);
    $ghi_chu = trim($_POST['ghi_chu'] ?? '');
    $ma_dt_ncc = trim($_POST['ma_dt_ncc'] ?? ''); 
    $ngay_nhap = trim($_POST['ngay_nhap'] ?? date('Y-m-d')); 
    
    $errors = [];
    
    // --- Xác thực (Validation) ---
    if (empty($ma_sp_moi)) $errors[] = "Mã Sản Phẩm không được để trống.";
    if (empty($ten_sp)) $errors[] = "Tên Sản Phẩm không được để trống.";
    if (!filter_var($so_luong, FILTER_VALIDATE_INT) || $so_luong < 0) $errors[] = "Số Lượng phải là số nguyên không âm.";
    if (!is_numeric($gia_nhap) || $gia_nhap < 0) $errors[] = "Giá Nhập phải là số và không âm."; 
    if (!is_numeric($gia_ban) || $gia_ban < 0) $errors[] = "Giá Bán phải là số và không âm."; 
    if (empty($ma_dt_ncc)) $errors[] = "Vui lòng chọn Mã Đối Tượng Nhà Cung Cấp hợp lệ."; 
    if (empty($ngay_nhap)) $errors[] = "Ngày Nhập không được để trống."; 
    // --- Kết thúc xác thực ---
    
    if (!empty($errors)) {
        // Xử lý lỗi validation...
        $message = "Đã xảy ra các lỗi sau: <ul><li>" . implode("</li><li>", $errors) . "</li></ul>";
        $message_type = "danger";
        
        $product_data = [
            'MaSP' => $ma_sp_moi, 'TenSP' => $ten_sp, 'SL' => $so_luong, 'DV' => $don_vi, 
            'HA' => $hinh_anh, 'GiaNhap' => $gia_nhap, 'GiaBan' => $gia_ban, 'GhiChu' => $ghi_chu,
            'MaDT_NCC' => $ma_dt_ncc, 
            'NgayNhap' => $ngay_nhap 
        ];

    } else {
        // Tiến hành CẬP NHẬT CSDL
        
        $so_luong_int = (int)$so_luong; 
        $gia_nhap_float = (float)$gia_nhap; 
        $gia_ban_float = (float)$gia_ban;
        
        $sql = "UPDATE khosanpham SET 
                MaSP = ?, TenSP = ?, SL = ?, DV = ?, HA = ?, GiaNhap = ?, GiaBan = ?, GhiChu = ?,
                MaDT_NCC = ?, NgayNhap = ?
                WHERE MaSP = ?";
        
        $stmt = $conn->prepare($sql);
        
        if ($stmt === false) {
             $message = "Lỗi chuẩn bị truy vấn SQL: " . $conn->error;
             $message_type = 'danger';
        } else {
            // BIND PARAM: ssisddsssss (11 tham số)
            $stmt->bind_param("ssisddsssss", 
                $ma_sp_moi, $ten_sp, $so_luong_int, $don_vi, $hinh_anh, $gia_nhap_float, $gia_ban_float, $ghi_chu,
                $ma_dt_ncc, $ngay_nhap, 
                $ma_sp_hien_tai 
            );
            
            if ($stmt->execute()) {

                if (!empty($_SESSION['MaNV'])) {
                    log_activity(
                        $conn,
                        $_SESSION['MaNV'],      
                        $_SESSION['TenNV'],     
                        'Cập nhật sản phẩm',    
                        "Cập nhật sản phẩm {$ten_sp} (Mã: {$ma_sp_moi})",
                        '../materials.php',   // Link
                        'Success'             // Mức độ
                    );
                } else {
                    error_log("Không có session MaNV, không ghi lịch sử.");
                }

                $_SESSION['crud_message'] = 'Cập nhật sản phẩm **' . htmlspecialchars($ten_sp) . '** thành công!';
                $_SESSION['crud_message_type'] = 'success';
                $stmt->close();
                $conn->close();
                // Quay lại trang danh sách materials (giả sử nằm ngoài thư mục process)
                header('Location: ../materials.php'); 
                exit();
                
            } else {
                $message = "Lỗi khi cập nhật sản phẩm: " . $stmt->error;
                $message_type = 'danger';
                if ($conn->errno == 1062) {
                    $message = "Lỗi: Mã sản phẩm **{$ma_sp_moi}** đã tồn tại trong kho.";
                }
                $stmt->close();
            }
        }
    }
}
// ===========================================
// KẾT THÚC XỬ LÝ POST
// ===========================================


// ===========================================
// BƯỚC 3: TẢI DỮ LIỆU SẢN PHẨM CŨ (LẦN ĐẦU TRUY CẬP) 
// ===========================================
if (isset($conn) && isset($_GET['id']) && $_SERVER["REQUEST_METHOD"] != "POST") {
    
    $id_to_fetch = trim($_GET['id']);

    $sql_select = "SELECT MaSP, TenSP, SL, DV, HA, GiaNhap, GiaBan, GhiChu, MaDT_NCC, NgayNhap FROM khosanpham WHERE MaSP = ?";
    $stmt_select = $conn->prepare($sql_select);

    if ($stmt_select === false) {
        $message = "Lỗi chuẩn bị truy vấn SELECT: " . $conn->error;
        $message_type = "danger";
    } else {
        $stmt_select->bind_param("s", $id_to_fetch);
        $stmt_select->execute();
        $result_select = $stmt_select->get_result();
        
        if ($result_select->num_rows == 1) {
            $data_from_db = $result_select->fetch_assoc();
            
            if (isset($data_from_db['NgayNhap'])) {
                $data_from_db['NgayNhap'] = date('Y-m-d', strtotime($data_from_db['NgayNhap']));
            }
            $product_data = $data_from_db;
        } else {
            $message = "Lỗi: Không tìm thấy sản phẩm có mã **{$id_to_fetch}**.";
            $message_type = "danger";
        }
        $stmt_select->close();
    }
    $ma_sp_hien_tai = $id_to_fetch; 
}


// ===========================================
// BƯỚC 4: HIỂN THỊ GIAO DIỆN VỚI BỐ CỤC ĐẦY ĐỦ
// ===========================================

// 1. Nhúng Header (lùi ra 1 cấp)
include '../includes/head.php'; 
?>

<!-- Bắt đầu nội dung chính (phần form) -->
<main class="container mt-5">
    <h2 class="mb-4 text-primary"><i class="fas fa-edit me-2"></i>Sửa Sản Phẩm:
        <?php echo htmlspecialchars($product_data['MaSP']); ?>
    </h2>

    <?php 
    // Hiển thị thông báo Toast/Message
    if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            Thông tin chi tiết Sản phẩm
        </div>
        <div class="card-body">
            <!-- Form gửi về chính file này để xử lý -->
            <form method="POST" action="edit_material.php?id=<?php echo htmlspecialchars($ma_sp_hien_tai); ?>">
                <input type="hidden" name="original_ma_sp" value="<?php echo htmlspecialchars($ma_sp_hien_tai); ?>">

                <div class="row g-4">

                    <!-- HÀNG 1: Mã SP, Tên SP -->
                    <div class="col-md-6">
                        <label for="ma_sp" class="form-label">Mã Sản Phẩm <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ma_sp" name="ma_sp" required maxlength="50"
                            value="<?php echo htmlspecialchars($product_data['MaSP']); ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="ten_sp" class="form-label">Tên Sản Phẩm <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ten_sp" name="ten_sp" required maxlength="255"
                            value="<?php echo htmlspecialchars($product_data['TenSP']); ?>">
                    </div>

                    <!-- HÀNG 2: MaDT_NCC (Dropdown), Ngày Nhập -->
                    <div class="col-md-6">
                        <label for="ma_dt_ncc" class="form-label">Mã Đối Tượng Nhà Cung Cấp (MaDT_NCC) <span
                                class="text-danger">*</span></label>

                        <!-- PHẦN DROPDOWN -->
                        <select class="form-select" id="ma_dt_ncc" name="ma_dt_ncc" required>
                            <option value="">-- Chọn Nhà Cung Cấp --</option>
                            <?php foreach ($suppliers as $supplier): ?>
                            <option value="<?php echo htmlspecialchars($supplier['MaDT']); ?>"
                                <?php echo ($supplier['MaDT'] == $product_data['MaDT_NCC']) ? 'selected' : ''; ?>>
                                <!-- Hiển thị Tên và Mã -->
                                <?php echo htmlspecialchars($supplier['TenDT']) . ' (' . htmlspecialchars($supplier['MaDT']) . ')'; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($suppliers) && isset($conn) && empty($message)): ?>
                        <div class="alert alert-warning mt-2 p-2">
                            <i class="fas fa-exclamation-triangle me-1"></i> Chưa có Nhà Cung Cấp nào.
                        </div>
                        <?php endif; ?>
                    </div>

                    <div class="col-md-6">
                        <label for="ngay_nhap" class="form-label">Ngày Nhập <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" id="ngay_nhap" name="ngay_nhap" required
                            value="<?php echo htmlspecialchars($product_data['NgayNhap']); ?>">
                    </div>

                    <!-- HÀNG 3: SL, DV, HA -->
                    <div class="col-md-4">
                        <label for="so_luong" class="form-label">Số Lượng Tồn (SL) <span
                                class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="so_luong" name="so_luong" required min="0"
                            value="<?php echo htmlspecialchars($product_data['SL']); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="don_vi" class="form-label">Đơn Vị Tính (DV) <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="don_vi" name="don_vi" required maxlength="50"
                            placeholder="cái, viên, kg..." value="<?php echo htmlspecialchars($product_data['DV']); ?>">
                    </div>

                    <div class="col-md-4">
                        <label for="hinh_anh" class="form-label">URL Hình Ảnh (HA) - Dùng ; để phân cách</label>
                        <input type="text" class="form-control" id="hinh_anh" name="hinh_anh" maxlength="255"
                            placeholder="anh1.jpg;anh2.jpg"
                            value="<?php echo htmlspecialchars($product_data['HA']); ?>">
                    </div>

                    <!-- HÀNG 4: Giá Nhập, Giá Bán -->
                    <div class="col-md-6">
                        <label for="gia_nhap" class="form-label">Giá Nhập <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" id="gia_nhap" name="gia_nhap" required
                            min="0" value="<?php echo htmlspecialchars($product_data['GiaNhap']); ?>">
                    </div>

                    <div class="col-md-6">
                        <label for="gia_ban" class="form-label">Giá Bán <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control" id="gia_ban" name="gia_ban" required
                            min="0" value="<?php echo htmlspecialchars($product_data['GiaBan']); ?>">
                    </div>

                    <!-- HÀNG 5: Ghi Chú -->
                    <div class="col-12">
                        <label for="ghi_chu" class="form-label">Ghi Chú</label>
                        <textarea class="form-control" id="ghi_chu" name="ghi_chu" rows="3"
                            maxlength="500"><?php echo htmlspecialchars($product_data['GhiChu']); ?></textarea>
                    </div>

                    <!-- NÚT -->
                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-primary me-2">
                            <i class="fas fa-save me-1"></i> Cập nhật Sản Phẩm
                        </button>
                        <!-- Giả sử nút Hủy quay về trang materials.php (ở thư mục gốc) -->
                        <a href="../materials.php" class="btn btn-secondary">
                            <i class="fas fa-times me-1"></i> Hủy
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>
<!-- Kết thúc nội dung chính -->

<?php
// 2. Nhúng Footer (lùi ra 1 cấp)
include '../includes/footer.php'; 

if (isset($conn) && $conn->ping()) {
    $conn->close();
}
?>
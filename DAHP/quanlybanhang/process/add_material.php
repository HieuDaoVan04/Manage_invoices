<?php
// File: process/add_material.php - Xử lý thêm sản phẩm mới

// BẮT ĐẦU SESSION ĐỂ LƯU THÔNG BÁO TOAST
session_start();
$stmt = null; // Khởi tạo biến statement an toàn
$conn = null; // Khởi tạo biến kết nối an toàn

// 1. Kết nối CSDL 
// Giả định file này chứa mã kết nối $conn = new mysqli(...)
include '../database/connection.php'; 

// Khởi tạo các biến
$message = '';
$message_type = '';
$errors = [];
// Biến để giữ lại dữ liệu nếu có lỗi validation
$old_input = []; 

// ===========================================
// BƯỚC 2: XỬ LÝ POST (THÊM DỮ LIỆU) 
// ===========================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Lấy dữ liệu từ form (Sử dụng toán tử null-coalesce để tránh lỗi undefined index)
    $ma_sp = trim($_POST['ma_sp'] ?? '');
    $ten_sp = trim($_POST['ten_sp'] ?? '');
    $so_luong = trim($_POST['so_luong'] ?? '0'); // Lấy dưới dạng chuỗi để kiểm tra
    $don_vi = trim($_POST['don_vi'] ?? '');
    $hinh_anh = trim($_POST['hinh_anh'] ?? ''); 
    $ngay_nhap = trim($_POST['ngay_nhap'] ?? date('Y-m-d'));
    $gia_nhap = trim($_POST['gia_nhap'] ?? '0'); // Lấy dưới dạng chuỗi để kiểm tra
    $gia_ban = trim($_POST['gia_ban'] ?? '0'); // Lấy dưới dạng chuỗi để kiểm tra
    $ghi_chu = trim($_POST['ghi_chu'] ?? '');
    $ncc = trim($_POST['ncc'] ?? ''); // Giả định đây là MaDT_NCC (Mã Nhà Cung Cấp)
    
    // Lưu lại dữ liệu người dùng vừa nhập để điền lại form nếu lỗi
    $old_input = $_POST;
    
    // --- Xác thực (Validation) ---
    if (empty($ma_sp)) $errors[] = "Mã Sản Phẩm không được để trống.";
    if (empty($ten_sp)) $errors[] = "Tên Sản Phẩm không được để trống.";
    if (empty($don_vi)) $errors[] = "Đơn Vị Tính không được để trống.";

    // Kiểm tra số lượng
    if (!filter_var($so_luong, FILTER_VALIDATE_INT) || (int)$so_luong < 0) {
        $errors[] = "Số Lượng phải là số nguyên không âm.";
    }

    // Kiểm tra giá trị (sử dụng is_numeric vì có thể nhập số thực)
    if (!is_numeric($gia_nhap) || (float)$gia_nhap < 0) {
        $errors[] = "Giá Nhập phải là số và không âm.";
    }
    if (!is_numeric($gia_ban) || (float)$gia_ban < 0) {
        $errors[] = "Giá Bán phải là số và không âm.";
    }

    // Kiểm tra URL Hình Ảnh (chỉ kiểm tra nếu người dùng nhập)
    if (!empty($hinh_anh) && !filter_var($hinh_anh, FILTER_VALIDATE_URL)) {
        $errors[] = "URL Hình Ảnh không hợp lệ (nếu có nhập).";
    }
    
    // Kiểm tra định dạng Ngày Nhập
    $date_check = \DateTime::createFromFormat('Y-m-d', $ngay_nhap);
    if (!$date_check || $date_check->format('Y-m-d') !== $ngay_nhap) {
        $errors[] = "Ngày Nhập không hợp lệ.";
    }

    // --- Kết thúc xác thực ---
    
    if (!empty($errors)) {
        // Nếu có lỗi validation, set message để hiển thị trên form
        $message = "Đã xảy ra các lỗi sau: <ul><li>" . implode("</li><li>", $errors) . "</li></ul>";
        $message_type = "danger";

    } else {
        // Nếu không có lỗi, tiến hành THÊM MỚI CSDL
        
        try {
            // Chuyển đổi kiểu dữ liệu sau khi đã xác thực thành công
            $so_luong_int = (int)$so_luong; 
            $gia_nhap_float = (float)$gia_nhap; 
            $gia_ban_float = (float)$gia_ban;

            // XỬ LÝ QUAN TRỌNG: Chuyển chuỗi rỗng của Mã NCC thành NULL 
            // để đảm bảo nó không vi phạm ràng buộc khóa ngoại nếu cột này chấp nhận NULL.
            // Theo DDL (db_setup.sql), MaDT_NCC mặc định là nullable.
            $ncc_param = empty($ncc) ? null : $ncc;
            
            // Chuẩn bị truy vấn INSERT (10 cột)
            $sql = "INSERT INTO KhoSanPham (MaSP, TenSP, SL, DV, HA, NgayNhap, GiaNhap, GiaBan, GhiChu, MaDT_NCC) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            
            if ($stmt === false) {
                 throw new Exception("Lỗi chuẩn bị truy vấn: " . $conn->error);
            }
            
            // Bind 10 tham số: s(MaSP), s(TenSP), i(SL), s(DV), s(HA), s(NgayNhap), d(GiaNhap), d(GiaBan), s(GhiChu), s(MaDT_NCC)
            // Lưu ý: d cho giá trị thập phân/float
            // Sử dụng $ncc_param để xử lý giá trị NULL
            $stmt->bind_param("ssisssddss", 
                $ma_sp, $ten_sp, $so_luong_int, $don_vi, $hinh_anh, $ngay_nhap, $gia_nhap_float, $gia_ban_float, $ghi_chu, $ncc_param
            );
            
            if ($stmt->execute()) {
                // THÀNH CÔNG: Lưu thông báo Toast vào SESSION và chuyển hướng
                $_SESSION['crud_message'] = 'Thêm sản phẩm **' . htmlspecialchars($ten_sp) . '** thành công!';
                $_SESSION['crud_message_type'] = 'success';
                
                // Đóng Statement và Kết nối trước khi chuyển hướng
                $stmt->close();
                // $conn->close() được gọi ở khối finally bên ngoài nếu chưa đóng
                
                // CHUYỂN HƯỚNG VÀ THOÁT NGAY LẬP TỨC
                header('Location: ../materials.php'); 
                exit();
                
            } else {
                // Lỗi CSDL 
                if ($conn->errno == 1062) {
                    $message = "Lỗi: Mã sản phẩm **" . htmlspecialchars($ma_sp) . "** đã tồn tại trong kho (Vui lòng chọn Mã SP khác).";
                } else {
                    // Lỗi Khóa ngoại (mã lỗi 1452 - Cannot add or update a child row: a foreign key constraint fails)
                    if ($conn->errno == 1452) {
                         $message = "Lỗi Khóa Ngoại: Mã Nhà Cung Cấp (**" . htmlspecialchars($ncc) . "**) không tồn tại trong danh sách Đối Tác. Vui lòng nhập mã NCC đã có hoặc để trống.";
                    } else {
                        $message = "Lỗi khi thêm sản phẩm: " . $stmt->error;
                    }
                }
                $message_type = "danger";
            }

        } catch (Exception $e) {
            // Lỗi hệ thống hoặc lỗi chuẩn bị truy vấn
            $message = "Lỗi HỆ THỐNG: " . $e->getMessage();
            $message_type = "danger";
        } finally {
            // Đảm bảo Statement được đóng
            if ($stmt instanceof mysqli_stmt) {
                $stmt->close();
            }
            // Đảm bảo Kết nối được đóng ngay cả khi có lỗi thực thi, 
            // trừ trường hợp nó đã được đóng trước đó (khi thành công)
        }
    }
} else {
    // Nếu truy cập lần đầu (GET request), đặt Ngày Nhập mặc định là hôm nay
    $old_input['ngay_nhap'] = date('Y-m-d');
}

// Đóng kết nối nếu nó vẫn mở (chỉ xảy ra khi có lỗi validation hoặc lỗi SQL không dẫn đến chuyển hướng)
if ($conn instanceof mysqli && $conn->ping()) {
    $conn->close();
}
// ===========================================
// END POST HANDLING
// ===========================================


// 2. GỌI BỐ CỤC MỞ ĐẦU (Chứa HTML)
// Giả định file này cung cấp các thẻ HTML mở và Bootstrap CDN
$page_title = 'Thêm Sản Phẩm Mới';
include '../includes/head.php'; 
?>

<main class="container mt-5">
    <h2 class="mb-4 text-primary"><i class="fas fa-plus-square me-2"></i>Thêm Sản Phẩm Mới Vào Kho</h2>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="card shadow-lg border-0">
        <div class="card-header bg-primary text-white fs-5 fw-semibold">
            <i class="fas fa-clipboard-list me-1"></i> Nhập thông tin sản phẩm mới
        </div>
        <div class="card-body p-4">
            <form method="POST" action="add_material.php">

                <div class="row g-4">

                    <!-- Hàng 1: Mã SP, Tên SP -->
                    <div class="col-md-6">
                        <label for="ma_sp" class="form-label fw-bold">Mã Sản Phẩm <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ma_sp" name="ma_sp" required maxlength="50"
                            value="<?php echo htmlspecialchars($old_input['ma_sp'] ?? ''); ?>"
                            placeholder="Ví dụ: SP001">
                    </div>

                    <div class="col-md-6">
                        <label for="ten_sp" class="form-label fw-bold">Tên Sản Phẩm <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="ten_sp" name="ten_sp" required maxlength="255"
                            value="<?php echo htmlspecialchars($old_input['ten_sp'] ?? ''); ?>"
                            placeholder="Ví dụ: Tấm Ván Gỗ Sồi">
                    </div>

                    <!-- Hàng 2: SL, ĐVT, Ngày Nhập, NCC -->
                    <div class="col-md-3">
                        <label for="so_luong" class="form-label fw-bold">Số Lượng Nhập (SL) <span
                                class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="so_luong" name="so_luong" required min="0"
                            value="<?php echo htmlspecialchars($old_input['so_luong'] ?? 0); ?>">
                    </div>

                    <div class="col-md-3">
                        <label for="don_vi" class="form-label fw-bold">Đơn Vị Tính (DV) <span
                                class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="don_vi" name="don_vi" required maxlength="50"
                            placeholder="cái, viên, kg..."
                            value="<?php echo htmlspecialchars($old_input['don_vi'] ?? ''); ?>">
                    </div>

                    <div class="col-md-3">
                        <label for="ngay_nhap" class="form-label fw-bold">Ngày Nhập</label>
                        <input type="date" class="form-control" id="ngay_nhap" name="ngay_nhap"
                            value="<?php echo htmlspecialchars($old_input['ngay_nhap'] ?? date('Y-m-d')); ?>">
                    </div>

                    <div class="col-md-3">
                        <label for="ncc" class="form-label fw-bold">Mã NCC</label>
                        <!-- Giả định người dùng nhập Mã Nhà Cung Cấp (MaDT_NCC) -->
                        <input type="text" class="form-control" id="ncc" name="ncc" maxlength="255"
                            value="<?php echo htmlspecialchars($old_input['ncc'] ?? ''); ?>"
                            placeholder="Mã đối tác (nếu có)">
                        <small class="form-text text-muted">Có thể để trống nếu chưa có.</small>
                    </div>

                    <!-- Hàng 3: Giá Nhập, Giá Bán -->
                    <div class="col-md-6">
                        <label for="gia_nhap" class="form-label fw-bold">Giá Nhập <span
                                class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" class="form-control" id="gia_nhap" name="gia_nhap" required
                                min="0" value="<?php echo htmlspecialchars($old_input['gia_nhap'] ?? 0); ?>"
                                placeholder="0.00">
                            <span class="input-group-text">VNĐ</span>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="gia_ban" class="form-label fw-bold">Giá Bán <span
                                class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" step="0.01" class="form-control" id="gia_ban" name="gia_ban" required
                                min="0" value="<?php echo htmlspecialchars($old_input['gia_ban'] ?? 0); ?>"
                                placeholder="0.00">
                            <span class="input-group-text">VNĐ</span>
                        </div>
                    </div>

                    <!-- Hàng 4: Hình Ảnh -->
                    <div class="col-12">
                        <label for="hinh_anh" class="form-label fw-bold">URL Hình Ảnh (HA)</label>
                        <input type="text" class="form-control" id="hinh_anh" name="hinh_anh" maxlength="255"
                            placeholder="http://hoac_duong_dan/anh.jpg"
                            value="<?php echo htmlspecialchars($old_input['hinh_anh'] ?? ''); ?>">
                        <small class="form-text text-muted">Chỉ chấp nhận URL hợp lệ. Không hỗ trợ tải file trực
                            tiếp.</small>
                    </div>

                    <!-- Hàng 5: Ghi Chú -->
                    <div class="col-12">
                        <label for="ghi_chu" class="form-label fw-bold">Ghi Chú</label>
                        <textarea class="form-control" id="ghi_chu" name="ghi_chu" rows="3" maxlength="500"
                            placeholder="Thông tin bổ sung về sản phẩm."><?php echo htmlspecialchars($old_input['ghi_chu'] ?? ''); ?></textarea>
                    </div>

                    <!-- Hàng 6: Nút bấm -->
                    <div class="col-12 mt-4 d-flex justify-content-end">
                        <a href="../materials.php" class="btn btn-outline-secondary me-2">
                            <i class="fas fa-arrow-left me-1"></i> Quay lại
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-1"></i> Thêm Sản Phẩm
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>

<?php
// 4. GỌI BỐ CỤC KẾT THÚC
// Giả định file này chứa thẻ HTML đóng và các script cuối trang
include '../includes/footer.php'; 
?>
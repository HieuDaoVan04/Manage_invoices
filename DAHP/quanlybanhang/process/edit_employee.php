<?php
// File: process/edit_employee.php - Trang Chỉnh Sửa Nhân Viên
session_start();
$page_title = 'Chỉnh Sửa Nhân Viên';
$message = '';
$message_type = '';

// --- Khai báo biến mặc định (Cho Sticky Form) ---
$maNV = $tenNV = $gioiTinh = $ngaySinh = $sdt = $diaChi = $email = $hinhAnh = $chucVu = $ngayVaoLam = $luongCoBan = $trangThai = '';
$tenDangNhap = $trangThaiTK = ''; // Biến tài khoản

$gioi_tinh_options = ['Nam', 'Nữ', 'Khác'];
$chuc_vu_options = ['Giám Đốc', 'Quản Lý', 'Kế Toán', 'Nhân Viên Bán Hàng', 'Nhân Viên Kho'];
$trang_thai_options = ['Đang làm', 'Nghỉ việc']; 
$trang_thai_tk_options = ['Active', 'Inactive'];

// Kết nối CSDL (Đường dẫn ra khỏi process)
include '../database/connection.php'; 

/** @var mysqli|null $conn Đối tượng kết nối MySQLi, null nếu lỗi. */

// ==========================================================
// LẤY DỮ LIỆU THÔNG BÁO TỪ SESSION VÀ XÓA SESSION
// $message và $message_type sẽ được dùng để tạo Hidden Input
// ==========================================================
if (isset($_SESSION['crud_message'])) {
    $message = $_SESSION['crud_message'];
    $message_type = $_SESSION['crud_message_type'];
    unset($_SESSION['crud_message']);
    unset($_SESSION['crud_message_type']);
}

// ==========================================================
// A. XỬ LÝ GET: LẤY DỮ LIỆU NHÂN VIÊN HIỆN TẠI
// ==========================================================
$edit_id = trim($_GET['id'] ?? '');

if (empty($edit_id) && $_SERVER["REQUEST_METHOD"] == "GET") {
    // Nếu không có ID khi truy cập lần đầu, chuyển hướng về trang danh sách
    $_SESSION['crud_message'] = "Vui lòng chọn nhân viên cần chỉnh sửa.";
    $_SESSION['crud_message_type'] = "warning";
    header("Location: ../employees.php"); // Đã sửa đường dẫn
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "GET" && !empty($edit_id)) {
    try {
        // Truy vấn lấy dữ liệu Nhân Viên và Tài Khoản liên quan
        $sql = "SELECT nv.*, tk.TenDangNhap, tk.TrangThai AS TrangThaiTK 
                FROM nhanvien nv 
                LEFT JOIN taikhoan tk ON nv.MaNV = tk.MaNV 
                WHERE nv.MaNV = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $edit_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $employee = $result->fetch_assoc();
            
            // Gán dữ liệu vào các biến form
            $maNV = htmlspecialchars($employee['MaNV']); // Mã NV không thể sửa
            $tenNV = htmlspecialchars($employee['TenNV']);
            $gioiTinh = htmlspecialchars($employee['GioiTinh']);
            $ngaySinh = htmlspecialchars($employee['NgaySinh']);
            $sdt = htmlspecialchars($employee['SDT']);
            $diaChi = htmlspecialchars($employee['DiaChi']);
            $email = htmlspecialchars($employee['Email']);
            $hinhAnh = htmlspecialchars($employee['HinhAnh']);
            $chucVu = htmlspecialchars($employee['ChucVu']);
            $ngayVaoLam = htmlspecialchars($employee['NgayVaoLam']);
            $luongCoBan = htmlspecialchars($employee['LuongCoBan']);
            $trangThai = htmlspecialchars($employee['TrangThai']);

            // Dữ liệu Tài khoản
            $tenDangNhap = htmlspecialchars($employee['TenDangNhap'] ?? '');
            $trangThaiTK = htmlspecialchars($employee['TrangThaiTK'] ?? 'Inactive');
            $page_title .= ": " . $tenNV;
            
        } else {
            $_SESSION['crud_message'] = "Không tìm thấy nhân viên với Mã: " . htmlspecialchars($edit_id);
            $_SESSION['crud_message_type'] = "danger";
            header("Location: ../employees.php"); // Đã sửa đường dẫn
            exit();
        }
        $stmt->close();
    } catch (Exception $e) {
        // Thay vì gán biến $message, ta lưu vào Session và chuyển hướng
        $_SESSION['crud_message'] = "Lỗi CSDL khi lấy dữ liệu: " . $e->getMessage();
        $_SESSION['crud_message_type'] = "danger";
        header("Location: ../employees.php"); // Chuyển hướng về trang danh sách nếu lỗi nặng
        exit();
    }
}

// ==========================================================
// B. XỬ LÝ POST: CẬP NHẬT DỮ LIỆU
// ==========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Lấy dữ liệu từ form
    $originalMaNV = trim($_POST['OriginalMaNV'] ?? ''); // Mã NV gốc (không đổi)
    $tenNV = trim($_POST['TenNV'] ?? '');
    $gioiTinh = $_POST['GioiTinh'] ?? '';
    $ngaySinh = $_POST['NgaySinh'] ?? '';
    $sdt = trim($_POST['SDT'] ?? '');
    $diaChi = trim($_POST['DiaChi'] ?? '');
    $email = trim($_POST['Email'] ?? '');
    $hinhAnh = trim($_POST['HinhAnh'] ?? '');
    $chucVu = $_POST['ChucVu'] ?? '';
    $ngayVaoLam = $_POST['NgayVaoLam'] ?? date('Y-m-d'); 
    $luongCoBan = $_POST['LuongCoBan'] ?? 0;
    $trangThai = $_POST['TrangThai'] ?? 'Đang làm'; 

    // Dữ liệu TÀI KHOẢN
    $tenDangNhap = trim($_POST['TenDangNhap'] ?? '');
    $matKhauMoi = $_POST['MatKhauMoi'] ?? '';
    $trangThaiTK = $_POST['TrangThaiTK'] ?? 'Active';
    
    $redirect_url = "../process/edit_employee.php?id=" . urlencode($originalMaNV);

    // Kiểm tra dữ liệu bắt buộc
    if (empty($originalMaNV) || empty($tenNV) || empty($email) || empty($chucVu) || empty($ngayVaoLam)) {
        $_SESSION['crud_message'] = "Vui lòng điền đầy đủ các trường bắt buộc.";
        $_SESSION['crud_message_type'] = "danger";
        header("Location: $redirect_url"); // Chuyển hướng quay lại chính trang này
        exit();
    } else {
        $conn->begin_transaction();
        $success = false;

        try {
            // --- 1. CẬP NHẬT BẢNG NHANVIEN ---
            // Đảm bảo LuongCoBan là số float
            $luongCoBan = (float)str_replace(['.', ','], '', $luongCoBan); 
            $sql_nv = "UPDATE nhanvien SET TenNV=?, GioiTinh=?, NgaySinh=?, SDT=?, DiaChi=?, Email=?, HinhAnh=?, ChucVu=?, NgayVaoLam=?, LuongCoBan=?, TrangThai=? WHERE MaNV=?";
            
            $stmt_nv = $conn->prepare($sql_nv);
            $stmt_nv->bind_param("sssssssssdss", $tenNV, $gioiTinh, $ngaySinh, $sdt, $diaChi, $email, $hinhAnh, $chucVu, $ngayVaoLam, $luongCoBan, $trangThai, $originalMaNV);
            
            if (!$stmt_nv->execute()) {
                if ($conn->errno == 1062) { 
                    throw new Exception("Lỗi: Email (**{$email}**) đã tồn tại với nhân viên khác.");
                }
                throw new Exception("Lỗi khi cập nhật nhân viên: " . $stmt_nv->error);
            }
            $stmt_nv->close();
            
            // --- 2. CẬP NHẬT/TẠO BẢNG TAIKHOAN ---
            $sql_check_tk = "SELECT MaTK FROM taikhoan WHERE MaNV = ?";
            $stmt_check_tk = $conn->prepare($sql_check_tk);
            $stmt_check_tk->bind_param("s", $originalMaNV);
            $stmt_check_tk->execute();
            $result_tk = $stmt_check_tk->get_result();

            if ($result_tk->num_rows > 0) {
                // Tài khoản ĐÃ TỒN TẠI -> CẬP NHẬT
                $params = [$tenDangNhap, $chucVu, $trangThaiTK, $originalMaNV];
                $types = "ssss";
                $update_password = "";

                if (!empty($matKhauMoi)) {
                    $matKhauHash = password_hash($matKhauMoi, PASSWORD_DEFAULT);
                    $update_password = ", MatKhauHash=?";
                    // Thêm hash vào đầu mảng params và 's' vào đầu chuỗi types
                    array_unshift($params, $matKhauHash); 
                    $types = "s" . $types; 
                }
                
                $sql_tk = "UPDATE taikhoan SET TenDangNhap=?, ChucVu=?, TrangThai=?" . $update_password . " WHERE MaNV=?";
                
                // Chuẩn bị truy vấn lại với MatKhauHash nếu có
                $stmt_tk = $conn->prepare($sql_tk);
                // Dùng call_user_func_array để bind_param với số lượng tham số động
                if ($update_password) {
                    $stmt_tk->bind_param($types, $params[0], $params[1], $params[2], $params[3], $params[4]);
                } else {
                    $stmt_tk->bind_param($types, $params[0], $params[1], $params[2], $params[3]);
                }

                if (!$stmt_tk->execute()) {
                    if ($conn->errno == 1062) { 
                        throw new Exception("Lỗi: Tên đăng nhập (**{$tenDangNhap}**) đã tồn tại.");
                    }
                    throw new Exception("Lỗi khi cập nhật tài khoản: " . $stmt_tk->error);
                }
                $stmt_tk->close();

            } else if (!empty($tenDangNhap) && !empty($matKhauMoi)) {
                // Tài khoản CHƯA TỒN TẠI VÀ ĐÃ NHẬP ĐẦY ĐỦ -> TẠO MỚI
                $matKhauHash = password_hash($matKhauMoi, PASSWORD_DEFAULT);
                $sql_insert_tk = "INSERT INTO taikhoan (TenDangNhap, MatKhauHash, MaNV, ChucVu, TrangThai) VALUES (?, ?, ?, ?, ?)";
                
                $stmt_insert_tk = $conn->prepare($sql_insert_tk);
                $stmt_insert_tk->bind_param("sssss", $tenDangNhap, $matKhauHash, $originalMaNV, $chucVu, $trangThaiTK);
                
                if (!$stmt_insert_tk->execute()) {
                    if ($conn->errno == 1062) { 
                        throw new Exception("Lỗi: Tên đăng nhập (**{$tenDangNhap}**) đã tồn tại.");
                    }
                    throw new Exception("Lỗi khi tạo mới tài khoản: " . $stmt_insert_tk->error);
                }
                $stmt_insert_tk->close();
            }

            // Commit transaction
            $conn->commit();
            $success = true;

        } catch (Exception $e) {
            // Rollback và lưu lỗi vào SESSION để hiển thị TOAST
            $conn->rollback();
            $_SESSION['crud_message'] = "Cập nhật thất bại. " . $e->getMessage();
            $_SESSION['crud_message_type'] = "danger";
            
            // Chuyển hướng quay lại chính trang chỉnh sửa để hiển thị Toast
            header("Location: $redirect_url");
            exit();
        }
        
        // Nếu thành công, chuyển hướng về trang danh sách nhân viên
        if ($success) {
            // 1. Lưu thông báo vào Session
            $_SESSION['crud_message'] = "Cập nhật nhân viên **" . htmlspecialchars($tenNV) . "** thành công!";
            $_SESSION['crud_message_type'] = "success";
            
            // 2. Đóng kết nối và chuyển hướng
            if (isset($conn) && $conn) $conn->close();
            
            // Chuyển hướng về trang danh sách nhân viên
            header("Location: ../employees.php"); 
            exit();
        }
    }
}

// ==========================================================
// NHÚNG HEADER VÀ PHẦN MỞ ĐẦU LAYOUT
include '../includes/head.php'; // Đường dẫn ra khỏi process
// ==========================================================
?>

<h2 class="mb-4"><i class="fas fa-user-edit me-2"></i><?php echo htmlspecialchars($page_title); ?></h2>

<!-- Hidden fields để truyền Session message vào JS của Footer -->
<?php if ($message): ?>
<input type="hidden" id="sessionMessage" value="<?php echo htmlspecialchars($message); ?>">
<input type="hidden" id="sessionMessageType" value="<?php echo htmlspecialchars($message_type); ?>">
<?php endif; ?>

<div class="card shadow-sm mb-5">
    <div class="card-header bg-warning text-white">
        <h5 class="mb-0">Chỉnh sửa thông tin: **<?php echo htmlspecialchars($tenNV); ?>**</h5>
    </div>
    <div class="card-body">
        <!-- Đảm bảo action vẫn trỏ đúng về trang này với ID hiện tại -->
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]) . '?id=' . urlencode($maNV); ?>">
            <input type="hidden" name="OriginalMaNV" value="<?php echo htmlspecialchars($maNV); ?>">

            <div class="row g-4">
                <div class="col-md-6 border-end">
                    <h5 class="text-primary mb-3"><i class="fas fa-id-card me-2"></i>Thông tin Nhân Viên</h5>

                    <div class="mb-3">
                        <label for="MaNV" class="form-label fw-bold">Mã Nhân Viên</label>
                        <input type="text" class="form-control" id="MaNV" value="<?php echo htmlspecialchars($maNV); ?>"
                            disabled>
                    </div>

                    <div class="mb-3">
                        <label for="TenNV" class="form-label fw-bold">Tên Nhân Viên <span
                                class="text-danger">(*)</span></label>
                        <input type="text" class="form-control" id="TenNV" name="TenNV" required
                            value="<?php echo htmlspecialchars($tenNV); ?>">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="GioiTinh" class="form-label fw-bold">Giới Tính</label>
                            <select class="form-select" id="GioiTinh" name="GioiTinh">
                                <option value="">-- Chọn Giới Tính --</option>
                                <?php foreach ($gioi_tinh_options as $option): ?>
                                <option value="<?php echo $option; ?>"
                                    <?php echo ($gioiTinh == $option) ? 'selected' : ''; ?>>
                                    <?php echo $option; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="NgaySinh" class="form-label fw-bold">Ngày Sinh</label>
                            <input type="date" class="form-control" id="NgaySinh" name="NgaySinh"
                                value="<?php echo htmlspecialchars($ngaySinh); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="Email" class="form-label fw-bold">Email <span class="text-danger">(*)</span></label>
                        <input type="email" class="form-control" id="Email" name="Email" required
                            value="<?php echo htmlspecialchars($email); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="DiaChi" class="form-label fw-bold">Địa Chỉ</label>
                        <input type="text" class="form-control" id="DiaChi" name="DiaChi"
                            value="<?php echo htmlspecialchars($diaChi); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="SDT" class="form-label fw-bold">Số Điện Thoại</label>
                        <input type="tel" class="form-control" id="SDT" name="SDT"
                            value="<?php echo htmlspecialchars($sdt); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="HinhAnh" class="form-label fw-bold">Hình Ảnh (URL)</label>
                        <input type="url" class="form-control" id="HinhAnh" name="HinhAnh"
                            value="<?php echo htmlspecialchars($hinhAnh); ?>">
                        <?php if (!empty($hinhAnh)): ?>
                        <div class="mt-2 text-center">
                            <img src="/<?php echo htmlspecialchars($hinhAnh); ?>" alt="Ảnh hiện tại"
                                style="width: 80px; height: 80px; object-fit: cover; border-radius: 5px;">
                        </div>
                        <?php endif; ?>
                    </div>

                </div>


                <div class="col-md-6">
                    <h5 class="text-success mb-3"><i class="fas fa-briefcase me-2"></i>Thông tin Công việc</h5>

                    <div class="mb-3">
                        <label for="ChucVu" class="form-label fw-bold">Chức Vụ <span
                                class="text-danger">(*)</span></label>
                        <select class="form-select" id="ChucVu" name="ChucVu" required>
                            <option value="">-- Chọn Chức Vụ --</option>
                            <?php foreach ($chuc_vu_options as $option): ?>
                            <option value="<?php echo $option; ?>"
                                <?php echo ($chucVu == $option) ? 'selected' : ''; ?>>
                                <?php echo $option; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="NgayVaoLam" class="form-label fw-bold">Ngày Vào Làm <span
                                class="text-danger">(*)</span></label>
                        <input type="date" class="form-control" id="NgayVaoLam" name="NgayVaoLam" required
                            value="<?php echo htmlspecialchars($ngayVaoLam); ?>">
                    </div>

                    <div class="mb-3">
                        <label for="LuongCoBan" class="form-label fw-bold">Lương Cơ Bản</label>
                        <input type="number" step="1000" min="0" class="form-control" id="LuongCoBan" name="LuongCoBan"
                            value="<?php echo htmlspecialchars($luongCoBan); ?>">
                    </div>

                    <div class="mb-4">
                        <label for="TrangThai" class="form-label fw-bold">Trạng Thái (NV)</label>
                        <select class="form-select" id="TrangThai" name="TrangThai">
                            <?php foreach ($trang_thai_options as $option): ?>
                            <option value="<?php echo $option; ?>"
                                <?php echo ($trangThai == $option) ? 'selected' : ''; ?>>
                                <?php echo $option; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <hr>

                    <h5 class="text-info mb-3"><i class="fas fa-lock me-2"></i>Thông tin Tài Khoản</h5>

                    <div class="mb-3">
                        <label for="TenDangNhap" class="form-label fw-bold">Tên Đăng Nhập</label>
                        <input type="text" class="form-control" id="TenDangNhap" name="TenDangNhap"
                            value="<?php echo htmlspecialchars($tenDangNhap); ?>"
                            <?php echo empty($tenDangNhap) ? 'placeholder="Chưa có tài khoản. Nhập để tạo mới."' : ''; ?>
                            maxlength="50">
                    </div>

                    <div class="mb-3">
                        <label for="MatKhauMoi" class="form-label fw-bold">Mật Khẩu Mới</label>
                        <input type="password" class="form-control" id="MatKhauMoi" name="MatKhauMoi"
                            placeholder="Bỏ trống nếu không muốn thay đổi mật khẩu" maxlength="255">
                    </div>

                    <div class="mb-3">
                        <label for="TrangThaiTK" class="form-label fw-bold">Trạng Thái (TK)</label>
                        <select class="form-select" id="TrangThaiTK" name="TrangThaiTK">
                            <?php foreach ($trang_thai_tk_options as $option): ?>
                            <option value="<?php echo $option; ?>"
                                <?php echo ($trangThaiTK == $option) ? 'selected' : ''; ?>>
                                <?php echo $option; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="form-text">Trạng thái hiện tại:
                            **<?php echo $tenDangNhap ? htmlspecialchars($trangThaiTK) : 'Chưa có TK'; ?>**</div>
                    </div>

                </div>

                <div class="col-12 mt-4 text-center border-top pt-3">
                    <button type="submit" class="btn btn-warning me-3">
                        <i class="fas fa-sync-alt me-1"></i> Cập Nhật Thông Tin
                    </button>
                    <a href="../employees.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-1"></i> Hủy Bỏ
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<?php 
// NHÚNG FOOTER VÀ PHẦN KẾT THÚC LAYOUT
include '../includes/footer.php'; 
?>
<?php
/**
 * File: add_employee.php
 * Chức năng: Thêm nhân viên mới và tạo tài khoản liên kết. 
 * ĐÃ CẬP NHẬT: Đảm bảo chuyển hướng và lưu SESSION chính xác để hiển thị Toast.
 */

session_start();

// 1. KẾT NỐI CSDL VÀ LẤY TRẠNG THÁI LỖI ($conn, $db_error)
// Đảm bảo đường dẫn này đúng với vị trí của file connection.php
include '../database/connection.php'; 
/** @var mysqli|null $conn Đối tượng kết nối MySQLi. */
/** @var string|null $db_error Thông báo lỗi kết nối CSDL. */


$page_title = 'Thêm Nhân Viên Mới';
// Biến $message và $message_type CHỈ DÙNG để hiển thị lỗi validation trên trang hiện tại.
$message = ''; 
$message_type = '';

// Khởi tạo các biến để giữ giá trị sau khi submit (sticky form)
// KHỐI NHÂN VIÊN
$maNV = $tenNV = $gioiTinh = $ngaySinh = $sdt = $diaChi = $email = $hinhAnh = $chucVu = $trangThai = ''; 
$luongCoBan = 0;

// KHỐI TÀI KHOẢN
$tenDangNhapInput = $matKhau = ''; 
$trangThaiTK = 'Active'; 

// Các lựa chọn cố định cho dropdown
$gioi_tinh_options = ['Nam', 'Nữ', 'Khác'];
$chuc_vu_options = ['Giám Đốc', 'Quản Lý', 'Kế Toán', 'Nhân Viên Bán Hàng', 'Nhân Viên Kho'];
$trang_thai_options = ['Đang làm', 'Nghỉ việc']; 
$trang_thai_tk_options = ['Active', 'Inactive']; 

// Đặt giá trị mặc định
$ngayVaoLam = date('Y-m-d');
$trangThai = 'Đang làm';


// ==========================================================
// 2. XỬ LÝ KHI FORM ĐƯỢC SUBMIT (POST)
// ==========================================================
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // NẾU CÓ LỖI KẾT NỐI CSDL, KHÔNG XỬ LÝ FORM
    if ($db_error) {
        $message = "KHÔNG THỂ THÊM: Lỗi hệ thống CSDL đã được ghi nhận. Vui lòng kiểm tra lại kết nối CSDL.";
        $message_type = "danger";
    } else {
        // Lấy dữ liệu từ form và sanitize
        $maNV = trim($_POST['MaNV'] ?? '');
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
        $tenDangNhapInput = trim($_POST['TenDangNhap'] ?? '');
        $matKhau = $_POST['MatKhau'] ?? '';
        $trangThaiTK = $_POST['TrangThaiTK'] ?? 'Active';
        
        // Logic: Nếu Tên Đăng Nhập trống, lấy Mã NV làm Tên Đăng Nhập
        $tenDangNhap = !empty($tenDangNhapInput) ? $tenDangNhapInput : $maNV; 

        // --- KIỂM TRA DỮ LIỆU BẮT BUỘC (Validation) ---
        if (empty($maNV) || empty($tenNV) || empty($email) || empty($chucVu) || empty($ngayVaoLam)) {
            $message = "Vui lòng điền đầy đủ các trường bắt buộc Nhân Viên.";
            $message_type = "danger";
        } 
        else if (empty($tenDangNhap) || empty($matKhau)) {
            $message = "Vui lòng điền đầy đủ Tên Đăng Nhập và Mật Khẩu cho tài khoản.";
            $message_type = "danger";
        }
        else {
            // Mã hóa mật khẩu an toàn
            $matKhauHash = password_hash($matKhau, PASSWORD_DEFAULT);

            // Bắt đầu Transaction
            if (!$conn->begin_transaction()) {
                $message = "Lỗi khi bắt đầu Transaction: " . $conn->error;
                $message_type = "danger";
            }
            $success = false;
            
            try {
                // 1. CHÈN VÀO BẢNG NHANVIEN 
                $sql_nv = "INSERT INTO nhanvien (MaNV, TenNV, GioiTinh, NgaySinh, SDT, DiaChi, Email, HinhAnh, ChucVu, NgayVaoLam, LuongCoBan, TrangThai) 
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                
                $stmt_nv = $conn->prepare($sql_nv);
                if ($stmt_nv === false) {
                    throw new Exception("Lỗi chuẩn bị truy vấn NHANVIEN: " . $conn->error);
                }
                
                $luongCoBan = (float)str_replace(['.', ','], '', $luongCoBan); 
                $stmt_nv->bind_param("ssssssssssds", $maNV, $tenNV, $gioiTinh, $ngaySinh, $sdt, $diaChi, $email, $hinhAnh, $chucVu, $ngayVaoLam, $luongCoBan, $trangThai);
                
                if (!$stmt_nv->execute()) {
                    if ($conn->errno == 1062) { 
                        throw new Exception("Lỗi: Mã nhân viên (**{$maNV}**) hoặc Email (**{$email}**) đã tồn tại.");
                    }
                    throw new Exception("Lỗi khi thêm nhân viên: " . $stmt_nv->error);
                }
                $stmt_nv->close();

                // 2. CHÈN VÀO BẢNG TAIKHOAN 
                $sql_tk = "INSERT INTO taikhoan (TenDangNhap, MatKhauHash, MaNV, ChucVu, TrangThai) 
                           VALUES (?, ?, ?, ?, ?)";
                
                $stmt_tk = $conn->prepare($sql_tk);
                if ($stmt_tk === false) {
                    throw new Exception("Lỗi chuẩn bị truy vấn TAIKHOAN: " . $conn->error);
                }

                $stmt_tk->bind_param("sssss", $tenDangNhap, $matKhauHash, $maNV, $chucVu, $trangThaiTK);
                
                if (!$stmt_tk->execute()) {
                      if ($conn->errno == 1062) { 
                        throw new Exception("Lỗi: Tên đăng nhập (**{$tenDangNhap}**) đã tồn tại. Vui lòng chọn Tên Đăng Nhập khác.");
                    }
                    throw new Exception("Lỗi khi tạo tài khoản: " . $stmt_tk->error);
                }
                $stmt_tk->close();
                
                $conn->commit();
                $success = true;

            } catch (Exception $e) {
                $conn->rollback();
                $message = "Lỗi hệ thống/CSDL: " . $e->getMessage();
                $message_type = "danger";
            }
            
            // Nếu thành công, chuyển hướng VÀ TẠO TOAST
            if ($success) {
                // 1. Lưu thông báo vào Session để hiển thị TOAST trên trang đích (employees.php)
                $_SESSION['crud_message'] = "Thêm nhân viên **" . htmlspecialchars($tenNV) . "** và tạo tài khoản thành công!";
                $_SESSION['crud_message_type'] = "success";
                
                // 2. Đóng kết nối và chuyển hướng
                if (isset($conn) && $conn) $conn->close();
                
                // Đảm bảo đường dẫn này trỏ đến trang danh sách nhân viên
                header("Location: ../employees.php"); 
                exit();
            }
        }
    } // End if ($db_error) else
}

// ==========================================================
// 3. NHÚNG HEADER VÀ PHẦN MỞ ĐẦU LAYOUT
// ==========================================================
// Lưu ý: File head.php cần chứa Bootstrap CSS và các thiết lập cơ bản
include '../includes/head.php'; 
?>

<main class="container mt-5">

    <?php if ($db_error): ?>
    <div class="alert alert-danger shadow-lg" role="alert">
        <h4 class="alert-heading"><i class="fas fa-exclamation-triangle me-2"></i>Lỗi Hệ Thống CSDL</h4>
        <p>Không thể thực hiện chức năng Thêm Nhân Viên do lỗi kết nối CSDL:</p>
        <hr>
        <p class="mb-0 fw-bold"><?php echo htmlspecialchars($db_error); ?></p>
        <p class="mt-2"><small>Vui lòng kiểm tra lại thông số kết nối (`database/connection.php`).</small></p>
    </div>
    <?php endif; ?>


    <h2 class="mb-4"><i class="fas fa-user-plus me-2"></i><?php echo htmlspecialchars($page_title); ?></h2>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-5">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Thông tin nhân viên và tài khoản</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>"
                <?php echo $db_error ? 'onsubmit="return false;"' : ''; ?>>
                <div class="row g-4">

                    <div class="col-md-6 border-end">
                        <h5 class="text-primary mb-3"><i class="fas fa-id-card me-2"></i>Thông tin Nhân Viên</h5>

                        <div class="mb-3">
                            <label for="MaNV" class="form-label fw-bold">Mã Nhân Viên <span
                                    class="text-danger">(*)</span></label>
                            <input type="text" class="form-control" id="MaNV" name="MaNV" required
                                value="<?php echo htmlspecialchars($maNV); ?>" maxlength="10"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                            <div class="form-text">Mã NV sẽ được dùng làm Tên Đăng Nhập mặc định nếu bạn bỏ trống.</div>
                        </div>

                        <div class="mb-3">
                            <label for="TenNV" class="form-label fw-bold">Tên Nhân Viên <span
                                    class="text-danger">(*)</span></label>
                            <input type="text" class="form-control" id="TenNV" name="TenNV" required
                                value="<?php echo htmlspecialchars($tenNV); ?>" maxlength="100"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="GioiTinh" class="form-label fw-bold">Giới Tính</label>
                                <select class="form-select" id="GioiTinh" name="GioiTinh"
                                    <?php echo $db_error ? 'disabled' : ''; ?>>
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
                                    value="<?php echo htmlspecialchars($ngaySinh); ?>"
                                    <?php echo $db_error ? 'disabled' : ''; ?>>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="Email" class="form-label fw-bold">Email <span
                                    class="text-danger">(*)</span></label>
                            <input type="email" class="form-control" id="Email" name="Email" required
                                value="<?php echo htmlspecialchars($email); ?>" maxlength="100"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                        </div>

                        <div class="mb-3">
                            <label for="DiaChi" class="form-label fw-bold">Địa Chỉ</label>
                            <input type="text" class="form-control" id="DiaChi" name="DiaChi"
                                value="<?php echo htmlspecialchars($diaChi); ?>" maxlength="255"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                        </div>

                        <div class="mb-3">
                            <label for="SDT" class="form-label fw-bold">Số Điện Thoại</label>
                            <input type="tel" class="form-control" id="SDT" name="SDT"
                                value="<?php echo htmlspecialchars($sdt); ?>" maxlength="20"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                        </div>
                    </div>


                    <div class="col-md-6">
                        <h5 class="text-success mb-3"><i class="fas fa-briefcase me-2"></i>Thông tin Công việc</h5>

                        <div class="mb-3">
                            <label for="ChucVu" class="form-label fw-bold">Chức Vụ <span
                                    class="text-danger">(*)</span></label>
                            <select class="form-select" id="ChucVu" name="ChucVu" required
                                <?php echo $db_error ? 'disabled' : ''; ?>>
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
                                value="<?php echo htmlspecialchars($ngayVaoLam); ?>"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                        </div>

                        <div class="mb-3">
                            <label for="LuongCoBan" class="form-label fw-bold">Lương Cơ Bản</label>
                            <input type="number" step="1000" min="0" class="form-control" id="LuongCoBan"
                                name="LuongCoBan" value="<?php echo htmlspecialchars($luongCoBan); ?>"
                                placeholder="Ví dụ: 8000000" <?php echo $db_error ? 'disabled' : ''; ?>>
                        </div>

                        <div class="mb-4">
                            <label for="TrangThai" class="form-label fw-bold">Trạng Thái (NV)</label>
                            <select class="form-select" id="TrangThai" name="TrangThai"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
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
                                value="<?php echo htmlspecialchars($tenDangNhapInput); ?>" maxlength="50"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                            <div class="form-text text-info">Nếu trống, Mã NV sẽ được sử dụng làm Tên Đăng Nhập.</div>
                        </div>

                        <div class="mb-3">
                            <label for="MatKhau" class="form-label fw-bold">Mật Khẩu <span
                                    class="text-danger">(*)</span></label>
                            <input type="password" class="form-control" id="MatKhau" name="MatKhau" required
                                maxlength="255" <?php echo $db_error ? 'disabled' : ''; ?>>
                            <div class="form-text">Mật khẩu phải đủ mạnh và được lưu trữ hash.</div>
                        </div>

                        <div class="mb-3">
                            <label for="TrangThaiTK" class="form-label fw-bold">Trạng Thái (TK)</label>
                            <select class="form-select" id="TrangThaiTK" name="TrangThaiTK"
                                <?php echo $db_error ? 'disabled' : ''; ?>>
                                <?php foreach ($trang_thai_tk_options as $option): ?>
                                <option value="<?php echo $option; ?>"
                                    <?php echo ($trangThaiTK == $option) ? 'selected' : ''; ?>>
                                    <?php echo $option; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                    </div>

                    <div class="col-12 mt-4 text-center border-top pt-3">
                        <button type="submit" class="btn btn-success me-3" <?php echo $db_error ? 'disabled' : ''; ?>>
                            <i class="fas fa-save me-1"></i> Lưu Nhân Viên & Tạo Tài Khoản
                        </button>
                        <a href="../employees.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Quay Lại
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>

</main>

<?php
// ==========================================================
// 5. NHÚNG FOOTER VÀ ĐÓNG KẾT NỐI CSDL CUỐI CÙNG
// ==========================================================
include '../includes/footer.php'; 

// ĐÓNG KẾT NỐI CSDL 
if (isset($conn) && $conn) {
    $conn->close();
}
// Không cần thẻ đóng PHP ở cuối file nếu đó là file PHP thuần
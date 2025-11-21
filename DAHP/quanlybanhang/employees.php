<?php
// File: employees.php - Trang Quản lý Nhân Viên (Sử dụng Toast Notification)

// === ĐẢM BẢO DÒNG NÀY Ở VỊ TRÍ ĐẦU TIÊN CỦA TẤT CẢ CÁC FILE ===
session_start();

$page_title = 'Quản Lý Nhân Viên'; 
$employees_data = []; 
$message = ''; 
$message_type = '';
$search_query = trim($_GET['query'] ?? ''); 

// ==========================================================
// 1. KẾT NỐI CSDL VÀ KHỞI TẠO BIẾN
// ==========================================================
include 'database/connection.php'; 

$db_error = $db_error ?? ''; 

// ==========================================================
// 2. LOGIC TÌM KIẾM VÀ TRUY VẤN DỮ LIỆU
// ==========================================================
// ... (Giữ nguyên logic tìm kiếm và truy vấn CSDL) ...

$sql_search = '';
$search_param = null;

if (!empty($search_query)) {
    $sql_search = " WHERE nv.TenNV LIKE ? OR nv.MaNV LIKE ?";
    $search_param = "%" . $search_query . "%";
}

if ($db_error) { 
    // Lỗi CSDL -> Hiển thị Alert
    $message = "Lỗi CSDL: Không thể tải danh sách nhân viên. Chi tiết: " . $db_error;
    $message_type = "danger";
} else {
    $sql = "SELECT nv.*, tk.TrangThai AS TrangThaiTK, tk.TenDangNhap
            FROM nhanvien nv
            LEFT JOIN taikhoan tk ON nv.MaNV = tk.MaNV" . $sql_search . " 
            ORDER BY FIELD(nv.ChucVu, 'Giám Đốc', 'Quản Lý', 'Kế Toán', 'Nhân Viên Bán Hàng', 'Nhân Viên Kho'), nv.TenNV ASC";
    $stmt = null;

    try {
        $stmt = $conn->prepare($sql);

        if ($stmt === false) {
            throw new Exception("Lỗi chuẩn bị truy vấn: " . $conn->error);
        }
        
        if (!empty($search_query)) {
            $stmt->bind_param("ss", $search_param, $search_param); 
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $employees_data[] = $row;
            }
        } else {
            if (!empty($search_query)) {
                $message = "Không tìm thấy nhân viên nào phù hợp với từ khóa: **" . htmlspecialchars($search_query) . "**.";
                $message_type = "warning";
            } else {
                $message = "Hiện chưa có nhân viên nào trong hệ thống.";
                $message_type = "info";
            }
        }

    } catch (Exception $e) {
        $message = "Lỗi CSDL: " . $e->getMessage();
        $message_type = "danger";
    } finally {
        if ($stmt) $stmt->close();
    }
}

// ==========================================================
// 3. TÁCH VÀ XÓA THÔNG BÁO CRUD TỪ SESSION (Dùng cho Toast)
// ==========================================================
$crud_message_session = $_SESSION['crud_message'] ?? '';
$crud_message_type_session = $_SESSION['crud_message_type'] ?? '';

unset($_SESSION['crud_message']);
unset($_SESSION['crud_message_type']);

// ==========================================================
// 4. HÀM HỖ TRỢ
// ==========================================================
function get_badge_color($chuc_vu) {
    switch ($chuc_vu) {
        case 'Giám Đốc':
        case 'Quản Lý':
        case 'Quản Lý Kho':
            return 'bg-primary';
        case 'Kế Toán':
            return 'bg-secondary';
        case 'Nhân Viên Bán Hàng':
        case 'Nhân Viên Kho':
            return 'bg-info';
        default:
            return 'bg-dark'; // Mặc định
    }
}

// ==========================================================
// 5. NHÚNG PHẦN MỞ ĐẦU HTML
// ==========================================================
include 'includes/head.php'; 
?>

<h2 class="mb-4"><i class="fas fa-users me-2"></i><?php echo htmlspecialchars($page_title); ?></h2>

<!-- 🛑 TOAST CONTAINER: Hiển thị thông báo CRUD ở góc trên bên phải -->
<div aria-live="polite" aria-atomic="true" class="position-relative">
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1051;">
    </div>
</div>

<?php 
// Hiển thị thông báo CSDL/Tìm kiếm (Alert bar) - chỉ khi không có Modal CRUD
if ($message && empty($crud_message_session)): ?>
<div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
    <?php echo $message; ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>


<div class="card shadow mb-4 p-3 border-0">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">

        <!-- Nút Thêm Mới -->
        <a href="process/add_employee.php" class="btn btn-success me-3 mb-2 mb-md-0">
            <i class="fas fa-user-plus me-1"></i> Thêm nhân viên mới
        </a>

        <!-- Form Tìm Kiếm -->
        <form method="GET" action="employees.php" class="d-flex flex-grow-1" style="max-width: 500px;">
            <input type="text" name="query" class="form-control me-2" placeholder="Tìm kiếm theo Tên hoặc Mã NV..."
                value="<?php echo htmlspecialchars($search_query); ?>">
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i></button>
            <?php if (!empty($search_query)): ?>
            <a href="employees.php" class="btn btn-outline-secondary ms-2" title="Xóa tìm kiếm">
                <i class="fas fa-times"></i>
            </a>
            <?php endif; ?>
        </form>

    </div>

    <hr>
    <h4>Tổng số nhân viên: **<?php echo number_format(count($employees_data)); ?>**</h4>
</div>


<div class="row g-3">
    <?php 
    // 6. VÒNG LẶP HIỂN THỊ DỮ LIỆU NHÂN VIÊN
    if (count($employees_data) > 0):
        foreach ($employees_data as $employee):
            $badge_color = get_badge_color($employee['ChucVu']);

            // Xác định trạng thái Tài Khoản
            $maNV = htmlspecialchars($employee['MaNV']);
            $tenNV = htmlspecialchars($employee['TenNV']);
            $tenDangNhap = htmlspecialchars($employee['TenDangNhap'] ?? 'N/A');
            $trangThaiTK = $employee['TrangThaiTK'] ?? null;
            $tk_badge_text = $trangThaiTK ? ($trangThaiTK == 'Active' ? 'Kích hoạt' : 'Vô hiệu hóa') : 'Chưa có TK';
            $tk_badge_color = $trangThaiTK ? ($trangThaiTK == 'Active' ? 'text-success' : 'text-danger') : 'text-muted';
            $trangThaiNV = htmlspecialchars($employee['TrangThai']);
            $nv_status_color = $trangThaiNV == 'Đang làm' ? 'success' : 'secondary';
            $hinhAnh = htmlspecialchars($employee['HinhAnh'] ?? 'image/placeholder.png');
    ?>
    <div class="col-12">
        <div class="card shadow-sm border-start border-<?php echo str_replace('bg-', '', $badge_color); ?> border-5">
            <div class="row g-0 align-items-stretch">


                <!-- Cột 1: Ảnh, Mã NV, Chức Vụ -->
                <div
                    class="col-md-2 p-3 d-flex flex-column align-items-center justify-content-center border-end bg-light">
                    <img src="<?php echo $hinhAnh; ?>" class="rounded-circle shadow"
                        alt="Ảnh nhân viên <?php echo $tenNV; ?>"
                        style="width: 100px; height: 100px; object-fit: cover" />
                    <p class="mt-2 mb-0 fw-bold text-primary"><?php echo $maNV; ?></p>
                    <span
                        class="badge <?php echo $badge_color; ?>"><?php echo htmlspecialchars($employee['ChucVu']); ?></span>
                </div>


                <!-- Cột 2: Thông tin chi tiết -->
                <div class="col-md-7 p-3 border-end">
                    <h5 class="card-title text-dark mb-2">
                        <?php echo $tenNV; ?>
                        <span
                            class="badge text-<?php echo $nv_status_color; ?> bg-transparent border border-<?php echo $nv_status_color; ?> ms-2 fw-normal">
                            <?php echo $trangThaiNV; ?>
                        </span>
                    </h5>

                    <div class="row small">
                        <div class="col-lg-6 mb-1">
                            <i class="fas fa-venus-mars me-1 text-secondary"></i> **Giới
                            tính**:
                            <?php echo htmlspecialchars($employee['GioiTinh'] ?? 'N/A'); ?>
                        </div>
                        <div class="col-lg-6 mb-1">
                            <i class="fas fa-calendar-alt me-1 text-secondary"></i> **Ngày
                            Sinh**:
                            <?php echo $employee['NgaySinh'] ? date('d/m/Y', strtotime($employee['NgaySinh'])) : 'N/A'; ?>
                        </div>
                        <div class="col-lg-6 mb-1">
                            <i class="fas fa-calendar-check me-1 text-secondary"></i> **Ngày
                            Vào Làm**:
                            <?php echo $employee['NgayVaoLam'] ? date('d/m/Y', strtotime($employee['NgayVaoLam'])) : 'N/A'; ?>
                        </div>
                        <div class="col-lg-6 mb-1">
                            <i class="fas fa-money-bill-alt me-1 text-secondary"></i>
                            **Lương CB**:
                            <?php echo number_format($employee['LuongCoBan'], 0, ',', '.'); ?> VND
                        </div>
                    </div>

                    <p class="card-text mb-1 small">
                        <i class="fas fa-phone-alt me-1 text-secondary"></i> **SĐT**:
                        <?php echo htmlspecialchars($employee['SDT']); ?>
                    </p>
                    <p class="card-text mb-1 small">
                        <i class="fas fa-map-marker-alt me-1 text-secondary"></i> **Địa chỉ**:
                        <?php echo htmlspecialchars($employee['DiaChi']); ?>
                    </p>
                    <p class="card-text mb-0 small">
                        <i class="fas fa-envelope me-1 text-secondary"></i> **Email**:
                        <?php echo htmlspecialchars($employee['Email']); ?>
                    </p>

                </div>


                <!-- Cột 3: Tài khoản & Thao tác -->
                <div class="col-md-3 p-3 d-flex flex-column justify-content-between text-center">
                    <div>
                        <h6 class="text-muted mb-2">Quản lý Tài Khoản</h6>
                        <p class="small fw-bold mb-1">
                            <i class="fas fa-user-circle me-1"></i> Tên đăng nhập:
                            **<?php echo $tenDangNhap; ?>**
                        </p>
                        <p class="small mb-3 <?php echo $tk_badge_color; ?>">
                            <i class="fas fa-shield-alt me-1"></i> **Trạng Thái TK**:
                            **<?php echo $tk_badge_text; ?>**
                        </p>
                    </div>

                    <div class="action-buttons mt-auto">
                        <a href="process/edit_employee.php?id=<?php echo urlencode($employee['MaNV']); ?>"
                            class="btn btn-sm btn-warning w-100 mb-2" title="Chỉnh sửa thông tin">
                            <i class="fas fa-edit"></i> Chỉnh sửa
                        </a>
                        <button type="button" class="btn btn-sm btn-danger w-100" data-bs-toggle="modal"
                            data-bs-target="#deleteModal<?php echo $maNV; ?>" title="Xóa nhân viên">
                            <i class="fas fa-trash-alt"></i> Xóa
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>


    <!-- Modal Xác nhận Xóa -->
    <div class="modal fade" id="deleteModal<?php echo $maNV; ?>" tabindex="-1" aria-labelledby="deleteModalLabel"
        aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteModalLabel">XÁC NHẬN XÓA NHÂN VIÊN</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Bạn có chắc chắn muốn xóa nhân viên **<?php echo $tenNV; ?>** (Mã:
                        <?php echo $maNV; ?>) không?</p>
                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-exclamation-triangle me-1"></i> Hành động này sẽ xóa cả
                        dữ liệu nhân viên và
                        tài khoản liên quan **vĩnh viễn**.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <form method="POST" action="process/delete_employee.php" style="display:inline;">
                        <input type="hidden" name="ma_nv_to_delete" value="<?php echo $maNV; ?>">
                        <button type="submit" name="delete_employee" class="btn btn-danger">
                            <i class="fas fa-trash-alt me-1"></i> Xóa Vĩnh Viễn
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php 
        endforeach; 
    endif;
    ?>
</div>


<?php
// ==========================================================
// 7. LOGIC KÍCH HOẠT TOAST BẰNG JAVASCRIPT (THAY THẾ MODAL CŨ)
// ==========================================================

// BỔ SUNG: HÀM TIỆN ÍCH CHO TOAST (Giống materials.php)
function get_toast_icon($type) {
    switch ($type) {
        case 'success': return '<i class="fas fa-check-circle me-2"></i>';
        case 'danger': return '<i class="fas fa-times-circle me-2"></i>';
        case 'warning': return '<i class="fas fa-exclamation-triangle me-2"></i>';
        case 'info': return '<i class="fas fa-info-circle me-2"></i>';
        default: return '';
    }
}

if (!empty($crud_message_session)): 
    $icon = get_toast_icon($crud_message_type_session);
    // Escape message để nhúng vào JS an toàn
    $safe_message = addslashes($crud_message_session); 
?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // --- BƯỚC 1: KIỂM TRA LOGIC CÓ CHẠY KHÔNG ---
    console.log("DEBUG: Logic Toast đã chạy.");
    console.log("DEBUG: Message Content: ", '<?php echo $icon . $safe_message; ?>');

    // --- BƯỚC 2: KIỂM TRA THƯ VIỆN BOOTSTRAP CÓ SẴN SÀNG KHÔNG ---
    if (typeof bootstrap === 'undefined' || typeof bootstrap.Toast === 'undefined') {
        console.error("LỖI CRITICAL: Thư viện Bootstrap 5 JavaScript (hoặc Toast) chưa được tải.");
        // Nếu console log này hiện ra, hãy kiểm tra file footer.php
        return;
    }

    const toastContainer = document.querySelector('.toast-container');

    // Tận dụng icon và message đã được PHP xử lý và escape
    const messageContent = '<?php echo $icon . $safe_message; ?>';
    const type = '<?php echo $crud_message_type_session; ?>';
    // Xác định màu chữ cho Toast: dùng chữ đen nếu là Warning/Info
    const textColor = (type === 'warning' || type === 'info') ? 'text-dark' : 'text-white';

    // Tạo HTML cho Toast
    // data-bs-delay="5000" giúp toast tự biến mất sau 5 giây
    const toastHTML = `
        <div class="toast align-items-center ${textColor} bg-${type} border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="5000">
            <div class="d-flex">
                <div class="toast-body fw-bold">
                    ${messageContent}
                </div>
                <!-- Nút đóng thủ công -->
                <button type="button" class="btn-close ${textColor === 'text-white' ? 'btn-close-white' : ''} me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;

    // Chèn Toast vào container và hiển thị
    toastContainer.innerHTML = toastHTML;
    const toastEl = toastContainer.querySelector('.toast');
    // Khởi tạo Bootstrap Toast
    const toast = new bootstrap.Toast(toastEl);
    toast.show();
});
</script>
<?php endif; // End if (!empty($crud_message_session)) ?>


<?php
// ==========================================================
// 8. NHÚNG FOOTER VÀ ĐÓNG KẾT NỐI
// ==========================================================
include 'includes/footer.php'; 

// Đóng kết nối CSDL nếu nó đang mở
if (isset($conn) && $conn) {
    $conn->close();
}
?>
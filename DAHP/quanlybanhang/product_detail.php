<?php
// File: product_detail.php - Trang hiển thị chi tiết 1 sản phẩm

// 1. Kết nối CSDL và Khởi tạo session
session_start();
$user_role = $_SESSION['ChucVu'] ?? 'Nhân Viên';

include 'database/connection.php'; 

// Khởi tạo các biến
$page_title = 'Chi Tiết Sản Phẩm'; 
$san_pham = null; // Biến lưu dữ liệu sản phẩm
$error_message = '';
$image_urls = []; // Mảng để lưu các URL hình ảnh

// ===========================================
// BƯỚC 2: XỬ LÝ LẤY ID TỪ URL VÀ TRUY VẤN CSDL
// ===========================================
if (isset($_GET['id'])) {
    $ma_sp = trim($_GET['id']);
    
    // Đảm bảo MaSP không rỗng
    if (!empty($ma_sp)) {
        
        // Truy vấn CSDL để lấy toàn bộ thông tin chi tiết
        $sql = "SELECT MaSP, TenSP, SL, DV, HA, NgayNhap, GiaNhap, GiaBan, GhiChu, MaDT_NCC 
                FROM khosanpham 
                WHERE MaSP = ?";
        
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("s", $ma_sp);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows === 1) {
                $san_pham = $result->fetch_assoc();
                $page_title = 'Chi Tiết: ' . htmlspecialchars($san_pham['TenSP']);

                // --- BƯỚC MỚI: XỬ LÝ NHIỀU HÌNH ẢNH TỪ CSDL ---
                $hinh_anh_chuoi = $san_pham['HA'] ?? '';
                // Tách chuỗi URL hình ảnh (Giả định chúng được phân tách bằng dấu chấm phẩy ';')
                $raw_image_array = explode(';', $hinh_anh_chuoi);
                
                // Lọc bỏ các phần tử rỗng và thêm tiền tố /image/ nếu URL không phải là full URL
                foreach ($raw_image_array as $img_url) {
                    $img_url = trim($img_url);
                    if (!empty($img_url)) {
                        // Kiểm tra xem đây có phải là một URL đầy đủ (ví dụ: bắt đầu bằng http:// hoặc https://)
                        if (filter_var($img_url, FILTER_VALIDATE_URL)) {
                            $image_urls[] = $img_url; // Nếu là URL đầy đủ, sử dụng trực tiếp
                        } else {
                            $image_urls[] = "/image/" . htmlspecialchars($img_url); // Nếu là tên file, thêm tiền tố /image/
                        }
                    }
                }

                // Nếu sau khi xử lý vẫn không có URL nào, dùng placeholder
                if (empty($image_urls)) {
                    $image_urls[] = 'https://placehold.co/400x300/DDDDDD/333333/png?text=No+Image'; // Ảnh placeholder mặc định
                }
                // --- KẾT THÚC XỬ LÝ HÌNH ẢNH ---

            } else {
                $error_message = "Không tìm thấy sản phẩm có mã **{$ma_sp}**.";
            }
            $stmt->close();
        } else {
            $error_message = "Lỗi truy vấn CSDL: " . $conn->error;
        }
    } else {
        $error_message = "Mã Sản Phẩm không hợp lệ.";
    }
} else {
    $error_message = "Thiếu Mã Sản Phẩm (ID) trong URL.";
}

$conn->close();

// 3. Tải các phần tử dùng chung
include 'includes/head.php'; 
?>

<main class="container mt-5">
    <h2 class="mb-4"><i class="fas fa-info-circle me-2"></i>Chi Tiết Sản Phẩm</h2>

    <?php if ($error_message): ?>
    <div class="alert alert-danger" role="alert">
        <?php echo $error_message; ?>
        <p><a href="products.php" class="btn btn-sm btn-danger mt-2">Quay lại Trang Sản Phẩm</a></p>
    </div>
    <?php elseif ($san_pham): ?>

    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><?php echo htmlspecialchars($san_pham['TenSP']); ?> (Mã:
                <?php echo htmlspecialchars($san_pham['MaSP']); ?>)</h4>
        </div>
        <div class="card-body p-4">
            <div class="row">

                <div class="col-md-5 text-center border-end">
                    <h6 class="text-muted mb-3">Hình ảnh Sản phẩm</h6>

                    <div id="productCarousel" class="carousel slide border rounded shadow-sm" data-bs-ride="carousel">

                        <?php if (count($image_urls) > 1): ?>
                        <div class="carousel-indicators">
                            <?php foreach ($image_urls as $index => $url): ?>
                            <button type="button" data-bs-target="#productCarousel"
                                data-bs-slide-to="<?php echo $index; ?>"
                                class="<?php echo ($index == 0) ? 'active' : ''; ?>"
                                aria-current="<?php echo ($index == 0) ? 'true' : 'false'; ?>"
                                aria-label="Slide <?php echo $index + 1; ?>">
                            </button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div class="carousel-inner">
                            <?php foreach ($image_urls as $index => $url): ?>
                            <div class="carousel-item <?php echo ($index == 0) ? 'active' : ''; ?>">
                                <img src="<?php echo $url; ?>" class="d-block w-100"
                                    alt="Ảnh sản phẩm <?php echo $index + 1; ?>"
                                    style="max-height: 400px; width: auto; object-fit: contain;">
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (count($image_urls) > 1): // Chỉ hiển thị nếu có nhiều hơn 1 ảnh ?>
                        <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel"
                            data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#productCarousel"
                            data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="col-md-4 border-end">
                    <h5 class="text-secondary mb-3">Thông tin Cơ bản</h5>
                    <p><strong>Số lượng tồn:</strong> <span
                            class="text-info fw-bold"><?php echo number_format($san_pham['SL']); ?>
                            <?php echo htmlspecialchars($san_pham['DV']); ?></span></p>
                    <p><strong>Đơn Vị Tính:</strong> <?php echo htmlspecialchars($san_pham['DV']); ?></p>
                    <p><strong>Ngày Nhập:</strong> <?php echo date('d/m/Y', strtotime($san_pham['NgayNhap'])); ?></p>
                    <p><strong>Nhà Cung Cấp (NCC):</strong> <span
                            class="fw-bold"><?php echo htmlspecialchars($san_pham['MaDT_NCC']); ?></span></p>
                    <hr>
                    <p><strong>Giá Nhập:</strong> <span
                            class="text-success fw-bold"><?php echo number_format($san_pham['GiaNhap']); ?> VND</span>
                    </p>
                    <p><strong>Giá Bán:</strong> <span
                            class="text-danger fw-bold"><?php echo number_format($san_pham['GiaBan']); ?> VND</span></p>
                </div>

                <div class="col-md-3">
                    <h5 class="mb-3">Ghi chú Sản phẩm</h5>
                    <div class="form-control" style="min-height: 200px; background-color: #f8f9fa; overflow-y: auto;">
                        <?php 
                            $ghi_chu = !empty($san_pham['GhiChu']) ? htmlspecialchars($san_pham['GhiChu']) : 'Không có ghi chú chi tiết.';
                            echo nl2br($ghi_chu); 
                            ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="card-footer text-end">
            <?php if ($user_role === 'Quản Lý'): ?>
            <a href="materials.php?id=<?php echo $san_pham['MaSP']; ?>" class="btn btn-warning me-2">
                <i class="fas fa-edit me-1"></i> Chỉnh sửa
            </a>
            <?php endif; ?>

            <a href="products.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-1"></i> Quay lại Trang Sản Phẩm
            </a>
        </div>
    </div>

    <?php endif; ?>
</main>

<?php
include 'includes/footer.php'; 
?>
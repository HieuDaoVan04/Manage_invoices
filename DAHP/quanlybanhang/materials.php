    <?php
    // File: materials.php - Trang Quản lý Sản Phẩm (Kho Hàng)

    // BẮT ĐẦU SESSION: Quan trọng để hiển thị thông báo flash (tạo/sửa/xóa)
    session_start();

    // 1. Khai báo tiêu đề và Kết nối CSDL
    $page_title = 'Quản Lý Sản Phẩm Trong Kho';
    include 'database/connection.php'; 

    // Khởi tạo mảng sản phẩm và biến lỗi
    $san_pham_array = [];
    $error_message = '';
    $TON_KHO_THAP_NGUONG = 50; // <<< ĐỊNH NGHĨA NGƯỠNG CẢNH BÁO TỒN KHO THẤP

    // 2. Truy vấn dữ liệu từ CSDL
    $sql = "SELECT MaSP, TenSP, SL, DV, HA, NgayNhap, GiaNhap, GiaBan, GhiChu, MaDT_NCC 
            FROM khosanpham 
            ORDER BY MaSP ASC";

    $result = $conn->query($sql);

    if ($result === false) {
        $error_message = "Lỗi truy vấn CSDL: " . $conn->error;
    } else {
        while ($row = $result->fetch_assoc()) {
            $san_pham_array[] = $row;
        }
        $result->free();
    }

    // Lấy thông báo từ session (từ các file process/add, edit, delete)
    $toast_message = '';
    $toast_type = ''; // success, danger, warning

    if (isset($_SESSION['crud_message'])) {
        $toast_message = $_SESSION['crud_message'];
        $toast_type = $_SESSION['crud_message_type'];
        
        // Xóa session sau khi lấy để tránh hiển thị lại
        unset($_SESSION['crud_message']);
        unset($_SESSION['crud_message_type']);
    }

    $conn->close();
    ?>

    <?php include 'includes/head.php'; ?>

    <div aria-live="polite" aria-atomic="true" class="position-relative">
        <div class="toast-container position-fixed top-0 end-0 p-3">
        </div>
    </div>

    <main class="container mt-5">
        <h2 class="mb-4"><i class="fas fa-cubes me-2"></i>Quản Lý Sản Phẩm (Kho Hàng)</h2>

        <?php if ($error_message): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo $error_message; ?>
        </div>
        <?php endif; ?>

        <div class="d-flex justify-content-between mb-3">
            <h4>Tổng số loại sản phẩm: **<?php echo number_format(count($san_pham_array)); ?>**</h4>
            <a href="process/add_material.php" class="btn btn-success">
                <i class="fas fa-plus-circle me-1"></i> Thêm Sản Phẩm Mới
            </a>
        </div>

        <?php
        // Đếm số lượng sản phẩm có tồn kho thấp
        $low_stock_count = 0;
        foreach ($san_pham_array as $sp) {
            if ($sp['SL'] < $TON_KHO_THAP_NGUONG) {
                $low_stock_count++;
            }
        }
        ?>

        <?php if ($low_stock_count > 0): ?>
        <div class="alert alert-warning mb-4 shadow-sm" role="alert">
            <i class="fas fa-warehouse me-2"></i>
            **CẢNH BÁO KHO HÀNG:** Hiện có **<?php echo number_format($low_stock_count); ?>** loại sản phẩm
            đang có số lượng tồn kho thấp (dưới **<?php echo $TON_KHO_THAP_NGUONG; ?>**). Vui lòng kiểm tra và tiến hành
            nhập hàng!
        </div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Mã SP</th>
                        <th>Tên Sản Phẩm</th>
                        <th>SL Tồn</th>
                        <th>ĐVT</th>
                        <th>Giá Bán</th>
                        <th>Ngày Nhập</th>
                        <th>NCC</th>
                        <th style="width: 180px;">Hành Động</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($san_pham_array) > 0): ?>
                    <?php foreach ($san_pham_array as $san_pham): 
                        // KIỂM TRA TỒN KHO THẤP
                        $is_low_stock = $san_pham['SL'] < $TON_KHO_THAP_NGUONG;
                        $row_class = $is_low_stock ? 'table-warning' : ''; // Tô vàng hàng nếu tồn kho thấp
                    ?>
                    <tr class="<?php echo $row_class; ?>">
                        <td><?php echo htmlspecialchars($san_pham['MaSP']); ?></td>
                        <td><?php echo htmlspecialchars($san_pham['TenSP']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo $is_low_stock ? 'danger' : 'info'; ?>">
                                <?php echo number_format($san_pham['SL']); ?>
                                <?php if ($is_low_stock): ?>
                                <i class="fas fa-exclamation-triangle ms-1"></i>
                                <?php endif; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($san_pham['DV']); ?></td>
                        <td class="text-danger"><?php echo number_format($san_pham['GiaBan']); ?> VND</td>
                        <td><?php echo date('d/m/Y', strtotime($san_pham['NgayNhap'])); ?></td>
                        <td><?php echo htmlspecialchars($san_pham['MaDT_NCC']); ?></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-info text-white me-1" data-bs-toggle="modal"
                                data-bs-target="#viewModal<?php echo htmlspecialchars($san_pham['MaSP']); ?>">
                                <i class="fas fa-eye"></i>
                            </button>
                            <a href="process/edit_material.php?id=<?php echo urlencode($san_pham['MaSP']); ?>"
                                class="btn btn-sm btn-warning me-1">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal"
                                data-bs-target="#deleteModal<?php echo htmlspecialchars($san_pham['MaSP']); ?>">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted">Kho hàng trống. Vui lòng thêm sản phẩm mới.</td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php 
        foreach ($san_pham_array as $san_pham): 
            $hinh_anh_url = !empty($san_pham['HA']) ? htmlspecialchars($san_pham['HA']) : 'https://via.placeholder.com/150?text=No+Image';
            $ghi_chu = !empty($san_pham['GhiChu']) ? htmlspecialchars($san_pham['GhiChu']) : 'Sản phẩm này chưa có ghi chú.';
        ?>

        <div class="modal fade" id="viewModal<?php echo htmlspecialchars($san_pham['MaSP']); ?>" tabindex="-1"
            aria-labelledby="viewModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title" id="viewModalLabel">CHI TIẾT SẢN PHẨM:
                            <?php echo htmlspecialchars($san_pham['MaSP']); ?></h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row">
                            <div class="col-md-3 text-center border-end">
                                <h6 class="text-muted mb-3">Hình ảnh Sản phẩm</h6>
                                <img src="<?php echo $hinh_anh_url; ?>"
                                    alt="Hình ảnh sản phẩm <?php echo htmlspecialchars($san_pham['TenSP']); ?>"
                                    class="img-fluid rounded shadow-sm"
                                    style="max-height: 150px; width: auto; object-fit: cover;">
                            </div>
                            <div class="col-md-5 border-end">
                                <h4 class="text-primary mb-3"><?php echo htmlspecialchars($san_pham['TenSP']); ?></h4>
                                <p><strong>Mã SP:</strong> <span
                                        class="badge bg-secondary"><?php echo htmlspecialchars($san_pham['MaSP']); ?></span>
                                </p>
                                <p><strong>Ngày Nhập:</strong> <span
                                        class="text-secondary"><?php echo date('d/m/Y', strtotime($san_pham['NgayNhap'])); ?></span>
                                </p>
                                <p><strong>Nhà Cung Cấp:</strong> <span
                                        class="text-dark fw-bold"><?php echo htmlspecialchars($san_pham['MaDT_NCC']); ?></span>
                                </p>
                                <hr>
                                <p><strong>Số lượng tồn:</strong> <span
                                        class="text-info fw-bold"><?php echo number_format($san_pham['SL']); ?>
                                        <?php echo htmlspecialchars($san_pham['DV']); ?></span></p>
                                <p><strong>Giá Nhập:</strong> <span
                                        class="text-success fw-bold"><?php echo number_format($san_pham['GiaNhap']); ?>
                                        VND</span></p>
                                <p><strong>Giá Bán:</strong> <span
                                        class="text-danger fw-bold"><?php echo number_format($san_pham['GiaBan']); ?>
                                        VND</span></p>

                                <div class="mt-3">
                                    <a href="process/edit_material.php?id=<?php echo urlencode($san_pham['MaSP']); ?>"
                                        class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit me-1"></i> Sửa
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-dismiss="modal"
                                        data-bs-toggle="modal"
                                        data-bs-target="#deleteModal<?php echo urlencode($san_pham['MaSP']); ?>">
                                        <i class="fas fa-trash-alt me-1"></i> Xóa
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <h6 class="mb-3">Ghi chú Sản phẩm</h6>
                                <div class="form-control"
                                    style="min-height: 150px; background-color: #f8f9fa; border: none; overflow-y: auto;">
                                    <?php echo nl2br($ghi_chu); ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="deleteModal<?php echo htmlspecialchars($san_pham['MaSP']); ?>" tabindex="-1"
            aria-labelledby="deleteModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title" id="deleteModalLabel">XÁC NHẬN XÓA SẢN PHẨM</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                            aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>Bạn có chắc chắn muốn xóa vĩnh viễn sản phẩm sau khỏi kho hàng không?</p>
                        <h4 class="text-danger">**<?php echo htmlspecialchars($san_pham['TenSP']); ?>** (Mã:
                            <?php echo htmlspecialchars($san_pham['MaSP']); ?>)</h4>
                        <div class="alert alert-warning mt-3">
                            Hành động này không thể hoàn tác!
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                        <form method="POST" action="process/delete_material.php" style="display:inline;">
                            <input type="hidden" name="ma_sp_to_delete"
                                value="<?php echo htmlspecialchars($san_pham['MaSP']); ?>">
                            <button type="submit" name="delete_material" class="btn btn-danger">
                                <i class="fas fa-trash-alt me-1"></i> Xóa Vĩnh Viễn
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <?php 
        endforeach; 
        ?>

    </main>

    <?php 
    // BỔ SUNG: HÀM TIỆN ÍCH CHO TOAST
    function get_toast_icon($type) {
        switch ($type) {
            case 'success': return '<i class="fas fa-check-circle me-2"></i>';
            case 'danger': return '<i class="fas fa-times-circle me-2"></i>';
            case 'warning': return '<i class="fas fa-exclamation-triangle me-2"></i>';
            case 'info': return '<i class="fas fa-info-circle me-2"></i>';
            default: return '';
        }
    }

    if (!empty($toast_message)): 
        $icon = get_toast_icon($toast_type);
        // Escape message để nhúng vào JS an toàn
        $safe_message = addslashes($toast_message); 
    ?>
    <script>
document.addEventListener('DOMContentLoaded', function() {
    const toastContainer = document.querySelector('.toast-container');

    // Tận dụng icon và message đã được PHP xử lý và escape
    const messageContent = '<?php echo $icon . $safe_message; ?>';

    // Tạo HTML cho Toast
    const toastHTML = `
            <div class="toast align-items-center text-white bg-<?php echo $toast_type; ?> border-0" role="alert" aria-live="assertive" aria-atomic="true" data-bs-delay="5000">
                <div class="d-flex">
                    <div class="toast-body">
                        ${messageContent}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
                </div>
            </div>
        `;

    // Chèn Toast vào container và hiển thị
    toastContainer.innerHTML = toastHTML;
    const toastEl = toastContainer.querySelector('.toast');
    const toast = new bootstrap.Toast(toastEl);
    toast.show();
});
    </script>
    <?php endif; ?>

    <?php include 'includes/footer.php'; ?>
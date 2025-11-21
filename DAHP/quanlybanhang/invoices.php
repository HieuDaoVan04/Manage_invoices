<?php
/**
 * File: invoices.php
 * Chức năng: Trang Tạo/Hiển thị chi tiết Hóa Đơn (Bán/Nhập) VÀ SỬ DỤNG DROPDOWN CHO ĐỐI TÁC.
 */
session_start();

// 1. KẾT NỐI CSDL
include 'database/connection.php'; 

// 2. KHỞI TẠO BIẾN & XỬ LÝ ĐẦU VÀO
$current_invoice_id = $_GET['mahd'] ?? 0; 
$current_invoice_id = intval($current_invoice_id); 

// Lấy thông tin loại hóa đơn
$invoice_type_code = strtolower($_GET['type'] ?? 'ban'); 
$invoice_type_display = ($invoice_type_code === 'ban') ? 'Bán' : 'Nhập';

// Xác định loại đối tác và nhãn hiển thị
$doitac_loai_code = ($invoice_type_code === 'ban') ? 'KH' : 'NCC';
$partner_label = ($invoice_type_code === 'ban') ? 'Khách hàng' : 'Nhà Cung Cấp';

// Khởi tạo dữ liệu
$invoice_details = [];
$grand_total = 0;
$db_error = null;
$db_status_message = null; 

$session_ma_nv = $_SESSION['MaNV'] ?? 'NV001'; 
$session_ten_nv = $_SESSION['TenNV'] ?? 'Hệ Thống'; 

$default_invoice_data = [
    'MaHD' => 0, 
    'LoaiHD' => $invoice_type_display,
    'MaDT' => '', // 
    'TenDoiTac' => '', 
    'NgayLap' => date('Y-m-d'),
    'MaNV' => $session_ma_nv, 
    'TenNV' => $session_ten_nv, 
    'TrangThai' => 'Mới',
    'TongTien' => 0.00, 
];
$current_invoice = $default_invoice_data;

// --- HÀM HỖ TRỢ PHP ---
function format_currency($amount) {
    // Sẽ dùng formatCurrency trong JS, nhưng giữ lại cho hiển thị ban đầu
    return number_format($amount, 0, ',', '.') . ' vnđ';
}

function get_status_badge($status) {
    switch ($status) {
        case 'Đã thanh toán': return '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Đã thanh toán</span>';
        case 'Đang chờ xác nhận': return '<span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Đang chờ xác nhận</span>';
        case 'Hủy': return '<span class="badge bg-danger"><i class="fas fa-times-circle"></i> Hủy</span>';
        case 'Mới':
        default: return '<span class="badge bg-secondary"><i class="fas fa-file-alt"></i> Mới</span>';
    }
}

// ==============================================================
// 3. TRUY VẤN DANH SÁCH ĐỐI TÁC (KH hoặc NCC)
// ==============================================================
$available_partners = [];
if ($conn && !$db_error) {
    try {
        $sql_partners = "SELECT MaDT, TenDT FROM doitac WHERE Loai = ? ORDER BY TenDT ASC";
        $stmt_partners = $conn->prepare($sql_partners);
        
        if ($stmt_partners === false) {
             $db_error = "LỖI SQL (Đối tác - Bảng doitac): " . $conn->error; 
        } else {
             $stmt_partners->bind_param("s", $doitac_loai_code); 
             $stmt_partners->execute();
             $result_partners = $stmt_partners->get_result();

             while ($row = $result_partners->fetch_assoc()) {
                 $available_partners[] = $row;
             }
             $stmt_partners->close();
        }
    } catch (Exception $e) {
         $db_error = "Lỗi truy vấn danh sách đối tác: " . $e->getMessage();
    }
}

// 4. TRUY VẤN CSDL (HOÁ ĐƠN) - CHỈ TRUY VẤN KHI CÓ MAHD
if ($conn && !$db_error && $current_invoice_id > 0) {
    try {
        // 4a. Lấy thông tin Hóa Đơn chính
        $sql_hd = "
            SELECT hd.*, nv.TenNV, dt.TenDT AS TenDoiTac
            FROM hoadon hd
            LEFT JOIN nhanvien nv ON hd.MaNV = nv.MaNV
            LEFT JOIN doitac dt ON hd.MaDT = dt.MaDT
            WHERE hd.MaHD = ? AND hd.LoaiHD = ? AND dt.Loai = ? 
        ";
        $stmt_hd = $conn->prepare($sql_hd);
        if ($stmt_hd === false) { $db_error = "LỖI SQL (HD - Bảng hoadon/doitac): " . $conn->error; throw new Exception("Lỗi CSDL khi chuẩn bị truy vấn Hóa Đơn."); }
        
        $stmt_hd->bind_param("iss", $current_invoice_id, $invoice_type_display, $doitac_loai_code); 
        $stmt_hd->execute();
        $result_hd = $stmt_hd->get_result();

        if ($result_hd->num_rows > 0) {
            $fetched_data = $result_hd->fetch_assoc();
            $current_invoice = array_merge($default_invoice_data, $fetched_data);
            $db_status_message = "Đang xem hóa đơn {$invoice_type_display} **" . htmlspecialchars($current_invoice['MaHD']) . "** (Chỉ xem, không chỉnh sửa).";
        } else {
            $db_status_message = "Mã hóa đơn **" . htmlspecialchars($current_invoice_id) . "** không tồn tại hoặc không đúng loại ({$invoice_type_display}).";
            $current_invoice_id = 0; 
        }
        $stmt_hd->close();

        // 4b. Lấy Chi Tiết Hóa Đơn
        if ($current_invoice_id > 0) {
            $sql_ct = "
    SELECT ct.SL, ct.GiaBan, ct.GiaNhap, ct.ThanhTien, hh.MaSP, hh.TenSP, hh.DV 
    FROM chitiethoadon ct
    JOIN khosanpham hh ON ct.MaSP = hh.MaSP
    WHERE ct.MaHD = ?
";

            $stmt_ct = $conn->prepare($sql_ct);
            if ($stmt_ct === false) { $db_error = "LỖI SQL (CT - Bảng chitiethoadon): " . $conn->error; throw new Exception("Lỗi CSDL khi chuẩn bị truy vấn Chi Tiết Hóa Đơn."); }
            
            $stmt_ct->bind_param("i", $current_invoice_id); 
            $stmt_ct->execute();
            $result_ct = $stmt_ct->get_result();

            $grand_total = 0;
            while ($row = $result_ct->fetch_assoc()) {
                $row['GiaBan'] = $row['GiaBan']; // Đổi tên cột cho JS dễ hiểu
                $row['GiaNhap'] = $row['GiaNhap'];
                $row['SoLuong'] = $row['SL']; 
                $row['DonViTinh'] = $row['DV']; 
                $grand_total += $row['ThanhTien']; 
                $row['FormattedGiaBan'] = format_currency($row['GiaBan']);
                $row['FormattedThanhTien'] = format_currency($row['ThanhTien']);
                $invoice_details[] = $row;
            }
            $stmt_ct->close();
            $current_invoice['TongTien'] = $grand_total;
        }
    } catch (Exception $e) {
        if (!$db_error) { $db_error = "Lỗi xử lý chung: " . $e->getMessage(); }
        $current_invoice_id = 0; 
    }
} elseif ($current_invoice_id === 0) {
    $db_status_message = "Đang tạo hóa đơn {$invoice_type_display} mới. (Chưa lưu vào CSDL)";
    $current_invoice['TrangThai'] = 'Mới'; // Bắt buộc là Mới cho trang Tạo
}

// 5. TRUY VẤN DANH SÁCH HÀNG HÓA CHO MODAL
$available_products = [];
$db_error_products = null;
if ($conn && !$db_error) {
    try {
        $sql_products = "
            SELECT MaSP, TenSP, GiaBan, SL, DV
            FROM khosanpham
            WHERE SL > 0 
            ORDER BY TenSP ASC
        ";
        $result_products = $conn->query($sql_products);
        if ($result_products) {
            while ($row = $result_products->fetch_assoc()) {
                // Giá bán hoặc giá nhập tùy theo loại hóa đơn (Giả định GiaBan cho HĐ Bán, GiaNhap cho HĐ Nhập)
                // Tuy nhiên, vì CSDL của bạn không có cột GiaNhap trong khosanpham, ta dùng GiaBan mặc định.
                $row['Price'] = $row['GiaBan']; 
                $row['FormattedPrice'] = format_currency($row['Price']);
                $available_products[] = $row;
            }
        } else {
             $db_error_products = "LỖI SQL (Sản phẩm): " . $conn->error;
        }
    } catch (Exception $e) {
        $db_error_products = "Lỗi truy vấn sản phẩm: " . $e->getMessage();
    }
}

// 6. CHUẨN BỊ DỮ LIỆU CUỐI CÙNG CHO HIỂN THỊ
$formatted_grand_total = format_currency($current_invoice['TongTien']);
$status_badge = get_status_badge($current_invoice['TrangThai']);
$title_prefix = "Hóa Đơn " . $current_invoice['LoaiHD'];

// Lấy thông báo từ session (sử dụng sessionStorage trong JS)
$crud_message_session = $_SESSION['crud_message'] ?? '';
$crud_message_type_session = $_SESSION['crud_message_type'] ?? '';
unset($_SESSION['crud_message']);
unset($_SESSION['crud_message_type']);

?>
<?php 
    // GỌI FILE HEAD
    $page_title = $title_prefix . ': ' . ($current_invoice['MaHD'] > 0 ? htmlspecialchars($current_invoice['MaHD']) : 'MỚI');
    include 'includes/head.php'; 
?>

<script>
const AppConfig = {
    currentInvoiceId: <?php echo $current_invoice_id; ?>,
    sessionMaNv: '<?php echo $session_ma_nv; ?>',
    partnerType: '<?php echo $doitac_loai_code; ?>', // KH hoặc NCC
    // KHÔNG cần initialMaDt ở đây nữa vì ta dùng dropdown
};
</script>

<main class="content-scroll">
    <div class="container-fluid mt-4">
        <h2 class="mb-2">
            <?php echo $title_prefix; ?>:
            <span
                id="currentMaHD"><?php echo $current_invoice['MaHD'] > 0 ? htmlspecialchars($current_invoice['MaHD']) : 'MỚI'; ?></span>
        </h2>
        <p class="mb-4" id="invoiceStatus">Trạng thái: <?php echo $status_badge; ?></p>

        <?php if ($db_error): ?>
        <div class="alert alert-danger" role="alert">
            <i class="fas fa-exclamation-triangle me-1"></i> **LỖI NGHIÊM TRỌNG:** <?php echo $db_error; ?>
        </div>
        <?php elseif ($db_status_message): ?>
        <div class="alert alert-info small" role="alert" id="dbStatusMessage">
            <i class="fas fa-info-circle me-1"></i> <?php echo $db_status_message; ?>
        </div>
        <?php endif; ?>

        <div class="mb-4 d-flex justify-content-start">
            <button id="btnSaveInvoice" class="btn btn-success me-3"
                <?php echo $current_invoice_id > 0 ? 'style="display: none;"' : ''; ?>>
                <i class="fas fa-file-export"></i> Lưu Hóa Đơn & Chuyển Đang Chờ
            </button>
            <button id="btnPrintInvoice" class="btn btn-info me-3" onclick="window.print()"
                <?php echo $current_invoice_id === 0 ? 'style="display: none;"' : ''; ?>>
                <i class="fas fa-print"></i> In hóa đơn
            </button>
            <button id="btnCancelInvoice" class="btn btn-danger"
                <?php echo $current_invoice_id === 0 ? 'style="display: none;"' : ''; ?>>
                <i class="fas fa-trash-alt"></i> Hủy/Xóa HĐ
            </button>
        </div>
        <hr>

        <div class="row g-3">
            <div class="col-12">
                <div class="card shadow-sm p-4 invoice-form">
                    <h4 class="mb-3 text-primary fw-bold border-bottom pb-2">
                        THÔNG TIN CHUNG
                    </h4>

                    <div class="row mb-4">
                        <div class="col-md-4 mb-3">
                            <label for="invoiceType" class="form-label fw-bold"><i class="fas fa-exchange-alt me-1"></i>
                                Loại Hóa Đơn</label>
                            <select class="form-select" id="invoiceType"
                                onchange="window.location.href = '?type=' + this.value + (<?php echo $current_invoice_id; ?> > 0 ? '&mahd=<?php echo $current_invoice_id; ?>' : '');"
                                <?php echo $current_invoice_id > 0 ? 'disabled' : ''; ?>>
                                <option value="ban" <?php echo ($invoice_type_code === 'ban') ? 'selected' : ''; ?>>Hóa
                                    đơn Bán</option>
                                <option value="nhap" <?php echo ($invoice_type_code === 'nhap') ? 'selected' : ''; ?>>
                                    Hóa đơn Nhập</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="invoiceDate" class="form-label fw-bold"><i class="fas fa-calendar-alt me-1"></i>
                                Ngày lập</label>
                            <input type="date" class="form-control" id="invoiceDate"
                                value="<?php echo htmlspecialchars($current_invoice['NgayLap']); ?>"
                                <?php echo $current_invoice_id > 0 ? 'readonly' : ''; ?> />
                        </div>

                        <div class="col-md-4 mb-3">
                            <label for="employeeInfo" class="form-label fw-bold"><i class="fas fa-user-tag me-1"></i>
                                Người lập</label>
                            <input type="text" class="form-control" id="employeeInfo"
                                value="<?php echo htmlspecialchars($session_ten_nv . ' (' . $session_ma_nv . ')'); ?>"
                                readonly />
                        </div>

                        <div class="col-12">
                            <label for="partnerSelect" class="form-label fw-bold">
                                <i class="fas fa-handshake me-1"></i>
                                <?php echo $partner_label; ?>
                                (Mã: <span
                                    id="currentPartnerId"><?php echo htmlspecialchars($current_invoice['MaDT']); ?></span>)
                            </label>

                            <?php if ($current_invoice_id > 0): ?>
                            <input type="text" class="form-control"
                                value="<?php echo htmlspecialchars($current_invoice['TenDoiTac'] . ' (' . $current_invoice['MaDT'] . ')'); ?>"
                                readonly />
                            <input type="hidden" id="partnerSelect"
                                value="<?php echo htmlspecialchars($current_invoice['MaDT']); ?>" />
                            <?php else: ?>
                            <select class="form-select" id="partnerSelect"
                                <?php echo $current_invoice_id > 0 ? 'disabled' : ''; ?>>
                                <option value="">-- Chọn <?php echo $partner_label; ?> --</option>
                                <?php 
                                $is_default_partner_set = false;
                                foreach ($available_partners as $partner): 
                                    $isSelected = ($partner['MaDT'] == $current_invoice['MaDT']);
                                    if ($isSelected) $is_default_partner_set = true;
                                ?>
                                <option value="<?php echo htmlspecialchars($partner['MaDT']); ?>"
                                    <?php echo $isSelected ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($partner['TenDT']) . ' (' . htmlspecialchars($partner['MaDT']) . ')'; ?>
                                </option>
                                <?php endforeach; ?>

                                <?php 
                                // Nếu chưa có đối tác nào được chọn và MaDoiTac cũ không phải là trống, thêm tùy chọn đó.
                                // Điều này hữu ích nếu DT Vãng Lai chưa được thêm vào bảng doitac.
                                if (!$is_default_partner_set && !empty($current_invoice['MaDoiTac'])): ?>
                                <option value="<?php echo htmlspecialchars($current_invoice['MaDoiTac']); ?>" selected>
                                    <?php echo htmlspecialchars($current_invoice['TenDoiTac'] . ' (Mặc định)'); ?>
                                </option>
                                <?php endif; ?>
                            </select>

                            <?php if (empty($available_partners)): ?>
                            <div class="alert alert-warning mt-2 p-2">
                                <i class="fas fa-exclamation-triangle me-1"></i> Chưa có
                                **<?php echo $partner_label; ?>** nào được thiết lập.
                            </div>
                            <?php endif; ?>
                            <small class="form-text text-muted">Bắt buộc phải chọn Đối tác hợp lệ (Không để trống)
                                trước khi lưu.</small>
                            <?php endif; ?>
                        </div>
                    </div>

                    <h4 class="mb-3 text-success fw-bold border-bottom pb-2 mt-4">
                        CHI TIẾT ĐƠN HÀNG (Sản phẩm)
                    </h4>

                    <div class="row fw-bold text-muted border-bottom mb-2 pb-2 small">
                        <div class="col-md-5">SẢN PHẨM</div>
                        <div class="col-md-2 text-end">ĐƠN GIÁ</div>
                        <div class="col-md-2 text-center">SỐ LƯỢNG</div>
                        <div class="col-md-3 text-end">THÀNH TIỀN</div>
                    </div>

                    <div id="productDetailList">
                        <?php if (count($invoice_details) > 0): ?>
                        <?php foreach ($invoice_details as $item): ?>
                        <div class="row g-0 align-items-center py-2 border-bottom product-row"
                            data-product-id="<?php echo htmlspecialchars($item['MaSP']); ?>"
                            data-price="<?php echo htmlspecialchars($item['GiaBan']); ?>">
                            <div class="col-md-5 d-flex align-items-center">
                                <div class="pe-3">
                                    <h6 class="card-title text-primary mb-1 me-2 fw-bold">
                                        <?php echo htmlspecialchars($item['TenSP']); ?>
                                    </h6>
                                    <p class="card-text mb-0">
                                        <small class="text-muted me-2">Mã SP:
                                            <?php echo htmlspecialchars($item['MaSP']); ?>
                                            | ĐVT: <?php echo htmlspecialchars($item['DonViTinh']); ?></small>
                                    </p>
                                </div>
                            </div>

                            <div class="col-md-2 text-end">
                                <p class="mb-0 small text-muted">
                                    <?php echo htmlspecialchars($item['FormattedGiaBan']); ?>
                                </p>
                            </div>

                            <div class="col-md-2">
                                <div class="input-group input-group-sm w-75 mx-auto">
                                    <button class="btn btn-outline-secondary btn-minus" type="button"
                                        data-id="<?php echo htmlspecialchars($item['MaSP']); ?>"
                                        <?php echo $current_invoice_id > 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-minus"></i>
                                    </button>
                                    <input type="number" class="form-control text-center quantity-input"
                                        id="qty_<?php echo htmlspecialchars($item['MaSP']); ?>"
                                        data-id="<?php echo htmlspecialchars($item['MaSP']); ?>"
                                        value="<?php echo htmlspecialchars($item['SoLuong']); ?>" min="1"
                                        <?php echo $current_invoice_id > 0 ? 'readonly' : ''; ?> />
                                    <button class="btn btn-outline-secondary btn-plus" type="button"
                                        data-id="<?php echo htmlspecialchars($item['MaSP']); ?>"
                                        <?php echo $current_invoice_id > 0 ? 'disabled' : ''; ?>>
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                                <div class="text-center mt-2">
                                    <a href="#" class="btn btn-sm btn-danger btn-delete-item" title="Xóa sản phẩm"
                                        data-id="<?php echo htmlspecialchars($item['MaSP']); ?>"
                                        <?php echo $current_invoice_id > 0 ? 'style="display: none;"' : ''; ?>>
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </div>

                            <div class="col-md-3 p-3 text-end">
                                <p class="mb-0 text-success fw-bold fs-5 total-price">
                                    <?php echo htmlspecialchars($item['FormattedThanhTien']); ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <div class="alert alert-warning empty-invoice-message">Hóa đơn này chưa có sản phẩm nào.</div>
                        <?php endif; ?>
                    </div>
                    <div class="row pt-3 add-product-row">
                        <div class="col-12">
                            <button id="addProductModalBtn" class="btn btn-outline-primary w-100" data-bs-toggle="modal"
                                data-bs-target="#addProductModal"
                                <?php echo $current_invoice_id > 0 ? 'style="display: none;"' : ''; ?>>
                                <i class="fas fa-cart-plus"></i> Thêm Sản Phẩm Mới
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4 pt-3 border-top">
                        <div class="text-end">
                            <p class="mb-1 fs-5 fw-bold text-muted">
                                Tổng cộng:
                            </p>
                            <h3 class="text-danger fw-bolder" id="grandTotalText">
                                <?php echo $formatted_grand_total; ?>
                            </h3>
                            <p class="small text-muted">
                                (Chưa bao gồm chiết khấu/phí vận chuyển)
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php 
    // GỌI FILE FOOTER
    include 'includes/footer.php'; 

    // ĐÓNG KẾT NỐI SAU KHI DÙNG XONG
    if (isset($conn) && $conn) {
        $conn->close();
    }
?>

<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="addProductModalLabel"><i class="fas fa-cart-plus me-2"></i> THÊM SẢN PHẨM
                    VÀO HÓA ĐƠN</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                    aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input type="text" class="form-control" id="productSearch"
                        placeholder="Tìm kiếm theo Mã hoặc Tên Sản Phẩm...">
                </div>

                <?php if ($db_error_products): ?>
                <div class="alert alert-danger"><i class="fas fa-exclamation-triangle"></i> Lỗi truy vấn sản phẩm:
                    <?php echo $db_error_products; ?></div>
                <?php elseif (empty($available_products)): ?>
                <div class="alert alert-warning">Hiện tại không có sản phẩm nào khả dụng trong kho.</div>
                <?php else: ?>
                <table class="table table-striped table-hover small" id="availableProductsTable">
                    <thead class="sticky-top bg-light">
                        <tr>
                            <th style="width: 10%;">Mã SP</th>
                            <th style="width: 40%;">Tên Sản Phẩm</th>
                            <th style="width: 15%;" class="text-end">Giá Bán</th>
                            <th style="width: 15%;" class="text-center">Tồn Kho</th>
                            <th style="width: 10%;">SL Thêm</th>
                            <th style="width: 10%;"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($available_products as $product): ?>
                        <tr class="product-item" data-masp="<?php echo htmlspecialchars($product['MaSP']); ?>"
                            data-tensp="<?php echo htmlspecialchars($product['TenSP']); ?>"
                            data-giaban="<?php echo htmlspecialchars($product['Price']); ?>"
                            data-dv="<?php echo htmlspecialchars($product['DV']); ?>"
                            data-tonkho="<?php echo htmlspecialchars($product['SL']); ?>">
                            <td><?php echo htmlspecialchars($product['MaSP']); ?></td>
                            <td><?php echo htmlspecialchars($product['TenSP']); ?></td>
                            <td class="text-end text-success fw-bold">
                                <?php echo htmlspecialchars($product['FormattedPrice']); ?></td>
                            <td class="text-center"><?php echo htmlspecialchars($product['SL']); ?></td>
                            <td>
                                <input type="number" class="form-control form-control-sm modal-qty-input" value="1"
                                    min="1" max="<?php echo htmlspecialchars($product['SL']); ?>">
                            </td>
                            <td>
                                <button class="btn btn-sm btn-primary btn-add-to-invoice" type="button">
                                    <i class="fas fa-plus"></i> Thêm
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i
                        class="fas fa-times-circle"></i> Đóng</button>
            </div>
        </div>
    </div>
</div>


<!-- Modal xác nhận lưu hóa đơn -->
<div class="modal fade" id="confirmSaveModal" tabindex="-1" aria-labelledby="confirmSaveLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold" id="confirmSaveLabel">
                    <i class="fas fa-question-circle me-2"></i> Xác nhận tạo hóa đơn
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body text-center fs-5">
                <p>Bạn có chắc chắn muốn <strong>tạo hóa đơn mới</strong> này không?</p>
                <p class="text-muted mb-0">Sau khi xác nhận, hóa đơn sẽ được lưu và chuyển trạng thái "Đang chờ".</p>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fas fa-times me-1"></i> Hủy
                </button>
                <button type="button" id="confirmSaveBtn" class="btn btn-success">
                    <i class="fas fa-check-circle me-1"></i> Xác nhận lưu
                </button>
            </div>
        </div>
    </div>
</div>


<script src="js/invoices.js?v=1.2"></script>
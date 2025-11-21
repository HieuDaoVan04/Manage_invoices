<?php
// ===============================
// File: invoice_status.php
// Quản Lý Hóa Đơn (10 hóa đơn / trang mặc định; khi lọc -> hiển thị tất cả kết quả)
// ===============================

session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

$page_title = 'Quản Lý Hóa Đơn';
include 'database/connection.php';
include 'includes/render_invoice_table.php';

// ====== Cấu hình phân trang mặc định ======
$limit = 10;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// ====== Đếm tổng số hóa đơn ======
$total_sql = "SELECT COUNT(*) AS total FROM hoadon";
$total_result = $conn->query($total_sql);
$total_rows = ($total_result && $total_result->num_rows > 0) ? $total_result->fetch_assoc()['total'] : 0;
$total_pages = ceil(max(1, $total_rows) / $limit);

// ====== Lấy danh sách hóa đơn mặc định (phân trang) ======
$sql = "SELECT hd.MaHD, hd.MaHD_Text, hd.LoaiHD, dt.TenDT AS TenKhachHang, hd.NgayLap, hd.TongTien, hd.TrangThai
        FROM hoadon hd
        JOIN doitac dt ON hd.MaDT = dt.MaDT
        ORDER BY hd.NgayLap DESC
        LIMIT $limit OFFSET $offset";

$result = $conn->query($sql);
$invoices = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['TongTien'] = number_format($row['TongTien'] ?? 0, 0, ',', '.') . ' VNĐ';
        $invoices[] = $row;
    }
}
$conn->close();

include 'includes/head.php';
?>

<main class="content-scroll">
    <div class="container-fluid mt-4">
        <h2 class="mb-4"><i class="fas fa-file-invoice-dollar me-2"></i>Quản Lý Hóa Đơn</h2>

        <!-- Toast thông báo -->
        <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 2000;">
            <div id="statusToast" class="toast hide text-bg-info" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="toast-header">
                    <strong class="me-auto" id="toastHeader">Thông báo</strong>
                    <button type="button" class="btn-close" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body" id="toastBody"></div>
            </div>
        </div>

        <div class="mb-3 d-flex justify-content-start">
            <a href="invoices.php?type=ban" class="btn btn-primary me-3">
                <i class="fas fa-plus-circle"></i> Tạo Hóa Đơn Mới
            </a>
            <button class="btn btn-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#filterArea">
                <i class="fas fa-filter"></i> Bộ Lọc Nâng Cao
            </button>
        </div>

        <!-- Bộ lọc nâng cao -->
        <div class="collapse mb-4" id="filterArea">
            <div class="card card-body shadow-sm">
                <h5 class="card-title text-primary"><i class="fas fa-sliders-h me-2"></i>Tùy Chọn Lọc</h5>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="filterType" class="form-label">Loại Hóa Đơn</label>
                        <select class="form-select" id="filterType">
                            <option value="">-- Tất cả --</option>
                            <option value="Bán">Bán</option>
                            <option value="Nhập">Nhập</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="filterStatus" class="form-label">Trạng Thái</label>
                        <select class="form-select" id="filterStatus">
                            <option value="">-- Tất cả --</option>
                            <option value="Đang chờ xác nhận">Đang chờ xác nhận</option>
                            <option value="Đã thanh toán">Đã thanh toán</option>
                            <option value="Hủy">Hủy</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label for="filterStartDate" class="form-label">Từ ngày</label>
                        <input type="date" class="form-control" id="filterStartDate">
                    </div>
                    <div class="col-md-3">
                        <label for="filterEndDate" class="form-label">Đến ngày</label>
                        <input type="date" class="form-control" id="filterEndDate">
                    </div>
                    <div class="col-md-6">
                        <label for="searchQuery" class="form-label">Tìm kiếm (Mã HĐ / Đối tác)</label>
                        <input type="text" class="form-control" id="searchQuery" placeholder="Nhập mã hoặc tên...">
                    </div>
                    <div class="col-12 text-end">
                        <button class="btn btn-primary" id="btnApplyFilter"><i class="fas fa-search"></i> Áp
                            dụng</button>
                        <button class="btn btn-outline-secondary" id="btnClearFilter"><i class="fas fa-undo"></i> Đặt
                            lại</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảng hiển thị -->
        <div class="card shadow-sm p-3">
            <h5 class="mb-3 text-warning fw-bold border-bottom pb-2">
                <i class="fas fa-table me-2"></i>Danh Sách Hóa Đơn
                <span id="invoiceCount">(<?php echo count($invoices); ?> / <?php echo $total_rows; ?>)</span>
            </h5>

            <div id="invoiceTableContainer">
                <?php renderStatusInvoiceTable($invoices); ?>
            </div>

            <!-- PHÂN TRANG -->
            <div id="paginationContainer">
                <nav aria-label="Phân trang">
                    <ul class="pagination justify-content-center mt-3">
                        <?php if ($page > 1): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?php echo $page - 1; ?>">« Trước</a>
                        </li>
                        <?php endif; ?>
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?php if ($i == $page) echo 'active'; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                        <?php endfor; ?>
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item"><a class="page-link" href="?page=<?php echo $page + 1; ?>">Tiếp »</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>

        </div>
    </div>
</main>

<script>
$(function() {
    function showToast(header, body, type = 'info') {
        $('#toastHeader').text(header);
        $('#toastBody').html(body);
        $('#statusToast').removeClass('text-bg-success text-bg-danger text-bg-info text-bg-warning')
            .addClass('text-bg-' + type);
        new bootstrap.Toast($('#statusToast')[0]).show();
    }

    // Áp dụng lọc
    function getFilterParams(page = 1) {
        return {
            type: $('#filterType').val() || '',
            status: $('#filterStatus').val() || '',
            start_date: $('#filterStartDate').val() || '',
            end_date: $('#filterEndDate').val() || '',
            query: $('#searchQuery').val() || '',
            page: page
        };
    }

    $('#btnApplyFilter').click(function() {
        $.get('process/filter_invoices.php', getFilterParams(1), function(html) {
            $('#invoiceTableContainer').html(html);
            $('#paginationContainer').hide();
            const newCount = $('#invoiceTableContainer').find('#invoiceCountFiltered').text();
            $('#invoiceCount').text(newCount ? newCount : '(Kết quả lọc)');
            showToast('Thành công', 'Đã áp dụng bộ lọc!', 'success');
        }).fail(function(xhr) {
            showToast('Lỗi', 'Không thể áp dụng bộ lọc (lỗi server).', 'danger');
            console.error(xhr.responseText);
        });
    });

    $('#btnClearFilter').click(function() {
        $('#filterType,#filterStatus,#filterStartDate,#filterEndDate,#searchQuery').val('');
        location.href = 'invoice_status.php';
    });

    $(document).on('click', '.page-ajax', function(e) {
        e.preventDefault();
        $.get('process/filter_invoices.php', getFilterParams($(this).data('page') || 1), function(
        html) {
            $('#invoiceTableContainer').html(html);
            $('#paginationContainer').hide();
            $('html,body').animate({
                scrollTop: 0
            }, 'fast');
        });
    });

    // === Xử lý nút Xác nhận / Hủy hóa đơn ===
    $(document).on('click', '.btn-update-status', function() {
        const mahd = $(this).data('id');
        const newStatus = $(this).data('new-status');
        $.post('process/update_status.php', {
            mahd: mahd,
            new_status: newStatus
        }, function(res) {
            if (res.success) {
                // Cập nhật badge và ẩn nút
                const row = $('button[data-id="' + mahd + '"]').closest('tr');
                const badgeClass = newStatus === 'Đã thanh toán' ? 'bg-success' : 'bg-danger';
                const badgeText = newStatus === 'Đã thanh toán' ? 'Đã thanh toán' : 'Hủy';
                row.find('td:nth-child(6) span').attr('class', 'badge ' + badgeClass).text(
                    badgeText);
                row.find('.btn-update-status').remove();
                showToast('Thành công', res.message, 'success');
            } else {
                showToast('Lỗi', res.message, 'danger');
            }
        }, 'json');
    });
});
</script>

<?php include 'includes/footer.php'; ?>
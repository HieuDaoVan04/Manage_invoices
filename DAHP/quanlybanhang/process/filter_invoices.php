<?php
/**
 * File: process/filter_invoices.php
 * Mục đích:
 *  - Nếu có bất kỳ tham số lọc nào: trả về TẤT CẢ kết quả phù hợp (NO LIMIT)
 *  - Nếu không có tham số lọc: trả về kết quả theo phân trang (limit/offset)
 *
 * Trả về HTML của bảng (sử dụng renderStatusInvoiceTable)
 */

ini_set('display_errors', 1);
error_reporting(E_ALL);

include '../database/connection.php';
include '../includes/render_invoice_table.php';

// Lấy tham số
$filterType   = isset($_GET['type']) ? trim($_GET['type']) : '';
$filterStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
$startDate    = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$endDate      = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';
$searchQuery  = isset($_GET['query']) ? trim($_GET['query']) : '';
$page         = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;

// Mặc định phân trang 10 (chỉ áp dụng khi KHÔNG lọc)
$limit = 10;
$offset = ($page - 1) * $limit;

// Build WHERE conditions
$where = " WHERE 1=1 ";
if ($filterType !== '') {
    // Loại: 'Bán' hoặc 'Nhập' (theo enum)
    $where .= " AND hd.LoaiHD = '" . $conn->real_escape_string($filterType) . "'";
}
if ($filterStatus !== '') {
    // Trạng thái chính xác
    $where .= " AND hd.TrangThai = '" . $conn->real_escape_string($filterStatus) . "'";
}
if ($searchQuery !== '') {
    $q = $conn->real_escape_string($searchQuery);
    // Tìm theo MaHD (có thể lưu MaHD_Text) và Tên đối tác
    $where .= " AND (hd.MaHD LIKE '%$q%' OR hd.MaHD_Text LIKE '%$q%' OR dt.TenDT LIKE '%$q%')";
}

// Ngày: nếu có start/end (đầu vào: yyyy-mm-dd từ <input type=date>)
if ($startDate !== '') {
    // đảm bảo định dạng yyyy-mm-dd
    $s = $conn->real_escape_string($startDate);
    $where .= " AND hd.NgayLap >= '$s'";
}
if ($endDate !== '') {
    $e = $conn->real_escape_string($endDate);
    // include entire end day by adding time upper bound (optional). Ngày trong CSDL có thể chỉ là date.
    $where .= " AND hd.NgayLap <= '$e'";
}

// Nếu có BẤT KỲ bộ lọc nào thì ta sẽ HIỂN THỊ TẤT CẢ kết quả phù hợp (NO LIMIT).
$hasAnyFilter = ($filterType !== '' || $filterStatus !== '' || $searchQuery !== '' || $startDate !== '' || $endDate !== '');

$orderLimit = " ORDER BY hd.NgayLap DESC ";
if ($hasAnyFilter) {
    // không giới hạn số lượng, trả về tất cả matching rows
    $sql = "SELECT hd.MaHD, hd.MaHD_Text, hd.LoaiHD, dt.TenDT AS TenKhachHang, hd.NgayLap, hd.TongTien, hd.TrangThai
            FROM hoadon hd
            JOIN doitac dt ON hd.MaDT = dt.MaDT
            $where
            $orderLimit";
} else {
    // không có filter: trả về phân trang
    $sql = "SELECT hd.MaHD, hd.MaHD_Text, hd.LoaiHD, dt.TenDT AS TenKhachHang, hd.NgayLap, hd.TongTien, hd.TrangThai
            FROM hoadon hd
            JOIN doitac dt ON hd.MaDT = dt.MaDT
            $where
            $orderLimit
            LIMIT $limit OFFSET $offset";
}

$result = $conn->query($sql);
$invoices = [];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $row['TongTien'] = number_format($row['TongTien'] ?? 0, 0, ',', '.') . ' VNĐ';
        $invoices[] = $row;
    }

    // Nếu đang lọc, muốn hiển thị tổng số kết quả trả về (để JS update invoiceCount).
    if ($hasAnyFilter) {
        // Render header count (JS sẽ tìm #invoiceCountFiltered trong trả về HTML)
        echo '<div id="invoiceCountFiltered" style="display:none">(' . count($invoices) . ')</div>';
    }

    renderStatusInvoiceTable($invoices);

    // Nếu không lọc và có phân trang (kết quả phân trang), in ra control phân trang nhỏ để JS có thể dùng (tuỳ chọn)
    if (!$hasAnyFilter) {
        // Get total rows for pagination
        $count_sql = "SELECT COUNT(*) AS total FROM hoadon hd JOIN doitac dt ON hd.MaDT = dt.MaDT $where";
        $count_res = $conn->query($count_sql);
        $total_rows = ($count_res && $count_res->num_rows > 0) ? (int)$count_res->fetch_assoc()['total'] : 0;
        $total_pages = (int) ceil(max(1, $total_rows) / $limit);

        // Render pagination controls (AJAX-friendly)
        if ($total_pages > 1) {
            echo '<nav aria-label="Phân trang"><ul class="pagination justify-content-center mt-3">';
            if ($page > 1) {
                echo '<li class="page-item"><a class="page-link page-ajax" data-page="'.($page - 1).'" href="#">« Trước</a></li>';
            }
            for ($i = 1; $i <= $total_pages; $i++) {
                $active = ($i == $page) ? 'active' : '';
                echo '<li class="page-item '.$active.'"><a class="page-link page-ajax" data-page="'.$i.'" href="#">'.$i.'</a></li>';
            }
            if ($page < $total_pages) {
                echo '<li class="page-item"><a class="page-link page-ajax" data-page="'.($page + 1).'" href="#">Tiếp »</a></li>';
            }
            echo '</ul></nav>';
        }
    }
} else {
    // Không có kết quả: renderStatusInvoiceTable sẽ hiển thị thông báo; nhưng để khỏi lặp nhiều thông báo,
    // ta gọi renderStatusInvoiceTable với mảng rỗng.
    renderStatusInvoiceTable([]);
}

$conn->close();
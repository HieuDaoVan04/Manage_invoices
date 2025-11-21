<?php
/**
 * File: includes/render_invoice_table.php
 * Mục đích: Tạo bảng HTML hiển thị danh sách hóa đơn + hành động (Xác nhận / Hủy).
 */

function renderStatusInvoiceTable($invoices) {
    if (empty($invoices)) {
        echo '<div class="alert alert-info text-center" role="alert">Không tìm thấy hóa đơn nào phù hợp.</div>';
        return;
    }
    
    // Bắt đầu bảng
    echo '<div class="table-responsive">';
    echo '<table id="pendingInvoicesTable" class="table table-hover table-striped table-bordered align-middle">';
    echo '<thead class="table-primary">';
    echo '<tr>';
    echo '<th class="text-center">Mã HĐ</th>';
    echo '<th class="text-center">Loại</th>';
    echo '<th>Khách hàng / NCC</th>';
    echo '<th class="text-center">Ngày Lập</th>';
    echo '<th class="text-end">Tổng Tiền</th>';
    echo '<th class="text-center">Trạng Thái</th>';
    echo '<th class="text-center">Hành Động</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($invoices as $invoice) {
        $MaHD = htmlspecialchars($invoice['MaHD'] ?? '');
        $MaHD_Text = htmlspecialchars($invoice['MaHD_Text'] ?? ('HD' . str_pad($MaHD, 4, '0', STR_PAD_LEFT)));
        $LoaiHD = htmlspecialchars($invoice['LoaiHD'] ?? 'N/A');
        $TenDT = htmlspecialchars($invoice['TenKhachHang'] ?? 'N/A');
        $NgayLap = htmlspecialchars($invoice['NgayLap'] ?? '');
        $TongTien = htmlspecialchars($invoice['TongTien'] ?? '0 VNĐ');
        $TrangThai = htmlspecialchars($invoice['TrangThai'] ?? 'N/A');

        // Gán màu trạng thái
        $status_class = match ($TrangThai) {
            'Đang chờ xác nhận' => 'bg-warning text-dark',
            'Đã thanh toán' => 'bg-success',
            'Hủy' => 'bg-danger',
            default => 'bg-secondary'
        };

        echo '<tr>';
        echo '<td class="text-center fw-bold">' . $MaHD_Text . '</td>';
        echo '<td class="text-center"><span class="badge bg-info">' . $LoaiHD . '</span></td>';
        echo '<td>' . $TenDT . '</td>';
        echo '<td class="text-center">' . (!empty($NgayLap) ? date('d/m/Y', strtotime($NgayLap)) : '—') . '</td>';
        echo '<td class="text-end fw-bold text-danger">' . $TongTien . '</td>';
        echo '<td class="text-center"><span class="badge ' . $status_class . '">' . $TrangThai . '</span></td>';

        // Cột hành động
        echo '<td class="text-center">';
        echo '<a href="invoice_detail.php?mahd=' . $MaHD . '" class="btn btn-sm btn-info me-1" title="Xem chi tiết">';
        echo '<i class="fas fa-eye"></i></a>';

        if ($TrangThai === 'Đang chờ xác nhận') {
            // Nút xác nhận
            echo '<button class="btn btn-sm btn-success me-1 btn-update-status" data-id="' . $MaHD . '" data-new-status="Đã thanh toán" title="Xác nhận">';
            echo '<i class="fas fa-check"></i></button>';
            // Nút hủy
            echo '<button class="btn btn-sm btn-danger btn-update-status" data-id="' . $MaHD . '" data-new-status="Hủy" title="Hủy hóa đơn">';
            echo '<i class="fas fa-times"></i></button>';
        } else {
            echo '<span class="text-muted small fst-italic">Hoàn tất</span>';
        }

        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
}
?>
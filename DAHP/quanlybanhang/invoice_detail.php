<?php
session_start();
ini_set('display_errors',1);
error_reporting(E_ALL);

$page_title='Chi Tiết Hóa Đơn';
include 'database/connection.php';
include 'includes/head.php';

$current_invoice_id = intval($_GET['mahd'] ?? 0);
$invoice_type_code = strtolower($_GET['type'] ?? 'ban');
$invoice_type_display = $invoice_type_code==='ban' ? 'Bán' : 'Nhập';
$partner_label = $invoice_type_code==='ban' ? 'Khách hàng' : 'Nhà Cung Cấp';
$doitac_loai_code = $invoice_type_code==='ban' ? 'KH' : 'NCC';

$session_ma_nv = $_SESSION['MaNV'] ?? 'NV001';
$session_ten_nv = $_SESSION['TenNV'] ?? 'Hệ Thống';

$default_invoice_data = [
    'MaHD'=>0,
    'LoaiHD'=>$invoice_type_display,
    'MaDT'=>'',
    'TenDoiTac'=>'',
    'NgayLap'=>date('Y-m-d'),
    'MaNV'=>$session_ma_nv,
    'TenNV'=>$session_ten_nv,
    'TrangThai'=>'Mới',
    'TongTien'=>0.00
];
$current_invoice=$default_invoice_data;

function format_currency($amount){ return number_format($amount,0,',','.') . ' VNĐ'; }
function get_status_badge($status){
    switch($status){
        case 'Đã thanh toán': return '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Đã thanh toán</span>';
        case 'Đang chờ xác nhận': return '<span class="badge bg-warning text-dark"><i class="fas fa-clock"></i> Đang chờ xác nhận</span>';
        case 'Hủy': return '<span class="badge bg-danger"><i class="fas fa-times-circle"></i> Hủy</span>';
        case 'Mới':
        default: return '<span class="badge bg-secondary"><i class="fas fa-file-alt"></i> Mới</span>';
    }
}

// Lấy danh sách đối tác
$available_partners=[];
$stmt_partners=$conn->prepare("SELECT MaDT, TenDT FROM doitac WHERE Loai=? ORDER BY TenDT ASC");
if($stmt_partners){
    $stmt_partners->bind_param("s",$doitac_loai_code);
    $stmt_partners->execute();
    $res=$stmt_partners->get_result();
    while($row=$res->fetch_assoc()) $available_partners[]=$row;
    $stmt_partners->close();
}

// Lấy hóa đơn và chi tiết
$invoice_details=[];
$grand_total=0;
if($current_invoice_id>0){
    $stmt_hd=$conn->prepare("SELECT hd.*, nv.TenNV, dt.TenDT AS TenDoiTac FROM hoadon hd
        LEFT JOIN nhanvien nv ON hd.MaNV=nv.MaNV
        LEFT JOIN doitac dt ON hd.MaDT=dt.MaDT
        WHERE hd.MaHD=? AND hd.LoaiHD=?");
    if($stmt_hd){
        $stmt_hd->bind_param("is",$current_invoice_id,$invoice_type_display);
        $stmt_hd->execute();
        $res=$stmt_hd->get_result();
        if($res->num_rows>0) $current_invoice=array_merge($default_invoice_data,$res->fetch_assoc());
        else $current_invoice_id=0;
        $stmt_hd->close();
    }

    if($current_invoice_id>0){
        $stmt_ct=$conn->prepare("SELECT ct.MaSP, hh.TenSP, hh.DV AS DonViTinh, ct.SL, ct.GiaBan, ct.GiaNhap, ct.ThanhTien
            FROM chitiethoadon ct
            JOIN khosanpham hh ON ct.MaSP=hh.MaSP
            WHERE ct.MaHD=?");
        if($stmt_ct){
            $stmt_ct->bind_param("i",$current_invoice_id);
            $stmt_ct->execute();
            $res_ct=$stmt_ct->get_result();
            while($row=$res_ct->fetch_assoc()){
                $row['FormattedGiaBan']=format_currency($row['GiaBan']);
                $row['FormattedThanhTien']=format_currency($row['ThanhTien']);
                $row['SoLuong']=$row['SL'];
                $invoice_details[]=$row;
                $grand_total+=$row['ThanhTien'];
            }
            $stmt_ct->close();
            $current_invoice['TongTien']=$grand_total;
        }
    }
    
}

// Danh sách sản phẩm có sẵn
$available_products=[];
$res_products=$conn->query("SELECT MaSP, TenSP, GiaBan, SL, DV FROM khosanpham WHERE SL>0 ORDER BY TenSP ASC");
if($res_products) while($row=$res_products->fetch_assoc()){
    $row['Price']=$row['GiaBan'];
    $row['FormattedPrice']=format_currency($row['Price']);
    $available_products[]=$row;
}

$formatted_grand_total=format_currency($current_invoice['TongTien']);
$status_badge=get_status_badge($current_invoice['TrangThai']);
$readonly = in_array($current_invoice['TrangThai'], ['Đã thanh toán','Hủy']);
?>

<main class="content-scroll">
    <div class="container-fluid mt-4">
        <h2 class="mb-2">Hóa Đơn <?= $current_invoice['LoaiHD'] ?>:
            <span
                id="currentMaHD"><?= $current_invoice['MaHD']>0 ? htmlspecialchars($current_invoice['MaHD']) : 'MỚI' ?></span>
        </h2>
        <p class="mb-4">Trạng thái: <span id="statusBadge"><?= $status_badge ?></span></p>

        <!-- Alert box kiểu Bootstrap -->
        <div id="invoiceAlert" class="alert alert-success alert-dismissible fade d-none" role="alert">
            <span id="invoiceAlertMsg"></span>
            <button type="button" class="btn-close" aria-label="Close"
                onclick="$('#invoiceAlert').addClass('d-none')"></button>
        </div>

        <div class="card shadow-sm p-3 mb-4">
            <h5 class="fw-bold text-primary mb-3">Thông tin hóa đơn</h5>
            <table class="table table-borderless">
                <tr>
                    <th>Mã hóa đơn:</th>
                    <td><?= $current_invoice['MaHD']>0 ? htmlspecialchars($current_invoice['MaHD']) : 'MỚI' ?></td>
                    <th>Loại hóa đơn:</th>
                    <td><?= htmlspecialchars($current_invoice['LoaiHD']) ?></td>
                </tr>
                <tr>
                    <th><?= $partner_label ?>:</th>
                    <td><?= htmlspecialchars($current_invoice['TenDoiTac'] ?? '') ?></td>
                    <th>Nhân viên lập:</th>
                    <td><?= htmlspecialchars($current_invoice['TenNV'] ?? '') ?></td>
                </tr>
                <tr>
                    <th>Ngày lập:</th>
                    <td><?= htmlspecialchars($current_invoice['NgayLap'] ?? date('Y-m-d')) ?></td>
                    <th>Trạng thái:</th>
                    <td><?= $status_badge ?></td>
                </tr>
                <tr>
                    <th>Tổng tiền:</th>
                    <td colspan="3" class="text-danger fw-bold"><?= $formatted_grand_total ?></td>
                </tr>
            </table>
        </div>


        <div class="card shadow-sm p-3 mb-4">
            <h5 class="fw-bold text-success mb-3">Chi tiết sản phẩm</h5>
            <table class="table table-striped" id="invoiceProductsTable">
                <thead>
                    <tr>
                        <th>STT</th>
                        <th>Mã SP</th>
                        <th>Tên SP</th>
                        <th>ĐVT</th>
                        <th>Số lượng</th>
                        <th>Giá bán</th>
                        <th>Thành tiền</th>
                        <?php if(!$readonly): ?><th>Hành động</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php $i=1; foreach($invoice_details as $item): ?>
                    <tr data-masp="<?= htmlspecialchars($item['MaSP']) ?>">
                        <td><?= $i++ ?></td>
                        <td><?= htmlspecialchars($item['MaSP']) ?></td>
                        <td><?= htmlspecialchars($item['TenSP']) ?></td>
                        <td><?= htmlspecialchars($item['DonViTinh']) ?></td>
                        <td>
                            <input type="number" class="form-control quantityInput" value="<?= $item['SoLuong'] ?>"
                                min="1" <?= $readonly ? 'readonly' : '' ?>>
                        </td>
                        <td><?= $item['FormattedGiaBan'] ?></td>
                        <td class="itemTotal"><?= $item['FormattedThanhTien'] ?></td>
                        <?php if(!$readonly): ?>
                        <td><button class="btn btn-sm btn-danger btnRemoveProduct"><i class="fas fa-trash"></i></button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <?php if(!$readonly): ?>
            <div class="d-flex justify-content-between mt-3">
                <div>
                    <select id="addProductSelect" class="form-select">
                        <option value="">-- Thêm sản phẩm --</option>
                        <?php foreach($available_products as $p): ?>
                        <option value="<?= $p['MaSP'] ?>" data-price="<?= $p['Price'] ?>" data-dv="<?= $p['DV'] ?>">
                            <?= htmlspecialchars($p['TenSP']) ?> (<?= $p['FormattedPrice'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <button id="btnAddProduct" class="btn btn-primary mt-2"><i class="fas fa-plus-circle"></i>
                        Thêm</button>
                </div>
                <div class="text-end">
                    <h4>Tổng tiền: <span id="grandTotal" class="text-danger"><?= $formatted_grand_total ?></span></h4>
                    <button id="btnUpdateInvoice" class="btn btn-success mt-2"><i class="fas fa-save"></i> Cập nhật hóa
                        đơn</button>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <?php if($current_invoice['TrangThai']==='Đang chờ xác nhận' && !$readonly): ?>
        <div class="mb-4">
            <button id="btnConfirmInvoice" class="btn btn-success me-2"><i class="fas fa-check-circle"></i> Xác
                nhận</button>
            <button id="btnCancelInvoice" class="btn btn-danger"><i class="fas fa-times-circle"></i> Hủy</button>
        </div>
        <?php endif; ?>

        <a href="invoice_status.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Quay lại</a>
    </div>
</main>

<script>
$(function() {
    function showInvoiceAlert(msg, type = 'success') {
        const alertBox = $('#invoiceAlert');
        $('#invoiceAlertMsg').html(msg);
        alertBox.removeClass('d-none alert-success alert-danger alert-warning alert-info')
            .addClass('alert-' + type + ' show');
    }

    <?php if(!$readonly): ?>
    $('#btnAddProduct').click(function() {
        const sel = $('#addProductSelect');
        const maSP = sel.val();
        if (!maSP) {
            showInvoiceAlert('Chọn sản phẩm để thêm', 'warning');
            return;
        }
        if ($('#invoiceProductsTable tbody tr[data-masp="' + maSP + '"]').length) {
            showInvoiceAlert('Sản phẩm đã có', 'warning');
            return;
        }
        const option = sel.find('option:selected');
        const tenSP = option.text();
        const dv = option.data('dv');
        const gia = parseFloat(option.data('price'));
        const formattedGia = gia.toLocaleString('vi-VN') + ' VNĐ';
        const rowCount = $('#invoiceProductsTable tbody tr').length + 1;
        $('#invoiceProductsTable tbody').append(`<tr data-masp="${maSP}">
            <td>${rowCount}</td>
            <td>${maSP}</td>
            <td>${tenSP}</td>
            <td>${dv}</td>
            <td><input type="number" class="form-control quantityInput" value="1" min="1"></td>
            <td>${formattedGia}</td>
            <td class="itemTotal">${formattedGia}</td>
            <td><button class="btn btn-sm btn-danger btnRemoveProduct"><i class="fas fa-trash"></i></button></td>
        </tr>`);
        updateGrandTotal();
    });

    $(document).on('click', '.btnRemoveProduct', function() {
        $(this).closest('tr').remove();
        updateRowNumbers();
        updateGrandTotal();
    });

    $(document).on('input', '.quantityInput', function() {
        const row = $(this).closest('tr');
        let qty = parseInt($(this).val()) || 0;
        let price = parseFloat(row.find('td:nth-child(6)').text().replace(/\D/g, ''));
        const total = qty * price;
        row.find('.itemTotal').text(total.toLocaleString('vi-VN') + ' VNĐ');
        updateGrandTotal();
    });

    $('#btnUpdateInvoice').click(function() {
        const invoiceId = <?= $current_invoice_id ?>;
        const products = [];
        $('#invoiceProductsTable tbody tr').each(function() {
            const maSP = $(this).data('masp');
            const SL = parseInt($(this).find('.quantityInput').val()) || 0;
            if (SL > 0) products.push({
                MaSP: maSP,
                SL: SL
            });
        });
        if (products.length === 0) {
            showInvoiceAlert('Hóa đơn phải có ít nhất 1 sản phẩm', 'warning');
            return;
        }

        $.ajax({
            url: 'process/update_invoice.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({
                MaHD: invoiceId,
                Products: products
            }),
            success: function(res) {
                if (res.success) {
                    showInvoiceAlert(res.message, 'success');
                    $('#grandTotal').text((res.TongTien || 0).toLocaleString('vi-VN') +
                        ' VNĐ');
                    location.reload();
                } else showInvoiceAlert(res.message, 'danger');
            },
            error: function(xhr) {
                showInvoiceAlert('Lỗi cập nhật hóa đơn!', 'danger');
                console.error(xhr.responseText);
            }
        });
    });
    <?php endif; ?>

    $('#btnConfirmInvoice').click(() => updateInvoiceStatus('Đã thanh toán'));
    $('#btnCancelInvoice').click(() => updateInvoiceStatus('Hủy'));

    function updateInvoiceStatus(newStatus) {
        const invoiceId = <?= $current_invoice_id ?>;
        $.post('process/update_status.php', {
            mahd: invoiceId,
            new_status: newStatus
        }, function(res) {
            if (res.success) {
                showInvoiceAlert(res.message, 'success');
                const badgeHtml = newStatus === 'Đã thanh toán' ?
                    '<span class="badge bg-success"><i class="fas fa-check-circle"></i> Đã thanh toán</span>' :
                    '<span class="badge bg-danger"><i class="fas fa-times-circle"></i> Hủy</span>';
                $('#statusBadge').html(badgeHtml);
                location.reload();
            } else showInvoiceAlert(res.message, 'danger');
        }, 'json');
    }

    function updateRowNumbers() {
        $('#invoiceProductsTable tbody tr').each(function(i) {
            $(this).find('td:first').text(i + 1);
        });
    }

    function updateGrandTotal() {
        let total = 0;
        $('#invoiceProductsTable tbody tr').each(function() {
            total += parseFloat($(this).find('.itemTotal').text().replace(/\D/g, '')) || 0;
        });
        $('#grandTotal').text(total.toLocaleString('vi-VN') + ' VNĐ');
    }
});
</script>

<?php include 'includes/footer.php'; if($conn)$conn->close(); ?>
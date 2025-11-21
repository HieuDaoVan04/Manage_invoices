<?php
session_start();
$page_title = 'Quản Lý Đối Tác (KH/NCC)';

include 'database/connection.php';
include 'includes/partner_table.php';

// === 1. LẤY DỮ LIỆU ===
$sql = "SELECT MaDT, TenDT, Loai, DiaChi, SDT, Email, GhiChu FROM doitac ORDER BY Loai DESC, TenDT ASC";
$result = $conn->query($sql);
$partners = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) $partners[] = $row;
}
$conn->close();

$khach_hang = array_filter($partners, fn($p) => $p['Loai'] == 'KH');
$nha_cung_cap = array_filter($partners, fn($p) => $p['Loai'] == 'NCC');

// === 2. LẤY TOAST SESSION ===
$toast_message = $_SESSION['crud_message'] ?? null;
$toast_type = $_SESSION['crud_message_type'] ?? 'success';
unset($_SESSION['crud_message'], $_SESSION['crud_message_type']);

include 'includes/head.php';
?>

<main class="content-scroll">
    <div class="container-fluid mt-4">
        <h2 class="mb-4"><i class="fas fa-handshake me-2"></i>Quản Lý Đối Tác (Khách hàng / Nhà Cung Cấp)</h2>

        <div class="d-flex justify-content-end mb-3">
            <a href="process/add_partner.php" class="btn btn-success">
                <i class="fas fa-user-plus me-2"></i> Thêm Đối Tác Mới
            </a>
        </div>

        <?php if ($toast_message): ?>
        <input type="hidden" id="sessionMessage" value="<?= htmlspecialchars($toast_message) ?>">
        <input type="hidden" id="sessionMessageType" value="<?= htmlspecialchars($toast_type) ?>">
        <?php endif; ?>

        <ul class="nav nav-tabs" id="partnerTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="kh-tab" data-bs-toggle="tab" data-bs-target="#kh-pane"
                    type="button">
                    Khách Hàng (<span class="badge bg-primary"><?= count($khach_hang) ?></span>)
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="ncc-tab" data-bs-toggle="tab" data-bs-target="#ncc-pane" type="button">
                    Nhà Cung Cấp (<span class="badge bg-success"><?= count($nha_cung_cap) ?></span>)
                </button>
            </li>
        </ul>

        <div class="tab-content border border-top-0 p-3 bg-white shadow-sm">

            <!-- KH -->
            <div class="tab-pane fade show active" id="kh-pane">
                <h4 class="mb-3 text-primary"><i class="fas fa-user-tag me-2"></i>Danh sách Khách hàng</h4>
                <?php renderPartnerTable($khach_hang, 'KH'); ?>
            </div>

            <!-- NCC -->
            <div class="tab-pane fade" id="ncc-pane">
                <h4 class="mb-3 text-success"><i class="fas fa-truck-loading me-2"></i>Danh sách Nhà Cung Cấp</h4>
                <?php renderPartnerTable($nha_cung_cap, 'NCC'); ?>
            </div>
        </div>
    </div>

    <!-- Modal Sửa -->
    <div class="modal fade" id="editPartnerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form id="editPartnerForm">
                    <div class="modal-header bg-warning text-white">
                        <h5 class="modal-title">Sửa Đối Tác</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div id="editAlert"></div>
                        <input type="hidden" name="ma_dt" id="edit_ma_dt">
                        <div class="mb-3">
                            <label>Tên Đối Tác</label>
                            <input type="text" name="ten_dt" id="edit_ten_dt" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Loại</label>
                            <select name="loai" id="edit_loai" class="form-select" required>
                                <option value="KH">Khách Hàng</option>
                                <option value="NCC">Nhà Cung Cấp</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Địa Chỉ</label>
                            <input type="text" name="dia_chi" id="edit_dia_chi" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label>Số Điện Thoại</label>
                            <input type="text" name="sdt" id="edit_sdt" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Email</label>
                            <input type="email" name="email" id="edit_email" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label>Ghi Chú</label>
                            <textarea name="ghi_chu" id="edit_ghi_chu" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-warning">Lưu Thay Đổi</button>
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Toast từ session
    document.addEventListener('DOMContentLoaded', () => {
        const msg = document.getElementById('sessionMessage')?.value;
        const type = document.getElementById('sessionMessageType')?.value;
        if (msg) {
            // Tạo alert Bootstrap
            const container = document.createElement('div');
            container.innerHTML = `
            <div class="alert alert-${type} alert-dismissible fade show position-fixed top-0 end-0 m-3" role="alert" style="z-index:1050;">
                ${msg}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        `;
            document.body.appendChild(container);

            // 5 giây tự ẩn
            setTimeout(() => {
                const alertEl = bootstrap.Alert.getOrCreateInstance(container.querySelector('.alert'));
                alertEl.close();
            }, 5000);
        }
    });

    // Hiển thị modal edit
    function showEditModal(partner) {
        document.getElementById('edit_ma_dt').value = partner.MaDT;
        document.getElementById('edit_ten_dt').value = partner.TenDT;
        document.getElementById('edit_loai').value = partner.Loai;
        document.getElementById('edit_dia_chi').value = partner.DiaChi;
        document.getElementById('edit_sdt').value = partner.SDT;
        document.getElementById('edit_email').value = partner.Email;
        document.getElementById('edit_ghi_chu').value = partner.GhiChu;
        new bootstrap.Modal(document.getElementById('editPartnerModal')).show();
    }

    // AJAX submit edit
    document.getElementById('editPartnerForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        fetch('process/edit_partner.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                const alertDiv = document.getElementById('editAlert');
                alertDiv.innerHTML =
                    `<div class="alert alert-${data.success?'success':'danger'}">${data.message}</div>`;
                if (data.success) {
                    // Cập nhật row ngay lập tức
                    const row = document.querySelector(`#partner-row-${data.ma_dt}`);
                    if (row) {
                        row.querySelector('.partner-name').textContent = formData.get('ten_dt');
                        row.querySelector('.partner-type').textContent = formData.get('loai');
                        row.querySelector('.partner-phone').textContent = formData.get('sdt');
                    }
                    setTimeout(() => bootstrap.Modal.getInstance(document.getElementById(
                        'editPartnerModal')).hide(), 1000);
                }
            });
    });

    // AJAX xóa partner
    function deletePartner(maDT) {
        if (!confirm('Bạn có chắc muốn xóa Đối Tác ' + maDT + '?')) return;
        fetch('process/delete_partner.php?id=' + encodeURIComponent(maDT))
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if (data.success) {
                    const row = document.getElementById('partner-row-' + maDT);
                    if (row) row.remove();
                }
            });
    }
    </script>

</main>

<?php include 'includes/footer.php'; ?>
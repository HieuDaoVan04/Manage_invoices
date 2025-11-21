<?php
// File: includes/footer.php (Tất cả phần cuối trang)

// ========================================================================
// 1. ĐÓNG CÁC THẺ WRAPPER BỐ CỤC (Mở từ head.php/sidebar.php/navbar.php)
// ========================================================================
// Đóng thẻ của .main-content-scroll (hoặc tương tự)
?>
</div>
<?php
// Đóng thẻ của <main>
?>
</main>
<?php
// Đóng thẻ của .right-content-wrapper (hoặc tương tự)
?>
</div>

<footer class="footer text-white p-4" style="background-color: #34a853">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-4 mb-3 mb-md-0">
                <h5>Liên hệ</h5>
                <ul class="list-unstyled">
                    <li>Địa chỉ: Tan An , Hai Phong</li>
                    <li>Email: hieudaovan310@gmail.com</li>
                    <li>Điện thoại: (035) 22 65243</li>
                </ul>
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <h5>Về chúng tôi</h5>
                <ul class="list-unstyled">
                    <li><a href="#" class="text-white text-decoration-none">Giới thiệu</a></li>
                    <li><a href="#" class="text-white text-decoration-none">Chính sách bảo mật</a></li>
                    <li><a href="#" class="text-white text-decoration-none">Điều khoản sử dụng</a></li>
                </ul>
            </div>
            <div class="col-md-4 text-md-end">
                <h5>Theo dõi</h5>
                <p>Kết nối với chúng tôi qua mạng xã hội.</p>
                <span class="me-2"><i class="fab fa-facebook-square"></i> FB</span>
                <span class="me-2"><i class="fab fa-twitter-square"></i> TW</span>
                <span><i class="fab fa-instagram-square"></i> IG</span>
            </div>
        </div>

        <hr class="my-3 border-light" />
        <div class="text-center">
            <small>&copy; 2025 Ứng dụng quản lý vật tư gạch Huy Hoàng. 1/10/2025 - 20/10/2025.</small>
        </div>

    </div>
</footer>

<!-- KHỐI TOAST MỚI (ĐÃ SỬA VỊ TRÍ TRIỆT ĐỂ) -->
<div aria-live="polite" aria-atomic="true">
    <!-- Thêm CSS inline để cố định Top-Right và nâng z-index cao hơn -->
    <div class="toast-container position-fixed p-3" style="z-index: 2000; top: 0; right: 0;">
        <div id="crudToast" class="toast hide" role="alert" aria-live="assertive" aria-atomic="true"
            data-bs-delay="5000">
            <div class="toast-header">
                <i id="toastIcon" class="me-2"></i>
                <strong class="me-auto" id="toastTitle">Thông báo hệ thống</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body" id="toastBody">
            </div>
        </div>
    </div>
</div>
<!-- KẾT THÚC KHỐI TOAST MỚI -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Lấy dữ liệu thông báo từ sessionStorage
    const toastMessage = sessionStorage.getItem('crud_message');
    const toastType = sessionStorage.getItem('crud_message_type');

    if (toastMessage) {
        // Lấy các phần tử
        const toastEl = document.getElementById('crudToast');
        const toastBody = document.getElementById('toastBody');
        const toastTitle = document.getElementById('toastTitle');
        const toastIcon = document.getElementById('toastIcon');

        // Đặt nội dung
        toastEl.className = 'toast hide';
        toastBody.innerHTML = toastMessage;

        let iconClass = 'fas fa-info-circle text-info';
        let borderColor = 'border-info';
        let titleText = 'Thông báo hệ thống';

        // Thiết lập loại thông báo
        if (toastType === 'success') {
            titleText = 'Thành công';
            iconClass = 'fas fa-check-circle text-success';
            borderColor = 'border-success';
        } else if (toastType === 'danger') {
            titleText = 'Lỗi nghiêm trọng';
            iconClass = 'fas fa-times-circle text-danger';
            borderColor = 'border-danger';
        } else if (toastType === 'warning') {
            titleText = 'Cảnh báo';
            iconClass = 'fas fa-exclamation-triangle text-warning';
            borderColor = 'border-warning';
        }

        // Áp dụng thay đổi
        toastTitle.textContent = titleText;
        toastIcon.className = iconClass;
        toastEl.classList.add(borderColor);


        // Hiển thị Toast bằng Bootstrap JS
        if (typeof bootstrap !== 'undefined' && bootstrap.Toast) {
            const toast = new bootstrap.Toast(toastEl);
            toast.show();
        } else {
            console.error("Bootstrap JS chưa được load hoặc không tìm thấy đối tượng Toast.");
        }

        // Xóa thông báo khỏi sessionStorage sau khi hiển thị
        sessionStorage.removeItem('crud_message');
        sessionStorage.removeItem('crud_message_type');
    }
});
</script>

<?php
    // Cần phải có các biến PHP này được định nghĩa trong file chính (invoices.php)
    // Gán giá trị mặc định nếu biến chưa được định nghĩa để tránh lỗi
    $partner_id_for_js = $current_invoice['MaDT'] ?? 'DT_DEFAULT';
?>
<script>
// Khai báo các biến PHP cần thiết cho file invoices.js (đã tách)
window.AppConfig = {
    currentInvoiceId: '<?php echo $current_invoice_id ?? ""; ?>',
    sessionMaNv: '<?php echo $session_ma_nv ?? "NV_UNKNOWN"; ?>',
    partnerType: '<?php echo $doitac_loai_code ?? ""; ?>',
    initialMaDt: '<?php echo htmlspecialchars($partner_id_for_js); ?>'
};
</script>

<script src="js/invoices.js"></script>

</body>

</html>
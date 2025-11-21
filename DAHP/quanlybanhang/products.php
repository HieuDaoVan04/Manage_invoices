<?php
// Thiết lập tiêu đề trang
$page_title = 'Trang chủ - Dashboard'; 

// 1. Kết nối CSDL (Giả sử file connection.php nằm trong thư mục database/)
include 'database/connection.php'; 

// 2. Tải các phần tử dùng chung
include 'includes/head.php'; 

?>

<h2 class="mb-4">Danh Sách Sản Phẩm (Từ CSDL)</h2>

<div class="row row-cols-1 row-cols-md-3 g-4">

    <?php
// Truy vấn dữ liệu từ bảng KhoSanPham
$sql = "SELECT MaSP, TenSP, SL, HA FROM KhoSanPham ORDER BY TenSP LIMIT 6"; // Lấy 6 sản phẩm mới nhất
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    // Lặp qua từng sản phẩm để tạo card
    while($row = $result->fetch_assoc()) {
?>

    <div class="col">
        <div class="card shadow-sm h-100 text-center">
            <div class="product-image-placeholder bg-light p-5 rounded-top" style="
                    min-height: 150px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                ">
                <?php if (!empty($row["HA"])): ?>
                <img src="/image/<?php echo htmlspecialchars($row["HA"]); ?>"
                    alt="<?php echo htmlspecialchars($row["TenSP"]); ?>" style="max-width: 100%; max-height: 150px;">
                <?php else: ?>
                [Chưa có ảnh]
                <?php endif; ?>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                <h5 class="card-title text-primary"><?php echo htmlspecialchars($row["TenSP"]); ?></h5>
                <p class="card-text text-muted mt-2">Còn: **<?php echo number_format($row["SL"]); ?>**</p>
                <a href="product_detail.php?id=<?php echo htmlspecialchars($row["MaSP"]); ?>"
                    class="btn btn-sm btn-outline-secondary mt-2">Chi tiết</a>
            </div>
        </div>
    </div>

    <?php
    } // End while
} else {
    // Nếu không có sản phẩm nào trong CSDL
    echo '<div class="col-12"><div class="alert alert-info">Chưa có sản phẩm nào trong kho.</div></div>';
}

// Đóng kết nối CSDL
$conn->close();
?>

</div>

<?php
include 'includes/footer.php'; // Tải footer và đóng các thẻ HTML
?>
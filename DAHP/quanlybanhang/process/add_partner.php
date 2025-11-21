<?php
// File: process/add_partner.php - Thêm mới Khách hàng / Nhà cung cấp
session_start();
include '../database/connection.php'; 

$page_title = 'Thêm Đối Tác Mới';

// Dữ liệu mặc định
$partner_data = [
    'MaDT' => '', 'TenDT' => '', 'Loai' => 'KH', 'DiaChi' => '', 
    'SDT' => '', 'Email' => '', 'GhiChu' => ''
];
$message = ''; 
$message_type = '';

function mapPostToPartnerData(array $post): array {
    return [
        'MaDT' => trim($post['ma_dt'] ?? ''),
        'TenDT' => trim($post['ten_dt'] ?? ''),
        'Loai' => trim($post['loai'] ?? ''),
        'DiaChi' => trim($post['dia_chi'] ?? ''),
        'SDT' => trim($post['sdt'] ?? ''),
        'Email' => trim($post['email'] ?? ''),
        'GhiChu' => trim($post['ghi_chu'] ?? '')
    ];
}

// Xử lý thêm đối tác
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $partner_data = mapPostToPartnerData($_POST);
    extract($partner_data);

    $errors = [];

    // --- Validation ---
    if ($MaDT === '') $errors[] = "Mã Đối Tác không được để trống.";
    if ($TenDT === '') $errors[] = "Tên Đối Tác không được để trống.";
    if (!in_array($Loai, ['KH', 'NCC'])) $errors[] = "Loại Đối Tác không hợp lệ.";
    if ($SDT === '') $errors[] = "Số Điện Thoại không được để trống.";
    if (!preg_match('/^[0-9+\-\s]{8,15}$/', $SDT)) $errors[] = "Số điện thoại không hợp lệ.";
    if (!empty($Email) && !filter_var($Email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email không hợp lệ.";

    if (empty($errors)) {
        $sql = "INSERT INTO doitac (MaDT, TenDT, Loai, DiaChi, SDT, Email, GhiChu)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("sssssss", $MaDT, $TenDT, $Loai, $DiaChi, $SDT, $Email, $GhiChu);

            if ($stmt->execute()) {
                $_SESSION['crud_message'] = "Đã thêm đối tác <b>{$TenDT}</b> thành công!";
                $_SESSION['crud_message_type'] = 'success';
                header('Location: ../partners.php');
                exit;
            } else {
                $message_type = 'danger';
                $message = ($conn->errno == 1062)
                    ? "Mã đối tác <b>{$MaDT}</b> đã tồn tại."
                    : "Lỗi khi thêm đối tác: " . $stmt->error;
            }

            $stmt->close();
        } else {
            $message_type = 'danger';
            $message = "Lỗi chuẩn bị truy vấn: " . $conn->error;
        }
    } else {
        $message_type = 'danger';
        $message = "<ul><li>" . implode("</li><li>", $errors) . "</li></ul>";
    }
}

include '../includes/head.php';
?>

<main class="container mt-5">
    <h2 class="mb-4"><i class="fas fa-user-plus me-2"></i>Thêm Khách Hàng / Nhà Cung Cấp</h2>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show">
        <?php echo $message; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-header bg-success text-white">Thông Tin Đối Tác</div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="ma_dt" class="form-label">Mã Đối Tác *</label>
                        <input type="text" class="form-control" id="ma_dt" name="ma_dt"
                            value="<?= htmlspecialchars($partner_data['MaDT']); ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label for="ten_dt" class="form-label">Tên Đối Tác *</label>
                        <input type="text" class="form-control" id="ten_dt" name="ten_dt"
                            value="<?= htmlspecialchars($partner_data['TenDT']); ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="loai" class="form-label">Loại *</label>
                        <select class="form-select" id="loai" name="loai" required>
                            <option value="KH" <?= $partner_data['Loai']=='KH'?'selected':''; ?>>Khách hàng</option>
                            <option value="NCC" <?= $partner_data['Loai']=='NCC'?'selected':''; ?>>Nhà cung cấp</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label for="sdt" class="form-label">Số điện thoại *</label>
                        <input type="text" class="form-control" id="sdt" name="sdt"
                            value="<?= htmlspecialchars($partner_data['SDT']); ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email"
                            value="<?= htmlspecialchars($partner_data['Email']); ?>">
                    </div>

                    <div class="col-12">
                        <label for="dia_chi" class="form-label">Địa chỉ</label>
                        <input type="text" class="form-control" id="dia_chi" name="dia_chi"
                            value="<?= htmlspecialchars($partner_data['DiaChi']); ?>">
                    </div>

                    <div class="col-12">
                        <label for="ghi_chu" class="form-label">Ghi chú</label>
                        <textarea class="form-control" id="ghi_chu" name="ghi_chu"
                            rows="3"><?= htmlspecialchars($partner_data['GhiChu']); ?></textarea>
                    </div>

                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-success me-2">
                            <i class="fas fa-save me-1"></i> Lưu
                        </button>
                        <a href="../partners.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-1"></i> Quay lại
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</main>

<?php
include '../includes/footer.php';
if (isset($conn)) $conn->close();
?>
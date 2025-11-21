<?php
session_start();
include 'database/connection.php';
include 'includes/log_activity.php';
include 'includes/head.php';

$page_title = "Quản lý thông báo";

// Lấy danh sách thông báo
if (isset($conn)) {
    $result = $conn->query("SELECT * FROM thongbao ORDER BY NgayTao DESC");
    if (!$result) {
        $_SESSION['crud_message'] = "Lỗi truy vấn: " . $conn->error;
        $_SESSION['crud_message_type'] = "danger";
        $result = [];
    }
} else {
    $_SESSION['crud_message'] = "Lỗi kết nối cơ sở dữ liệu.";
    $_SESSION['crud_message_type'] = "danger";
    $result = [];
}
?>
<main class="container mt-5">
    <h2 class="mb-4">Quản lý Thông báo</h2>

    <?php if(isset($_SESSION['crud_message'])): ?>
    <div class="alert alert-<?=$_SESSION['crud_message_type']?>">
        <?=$_SESSION['crud_message']?>
    </div>
    <?php unset($_SESSION['crud_message'], $_SESSION['crud_message_type']); ?>
    <?php endif; ?>

    <!-- Button thêm mới -->
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#modalAdd">Thêm Thông báo</button>

    <!-- Danh sách thông báo -->
    <ul class="list-group">
        <?php if ($result && $result->num_rows > 0): ?>
        <?php while($row = $result->fetch_assoc()): ?>
        <li class="list-group-item d-flex justify-content-between align-items-start">
            <div>
                <strong><?= htmlspecialchars($row['TieuDe']) ?></strong> - <?= htmlspecialchars($row['NoiDung']) ?>
                <br><small>Người tạo: <?= htmlspecialchars($row['NguoiTao']) ?> -
                    <?= date("d/m/Y H:i", strtotime($row['NgayTao'])) ?></small>
            </div>
            <div>
                <button class="btn btn-sm btn-warning" data-bs-toggle="modal"
                    data-bs-target="#modalEdit<?=$row['ID']?>">Sửa</button>
                <a href="process/process_notification.php?action=delete&id=<?=$row['ID']?>"
                    class="btn btn-sm btn-danger" onclick="return confirm('Xóa thông báo?')">Xóa</a>
            </div>
        </li>

        <!-- Modal Sửa -->
        <div class="modal fade" id="modalEdit<?=$row['ID']?>" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="process/process_notification.php">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" value="<?=$row['ID']?>">
                        <div class="modal-header">
                            <h5 class="modal-title">Sửa Thông báo</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label>Tiêu đề</label>
                                <input type="text" class="form-control" name="tieude"
                                    value="<?=htmlspecialchars($row['TieuDe'])?>" required>
                            </div>
                            <div class="mb-3">
                                <label>Nội dung</label>
                                <textarea class="form-control" name="noidung" rows="4"
                                    required><?=htmlspecialchars($row['NoiDung'])?></textarea>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="hienthi"
                                    <?= $row['HienThi'] ? 'checked':'' ?>>
                                <label class="form-check-label">Hiển thị</label>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-primary">Lưu</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
        <?php else: ?>
        <li class="list-group-item">Chưa có thông báo nào.</li>
        <?php endif; ?>
    </ul>
</main>

<!-- Modal Thêm -->
<div class="modal fade" id="modalAdd" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="process/process_notification.php">
                <input type="hidden" name="action" value="add">
                <div class="modal-header">
                    <h5 class="modal-title">Thêm Thông báo</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label>Tiêu đề</label>
                        <input type="text" class="form-control" name="tieude" required>
                    </div>
                    <div class="mb-3">
                        <label>Nội dung</label>
                        <textarea class="form-control" name="noidung" rows="4" required></textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="hienthi" checked>
                        <label class="form-check-label">Hiển thị</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-primary">Thêm</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
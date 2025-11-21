<?php
session_start();
include 'database/connection.php';
include 'includes/head.php';

$page_title="Thông báo";
$result = $conn->query("SELECT * FROM thongbao WHERE HienThi=1 ORDER BY NgayTao DESC");
?>
<main class="container mt-5">
    <h2 class="mb-4">Thông báo mới</h2>
    <?php if($result->num_rows==0): ?>
    <div class="alert alert-light">Hiện tại không có thông báo nào.</div>
    <?php else: ?>
    <ul class="list-group">
        <?php while($row=$result->fetch_assoc()): ?>
        <li class="list-group-item">
            <strong><?=htmlspecialchars($row['TieuDe'])?></strong>
            <p><?=htmlspecialchars($row['NoiDung'])?></p>
            <small>Người tạo: <?=htmlspecialchars($row['NguoiTao'])?> -
                <?=date("d/m/Y H:i",strtotime($row['NgayTao']))?></small>
        </li>
        <?php endwhile; ?>
    </ul>
    <?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?>
<?php
session_start();
include 'database/connection.php'; // Kết nối DB
include 'includes/head.php';

$page_title = "Lịch sử hoạt động";

// --- Thiết lập phân trang ---
$limit = 10; // Số bản ghi/trang
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $limit;

// --- Xử lý filter ---
$where = [];
$params = [];
$types = '';

// Lọc theo loại hành động
if (!empty($_GET['type'])) {
    $where[] = "LoaiHanhDong = ?";
    $params[] = $_GET['type'];
    $types .= 's';
}

// Lọc theo ngày bắt đầu
if (!empty($_GET['date_start'])) {
    $where[] = "ThoiGian >= ?";
    $params[] = $_GET['date_start'] . " 00:00:00";
    $types .= 's';
}

// Lọc theo ngày kết thúc
if (!empty($_GET['date_end'])) {
    $where[] = "ThoiGian <= ?";
    $params[] = $_GET['date_end'] . " 23:59:59";
    $types .= 's';
}

// Đếm tổng số bản ghi
$count_sql = "SELECT COUNT(*) as total FROM lichsuhoatdong";
if ($where) $count_sql .= " WHERE " . implode(" AND ", $where);
$stmt_count = $conn->prepare($count_sql);
if($params) $stmt_count->bind_param($types, ...$params);
$stmt_count->execute();
$res_count = $stmt_count->get_result();
$total_records = $res_count->fetch_assoc()['total'] ?? 0;
$stmt_count->close();

$total_pages = ceil($total_records / $limit);

// Lấy bản ghi phân trang
$sql = "SELECT * FROM lichsuhoatdong";
if ($where) $sql .= " WHERE " . implode(" AND ", $where);
$sql .= " ORDER BY ThoiGian DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= 'ii';

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// --- Chuẩn bị danh sách hành động ---
$activities = [];
while($row = $result->fetch_assoc()){
    $type = strtolower(trim($row['LoaiHanhDong']));
    switch($type){
        case 'đăng nhập':
            $class = 'success';
            $icon = 'fas fa-sign-in-alt';
            break;
        case 'đăng xuất':
            $class = 'secondary';
            $icon = 'fas fa-sign-out-alt';
            break;
        case 'cảnh báo':
            $class = 'danger';
            $icon = 'fas fa-exclamation-triangle';
            break;
        case 'thành công':
            $class = 'primary';
            $icon = 'fas fa-check-circle';
            break;
        default:
            $class = 'info';
            $icon = 'fas fa-info-circle';
    }
    $activities[] = [
        'icon' => $icon,
        'class' => $class,
        'loai' => $row['LoaiHanhDong'],
        'chiTiet' => $row['ChiTiet'],
        'thoiGian' => $row['ThoiGian'],
    ];
}
$stmt->close();
?>
<main class="content-scroll">
    <div class="container-fluid mt-4">
        <h2 class="mb-4">Lịch sử hoạt động</h2>

        <!-- FORM lọc -->
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-3">
                <label>Loại hành động</label>
                <select name="type" class="form-select">
                    <option value="">Tất cả</option>
                    <option value="Đăng nhập" <?php if($_GET['type']??''==='Đăng nhập') echo 'selected';?>>Đăng nhập
                    </option>
                    <option value="Đăng xuất" <?php if($_GET['type']??''==='Đăng xuất') echo 'selected';?>>Đăng xuất
                    </option>
                    <option value="Cảnh báo" <?php if($_GET['type']??''==='Cảnh báo') echo 'selected';?>>Cảnh báo
                    </option>
                    <option value="Thành công" <?php if($_GET['type']??''==='Thành công') echo 'selected';?>>Thành công
                    </option>
                </select>
            </div>
            <div class="col-md-3">
                <label>Ngày bắt đầu</label>
                <input type="date" name="date_start" class="form-control"
                    value="<?php echo htmlspecialchars($_GET['date_start'] ?? '');?>">
            </div>
            <div class="col-md-3">
                <label>Ngày kết thúc</label>
                <input type="date" name="date_end" class="form-control"
                    value="<?php echo htmlspecialchars($_GET['date_end'] ?? '');?>">
            </div>
            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Lọc</button>
            </div>
        </form>

        <!-- Danh sách hoạt động -->
        <?php if(empty($activities)): ?>
        <div class="alert alert-light">Không có lịch sử nào phù hợp.</div>
        <?php else: ?>
        <ul class="list-group">
            <?php foreach($activities as $act): ?>
            <li class="list-group-item list-group-item-<?php echo $act['class']; ?> mb-2">
                <div class="d-flex justify-content-between">
                    <div>
                        <i class="<?php echo $act['icon']; ?> me-2"></i>
                        <strong><?php echo htmlspecialchars($act['loai']); ?></strong>
                        - <?php echo htmlspecialchars($act['chiTiet']); ?>
                    </div>
                    <small class="text-muted"><?php echo date("d/m/Y H:i", strtotime($act['thoiGian'])); ?></small>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>

        <!-- Phân trang -->
        <?php if($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-3">
            <ul class="pagination">
                <?php for($i=1;$i<=$total_pages;$i++): ?>
                <li class="page-item <?php if($i==$page) echo 'active';?>">
                    <a class="page-link" href="?<?php
                        $query = $_GET;
                        $query['page'] = $i;
                        echo http_build_query($query);
                    ?>"><?php echo $i;?></a>
                </li>
                <?php endfor;?>
            </ul>
        </nav>
        <?php endif; ?>
    </div>
</main>
<?php include 'includes/footer.php'; ?>
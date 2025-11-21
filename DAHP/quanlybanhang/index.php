<?php
session_start();
include 'database/connection.php';

// --- HÀM FORMAT ---
function format_currency($amount) { return number_format($amount,0,',','.').' vnđ'; }
function format_number($num) { return number_format($num,0,',','.'); }

$db_error = null;

// --- Lấy giá trị lọc thời gian và năm ---
$start_date = $_GET['start_date'] ?? '';
$end_date   = $_GET['end_date'] ?? '';
$year_filter = $_GET['year'] ?? date('Y');

$where_date = '';
if($start_date && $end_date){
    $start_date = $conn->real_escape_string($start_date);
    $end_date   = $conn->real_escape_string($end_date);
    if(strtotime($start_date) > strtotime($end_date)) list($start_date, $end_date) = [$end_date, $start_date];
    $where_date = " AND NgayLap BETWEEN '$start_date' AND '$end_date'";
}

try {
    if($conn){
        // -------------------------
        // Bảng 1-3: Doanh thu, Lãi, Công nợ
        // -------------------------
        $revenue = (float)($conn->query("SELECT SUM(TongTien) AS total FROM hoadon WHERE TrangThai='Đã thanh toán' $where_date")->fetch_assoc()['total'] ?? 0);
        $profit  = (float)($conn->query("SELECT SUM(TongTien-GiaNhap) AS total FROM hoadon WHERE TrangThai='Đã thanh toán' $where_date")->fetch_assoc()['total'] ?? 0);
        $debt    = (float)($conn->query("SELECT SUM(TongTien) AS total FROM hoadon WHERE TrangThai='Đang chờ xác nhận' $where_date")->fetch_assoc()['total'] ?? 0);

        // -------------------------
        // Bảng 4: Khách hàng
        // -------------------------
        $total_customers = (int)($conn->query("SELECT COUNT(*) AS total FROM doitac WHERE Loai='KH'")->fetch_assoc()['total'] ?? 0);

        // -------------------------
        // Bảng 5-6: Doanh số nhân viên
        // -------------------------
        $sales_by_employee = [];
        $result = $conn->query("
            SELECT hd.MaNV, nv.TenNV, SUM(hd.TongTien) AS total_sales 
            FROM hoadon hd 
            JOIN nhanvien nv ON hd.MaNV=nv.MaNV 
            WHERE hd.TrangThai='Đã thanh toán' $where_date
            GROUP BY hd.MaNV 
            ORDER BY total_sales DESC
        ");
        while($row = $result->fetch_assoc()) $sales_by_employee[] = $row;

        // Nhân viên đã bán > 0
        $employees_sold = array_filter($sales_by_employee, fn($e)=>$e['total_sales']>0);

        // -------------------------
        // Bảng 7: Kho hàng
        // -------------------------
        $stock_items = [];
        $result = $conn->query("SELECT MaSP, TenSP, SL, DV FROM khosanpham ORDER BY TenSP ASC");
        while($row = $result->fetch_assoc()) $stock_items[] = $row;

        // -------------------------
        // Bảng 8-10: Sản phẩm bán & nhập
        // -------------------------
        $sold_products = [];
        $result = $conn->query("
            SELECT hh.MaSP, hh.TenSP, SUM(ct.SL) AS total_sold
            FROM chitiethoadon ct
            JOIN hoadon hd ON ct.MaHD=hd.MaHD
            JOIN khosanpham hh ON ct.MaSP=hh.MaSP
            WHERE hd.TrangThai='Đã thanh toán' $where_date
            GROUP BY hh.MaSP
            ORDER BY total_sold DESC
            LIMIT 10
        ");
        while($row = $result->fetch_assoc()) $sold_products[] = $row;

        $imported_products = [];
        $result = $conn->query("
            SELECT hh.MaSP, hh.TenSP, SUM(ct.SL) AS total_imported
            FROM chitiethoadon ct
            JOIN hoadon hd ON ct.MaHD=hd.MaHD
            JOIN khosanpham hh ON ct.MaSP=hh.MaSP
            WHERE hd.LoaiHD='Nhập' $where_date
            GROUP BY hh.MaSP
            ORDER BY total_imported DESC
            LIMIT 10
        ");
        while($row = $result->fetch_assoc()) $imported_products[] = $row;

        // -------------------------
        // Bảng 9: Hóa đơn đang chờ với tên đối tác
        // -------------------------
        $pending_invoices = [];
        $result = $conn->query("
            SELECT hd.MaHD, dt.TenDT, hd.TongTien, hd.NgayLap
            FROM hoadon hd
            JOIN doitac dt ON hd.MaDT=dt.MaDT
            WHERE hd.TrangThai='Đang chờ xác nhận' $where_date
            ORDER BY hd.NgayLap DESC
            LIMIT 10
        ");
        while($row = $result->fetch_assoc()) $pending_invoices[] = $row;

        // -------------------------
        // Biểu đồ: Thu nhập & Lãi theo tháng
        // -------------------------
        $income_chart = [];
        $profit_chart = [];
        $month_labels = [];
        for($m=1;$m<=12;$m++){
            $month_labels[] = str_pad($m,2,'0',STR_PAD_LEFT);
            $income = (float)$conn->query("SELECT SUM(TongTien) AS total FROM hoadon WHERE TrangThai='Đã thanh toán' AND YEAR(NgayLap)=$year_filter AND MONTH(NgayLap)=$m")->fetch_assoc()['total'] ?? 0;
            $profit_month = (float)$conn->query("SELECT SUM(TongTien-GiaNhap) AS total FROM hoadon WHERE TrangThai='Đã thanh toán' AND YEAR(NgayLap)=$year_filter AND MONTH(NgayLap)=$m")->fetch_assoc()['total'] ?? 0;
            $income_chart[] = (int)$income;
            $profit_chart[] = (int)$profit_month;
        }
    }
}catch(Exception $e){
    $db_error = "Lỗi truy vấn thống kê: ".$e->getMessage();
}
?>

<?php include 'includes/head.php'; ?>

<main class="content-scroll">
    <div class="container-fluid mt-4">
        <h2 class="mb-4">Dashboard Thống Kê Bán Hàng</h2>

        <!-- Form lọc thời gian và năm -->
        <form method="get" class="row g-3 mb-4">
            <div class="col-md-3">
                <label>Ngày bắt đầu</label>
                <input type="date" name="start_date" class="form-control"
                    value="<?php echo htmlspecialchars($start_date); ?>">
            </div>
            <div class="col-md-3">
                <label>Ngày kết thúc</label>
                <input type="date" name="end_date" class="form-control"
                    value="<?php echo htmlspecialchars($end_date); ?>">
            </div>
            <div class="col-md-2">
                <label>Năm</label>
                <input type="number" name="year" class="form-control" min="2000" max="<?php echo date('Y'); ?>"
                    value="<?php echo htmlspecialchars($year_filter); ?>">
            </div>
            <div class="col-md-2 align-self-end">
                <button class="btn btn-primary w-100">Lọc</button>
            </div>
        </form>

        <?php if($db_error): ?>
        <div class="alert alert-danger"><?php echo $db_error; ?></div>
        <?php endif; ?>

        <!-- 4 bảng đầu tiên -->
        <div class="row g-3 mb-4">
            <!-- Bảng 1: Doanh thu -->
            <div class="col-md-3">
                <div class="card text-center shadow-sm">
                    <div class="card-header bg-primary text-white">Doanh thu</div>
                    <div class="card-body">
                        <h4 class="text-success fw-bold"><?php echo format_currency($revenue); ?></h4>
                        <small>Hóa đơn đã thanh toán</small>
                    </div>
                </div>
            </div>
            <!-- Bảng 2: Lãi xuất -->
            <div class="col-md-3">
                <div class="card text-center shadow-sm">
                    <div class="card-header bg-success text-white">Lãi xuất</div>
                    <div class="card-body">
                        <h4 class="text-success fw-bold"><?php echo format_currency($profit); ?></h4>
                        <small>Doanh thu trừ giá nhập</small>
                    </div>
                </div>
            </div>
            <!-- Bảng 3: Công nợ -->
            <div class="col-md-3">
                <div class="card text-center shadow-sm">
                    <div class="card-header bg-warning text-dark">Công nợ</div>
                    <div class="card-body">
                        <h4 class="text-danger fw-bold"><?php echo format_currency($debt); ?></h4>
                        <small>Hóa đơn đang chờ</small>
                    </div>
                </div>
            </div>
            <!-- Bảng 4: Khách hàng -->
            <div class="col-md-3">
                <div class="card text-center shadow-sm">
                    <div class="card-header bg-info text-white">Khách hàng</div>
                    <div class="card-body">
                        <h4 class="fw-bold"><?php echo $total_customers; ?></h4>
                        <small>Tổng số khách hàng</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Biểu đồ 1 & 2: Thu nhập & Lãi xuất theo tháng -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm p-3">
                    <h5 class="card-title">Thu nhập theo tháng</h5>
                    <canvas id="incomeChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm p-3">
                    <h5 class="card-title">Lãi xuất theo tháng</h5>
                    <canvas id="profitChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Bảng 5 & 6 -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">Doanh số nhân viên</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Nhân viên</th>
                                    <th class="text-end">Doanh số</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($sales_by_employee)): $i=1; foreach($sales_by_employee as $emp): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($emp['TenNV']); ?>
                                        (<?php echo htmlspecialchars($emp['MaNV']); ?>)</td>
                                    <td class="text-end text-success fw-bold">
                                        <?php echo format_currency($emp['total_sales']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">Nhân viên đã bán được hàng</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Nhân viên</th>
                                    <th class="text-end">Doanh số</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($employees_sold)): $i=1; foreach($employees_sold as $emp): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($emp['TenNV']); ?>
                                        (<?php echo htmlspecialchars($emp['MaNV']); ?>)</td>
                                    <td class="text-end text-success fw-bold">
                                        <?php echo format_currency($emp['total_sales']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảng 7 & 8 -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white">Kho hàng</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Sản phẩm</th>
                                    <th class="text-center">Số lượng</th>
                                    <th>ĐVT</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($stock_items)): $i=1; foreach($stock_items as $item): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($item['TenSP']); ?>
                                        (<?php echo htmlspecialchars($item['MaSP']); ?>)</td>
                                    <td class="text-center"><?php echo format_number($item['SL']); ?></td>
                                    <td class="text-center"><?php echo htmlspecialchars($item['DV']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white">Sản phẩm đã bán</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Sản phẩm</th>
                                    <th class="text-center">Tổng bán</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($sold_products)): $i=1; foreach($sold_products as $sp): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($sp['TenSP']); ?>
                                        (<?php echo htmlspecialchars($sp['MaSP']); ?>)</td>
                                    <td class="text-center"><?php echo format_number($sp['total_sold']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảng 9 & 10 -->
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-warning text-dark">Hóa đơn đang chờ xác nhận</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>MaHD</th>
                                    <th>Đối tác</th>
                                    <th class="text-end">Tổng tiền</th>
                                    <th>Ngày lập</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($pending_invoices)): foreach($pending_invoices as $inv): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($inv['MaHD']); ?></td>
                                    <td><?php echo htmlspecialchars($inv['TenDT']); ?></td>
                                    <td class="text-end text-danger">
                                        <?php echo format_currency($inv['TongTien']); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($inv['NgayLap']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white">Sản phẩm đã nhập</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Sản phẩm</th>
                                    <th class="text-center">Tổng nhập</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($imported_products)): $i=1; foreach($imported_products as $sp): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($sp['TenSP']); ?>
                                        (<?php echo htmlspecialchars($sp['MaSP']); ?>)</td>
                                    <td class="text-center"><?php echo format_number($sp['total_imported']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảng 11 & 12: Tổng số lượng bán & nhập + Biểu đồ -->
        <!-- <div class="row g-3 mb-4">
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-info text-white">Tổng số lượng sản phẩm đã bán</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Sản phẩm</th>
                                    <th class="text-center">Số lượng đã bán</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($sold_products)): $i=1; foreach($sold_products as $sp): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($sp['TenSP']); ?>
                                        (<?php echo htmlspecialchars($sp['MaSP']); ?>)</td>
                                    <td class="text-center"><?php echo format_number($sp['total_sold']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card shadow-sm p-3 mt-3">
                    <h5 class="card-title">Biểu đồ sản phẩm bán</h5>
                    <canvas id="soldProductsChart"></canvas>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white">Tổng số lượng sản phẩm đã nhập</div>
                    <div class="card-body p-0">
                        <table class="table table-striped table-hover mb-0 small">
                            <thead class="table-light">
                                <tr>
                                    <th>STT</th>
                                    <th>Sản phẩm</th>
                                    <th class="text-center">Số lượng đã nhập</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($imported_products)): $i=1; foreach($imported_products as $sp): ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo htmlspecialchars($sp['TenSP']); ?>
                                        (<?php echo htmlspecialchars($sp['MaSP']); ?>)</td>
                                    <td class="text-center"><?php echo format_number($sp['total_imported']); ?></td>
                                </tr>
                                <?php endforeach; else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted">Chưa có dữ liệu</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card shadow-sm p-3 mt-3">
                    <h5 class="card-title">Biểu đồ sản phẩm nhập</h5>
                    <canvas id="importedProductsChart"></canvas>
                </div>
            </div>
        </div> -->

    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Biểu đồ tháng
const monthLabels = <?php echo json_encode($month_labels); ?>;
const incomeData = <?php echo json_encode($income_chart); ?>;
const profitData = <?php echo json_encode($profit_chart); ?>;

// Tạo biểu đồ thu nhập và lãi xuất
new Chart(document.getElementById('incomeChart'), {
    type: 'bar',
    data: {
        labels: monthLabels,
        datasets: [{
            label: 'Thu nhập',
            data: incomeData,
            backgroundColor: 'rgba(54,162,235,0.7)'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
new Chart(document.getElementById('profitChart'), {
    type: 'bar',
    data: {
        labels: monthLabels,
        datasets: [{
            label: 'Lãi xuất',
            data: profitData,
            backgroundColor: 'rgba(255,206,86,0.7)'
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
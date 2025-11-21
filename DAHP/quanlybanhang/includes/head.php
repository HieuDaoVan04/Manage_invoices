<?php
/**
 * File: includes/head.php
 * Head + Sidebar + Header + Phân quyền menu
 * KHÔNG truy vấn DB trực tiếp → tránh lỗi mysqli closed
 */

// Bắt đầu session nếu chưa start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Lấy thông tin người dùng đăng nhập
// Yêu cầu bạn đã có file get_user.php chuẩn: tạo $user_name, $user_role
include __DIR__ . '/get_user.php';

// Lấy tên file hiện tại
$current_page = basename($_SERVER['PHP_SELF']);

// Các trang process cần prefix ../
$process_pages = [
    'add_employee.php','edit_employee.php','delete_employee.php',
    'add_partner.php','edit_partner.php','delete_partner.php',
    'add_material.php','edit_material.php','delete_material.php',
    'save_invoice.php','update_status.php',
    'process_notification.php',
];
$path_prefix = in_array($current_page, $process_pages) ? '../' : '';

// Menu với phân quyền
// Cấu trúc: 'file' => ['Tên hiển thị','Icon',['trang con'],['role được xem']]
$menu_items = [
    'index.php' => ['Trang chủ','fas fa-home',[], ['Quản Lý']],
    'products.php' => ['Sản phẩm','fas fa-shopping-cart',['product_detail.php'], ['Quản Lý', 'Nhân Viên Kho']],
    'materials.php' => ['Kho hàng','fas fa-cubes',['add_material.php','edit_material.php','delete_material.php'], ['Quản Lý']],
    'employees.php' => ['Nhân viên','fas fa-users',['add_employee.php','edit_employee.php','delete_employee.php'], ['Quản Lý']],
    'partners.php' => ['Khách hàng / NCC','fas fa-address-book',['add_partner.php','edit_partner.php','delete_partner.php'], ['Quản Lý', 'Nhân Viên Kho']],
    'invoices.php' => ['Hóa đơn','fas fa-calculator',['save_invoice.php'], ['Quản Lý', 'Nhân Viên Kho']],
    'invoice_status.php' => ['Trạng thái hóa đơn','fas fa-receipt',['update_status.php'], ['Quản Lý']],
    'manage_notifications.php' => ['Quản Lý Thông báo','fas fa-bell',['process_notification.php'], ['Quản Lý']],
    'notifications.php' => ['Thông báo','fas fa-bell',[], ['Quản Lý', 'Nhân Viên Kho']],
    'activity_log.php' => ['Lịch sử hoạt động','fas fa-history',[], ['Quản Lý']]
];

// Hàm kiểm tra menu active
function is_active($page_filename, $current_page, $menu_items) {
    if ($current_page == $page_filename) return true;
    if (isset($menu_items[$page_filename][2]) && in_array($current_page, $menu_items[$page_filename][2])) return true;
    return false;
}

// Lấy link menu
function get_menu_link_href($page_filename, $path_prefix, $menu_items) {
    return $path_prefix . htmlspecialchars($page_filename);
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <title><?php echo htmlspecialchars($page_title ?? 'Quản Lý Bán Hàng'); ?></title>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="<?php echo $path_prefix; ?>css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <style>
    body {
        background-color: #f8f9fa;
    }

    .page-wrapper {
        display: flex;
    }

    .content-area {
        display: contents;
    }

    .sidebar-menu {
        position: fixed;
        width: 250px;
        height: 100vh;
        overflow-y: auto;
        z-index: 1000;
        box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
    }

    .right-content-wrapper {
        margin-left: 250px;
        flex-grow: 1;
        width: calc(100% - 250px);
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    .main-content-area {
        flex-grow: 1;
    }

    .main-header {
        position: sticky;
        top: 0;
        z-index: 999;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .content-scroll {
        flex-grow: 1;
    }

    .sidebar-menu .nav-link:hover,
    .sidebar-menu .nav-link.active {
        background-color: #f0f0f0;
        color: #34a853 !important;
        border-radius: 5px;
        font-weight: bold;
    }
    </style>
</head>

<body>
    <div class="page-wrapper">
        <div class="content-area">
            <div class="sidebar-menu border-end bg-white">
                <div class="p-3 text-center">
                    <img src="<?php echo $path_prefix; ?>image/logo_nhom.png" alt="logo"
                        style="width:150px;height:150px;object-fit:contain;">
                </div>
                <ul class="nav flex-column p-3">
                    <?php foreach($menu_items as $file => $info): ?>
                    <?php if(isset($user_role) && in_array($user_role, $info[3] ?? [])): ?>
                    <li class="nav-item">
                        <a class="nav-link <?php echo is_active($file,$current_page,$menu_items)?'active':''; ?>"
                            href="<?php echo get_menu_link_href($file,$path_prefix,$menu_items); ?>">
                            <i class="<?php echo htmlspecialchars($info[1]); ?> me-2"></i>
                            <?php echo htmlspecialchars($info[0]); ?>
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="right-content-wrapper">
                <div class="main-content-area">
                    <header class="main-header p-3 border-bottom bg-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <div style="flex-grow:1;max-width:600px;margin-left:20px;">
                                <form class="d-flex" action="<?php echo $path_prefix; ?>timkiem.php" method="GET">
                                    <div class="input-group">
                                        <span class="input-group-text border-0 bg-light"><i
                                                class="fas fa-search"></i></span>
                                        <input type="text" class="form-control border-0 bg-light"
                                            placeholder="Tìm kiếm..." name="query">
                                    </div>
                                </form>
                            </div>
                            <div class="d-flex align-items-center">
                                <span class="me-3">Welcome,
                                    <?php echo htmlspecialchars($user_name ?? 'Guest'); ?>!</span>
                                <i class="fas fa-user"></i>
                                <a href="<?php echo $path_prefix; ?>logout.php" class="p-3">
                                    <input type="button" value="Đăng xuất" class="btn btn-danger btn-sm">
                                </a>
                            </div>
                        </div>
                    </header>

                    <main class="content-scroll">
                        <div class="container-fluid mt-4">
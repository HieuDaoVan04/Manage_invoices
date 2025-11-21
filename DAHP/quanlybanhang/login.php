<?php
session_start();
include 'database/connection.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $sql = "
            SELECT tk.MaNV, tk.MatKhauHash, tk.TrangThai,
                   nv.TenNV, nv.ChucVu
            FROM taikhoan tk
            JOIN nhanvien nv ON tk.MaNV = nv.MaNV
            WHERE tk.TenDangNhap = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();

            if ($user['TrangThai'] === 'Active' && password_verify($password, $user['MatKhauHash'])) {
                // Lưu session
                $_SESSION['MaNV']   = $user['MaNV'];
                $_SESSION['TenNV']  = $user['TenNV'];
                $_SESSION['ChucVu'] = $user['ChucVu'];
                $_SESSION['username'] = $username;

                // Cập nhật LastLogin
                $stmt2 = $conn->prepare("UPDATE taikhoan SET LastLogin = NOW() WHERE MaNV = ?");
                $stmt2->bind_param('s', $user['MaNV']);
                $stmt2->execute();
                $stmt2->close();

                // 🔥 Ghi vào lichsuhoatdong
                $detail = "Tài khoản {$user['TenNV']} đã đăng nhập thành công.";
                $stmt_log = $conn->prepare("
                    INSERT INTO lichsuhoatdong (MaNV, LoaiHanhDong, ChiTiet, MucDo)
                    VALUES (?, 'Đăng nhập', ?, 'Success')
                ");
                if ($stmt_log) {
                    $stmt_log->bind_param("ss", $user['MaNV'], $detail);
                    $stmt_log->execute();
                    $stmt_log->close();
                } else {
                    error_log("Lỗi prepare login: " . $conn->error);
                }

                header('Location: index.php');
                exit;
            } else {
                $error = 'Sai mật khẩu hoặc tài khoản không hoạt động.';
            }
        } else {
            $error = 'Tên đăng nhập không tồn tại.';
        }
        $stmt->close();
    } else {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <title>Đăng nhập hệ thống</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container mt-5" style="max-width: 400px;">
        <div class="card shadow">
            <div class="card-body">
                <h4 class="card-title mb-4 text-center">Đăng nhập hệ thống</h4>
                <?php if($error): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Tên đăng nhập</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100">Đăng nhập</button>
                </form>
            </div>
        </div>
    </div>
</body>

</html>
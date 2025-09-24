<?php
session_start();
require_once 'D:\xampp\htdocs\tuyendungvieclam\backend\connect.php';
require_once 'D:\xampp\htdocs\tuyendungvieclam\backend\auth.php';
require_role(['admin']);


// Lấy thông tin admin
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->prepare("SELECT ho_ten FROM nguoi_dung WHERE id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_result = $admin_query->get_result();
$admin_info = $admin_result->fetch_assoc();
$admin_name = htmlspecialchars($admin_info['ho_ten'] ?? 'Admin');

// Hàm xử lý cài đặt
function get_setting($conn, $key, $default = '') {
    $stmt = $conn->prepare("SELECT setting_value FROM system_settings WHERE setting_key = ?");
    $stmt->bind_param("s", $key);
    $stmt->execute();
    $result = $stmt->get_result();
    return $result->num_rows ? htmlspecialchars($result->fetch_assoc()['setting_value']) : $default;
}

function update_setting($conn, $key, $value) {
    $stmt = $conn->prepare("INSERT INTO system_settings (setting_key, setting_value) 
                           VALUES (?, ?) 
                           ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->bind_param("sss", $key, $value, $value);
    return $stmt->execute();
}

// Xử lý form
$success = false;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify CSRF
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('CSRF token validation failed');
    }

    // Validate inputs
    $system_email = filter_input(INPUT_POST, 'system_email', FILTER_VALIDATE_EMAIL);
    $smtp_host = preg_replace('/[^a-zA-Z0-9.-]/', '', $_POST['smtp_host'] ?? '');
    $system_name = htmlspecialchars(strip_tags($_POST['system_name'] ?? ''));
    $items_per_page = filter_input(INPUT_POST, 'items_per_page', FILTER_VALIDATE_INT, [
        'options' => ['default' => 10, 'min_range' => 5, 'max_range' => 50]
    ]);
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;

    if (!$system_email) {
        $errors[] = "Email hệ thống không hợp lệ";
    }

    if (empty($errors)) {
        try {
            $conn->begin_transaction();

            update_setting($conn, 'system_email', $system_email);
            update_setting($conn, 'smtp_host', $smtp_host);
            update_setting($conn, 'system_name', $system_name);
            update_setting($conn, 'items_per_page', $items_per_page);
            update_setting($conn, 'maintenance_mode', $maintenance_mode);

            $conn->commit();
            $success = true;
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Lỗi database: " . $e->getMessage();
        }
    }
}

// Lấy giá trị hiện tại
$current_settings = [
    'system_email' => get_setting($conn, 'system_email', 'no-reply@itjobs.com'),
    'smtp_host' => get_setting($conn, 'smtp_host', 'smtp.example.com'),
    'system_name' => get_setting($conn, 'system_name', 'IT Jobs'),
    'items_per_page' => get_setting($conn, 'items_per_page', 10),
    'maintenance_mode' => get_setting($conn, 'maintenance_mode', 0)
];
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cài đặt hệ thống</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --secondary: #3f37c9;
            --dark: #212529;
            --light: #f8f9fa;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
        }

        .sidebar {
            min-height: 100vh;
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            width: 250px;
            transition: all 0.3s;
        }

        .sidebar-header {
            padding: 20px;
            background-color: rgba(0, 0, 0, 0.1);
        }

        .sidebar-menu {
            padding: 0;
            list-style: none;
        }

        .sidebar-menu li {
            padding: 10px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: all 0.3s;
        }

        .sidebar-menu li:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sidebar-menu li a {
            color: white;
            text-decoration: none;
            display: block;
        }

        .sidebar-menu li i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }

        .sidebar-menu li.active {
            background-color: rgba(255, 255, 255, 0.2);
        }

        .main-content {
            flex: 1;
            padding: 20px;
        }

        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }

        .card:hover {
            box-shadow: 0 4px 25px rgba(0, 0, 0, 0.1);
        }

        .table-responsive {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 15px;
        }

        .table tbody tr {
            transition: all 0.2s ease;
        }

        .table tbody tr:hover {
            background-color: rgba(67, 97, 238, 0.05);
        }

        .table tbody td {
            vertical-align: middle;
            padding: 12px 15px;
            border-bottom: 1px solid #e9ecef;
        }

        .badge-status {
            font-size: 0.8rem;
            padding: 0.35em 0.65em;
            min-width: 100px;
            display: inline-block;
            text-align: center;
            border-radius: 50px;
            font-weight: 500;
        }

        .btn-action {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            border: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.15);
        }

        .btn-action i {
            font-size: 0.9rem;
        }

        .btn-approve {
            background-color: var(--success);
            color: white;
        }

        .btn-reject {
            background-color: var(--danger);
            color: white;
        }

        .btn-edit {
            background-color: var(--primary);
            color: white;
        }

        .btn-view {
            background-color: var(--info);
            color: white;
        }

        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }

        .toast {
            border: none;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            overflow: hidden;
        }

        .toast-success {
            background-color: var(--success);
        }

        .toast-error {
            background-color: var(--danger);
        }

        .search-box {
            position: relative;
        }

        .search-box .form-control {
            padding-left: 40px;
            border-radius: 50px;
            border: 1px solid #e9ecef;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        @media (max-width: 768px) {
            .table-responsive {
                border-radius: 0;
            }

            .table thead {
                display: none;
            }

            .table tbody tr {
                display: block;
                margin-bottom: 15px;
                border-radius: 8px;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            }

            .table tbody td {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 10px 15px;
                border-bottom: 1px solid #f1f1f1;
            }

            .table tbody td:before {
                content: attr(data-label);
                font-weight: 600;
                margin-right: 15px;
                color: var(--primary);
            }

            .btn-group {
                justify-content: flex-end;
            }
        }
    </style>
</head>
<body>
    <div class="d-flex">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header text-center">
                <h4><i class="fas fa-laptop-code me-2"></i> IT Jobs Admin</h4>
                <p class="mb-0 small">Quản lý tuyển dụng IT</p>
            </div>

                 <ul class="sidebar-menu">
                <li class="active">
                    <a href="dashboard.php"><i class="fas fa-chart-bar"></i> Thống kê</a>
                </li>
                <li>
                    <a href="job.php"><i class="fas fa-briefcase"></i> Quản lý việc làm</a>
                </li>
                <li>
                    <a href="companies.php"><i class="fas fa-building"></i> Quản lý Công ty</a>
                </li>
                <li>
                    <a href="users.php"><i class="fas fa-users"></i> Quản lý người dùng</a>
                </li>
                <li>
                    <a href="applications.php"><i class="fas fa-file-alt"></i> Đơn ứng tuyển</a>
                </li>
                <li>
                    <a href="setting.php"><i class="fas fa-cog"></i> Cài đặt</a>
                </li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="fas fa-cog me-2"></i> Cài đặt hệ thống
                </h2>
                <div>
                    <span class="me-3">Xin chào, <strong><?= $admin_name ?></strong></span>
                    <a href="/tuyendungvieclam/backend/logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </a>
                </div>
            </div>

            <!-- Form cài đặt -->
            <div class="card">
                <div class="card-body">
                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i> Cập nhật cài đặt thành công!
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle me-2"></i> 
                        <?php foreach ($errors as $error): ?>
                            <div><?= $error ?></div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <h5><i class="fas fa-envelope me-2"></i> Cài đặt Email</h5>
                                <div class="mb-3">
                                    <label class="form-label">Email hệ thống</label>
                                    <input type="email" class="form-control" name="system_email" 
                                        value="<?= $current_settings['system_email'] ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">SMTP Host</label>
                                    <input type="text" class="form-control" name="smtp_host" 
                                        value="<?= $current_settings['smtp_host'] ?>">
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <h5><i class="fas fa-globe me-2"></i> Cài đặt chung</h5>
                                <div class="mb-3">
                                    <label class="form-label">Tên hệ thống</label>
                                    <input type="text" class="form-control" name="system_name" 
                                        value="<?= $current_settings['system_name'] ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Số bài viết/trang</label>
                                    <input type="number" class="form-control" name="items_per_page" 
                                        value="<?= $current_settings['items_per_page'] ?>" min="5" max="50">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-12">
                                <h5><i class="fas fa-shield-alt me-2"></i> Bảo mật</h5>
                                <div class="form-check form-switch mb-3">
                                    <input class="form-check-input" type="checkbox" id="maintenance_mode" 
                                        name="maintenance_mode" <?= $current_settings['maintenance_mode'] ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="maintenance_mode">Chế độ bảo trì</label>
                                </div>
                            </div>
                        </div>

                        <div class="text-end mt-4">
                            <button type="submit" name="update_settings" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i> Lưu cài đặt
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Tự động ẩn thông báo sau 5s
        setTimeout(() => {
            document.querySelectorAll('.alert').forEach(alert => {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>
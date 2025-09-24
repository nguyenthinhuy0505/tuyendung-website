<?php
session_start();
require_once 'D:\xampp\htdocs\tuyendungvieclam\backend\connect.php';
require_once 'D:\xampp\htdocs\tuyendungvieclam\backend\auth.php';
require_role(['admin']);

// Get admin info
$admin_id = $_SESSION['user_id'];
$admin_query = $conn->prepare("SELECT ho_ten FROM nguoi_dung WHERE id = ?");
$admin_query->bind_param("i", $admin_id);
$admin_query->execute();
$admin_result = $admin_query->get_result();
$admin_info = $admin_result->fetch_assoc();
$admin_name = htmlspecialchars($admin_info['ho_ten'] ?? 'Admin');

// Xử lý tìm kiếm và lọc
$search_condition = "";
$status_condition = "";
    
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
    $search = $conn->real_escape_string(trim($_GET['search']));
    $search_condition = "WHERE (hs.ho_ten LIKE '%$search%' OR vl.tieu_de LIKE '%$search%' OR ct.ten_cong_ty LIKE '%$search%')";
}

if (isset($_GET['status']) && !empty(trim($_GET['status']))) {
    $status = $conn->real_escape_string(trim($_GET['status']));
    $connector = (empty($search_condition)) ? "WHERE" : "AND";
    $status_condition = " $connector ut.trang_thai = '$status'";
}

// Truy vấn dữ liệu đơn ứng tuyển
$applications_query = "SELECT 
    ut.id,
    ut.ho_so_id,
    ut.viec_lam_id,
    ut.link_CV,
    ut.trang_thai,
    ut.ngay_ung_tuyen,
    ut.thu_gioi_thieu,
    hs.ho_ten,
    hs.email,
    hs.anh_dai_dien,
    vl.tieu_de,
    vl.vi_tri,
    ct.ten_cong_ty,
    ct.logo_url
FROM 
    ung_tuyen ut
LEFT JOIN 
    ho_so hs ON ut.ho_so_id = hs.id
LEFT JOIN 
    viec_lam vl ON ut.viec_lam_id = vl.id
LEFT JOIN 
    cong_ty ct ON vl.cong_ty_id = ct.id
$search_condition $status_condition
ORDER BY ut.ngay_ung_tuyen DESC";

$applications_result = $conn->query($applications_query);

if (!$applications_result) {
    die("Lỗi truy vấn: " . $conn->error);
}

$application_statuses = [
    'đã ứng tuyển' => ['text' => 'Đã ứng tuyển', 'class' => 'bg-warning text-white'],
    'phỏng vấn' => ['text' => 'Phỏng vấn', 'class' => 'bg-success text-white'],
    'bị loại' => ['text' => 'Bị loại', 'class' => 'bg-danger text-white']
];
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn ứng tuyển - Hệ thống tuyển dụng IT</title>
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

        .card-stat {
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
        }

        .card-stat:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.1);
        }

        .card-stat .card-icon {
            font-size: 2rem;
            opacity: 0.7;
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

        .btn-lock {
            background-color: var(--warning);
            color: white;
        }

        .btn-unlock {
            background-color: var(--info);
            color: white;
        }

        .btn-edit {
            background-color: var(--primary);
            color: white;
        }

        .btn-delete {
            background-color: var(--danger);
            color: white;
        }

        .btn-reject {
            background-color: var(--danger);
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

        .company-logo {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 5px;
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
                <li>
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
                <li class="active">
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
                    <i class="fas fa-file-alt me-2"></i> Quản lý đơn ứng tuyển
                </h2>
                <div>
                    <span class="me-3">Xin chào, <strong><?= $admin_name ?></strong></span>
                    <a href="/tuyendungvieclam/backend/logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </a>
                </div>
            </div>

            <!-- Phần tìm kiếm và lọc -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body py-3">
                            <form method="GET" class="row g-3 align-items-center">
                                <div class="col-md-6">
                                    <div class="search-box">
                                        <i class="fas fa-search"></i>
                                        <input type="text" name="search" class="form-control"
                                            placeholder="Tìm theo tên, vị trí hoặc công ty..."
                                            value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <select name="status" class="form-select">
                                        <option value="">Tất cả trạng thái</option>
                                        <option value="đã ứng tuyển" <?=(isset($_GET['status']) && $_GET['status']=='đã ứng tuyển' ) ? 'selected' : '' ?>>Đã ứng tuyển</option>
                                        <option value="phỏng vấn" <?=(isset($_GET['status']) && $_GET['status']=='phỏng vấn' ) ? 'selected' : '' ?>>Phỏng vấn</option>
                                        <option value="bị loại" <?=(isset($_GET['status']) && $_GET['status']=='bị loại' ) ? 'selected' : '' ?>>Bị loại</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-filter me-2"></i>Lọc
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bảng danh sách ứng tuyển -->
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Ứng viên</th>
                                            <th>Vị trí</th>
                                            <th>Ngày ứng tuyển</th>
                                            <th>CV</th>
                                            <th>Trạng thái</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if ($applications_result && $applications_result->num_rows > 0): ?>
                                        <?php while ($app = $applications_result->fetch_assoc()): 
                                            $status_info = $application_statuses[$app['trang_thai']] ?? ['text' => $app['trang_thai'], 'class' => 'bg-secondary'];
                                        ?>
                                        <tr>
                                            <td>
                                                <?= $app['id'] ?>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    
                                                    <div>
                                                        <strong><?= htmlspecialchars($app['ho_ten']) ?></strong>
                                                        <div class="small text-muted">
                                                            <?= htmlspecialchars($app['email']) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars($app['vi_tri']) ?>
                                                <div class="small text-muted">
                                                    <?= htmlspecialchars($app['tieu_de']) ?>
                                                </div>
                                            </td>
                                            <td>
                                                <?= date('d/m/Y H:i', strtotime($app['ngay_ung_tuyen'])) ?>
                                            </td>
                                            <td>
                                                <?php if ($app['link_CV']): ?>
                                                <a href="<?= htmlspecialchars($app['link_CV']) ?>"
                                                    target="_blank" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-file-pdf"></i> Xem CV
                                                </a>
                                                <?php else: ?>
                                                <span class="text-muted">Không có CV</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge <?= $status_info['class'] ?>">
                                                    <?= $status_info['text'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                        <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">Không tìm thấy đơn ứng tuyển nào</td>
                                        </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
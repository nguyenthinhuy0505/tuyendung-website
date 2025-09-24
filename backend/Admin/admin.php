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

// Determine active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';

// Get statistics for dashboard
// Trong phần get statistics for dashboard
if ($active_tab === 'dashboard') {
    $stats = [
        'total_jobs' => 0,
        'total_companies' => 0,
        'total_candidates' => 0,
        'total_applications' => 0,
        'total_users' => 0,
        'today_applications' => 0
    ];
    
    // Thêm truy vấn thống kê ứng tuyển hôm nay
    $stats_query = "SELECT 
        (SELECT COUNT(*) FROM viec_lam) as total_jobs,
        (SELECT COUNT(*) FROM cong_ty) as total_companies,
        (SELECT COUNT(*) FROM nguoi_dung WHERE loai = 'ung_vien') as total_candidates,
        (SELECT COUNT(*) FROM ung_tuyen) as total_applications,
        (SELECT COUNT(*) FROM nguoi_dung) as total_users,
        (SELECT COUNT(*) FROM ung_tuyen WHERE DATE(ngay_ung_tuyen) = CURDATE()) as today_applications";
    $stats_result = $conn->query($stats_query);
    if ($stats_result && $stats_row = $stats_result->fetch_assoc()) {
        $stats = $stats_row;
    }

    // Lấy dữ liệu cho biểu đồ ứng tuyển theo tháng
    $monthly_applications = [];
    $monthly_query = "SELECT 
        DATE_FORMAT(ngay_ung_tuyen, '%Y-%m') as month, 
        COUNT(*) as count 
        FROM ung_tuyen 
        WHERE ngay_ung_tuyen >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(ngay_ung_tuyen, '%Y-%m')
        ORDER BY month";
    $monthly_result = $conn->query($monthly_query);
    while ($row = $monthly_result->fetch_assoc()) {
        $monthly_applications[$row['month']] = $row['count'];
    }

    // Lấy dữ liệu top công ty
    $top_companies = [];
    $companies_query = "SELECT 
        ct.ten_cong_ty, 
        COUNT(ut.id) as application_count
        FROM ung_tuyen ut
        JOIN viec_lam vl ON ut.viec_lam_id = vl.id
        JOIN cong_ty ct ON vl.cong_ty_id = ct.id
        GROUP BY ct.id
        ORDER BY application_count DESC
        LIMIT 5";
    $companies_result = $conn->query($companies_query);
    while ($row = $companies_result->fetch_assoc()) {
        $top_companies[] = $row;
    }

    // Lấy dữ liệu phân loại việc làm
    $job_types = [];
    $types_query = "SELECT 
        loai_viec_lam, 
        COUNT(*) as count 
        FROM viec_lam 
        GROUP BY loai_viec_lam";
    $types_result = $conn->query($types_query);
    while ($row = $types_result->fetch_assoc()) {
        $job_types[$row['loai_viec_lam']] = $row['count'];
    }

    // Lấy dữ liệu phân loại ứng viên
    $candidate_types = [];
    $candidates_query = "SELECT 
        CASE 
            WHEN kinh_nghiem < 1 THEN 'Dưới 1 năm'
            WHEN kinh_nghiem BETWEEN 1 AND 3 THEN '1-3 năm'
            WHEN kinh_nghiem BETWEEN 3 AND 5 THEN '3-5 năm'
            ELSE 'Trên 5 năm'
        END as experience_level,
        COUNT(*) as count
        FROM ho_so
        GROUP BY experience_level";
    $candidates_result = $conn->query($candidates_query);
    while ($row = $candidates_result->fetch_assoc()) {
        $candidate_types[$row['experience_level']] = $row['count'];
    }
}

// Handle AJAX actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = $_POST['ajax_action'] ?? '';
    $response = ['success' => false, 'message' => ''];

    if ($id > 0) {
        try {
            switch ($action) {
                // User actions
                case 'approve_user':
                    $stmt = $conn->prepare("UPDATE nguoi_dung SET trang_thai = 'đang hoạt động' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = [
                        'success' => true,
                        'message' => 'Đã duyệt người dùng thành công',
                        'new_status' => 'đang hoạt động'
                    ];
                    break;
                    
                case 'lock_user':
                    $stmt = $conn->prepare("UPDATE nguoi_dung SET trang_thai = 'bị khóa' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = [
                        'success' => true,
                        'message' => 'Đã khóa người dùng thành công',
                        'new_status' => 'bị khóa'
                    ];
                    break;
                    
                case 'unlock_user':
                    $stmt = $conn->prepare("UPDATE nguoi_dung SET trang_thai = 'đang hoạt động' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = [
                        'success' => true,
                        'message' => 'Đã mở khóa người dùng thành công',
                        'new_status' => 'đang hoạt động'
                    ];
                    break;
                    
                // Company actions    
                case 'approve_company':
                    $stmt = $conn->prepare("UPDATE cong_ty SET trang_thai = 'hoạt động ' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = [
                        'success' => true,
                        'message' => 'Đã duyệt công ty thành công',
                        'new_status' => 'hoạt động'
                    ];
                    break;
                    
                case 'reject_company':
                    $stmt = $conn->prepare("UPDATE cong_ty SET trang_thai = 'từ chối' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = [
                        'success' => true,
                        'message' => 'Đã từ chối công ty thành công',
                        'new_status' => 'từ chối'
                    ];
                    break;
                    
                // Job actions
                case 'approve_job':
                    $stmt = $conn->prepare("UPDATE viec_lam SET trang_thai = 'đã duyệt' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = [
                        'success' => true,
                        'message' => 'Đã duyệt việc làm thành công',
                        'new_status' => 'đã duyệt'
                    ];
                    break;
                    
                case 'reject_job':
                    $stmt = $conn->prepare("UPDATE viec_lam SET trang_thai = 'từ chối' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = [
                        'success' => true,
                        'message' => 'Đã từ chối việc làm thành công',
                        'new_status' => 'từ chối'
                    ];
                    break;
                    
                default:
                    $response['message'] = 'Hành động không hợp lệ';
            }
        } catch (Exception $e) {
            $response['message'] = 'Lỗi: ' . $e->getMessage();
        }
    }
    
    echo json_encode($response);
    exit();
}

// Get data for current tab
switch ($active_tab) {
    case 'users':
        $search_condition = "";
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = $conn->real_escape_string($_GET['search']);
            $search_condition = "WHERE ho_ten LIKE '%$search%' OR email LIKE '%$search%'";
        }

        $users_query = "SELECT id, ho_ten, email, loai, trang_thai, ngay_tao FROM nguoi_dung $search_condition ORDER BY ngay_tao DESC";
        $users_result = $conn->query($users_query);

        $user_types = [
            'admin' => 'Quản trị viên',
            'nha_tuyen_dung' => 'Nhà tuyển dụng',
            'ung_vien' => 'Ứng viên'
        ];

        $user_statuses = [
            'chờ duyệt' => ['text' => 'Chờ duyệt', 'class' => 'bg-warning text-white'],
            'đang hoạt động' => ['text' => 'Đang hoạt động', 'class' => 'bg-success text-white'],
            'bị khóa' => ['text' => 'Đã khóa', 'class' => 'bg-danger text-white']
        ];
        break;
        
    case 'companies':
        $search_condition = "";
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = $conn->real_escape_string($_GET['search']);
            $search_condition = "WHERE ten_cong_ty LIKE '%$search%' OR dia_chi LIKE '%$search%'";
        }

        $companies_query = "SELECT id, nguoi_dung_id, ten_cong_ty, dia_chi, website, mo_ta, logo_url, trang_thai 
                           FROM cong_ty $search_condition ORDER BY id DESC";
        $companies_result = $conn->query($companies_query);

        $company_statuses = [
            'chờ duyệt' => ['text' => 'Chờ duyệt', 'class' => 'bg-warning text-white'],
            'đã duyệt' => ['text' => 'Đã duyệt', 'class' => 'bg-success text-white'],
            'từ chối' => ['text' => 'Từ chối', 'class' => 'bg-danger text-white']
        ];
        break;
        
    case 'jobs':
        $search_condition = "";
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $search = $conn->real_escape_string($_GET['search']);
            $search_condition = "WHERE tieu_de LIKE '%$search%' OR vi_tri LIKE '%$search%' OR cong_ty_id LIKE '%$search%'";
        }

        $jobs_query = "SELECT id, cong_ty_id, tieu_de, vi_tri, mo_ta, dia_diem, muc_luong, kinh_nghiem, 
                               loai_viec_lam, han_nop, ngay_dang, trang_thai, yeu_cau, quyen_loi 
                        FROM viec_lam $search_condition ORDER BY ngay_dang DESC";
        $jobs_result = $conn->query($jobs_query);

        $job_types = [
            'toàn thời gian' => 'Toàn thời gian',
            'bán thời gian' => 'Bán thời gian',
            'thực tập' => 'Thực tập',
            'freelance' => 'Freelance'
        ];

        $job_statuses = [
            'chờ duyệt' => ['text' => 'Chờ duyệt', 'class' => 'bg-warning text-white'],
            'đã duyệt' => ['text' => 'Đã duyệt', 'class' => 'bg-success text-white'],
            'từ chối' => ['text' => 'Từ chối', 'class' => 'bg-danger text-white']
        ];
        break;
        
case 'applications':
    $search_condition = "";
    $status_condition = "";
    
    // Xử lý tìm kiếm
    if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
        $search = $conn->real_escape_string(trim($_GET['search']));
        $search_condition = "WHERE (hs.ho_ten LIKE '%$search%' OR vl.tieu_de LIKE '%$search%' OR ct.ten_cong_ty LIKE '%$search%')";
    }
    
    // Xử lý lọc trạng thái
    if (isset($_GET['status']) && !empty(trim($_GET['status']))) {
        $status = $conn->real_escape_string(trim($_GET['status']));
        $connector = (empty($search_condition)) ? "WHERE" : "AND";
        $status_condition = " $connector ut.trang_thai = '$status'";
    }
    
    // Câu truy vấn đầy đủ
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
    
    // Kiểm tra lỗi truy vấn
    if (!$applications_result) {
        die("Lỗi truy vấn: " . $conn->error);
    }
    
    $application_statuses = [
        'đã ứng tuyển' => ['text' => 'Đã ứng tuyển', 'class' => 'bg-warning text-white'],
        'phỏng vấn' => ['text' => 'Phỏng vấn', 'class' => 'bg-success text-white'],
        'bị loại' => ['text' => 'Bị loại', 'class' => 'bg-danger text-white']
    ];
    break;
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Hệ thống tuyển dụng IT</title>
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
                    <?php 
                    switch ($active_tab) {
                        case 'jobs': echo '<i class="fas fa-briefcase me-2"></i> Quản lý việc làm'; break;
                        case 'users': echo '<i class="fas fa-users me-2"></i> Quản lý người dùng'; break;
                        case 'companies': echo '<i class="fas fa-building me-2"></i> Quản lý công ty'; break;
                        case 'applications': echo '<i class="fas fa-file-alt me-2"></i> Quản lý đơn ứng tuyển'; break;
                        default: echo '<i class="fas fa-tachometer-alt me-2"></i> Dashboard';
                    }
                    ?>
                </h2>
                <div>
                    <span class="me-3">Xin chào, <strong>
                            <?= $admin_name ?>
                        </strong></span>
                    <a href="/tuyendungvieclam/backend/logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </a>
                </div>
            </div>

            <?php if ($active_tab === 'dashboard'): ?>
            <!-- Dashboard Content -->
           <div class="row mb-4">
    <div class="col-md-3">
        <div class="card card-stat">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-muted">Người dùng</h6>
                        <h3><?= number_format($stats['total_users']) ?></h3>
                        <small class="text-muted"><?= date('d/m/Y') ?></small>
                    </div>
                    <div class="card-icon text-primary">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card card-stat">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-muted">Việc làm</h6>
                        <h3><?= number_format($stats['total_jobs']) ?></h3>
                        <small class="text-muted">Tháng <?= date('m/Y') ?></small>
                    </div>
                    <div class="card-icon text-success">
                        <i class="fas fa-briefcase"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card card-stat">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-muted">Công ty</h6>
                        <h3><?= number_format($stats['total_companies']) ?></h3>
                        <small class="text-muted">Năm <?= date('Y') ?></small>
                    </div>
                    <div class="card-icon text-info">
                        <i class="fas fa-building"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card card-stat">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <h6 class="text-muted">Đơn ứng tuyển</h6>
                        <h3><?= number_format($stats['total_applications']) ?></h3>
                        <small class="text-muted">Hôm nay: <?= $stats['today_applications'] ?? 0 ?></small>
                    </div>
                    <div class="card-icon text-warning">
                        <i class="fas fa-file-alt"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fas fa-chart-line me-2"></i> Thống kê ứng tuyển theo thời gian</h5>
                <div class="btn-group">
                    <button class="btn btn-sm btn-outline-secondary active time-filter" data-period="day">Ngày</button>
                    <button class="btn btn-sm btn-outline-secondary time-filter" data-period="month">Tháng</button>
                    <button class="btn btn-sm btn-outline-secondary time-filter" data-period="year">Năm</button>
                </div>
            </div>
            <div class="card-body">
                <canvas id="timeChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-building me-2"></i> Top 5 công ty nhiều ứng tuyển</h5>
            </div>
            <div class="card-body">
                <canvas id="topCompaniesChart" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i> Phân loại việc làm</h5>
            </div>
            <div class="card-body">
                <canvas id="jobTypeChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fas fa-users me-2"></i> Phân loại ứng viên</h5>
            </div>
            <div class="card-body">
                <canvas id="candidateChart" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

            <?php elseif ($active_tab === 'users'): ?>
            <!-- User Management -->
            <div class="container-fluid py-4">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body py-3">
                                <form method="GET" class="row g-3 align-items-center">
                                    <input type="hidden" name="tab" value="users">
                                    <div class="col-md-8">
                                        <div class="search-box">
                                            <i class="fas fa-search"></i>
                                            <input type="text" name="search" class="form-control"
                                                placeholder="Tìm theo tên hoặc email..."
                                                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary w-100 rounded-pill">
                                            <i class="fas fa-search me-2"></i>Tìm kiếm
                                        </button>
                                    </div>
                                    <div class="col-md-2">
                                        <a href="?tab=users" class="btn btn-outline-secondary w-100 rounded-pill">
                                            <i class="fas fa-sync-alt me-2"></i>Làm mới
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- User Table -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Họ tên</th>
                                                <th>Email</th>
                                                <th>Loại</th>
                                                <th>Ngày tạo</th>
                                                <th>Trạng thái</th>
                                                <th>Thao tác</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($users_result && $users_result->num_rows > 0): ?>
                                            <?php while ($user = $users_result->fetch_assoc()): 
                                                        $status_info = $user_statuses[$user['trang_thai'] ?? ['text' => $user['trang_thai'], 'class' => 'bg-secondary text-white']];
                                                    ?>
                                            <tr>
                                                <td data-label="ID">#
                                                    <?= $user['id'] ?>
                                                </td>
                                                <td data-label="Họ tên">
                                                    <?= htmlspecialchars($user['ho_ten']) ?>
                                                </td>
                                                <td data-label="Email">
                                                    <?= htmlspecialchars($user['email']) ?>
                                                </td>
                                                <td data-label="Loại">
                                                    <span class="badge bg-primary rounded-pill">
                                                        <?= $user_types[$user['loai']] ?? $user['loai'] ?>
                                                    </span>
                                                </td>
                                                <td data-label="Ngày tạo">
                                                    <?= $user['ngay_tao'] ? date('d/m/Y H:i', strtotime($user['ngay_tao'])) : 'N/A' ?>
                                                </td>
                                                <td data-label="Trạng thái">
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge-status <?= $status_info['class'] ?> me-2">
                                                            <?= $status_info['text'] ?>
                                                        </span>
                                                        <?php if ($user['trang_thai'] === 'chờ duyệt'): ?>
                                                        <button class="btn-action btn-approve approve-user-btn"
                                                            data-user-id="<?= $user['id'] ?>" title="Duyệt">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <?php elseif ($user['trang_thai'] === 'đang hoạt động'): ?>
                                                        <button class="btn-action btn-lock lock-user-btn"
                                                            data-user-id="<?= $user['id'] ?>" title="Khóa">
                                                            <i class="fas fa-lock"></i>
                                                        </button>
                                                        <?php elseif ($user['trang_thai'] === 'bị khóa'): ?>
                                                        <button class="btn-action btn-unlock unlock-user-btn"
                                                            data-user-id="<?= $user['id'] ?>" title="Mở khóa">
                                                            <i class="fas fa-unlock"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td data-label="Thao tác">
                                                    <div class="d-flex btn-group">
                                                        <button class="btn-action btn-edit edit-user-btn me-2"
                                                            data-user-id="<?= $user['id'] ?>" title="Cập nhật">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                            <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-4">Không tìm thấy người dùng nào
                                                </td>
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
            <?php elseif ($active_tab === 'jobs'): ?>
            <!-- Job Management -->
            <div class="container-fluid py-4">
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body py-3">
                                <form method="GET" class="row g-3 align-items-center">
                                    <input type="hidden" name="tab" value="jobs">
                                    <div class="col-md-8">
                                        <div class="search-box">
                                            <i class="fas fa-search"></i>
                                            <input type="text" name="search" class="form-control"
                                                placeholder="Tìm theo tiêu đề, vị trí hoặc công ty..."
                                                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary w-100 rounded-pill">
                                            <i class="fas fa-search me-2"></i>Tìm kiếm
                                        </button>
                                    </div>
                                    <div class="col-md-2">
                                        <a href="?tab=jobs" class="btn btn-outline-secondary w-100 rounded-pill">
                                            <i class="fas fa-sync-alt me-2"></i>Làm mới
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Job Table -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Tiêu đề</th>
                                                <th>Vị trí</th>
                                                <th>Địa điểm</th>
                                                <th>Mức lương</th>
                                                <th>Loại</th>
                                                <th>Ngày đăng</th>
                                                <th>Hạn nộp</th>
                                                <th>Trạng thái</th>
                                                <th>Thao tác</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($jobs_result && $jobs_result->num_rows > 0): ?>
                                            <?php while ($job = $jobs_result->fetch_assoc()): 
                                                        $status_info = $job_statuses[$job['trang_thai']] ?? ['text' => $job['trang_thai'], 'class' => 'bg-secondary text-white'];
                                                    ?>
                                            <tr>
                                                <td data-label="ID">
                                                    <?= $job['id'] ?>
                                                </td>
                                                <td data-label="Tiêu đề">
                                                    <?= htmlspecialchars($job['tieu_de']) ?>
                                                </td>
                                                <td data-label="Vị trí">
                                                    <?= htmlspecialchars($job['vi_tri']) ?>
                                                </td>
                                                <td data-label="Địa điểm">
                                                    <?= htmlspecialchars($job['dia_diem']) ?>
                                                </td>
                                                <td data-label="Mức lương">
                                                    <?= htmlspecialchars($job['muc_luong']) ?>
                                                </td>
                                                <td data-label="Loại">
                                                    <span class="badge bg-primary rounded-pill">
                                                        <?= $job_types[$job['loai_viec_lam']] ?? $job['loai_viec_lam'] ?>
                                                    </span>
                                                </td>
                                                <td data-label="Ngày đăng">
                                                    <?= $job['ngay_dang'] ? date('d/m/Y', strtotime($job['ngay_dang'])) : 'N/A' ?>
                                                </td>
                                                <td data-label="Hạn nộp">
                                                    <?= $job['han_nop'] ? date('d/m/Y', strtotime($job['han_nop'])) : 'N/A' ?>
                                                </td>
                                                <td data-label="Trạng thái">
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge-status <?= $status_info['class'] ?> me-2">
                                                            <?= $status_info['text'] ?>
                                                        </span>
                                                        <?php if ($job['trang_thai'] === 'chờ duyệt'): ?>
                                                        <button class="btn-action btn-approve approve-job-btn"
                                                            data-job-id="<?= $job['id'] ?>" title="Duyệt">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn-action btn-reject reject-job-btn ms-1"
                                                            data-job-id="<?= $job['id'] ?>" title="Từ chối">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td data-label="Thao tác">
                                                    <div class="d-flex btn-group">
                                                        <button class="btn-action btn-view view-job-btn me-1"
                                                            data-job-id="<?= $job['id'] ?>" title="Xem chi tiết">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn-action btn-edit edit-job-btn me-1"
                                                            data-job-id="<?= $job['id'] ?>" title="Cập nhật">
                                                            <i class="fas fa-edit"></i>
                                                        </button>

                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                            <?php else: ?>
                                            <tr>
                                                <td colspan="11" class="text-center py-4">Không tìm thấy việc làm nào
                                                </td>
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
            <div class="modal fade" id="jobDetailModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Chi tiết việc làm</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="jobDetailContent">
                            <!-- Content will be loaded via AJAX -->
                            <div class="text-center my-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        </div>
                    </div>
                </div>
            </div>

            <?php elseif ($active_tab === 'companies'): ?>
            <!-- Company Management -->
            <div class="container-fluid py-4">
                
                <!-- Search Bar -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body py-3">
                                <form method="GET" class="row g-3 align-items-center">
                                    <input type="hidden" name="tab" value="companies">
                                    <div class="col-md-8">
                                        <div class="search-box">
                                            <i class="fas fa-search"></i>
                                            <input type="text" name="search" class="form-control"
                                                placeholder="Tìm theo tên công ty hoặc địa chỉ..."
                                                value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary w-100 rounded-pill">
                                            <i class="fas fa-search me-2"></i>Tìm kiếm
                                        </button>
                                    </div>
                                    <div class="col-md-2">
                                        <a href="?tab=companies" class="btn btn-outline-secondary w-100 rounded-pill">
                                            <i class="fas fa-sync-alt me-2"></i>Làm mới
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Company Table -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead>
                                            <tr>
                                                <th>ID</th>
                                                <th>Logo</th>
                                                <th>Tên công ty</th>
                                                <th>Địa chỉ</th>
                                                <th>Website</th>
                                                <th>Trạng thái</th>
                                                <th>Thao tác</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if ($companies_result && $companies_result->num_rows > 0): ?>
                                            <?php while ($company = $companies_result->fetch_assoc()): 
                                                        $status_info = $company_statuses[$company['trang_thai']] ?? ['text' => $company['trang_thai'], 'class' => 'bg-secondary text-white'];
                                                    ?>
                                            <tr>
                                                <td data-label="ID">
                                                    <?= $company['id'] ?>
                                                </td>
                                                <td data-label="Logo">
                                                    <?php if ($company['logo_url']): ?>
                                                    <img src="<?= htmlspecialchars($company['logo_url']) ?>" alt="Logo"
                                                        class="company-logo">
                                                    <?php else: ?>
                                                    <div
                                                        class="company-logo bg-light d-flex align-items-center justify-content-center">
                                                        <i class="fas fa-building text-muted"></i>
                                                    </div>
                                                    <?php endif; ?>
                                                </td>
                                                <td data-label="Tên công ty">
                                                    <?= htmlspecialchars($company['ten_cong_ty']) ?>
                                                </td>
                                                <td data-label="Địa chỉ">
                                                    <?= htmlspecialchars($company['dia_chi']) ?>
                                                </td>
                                                <td data-label="Website">
                                                    <?php if ($company['website']): ?>
                                                    <a href="<?= htmlspecialchars($company['website']) ?>"
                                                        target="_blank" class="text-primary">
                                                        <?= htmlspecialchars(parse_url($company['website'], PHP_URL_HOST)) ?>
                                                    </a>
                                                    <?php else: ?>
                                                    N/A
                                                    <?php endif; ?>
                                                </td>
                                                <td data-label="Trạng thái">
                                                    <div class="d-flex align-items-center">
                                                        <span class="badge-status <?= $status_info['class'] ?> me-2">
                                                            <?= $status_info['text'] ?>
                                                        </span>
                                                        <?php if ($company['trang_thai'] === 'chờ duyệt'): ?>
                                                        <button class="btn-action btn-approve approve-company-btn"
                                                            data-company-id="<?= $company['id'] ?>" title="Duyệt">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                        <button class="btn-action btn-reject reject-company-btn ms-1"
                                                            data-company-id="<?= $company['id'] ?>" title="Từ chối">
                                                            <i class="fas fa-times"></i>
                                                        </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                                <td data-label="Thao tác">
                                                    <div class="d-flex btn-group">
                                                        <button class="btn-action btn-view view-company-btn me-1"
                                                            data-company-id="<?= $company['id'] ?>"
                                                            title="Xem chi tiết">
                                                            <i class="fas fa-eye"></i>
                                                        </button>
                                                        <button class="btn-action btn-edit edit-company-btn me-1"
                                                            data-company-id="<?= $company['id'] ?>" title="Cập nhật">
                                                            <i class="fas fa-edit"></i>
                                                        </button>

                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endwhile; ?>
                                            <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center py-4">Không tìm thấy công ty nào</td>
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

            <!-- Company Detail Modal -->
            <div class="modal fade" id="companyDetailModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">Chi tiết công ty</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body" id="companyDetailContent">
                            <!-- Content will be loaded via AJAX -->
                            <div class="text-center my-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                        </div>
                    </div>
                </div>
            </div>

            <?php elseif ($active_tab === 'applications'): ?>
            <div class="container-fluid py-4">
    
                    <div class="row mb-4">
                        <div class="col-12">

                            <div class="card">
                                <div class="card-body py-3">
                                    <form method="GET" class="row g-3 align-items-center">
                                        <input type="hidden" name="tab" value="applications">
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
                                                <option value="đã ứng tuyển" <?=(isset($_GET['status']) &&
                                                    $_GET['status']=='đã ứng tuyển' ) ? 'selected' : '' ?>>đã ứng tuyển
                                                </option>
                                                <option value="phỏng vấn" <?=(isset($_GET['status']) &&
                                                    $_GET['status']=='phỏng vấn' ) ? 'selected' : '' ?>>phỏng vấn
                                                </option>
                                                <option value="bị loại" <?=(isset($_GET['status']) &&
                                                    $_GET['status']=='bị loại' ) ? 'selected' : '' ?>>bị loại</option>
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
                                                                <strong>
                                                                    <?= htmlspecialchars($app['ho_ten']) ?>
                                                                </strong>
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
                                                    <td colspan="7" class="text-center py-4">Không tìm thấy đơn ứng
                                                        tuyển
                                                        nào</td>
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

                <?php endif; ?>
            </div>
        </div>

        <!-- Toast Notification -->
        <div class="toast-container">
            <div class="toast align-items-center text-white" role="alert" aria-live="assertive" aria-atomic="true">
                <div class="d-flex">
                    <div class="toast-body"></div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"
                        aria-label="Close"></button>
                </div>
            </div>
        </div>
      <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// ==============================================
// CORE UTILITIES
// ==============================================

/**
 * Hiển thị thông báo toast
 * @param {string} message - Nội dung thông báo
 * @param {string} type - Loại thông báo (success/error)
 */
function showToast(message, type = 'success') {
    const toastEl = document.querySelector('.toast');
    const toastBody = document.querySelector('.toast-body');

    toastEl.classList.remove('toast-success', 'toast-error');
    toastEl.classList.add(`toast-${type}`);
    toastBody.textContent = message;

    const toast = new bootstrap.Toast(toastEl);
    toast.show();
}

/**
 * Xử lý lỗi chung
 * @param {Error} error - Đối tượng lỗi
 */
function handleError(error) {
    console.error('Error:', error);
    showToast('Có lỗi xảy ra: ' + error.message, 'error');
}

// ==============================================
// USER MANAGEMENT
// ==============================================

const UserManager = {
    /**
     * Cập nhật trạng thái người dùng
     * @param {number} userId - ID người dùng
     * @param {string} action - Hành động (approve_user/lock_user/unlock_user)
     */
    async updateStatus(userId, action) {
        try {
            const response = await fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=${action}&id=${userId}`
            });

            if (!response.ok) throw new Error('Network response was not ok');
            
            const data = await response.json();

            if (data.success) {
                showToast(data.message);
                this.updateUI(userId, action);
            } else {
                showToast(data.message || 'Có lỗi xảy ra', 'error');
            }
        } catch (error) {
            handleError(error);
        }
    },

    /**
     * Cập nhật giao diện sau khi thay đổi trạng thái
     * @param {number} userId - ID người dùng
     * @param {string} action - Hành động đã thực hiện
     */
    updateUI(userId, action) {
        const statusElement = document.querySelector(`[data-user-id="${userId}"]`).closest('td');
        if (!statusElement) return;

        const badge = statusElement.querySelector('.badge-status');
        const buttonsContainer = statusElement.querySelector('.d-flex');

        if (action === 'approve_user' || action === 'unlock_user') {
            // Cập nhật khi mở khóa hoặc duyệt
            badge.className = 'badge-status bg-success text-white';
            badge.textContent = 'đang hoạt động';
            
            buttonsContainer.innerHTML = `
                <span class="badge-status bg-success text-white me-2">đang hoạt động</span>
                <button class="btn-action btn-lock lock-user-btn" data-user-id="${userId}" title="Khóa">
                    <i class="fas fa-lock"></i>
                </button>
            `;
        } else {
            // Cập nhật khi khóa
            badge.className = 'badge-status bg-danger text-white';
            badge.textContent = 'bị khóa';
            
            buttonsContainer.innerHTML = `
                <span class="badge-status bg-danger text-white me-2">bị khóa</span>
                <button class="btn-action btn-unlock unlock-user-btn" data-user-id="${userId}" title="Mở khóa">
                    <i class="fas fa-unlock"></i>
                </button>
            `;
        }

        // Gắn lại sự kiện cho nút mới
        this.bindUserActions();
    },

    /**
     * Gắn sự kiện cho các nút quản lý người dùng
     */
    bindUserActions() {
        document.querySelectorAll('.approve-user-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                this.updateStatus(btn.dataset.userId, 'approve_user'));
        });

        document.querySelectorAll('.lock-user-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                this.updateStatus(btn.dataset.userId, 'lock_user'));
        });

        document.querySelectorAll('.unlock-user-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                this.updateStatus(btn.dataset.userId, 'unlock_user'));
        });
    }
};

// ==============================================
// COMPANY MANAGEMENT
// ==============================================

const CompanyManager = {
    /**
     * Cập nhật trạng thái công ty
     * @param {number} companyId - ID công ty
     * @param {string} action - Hành động (approve_company/reject_company)
     */
    async updateStatus(companyId, action) {
        try {
            const response = await fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=${action}&id=${companyId}`
            });

            if (!response.ok) throw new Error('Network response was not ok');
            
            const data = await response.json();

            if (data.success) {
                showToast(data.message);
                this.updateUI(companyId, action);
            } else {
                showToast(data.message || 'Có lỗi xảy ra', 'error');
            }
        } catch (error) {
            handleError(error);
        }
    },

    /**
     * Cập nhật giao diện sau khi thay đổi trạng thái công ty
     * @param {number} companyId - ID công ty
     * @param {string} action - Hành động đã thực hiện
     */
    updateUI(companyId, action) {
        const statusElement = document.querySelector(`[data-company-id="${companyId}"]`).closest('td');
        if (!statusElement) return;

        const badge = statusElement.querySelector('.badge-status');

        if (action === 'approve_company') {
            badge.className = 'badge-status bg-success text-white';
            badge.textContent = 'đã duyệt';
        } else {
            badge.className = 'badge-status bg-danger text-white';
            badge.textContent = 'từ chối';
        }

        // Xóa các nút hành động
        const buttons = statusElement.querySelectorAll('.approve-company-btn, .reject-company-btn');
        buttons.forEach(btn => btn.remove());
    },

    /**
     * Gắn sự kiện cho các nút quản lý công ty
     */
    bindCompanyActions() {
        document.querySelectorAll('.approve-company-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                this.updateStatus(btn.dataset.companyId, 'approve_company'));
        });

        document.querySelectorAll('.reject-company-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                this.updateStatus(btn.dataset.companyId, 'reject_company'));
        });
    },

    /**
     * Xem chi tiết công ty
     * @param {number} companyId - ID công ty
     */
    async viewDetails(companyId) {
        const modalEl = document.getElementById('companyDetailModal');
        if (!modalEl) return;
        
        const modal = new bootstrap.Modal(modalEl);
        const content = document.getElementById('companyDetailContent');

        content.innerHTML = `
            <div class="text-center my-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `;

        modal.show();

        try {
            const response = await fetch(`xemchitietcongty.php?id=${companyId}`);
            if (!response.ok) throw new Error('Network response was not ok');
            content.innerHTML = await response.text();
        } catch (error) {
            handleError(error);
            content.innerHTML = `
                <div class="alert alert-danger">
                    Không thể tải chi tiết công ty. Vui lòng thử lại sau.
                    <br>Lỗi: ${error.message}
                </div>
            `;
        }
    }
};

// ==============================================
// JOB MANAGEMENT
// ==============================================

const JobManager = {
    /**
     * Cập nhật trạng thái việc làm
     * @param {number} jobId - ID việc làm
     * @param {string} action - Hành động (approve_job/reject_job)
     */
    async updateStatus(jobId, action) {
        try {
            const response = await fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `ajax_action=${action}&id=${jobId}`
            });

            if (!response.ok) throw new Error('Network response was not ok');
            
            const data = await response.json();

            if (data.success) {
                showToast(data.message);
                this.updateUI(jobId, action);
            } else {
                showToast(data.message || 'Có lỗi xảy ra', 'error');
            }
        } catch (error) {
            handleError(error);
        }
    },

    /**
     * Cập nhật giao diện sau khi thay đổi trạng thái việc làm
     * @param {number} jobId - ID việc làm
     * @param {string} action - Hành động đã thực hiện
     */
    updateUI(jobId, action) {
        const statusElement = document.querySelector(`[data-job-id="${jobId}"]`).closest('td');
        if (!statusElement) return;

        const badge = statusElement.querySelector('.badge-status');

        if (action === 'approve_job') {
            badge.className = 'badge-status bg-success text-white';
            badge.textContent = 'đã duyệt';
        } else {
            badge.className = 'badge-status bg-danger text-white';
            badge.textContent = 'từ chối';
        }

        // Xóa các nút hành động
        const buttons = statusElement.querySelectorAll('.approve-job-btn, .reject-job-btn');
        buttons.forEach(btn => btn.remove());
    },

    /**
     * Gắn sự kiện cho các nút quản lý việc làm
     */
    bindJobActions() {
        document.querySelectorAll('.approve-job-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                this.updateStatus(btn.dataset.jobId, 'approve_job'));
        });

        document.querySelectorAll('.reject-job-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                this.updateStatus(btn.dataset.jobId, 'reject_job'));
        });
    },

    /**
     * Xem chi tiết việc làm
     * @param {number} jobId - ID việc làm
     */
    async viewDetails(jobId) {
        const modalEl = document.getElementById('jobDetailModal');
        if (!modalEl) return;
        
        const modal = new bootstrap.Modal(modalEl);
        const content = document.getElementById('jobDetailContent');

        content.innerHTML = `
            <div class="text-center my-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
            </div>
        `;

        modal.show();

        try {
            const response = await fetch(`xemchitietvieclam.php?id=${jobId}`);
            if (!response.ok) throw new Error('Network response was not ok');
            content.innerHTML = await response.text();
        } catch (error) {
            handleError(error);
            content.innerHTML = `
                <div class="alert alert-danger">
                    Không thể tải chi tiết công việc. Vui lòng thử lại sau.
                    <br>Lỗi: ${error.message}
                </div>
            `;
        }
    }
};

// ==============================================
// DASHBOARD CHARTS
// ==============================================

const DashboardCharts = {
    init() {
        this.initTimeChart();
        this.initTopCompaniesChart();
        this.initJobTypeChart();
        this.initCandidateChart();
    },

    initTimeChart() {
        const ctx = document.getElementById('timeChart')?.getContext('2d');
        if (!ctx) return;
        const labels = Object.keys(<?php echo json_encode($monthly_applications); ?>).map(month => {
            const [year, m] = month.split('-');
            return `Tháng ${m}/${year}`;
        });
        const data = Object.values(<?php echo json_encode($monthly_applications); ?>);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Đơn ứng tuyển',
                    data: data,
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    borderColor: 'rgba(67, 97, 238, 1)',
                    borderWidth: 2,
                    tension: 0.3,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: { 
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Số đơn: ${context.raw}`;
                            }
                        }
                    }
                },
                scales: { 
                    y: { 
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Số đơn ứng tuyển'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'Thời gian'
                        }
                    }
                }
            }
        });
    },

    initTopCompaniesChart() {
        const ctx = document.getElementById('topCompaniesChart')?.getContext('2d');
        if (!ctx) return;

        const companies = <?php echo json_encode($top_companies); ?>;
        const labels = companies.map(c => c.ten_cong_ty);
        const data = companies.map(c => c.application_count);

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Số ứng tuyển',
                    data: data,
                    backgroundColor: [
                        'rgba(67, 97, 238, 0.8)',
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(220, 53, 69, 0.8)',
                        'rgba(23, 162, 184, 0.8)'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: { 
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return `Số đơn: ${context.raw}`;
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Số đơn ứng tuyển'
                        }
                    }
                }
            }
        });
    },

    initJobTypeChart() {
        const ctx = document.getElementById('jobTypeChart')?.getContext('2d');
        if (!ctx) return;

        const jobTypes = <?php echo json_encode($job_types); ?>;
        const labels = Object.keys(jobTypes);
        const data = Object.values(jobTypes);

        new Chart(ctx, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: [
                        'rgba(67, 97, 238, 0.8)',
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(220, 53, 69, 0.8)'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });
    },

    initCandidateChart() {
        const ctx = document.getElementById('candidateChart')?.getContext('2d');
        if (!ctx) return;

        const candidateTypes = <?php echo json_encode($candidate_types); ?>;
        const labels = Object.keys(candidateTypes);
        const data = Object.values(candidateTypes);

        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: [
                        'rgba(67, 97, 238, 0.8)',
                        'rgba(40, 167, 69, 0.8)',
                        'rgba(255, 193, 7, 0.8)',
                        'rgba(220, 53, 69, 0.8)'
                    ],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });
    }
};

// ==============================================
// INITIALIZATION
// ==============================================

document.addEventListener('DOMContentLoaded', function() {
    // Khởi tạo biểu đồ dashboard
    DashboardCharts.init();

    // Gắn sự kiện quản lý người dùng
    UserManager.bindUserActions();

    // Gắn sự kiện quản lý công ty
    CompanyManager.bindCompanyActions();
    document.querySelectorAll('.view-company-btn').forEach(btn => {
        btn.addEventListener('click', () => 
            CompanyManager.viewDetails(btn.dataset.companyId));
    });

    // Gắn sự kiện quản lý việc làm
    JobManager.bindJobActions();
    document.querySelectorAll('.view-job-btn').forEach(btn => {
        btn.addEventListener('click', () => 
            JobManager.viewDetails(btn.dataset.jobId));
    });
});
</script>
</body>

</html>
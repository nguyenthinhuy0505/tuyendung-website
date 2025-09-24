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

// Get statistics for dashboard
$stats = [
    'total_jobs' => 0,
    'total_companies' => 0,
    'total_candidates' => 0,
    'total_applications' => 0,
    'total_users' => 0,
    'today_applications' => 0
];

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
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Hệ thống tuyển dụng IT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Giữ nguyên phần CSS từ file gốc */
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
                    <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                </h2>
                <div>
                    <span class="me-3">Xin chào, <strong><?= $admin_name ?></strong></span>
                    <a href="/tuyendungvieclam/backend/logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </a>
                </div>
            </div>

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
    });
    </script>
</body>

</html>
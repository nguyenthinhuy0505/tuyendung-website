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

// Xử lý các hành động AJAX cho việc làm
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = $_POST['ajax_action'] ?? '';
    $response = ['success' => false, 'message' => ''];

    if ($id > 0) {
        try {
            switch ($action) {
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

// Lấy dữ liệu việc làm
$search_condition = "";
if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = $conn->real_escape_string($_GET['search']);
    $search_condition = "WHERE tieu_de LIKE '%$search%' OR dia_diem LIKE '%$search%' OR mo_ta LIKE '%$search%'";
}

$jobs_query = "SELECT id, cong_ty_id, tieu_de, dia_diem, ngay_dang, trang_thai FROM viec_lam $search_condition ORDER BY id DESC";
$jobs_result = $conn->query($jobs_query);

$job_statuses = [
    'chờ duyệt' => ['text' => 'Chờ duyệt', 'class' => 'bg-warning text-white'],
    'đã duyệt' => ['text' => 'Đã duyệt', 'class' => 'bg-success text-white'],
    'từ chối' => ['text' => 'Từ chối', 'class' => 'bg-danger text-white']
];
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Việc làm - Hệ thống tuyển dụng IT</title>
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

        <div class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="mb-0">
                    <i class="fas fa-briefcase me-2"></i> Quản lý việc làm
                </h2>
                <div>
                    <span class="me-3">Xin chào, <strong><?= $admin_name ?></strong></span>
                    <a href="/tuyendungvieclam/backend/logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </a>
                </div>
            </div>

            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body py-3">
                            <form method="GET" class="row g-3 align-items-center">
                                <div class="col-md-8">
                                    <div class="search-box">
                                        <i class="fas fa-search"></i>
                                        <input type="text" name="search" class="form-control"
                                            placeholder="Tìm theo tiêu đề hoặc địa điểm..."
                                            value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <button type="submit" class="btn btn-primary w-100 rounded-pill">
                                        <i class="fas fa-search me-2"></i>Tìm kiếm
                                    </button>
                                </div>
                                <div class="col-md-2">
                                    <a href="job.php" class="btn btn-outline-secondary w-100 rounded-pill">
                                        <i class="fas fa-sync-alt me-2"></i>Làm mới
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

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
                                            <th>Công ty ID</th>
                                            <th>Địa điểm</th>
                                            <th>Ngày đăng</th>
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
                                            <td data-label="ID"><?= $job['id'] ?></td>
                                            <td data-label="Tiêu đề"><?= htmlspecialchars($job['tieu_de']) ?></td>
                                            <td data-label="Công ty ID"><?= htmlspecialchars($job['cong_ty_id']) ?></td>
                                            <td data-label="Địa điểm"><?= htmlspecialchars($job['dia_diem']) ?></td>
                                            <td data-label="Ngày đăng"><?= $job['ngay_dang'] ?></td>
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
                                            <td colspan="7" class="text-center py-4">Không tìm thấy việc làm nào</td>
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

    <div class="modal fade" id="jobDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Chi tiết việc làm</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="jobDetailContent">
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
    
    <div class="toast-container">
        <div class="toast align-items-center text-white" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body"></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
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
                  const response = await fetch(`/tuyendungvieclam/backend/xemchitietvieclam.php?id=${jobId}`);
                    if (!response.ok) throw new Error('Network response was not ok');
                    content.innerHTML = await response.text();
                } catch (error) {
                    handleError(error);
                    content.innerHTML = `
                        <div class="alert alert-danger">
                            Không thể tải chi tiết việc làm. Vui lòng thử lại sau.
                            <br>Lỗi: ${error.message}
                        </div>
                    `;
                }
            }
        };

        // ==============================================
        // INITIALIZATION
        // ==============================================

        document.addEventListener('DOMContentLoaded', function() {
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

  
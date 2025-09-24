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

// Handle AJAX actions for company approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = $_POST['ajax_action'] ?? '';
    $response = ['success' => false, 'message' => ''];

    if ($id > 0) {
        try {
            switch ($action) {
                case 'approve_company':
                    $stmt = $conn->prepare("UPDATE cong_ty SET trang_thai = 'hoạt động' WHERE id = ?");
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

// Get company data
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
    'hoạt động' => ['text' => 'Đã duyệt', 'class' => 'bg-success text-white'],
    'từ chối' => ['text' => 'Từ chối', 'class' => 'bg-danger text-white']
];
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Công ty - Hệ thống tuyển dụng IT</title>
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
                    <i class="fas fa-building me-2"></i> Quản lý công ty
                </h2>
                <div>
                    <span class="me-3">Xin chào, <strong><?= $admin_name ?></strong></span>
                    <a href="/tuyendungvieclam/backend/logout.php" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-sign-out-alt"></i> Đăng xuất
                    </a>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body py-3">
                            <form method="GET" class="row g-3 align-items-center">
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
                                    <a href="companies.php" class="btn btn-outline-secondary w-100 rounded-pill">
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
                badge.textContent = 'hoạt động';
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
                const response = await fetch(`/tuyendungvieclam/backend/xemchitietcongty.php?id=${companyId}`);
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
    // INITIALIZATION
    // ==============================================

    document.addEventListener('DOMContentLoaded', function() {
        // Gắn sự kiện quản lý công ty
        CompanyManager.bindCompanyActions();
        document.querySelectorAll('.view-company-btn').forEach(btn => {
            btn.addEventListener('click', () => 
                CompanyManager.viewDetails(btn.dataset.companyId));
        });
    });
    </script>
</body>

</html>
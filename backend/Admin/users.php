<?php
// users.php - File riêng biệt để quản lý người dùng

session_start();
require_once 'D:\xampp\htdocs\tuyendungvieclam\backend\connect.php';
require_once 'D:\xampp\htdocs\tuyendungvieclam\backend\auth.php';
require_role(['admin']);
// Xử lý các hành động AJAX (duyệt, khóa, mở khóa, xóa)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_action'])) {
    header('Content-Type: application/json');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = $_POST['ajax_action'] ?? '';
    $response = ['success' => false, 'message' => ''];

    if ($id > 0) {
        try {
            switch ($action) {
                case 'approve_user':
                    $stmt = $conn->prepare("UPDATE nguoi_dung SET trang_thai = 'đang hoạt động' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = ['success' => true, 'message' => 'Đã duyệt người dùng thành công', 'new_status' => 'đang hoạt động'];
                    break;
                case 'lock_user':
                    $stmt = $conn->prepare("UPDATE nguoi_dung SET trang_thai = 'bị khóa' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = ['success' => true, 'message' => 'Đã khóa người dùng thành công', 'new_status' => 'bị khóa'];
                    break;
                case 'unlock_user':
                    $stmt = $conn->prepare("UPDATE nguoi_dung SET trang_thai = 'đang hoạt động' WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = ['success' => true, 'message' => 'Đã mở khóa người dùng thành công', 'new_status' => 'đang hoạt động'];
                    break;
                case 'delete_user':
                    $stmt = $conn->prepare("DELETE FROM nguoi_dung WHERE id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $response = ['success' => true, 'message' => 'Đã xóa người dùng thành công'];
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

// Lấy thông tin người dùng từ CSDL để hiển thị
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
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Người dùng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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

    <div class="main-content">
        <h2 class="mb-4">Quản lý Người dùng</h2>
        
        <div class="container-fluid py-4">
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card">
                        <div class="card-body py-3">
                            <form method="GET" class="row g-3 align-items-center">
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
                                    <a href="users.php" class="btn btn-outline-secondary w-100 rounded-pill">
                                        <i class="fas fa-sync-alt me-2"></i>Làm mới
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bảng người dùng -->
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
                                            $status_info = $user_statuses[$user['trang_thai']] ?? ['text' => $user['trang_thai'], 'class' => 'bg-secondary text-white'];
                                        ?>
                                        <tr>
                                            <td data-label="ID"><?= $user['id'] ?></td>
                                            <td data-label="Họ tên"><?= htmlspecialchars($user['ho_ten']) ?></td>
                                            <td data-label="Email"><?= htmlspecialchars($user['email']) ?></td>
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
                                                    <span class="badge-status <?= $status_info['class'] ?>"><?= $status_info['text'] ?></span>
                                                </div>
                                            </td>
                                            <td data-label="Thao tác">
                                                <div class="btn-group" role="group">
                                                    <?php if ($user['trang_thai'] === 'chờ duyệt'): ?>
                                                        <button class="btn btn-action btn-approve" data-id="<?= $user['id'] ?>" data-action="approve_user">
                                                            <i class="fas fa-check"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if ($user['trang_thai'] === 'đang hoạt động'): ?>
                                                        <button class="btn btn-action btn-lock" data-id="<?= $user['id'] ?>" data-action="lock_user">
                                                            <i class="fas fa-lock"></i>
                                                        </button>
                                                    <?php elseif ($user['trang_thai'] === 'bị khóa'): ?>
                                                        <button class="btn btn-action btn-unlock" data-id="<?= $user['id'] ?>" data-action="unlock_user">
                                                            <i class="fas fa-lock-open"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    <button class="btn btn-action btn-delete" data-id="<?= $user['id'] ?>" data-action="delete_user" data-bs-toggle="modal" data-bs-target="#confirmDeleteModal">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="7" class="text-center">Không tìm thấy người dùng nào.</td>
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
    
    <!-- Modal xác nhận xóa -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmDeleteModalLabel">Xác nhận xóa</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    Bạn có chắc chắn muốn xóa người dùng này không? Hành động này không thể hoàn tác.
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">Xóa</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
        $(document).ready(function() {
            // Xử lý các nút hành động (duyệt, khóa, mở khóa)
            $(document).on('click', '.btn-action', function() {
                var btn = $(this);
                var id = btn.data('id');
                var action = btn.data('action');

                if (action === 'delete_user') {
                    $('#confirmDeleteModal').data('id', id).data('row', btn.closest('tr'));
                    return;
                }

                $.ajax({
                    url: 'users.php',
                    type: 'POST',
                    data: {
                        id: id,
                        ajax_action: action
                    },
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            var new_status = response.new_status;
                            var status_cell = btn.closest('tr').find('td[data-label="Trạng thái"] .badge-status');

                            // Cập nhật giao diện
                            if (new_status === 'đang hoạt động') {
                                status_cell.text('Đang hoạt động').removeClass('bg-warning bg-danger').addClass('bg-success');
                            } else if (new_status === 'bị khóa') {
                                status_cell.text('Đã khóa').removeClass('bg-warning bg-success').addClass('bg-danger');
                            }
                            
                            // Reload trang để cập nhật giao diện
                            window.location.reload();

                        } else {
                            alert('Lỗi: ' + response.message);
                        }
                    },
                    error: function() {
                        alert('Đã xảy ra lỗi khi gửi yêu cầu.');
                    }
                });
            });

            // Xử lý nút xóa trong modal
            $('#confirmDeleteBtn').on('click', function() {
                var id = $('#confirmDeleteModal').data('id');
                var row_to_delete = $('#confirmDeleteModal').data('row');
                
                $.ajax({
                    url: 'users.php',
                    type: 'POST',
                    data: {
                        id: id,
                        ajax_action: 'delete_user'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            row_to_delete.fadeOut(500, function() {
                                $(this).remove();
                            });
                        } else {
                            alert('Lỗi: ' + response.message);
                        }
                        $('#confirmDeleteModal').modal('hide');
                    },
                    error: function() {
                        alert('Đã xảy ra lỗi khi gửi yêu cầu.');
                        $('#confirmDeleteModal').modal('hide');
                    }
                });
            });
        });
    </script>
</body>
</html>
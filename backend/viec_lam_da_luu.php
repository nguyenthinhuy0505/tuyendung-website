<?php
session_start();
require_once 'connect.php';
require_once 'auth.php';
require_role(['sinh_vien']);

// Tạo CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Xử lý bỏ lưu việc làm (nếu là request POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'unsave_job') {
    header('Content-Type: application/json');
    
    // Kiểm tra CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'message' => 'Token không hợp lệ']);
        exit();
    }

    // Kiểm tra job_id
    if (!isset($_POST['job_id']) || !is_numeric($_POST['job_id'])) {
        echo json_encode(['success' => false, 'message' => 'ID công việc không hợp lệ']);
        exit();
    }

    $job_id = (int)$_POST['job_id'];
    $user_id = (int)$_SESSION['user_id'];

    try {
        // Kiểm tra kết nối database
        if (!$conn) {
            throw new Exception("Không thể kết nối database");
        }
        
        // Xóa bản ghi lưu việc làm
        $stmt = $conn->prepare("DELETE FROM luu_viec_lam WHERE nguoi_dung_id = ? AND viec_lam_id = ?");
        $stmt->bind_param("ii", $user_id, $job_id);
        
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                echo json_encode(['success' => true]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Không tìm thấy việc làm đã lưu']);
            }
        } else {
            throw new Exception("Lỗi khi thực thi truy vấn");
        }
    } catch (Exception $e) {
        error_log('Error in unsave job: ' . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    }
    exit();
}

// Lấy danh sách việc làm đã lưu
$error = '';
$saved_jobs = [];

try {
    if (!$conn) {
        throw new Exception("Không thể kết nối đến cơ sở dữ liệu");
    }

    $query = "SELECT v.*, c.ten_cong_ty, c.logo_url, l.ngay_luu, l.ghi_chu 
              FROM luu_viec_lam l
              JOIN viec_lam v ON l.viec_lam_id = v.id
              JOIN cong_ty c ON v.cong_ty_id = c.id
              WHERE l.nguoi_dung_id = ?
              ORDER BY l.ngay_luu DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $saved_jobs = $result->fetch_all(MYSQLI_ASSOC);
    
} catch (Exception $e) {
    $error = "Lỗi: " . $e->getMessage();
    error_log($error);
}
?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc làm đã lưu | Jobs IT Portal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">
   <style>
        :root {
            --primary-color: #1976d2;
            --primary-dark: #1565c0;
            --accent-color: #ff5722;
            --light-color: #f5f5f5;
            --dark-color: #212121;
            --text-color: #424242;
            --text-light: #757575;
            --gray-dark: #616161;
            --gray-medium: #9e9e9e;
            --border-radius: 8px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Roboto', sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: #f9f9f9;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
        }

        .logo a {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .logo-icon {
            font-size: 1.8rem;
        }

        nav ul {
            display: flex;
            list-style: none;
            gap: 1.5rem;
        }

        nav ul li a {
            text-decoration: none;
            color: var(--text-color);
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: var(--border-radius);
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        nav ul li a:hover {
            color: var(--primary-color);
            background-color: rgba(25, 118, 210, 0.05);
        }

        .has-dropdown {
            position: relative;
        }

        .has-dropdown ul {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background: white;
            min-width: 220px;
            box-shadow: var(--box-shadow);
            border-radius: var(--border-radius);
            padding: 0.5rem 0;
            animation: fadeIn 0.3s ease;
        }

        .has-dropdown:hover ul {
            display: block;
        }

        .has-dropdown ul li {
            margin: 0;
        }

        .has-dropdown ul li a {
            padding: 0.75rem 1.5rem;
            width: 100%;
        }

        .auth-buttons {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.625rem 1.25rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            text-decoration: none;
            transition: var(--transition);
            gap: 0.5rem;
            white-space: nowrap;
            font-size: 0.95rem;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
            border: 1px solid var(--primary-color);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(25, 118, 210, 0.2);
        }

        .btn-outline {
            background-color: transparent;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }

        .btn-outline:hover {
            background-color: rgba(25, 118, 210, 0.05);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(25, 118, 210, 0.1);
        }

        .user-dropdown {
            position: relative;
            display: inline-block;
        }

        .user-dropdown .user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 16px;
            background-color: rgba(25, 118, 210, 0.1);
            color: var(--primary-color);
            font-weight: 500;
            text-decoration: none;
        }

        .user-dropdown .dropdown-menu {
            display: none;
            position: absolute;
            right: 0;
            top: 100%;
            background: white;
            min-width: 200px;
            box-shadow: var(--box-shadow);
            border-radius: var(--border-radius);
            z-index: 100;
            padding: 0.5rem 0;
            animation: fadeIn 0.3s ease;
        }

        .user-dropdown:hover .dropdown-menu {
            display: block;
        }

        .user-dropdown .dropdown-menu li {
            list-style: none;
        }

        .user-dropdown .dropdown-menu a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            color: var(--dark-color);
            transition: var(--transition);
            text-decoration: none;
        }

        .user-dropdown .dropdown-menu a:hover {
            background-color: var(--light-color);
            color: var(--primary-color);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Jobs List Section */
        .jobs-list {
            padding: 60px 0;
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 40px;
        }

        .section-title {
            font-size: 2rem;
            color: var(--dark-color);
        }

        .job-count {
            color: var(--text-light);
            font-size: 1rem;
            margin-top: 10px;
        }

        .view-all {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .view-all:hover {
            text-decoration: underline;
        }

        .jobs-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
        }

        .job-card {
            background-color: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: var(--transition);
            position: relative;
            border: 1px solid #e2e8f0;
        }

        .job-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
        }

        .job-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            background: var(--accent-color);
            color: white;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            z-index: 1;
        }

        .job-header {
            padding: 25px;
            border-bottom: 1px solid #edf2f7;
            position: relative;
        }

        .job-header h4 {
            font-size: 1.25rem;
            color: var(--dark-color);
            margin-bottom: 15px;
            line-height: 1.4;
        }

        .company {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .company-logo {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: contain;
            border: 1px solid #e2e8f0;
            padding: 5px;
            background: white;
        }

        .company-info {
            display: flex;
            flex-direction: column;
        }

        .company-name {
            font-weight: 600;
            color: var(--gray-dark);
            font-size: 0.95rem;
        }

        .job-posted {
            font-size: 0.85rem;
            color: var(--gray-medium);
        }

        .job-details {
            padding: 25px;
        }

        .job-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .job-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            color: var(--gray-dark);
        }

        .job-meta i {
            color: var(--primary-color);
            font-size: 14px;
        }

        .job-description {
            color: var(--gray-dark);
            font-size: 0.95rem;
            line-height: 1.6;
            margin-bottom: 25px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .job-actions {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .view-detail {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .view-detail:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .save-job {
            background: none;
            border: none;
            color: var(--gray-medium);
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.9rem;
            font-weight: 500;
            transition: var(--transition);
            padding: 5px 10px;
            border-radius: 4px;
        }

        .save-job:hover {
            color: var(--accent-color);
            background: rgba(255, 87, 34, 0.05);
        }

        .save-job i {
            font-size: 16px;
        }

        /* No Jobs */
        .no-jobs {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 0;
        }

        .no-jobs img {
            max-width: 300px;
            margin-bottom: 30px;
            opacity: 0.8;
        }

        .no-jobs p {
            color: var(--gray-medium);
            margin-bottom: 25px;
            font-size: 1.1rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 40px;
            gap: 10px;
        }

        .page-item {
            list-style: none;
        }

        .page-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: white;
            color: var(--text-color);
            text-decoration: none;
            font-weight: 500;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            transition: var(--transition);
        }

        .page-link:hover, .page-link.active {
            background-color: var(--primary-color);
            color: white;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .jobs-container {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .section-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }
        }

        @media (max-width: 576px) {
            .jobs-container {
                grid-template-columns: 1fr;
            }
            
            .job-card {
                margin-bottom: 20px;
            }
            
            .no-jobs img {
                max-width: 200px;
            }
        }
        .saved-note {
    background-color: #fff8e1;
    padding: 10px;
    border-radius: 4px;
    margin-bottom: 15px;
    font-size: 0.9rem;
    border-left: 3px solid #ffc107;
}

.unsave-job {
    background: none;
    border: none;
    color: #f44336;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 5px;
    font-size: 0.9rem;
    font-weight: 500;
    transition: all 0.3s ease;
    padding: 5px 10px;
    border-radius: 4px;
}

.unsave-job:hover {
    background: rgba(244, 67, 54, 0.05);
}
/* Toast Notification */
.toast {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background-color: #4caf50;
    color: white;
    padding: 15px 25px;
    border-radius: 4px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    display: flex;
    align-items: center;
    gap: 10px;
    z-index: 10000;
    transform: translateY(100px);
    opacity: 0;
    transition: all 0.3s ease;
}

.toast.show {
    transform: translateY(0);
    opacity: 1;
}

.toast.error {
    background-color: #f44336;
}

.toast i {
    font-size: 20px;
}
    </style>
</head>
<body>
    <header>
    <div class="container header-container">
      <div class="logo">
        <a href="index.php" class="footer-logo">
          <span class="logo-icon">👨‍💻</span>
          <span>Jobs IT</span>
        </a>
      </div>
      <nav>
        <ul>
          <li><a href="index.php"><i class="fas fa-home"></i> Trang chủ</a></li>
          <li class="has-dropdown">
            <a href="danhsachvieclam.php"><i class="fas fa-briefcase"></i> Việc làm</a>
            <ul>
              <li><a href="toanthoigian.php"><i class="fas fa-business-time"></i> Toàn thời gian</a></li>
              <li><a href="banthoigian.php"><i class="fas fa-clock"></i> Bán thời gian</a></li>
              <li><a href="thuctap.php?loai=thuc_tap"><i class="fas fa-user-graduate"></i> Thực tập</a>
              </li>
              <li><a href="freelance.php?loai=fresher"><i class="fas fa-user-tie"></i> Làm việc từ xa</a></li>

            </ul>
          </li>
          <li><a href="hoc_tap.php"><i class="fas fa-book"></i> Học tập</a></li>

          <li><a href="tainguyen.php"><i class="fas fa-folder-open"></i> Tài nguyên</a></li>
        </ul>
      </nav>
      <div class="auth-buttons">
        <?php if(isset($_SESSION['user_id'])): ?>
        <div class="user-dropdown">
          <a href="profileSV.php" class="user-profile">
            <i class="fas fa-user-circle"></i>
            <?= htmlspecialchars($_SESSION['ho_ten']) ?>
          </a>
          <ul class="dropdown-menu">
            <li><a href="profileSV.php"><i class="fas fa-user"></i> Hồ sơ</a></li>
            <li><a href="viec_lam_da_luu.php"><i class="fas fa-bookmark"></i> Đã lưu</a></li>
            <li><a href="index.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
          </ul>
        </div>
        <?php else: ?>
        <a href="dangnhap.php" class="btn btn-outline">
          <i class="fas fa-sign-in-alt"></i> Đăng nhập
        </a>
        <a href="dangky.php" class="btn btn-primary">
          <i class="fas fa-user-plus"></i> Đăng ký
        </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

    
    <main class="container">
        <section class="jobs-list">
            <div class="section-header">
                <div>
                    <h1 class="section-title">Việc làm đã lưu</h1>
                    <div class="job-count"><?= count($saved_jobs) ?> công việc đã lưu</div>
                </div>
                <a href="danhsachvieclam.php" class="view-all">
                    <i class="fas fa-briefcase"></i> Xem tất cả việc làm
                </a>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="jobs-container">
                <?php if (!empty($saved_jobs)): ?>
                    <?php foreach ($saved_jobs as $job): ?>
                    <div class="job-card">
                        <div class="job-header">
                            <h4><?= htmlspecialchars($job['tieu_de']) ?></h4>
                            <div class="company">
                                <img src="<?= htmlspecialchars($job['logo_url'] ?? 'assets/images/default-company.png') ?>" 
                                     alt="<?= htmlspecialchars($job['ten_cong_ty']) ?>" class="company-logo">
                                <div class="company-info">
                                    <span class="company-name"><?= htmlspecialchars($job['ten_cong_ty']) ?></span>
                                    <span class="job-posted">
                                        Đã lưu: <?= date('d/m/Y H:i', strtotime($job['ngay_luu'])) ?>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="job-details">
                            <div class="job-meta">
                                <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['dia_diem']) ?></span>
                                <span><i class="fas fa-briefcase"></i> <?= htmlspecialchars($job['loai_viec_lam']) ?></span>
                                <span><i class="fas fa-money-bill-wave"></i> <?= htmlspecialchars($job['muc_luong']) ?></span>
                            </div>
                            
                            <div class="job-description">
                                <?= htmlspecialchars(substr($job['mo_ta'], 0, 100)) ?>...
                            </div>
                            
                            <?php if (!empty($job['ghi_chu'])): ?>
                            <div class="saved-note">
                                <strong><i class="fas fa-sticky-note"></i> Ghi chú:</strong>
                                <?= htmlspecialchars($job['ghi_chu']) ?>
                            </div>
                            <?php endif; ?>
                            
                            <div class="job-actions">
                                <a href="xemchitietvieclam.php?id=<?= $job['id'] ?>" class="view-detail">
                                    <i class="fas fa-eye"></i> Xem chi tiết
                                </a>
                                 <button class="unsave-job" data-job-id="<?= $job['id'] ?>">
                                    <i class="fas fa-trash-alt"></i> Bỏ lưu
                                </button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-jobs">
                        <img src="assets/images/no-saved-jobs.svg" alt="No saved jobs">
                        <p>Bạn chưa lưu việc làm nào</p>
                        <a href="danhsachvieclam.php" class="btn btn-primary">
                            <i class="fas fa-search"></i> Tìm việc làm ngay
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = "<?= $_SESSION['csrf_token'] ?>";
    
    // Hàm hiển thị toast thông báo
    function showToast(message, isError = false) {
        const toast = document.getElementById('toast');
        const toastMessage = document.getElementById('toast-message');
        
        toastMessage.textContent = message;
        toast.className = isError ? 'toast error' : 'toast';
        toast.classList.add('show');
        
        // Thêm icon tương ứng
        const icon = toast.querySelector('i');
        if (isError) {
            icon.className = 'fas fa-exclamation-circle';
        } else {
            icon.className = 'fas fa-check-circle';
        }
        
        // Tự động ẩn sau 3s
        setTimeout(() => {
            toast.classList.remove('show');
        }, 3000);
    }

    // Xử lý bỏ lưu việc làm
    document.querySelector('.jobs-container').addEventListener('click', function(e) {
        if (e.target.closest('.unsave-job')) {
            const button = e.target.closest('.unsave-job');
            const jobId = button.getAttribute('data-job-id');
            
            if (confirm('Bạn có chắc muốn bỏ lưu việc làm này?')) {
                // Hiển thị loading
                const originalHTML = button.innerHTML;
                button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Đang xử lý';
                button.disabled = true;
                
                // Gửi request AJAX
                const formData = new FormData();
                formData.append('action', 'unsave_job');
                formData.append('job_id', jobId);
                formData.append('csrf_token', csrfToken);
                
                fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        showToast('Đã bỏ lưu việc làm thành công');
                        
                        // Hiệu ứng mờ dần và xóa
                        const jobCard = button.closest('.job-card');
                        if (jobCard) {
                            jobCard.style.transition = 'opacity 0.3s ease';
                            jobCard.style.opacity = '0';
                            setTimeout(() => {
                                jobCard.remove();
                                
                                // Cập nhật số lượng
                                const countElement = document.querySelector('.job-count');
                                if (countElement) {
                                    const currentCount = parseInt(countElement.textContent);
                                    countElement.textContent = (currentCount - 1) + ' công việc đã lưu';
                                    
                                    // Hiển thị thông báo nếu hết việc
                                    if (currentCount - 1 === 0) {
                                        document.querySelector('.jobs-container').innerHTML = `
                                            <div class="no-jobs">
                                                <img src="assets/images/no-saved-jobs.svg" alt="No saved jobs">
                                                <p>Bạn chưa lưu việc làm nào</p>
                                                <a href="danhsachvieclam.php" class="btn btn-primary">
                                                    <i class="fas fa-search"></i> Tìm việc làm ngay
                                                </a>
                                            </div>
                                        `;
                                    }
                                }
                            }, 300);
                        }
                    } else {
                        showToast(data.message || 'Có lỗi xảy ra khi bỏ lưu', true);
                        button.innerHTML = originalHTML;
                        button.disabled = false;
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Lỗi kết nối đến server', true);
                    button.innerHTML = originalHTML;
                    button.disabled = false;
                });
            }
        }
    });
});
</script>
<div id="toast" class="toast">
    <i class="fas fa-check-circle"></i>
    <span id="toast-message"></span>
</div>

</body>
</html>
?>
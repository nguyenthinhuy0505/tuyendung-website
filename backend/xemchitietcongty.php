<?php
session_start();
require_once 'connect.php';

// Khởi tạo CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


// Xử lý đăng nhập
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['email'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT id, ho_ten, email, loai FROM nguoi_dung WHERE email = ? AND mat_khau = ?");
    $stmt->bind_param("ss", $email, md5($password));
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['ho_ten'] = $user['ho_ten'];
        $_SESSION['user_type'] = $user['loai'];
        $_SESSION['email'] = $user['email'];
        
        header("Location: index.php");
        exit();
    } else {
        $error = "Email hoặc mật khẩu không đúng";
    }
}

$notification = ['type' => '', 'message' => ''];
$jobs = [];
$company = null;

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Lấy ID công ty từ tham số URL
    $cong_ty_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
    
    if ($cong_ty_id <= 0) {
        die("ID công ty không hợp lệ");
    }

    // Lấy thông tin công ty
    $company_stmt = $conn->prepare("SELECT * FROM cong_ty WHERE id = ?");
    $company_stmt->execute([$cong_ty_id]);
    $company = $company_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$company) {
        die("Không tìm thấy công ty");
    }

    // Lấy danh sách việc làm của công ty này
    $jobs_query = "SELECT v.*, c.ten_cong_ty, c.logo_url
                   FROM viec_lam v 
                   JOIN cong_ty c ON v.cong_ty_id = c.id 
                   WHERE v.cong_ty_id = ?
                   ORDER BY v.ngay_dang DESC";
    $jobs_stmt = $conn->prepare($jobs_query);
    $jobs_stmt->execute([$cong_ty_id]);
    $jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $notification['type'] = 'error';
    $notification['message'] = 'Lỗi: ' . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Việc làm tại
        <?= htmlspecialchars($company['ten_cong_ty'] ?? '') ?> | JobsIT
    </title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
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

        .company-header {
            display: flex;
            gap: 30px;
            background: white;
            border-radius: 12px;
            padding: 30px;
            margin: 40px 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }

        .company-logo-large {
            width: 150px;
            height: 150px;
            object-fit: contain;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            padding: 10px;
            background: white;
            align-self: flex-start;
            flex-shrink: 0;
        }

        .company-info {
            flex: 1;
        }

        .company-title {
            font-size: 2rem;
            color: #2d3748;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .company-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-bottom: 20px;
        }

        .company-meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
            color: #4a5568;
        }

        .company-meta-item i {
            color: #4299e1;
            width: 16px;
            text-align: center;
        }

        .company-meta-item a {
            color: #4299e1;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .company-meta-item a:hover {
            color: #3182ce;
            text-decoration: underline;
        }

        .company-description {
            color: #4a5568;
            line-height: 1.7;
            padding-top: 15px;
            border-top: 1px solid #edf2f7;
        }

        /* Responsive Styles */
        @media (max-width: 768px) {
            .company-header {
                flex-direction: column;
                gap: 20px;
                padding: 20px;
            }

            .company-logo-large {
                width: 100px;
                height: 100px;
                align-self: center;
            }

            .company-title {
                font-size: 1.5rem;
                text-align: center;
            }

            .company-meta {
                justify-content: center;
            }

            .company-description {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .company-meta {
                flex-direction: column;
                gap: 10px;
                align-items: center;
            }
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

        .page-link:hover,
        .page-link.active {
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
    </style>
</head>

<body>


    <main class="container">
        <!-- Hiển thị thông tin công ty -->
        <?php if ($company): ?>
        <div class="company-header">
            <img src="<?= htmlspecialchars($company['logo_url'] ?? 'assets/images/default-company.png') ?>"
                alt="<?= htmlspecialchars($company['ten_cong_ty']) ?>" class="company-logo-large">
            <div class="company-info">
                <h1 class="company-title">
                    <?= htmlspecialchars($company['ten_cong_ty']) ?>
                </h1>
                <div class="company-meta">
                    <?php if (!empty($company['dia_chi'])): ?>
                    <div class="company-meta-item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>
                            <?= htmlspecialchars($company['dia_chi']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($company['website'])): ?>
                    <div class="company-meta-item">
                        <i class="fas fa-globe"></i>
                        <a href="<?= htmlspecialchars($company['website']) ?>" target="_blank">
                            <?= htmlspecialchars(parse_url($company['website'], PHP_URL_HOST)) ?>
                        </a>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($company['so_dien_thoai'])): ?>
                    <div class="company-meta-item">
                        <i class="fas fa-phone"></i>
                        <span>
                            <?= htmlspecialchars($company['so_dien_thoai']) ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if (!empty($company['mo_ta'])): ?>
                <div class="company-description">
                    <?= htmlspecialchars($company['mo_ta']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Hiển thị danh sách việc làm -->
        <section class="jobs-list">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Việc làm tại
                        <?= htmlspecialchars($company['ten_cong_ty'] ?? '') ?>
                    </h2>
                    <div class="job-count">
                        <?= count($jobs) ?> công việc đang tuyển
                    </div>
                </div>
                <a href="#" onclick="history.back(); return false;" class="view-all">
                    <i class="fas fa-arrow-left"></i> Quay lại
                </a>
            </div>

            <div class="jobs-container">
                <?php if (!empty($jobs)): ?>
                <?php foreach ($jobs as $job): ?>
                <div class="job-card">
                    <?php if (strtotime($job['ngay_dang']) > strtotime('-3 days')): ?>
                    <div class="job-badge">MỚI</div>
                    <?php endif; ?>
                    <div class="job-header">
                        <h4>
                            <?= htmlspecialchars($job['tieu_de']) ?>
                        </h4>
                        <div class="company">
                            <img src="<?= htmlspecialchars($job['logo_url'] ?? 'assets/images/default-company.png') ?>"
                                alt="<?= htmlspecialchars($job['ten_cong_ty']) ?>" class="company-logo">
                            <div class="company-info">
                                <span class="company-name">
                                    <?= htmlspecialchars($job['ten_cong_ty']) ?>
                                </span>
                                <span class="job-posted">
                                    <?php 
                                            $posted_date = new DateTime($job['ngay_dang']);
                                            $current_date = new DateTime();
                                            $interval = $posted_date->diff($current_date);
                                            echo $interval->days == 0 ? 'Hôm nay' : ($interval->days == 1 ? '1 ngày trước' : $interval->days . ' ngày trước');
                                        ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="job-details">
                        <div class="job-meta">
                            <span><i class="fas fa-map-marker-alt"></i>
                                <?= htmlspecialchars($job['dia_diem']) ?>
                            </span>
                            <span><i class="fas fa-briefcase"></i>
                                <?= htmlspecialchars($job['loai_viec_lam']) ?>
                            </span>
                            <span><i class="fas fa-money-bill-wave"></i>
                                <?= htmlspecialchars($job['muc_luong']) ?>
                            </span>
                        </div>

                        <div class="job-description">
                            <?= htmlspecialchars(substr($job['mo_ta'], 0, 100)) ?>...
                        </div>

                        <div class="job-actions">
                            <a href="xemchitietvieclam.php?id=<?= $job['id'] ?>" class="view-detail">Xem chi tiết</a>
                            <button class="save-job" data-job-id="<?= $job['id'] ?>">
                                <i class="far fa-bookmark"></i> Lưu
                            </button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div class="no-jobs">
                    <img src="assets/images/no-job.svg" alt="No jobs available">
                    <p>Hiện chưa có việc làm nào</p>
                    <a href="viec_lam.php" class="btn btn-primary">Tìm kiếm việc làm khác</a>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <script>
        // Hiệu ứng khi hover vào card
        document.addEventListener('DOMContentLoaded', function () {
            const cards = document.querySelectorAll('.job-card');

            cards.forEach(card => {
                card.addEventListener('mouseenter', function () {
                    this.style.transform = 'translateY(-5px)';
                    this.style.boxShadow = '0 10px 20px rgba(0, 0, 0, 0.15)';
                });

                card.addEventListener('mouseleave', function () {
                    this.style.transform = 'translateY(0)';
                    this.style.boxShadow = 'var(--box-shadow)';
                });
            });
        });
    </script>
</body>

</html>
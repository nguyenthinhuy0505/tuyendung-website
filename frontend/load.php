<?php
// Kết nối database
$servername = "localhost";
$username = "username";
$password = "";
$dbname = "tuyendungvieclam";

// Khởi tạo biến thông báo
$notification = ['type' => '', 'message' => ''];

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Xử lý khi form được submit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Lấy và validate dữ liệu
        $cong_ty_id = filter_input(INPUT_POST, 'cong_ty_id', FILTER_SANITIZE_NUMBER_INT);
        $tieu_de = filter_input(INPUT_POST, 'tieu_de', FILTER_SANITIZE_STRING);
        $mo_ta = filter_input(INPUT_POST, 'mo_ta', FILTER_SANITIZE_STRING);
        $dia_diem = filter_input(INPUT_POST, 'dia_diem', FILTER_SANITIZE_STRING);
        $muc_luong = filter_input(INPUT_POST, 'muc_luong', FILTER_SANITIZE_STRING);
        $loai_viec_lam = filter_input(INPUT_POST, 'loai_viec_lam', FILTER_SANITIZE_STRING);
        $han_nop = $_POST['han_nop'];
        $ngay_dang = $_POST['ngay_dang'] ?? date('Y-m-d'); // Nếu không có ngày đăng thì dùng ngày hiện tại
        
        // Chuẩn bị câu lệnh SQL
        $stmt = $conn->prepare("INSERT INTO `viec_lam` 
                               (`cong_ty_id`, `tieu_de`, `mo_ta`, `dia_diem`, `muc_luong`, `loai_viec_lam`, `han_nop`, `ngay_dang`) 
                               VALUES (:cong_ty_id, :tieu_de, :mo_ta, :dia_diem, :muc_luong, :loai_viec_lam, :han_nop, :ngay_dang)");
        
        $stmt->execute([
            ':cong_ty_id' => $cong_ty_id,
            ':tieu_de' => $tieu_de,
            ':mo_ta' => $mo_ta,
            ':dia_diem' => $dia_diem,
            ':muc_luong' => $muc_luong,
            ':loai_viec_lam' => $loai_viec_lam,
            ':han_nop' => $han_nop,
            ':ngay_dang' => $ngay_dang
        ]);
        
        $notification['type'] = 'success';
        $notification['message'] = 'Đăng tin tuyển dụng thành công!';
    }

    // Lấy danh sách việc làm từ database
    $jobs_query = "SELECT v.*, c.ten_cong_ty, c.logo 
                   FROM viec_lam v 
                   JOIN cong_ty c ON v.cong_ty_id = c.id 
                   ORDER BY v.ngay_dang DESC 
                   LIMIT 3";
    $jobs_stmt = $conn->prepare($jobs_query);
    $jobs_stmt->execute();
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
    <title>Danh sách việc làm mới nhất</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary: #6c5ce7;
            --primary-dark: #5649c0;
            --secondary: #00cec9;
            --dark: #2d3436;
            --gray: #636e72;
            --light: #dfe6e9;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f9fafc;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }

        /* Section Jobs */
        .jobs {
            padding: 4rem 0;
            background-color: #f9fafc;
        }

        .section-title_container {
            text-align: center;
            margin-bottom: 3rem;
        }

        .section-title_container h3 {
            font-size: 2rem;
            color: var(--primary);
            margin-bottom: 0.5rem;
        }

        .section-title_container p {
            color: var(--gray);
            font-size: 1.1rem;
        }

        .jobs-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
        }

        .job-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #eaeef5;
        }

        .job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .job-header {
            padding: 1.5rem;
            border-bottom: 1px solid #f0f2f7;
            position: relative;
        }

        .job-header h4 {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 1rem;
        }

        .company {
            display: flex;
            align-items: center;
            margin-bottom: 0.5rem;
        }

        .company img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 12px;
            border: 1px solid #eee;
        }

        .company span {
            font-weight: 500;
            color: var(--dark);
        }

        .job-salary {
            position: absolute;
            top: 1.5rem;
            right: 1.5rem;
            background: rgba(0, 206, 201, 0.1);
            color: var(--secondary);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .job-details {
            padding: 1.5rem;
        }

        .job-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .job-meta span {
            display: flex;
            align-items: center;
        }

        .job-meta i {
            margin-right: 5px;
            color: var(--primary);
            font-size: 0.8rem;
        }

        .job-details p {
            color: var(--gray);
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .view-btn {
            display: inline-block;
            padding: 0.6rem 1.5rem;
            background: var(--primary);
            color: white;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            text-align: center;
        }

        .view-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(108, 92, 231, 0.2);
        }

        /* Notification */
        .notification {
            padding: 15px;
            margin: 20px 0;
            border-radius: 5px;
            font-weight: 500;
        }

        .notification.success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .notification.error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .jobs-container {
                grid-template-columns: 1fr;
            }
            
            .job-card {
                max-width: 100%;
            }
        }
    </style>
</head>
<body>
    <!-- Hiển thị thông báo -->
    <?php if (!empty($notification['message'])): ?>
        <div class="container">
            <div class="notification <?= $notification['type'] ?>">
                <?= $notification['message'] ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Section Việc làm mới nhất -->
    <section class="jobs">
        <div class="container">
            <div class="section-title_container">
                <h3>Việc làm mới nhất</h3>
                <p>Khám phá các cơ hội nghề nghiệp hấp dẫn đang chờ đón bạn</p>
            </div>

            <div class="jobs-container">
                <?php foreach ($jobs as $job): ?>
                <div class="job-card">
                    <div class="job-header">
                        <h4><?= htmlspecialchars($job['tieu_de']) ?></h4>
                        <div class="company">
                            <img src="<?= htmlspecialchars($job['logo'] ?? 'https://via.placeholder.com/40x40') ?>" alt="Company Logo">
                            <span><?= htmlspecialchars($job['ten_cong_ty']) ?></span>
                        </div>
                        <span class="job-salary"><?= htmlspecialchars($job['muc_luong']) ?></span>
                    </div>

                    <div class="job-details">
                        <div class="job-meta">
                            <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['dia_diem']) ?></span>
                            <span><i class="fas fa-clock"></i> <?= htmlspecialchars($job['loai_viec_lam']) ?></span>
                            <span><i class="fas fa-calendar-alt"></i> 
                                <?php 
                                    $posted_date = new DateTime($job['ngay_dang']);
                                    $current_date = new DateTime();
                                    $interval = $posted_date->diff($current_date);
                                    echo $interval->days == 0 ? 'Hôm nay' : ($interval->days == 1 ? '1 ngày trước' : $interval->days . ' ngày trước');
                                ?>
                            </span>
                        </div>
                        <p><?= htmlspecialchars(substr($job['mo_ta'], 0, 150)) ?>...</p>
                        <a href="job_detail.php?id=<?= $job['id'] ?>" class="view-btn">Xem chi tiết</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</body>
</html>
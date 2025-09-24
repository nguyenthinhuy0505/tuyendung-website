<?php
session_start();
require_once 'connect.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Học Tập - Jobs IT</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-hover: #3a56d4;
            --secondary: #3f37c9;
            --accent: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --white: #ffffff;
        }

        /* Phần CSS chung giữ nguyên từ template trước */
        /* ... */

        /* Style riêng cho trang học tập */
        .courses-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }

        .course-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid var(--light-gray);
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .course-thumbnail {
            height: 160px;
            overflow: hidden;
            position: relative;
        }

        .course-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .course-card:hover .course-thumbnail img {
            transform: scale(1.05);
        }

        .course-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--accent);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .course-content {
            padding: 20px;
        }

        .course-title {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--dark);
            font-weight: 600;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .course-provider {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        .course-provider img {
            width: 24px;
            height: 24px;
            border-radius: 50%;
        }

        .course-meta {
            display: flex;
            justify-content: space-between;
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .course-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .course-btn {
            display: block;
            text-align: center;
            background: var(--primary);
            color: white;
            padding: 10px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .course-btn:hover {
            background: var(--primary-hover);
        }

        .course-categories {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .course-category {
            background: var(--light-gray);
            color: var(--gray);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
        }

        /* Filter section */
          .course-filters {
            position: sticky;
            top: 80px;
            background: var(--white);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            z-index: 999;
        }

        .filter-group {
            margin-bottom: 15px;
        }

        .filter-group h3 {
            font-size: 1rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .filter-options {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .filter-btn {
            padding: 6px 12px;
            background: var(--light-gray);
            border: none;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .filter-btn:hover, .filter-btn.active {
            background: var(--primary);
            color: white;
        }

        /* Danh sách khóa học */
        .courses-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin: 40px 0;
        }

        .course-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid var(--light-gray);
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        }

        .course-thumbnail {
            height: 160px;
            overflow: hidden;
            position: relative;
        }

        .course-thumbnail img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .course-card:hover .course-thumbnail img {
            transform: scale(1.05);
        }

        .course-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--accent);
            color: white;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .course-content {
            padding: 20px;
        }

        .course-title {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--dark);
            font-weight: 600;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .course-provider {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        .course-provider img {
            width: 24px;
            height: 24px;
            border-radius: 50%;
        }

        .course-meta {
            display: flex;
            justify-content: space-between;
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 15px;
        }

        .course-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .course-btn {
            display: block;
            text-align: center;
            background: var(--primary);
            color: white;
            padding: 10px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .course-btn:hover {
            background: var(--primary-hover);
        }

        .course-categories {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 15px;
        }

        .course-category {
            background: var(--light-gray);
            color: var(--gray);
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
        }

        /* Nút back to top */
        .back-to-top {
            position: fixed;
            bottom: 30px;
            right: 30px;
            width: 50px;
            height: 50px;
            background: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
            z-index: 999;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .back-to-top.visible {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            background: var(--primary-hover);
            transform: translateY(-3px);
        }
    </style>
</head>
<body>
    <!-- Header giữ nguyên từ template trước -->
    <?php include 'header.php'; ?>

    <main class="container">
        <div class="page-header">
            <h1><i class="fas fa-graduation-cap"></i> Học Tập & Phát Triển</h1>
            <p>Khám phá các khóa học chất lượng để nâng cao kỹ năng và chuẩn bị cho sự nghiệp IT</p>
        </div>

        <!-- Bộ lọc khóa học -->
        <div class="course-filters">
            <div class="filter-group">
                <h3>Lĩnh vực:</h3>
                <div class="filter-options">
                    <button class="filter-btn active">Tất cả</button>
                    <button class="filter-btn">Lập trình</button>
                    <button class="filter-btn">Thiết kế</button>
                    <button class="filter-btn">Data Science</button>
                    <button class="filter-btn">An ninh mạng</button>
                </div>
            </div>
            <div class="filter-group">
                <h3>Mức độ:</h3>
                <div class="filter-options">
                    <button class="filter-btn active">Tất cả</button>
                    <button class="filter-btn">Cơ bản</button>
                    <button class="filter-btn">Trung cấp</button>
                    <button class="filter-btn">Nâng cao</button>
                </div>
            </div>
        </div>
        <div class="courses-container">
    <?php
    $courses = include 'D:\xampp\htdocs\tuyendungvieclam\backend\data\courses.php';
    foreach ($courses as $course) {
        $badgeText = match($course['type']) {
            'free' => 'Miễn phí',
            'paid' => 'Trả phí',
            'certificate' => 'Chứng chỉ',
            default => 'Khóa học'
        };
        
        $iconClass = match($course['icon']) {
            'youtube' => 'fab fa-youtube',
            default => 'fas fa-external-link-alt'
        };
        
        $buttonText = match($course['type']) {
            'free' => 'Xem khóa học',
            'paid' => 'Đăng ký ngay',
            'certificate' => 'Học ngay',
            default => 'Truy cập'
        };
    ?>
    <div class="course-card" data-categories="<?= implode(',', $course['categories']) ?>">
        <div class="course-thumbnail">
            <img src="<?= htmlspecialchars($course['thumbnail']) ?>" alt="<?= htmlspecialchars($course['title']) ?>">
            <span class="course-badge"><?= $badgeText ?></span>
        </div>
        <div class="course-content">
            <h3 class="course-title"><?= htmlspecialchars($course['title']) ?></h3>
            <div class="course-provider">
                <img src="<?= htmlspecialchars($course['provider']['logo']) ?>" alt="<?= htmlspecialchars($course['provider']['name']) ?>">
                <span><?= htmlspecialchars($course['provider']['name']) ?></span>
            </div>
            <div class="course-meta">
                <span><i class="far fa-clock"></i> <?= $course['meta']['duration'] ?></span>
                <span><i class="fas fa-users"></i> <?= $course['meta']['students'] ?></span>
            </div>
            <a href="<?= htmlspecialchars($course['url']) ?>" target="_blank" class="course-btn">
                <i class="<?= $iconClass ?>"></i> <?= $buttonText ?>
            </a>
            <div class="course-categories">
                <?php foreach ($course['categories'] as $category): ?>
                <span class="course-category"><?= htmlspecialchars($category) ?></span>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php } ?>
</div>

        <!-- Danh sách khóa học -->
        
        
    </main>

    <script>
        // Xử lý bộ lọc khóa học
        document.addEventListener('DOMContentLoaded', function() {
    const filterGroups = document.querySelectorAll('.filter-group');
    
    // Lọc theo cả 2 tiêu chí (lĩnh vực và mức độ)
    filterGroups.forEach(group => {
        group.addEventListener('click', function(e) {
            if (e.target.classList.contains('filter-btn')) {
                // Cập nhật UI
                this.querySelectorAll('.filter-btn').forEach(btn => {
                    btn.classList.remove('active');
                });
                e.target.classList.add('active');
                
                // Thực hiện lọc
                applyFilters();
            }
        });
    });
    
    function applyFilters() {
        const fieldFilter = document.querySelector('.filter-group:nth-child(1) .filter-btn.active').textContent;
        const levelFilter = document.querySelector('.filter-group:nth-child(2) .filter-btn.active').textContent;
        
        document.querySelectorAll('.course-card').forEach(card => {
            const categories = card.dataset.categories.split(',');
            const matchesField = fieldFilter === 'Tất cả' || categories.includes(fieldFilter);
            const matchesLevel = levelFilter === 'Tất cả' || categories.includes(levelFilter);
            
            card.style.display = matchesField && matchesLevel ? 'block' : 'none';
        });
    }
    
    // Lọc ban đầu
    applyFilters();
});
    </script>
</body>
</html>
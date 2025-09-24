<?php
// Kết nối database
$conn = new PDO("mysql:host=localhost;dbname=tuyendungvieclam", "root", "");

$searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';

// Tìm công ty
$companies = [];
if (!empty($searchTerm)) {
    $companyStmt = $conn->prepare("SELECT * FROM cong_ty 
                                  WHERE ten_cong_ty LIKE ? OR mo_ta LIKE ? 
                                  LIMIT 5");
    $companyStmt->execute(["%$searchTerm%", "%$searchTerm%"]);
    $companies = $companyStmt->fetchAll(PDO::FETCH_ASSOC);
}

// Tìm việc làm
$jobs = [];
if (!empty($searchTerm)) {
    $jobStmt = $conn->prepare("SELECT v.*, c.ten_cong_ty, c.logo_url 
                               FROM viec_lam v JOIN cong_ty c ON v.cong_ty_id = c.id 
                               WHERE (v.tieu_de LIKE ? OR v.mo_ta LIKE ? OR c.ten_cong_ty LIKE ?)
                               AND v.trang_thai = 'đã duyệt'
                               LIMIT 5");
    $jobStmt->execute(["%$searchTerm%", "%$searchTerm%", "%$searchTerm%"]);
    $jobs = $jobStmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tìm kiếm: <?= htmlspecialchars($searchTerm) ?> | CareerConnect</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Biến màu sắc */
        :root {
            --primary-color: #3498db;
            --primary-dark: #2980b9;
            --secondary-color: #2ecc71;
            --accent-color: #e74c3c;
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
            --gray-light: #ecf0f1;
            --gray-medium: #95a5a6;
            --gray-dark: #7f8c8d;
            --text-color: #333;
            --text-light: #bdc3c7;
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.12);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.1);
            --radius-sm: 4px;
            --radius-md: 8px;
            --radius-lg: 12px;
            --transition: all 0.3s ease;
        }

        /* Reset và base styles */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Roboto', sans-serif;
            line-height: 1.6;
            color: var(--text-color);
            background-color: var(--light-color);
        }

        a {
            text-decoration: none;
            color: var(--primary-color);
            transition: var(--transition);
        }

        a:hover {
            color: var(--primary-dark);
        }

        img {
            max-width: 100%;
            height: auto;
        }

        /* Layout */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header tìm kiếm */
        .search-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-dark));
            color: white;
            padding: 60px 0 40px;
            margin-bottom: 40px;
            box-shadow: var(--shadow-md);
        }

        .search-header-content {
            max-width: 800px;
            margin: 0 auto;
            text-align: center;
        }

        .search-header h1 {
            font-size: 2.5rem;
            margin-bottom: 15px;
            font-weight: 700;
        }

        .search-meta {
            font-size: 1.1rem;
            margin-bottom: 30px;
            opacity: 0.9;
        }

        /* Search box */
        .search-box-container {
            background: white;
            border-radius: var(--radius-lg);
            padding: 30px;
            box-shadow: var(--shadow-lg);
            margin-top: -30px;
            position: relative;
            z-index: 10;
        }

        .search-box {
            display: flex;
            border-radius: 50px;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .search-box input {
            flex: 1;
            padding: 15px 25px;
            border: none;
            font-size: 1rem;
            outline: none;
        }

        .search-box button {
            background: var(--accent-color);
            color: white;
            border: none;
            padding: 0 30px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .search-box button:hover {
            background: #c0392b;
        }

        /* Kết quả tìm kiếm */
        .search-results {
            padding: 40px 0 60px;
        }

        .results-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
        }

        @media (max-width: 768px) {
            .results-container {
                grid-template-columns: 1fr;
            }
        }

        /* Section kết quả */
        .result-section {
            background: white;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-md);
            overflow: hidden;
            transition: var(--transition);
        }

        .result-section:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-lg);
        }

        .section-header {
            background: var(--dark-color);
            color: white;
            padding: 18px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .section-header h2 {
            font-size: 1.5rem;
            font-weight: 600;
        }

        .result-count {
            background: var(--primary-color);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        /* Item kết quả */
        .result-item {
            padding: 20px 25px;
            border-bottom: 1px solid var(--gray-light);
            transition: var(--transition);
        }

        .result-item:hover {
            background: rgba(52, 152, 219, 0.05);
        }

        .result-item h3 {
            font-size: 1.2rem;
            margin-bottom: 8px;
            color: var(--dark-color);
        }

        .result-item p {
            color: var(--gray-dark);
            margin-bottom: 12px;
            font-size: 0.95rem;
        }

        .result-item .company-logo {
            width: 50px;
            height: 50px;
            border-radius: var(--radius-sm);
            object-fit: cover;
            margin-right: 15px;
            border: 1px solid var(--gray-light);
        }

        .result-meta {
            display: flex;
            gap: 15px;
            margin-bottom: 10px;
            font-size: 0.9rem;
            color: var(--gray-medium);
        }

        .result-meta span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .result-meta i {
            color: var(--primary-color);
            font-size: 14px;
        }

        /* Nút xem thêm */
        .view-all {
            display: block;
            text-align: center;
            padding: 15px;
            background: var(--gray-light);
            color: var(--dark-color);
            font-weight: 600;
            transition: var(--transition);
        }

        .view-all:hover {
            background: var(--primary-color);
            color: white;
        }

        .view-all i {
            margin-left: 5px;
            transition: var(--transition);
        }

        .view-all:hover i {
            transform: translateX(3px);
        }

        /* Không có kết quả */
        .no-results {
            text-align: center;
            padding: 50px 20px;
            grid-column: 1 / -1;
        }

        .no-results i {
            font-size: 3rem;
            color: var(--gray-medium);
            margin-bottom: 20px;
        }

        .no-results h3 {
            font-size: 1.5rem;
            margin-bottom: 15px;
            color: var(--dark-color);
        }

        .no-results p {
            color: var(--gray-dark);
            margin-bottom: 25px;
        }

        /* Responsive */
        @media (max-width: 992px) {
            .search-header h1 {
                font-size: 2rem;
            }
        }

        @media (max-width: 576px) {
            .search-header {
                padding: 40px 0 30px;
            }
            
            .search-box {
                flex-direction: column;
                border-radius: var(--radius-md);
            }
            
            .search-box input {
                border-radius: var(--radius-md) var(--radius-md) 0 0;
            }
            
            .search-box button {
                border-radius: 0 0 var(--radius-md) var(--radius-md);
                padding: 15px;
            }
        }
    </style>
</head>
<body>
       <?php include 'header.php'; ?>
    <header class="search-header">
        <div class="container search-header-content">
            <h1>Kết quả tìm kiếm</h1>
            <div class="search-meta">
                Tìm thấy <?= count($companies) ?> công ty và <?= count($jobs) ?> việc làm phù hợp
            </div>
        </div>
    </header>

    <div class="container">
        <div class="search-box-container">
            <form action="timkiem.php" method="get" class="search-box">
                <input type="text" name="search" value="<?= htmlspecialchars($searchTerm) ?>" placeholder="Nhập từ khóa tìm kiếm...">
                <button type="submit"><i class="fas fa-search"></i> Tìm kiếm</button>
            </form>
        </div>

        <div class="search-results">
            <div class="results-container">
                <!-- Kết quả công ty -->
                <div class="result-section">
                    <div class="section-header">
                        <h2>Công ty</h2>
                        <span class="result-count"><?= count($companies) ?></span>
                    </div>
                    
                    <?php if (!empty($companies)): ?>
                        <?php foreach ($companies as $company): ?>
                        <div class="result-item">
                            <div style="display: flex; align-items: center; margin-bottom: 10px;">
                                <?php if (!empty($company['logo_url'])): ?>
                                <img src="<?= htmlspecialchars($company['logo_url']) ?>" alt="<?= htmlspecialchars($company['ten_cong_ty']) ?>" class="company-logo">
                                <?php endif; ?>
                                <h3><?= htmlspecialchars($company['ten_cong_ty']) ?></h3>
                            </div>
                            <p><?= htmlspecialchars(substr($company['mo_ta'], 0, 150)) ?>...</p>
                            <div class="result-meta">
                                <?php if (!empty($company['linh_vuc'])): ?>
                                <span><i class="fas fa-industry"></i> <?= htmlspecialchars($company['linh_vuc']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($company['dia_chi'])): ?>
                                <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($company['dia_chi']) ?></span>
                                <?php endif; ?>
                            </div>
                            <a href="xemchitietcongty.php?id=<?= $company['id'] ?>">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                        </div>
                        <?php endforeach; ?>
                        
                        <a href="danhsachcongty.php?search=<?= urlencode($searchTerm) ?>" class="view-all">
                            Xem tất cả công ty <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <div class="no-results">
                            <i class="far fa-building"></i>
                            <h3>Không tìm thấy công ty phù hợp</h3>
                            <p>Hãy thử với từ khóa khác hoặc tìm kiếm nâng cao</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Kết quả việc làm -->
                <div class="result-section">
                    <div class="section-header">
                        <h2>Việc làm</h2>
                        <span class="result-count"><?= count($jobs) ?></span>
                    </div>
                    
                    <?php if (!empty($jobs)): ?>
                        <?php foreach ($jobs as $job): ?>
                        <div class="result-item">
                            <h3><?= htmlspecialchars($job['tieu_de']) ?></h3>
                            <div style="display: flex; align-items: center; margin: 10px 0;">
                                <?php if (!empty($job['logo_url'])): ?>
                                <img src="<?= htmlspecialchars($job['logo_url']) ?>" alt="<?= htmlspecialchars($job['ten_cong_ty']) ?>" class="company-logo">
                                <?php endif; ?>
                                <span><?= htmlspecialchars($job['ten_cong_ty']) ?></span>
                            </div>
                            <div class="result-meta">
                                <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($job['dia_diem']) ?></span>
                                <span><i class="fas fa-briefcase"></i> <?= htmlspecialchars($job['loai_viec_lam']) ?></span>
                                <?php if (!empty($job['muc_luong'])): ?>
                                <span><i class="fas fa-money-bill-wave"></i> <?= htmlspecialchars($job['muc_luong']) ?></span>
                                <?php endif; ?>
                            </div>
                            <p><?= htmlspecialchars(substr($job['mo_ta'], 0, 120)) ?>...</p>
                            <a href="xemchitietvieclam.php?id=<?= $job['id'] ?>">Xem chi tiết <i class="fas fa-arrow-right"></i></a>
                        </div>
                        <?php endforeach; ?>
                        
                        <a href="danhsachvieclam.php?search=<?= urlencode($searchTerm) ?>" class="view-all">
                            Xem tất cả việc làm <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php else: ?>
                        <div class="no-results">
                            <i class="far fa-file-alt"></i>
                            <h3>Không tìm thấy việc làm phù hợp</h3>
                            <p>Hãy thử với từ khóa khác hoặc tìm kiếm nâng cao</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
<?php
session_start();
require_once 'connect.php';

$notification = ['type' => '', 'message' => ''];
$companies = []; // Khởi tạo mảng công ty

try {
    // Sử dụng biến từ connect.php
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Lấy danh sách công ty từ database
    $searchKeyword = isset($_GET['search']) ? trim($_GET['search']) : '';
    
    $query = "SELECT * FROM cong_ty WHERE 1=1";
    $params = [];
    
    if (!empty($searchKeyword)) {
        $query .= " AND (ten_cong_ty LIKE ? OR dia_chi LIKE ? OR mo_ta LIKE ?)";
        $searchTerm = "%$searchKeyword%";
        $params = array_fill(0, 3, $searchTerm);
    }
    
    $query .= " ORDER BY ten_cong_ty ASC";
    
    $stmt = $conn->prepare($query);
    
    if (!empty($params)) {
        $stmt->execute($params);
    } else {
        $stmt->execute();
    }
    
    $companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
    <title>Danh Sách Công Ty IT | JobsIT</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a56d4;
            --secondary-color: #3f37c9;
            --accent-color: #f72585;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --gray-light: #e9ecef;
            --gray-medium: #adb5bd;
            --gray-dark: #495057;
            --success-color: #4cc9f0;
            --warning-color: #f8961e;
            --danger-color: #ef233c;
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
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--dark-color);
            background-color: #f5f7fa;
        }

        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1.5rem;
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

        /* Main content */
        main {
            padding: 2rem 0;
        }

        /* Search section */
        .search-container {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: var(--box-shadow);
        }

        .page-title {
            font-size: 2rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        .search-form {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }

        .search-input {
            flex: 1;
            padding: 0.75rem 1rem;
            border: 2px solid var(--gray-light);
            border-radius: var(--border-radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .search-input:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        .search-button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            padding: 0 1.5rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .search-button:hover {
            background-color: var(--primary-dark);
        }

        /* Companies grid */
        .companies-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .company-card {
            background-color: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
        }

        .company-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
        }

        .company-logo {
            width: 100%;
            height: 180px;
            object-fit: contain;
            background-color: var(--light-color);
            padding: 1.5rem;
            border-bottom: 1px solid var(--gray-light);
        }

        .company-info {
            padding: 1.5rem;
        }

        .company-name {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
            color: var(--dark-color);
        }

        .company-website {
            display: block;
            color: var(--primary-color);
            margin-bottom: 1rem;
            font-size: 0.9rem;
            word-break: break-all;
        }

        .company-address {
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            color: var(--gray-dark);
        }

        .company-description {
            color: var(--gray-dark);
            margin-bottom: 1.5rem;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            font-size: 0.95rem;
        }

        .view-button {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background-color: var(--primary-color);
            color: white;
            border-radius: var(--border-radius);
            font-size: 0.9rem;
            transition: var(--transition);
            text-decoration: none;
        }

        .view-button:hover {
            background-color: var(--primary-dark);
        }

        /* No results */
        .no-results {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }

            .search-form {
                flex-direction: column;
            }

            .companies-container {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
<?php include 'header.php'; ?>

    <main class="container">
        <div class="search-container">
            <h1 class="page-title">Danh Sách Công Ty IT</h1>
            <p>Tìm kiếm các công ty công nghệ hàng đầu tại Việt Nam</p>
            <form method="GET" class="search-form">
                <input type="text" name="search" class="search-input"
                    placeholder="Nhập tên công ty, địa chỉ hoặc mô tả..."
                    value="<?= isset($searchKeyword) ? htmlspecialchars($searchKeyword) : '' ?>">
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i> Tìm kiếm
                </button>
            </form>
        </div>

        <div class="companies-container">
            <?php if (!empty($companies)): ?>
            <?php foreach ($companies as $company): ?>
            <div class="company-card">
                <img src="<?= htmlspecialchars($company['logo_url'] ?: 'https://via.placeholder.com/300x150?text=No+Logo') ?>"
                    alt="<?= htmlspecialchars($company['ten_cong_ty']) ?>" class="company-logo">
                <div class="company-info">
                    <h3 class="company-name">
                        <?= htmlspecialchars($company['ten_cong_ty']) ?>
                    </h3>
                    <?php if (!empty($company['website'])): ?>
                    <a href="<?= htmlspecialchars($company['website']) ?>" target="_blank" class="company-website">
                        <i class="fas fa-globe"></i>
                        <?= htmlspecialchars(str_replace(['http://', 'https://'], '', $company['website'])) ?>
                    </a>
                    <?php endif; ?>
                    <?php if (!empty($company['dia_chi'])): ?>
                    <p class="company-address">
                        <i class="fas fa-map-marker-alt"></i>
                        <?= htmlspecialchars($company['dia_chi']) ?>
                    </p>
                    <?php endif; ?>
                    <p class="company-description">
                        <?= htmlspecialchars($company['mo_ta'] ?? 'Công ty công nghệ thông tin') ?>
                    </p>
                    <a href="xemchitietcongty.php?id=<?= $company['id'] ?>" class="view-button">
                        <i class="fas fa-eye"></i> Xem chi tiết
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div class="no-results">
                <h3>Không tìm thấy công ty nào</h3>
                <p>Hãy thử từ khóa tìm kiếm khác hoặc quay lại sau</p>
                <a href="danhsachcongty.php" class="btn btn-primary" style="margin-top: 1rem;">
                    <i class="fas fa-undo"></i> Xem tất cả công ty
                </a>
            </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // Hiệu ứng khi hover vào card
        document.addEventListener('DOMContentLoaded', function () {
            const cards = document.querySelectorAll('.company-card');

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
<?php
require_once 'connect.php';



$role = $_SESSION['user_type'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

if ($role === 'nha_tuyen_dung' && isset($user_id) && !isset($_SESSION['ten_cong_ty'])) {
    try {
        $stmt = $conn->prepare("
            SELECT cong_ty.ten_cong_ty 
            FROM nha_tuyen_dung 
            INNER JOIN cong_ty ON nha_tuyen_dung.id_cong_ty = cong_ty.id 
            WHERE nha_tuyen_dung.id = ?
        ");
        
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $company = $result->fetch_assoc();
            $_SESSION['ten_cong_ty'] = htmlspecialchars($company['ten_cong_ty']);
        }
    } catch (Exception $e) {
        error_log("Lỗi khi lấy tên công ty: " . $e->getMessage());
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Jobs IT Portal - Kết nối nhà tuyển dụng và sinh viên IT">
    <meta name="keywords" content="việc làm IT, tuyển dụng IT, sinh viên IT">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <title>Jobs IT Portal</title>
 <style>
    :root {
        /* Color palette */
        --primary: #3B82F6;
        --primary-hover: #2563EB;
        --primary-light: #EFF6FF;
        --secondary: #4B5563;
        --accent: #EC4899;
        --success: #10B981;
        --warning: #F59E0B;
        --danger: #EF4444;
        --light: #F9FAFB;
        --dark: #111827;
        --text: #1F2937;
        --text-light: #6B7280;
        --white: #FFFFFF;
        --gray-50: #F9FAFB;
        --gray-100: #F3F4F6;
        --gray-200: #E5E7EB;
        --gray-300: #D1D5DB;
        
        /* Border radius */
        --radius-sm: 0.25rem;
        --radius-md: 0.5rem;
        --radius-lg: 0.75rem;
        --radius-xl: 1rem;
        --radius-full: 9999px;
        
        /* Shadows */
        --shadow-sm: 0 1px 3px 0 rgba(0, 0, 0, 0.1), 0 1px 2px 0 rgba(0, 0, 0, 0.06);
        --shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        --shadow-md: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
        --shadow-lg: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        --shadow-xl: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        
        /* Transitions */
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --transition-fast: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        line-height: 1.5;
        color: var(--text);
        background-color: var(--gray-50);
        -webkit-font-smoothing: antialiased;
    }

    /* Header */
    header {
        background-color: var(--white);
        box-shadow: var(--shadow-sm);
        position: sticky;
        top: 0;
        z-index: 100;
        border-bottom: 1px solid var(--gray-200);
    }

    .header-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
        max-width: 1440px;
        margin: 0 auto;
        padding: 0 2rem;
        height: 72px;
    }

    /* Logo */
    .logo {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        font-size: 1.25rem;
        font-weight: 700;
        color: var(--primary);
        text-decoration: none;
        transition: var(--transition-fast);
    }

    .logo:hover {
        opacity: 0.8;
        transform: translateY(-1px);
    }

    .logo-icon {
        font-size: 1.75rem;
        display: flex;
        align-items: center;
    }

    .logo-text {
        background: linear-gradient(90deg, #3B82F6 0%, #EC4899 100%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }

    /* Navigation */
    nav {
        display: flex;
        align-items: center;
    }

    .nav-menu {
        display: flex;
        list-style: none;
        gap: 1.5rem;
        padding-left: 0;
        margin: 0 1rem;
    }

    .nav-item {
        position: relative;
    }

    .nav-link {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        font-weight: 500;
        color: var(--text-light);
        padding: 0.75rem 0;
        text-decoration: none;
        transition: var(--transition-fast);
        position: relative;
        font-size: 0.9375rem;
    }

    .nav-link:hover, 
    .nav-link.active {
        color: var(--primary);
    }

    .nav-link::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 2px;
        background-color: var(--primary);
        transition: var(--transition);
    }

    .nav-link:hover::after,
    .nav-link.active::after {
        width: 100%;
    }

    .nav-link i {
        font-size: 1rem;
        width: 1rem;
        text-align: center;
    }

    /* Dropdown menu for jobs */
    .has-dropdown {
        position: relative;
        margin-top: 10px;
     
    }

    .has-dropdown > a {
        display: flex;
        align-items: center;
        gap: 0.5rem;
        text-decoration:  none;
    }

    .has-dropdown ul {
        position: absolute;
        top: calc(100% + 0.5rem);
        left: 0;
        background: var(--white);
        min-width: 220px;
        box-shadow: var(--shadow-lg);
        border-radius: var(--radius-md);
        padding: 0.5rem 0;
        z-index: 100;
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px);
        transition: var(--transition);
        border: 1px solid var(--gray-200);
        list-style-type: none;
      
    }

    .has-dropdown:hover ul {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .has-dropdown ul li a {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1.25rem;
        color: var(--text);
        text-decoration: none;
        transition: var(--transition-fast);
    }

    .has-dropdown ul li a:hover {
        background-color: var(--primary-light);
        color: var(--primary);
        padding-left: 1.5rem;
    }

    .has-dropdown ul li a i {
        width: 1rem;
        text-align: center;
        color: var(--primary);
    }

    /* User Dropdown */
    .user-dropdown {
        position: relative;
    }

    .user-profile {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.5rem 0.75rem 0.5rem 0.5rem;
        border-radius: var(--radius-full);
        cursor: pointer;
        transition: var(--transition-fast);
    }

    .user-profile:hover {
        background-color: var(--gray-100);
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary) 0%, var(--accent) 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1rem;
        font-weight: 600;
        flex-shrink: 0;
    }

    .user-name {
        font-weight: 500;
        font-size: 0.9375rem;
        white-space: nowrap;
        max-width: 150px;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .dropdown-menu {
        position: absolute;
        right: 0;
        top: calc(100% + 0.5rem);
        background: var(--white);
        min-width: 240px;
        box-shadow: var(--shadow-lg);
        border-radius: var(--radius-md);
        padding: 0.5rem 0;
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transform: translateY(10px);
        transition: var(--transition);
        border: 1px solid var(--gray-200);
        list-style-type:  none;
    }

    .user-dropdown.active .dropdown-menu {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .dropdown-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1.5rem;
        color: var(--text);
        text-decoration: none;
        transition: var(--transition-fast);
    }

    .dropdown-item:hover {
        background-color: var(--primary-light);
        color: var(--primary);
        padding-left: 1.75rem;
    }

    .dropdown-item i {
        width: 1rem;
        text-align: center;
        color: var(--primary);
    }

    .dropdown-divider {
        height: 1px;
        background-color: var(--gray-200);
        margin: 0.5rem 0;
    }

    /* Auth Buttons */
    .auth-buttons {
        display: flex;
        gap: 1rem;
        align-items: center;
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        padding: 0.625rem 1.5rem;
        border-radius: var(--radius-md);
        font-weight: 500;
        font-size: 0.9375rem;
        text-decoration: none;
        cursor: pointer;
        transition: var(--transition);
        white-space: nowrap;
        border: none;
        outline: none;
    }

    .btn-outline {
        border: 1px solid var(--primary);
        color: var(--primary);
        background: transparent;
    }

    .btn-outline:hover {
        background-color: var(--primary-light);
        box-shadow: var(--shadow-sm);
    }

    .btn-primary {
        background-color: var(--primary);
        color: var(--white);
        box-shadow: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
    }

    .btn-primary:hover {
        background-color: var(--primary-hover);
        box-shadow: var(--shadow);
        transform: translateY(-1px);
    }

    /* Badge */
    .badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1;
        color: white;
        background-color: var(--accent);
        border-radius: var(--radius-full);
        margin-left: 0.5rem;
        vertical-align: middle;
    }

    /* Responsive */
    @media (max-width: 1200px) {
        .header-container {
            padding: 0 1.5rem;
        }
    }

    @media (max-width: 1024px) {
        .header-container {
            padding: 0 1.25rem;
        }
        
        .nav-menu {
            gap: 1rem;
        }
        
        .user-name {
            max-width: 100px;
        }
    }

    @media (max-width: 768px) {
        .header-container {
            flex-wrap: wrap;
            height: auto;
            padding: 1rem;
            gap: 1rem;
        }
        
        nav {
            order: 3;
            width: 100%;
            margin-top: 0.5rem;
        }
        
        .nav-menu {
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.5rem 1rem;
        }
        
        .nav-link {
            padding: 0.5rem 0;
            font-size: 0.875rem;
        }
        
        .auth-buttons {
            margin-left: auto;
        }
        
        .has-dropdown ul {
            left: -100%;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }
    }

    @media (max-width: 480px) {
        .logo-text {
            display: none;
        }
        
        .btn span {
            display: none;
        }
        
        .btn i {
            margin: 0;
        }
        
        .auth-buttons {
            gap: 0.5rem;
        }
    }
</style>
</head>
<body>
    <header>
        <div class="header-container">
            <a href="index.php" class="logo">
                <span class="logo-icon">👨‍💻</span>
                <span>JobsIT</span>
            </a>

            <nav>
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="<?= htmlspecialchars($role === 'sinh_vien' ? 'sinhvien.php' : ($role === 'nha_tuyen_dung' ? 'nhatuyendung.php' : 'index.php')) ?>" class="nav-link">
                            <i class="fas fa-home"></i>
                            <span>Trang chủ</span>
                        </a>
                    </li>
                   <li class="has-dropdown">
            <a href="danhsachvieclam.php"><i class="fas fa-briefcase"></i> Việc làm</a>
            <ul>
              <li><a href="toanthoigian.php"><i class="fas fa-business-time"></i> Toàn thời gian</a></li>
              <li><a href="banthoigian.php"><i class="fas fa-clock"></i> Bán thời gian</a></li>
              <li><a href="thuctap.php"><i class="fas fa-user-graduate"></i> Thực tập</a>
              </li>
              <li><a href="freelance.php"><i class="fas fa-user-tie"></i> Làm việc từ xa</a></li>

            </ul>
          </li>
                    <li class="nav-item">
                        <a href="hoc_tap.php" class="nav-link">
                            <i class="fas fa-book"></i>
                            <span>Học tập</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="tainguyen.php" class="nav-link">
                            <i class="fas fa-folder-open"></i>
                            <span>Tài nguyên</span>
                        </a>
                    </li>
                </ul>
            </nav>

            <div class="auth-buttons">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php if ($role === 'sinh_vien' || $role === 'nha_tuyen_dung'): ?>
                        <div class="user-dropdown" id="userDropdown">
                            <div class="user-profile" id="userProfile">
                                <div class="user-avatar">
                                    <?= substr(trim($role === 'sinh_vien' ? ($_SESSION['ho_ten'] ?? 'SV') : ($_SESSION['ten_cong_ty'] ?? 'NTD')), 0, 1) ?>
                                </div>
                                <span class="user-name">
                                    <?= htmlspecialchars($role === 'sinh_vien' ? ($_SESSION['ho_ten'] ?? 'Sinh viên') : ($_SESSION['ten_cong_ty'] ?? 'Nhà tuyển dụng')) ?>
                                </span>
                                <i class="fas fa-chevron-down"></i>
                            </div>
                            <ul class="dropdown-menu">
                                <li>
                                    <a href="<?= htmlspecialchars($role === 'sinh_vien' ? 'profileSV.php' : 'hoso.php') ?>" class="dropdown-item">
                                        <i class="fas fa-user"></i>
                                        <span>Hồ sơ</span>
                                    </a>
                                </li>
                                <?php if ($role === 'sinh_vien'): ?>
                                    <li>
                                        <a href="viec_lam_da_luu.php" class="dropdown-item">
                                            <i class="fas fa-bookmark"></i>
                                            <span>Đã lưu</span>
                                        </a>
                                    </li>
                                <?php elseif ($role === 'nha_tuyen_dung'): ?>
                                    <li>
                                        <a href="ung_vien_da_luu.php" class="dropdown-item">
                                            <i class="fas fa-users"></i>
                                            <span>Ứng viên đã lưu</span>
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li>
                                    <a href="logout.php" class="dropdown-item">
                                        <i class="fas fa-sign-out-alt"></i>
                                        <span>Đăng xuất</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="dangnhap.php" class="btn btn-outline">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Đăng nhập</span>
                    </a>
                    <a href="dangky.php" class="btn btn-primary">
                        <i class="fas fa-user-plus"></i>
                        <span>Đăng ký</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const dropdown = document.getElementById('userDropdown');
            const profile = document.getElementById('userProfile');
            
            if (dropdown && profile) {
                // Toggle menu khi click
                profile.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dropdown.classList.toggle('active');
                });
                
                // Đóng menu khi click ra ngoài
                document.addEventListener('click', function(e) {
                    if (!dropdown.contains(e.target)) {
                        dropdown.classList.remove('active');
                    }
                });
                
                // Đóng menu khi click vào item
                const items = dropdown.querySelectorAll('.dropdown-item');
                items.forEach(item => {
                    item.addEventListener('click', function() {
                        dropdown.classList.remove('active');
                    });
                });
            }
        });
    </script>
</body>
</html>
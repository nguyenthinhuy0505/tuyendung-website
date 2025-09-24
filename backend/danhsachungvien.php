<?php
session_start();
require_once 'connect.php';
require_once 'auth.php';
// Chặn người không phải nhà tuyển dụng truy cập
require_role(['nha_tuyen_dung']);

// Kiểm tra nếu chưa có tên công ty trong session thì lấy từ DB
if (!isset($_SESSION['ten_cong_ty'])) {
    $stmt = $conn->prepare("SELECT ten_cong_ty FROM cong_ty WHERE nguoi_dung_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $company = $result->fetch_assoc();
        $_SESSION['ten_cong_ty'] = $company['ten_cong_ty'];
    } else {
        $_SESSION['ten_cong_ty'] = "Tài khoản công ty";
    }

    $stmt->close();
  }

// 2. XỬ LÝ LƯU ỨNG VIÊN
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] == 'save_candidate') {
        header('Content-Type: application/json');
        
        if (!isset($_POST['ho_so_id'])) {
            echo json_encode(['success' => false, 'message' => 'Thiếu thông tin ứng viên']);
            exit();
        }
        
        $hoSoId = (int)$_POST['ho_so_id'];
        $nhaTuyenDungId = $_SESSION['user_id'];
        
        try {
            // Kiểm tra xem đã lưu ứng viên này chưa
            $checkSql = "SELECT id FROM luu_ung_vien WHERE nha_tuyen_dung_id = ? AND ho_so_id = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("ii", $nhaTuyenDungId, $hoSoId);
            $checkStmt->execute();
            $checkStmt->store_result();
            
            if ($checkStmt->num_rows > 0) {
                // Nếu đã lưu thì xóa
                $deleteSql = "DELETE FROM luu_ung_vien WHERE nha_tuyen_dung_id = ? AND ho_so_id = ?";
                $deleteStmt = $conn->prepare($deleteSql);
                $deleteStmt->bind_param("ii", $nhaTuyenDungId, $hoSoId);
                $deleteStmt->execute();
                echo json_encode(['success' => true, 'saved' => false, 'message' => 'Đã bỏ lưu ứng viên']);
            } else {
                // Nếu chưa lưu thì thêm mới
                $insertSql = "INSERT INTO luu_ung_vien (nha_tuyen_dung_id, ho_so_id, ngay_luu) VALUES (?, ?, NOW())";
                $insertStmt = $conn->prepare($insertSql);
                $insertStmt->bind_param("ii", $nhaTuyenDungId, $hoSoId);
                $insertStmt->execute();
                echo json_encode(['success' => true, 'saved' => true, 'message' => 'Đã lưu ứng viên']);
            }
        } catch(Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Lỗi: ' . $e->getMessage()]);
        }
        exit();
    }
    
    // Xử lý tìm kiếm
    if (isset($_POST['search'])) {
        $searchTerm = $conn->real_escape_string($_POST['search']);
        $nhaTuyenDungId = $_SESSION['user_id'];
        
        $query = "SELECT 
                    ut.id AS ung_tuyen_id,
                    ut.ngay_ung_tuyen,
                    ut.trang_thai,
                    ut.link_CV,
                    
                    hs.id AS ho_so_id,
                    hs.ho_ten,
                    hs.anh_dai_dien,
                    hs.so_dien_thoai,
                    hs.email,
                    
                    vl.tieu_de,
                    vl.vi_tri,
                    
                    ct.ten_cong_ty,
                    ct.logo_url
                  FROM ung_tuyen ut
                  JOIN ho_so hs ON ut.ho_so_id = hs.id
                  JOIN viec_lam vl ON ut.viec_lam_id = vl.id
                  JOIN cong_ty ct ON vl.cong_ty_id = ct.id
                  WHERE ct.nguoi_dung_id = ? 
                  AND (hs.ho_ten LIKE '%$searchTerm%' OR hs.email LIKE '%$searchTerm%' OR vl.vi_tri LIKE '%$searchTerm%')
                  ORDER BY ut.ngay_ung_tuyen DESC";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $nhaTuyenDungId);
        $stmt->execute();
        $result = $stmt->get_result();
        $applications = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}

// 3. LẤY DANH SÁCH ỨNG VIÊN ĐÃ LƯU
$saved_candidates = [];
$savedStmt = $conn->prepare("SELECT ho_so_id FROM luu_ung_vien WHERE nha_tuyen_dung_id = ?");
$savedStmt->bind_param("i", $_SESSION['user_id']);
$savedStmt->execute();
$savedResult = $savedStmt->get_result();
while ($row = $savedResult->fetch_assoc()) {
    $saved_candidates[] = $row['ho_so_id'];
}

// 4. LẤY DANH SÁCH ỨNG TUYỂN (nếu không có tìm kiếm)
if (!isset($applications)) {
    $query = "SELECT 
                ut.id AS ung_tuyen_id,
                ut.ngay_ung_tuyen,
                ut.trang_thai,
                ut.link_CV,
                
                hs.id AS ho_so_id,
                hs.ho_ten,
                hs.anh_dai_dien,
                hs.so_dien_thoai,
                hs.email,
                
                vl.tieu_de,
                vl.vi_tri,
                
                ct.ten_cong_ty,
                ct.logo_url
              FROM ung_tuyen ut
              JOIN ho_so hs ON ut.ho_so_id = hs.id
              JOIN viec_lam vl ON ut.viec_lam_id = vl.id
              JOIN cong_ty ct ON vl.cong_ty_id = ct.id
              WHERE ct.nguoi_dung_id = ?
              ORDER BY ut.ngay_ung_tuyen DESC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $applications = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Ứng tuyển | JobsIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4361ee;
            --primary-dark: #3a0ca3;
            --secondary-color: #7209b7;
            --accent-color: #f72585;
            --light-color: #f8f9fa;
            --dark-color: #212529;
            --text-color: #495057;
            --border-radius: 10px;
            --box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            --transition: all 0.3s ease;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fb;
            color: var(--text-color);
        }
        
        .navbar {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .search-container {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .search-box {
            position: relative;
        }
        
        .search-box input {
            padding-left: 3rem;
            border-radius: 50px;
            border: 1px solid #e0e0e0;
            height: 50px;
            box-shadow: none;
            transition: var(--transition);
        }
        
        .search-box input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }
        
        .search-box i {
            position: absolute;
            left: 1.5rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
        }
        
        .candidate-card {
            background-color: white;
            border-radius: var(--border-radius);
            border: none;
            box-shadow: var(--box-shadow);
            transition: var(--transition);
            overflow: hidden;
            padding :20px;
            height: 100%;
        }
        
        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
        }
        
        .candidate-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }
        
        .status-badge {
            font-size: 0.75rem;
            padding: 0.35rem 0.8rem;
            border-radius: 50px;
            font-weight: 600;
        }
        
        .badge-applied {
            background-color: #fff3cd;
            color: #856404;
        }
        
        .badge-interview {
            background-color: #d4edda;
            color: #155724;
        }
        
        .badge-rejected {
            background-color: #f8d7da;
            color: #721c24;
        }
        
        .company-logo {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            object-fit: contain;
            border: 1px solid #eee;
            padding: 2px;
            background: white;
        }
        
        .save-btn {
            background-color: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
            border: none;
            border-radius: 50px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .save-btn:hover {
            background-color: rgba(67, 97, 238, 0.2);
        }
        
        .save-btn.saved {
            background-color: rgba(247, 37, 133, 0.1);
            color: var(--accent-color);
        }
        
        .save-btn.saved:hover {
            background-color: rgba(247, 37, 133, 0.2);
        }
        
        .contact-btn {
            background-color: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            border-radius: 50px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .contact-btn:hover {
            background-color: var(--primary-color);
            color: white;
        }
        
        .view-cv-btn {
            background-color: var(--primary-color);
            color: white;
            border-radius: 50px;
            padding: 0.5rem 1.25rem;
            font-weight: 500;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
        }
        
        .view-cv-btn:hover {
            background-color: var(--primary-dark);
            color: white;
            transform: translateY(-2px);
        }
        
        .no-candidates {
            background-color: white;
            border-radius: var(--border-radius);
            padding: 3rem;
            text-align: center;
            box-shadow: var(--box-shadow);
        }
        
        .no-candidates i {
            font-size: 3rem;
            color: #adb5bd;
            margin-bottom: 1rem;
        }
        
        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--dark-color);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            z-index: 1000;
            opacity: 0;
            transform: translateY(20px);
            transition: all 0.3s ease;
        }
        
        .toast-notification.show {
            opacity: 1;
            transform: translateY(0);
        }
        
        @media (max-width: 768px) {
            .candidate-avatar {
                width: 50px;
                height: 50px;
            }
            
            .action-buttons {
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .save-btn, .contact-btn, .view-cv-btn {
                width: 100%;
                justify-content: center;
            }
        }
          header {
      background-color: white;
      box-shadow: var(--shadow-sm);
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
      color: var(--primary);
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
      color: var(--text-primary);
      font-weight: 500;
      padding: 0.5rem 1rem;
      border-radius: var(--radius-sm);
      transition: var(--transition);
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    nav ul li a:hover {
      color: var(--primary);
      background-color: rgba(67, 97, 238, 0.05);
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
      box-shadow: var(--shadow-lg);
      border-radius: var(--radius-md);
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
      border-radius: var(--radius-sm);
      font-weight: 500;
      text-decoration: none;
      transition: var(--transition);
      gap: 0.5rem;
      white-space: nowrap;
      font-size: 0.95rem;
    }

    .btn-primary {
      background-color: var(--primary);
      color: white;
      border: 1px solid var(--primary);
    }

    .btn-primary:hover {
      background-color: var(--primary-dark);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .btn-outline {
      background-color: transparent;
      color: var(--primary);
      border: 1px solid var(--primary);
    }

    .btn-outline:hover {
      background-color: rgba(67, 97, 238, 0.05);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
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
      background-color: rgba(67, 97, 238, 0.1);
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

    .user-dropdown .dropdown-menu li a {
      text-decoration: none;
    }

    .user-dropdown .dropdown-menu a {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.75rem 1.5rem;
      color: var(--dark-color);
      transition: var(--transition);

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
            <?= htmlspecialchars($_SESSION['ten_cong_ty']) ?>
          </a>
          <ul class="dropdown-menu">
            <li><a href="profileSV.php"><i class="fas fa-user"></i> Hồ sơ</a></li>
            <li><a href="ung_vien_da_luu.php"><i class="fas fa-bookmark"></i> Đã lưu</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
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

    <!-- Main Content -->
    <div class="container py-5">
        <div class="search-container">
            <h4 class="mb-4"><i class="fas fa-search me-2"></i>Tìm kiếm ứng viên</h4>
            <form method="POST" class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="form-control" placeholder="Tìm theo tên, email, vị trí..." value="<?= $_POST['search'] ?? '' ?>">
                <button type="submit" class="btn btn-primary position-absolute end-0 top-0 h-100" style="border-radius: 0 50px 50px 0">
                    <i class="fas fa-search me-1"></i> Tìm kiếm
                </button>
            </form>
        </div>
        
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">
                <i class="fas fa-users me-2"></i>Danh sách ứng tuyển
                <span class="badge bg-primary ms-2"><?= count($applications) ?></span>
            </h4>
            <div class="dropdown">
                <button class="btn btn-outline-secondary dropdown-toggle" type="button" id="filterDropdown" data-bs-toggle="dropdown">
                    <i class="fas fa-filter me-1"></i>Lọc theo trạng thái
                </button>
                <ul class="dropdown-menu">
                    <li><a class="dropdown-item" href="?status=all">Tất cả</a></li>
                    <li><a class="dropdown-item" href="?status=applied">Đã ứng tuyển</a></li>
                    <li><a class="dropdown-item" href="?status=interview">Phỏng vấn</a></li>
                    <li><a class="dropdown-item" href="?status=rejected">Bị loại</a></li>
                </ul>
            </div>
        </div>
        
        <?php if (!empty($applications)): ?>
            <div class="row g-4">
                <?php foreach ($applications as $app): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="candidate-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div class="d-flex align-items-center">
                                    <img src="<?= htmlspecialchars($app['anh_dai_dien'] ?: 'https://ui-avatars.com/api/?name='.urlencode($app['ho_ten']).'&background=random') ?>" 
                                         class="candidate-avatar me-3" alt="Avatar">
                                    <div>
                                        <h5 class="mb-1"><?= htmlspecialchars($app['ho_ten']) ?></h5>
                                        <small class="text-muted"><?= htmlspecialchars($app['email']) ?></small>
                                    </div>
                                </div>
                                <span class="status-badge badge-<?= 
                                    $app['trang_thai'] == 'đã ứng tuyển' ? 'applied' : 
                                    ($app['trang_thai'] == 'phỏng vấn' ? 'interview' : 'rejected') ?>">
                                    <?= htmlspecialchars($app['trang_thai']) ?>
                                </span>
                            </div>
                            
                            <div class="d-flex align-items-center mb-3">
                                <img src="<?= htmlspecialchars($app['logo_url'] ?: 'https://via.placeholder.com/40') ?>" 
                                     class="company-logo me-2" alt="Logo công ty">
                                <div>
                                    <h6 class="mb-0"><?= htmlspecialchars($app['tieu_de']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($app['ten_cong_ty']) ?></small>
                                </div>
                            </div>
                            
                            <div class="d-flex justify-content-between mb-4">
                                <small class="text-muted">
                                    <i class="fas fa-briefcase me-1"></i> <?= htmlspecialchars($app['vi_tri']) ?>
                                </small>
                                <small class="text-muted">
                                    <i class="fas fa-calendar-alt me-1"></i> <?= date('d/m/Y', strtotime($app['ngay_ung_tuyen'])) ?>
                                </small>
                            </div>
                            
                            <div class="action-buttons d-flex gap-2 flex-wrap">
                                <?php if (!empty($app['link_CV'])): ?>
                                <a href="<?= htmlspecialchars($app['link_CV']) ?>" class="view-cv-btn" target="_blank">
                                    <i class="fas fa-file-pdf"></i> Xem CV
                                </a>
                                <?php endif; ?>
                                
                                <button class="contact-btn" data-bs-toggle="modal" data-bs-target="#contactModal"
                                        data-email="<?= htmlspecialchars($app['email']) ?>"
                                        data-phone="<?= htmlspecialchars($app['so_dien_thoai']) ?>">
                                    <i class="fas fa-envelope"></i> Liên hệ
                                </button>
                                
                                <button class="save-btn <?= in_array($app['ho_so_id'], $saved_candidates) ? 'saved' : '' ?>" 
                                        data-ho-so-id="<?= $app['ho_so_id'] ?>">
                                    <i class="fas fa-bookmark"></i>
                                    <?= in_array($app['ho_so_id'], $saved_candidates) ? 'Đã lưu' : 'Lưu' ?>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-candidates">
                <i class="fas fa-user-slash"></i>
                <h4 class="mb-3">Không tìm thấy ứng viên nào</h4>
                <p class="text-muted mb-4">Hiện chưa có ứng viên nào ứng tuyển vào vị trí của bạn</p>
                <a href="dang_viec.php" class="btn btn-primary">
                    <i class="fas fa-plus me-1"></i> Đăng việc mới
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- Contact Modal -->
    <div class="modal fade" id="contactModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Liên hệ ứng viên</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="text" class="form-control" id="modalEmail" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Số điện thoại</label>
                        <input type="text" class="form-control" id="modalPhone" readonly>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="#" class="btn btn-primary" id="modalEmailBtn">
                        <i class="fas fa-envelope me-1"></i> Gửi email
                    </a>
                    <a href="#" class="btn btn-success" id="modalPhoneBtn">
                        <i class="fas fa-phone me-1"></i> Gọi điện
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Khởi tạo modal liên hệ
        const contactModal = new bootstrap.Modal(document.getElementById('contactModal'));
        const modalEmail = document.getElementById('modalEmail');
        const modalPhone = document.getElementById('modalPhone');
        const modalEmailBtn = document.getElementById('modalEmailBtn');
        const modalPhoneBtn = document.getElementById('modalPhoneBtn');
        
        // Xử lý khi click nút liên hệ
        document.querySelectorAll('.contact-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const email = this.getAttribute('data-email');
                const phone = this.getAttribute('data-phone');
                
                modalEmail.value = email;
                modalPhone.value = phone;
                modalEmailBtn.href = `mailto:${email}`;
                modalPhoneBtn.href = `tel:${phone}`;
            });
        });
        
        // Xử lý nút lưu ứng viên
        document.querySelectorAll('.save-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const hoSoId = this.getAttribute('data-ho-so-id');
                const isSaved = this.classList.contains('saved');
                const icon = this.querySelector('i');
                const text = this.querySelector('span');
                
                // Hiệu ứng loading
                this.disabled = true;
                icon.classList.replace('fas', 'fa-spinner', 'fa-spin');
                icon.classList.replace('far', 'fa-spinner', 'fa-spin');
                
                fetch(window.location.href, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=save_candidate&ho_so_id=${hoSoId}`
                })
                .then(response => {
                    if (!response.ok) throw new Error('Network response was not ok');
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        // Cập nhật giao diện
                        if (data.saved) {
                            this.classList.add('saved');
                            icon.classList.replace('fa-spinner', 'fas', 'fa-bookmark');
                            if (text) text.textContent = 'Đã lưu';
                        } else {
                            this.classList.remove('saved');
                            icon.classList.replace('fa-spinner', 'far', 'fa-bookmark');
                            if (text) text.textContent = 'Lưu';
                        }
                        
                        // Hiển thị thông báo
                        showToast(data.message);
                    } else {
                        alert(data.message || 'Có lỗi xảy ra');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Lỗi kết nối, vui lòng thử lại');
                })
                .finally(() => {
                    this.disabled = false;
                });
            });
        });
        
        // Hiển thị thông báo toast
        function showToast(message) {
            const toast = document.createElement('div');
            toast.className = 'toast-notification';
            toast.innerHTML = `
                <div class="d-flex align-items-center">
                    <i class="fas fa-check-circle me-2"></i>
                    <span>${message}</span>
                </div>
            `;
            document.body.appendChild(toast);
            
            setTimeout(() => {
                toast.classList.add('show');
            }, 10);
            
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => {
                    toast.remove();
                }, 300);
            }, 3000);
        }
    });
    </script>
</body>
</html>
<?php
session_start([
    'cookie_lifetime' => 86400,
    'cookie_secure'   => true,
    'cookie_httponly' => true,
    'use_strict_mode' => true
]);

require_once 'connect.php';
require __DIR__ . '/../vendor/autoload.php';

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'nhuy90331@gmail.com'); // Nên đưa vào biến môi trường
define('SMTP_PASSWORD', 'hborczshanttwuba');   // Nên đưa vào biến môi trường
define('EMAIL_FROM', 'no-reply@jobsit.com');
define('EMAIL_FROM_NAME', 'Jobs IT');

// Khởi tạo CSRF Token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Hàm gửi email với xử lý lỗi chi tiết
function sendContactEmail($candidateEmail, $candidateName, $subject, $message) {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    
    try {
        // Cấu hình SMTP với debug
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = function($str, $level) {
            error_log("SMTP Level $level: $str");
        };
        
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
        $mail->addAddress($candidateEmail, $candidateName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = nl2br(htmlspecialchars($message));
        $mail->AltBody = strip_tags($message);

        if (!$mail->send()) {
            throw new Exception("Gửi mail thất bại: " . $mail->ErrorInfo);
        }
        return true;
    } catch (Exception $e) {
        error_log("PHPMailer Exception: " . $e->getMessage());
        return false;
    }
}

// Kiểm tra đăng nhập và quyền truy cập
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] != 'nha_tuyen_dung') {
    header("HTTP/1.1 403 Forbidden");
    exit(json_encode(['success' => false, 'message' => 'Truy cập bị từ chối']));
}

// Xử lý AJAX ACTIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    header("Access-Control-Allow-Origin: ".$_SERVER['HTTP_ORIGIN']);
    header("Access-Control-Allow-Credentials: true");
    
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        
        // Kiểm tra CSRF Token
        if (empty($input['csrf_token']) || $input['csrf_token'] !== $_SESSION['csrf_token']) {
            throw new Exception('Token bảo mật không hợp lệ');
        }

        switch ($input['action'] ?? '') {
            case 'unsave_candidate':
                // Xử lý bỏ lưu ứng viên
                $hoSoId = (int)($input['ho_so_id'] ?? 0);
                $nhaTuyenDungId = (int)$_SESSION['user_id'];
                
                $deleteSql = "DELETE FROM luu_ung_vien WHERE nha_tuyen_dung_id = ? AND ho_so_id = ?";
                $deleteStmt = $conn->prepare($deleteSql);
                $deleteStmt->bind_param("ii", $nhaTuyenDungId, $hoSoId);
                
                if (!$deleteStmt->execute()) {
                    throw new Exception('Lỗi cơ sở dữ liệu');
                }
                
                echo json_encode(['success' => true, 'message' => 'Đã bỏ lưu ứng viên']);
                break;
                
            case 'send_contact':
                // Validate dữ liệu đầu vào
                $required = ['ho_so_id', 'tieu_de', 'noi_dung', 'duong_dan', 'email', 'ho_ten'];
                foreach ($required as $field) {
                    if (empty($input[$field])) {
                        throw new Exception("Thiếu trường bắt buộc: $field");
                    }
                }

                // Validate email
                if (!filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Email không hợp lệ');
                }

                // Validate URL bản đồ
                if (!filter_var($input['duong_dan'], FILTER_VALIDATE_URL) || 
                    !preg_match('/maps|google|bing|apple/i', $input['duong_dan'])) {
                    throw new Exception('Đường dẫn bản đồ không hợp lệ');
                }

                // Kiểm tra ứng viên tồn tại
                $checkSql = "SELECT id FROM ho_so WHERE id = ?";
                $checkStmt = $conn->prepare($checkSql);
                $checkStmt->bind_param("i", $input['ho_so_id']);
                $checkStmt->execute();
                
                if (!$checkStmt->get_result()->num_rows) {
                    throw new Exception('Ứng viên không tồn tại');
                }

                // Gửi email
                $fullContent = $input['noi_dung'] . "\n\nĐịa chỉ công ty: " . $input['duong_dan'];
                $emailSent = sendContactEmail(
                    $input['email'],
                    $input['ho_ten'],
                    $input['tieu_de'],
                    $fullContent
                );

                if (!$emailSent) {
                    throw new Exception('Gửi email thất bại');
                }

                // Lưu thông báo
                $insertSql = "INSERT INTO thong_bao (nguoi_dung_id, tieu_de, noi_dung, duong_dan, ngay_tao) 
                              VALUES (?, ?, ?, ?, NOW())";
                $stmt = $conn->prepare($insertSql);
                $duongDan = 'profileSV.php?id=' . (int)$input['ho_so_id'];
                $stmt->bind_param("isss", $input['ho_so_id'], $input['tieu_de'], $fullContent, $duongDan);
                
                if (!$stmt->execute()) {
                    throw new Exception('Lỗi khi lưu thông báo');
                }

                echo json_encode([
                    'success' => true,
                    'message' => 'Đã gửi thông báo thành công'
                ]);
                break;
                
            default:
                throw new Exception('Hành động không hợp lệ');
        }
    } catch(Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'token' => $_SESSION['csrf_token'] // Debug
        ]);
    }
    exit();
}

// Lấy danh sách ứng viên đã lưu
$user_id = (int)$_SESSION['user_id'];
$saved_candidates = [];

try {
    $query = "SELECT 
                hs.id AS ho_so_id,
                hs.ho_ten,
                hs.anh_dai_dien,
                hs.email,
                hs.so_dien_thoai,
                
                luv.ngay_luu,
                luv.ghi_chu
              FROM luu_ung_vien luv
              JOIN ho_so hs ON luv.ho_so_id = hs.id
              WHERE luv.nha_tuyen_dung_id = ?
              ORDER BY luv.ngay_luu DESC";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $saved_candidates = $result->fetch_all(MYSQLI_ASSOC);
} catch(Exception $e) {
    error_log('Database Error: ' . $e->getMessage());
    $saved_candidates = [];
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ứng viên đã lưu | JobsIT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        .candidate-card {
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
            height: 100%;
        }

        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .candidate-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #fff;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .action-btn {
            border-radius: 20px;
            padding: 8px 15px;
            font-size: 14px;
        }

        .contact-btn {
            border: 1px solid #4361ee;
            color: #4361ee;
        }

        .contact-btn:hover {
            background-color: #4361ee;
            color: white;
        }

        .unsave-btn {
            background-color: rgba(220, 53, 69, 0.1);
            color: #dc3545;
        }

        .unsave-btn:hover {
            background-color: rgba(220, 53, 69, 0.2);
        }

        .note-box {
            background-color: #fff8e1;
            border-left: 3px solid #ffc107;
        }

        .toast-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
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
                            <li><a href="freelance.php?loai=fresher"><i class="fas fa-user-tie"></i>Việc làm từ xa</a>
                            </li>

                        </ul>
                    </li>
                    <li><a href="hoc_tap.php"><i class="fas fa-book"></i> Học tập</a></li>
                    <li><a href="tainguyen.php"><i class="fas fa-folder-open"></i> Tài nguyên</a></li>
                </ul>
            </nav>
            <div class="auth-buttons">
                <?php 
    // Kiểm tra đăng nhập
    if(isset($_SESSION['user_id'])): 
      
        // Người dùng là nhà tuyển dụng
        if(isset($_SESSION['user_type']) && $_SESSION['user_type'] === 'nha_tuyen_dung'):
            // Kiểm tra và lấy tên công ty từ CSDL nếu chưa có trong session
            if(!isset($_SESSION['ten_cong_ty'])) {
                require_once 'connect.php';
                $stmt = $conn->prepare("SELECT ten_cong_ty FROM cong_ty WHERE nguoi_dung_id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                if($result->num_rows > 0) {
                    $company = $result->fetch_assoc();
                    $_SESSION['ten_cong_ty'] = $company['ten_cong_ty'];
                } else {
                    $_SESSION['ten_cong_ty'] = 'Tài khoản công ty';
                }
                $stmt->close();
                $conn->close();
            }
    ?>
                <div class="user-dropdown">
                    <a href="#" class="user-profile">
                        <i class="fas fa-user-circle"></i>
                        <?= htmlspecialchars($_SESSION['ten_cong_ty']) ?> <i class="fas fa-caret-down"></i>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a href="hoso.php"><i class="fas fa-user"></i> Hồ sơ</a></li>
                        <li><a href="ung_vien_da_luu.php"><i class="fas fa-bookmark"></i> Đã lưu</a></li>
                        <li><a href="index.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
                    </ul>

                </div>

                <?php endif; ?>

                <?php else: ?>
                <!-- Chưa đăng nhập -->
                <a href="dangnhap.php" class="btn btn-outline">
                    <i class="fas fa-sign-in-alt"></i> Đăng nhập
                </a>
                <a href="dangky.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Đăng ký
                </a>
                <?php endif; ?>
            </div>
    </header>
    <!-- Header giữ nguyên từ bản gốc -->

    <div class="container py-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="mb-0">
                <i class="fas fa-bookmark me-2"></i> Ứng viên đã lưu
                <span class="badge bg-primary ms-2">
                    <?= count($saved_candidates) ?>
                </span>
            </h4>
        </div>

        <?php if (!empty($saved_candidates)): ?>
        <div class="row g-4" id="candidates-container">
            <?php foreach ($saved_candidates as $candidate): ?>
            <div class="col-md-6 col-lg-4 candidate-card" data-id="<?= $candidate['ho_so_id'] ?>">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="d-flex align-items-center">
                            <img src="<?= !empty($candidate['anh_dai_dien']) ? htmlspecialchars($candidate['anh_dai_dien']) : 
                                        'https://ui-avatars.com/api/?name='.urlencode($candidate['ho_ten']).'&background=random' ?>"
                                class="candidate-avatar me-3" alt="Avatar">
                            <div>
                                <h5 class="mb-1">
                                    <?= htmlspecialchars($candidate['ho_ten']) ?>
                                </h5>
                                <small class="text-muted">
                                    <?= htmlspecialchars($candidate['email']) ?>
                                </small>
                            </div>
                        </div>
                        <small class="text-muted">
                            <i class="fas fa-calendar-alt me-1"></i>
                            <?= date('d/m/Y', strtotime($candidate['ngay_luu'])) ?>
                        </small>
                    </div>

                    <div class="mb-3">
                        <h6 class="mb-2">Thông tin:</h6>
                        <ul class="list-unstyled small">
                            <?php if (!empty($candidate['vi_tri_mong_muon'])): ?>
                            <li><i class="fas fa-briefcase me-1"></i>
                                <?= htmlspecialchars($candidate['vi_tri_mong_muon']) ?>
                            </li>
                            <?php endif; ?>
                            <?php if (!empty($candidate['so_dien_thoai'])): ?>
                            <li><i class="fas fa-phone me-1"></i>
                                <?= htmlspecialchars($candidate['so_dien_thoai']) ?>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </div>

                    <?php if (!empty($candidate['ghi_chu'])): ?>
                    <div class="note-box p-3 mb-3 rounded">
                        <h6 class="mb-1"><i class="fas fa-sticky-note me-1"></i> Ghi chú:</h6>
                        <p class="mb-0 small">
                            <?= htmlspecialchars($candidate['ghi_chu']) ?>
                        </p>
                    </div>
                    <?php endif; ?>

                    <div class="d-flex gap-2">
                        <?php if (!empty($candidate['email']) || !empty($candidate['so_dien_thoai'])): ?>
                        <button class="btn contact-btn action-btn" data-bs-toggle="modal" data-bs-target="#contactModal"
                            data-ho-so-id="<?= $candidate['ho_so_id'] ?>"
                            data-ho-ten="<?= htmlspecialchars($candidate['ho_ten']) ?>"
                            data-email="<?= htmlspecialchars($candidate['email']) ?>"
                            data-phone="<?= htmlspecialchars($candidate['so_dien_thoai']) ?>">
                            <i class="fas fa-envelope me-1"></i> Liên hệ
                        </button>
                        <?php endif; ?>

                        <button class="btn unsave-btn action-btn" data-ho-so-id="<?= $candidate['ho_so_id'] ?>">
                            <i class="fas fa-trash-alt me-1"></i> Bỏ lưu
                        </button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="text-center py-5 bg-white rounded-3">
            <i class="fas fa-bookmark fa-3x text-muted mb-3"></i>
            <h4 class="mb-3">Bạn chưa lưu ứng viên nào</h4>
            <p class="text-muted">Khi bạn lưu ứng viên, họ sẽ xuất hiện tại đây</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal Liên hệ -->
    <div class="modal fade" id="contactModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="fas fa-envelope me-2"></i> Gửi thông báo liên hệ</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"
                        aria-label="Close"></button>
                </div>
                <form id="contactForm">

                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="send_contact">
                    <!-- Giữ nguyên các trường form khác -->
                    <div class="modal-body">
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Người nhận</label>
                                    <input type="text" class="form-control bg-light" id="modalRecipient" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Email ứng viên</label>
                                    <input type="text" class="form-control bg-light" id="modalEmail" readonly>
                                </div>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Số điện thoại</label>
                                    <input type="text" class="form-control bg-light" id="modalPhone" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label fw-bold">Tiêu đề <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" name="tieu_de"
                                        placeholder="Ví dụ: Mời phỏng vấn tại [Tên công ty]" required>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-4">
                            <label class="form-label fw-bold">Đường dẫn định vị công ty <span
                                    class="text-danger">*</span></label>
                            <input type="url" class="form-control" name="duong_dan"
                                placeholder="https://maps.google.com/... hoặc link Google Maps" required>
                            <small class="text-muted">Dán link bản đồ vị trí công ty (Google Maps, Apple
                                Maps...)</small>
                        </div>

                        <div class="form-group mb-4">
                            <label class="form-label fw-bold">Nội dung <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="noi_dung" rows="6"
                                placeholder="Ví dụ: Kính mời anh/chị đến phỏng vấn tại địa chỉ... [thời gian]... [yêu cầu mang theo]..."
                                required></textarea>
                        </div>

                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i> Thông báo sẽ được gửi qua hệ thống và email đến ứng
                            viên kèm thông tin địa chỉ công ty
                        </div>

                        <input type="hidden" name="action" value="send_contact">
                        <input type="hidden" name="ho_so_id" id="modalHoSoId">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">
                            <i class="fas fa-times me-1"></i> Hủy bỏ
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane me-1"></i> Gửi thông báo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrfToken = "<?= $_SESSION['csrf_token'] ?>";
            const contactModal = new bootstrap.Modal('#contactModal');

            // Xử lý liên hệ ứng viên
            document.getElementById('contactForm').addEventListener('submit', async function (e) {
                e.preventDefault();

                // Tạo FormData object từ form
                const formData = new FormData(this);
                formData.append('csrf_token', csrfToken);
                formData.append('action', 'send_contact');

                try {
                    const response = await fetch('ung_vien_da_luu.php', {
                        method: 'POST',
                        body: formData, // Sử dụng FormData thay vì JSON
                        credentials: 'include'
                    });

                    // Kiểm tra response
                    if (!response.ok) {
                        throw new Error('Lỗi máy chủ: ' + response.status);
                    }

                    const data = await response.json();

                    if (!data.success) {
                        throw new Error(data.message || 'Lỗi xử lý yêu cầu');
                    }

                    showToast(data.message);
                    contactModal.hide();
                    this.reset();
                } catch (error) {
                    showToast(error.message, true);
                    console.error('Error:', error);
                }
            });

            // Xử lý bỏ lưu ứng viên
            document.querySelectorAll('.unsave-btn').forEach(btn => {
                btn.addEventListener('click', async function () {
                    if (!confirm('Bạn có chắc muốn bỏ lưu ứng viên này?')) return;

                    const hoSoId = this.dataset.hoSoId;
                    const card = this.closest('.candidate-card');

                    try {
                        const response = await fetch('ung_vien_da_luu.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/x-www-form-urlencoded',
                                'X-Requested-With': 'XMLHttpRequest'
                            },
                            body: `action=unsave_candidate&ho_so_id=${hoSoId}&csrf_token=${csrfToken}`,
                            credentials: 'include'
                        });

                        const data = await response.json();

                        if (!response.ok || !data.success) {
                            throw new Error(data.message || 'Lỗi máy chủ');
                        }

                        showToast(data.message);
                        card.remove();

                        // Cập nhật số lượng
                        const count = document.querySelectorAll('.candidate-card').length;
                        if (count === 0) location.reload();

                    } catch (error) {
                        showToast(error.message, true);
                        console.error('Error:', error);
                    }
                });
            });

            // Hàm hiển thị thông báo
            function showToast(message, isError = false) {
                const toast = document.createElement('div');
                toast.className = `toast-notification alert alert-${isError ? 'danger' : 'success'}`;
                toast.innerHTML = `
                <i class="fas ${isError ? 'fa-exclamation-triangle' : 'fa-check-circle'} me-2"></i>
                ${message}
            `;
                document.body.appendChild(toast);

                setTimeout(() => {
                    toast.remove();
                }, 3000);
            }
        });
    </script>
</body>

</html>
<?php
session_start();

require_once 'connect.php';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
    header("Location: dangnhap.php");
    exit();
}

if (!isset($_GET['id']) || !filter_var($_GET['id'], FILTER_VALIDATE_INT, ['min_range' => 1])) {
    header("Location: index.php");
    exit();
}

$job_id = (int)$_GET['id'];
$user_id = (int)$_SESSION['user_id'];

// Check if already applied
try {
    $check_applied = $conn->prepare("SELECT id FROM ung_tuyen WHERE ho_so_id = ? AND viec_lam_id = ?");
    $check_applied->bind_param("ii", $user_id, $job_id);
    $check_applied->execute();
    
    if ($check_applied->get_result()->num_rows > 0) {
        $_SESSION['message'] = [
            'type' => 'warning',
            'text' => 'Bạn đã ứng tuyển công việc này rồi!'
        ];
        header("Location: xemchitietvieclam.php?id=".$job_id);
        exit();
    }
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['message'] = [
        'type' => 'danger',
        'text' => 'Đã xảy ra lỗi hệ thống'
    ];
    header("Location: index.php");
    exit();
}

// Get job details
try {
    $stmt = $conn->prepare("SELECT v.*, c.ten_cong_ty, c.logo_url 
                          FROM viec_lam v 
                          JOIN cong_ty c ON v.cong_ty_id = c.id 
                          WHERE v.id = ?");
    $stmt->bind_param("i", $job_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $job = $result->fetch_assoc();
    
    if (!$job) {
        header("Location: index.php");
        exit();
    }
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['message'] = [
        'type' => 'danger',
        'text' => 'Đã xảy ra lỗi khi tải thông tin công việc'
    ];
    header("Location: index.php");
    exit();
}

// Get user's public profiles
try {
    $stmt = $conn->prepare("SELECT id, ho_ten, chuyen_nganh, truong_dai_hoc, anh_dai_dien, ngay_tao 
                          FROM ho_so 
                          WHERE nguoi_dung_id = ? AND trang_thai = 'cong_khai'
                          ORDER BY ngay_tao DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $danh_sach_ho_so = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $danh_sach_ho_so = [];
    error_log("Error fetching profiles: " . $e->getMessage());
}

// Process form submission
$thong_bao = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_ung_tuyen'])) {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("<div class='alert alert-danger container mt-4'>Token bảo mật không hợp lệ</div>");
    }

    // Validate profile ID
    $ho_so_id = filter_input(INPUT_POST, 'ho_so_id', FILTER_VALIDATE_INT);
    if (!$ho_so_id || $ho_so_id < 1) {
        $thong_bao = '<div class="alert alert-danger">Vui lòng chọn hồ sơ hợp lệ</div>';
    }

    // Sanitize cover letter
    $thu_gioi_thieu = filter_input(INPUT_POST, 'thu_gioi_thieu', FILTER_SANITIZE_STRING, FILTER_FLAG_NO_ENCODE_QUOTES);
    $thu_gioi_thieu = $thu_gioi_thieu ? trim($thu_gioi_thieu) : '';

    // Validate CV link if provided
    $link_CV = '';
    if (!empty($_POST['link_CV'])) {
        $link_CV = filter_var($_POST['link_CV'], FILTER_VALIDATE_URL);
        if (!$link_CV) {
            $thong_bao = '<div class="alert alert-danger">Link CV không hợp lệ</div>';
        }
    }

    // Proceed if no errors
    if (empty($thong_bao)) {
        try {
            // Verify profile belongs to user and is public
            $stmt = $conn->prepare("SELECT id FROM ho_so WHERE id = ? AND nguoi_dung_id = ? AND trang_thai = 'cong_khai'");
            $stmt->bind_param("ii", $ho_so_id, $user_id);
            $stmt->execute();
            
            if ($stmt->get_result()->num_rows === 0) {
                $thong_bao = '<div class="alert alert-danger">Hồ sơ không hợp lệ hoặc chưa được công khai</div>';
            } else {
                // Check for duplicate application
                $stmt = $conn->prepare("SELECT id FROM ung_tuyen WHERE viec_lam_id = ? AND ho_so_id = ?");
                $stmt->bind_param("ii", $job_id, $ho_so_id);
                $stmt->execute();
                
                if ($stmt->get_result()->num_rows > 0) {
                    $thong_bao = '<div class="alert alert-warning">Bạn đã ứng tuyển vị trí này với hồ sơ này rồi</div>';
                } else {
                    // Insert application
                    $stmt = $conn->prepare("INSERT INTO ung_tuyen 
                                         (viec_lam_id, ho_so_id, thu_gioi_thieu, link_CV, trang_thai, ngay_ung_tuyen) 
                                         VALUES (?, ?, ?, ?, 'đã ứng tuyển', NOW())");
                    $stmt->bind_param("iiss", $job_id, $ho_so_id, $thu_gioi_thieu, $link_CV);
                    
                    if ($stmt->execute()) {
                        $thong_bao = '<div class="alert alert-success">Ứng tuyển thành công!</div>';
                        
                        // Send notification email if needed
                        // sendApplicationEmail($user_id, $job_id);
                    } else {
                        error_log("Application error: " . $stmt->error);
                        $thong_bao = '<div class="alert alert-danger">Lỗi khi ứng tuyển. Vui lòng thử lại sau.</div>';
                    }
                }
            }
        } catch (Exception $e) {
            error_log("Application error: " . $e->getMessage());
            $thong_bao = '<div class="alert alert-danger">Lỗi hệ thống. Vui lòng thử lại sau.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ứng tuyển <?= htmlspecialchars($job['tieu_de']) ?> | <?= htmlspecialchars($job['ten_cong_ty']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        .job-header {
            background: linear-gradient(135deg, #0d6efd 0%, #0b5ed7 100%);
            color: white;
            padding: 2rem;
        }
        .company-logo {
            width: 80px;
            height: 80px;
            object-fit: contain;
            border-radius: 8px;
            border: 2px solid white;
            background: white;
        }
        .profile-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1.25rem;
            margin-bottom: 1rem;
            transition: all 0.2s;
            cursor: pointer;
        }
        .profile-card:hover {
            border-color: #0d6efd;
            box-shadow: 0 0 0 1px #0d6efd;
        }
        .profile-card.selected {
            border: 2px solid #0d6efd;
            background-color: #f0f7ff;
        }
        .profile-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
        }
        .job-info-card {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .divider {
            display: flex;
            align-items: center;
            text-align: center;
            color: #6c757d;
            margin: 1rem 0;
        }
        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            border-bottom: 1px solid #dee2e6;
        }
        .divider::before {
            margin-right: 1rem;
        }
        .divider::after {
            margin-left: 1rem;
        }
        .character-count {
            font-size: 0.8rem;
            color: #6c757d;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="container py-4">
        <div class="card shadow">
            <div class="card-header job-header text-center">
                <div class="d-flex justify-content-center align-items-center">
                    <?php if (!empty($job['logo_url'])): ?>
                        <img src="<?= htmlspecialchars($job['logo_url']) ?>" alt="Logo công ty" class="company-logo me-4">
                    <?php endif; ?>
                    <div>
                        <h2><i class="bi bi-person-badge"></i> Đơn ứng tuyển</h2>
                        <h4 class="mb-0"><?= htmlspecialchars($job['tieu_de']) ?></h4>
                    </div>
                </div>
            </div>
            
            <div class="card-body">
                <?= $thong_bao ?>
                
                <div class="row">
                    <div class="col-md-5">
                        <div class="job-info-card">
                            <h5 class="mb-3"><i class="bi bi-building"></i> Thông tin công việc</h5>
                            
                            <div class="mb-3">
                                <h6 class="text-primary"><?= htmlspecialchars($job['ten_cong_ty']) ?></h6>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-geo-alt me-2"></i>
                                    <span><?= htmlspecialchars($job['dia_diem']) ?></span>
                                </div>
                                <div class="d-flex align-items-center mb-2">
                                    <i class="bi bi-cash-coin me-2"></i>
                                    <span><?= htmlspecialchars($job['muc_luong']) ?></span>
                                </div>
                                <div class="d-flex align-items-center">
                                    <i class="bi bi-clock me-2"></i>
                                    <span>Hạn nộp: <?= date('d/m/Y', strtotime($job['han_nop'])) ?></span>
                                </div>
                            </div>
                            
                            <hr>
                            
                            <div class="mb-2">
                                <strong><i class="bi bi-briefcase me-2"></i>Vị trí:</strong>
                                <span><?= htmlspecialchars($job['vi_tri']) ?></span>
                            </div>
                            <div class="mb-2">
                                <strong><i class="bi bi-person-workspace me-2"></i>Kinh nghiệm:</strong>
                                <span><?= htmlspecialchars($job['kinh_nghiem']) ?></span>
                            </div>
                            <div class="mb-2">
                                <strong><i class="bi bi-card-checklist me-2"></i>Loại công việc:</strong>
                                <span><?= htmlspecialchars($job['loai_viec_lam']) ?></span>
                            </div>
                        </div>
                        
                        <div class="d-grid">
                            <a href="sinhvien.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Quay lại 
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-md-7">
                        <form method="POST" id="applicationForm">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
                            
                            <h5 class="mb-3"><i class="bi bi-file-earmark-person"></i> Chọn hồ sơ ứng tuyển</h5>
                            
                            <?php if (!empty($danh_sach_ho_so)): ?>
                                <div class="mb-4">
                                    <?php foreach ($danh_sach_ho_so as $index => $ho_so): ?>
                                        <label class="profile-card d-block position-relative <?= $index === 0 ? 'selected' : '' ?>">
                                            <input type="radio" name="ho_so_id" value="<?= $ho_so['id'] ?>" 
                                                   class="position-absolute" style="opacity: 0; left: -9999px;" 
                                                   <?= $index === 0 ? 'checked required' : '' ?>>
                                            <div class="d-flex">
                                                <?php if (!empty($ho_so['anh_dai_dien'])): ?>
                                                    <img src="<?= htmlspecialchars($ho_so['anh_dai_dien']) ?>" class="profile-avatar me-3">
                                                <?php else: ?>
                                                    <div class="profile-avatar bg-light text-center d-flex align-items-center justify-content-center me-3">
                                                        <i class="bi bi-person fs-4 text-muted"></i>
                                                    </div>
                                                <?php endif; ?>
                                                <div>
                                                    <h6 class="mb-1"><?= htmlspecialchars($ho_so['ho_ten']) ?></h6>
                                                    <p class="text-muted small mb-1">
                                                        <i class="bi bi-mortarboard"></i> 
                                                        <?= htmlspecialchars($ho_so['chuyen_nganh']) ?> | 
                                                        <?= htmlspecialchars($ho_so['truong_dai_hoc']) ?>
                                                    </p>
                                                    <p class="text-muted small mb-0">
                                                        <i class="bi bi-calendar"></i> 
                                                        Tạo ngày: <?= date('d/m/Y', strtotime($ho_so['ngay_tao'])) ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-warning">
                                    <i class="bi bi-exclamation-triangle"></i> Bạn chưa có hồ sơ nào được duyệt. 
                                    <a href="profileSV.php" class="alert-link fw-bold">Tạo hồ sơ mới</a>
                                </div>
                            <?php endif; ?>
                            
                            <div class="mb-4">
                                <label for="thu_gioi_thieu" class="form-label fw-bold">
                                    <i class="bi bi-envelope-paper"></i> Thư giới thiệu (không bắt buộc)
                                </label>
                                <textarea class="form-control" id="thu_gioi_thieu" name="thu_gioi_thieu" 
                                          rows="6" placeholder="Trình bày ngắn gọn về lý do bạn phù hợp với vị trí này, các kinh nghiệm liên quan..."
                                          maxlength="2000"><?= htmlspecialchars($thu_gioi_thieu ?? '') ?></textarea>
                                <div class="character-count"><span id="charCount">0</span>/2000 ký tự</div>
                            </div>
                            
                            <div class="mb-4">
                                <label class="form-label fw-bold">
                                    <i class="bi bi-file-earmark-pdf"></i> Link CV của bạn
                                </label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-link-45deg"></i></span>
                                    <input type="url" class="form-control" id="link_CV" name="link_CV" 
                                           placeholder="Dán link CV từ Google Drive, OneDrive,..." 
                                           value="<?= htmlspecialchars($link_CV ?? '') ?>">
                                </div>
                                <small class="text-muted">Vui lòng upload CV lên Google Drive, OneDrive,... và dán link tại đây</small>
                            </div>
                            
                            <div class="d-grid">
                                <button type="submit" name="submit_ung_tuyen" class="btn btn-primary btn-lg" <?= empty($danh_sach_ho_so) ? 'disabled' : '' ?>>
                                    <i class="bi bi-send-check"></i> Gửi đơn ứng tuyển
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Profile selection effect
        document.querySelectorAll('.profile-card').forEach(card => {
            card.addEventListener('click', function() {
                document.querySelectorAll('.profile-card').forEach(c => {
                    c.classList.remove('selected');
                });
                this.classList.add('selected');
                this.querySelector('input[type="radio"]').checked = true;
            });
        });
        
        // Character counter for cover letter
        const coverLetter = document.getElementById('thu_gioi_thieu');
        const charCount = document.getElementById('charCount');
        
        coverLetter.addEventListener('input', function() {
            charCount.textContent = this.value.length;
        });
        
        // Initialize character count
        charCount.textContent = coverLetter.value.length;
        
        // Form validation
        document.getElementById('applicationForm').addEventListener('submit', function(e) {
            // Check if profile is selected (shouldn't happen due to required attribute)
            if (document.querySelector('input[name="ho_so_id"]:checked') === null && <?= !empty($danh_sach_ho_so) ? 'true' : 'false' ?>) {
                e.preventDefault();
                alert('Vui lòng chọn ít nhất một hồ sơ để ứng tuyển');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>
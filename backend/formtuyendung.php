<?php
session_start();
require_once 'connect.php';
require_once 'auth.php';
require_role(['nha_tuyen_dung']);



// Lấy thông tin công ty của người tuyển dụng
$company_info = [];
try {
    $stmt = $conn->prepare("SELECT * FROM cong_ty WHERE nguoi_dung_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $company_info = $result->fetch_assoc();
    $stmt->close();
} catch (Exception $e) {
    die("Lỗi khi tải thông tin công ty: " . $e->getMessage());
}

// Xử lý khi submit form
$message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_job'])) {
    // Lấy dữ liệu từ form
    $tieu_de = trim($_POST['tieu_de']);
    $vi_tri = trim($_POST['vi_tri']);
    $mo_ta = trim($_POST['mo_ta']);
    $dia_diem = trim($_POST['dia_diem']);
    $muc_luong = trim($_POST['muc_luong'] ?? '');
    $kinh_nghiem = trim($_POST['kinh_nghiem'] ?? 'Không yêu cầu kinh nghiệm'); // Giá trị mặc định
    $loai_viec_lam = trim($_POST['loai_viec_lam'] ?? 'Toàn thời gian'); // Giá trị mặc định
    $han_nop = trim($_POST['han_nop']);
    $yeu_cau = trim($_POST['yeu_cau'] ?? '');
    $quyen_loi = trim($_POST['quyen_loi'] ?? '');
    
    // Validate dữ liệu
    if (empty($tieu_de) || empty($vi_tri) || empty($mo_ta) || empty($dia_diem) || empty($han_nop)) {
        $message = '<div class="alert alert-danger">Vui lòng điền đầy đủ các trường bắt buộc.</div>';
    } else {
        try {
            // Chuẩn bị câu lệnh INSERT
            $stmt = $conn->prepare("INSERT INTO viec_lam 
                                   (cong_ty_id, tieu_de, vi_tri, mo_ta, dia_diem, 
                                    muc_luong, kinh_nghiem, loai_viec_lam, han_nop, 
                                    ngay_dang, trang_thai, yeu_cau, quyen_loi) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'chờ duyệt', ?, ?)");
            
            $stmt->bind_param("issssssssss", 
                $company_info['id'],
                $tieu_de,
                $vi_tri,
                $mo_ta,
                $dia_diem,
                $muc_luong,
                $kinh_nghiem,
                $loai_viec_lam,
                $han_nop,
                $yeu_cau,
                $quyen_loi
            );
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">Đăng tin tuyển dụng thành công!</div>';
                // Reset form sau khi submit thành công
                $_POST = array();
            } else {
                $message = '<div class="alert alert-danger">Lỗi khi đăng tin tuyển dụng: ' . $stmt->error . '</div>';
            }
            $stmt->close();
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Lỗi hệ thống: ' . $e->getMessage() . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng tin tuyển dụng</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
   <style>
    /* Font chữ và nền tổng thể */
    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f5f7fa;
        color: #333;
        line-height: 1.6;
    }
    
    /* Container chính */
    .job-form {
        max-width: 900px;
        margin: 40px auto;
        padding: 40px;
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 8px 30px rgba(0, 0, 0, 0.08);
        border: 1px solid #e1e5eb;
    }
    
    /* Tiêu đề */
    .job-form h2 {
        color: #2c3e50;
        font-weight: 700;
        margin-bottom: 30px;
        text-align: center;
        position: relative;
        padding-bottom: 15px;
    }
    
    .job-form h2:after {
        content: "";
        position: absolute;
        bottom: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 80px;
        height: 4px;
        background: linear-gradient(90deg, #3498db, #2ecc71);
        border-radius: 2px;
    }
    
    .job-form h2 i {
        margin-right: 10px;
        color: #3498db;
    }
    
    /* Thông tin công ty */
    .company-info {
        background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 30px;
        border-left: 4px solid #3498db;
        display: flex;
        align-items: center;
        transition: all 0.3s ease;
    }
    
    .company-info:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
    }
    
    .company-logo {
        width: 90px;
        height: 90px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        margin-right: 20px;
    }
    
    .company-info h5 {
        color: #2c3e50;
        font-weight: 600;
        margin-bottom: 5px;
    }
    
    .company-info p {
        color: #7f8c8d;
        margin-bottom: 3px;
        font-size: 0.95rem;
    }
    
    .company-info i {
        margin-right: 5px;
        color: #3498db;
    }
    
    /* Form controls */
    .form-control, .form-select {
        padding: 12px 15px;
        border-radius: 8px;
        border: 1px solid #d1d5db;
        transition: all 0.3s ease;
        font-size: 0.95rem;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: #3498db;
        box-shadow: 0 0 0 0.25rem rgba(52, 152, 219, 0.15);
    }
    
    textarea.form-control {
        min-height: 120px;
        resize: vertical;
    }
    
    /* Labels */
    .form-label {
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 8px;
        font-size: 0.95rem;
    }
    
    .form-label.required:after {
        content: " *";
        color: #e74c3c;
    }
    
    /* Nút bấm */
    .btn-primary {
        background: linear-gradient(135deg, #3498db 0%, #2ecc71 100%);
        border: none;
        padding: 12px 25px;
        font-weight: 600;
        border-radius: 8px;
        transition: all 0.3s ease;
        box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
    }
    
    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
        background: linear-gradient(135deg, #2980b9 0%, #27ae60 100%);
    }
    
    .btn-outline-secondary {
        border: 1px solid #d1d5db;
        padding: 12px 25px;
        font-weight: 500;
        border-radius: 8px;
        transition: all 0.3s ease;
    }
    
    .btn-outline-secondary:hover {
        background-color: #f8f9fa;
        border-color: #bdc3c7;
    }
    
    /* Alert */
    .alert {
        border-radius: 8px;
        padding: 15px 20px;
        margin-bottom: 25px;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
        .job-form {
            padding: 25px;
            margin: 20px 15px;
        }
        
        .company-info {
            flex-direction: column;
            text-align: center;
        }
        
        .company-logo {
            margin-right: 0;
            margin-bottom: 15px;
        }
    }
    
    /* Hiệu ứng cho các input */
    .form-group {
        margin-bottom: 20px;
        transition: all 0.3s ease;
    }
    
    .form-group:hover .form-label {
        color: #3498db;
    }
    
    /* Custom checkbox và radio */
    .form-check-input:checked {
        background-color: #3498db;
        border-color: #3498db;
    }
    
    /* Date picker custom */
    input[type="date"] {
        position: relative;
    }
    
    input[type="date"]::-webkit-calendar-picker-indicator {
        background: transparent;
        bottom: 0;
        color: transparent;
        cursor: pointer;
        height: auto;
        left: 0;
        position: absolute;
        right: 0;
        top: 0;
        width: auto;
    }
    
    /* Placeholder styling */
    ::placeholder {
        color: #95a5a6 !important;
        opacity: 1;
    }
    
    /* Animation */
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .job-form {
        animation: fadeIn 0.5s ease-out;
    }
</style>
</head>
<body>
    
    
    <div class="container mb-5">
        <div class="job-form">
            <h2 class="text-center mb-4">
                <i class="bi bi-briefcase-fill"></i> Đăng tin tuyển dụng mới
            </h2>
            
            <?php if (!empty($message)) echo $message; ?>
            
            <!-- Thông tin công ty -->
            <div class="company-info d-flex align-items-center mb-4">
                <?php if (!empty($company_info['logo_url'])): ?>
                    <img src="<?= htmlspecialchars($company_info['logo_url']) ?>" class="company-logo me-3">
                <?php else: ?>
                    <img src="assets/default-company.png" class="company-logo me-3">
                <?php endif; ?>
                <div>
                    <h5 class="mb-1"><?= htmlspecialchars($company_info['ten_cong_ty'] ?? '') ?></h5>
                    <p class="text-muted mb-1"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($company_info['dia_chi'] ?? '') ?></p>
                    <p class="text-muted mb-0"><i class="bi bi-globe"></i> <?= htmlspecialchars($company_info['website'] ?? '') ?></p>
                </div>
            </div>
            
            <form method="POST">
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="tieu_de" class="form-label required">Tiêu đề tuyển dụng</label>
                            <input type="text" class="form-control" id="tieu_de" name="tieu_de" 
                                   value="<?= htmlspecialchars($_POST['tieu_de'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="vi_tri" class="form-label required">Vị trí tuyển dụng</label>
                            <input type="text" class="form-control" id="vi_tri" name="vi_tri" 
                                   value="<?= htmlspecialchars($_POST['vi_tri'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="dia_diem" class="form-label required">Địa điểm làm việc</label>
                            <input type="text" class="form-control" id="dia_diem" name="dia_diem" 
                                   value="<?= htmlspecialchars($_POST['dia_diem'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="muc_luong" class="form-label">Mức lương</label>
                            <input type="text" class="form-control" id="muc_luong" name="muc_luong" 
                                   value="<?= htmlspecialchars($_POST['muc_luong'] ?? '') ?>" placeholder="Ví dụ: 10-15 triệu, Thương lượng...">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="kinh_nghiem" class="form-label">Yêu cầu kinh nghiệm</label>
                            <select class="form-select" id="kinh_nghiem" name="kinh_nghiem">
                                <option value="">-- Chọn --</option>
                                <option value="Không yêu cầu kinh nghiệm" <?= ($_POST['kinh_nghiem'] ?? '') == 'Không yêu cầu kinh nghiệm' ? 'selected' : '' ?>>Không yêu cầu kinh nghiệm</option>
                                <option value="Dưới 1 năm" <?= ($_POST['kinh_nghiem'] ?? '') == 'Dưới 1 năm' ? 'selected' : '' ?>>Dưới 1 năm</option>
                                <option value="1-2 năm" <?= ($_POST['kinh_nghiem'] ?? '') == '1-2 năm' ? 'selected' : '' ?>>1-2 năm</option>
                                <option value="2-5 năm" <?= ($_POST['kinh_nghiem'] ?? '') == '2-5 năm' ? 'selected' : '' ?>>2-5 năm</option>
                                <option value="Trên 5 năm" <?= ($_POST['kinh_nghiem'] ?? '') == 'Trên 5 năm' ? 'selected' : '' ?>>Trên 5 năm</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="loai_viec_lam" class="form-label">Loại việc làm</label>
                            <select class="form-select" id="loai_viec_lam" name="loai_viec_lam">
                                <option value="">-- Chọn --</option>
                                <option value="Toàn thời gian" <?= ($_POST['loai_viec_lam'] ?? '') == 'Toàn thời gian' ? 'selected' : '' ?>>Toàn thời gian</option>
                                <option value="Bán thời gian" <?= ($_POST['loai_viec_lam'] ?? '') == 'Bán thời gian' ? 'selected' : '' ?>>Bán thời gian</option>
                                <option value="Thực tập" <?= ($_POST['loai_viec_lam'] ?? '') == 'Thực tập' ? 'selected' : '' ?>>Thực tập</option>
                                <option value="Làm từ xa" <?= ($_POST['loai_viec_lam'] ?? '') == 'Làm từ xa' ? 'selected' : '' ?>>Làm từ xa</option>
                                <option value="Freelance" <?= ($_POST['loai_viec_lam'] ?? '') == 'Freelance' ? 'selected' : '' ?>>Freelance</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="han_nop" class="form-label required">Hạn nộp hồ sơ</label>
                            <input type="date" class="form-control" id="han_nop" name="han_nop" 
                                   value="<?= htmlspecialchars($_POST['han_nop'] ?? '') ?>" required>
                        </div>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="mo_ta" class="form-label required">Mô tả công việc</label>
                    <textarea class="form-control" id="mo_ta" name="mo_ta" rows="6" required><?= htmlspecialchars($_POST['mo_ta'] ?? '') ?></textarea>
                </div>
                
                <div class="mb-3">
                    <label for="yeu_cau" class="form-label">Yêu cầu công việc</label>
                    <textarea class="form-control" id="yeu_cau" name="yeu_cau" rows="4"><?= htmlspecialchars($_POST['yeu_cau'] ?? '') ?></textarea>
                </div>
                
                <div class="mb-4">
                    <label for="quyen_loi" class="form-label">Quyền lợi</label>
                    <textarea class="form-control" id="quyen_loi" name="quyen_loi" rows="4"><?= htmlspecialchars($_POST['quyen_loi'] ?? '') ?></textarea>
                </div>
                
                <div class="d-grid gap-2">
                    <button type="submit" name="submit_job" class="btn btn-primary btn-lg">
                        <i class="bi bi-check-circle"></i> Đăng tin tuyển dụng
                    </button>
                    <a href="nhatuyendung.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left"></i> Quay lại
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Đặt ngày tối thiểu cho hạn nộp là ngày mai
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date();
            const tomorrow = new Date(today);
            tomorrow.setDate(today.getDate() + 1);
            
            const dd = String(tomorrow.getDate()).padStart(2, '0');
            const mm = String(tomorrow.getMonth() + 1).padStart(2, '0');
            const yyyy = tomorrow.getFullYear();
            
            const minDate = yyyy + '-' + mm + '-' + dd;
            document.getElementById('han_nop').min = minDate;
            
            // Nếu chưa có giá trị, set giá trị mặc định là ngày mai
            if (!document.getElementById('han_nop').value) {
                document.getElementById('han_nop').value = minDate;
            }
        });
    </script>
</body>
</html>
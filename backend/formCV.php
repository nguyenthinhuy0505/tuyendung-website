<?php
session_start();
require_once 'connect.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'auth.php';
require_role(['sinh_vien']);
$nguoi_dung_id = $_SESSION['user_id'];
// Get user info
$sql_user = "SELECT ho_ten, email FROM nguoi_dung WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $nguoi_dung_id);
$stmt_user->execute();
$result = $stmt_user->get_result();
$user_info = $result->fetch_assoc();
$stmt_user->close();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate required fields
    $required_fields = [
        'so_dien_thoai' => 'Số điện thoại',
        'dia_chi' => 'Địa chỉ',
        'truong_dai_hoc' => 'Trường đại học',
        'chuyen_nganh' => 'Chuyên ngành',
        'nam_tot_nghiep' => 'Năm tốt nghiệp'
    ];
    
    foreach ($required_fields as $field => $name) {
        if (empty($_POST[$field])) {
            $_SESSION['error'] = "Vui lòng nhập $name";
            header("Location: formCV.php");
            exit();
        }
    }

    // Process form data
    $ho_ten = $user_info['ho_ten'];
    $email = $user_info['email'];
    $so_dien_thoai = filter_input(INPUT_POST, 'so_dien_thoai', FILTER_SANITIZE_STRING);
    $dia_chi = filter_input(INPUT_POST, 'dia_chi', FILTER_SANITIZE_STRING);
    $truong_dai_hoc = filter_input(INPUT_POST, 'truong_dai_hoc', FILTER_SANITIZE_STRING);
    $chuyen_nganh = filter_input(INPUT_POST, 'chuyen_nganh', FILTER_SANITIZE_STRING);
    $nam_tot_nghiep = filter_input(INPUT_POST, 'nam_tot_nghiep', FILTER_VALIDATE_INT, [
        'options' => [
            'min_range' => 1900,
            'max_range' => date('Y')
        ]
    ]);
    $gioi_thieu = filter_input(INPUT_POST, 'gioi_thieu', FILTER_SANITIZE_STRING);
    $ky_nang = isset($_POST['ky_nang']) ? json_encode($_POST['ky_nang']) : '';
    $kinh_nghiem = isset($_POST['kinh_nghiem']) ? json_encode($_POST['kinh_nghiem']) : '';
    $muc_tieu = filter_input(INPUT_POST, 'muc_tieu', FILTER_SANITIZE_STRING);
    $anh_dai_dien = 'assets/default-avatar.jpg';
    $trang_thai = 'active';
    $ngay_tao = date('Y-m-d H:i:s');
    
    // Process avatar upload
    if (isset($_FILES['anh_dai_dien']) && $_FILES['anh_dai_dien']['error'] == UPLOAD_ERR_OK) {
        $target_dir = "uploads/avatar/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $file_ext = strtolower(pathinfo($_FILES['anh_dai_dien']['name'], PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (in_array($file_ext, $allowed_types)) {
            if ($_FILES['anh_dai_dien']['size'] <= $max_size) {
                $new_filename = 'avatar_' . $nguoi_dung_id . '_' . time() . '.' . $file_ext;
                $target_file = $target_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['anh_dai_dien']['tmp_name'], $target_file)) {
                    $anh_dai_dien = $target_file;
                } else {
                    $_SESSION['error'] = "Lỗi khi lưu ảnh đại diện";
                }
            } else {
                $_SESSION['error'] = "Ảnh đại diện không được vượt quá 2MB";
            }
        } else {
            $_SESSION['error'] = "Chỉ chấp nhận file ảnh JPG, JPEG, PNG & GIF";
        }
    }
    
    // Insert into database
    try {
        $stmt = $conn->prepare("INSERT INTO ho_so 
                              (nguoi_dung_id, ho_ten, email, so_dien_thoai, dia_chi, 
                              truong_dai_hoc, chuyen_nganh, nam_tot_nghiep, gioi_thieu, 
                              ky_nang, kinh_nghiem, muc_tieu, anh_dai_dien, trang_thai, ngay_tao) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmt->bind_param("issssssisssssss", 
            $nguoi_dung_id,
            $ho_ten,
            $email,
            $so_dien_thoai,
            $dia_chi,
            $truong_dai_hoc,
            $chuyen_nganh,
            $nam_tot_nghiep,
            $gioi_thieu,
            $ky_nang,
            $kinh_nghiem,
            $muc_tieu,
            $anh_dai_dien,
            $trang_thai,
            $ngay_tao
        );

        if ($stmt->execute()) {
            $_SESSION['success'] = "Tạo CV thành công!";
            header("Location: profileSV.php?id=".$stmt->insert_id);
            exit();
        } else {
            throw new Exception("Lỗi database: ".$stmt->error);
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Lỗi hệ thống: ".$e->getMessage();
        error_log($e->getMessage());
        header("Location: taoCV.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo CV - JobsIT</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        :root {
    --primary-color: #2563eb;
    --primary-light: #3b82f6;
    --secondary-color: #1e40af;
    --danger-color: #dc2626;
    --success-color: #16a34a;
    --light-color: #f8fafc;
    --dark-color: #1e293b;
    --gray-light: #e2e8f0;
    --gray-medium: #94a3b8;
    --border-radius: 0.5rem;
    --box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
}

body {
    background-color: #f1f5f9;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    line-height: 1.6;
    color: var(--dark-color);
}

.cv-container {
    max-width: 900px;
    margin: 2rem auto;
    background: white;
    box-shadow: var(--box-shadow);
    border-radius: var(--border-radius);
    overflow: hidden;
    border: 1px solid var(--gray-light);
}

.cv-header {
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    color: white;
    padding: 2rem;
    text-align: center;
    position: relative;
}

.cv-header h1 {
    font-weight: 700;
    font-size: 1.8rem;
    margin-bottom: 0.5rem;
}

.cv-header p {
    opacity: 0.9;
    font-size: 1rem;
}

.cv-body {
    padding: 2rem;
}

.section-title {
    color: var(--primary-color);
    font-weight: 600;
    font-size: 1.3rem;
    margin: 1.5rem 0 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid var(--gray-light);
    display: flex;
    align-items: center;
}

.section-title i {
    margin-right: 0.75rem;
    font-size: 1.1rem;
}

.form-group {
    margin-bottom: 1.5rem;
}

.form-group label {
    display: block;
    margin-bottom: 0.5rem;
    font-weight: 500;
    color: var(--dark-color);
}

.form-control {
    width: 100%;
    padding: 0.75rem;
    border: 1px solid var(--gray-light);
    border-radius: var(--border-radius);
    font-size: 1rem;
    transition: all 0.2s;
    background-color: var(--light-color);
}

.form-control:focus {
    outline: none;
    border-color: var(--primary-light);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
}

textarea.form-control {
    min-height: 120px;
    resize: vertical;
}

.required:after {
    content: " *";
    color: var(--danger-color);
}

/* Avatar Styles */
.avatar-preview {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid white;
    box-shadow: var(--box-shadow);
    display: block;
    margin: 0 auto 1.5rem;
    background-color: var(--gray-light);
}

.file-upload {
    position: relative;
    overflow: hidden;
    display: block;
    width: fit-content;
    margin: 0 auto;
}

.file-upload-btn {
    border: 2px dashed var(--gray-medium);
    padding: 1rem 1.5rem;
    border-radius: var(--border-radius);
    text-align: center;
    cursor: pointer;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
    color: var(--dark-color);
    background-color: white;
}

.file-upload-btn:hover {
    border-color: var(--primary-color);
    color: var(--primary-color);
    background-color: rgba(37, 99, 235, 0.05);
}

.file-upload-input {
    position: absolute;
    left: 0;
    top: 0;
    opacity: 0;
    width: 100%;
    height: 100%;
    cursor: pointer;
}

/* Button Styles */
.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.75rem 1.5rem;
    border-radius: var(--border-radius);
    font-weight: 500;
    font-size: 1rem;
    cursor: pointer;
    transition: all 0.2s;
    border: none;
    gap: 0.5rem;
}

.btn-primary {
    background-color: var(--primary-color);
    color: white;
}

.btn-primary:hover {
    background-color: var(--secondary-color);
}

.btn-secondary {
    background-color: var(--gray-light);
    color: var(--dark-color);
}

.btn-secondary:hover {
    background-color: var(--gray-medium);
    color: white;
}

.btn-danger {
    background-color: var(--danger-color);
    color: white;
}

.btn-danger:hover {
    background-color: #b91c1c;
}

.btn-lg {
    padding: 1rem 2rem;
    font-size: 1.1rem;
}

/* Experience & Skill Items */
.border-rounded {
    border: 1px solid var(--gray-light);
    border-radius: var(--border-radius);
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    background-color: white;
}

/* Loading Overlay */
.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.5);
    display: flex;
    justify-content: center;
    align-items: center;
    z-index: 1000;
    display: none;
}

.spinner {
    border: 4px solid rgba(255, 255, 255, 0.3);
    border-top: 4px solid white;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Close Button */
.close-btn {
    position: absolute;
    top: 1rem;
    right: 1rem;
    z-index: 1000;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: white;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: var(--box-shadow);
    cursor: pointer;
    transition: all 0.3s;
    color: var(--dark-color);
}

.close-btn:hover {
    background: var(--danger-color);
    color: white;
    transform: rotate(90deg);
}

/* Responsive Design */
@media (max-width: 768px) {
    .cv-container {
        margin: 1rem;
        border-radius: 0;
    }
    
    .cv-body {
        padding: 1.5rem;
    }
    
    .section-title {
        font-size: 1.2rem;
    }
}

/* Animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.form-section {
    animation: fadeIn 0.3s ease-out forwards;
}

.form-section:nth-child(1) { animation-delay: 0.1s; }
.form-section:nth-child(2) { animation-delay: 0.2s; }
.form-section:nth-child(3) { animation-delay: 0.3s; }
.form-section:nth-child(4) { animation-delay: 0.4s; }
.form-section:nth-child(5) { animation-delay: 0.5s; }
.form-section:nth-child(6) { animation-delay: 0.6s; }
    </style>
</head>
<body>
    <div class="cv-container">
        <div class="close-btn" id="closeButton" title="Đóng">
            <i class="fas fa-times"></i>
        </div>
        
        <div class="cv-header">
            <h1><i class="fas fa-file-alt"></i> Tạo CV Mới</h1>
            <p>Hoàn thiện thông tin để tạo CV ấn tượng</p>
        </div>
        
        <div class="cv-body">
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($_SESSION['error']); ?>
                    <?php unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>
            
            <form action="" method="post" enctype="multipart/form-data" id="cvForm">
                <!-- Personal Information -->
                <div class="form-section">
                    <h2 class="section-title"><i class="fas fa-user"></i> Thông tin cá nhân</h2>
                    
                    <div class="text-center mb-4">
                        <img id="avatarPreview" src="assets/default-avatar.jpg" class="avatar-preview" alt="Ảnh đại diện">
                        <div class="file-upload">
                            <label class="file-upload-btn">
                                <i class="fas fa-camera"></i> Chọn ảnh đại diện
                                <input type="file" name="anh_dai_dien" id="anh_dai_dien" class="file-upload-input" accept="image/*">
                            </label>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Họ và tên</label>
                                <input type="text" class="form-control" value="<?= htmlspecialchars($user_info['ho_ten'] ?? '') ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="so_dien_thoai" class="required">Số điện thoại</label>
                                <input type="tel" id="so_dien_thoai" name="so_dien_thoai" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" class="form-control" value="<?= htmlspecialchars($user_info['email'] ?? '') ?>" readonly>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="dia_chi" class="required">Địa chỉ</label>
                                <input type="text" id="dia_chi" name="dia_chi" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Education -->
                <div class="form-section">
                    <h2 class="section-title"><i class="fas fa-graduation-cap"></i> Học vấn</h2>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="truong_dai_hoc" class="required">Trường đại học</label>
                                <input type="text" id="truong_dai_hoc" name="truong_dai_hoc" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="chuyen_nganh" class="required">Chuyên ngành</label>
                                <input type="text" id="chuyen_nganh" name="chuyen_nganh" class="form-control" required>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="nam_tot_nghiep" class="required">Năm tốt nghiệp</label>
                        <input type="number" id="nam_tot_nghiep" name="nam_tot_nghiep" class="form-control" 
                               min="1900" max="<?= date('Y') ?>" required>
                    </div>
                </div>
                
                <!-- About Me -->
                <div class="form-section">
                    <h2 class="section-title"><i class="fas fa-edit"></i> Giới thiệu bản thân</h2>
                    <div class="form-group">
                        <label for="gioi_thieu">Mô tả về bản thân</label>
                        <textarea id="gioi_thieu" name="gioi_thieu" class="form-control" rows="5" 
                                  placeholder="Giới thiệu ngắn gọn về bản thân..."></textarea>
                    </div>
                </div>
                
                <!-- Skills -->
                <div class="form-section">
                    <h2 class="section-title"><i class="fas fa-tools"></i> Kỹ năng</h2>
                    <div class="form-group">
                        <label>Thêm kỹ năng</label>
                        <div id="ky_nang_container">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="ky_nang[0][name]" placeholder="Tên kỹ năng" required>
                                </div>
                                <div class="col-md-4">
                                    <input type="number" class="form-control" name="ky_nang[0][level]" placeholder="Mức độ (%)" min="0" max="100" required>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-secondary w-100" onclick="addSkillField()">Thêm</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Work Experience -->
                <div class="form-section">
                    <h2 class="section-title"><i class="fas fa-briefcase"></i> Kinh nghiệm làm việc</h2>
                    <div id="kinh_nghiem_container">
                        <div class="mb-4 p-3 border rounded">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="kinh_nghiem[0][position]" placeholder="Vị trí">
                                </div>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="kinh_nghiem[0][company]" placeholder="Công ty">
                                </div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <input type="date" class="form-control" name="kinh_nghiem[0][start_date]" placeholder="Ngày bắt đầu">
                                </div>
                                <div class="col-md-6">
                                    <input type="date" class="form-control" name="kinh_nghiem[0][end_date]" placeholder="Ngày kết thúc">
                                </div>
                            </div>
                            <textarea class="form-control mb-3" name="kinh_nghiem[0][description]" placeholder="Mô tả công việc" rows="3"></textarea>
                        </div>
                    </div>
                    <button type="button" class="btn btn-secondary" onclick="addExperienceField()">Thêm kinh nghiệm</button>
                </div>
                
                <!-- Career Goals -->
                <div class="form-section">
                    <h2 class="section-title"><i class="fas fa-bullseye"></i> Mục tiêu nghề nghiệp</h2>
                    <div class="form-group">
                        <textarea class="form-control" id="muc_tieu" name="muc_tieu" rows="5" 
                                  placeholder="Mô tả mục tiêu nghề nghiệp của bạn..."></textarea>
                    </div>
                </div>
                
                <div class="text-center mt-5">
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-save"></i> Lưu CV
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="loading-overlay" id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Avatar preview
        document.getElementById('anh_dai_dien').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(event) {
                    document.getElementById('avatarPreview').src = event.target.result;
                };
                reader.readAsDataURL(file);
            }
        });

        // Add skill field
        function addSkillField() {
            const container = document.getElementById('ky_nang_container');
            const index = container.children.length;
            
            const div = document.createElement('div');
            div.className = 'row mb-3';
            div.innerHTML = `
                <div class="col-md-6">
                    <input type="text" class="form-control" name="ky_nang[${index}][name]" placeholder="Tên kỹ năng" required>
                </div>
                <div class="col-md-4">
                    <input type="number" class="form-control" name="ky_nang[${index}][level]" placeholder="Mức độ (%)" min="0" max="100" required>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger w-100" onclick="this.parentNode.parentNode.remove()">Xóa</button>
                </div>
            `;
            container.appendChild(div);
        }
        
        // Add experience field
        function addExperienceField() {
            const container = document.getElementById('kinh_nghiem_container');
            const index = container.children.length;
            
            const div = document.createElement('div');
            div.className = 'mb-4 p-3 border rounded';
            div.innerHTML = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="kinh_nghiem[${index}][position]" placeholder="Vị trí">
                    </div>
                    <div class="col-md-6">
                        <input type="text" class="form-control" name="kinh_nghiem[${index}][company]" placeholder="Công ty">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <input type="date" class="form-control" name="kinh_nghiem[${index}][start_date]" placeholder="Ngày bắt đầu">
                    </div>
                    <div class="col-md-6">
                        <input type="date" class="form-control" name="kinh_nghiem[${index}][end_date]" placeholder="Ngày kết thúc">
                    </div>
                </div>
                <textarea class="form-control mb-3" name="kinh_nghiem[${index}][description]" placeholder="Mô tả công việc" rows="3"></textarea>
                <button type="button" class="btn btn-danger" onclick="this.parentNode.remove()">Xóa kinh nghiệm</button>
            `;
            container.appendChild(div);
        }
        
        // Form submission
        document.getElementById('cvForm').addEventListener('submit', function() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        });
        
        // Close button
        document.getElementById('closeButton').addEventListener('click', function() {
            if(confirm('Bạn có chắc muốn rời khỏi trang? Thông tin chưa lưu sẽ bị mất.')) {
                window.location.href = 'sinhvien.php';
            }
        });
    </script>
</body>
</html>
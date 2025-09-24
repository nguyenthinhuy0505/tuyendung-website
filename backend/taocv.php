<?php
// Phần xử lý backend
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    // Kết nối database - ĐÃ SỬA LẠI
    $db_host = 'localhost';
    $db_user = 'root';
    $db_pass = '';
    $db_name = 'tuyendungvieclam';
    
    try {
        // Tạo kết nối
        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
        
        // Kiểm tra lỗi kết nối
        if ($conn->connect_error) {
            throw new Exception("Kết nối database thất bại: " . $conn->connect_error);
        }
        
        // Đặt charset utf8mb4 để hỗ trợ tiếng Việt và các ký tự đặc biệt
        if (!$conn->set_charset("utf8mb4")) {
            throw new Exception("Lỗi khi thiết lập charset: " . $conn->error);
        }
        
        // Kiểm tra bảng ho_so có tồn tại không
        $check_table = $conn->query("SHOW TABLES LIKE 'ho_so'");
        if ($check_table === false) {
            throw new Exception("Lỗi khi kiểm tra bảng: " . $conn->error);
        }
        
        if ($check_table->num_rows == 0) {
            // Nếu bảng không tồn tại, tạo bảng mới
            $create_table_sql = "CREATE TABLE IF NOT EXISTS `ho_so` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `nguoi_dung_id` INT NOT NULL,
                `fullname` VARCHAR(100) NOT NULL,
                `email` VARCHAR(100) NOT NULL,
                `so_dien_thoai` VARCHAR(20) NOT NULL,
                `address` TEXT,
                `truong_dai_hoc` VARCHAR(100),
                `chuyen_nganh` VARCHAR(100),
                `nam_tot_nghiep` INT,
                `gpa` VARCHAR(10),
                `gioi_thieu` TEXT,
                `ky_nang` TEXT,
                `kinh_nghiem` TEXT,
                `muc_tieu` TEXT,
                `link_cv` VARCHAR(255),
                `trang_thai` VARCHAR(20) DEFAULT 'pending',
                `ngay_tao` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX (`nguoi_dung_id`),
                INDEX (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            if (!$conn->query($create_table_sql)) {
                throw new Exception("Lỗi khi tạo bảng: " . $conn->error);
            }
        }
        
    } catch (Exception $e) {
        die(json_encode([
            'success' => false,
            'message' => 'LỖI DATABASE',
            'error_details' => $e->getMessage(),
            'hướng dẫn' => [
                '1. Kiểm tra MySQL đã chạy chưa (XAMPP/WAMP)',
                '2. Tạo database bằng: CREATE DATABASE tuyendungvieclam',
                '3. Kiểm tra lại username/password (mặc định thường là root/trống)',
                '4. Nếu vẫn lỗi, kiểm tra quyền truy cập của user database'
            ]
        ]));
    }

    // Xử lý file upload
    $uploadDir = 'uploads/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $fileName = '';
    if (isset($_FILES['cv_file']) && $_FILES['cv_file']['error'] === UPLOAD_ERR_OK) {
        $fileExt = pathinfo($_FILES['cv_file']['name'], PATHINFO_EXTENSION);
        $allowedExts = ['pdf', 'doc', 'docx'];
        
        if (in_array(strtolower($fileExt), $allowedExts)) {
            $fileName = uniqid() . '.' . $fileExt;
            $filePath = $uploadDir . $fileName;
            
            if (!move_uploaded_file($_FILES['cv_file']['tmp_name'], $filePath)) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Lỗi khi tải lên file CV'
                ]);
                exit;
            }
        } else {
            echo json_encode([
                'success' => false,
                'message' => 'Chỉ chấp nhận file PDF, DOC hoặc DOCX'
            ]);
            exit;
        }
    }
    
    // Lấy dữ liệu từ form
    $nguoi_dung_id = intval($_POST['nguoi_dung_id'] ?? 0);
    $fullname = $conn->real_escape_string($_POST['fullname'] ?? '');
    $email = $conn->real_escape_string($_POST['email'] ?? '');
    $so_dien_thoai = $conn->real_escape_string($_POST['phone'] ?? '');
    $address = $conn->real_escape_string($_POST['address'] ?? '');
    $truong_dai_hoc = $conn->real_escape_string($_POST['university'] ?? '');
    $chuyen_nganh = $conn->real_escape_string($_POST['major'] ?? '');
    $nam_tot_nghiep = intval($_POST['graduation_year'] ?? 0);
    $gpa = $conn->real_escape_string($_POST['gpa'] ?? '');
    $gioi_thieu = $conn->real_escape_string($_POST['about'] ?? '');
    $ky_nang = $conn->real_escape_string($_POST['skills'] ?? '');
    $muc_tieu = $conn->real_escape_string($_POST['career_goal'] ?? '');
    $link_cv = $fileName;
    $trang_thai = 'pending';
    $ngay_tao = date('Y-m-d H:i:s');
    
    // Xử lý kinh nghiệm làm việc
    $kinh_nghiem = [];
    if (isset($_POST['exp_company'])) {
        $exp_count = count($_POST['exp_company']);
        for ($i = 0; $i < $exp_count; $i++) {
            $kinh_nghiem[] = [
                'company' => $conn->real_escape_string($_POST['exp_company'][$i] ?? ''),
                'position' => $conn->real_escape_string($_POST['exp_position'][$i] ?? ''),
                'from' => $conn->real_escape_string($_POST['exp_from'][$i] ?? ''),
                'to' => $conn->real_escape_string($_POST['exp_to'][$i] ?? ''),
                'description' => $conn->real_escape_string($_POST['exp_description'][$i] ?? '')
            ];
        }
    }
    $kinh_nghiem_json = json_encode($kinh_nghiem, JSON_UNESCAPED_UNICODE);
    
    try {
        // Chuẩn bị câu lệnh SQL
        $stmt = $conn->prepare("INSERT INTO ho_so 
            (nguoi_dung_id, fullname, email, so_dien_thoai, address, truong_dai_hoc, chuyen_nganh, 
             nam_tot_nghiep, gpa, gioi_thieu, ky_nang, kinh_nghiem, muc_tieu, link_cv, trang_thai, ngay_tao) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if (!$stmt) {
            throw new Exception("Lỗi chuẩn bị câu lệnh SQL: " . $conn->error);
        }
        
        $stmt->bind_param("issssssissssssss", 
            $nguoi_dung_id,
            $fullname,
            $email,
            $so_dien_thoai,
            $address,
            $truong_dai_hoc,
            $chuyen_nganh,
            $nam_tot_nghiep,
            $gpa,
            $gioi_thieu,
            $ky_nang,
            $kinh_nghiem_json,
            $muc_tieu,
            $link_cv,
            $trang_thai,
            $ngay_tao
        );
        
        if ($stmt->execute()) {
            $ho_so_id = $conn->insert_id;
            echo json_encode([
                'success' => true,
                'message' => 'Hồ sơ đã được lưu thành công!',
                'id' => $ho_so_id
            ]);
        } else {
            throw new Exception("Lỗi khi thực thi câu lệnh SQL: " . $stmt->error);
        }
        
    } catch (Exception $e) {
        // Xóa file đã upload nếu có lỗi
        if (!empty($fileName) && file_exists($uploadDir . $fileName)) {
            unlink($uploadDir . $fileName);
        }
        
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi khi lưu hồ sơ',
            'error_details' => $e->getMessage()
        ]);
    } finally {
        if (isset($stmt)) $stmt->close();
        $conn->close();
    }
    exit;
}
?>


<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo CV Online - JobsIT</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Reset CSS */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }
        
        .cv-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden;
        }
        
        .cv-header {
            background: linear-gradient(135deg, #3498db, #2c3e50);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .cv-header h1 {
            font-size: 28px;
            margin-bottom: 10px;
        }
        
        .cv-form {
            padding: 30px;
        }
        
        .form-section {
            margin-bottom: 30px;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
        }
        
        .form-section h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 20px;
            display: flex;
            align-items: center;
        }
        
        .form-section h2 i {
            margin-right: 10px;
            color: #3498db;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        
        .required:after {
            content: " *";
            color: red;
        }
        
        input[type="text"],
        input[type="email"],
        input[type="tel"],
        input[type="number"],
        input[type="file"],
        select,
        textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border 0.3s;
        }
        
        input:focus,
        select:focus,
        textarea:focus {
            border-color: #3498db;
            outline: none;
        }
        
        textarea {
            min-height: 100px;
            resize: vertical;
        }
        
        .btn {
            background: #3498db;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        
        .btn:hover {
            background: #2980b9;
            transform: translateY(-2px);
        }
        
        .btn i {
            margin-right: 8px;
        }
        
        .btn-upload {
            background: #f8f9fa;
            color: #555;
            border: 1px dashed #ccc;
            display: inline-block;
            padding: 30px;
            text-align: center;
            width: 100%;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .btn-upload:hover {
            background: #e9ecef;
            border-color: #999;
        }
        
        .skill-tag {
            display: inline-flex;
            align-items: center;
            background: #e0f2fe;
            color: #0369a1;
            padding: 5px 12px;
            border-radius: 20px;
            margin-right: 8px;
            margin-bottom: 8px;
            font-size: 14px;
        }
        
        .remove-skill {
            cursor: pointer;
            margin-left: 8px;
            font-weight: bold;
            font-size: 16px;
        }
        
        .experience-item {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 6px;
            margin-bottom: 15px;
            border-left: 4px solid #3498db;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .form-row .form-group {
            flex: 1;
            margin-bottom: 0;
        }
        
        #loadingOverlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            display: none;
        }
        
        .spinner {
            border: 5px solid #f3f3f3;
            border-top: 5px solid #3498db;
            border-radius: 50%;
            width: 50px;
            height: 50px;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .cv-container {
                margin: 10px;
            }
            
            .form-row {
                flex-direction: column;
                gap: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="cv-container">
        <div class="cv-header">
            <h1><i class="fas fa-file-alt"></i> Tạo CV Online</h1>
            <p>Điền đầy đủ thông tin để có CV chuyên nghiệp</p>
        </div>
        
        <form id="cvForm" class="cv-form" enctype="multipart/form-data">
            <input type="hidden" id="nguoi_dung_id" name="nguoi_dung_id" value="1"> <!-- Thay bằng ID người dùng thực tế -->
            
            <!-- Thông tin cá nhân -->
            <div class="form-section">
                <h2><i class="fas fa-user"></i> Thông tin cá nhân</h2>
                <div class="form-group">
                    <label for="fullname" class="required">Họ và tên</label>
                    <input type="text" id="fullname" name="fullname" required>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="email" class="required">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone" class="required">Số điện thoại</label>
                        <input type="tel" id="phone" name="phone" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Địa chỉ</label>
                    <input type="text" id="address" name="address">
                </div>
                
                <div class="form-group">
                    <label for="about">Giới thiệu bản thân</label>
                    <textarea id="about" name="about" placeholder="Mô tả ngắn gọn về bản thân..."></textarea>
                </div>
            </div>
            
            <!-- Học vấn -->
            <div class="form-section">
                <h2><i class="fas fa-graduation-cap"></i> Học vấn</h2>
                <div class="form-row">
                    <div class="form-group">
                        <label for="university" class="required">Trường Đại học/Cao đẳng</label>
                        <input type="text" id="university" name="university" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="major" class="required">Chuyên ngành</label>
                        <input type="text" id="major" name="major" required>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="graduation_year" class="required">Năm tốt nghiệp</label>
                        <input type="number" id="graduation_year" name="graduation_year" min="1900" max="2099" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="gpa">Điểm trung bình (GPA)</label>
                        <input type="text" id="gpa" name="gpa" placeholder="VD: 3.2/4">
                    </div>
                </div>
            </div>
            
            <!-- Kinh nghiệm làm việc -->
            <div class="form-section">
                <h2><i class="fas fa-briefcase"></i> Kinh nghiệm làm việc</h2>
                <div id="experienceContainer">
                    <!-- Kinh nghiệm sẽ được thêm động bằng JS -->
                </div>
                <button type="button" class="btn" id="addExperience" style="background: #27ae60;">
                    <i class="fas fa-plus"></i> Thêm kinh nghiệm
                </button>
            </div>
            
            <!-- Kỹ năng -->
            <div class="form-section">
                <h2><i class="fas fa-tools"></i> Kỹ năng</h2>
                <div class="form-group">
                    <label>Thêm kỹ năng (nhấn Enter sau mỗi kỹ năng)</label>
                    <input type="text" id="skillInput" placeholder="VD: JavaScript, Photoshop, ...">
                    <div id="skillsContainer" style="margin-top: 10px;"></div>
                    <input type="hidden" id="skills" name="skills">
                </div>
            </div>
            
            <!-- Mục tiêu nghề nghiệp -->
            <div class="form-section">
                <h2><i class="fas fa-bullseye"></i> Mục tiêu nghề nghiệp</h2>
                <div class="form-group">
                    <textarea id="career_goal" name="career_goal" placeholder="Trình bày ngắn gọn mục tiêu nghề nghiệp của bạn..."></textarea>
                </div>
            </div>
            
            <!-- Upload CV -->
            <div class="form-section">
                <h2><i class="fas fa-file-upload"></i> Tải lên CV</h2>
                <div class="form-group">
                    <label class="required">Chọn file CV (PDF, DOCX)</label>
                    <label for="cv_file" class="btn-upload">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 24px; display: block; margin-bottom: 10px;"></i>
                        <span id="fileName">Kéo thả file vào đây hoặc click để chọn</span>
                    </label>
                    <input type="file" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx" style="display: none;" required>
                </div>
            </div>
            
            <div class="form-group" style="text-align: center; margin-top: 40px;">
                <button type="submit" class="btn" style="padding: 12px 40px;">
                    <i class="fas fa-save"></i> Lưu CV
                </button>
            </div>
        </form>
    </div>

    <div id="loadingOverlay">
        <div class="spinner"></div>
    </div>

    <script>
        // Xử lý thêm kỹ năng
        document.getElementById('skillInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const skill = this.value.trim();
                if (skill) {
                    addSkillTag(skill);
                    this.value = '';
                    updateSkillsHiddenInput();
                }
            }
        });
        
        function addSkillTag(skill) {
            const container = document.getElementById('skillsContainer');
            const tag = document.createElement('span');
            tag.className = 'skill-tag';
            tag.innerHTML = `${skill} <span class="remove-skill" onclick="removeSkill(this)">×</span>`;
            container.appendChild(tag);
        }
        
        function removeSkill(element) {
            element.parentElement.remove();
            updateSkillsHiddenInput();
        }
        
        function updateSkillsHiddenInput() {
            const tags = document.querySelectorAll('.skill-tag');
            const skills = Array.from(tags).map(tag => tag.textContent.replace(' ×', ''));
            document.getElementById('skills').value = skills.join(', ');
        }
        
        // Xử lý thêm kinh nghiệm
        document.getElementById('addExperience').addEventListener('click', function() {
            const container = document.getElementById('experienceContainer');
            const div = document.createElement('div');
            div.className = 'experience-item';
            div.innerHTML = `
                <div class="form-group">
                    <label class="required">Công ty</label>
                    <input type="text" name="exp_company[]" required>
                </div>
                <div class="form-group">
                    <label class="required">Vị trí</label>
                    <input type="text" name="exp_position[]" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="required">Từ tháng/năm</label>
                        <input type="month" name="exp_from[]" required>
                    </div>
                    <div class="form-group">
                        <label>Đến tháng/năm</label>
                        <input type="month" name="exp_to[]">
                    </div>
                </div>
                <div class="form-group">
                    <label>Mô tả công việc</label>
                    <textarea name="exp_description[]" rows="3"></textarea>
                </div>
                <div style="text-align: right;">
                    <button type="button" class="btn" onclick="removeExperience(this)" style="background: #e74c3c; padding: 8px 15px;">
                        <i class="fas fa-trash"></i> Xóa kinh nghiệm
                    </button>
                </div>
            `;
            container.appendChild(div);
            
            // Cuộn đến kinh nghiệm mới thêm
            div.scrollIntoView({ behavior: 'smooth' });
        });
        
        function removeExperience(button) {
            if (confirm('Bạn có chắc chắn muốn xóa kinh nghiệm này?')) {
                button.closest('.experience-item').remove();
            }
        }
        
        // Xử lý hiển thị tên file khi chọn
        document.getElementById('cv_file').addEventListener('change', function(e) {
            const fileName = e.target.files[0]?.name || 'Kéo thả file vào đây hoặc click để chọn';
            document.getElementById('fileName').textContent = fileName;
        });
        
        // Xử lý submit form
        document.getElementById('cvForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            // Hiển thị loading
            const loadingOverlay = document.getElementById('loadingOverlay');
            loadingOverlay.style.display = 'flex';
            
            try {
                const formData = new FormData(this);
                
                const response = await fetch('', {
                    method: 'POST',
                    body: formData
                });
                
                const result = await response.json();
                
                if (result.success) {
                    alert(result.message);
                    // Reset form sau khi lưu thành công
                    this.reset();
                    document.getElementById('skillsContainer').innerHTML = '';
                    document.getElementById('experienceContainer').innerHTML = '';
                    document.getElementById('fileName').textContent = 'Kéo thả file vào đây hoặc click để chọn';
                } else {
                    alert('Lỗi: ' + result.message);
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Có lỗi xảy ra khi gửi dữ liệu');
            } finally {
                loadingOverlay.style.display = 'none';
            }
        });
    </script>
</body>
</html>
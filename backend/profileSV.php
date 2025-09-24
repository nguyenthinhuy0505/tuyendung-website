<?php
session_start();
require_once 'connect.php';
require_once 'auth.php';
require_role(['sinh_vien']);

$user_id = $_SESSION['user_id'];

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate dữ liệu bắt buộc
        $required_fields = ['ho_ten', 'so_dien_thoai', 'email'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Vui lòng điền đầy đủ thông tin bắt buộc");
            }
        }

        // Xử lý dữ liệu
        $data = [
            'ho_ten' => htmlspecialchars(trim($_POST['ho_ten']), ENT_QUOTES, 'UTF-8'),
            'so_dien_thoai' => htmlspecialchars(trim($_POST['so_dien_thoai']), ENT_QUOTES, 'UTF-8'),
            'email' => filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL),
            'dia_chi' => htmlspecialchars(trim($_POST['dia_chi'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'truong_dai_hoc' => htmlspecialchars(trim($_POST['truong_dai_hoc'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'chuyen_nganh' => htmlspecialchars(trim($_POST['chuyen_nganh'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'nam_tot_nghiep' => intval($_POST['nam_tot_nghiep'] ?? 0),
            'gioi_thieu' => htmlspecialchars(trim($_POST['gioi_thieu'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'ky_nang' => [],
            'kinh_nghiem' => [],
            'muc_tieu' => htmlspecialchars(trim($_POST['muc_tieu'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'ngay_cap_nhat' => date('Y-m-d H:i:s'),
            'anh_dai_dien' => $_POST['anh_dai_dien_current'] ?? 'assets/default-avatar.jpg'
        ];

        if (!$data['email']) {
            throw new Exception("Email không hợp lệ");
        }
      if (!empty($_POST['ky_nang'])) {
    foreach ($_POST['ky_nang'] as $skill) {
        if (!empty($skill['name'])) {
            $level = intval($skill['level'] ?? 0);
            $level = max($level, 0);  // Đảm bảo tối thiểu là 0
            $level = min($level, 100); // Đảm bảo tối đa là 100
            
            $data['ky_nang'][] = [
                'name' => htmlspecialchars(trim($skill['name']), ENT_QUOTES, 'UTF-8'),
                'level' => $level
            ];
        }
    }
}
        // Xử lý kinh nghiệm
        if (!empty($_POST['kinh_nghiem'])) {
            foreach ($_POST['kinh_nghiem'] as $exp) {
                if (!empty($exp['position'])) {
                    $data['kinh_nghiem'][] = [
                        'position' => htmlspecialchars(trim($exp['position']), ENT_QUOTES, 'UTF-8'),
                        'company' => htmlspecialchars(trim($exp['company'] ?? ''), ENT_QUOTES, 'UTF-8'),
                        'start_date' => htmlspecialchars(trim($exp['start_date'] ?? '')),
                        'end_date' => htmlspecialchars(trim($exp['end_date'] ?? '')),
                        'description' => htmlspecialchars(trim($exp['description'] ?? ''), ENT_QUOTES, 'UTF-8')
                    ];
                }
            }
        }

        // Chuyển đổi sang JSON
        $data['ky_nang'] = json_encode($data['ky_nang'], JSON_UNESCAPED_UNICODE);
        $data['kinh_nghiem'] = json_encode($data['kinh_nghiem'], JSON_UNESCAPED_UNICODE);

        // Xử lý upload ảnh
        if (isset($_FILES['anh_dai_dien']) && $_FILES['anh_dai_dien']['error'] === UPLOAD_ERR_OK) {
            $allowed = ['image/jpeg', 'image/png', 'image/gif'];
            $file_type = $_FILES['anh_dai_dien']['type'];
            
            if (!in_array($file_type, $allowed)) {
                throw new Exception("Chỉ chấp nhận ảnh JPEG, PNG hoặc GIF");
            }
            
            if ($_FILES['anh_dai_dien']['size'] > 2 * 1024 * 1024) {
                throw new Exception("Kích thước ảnh tối đa 2MB");
            }
            
            $target_dir = "uploads/avatar/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $ext = strtolower(pathinfo($_FILES['anh_dai_dien']['name'], PATHINFO_EXTENSION));
            $new_name = 'avatar_' . $user_id . '_' . time() . '.' . $ext;
            $target_file = $target_dir . $new_name;
            
            if (move_uploaded_file($_FILES['anh_dai_dien']['tmp_name'], $target_file)) {
                // Xóa ảnh cũ nếu không phải ảnh mặc định
                if (!empty($_POST['anh_dai_dien_current']) && $_POST['anh_dai_dien_current'] !== 'assets/default-avatar.jpg') {
                    @unlink($_POST['anh_dai_dien_current']);
                }
                $data['anh_dai_dien'] = $target_file;
            }
        }

        // Chỉ cập nhật (không có chức năng tạo mới)
        $sql = "UPDATE ho_so SET 
            ho_ten = ?, so_dien_thoai = ?, email = ?, dia_chi = ?,
            truong_dai_hoc = ?, chuyen_nganh = ?, nam_tot_nghiep = ?,
            gioi_thieu = ?, ky_nang = ?, kinh_nghiem = ?, muc_tieu = ?,
            anh_dai_dien = ?, ngay_cap_nhat = ?
            WHERE nguoi_dung_id = ?";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        throw new Exception("Lỗi SQL: " . $conn->error);
    }

    $stmt->bind_param(
        "ssssssissssssi",
        $data['ho_ten'], $data['so_dien_thoai'], $data['email'],
        $data['dia_chi'], $data['truong_dai_hoc'], $data['chuyen_nganh'],
        $data['nam_tot_nghiep'], $data['gioi_thieu'], $ky_nang_json,
        $kinh_nghiem_json, $muc_tieu_json, $data['anh_dai_dien'],
        $data['ngay_cap_nhat'], $user_id
    );

    if ($stmt->execute()) {
        $_SESSION['success'] = "Cập nhật hồ sơ thành công!";
    } else {
        throw new Exception("Lỗi execute: " . $stmt->error);
    }

    $stmt->close();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
} catch (Exception $e) {
    $_SESSION['error'] = $e->getMessage();
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();

    }
}

// Lấy dữ liệu hồ sơ (bắt buộc phải có)
$sql = "SELECT * FROM ho_so WHERE nguoi_dung_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Nếu không có hồ sơ, chuyển hướng về trang tạo hồ sơ
    header("Location: tao_ho_so.php");
    exit();
}

$profile = $result->fetch_assoc();
$profile['ky_nang'] = json_decode($profile['ky_nang'], true) ?: [];
$profile['kinh_nghiem'] = json_decode($profile['kinh_nghiem'], true) ?: [];
$stmt->close();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hồ sơ cá nhân</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --accent: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --success: #4cc9f0;
            --border-radius: 12px;
            --shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            color: var(--dark);
            line-height: 1.6;
            min-height: 100vh;
            padding: 2rem 0;
        }

        .profile-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 2rem;
            transition: var(--transition);
        }

        .profile-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px -10px rgba(0, 0, 0, 0.15);
        }

        .profile-header {
            text-align: center;
            padding: 2rem;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }

        .profile-header h1 {
            font-weight: 700;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
            text-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
        }

        .avatar-container {
            position: relative;
            width: 150px;
            height: 150px;
            margin: 0 auto 1.5rem;
        }

        .avatar-preview {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
            border: 5px solid white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            transition: var(--transition);
            position: relative;
            z-index: 2;
        }

        .avatar-upload {
            position: absolute;
            bottom: 0;
            right: 0;
            background: var(--accent);
            color: white;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            z-index: 3;
        }

        .section {
            padding: 2rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .section-title {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
        }

        .section-title i {
            margin-right: 10px;
            font-size: 1.5rem;
        }

        .form-control {
            border: 2px solid #e9ecef;
            border-radius: var(--border-radius);
            padding: 12px 15px;
            transition: var(--transition);
            font-size: 1rem;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .btn {
            border: none;
            border-radius: 50px;
            padding: 12px 25px;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            transition: var(--transition);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn i {
            margin-right: 8px;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-add {
            background: var(--success);
            color: white;
            margin-top: 1rem;
        }

        .btn-danger {
            background: var(--accent);
            color: white;
        }

        .experience-item {
            position: relative;
            padding-left: 30px;
            margin-bottom: 2rem;
        }

        .experience-item::before {
            content: "";
            position: absolute;
            left: 0;
            top: 5px;
            width: 15px;
            height: 15px;
            border-radius: 50%;
            background: var(--primary);
        }

        @media (max-width: 768px) {
            .profile-header {
                padding: 1.5rem;
            }

            .section {
                padding: 1.5rem;
            }

            .avatar-container {
                width: 120px;
                height: 120px;
            }
        }

    @media print {
    .no-print, button, .btn {
        display: none !important;
    }
    
    .printed-value {
        display: block;
        padding: 8px 0;
        border-bottom: 1px solid #eee;
        margin-bottom: 10px;
    }
    
    .profile-card {
        box-shadow: none !important;
        border: none !important;
    }
    
    .section {
        page-break-inside: avoid;
    }
    
    @page {
        size: A4;
        margin: 1cm;
    }
    
    body {
        background: white !important;
        font-size: 14px;
        padding: 0 !important;
    }
    
    .skill-level-printed {
        font-weight: bold;
        color: var(--primary);
    }
}
    </style>

</head>

<body>

    <div class="printable-area">
        <div class="container py-4">
            <!-- Thông báo -->
            <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['success']; unset($_SESSION['success']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error']; unset($_SESSION['error']) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="profile-card">
                <div class="profile-header">
                    <h1><i class="fas fa-user-circle me-2"></i>Hồ sơ cá nhân</h1>
                </div>

                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="id" value="<?= htmlspecialchars($profile['id']) ?>">
                    <input type="hidden" name="nguoi_dung_id"
                        value="<?= htmlspecialchars($profile['nguoi_dung_id']) ?>">
                    <input type="hidden" name="ngay_tao" value="<?= htmlspecialchars($profile['ngay_tao']) ?>">
                    <input type="hidden" name="anh_dai_dien_current"
                        value="<?= htmlspecialchars($profile['anh_dai_dien']) ?>">

                    <!-- Phần ảnh đại diện -->
                    <div class="section">
                        <div class="row">
                            <div class="col-md-4 text-center">
                                <div class="avatar-container">
                                    <img id="avatarPreview" src="<?= htmlspecialchars($profile['anh_dai_dien']) ?>"
                                        class="avatar-preview" alt="Ảnh đại diện">
                                    <label class="avatar-upload" for="anh_dai_dien">
                                        <i class="fas fa-camera"></i>
                                        <input type="file" name="anh_dai_dien" id="anh_dai_dien" accept="image/*"
                                            style="display:none;">
                                    </label>
                                </div>
                                <small class="text-muted">JPEG/PNG, tối đa 2MB</small>
                            </div>

                            <!-- Thông tin cá nhân -->
                            <div class="col-md-8">
                                <h3 class="section-title"><i class="fas fa-user"></i>Thông tin cá nhân</h3>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Họ tên <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="ho_ten"
                                            value="<?= htmlspecialchars($profile['ho_ten']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Số điện thoại <span
                                                class="text-danger">*</span></label>
                                        <input type="tel" class="form-control" name="so_dien_thoai"
                                            value="<?= htmlspecialchars($profile['so_dien_thoai']) ?>" required>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Email <span class="text-danger">*</span></label>
                                        <input type="email" class="form-control" name="email"
                                            value="<?= htmlspecialchars($profile['email']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Địa chỉ</label>
                                        <input type="text" class="form-control" name="dia_chi"
                                            value="<?= htmlspecialchars($profile['dia_chi']) ?>">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Học vấn -->
                    <div class="section">
                        <h3 class="section-title"><i class="fas fa-graduation-cap"></i>Học vấn</h3>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Trường đại học</label>
                                <input type="text" class="form-control" name="truong_dai_hoc"
                                    value="<?= htmlspecialchars($profile['truong_dai_hoc']) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Chuyên ngành</label>
                                <input type="text" class="form-control" name="chuyen_nganh"
                                    value="<?= htmlspecialchars($profile['chuyen_nganh']) ?>">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Năm tốt nghiệp</label>
                            <input type="number" class="form-control" name="nam_tot_nghiep" min="1900"
                                max="<?= date('Y') + 5 ?>" value="<?= htmlspecialchars($profile['nam_tot_nghiep']) ?>">
                        </div>
                    </div>

                    <!-- Giới thiệu -->
                    <div class="section">
                        <h3 class="section-title"><i class="fas fa-comment"></i>Giới thiệu</h3>
                        <textarea class="form-control" name="gioi_thieu" rows="5"
                            placeholder="Mô tả về bản thân..."><?= htmlspecialchars($profile['gioi_thieu']) ?></textarea>
                    </div>

                    <!-- Kỹ năng -->
                    <div class="section">
                        <h3 class="section-title"><i class="fas fa-tools"></i>Kỹ năng</h3>
                        <div id="ky_nang_container">
                            <?php foreach ($profile['ky_nang'] as $index => $skill): ?>
                            <div class="row mb-3 skill-item">
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="ky_nang[<?= $index ?>][name]"
                                        value="<?= htmlspecialchars($skill['name'] ?? '') ?>" placeholder="Tên kỹ năng"
                                        required>
                                </div>
                                <div class="col-md-4">
                                    <input type="range" class="form-range" name="ky_nang[<?= $index ?>][level]" min="0"
                                        max="100" value="<?= htmlspecialchars($skill['level'] ?? 50) ?>"
                                        oninput="this.nextElementSibling.value = this.value + '%'">
                                    <output>
                                        <?= htmlspecialchars($skill['level'] ?? 50) ?>%
                                    </output>
                                </div>
                                <div class="col-md-2">
                                    <button type="button" class="btn btn-danger w-100"
                                        onclick="this.closest('.skill-item').remove()">
                                        <i class="fas fa-trash"></i> Xóa
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="addSkillField()">
                            <i class="fas fa-plus"></i> Thêm kỹ năng
                        </button>
                    </div>

                    <!-- Kinh nghiệm -->
                    <div class="section">
                        <h3 class="section-title"><i class="fas fa-briefcase"></i>Kinh nghiệm</h3>
                        <div id="kinh_nghiem_container">
                            <?php foreach ($profile['kinh_nghiem'] as $index => $exp): ?>
                            <div class="experience-item mb-4 p-3 border rounded">
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Vị trí <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control"
                                            name="kinh_nghiem[<?= $index ?>][position]"
                                            value="<?= htmlspecialchars($exp['position'] ?? '') ?>"
                                            placeholder="Ví dụ: Lập trình viên" required>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Công ty</label>
                                        <input type="text" class="form-control"
                                            name="kinh_nghiem[<?= $index ?>][company]"
                                            value="<?= htmlspecialchars($exp['company'] ?? '') ?>"
                                            placeholder="Tên công ty">
                                    </div>
                                </div>
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Ngày bắt đầu</label>
                                        <input type="date" class="form-control"
                                            name="kinh_nghiem[<?= $index ?>][start_date]"
                                            value="<?= htmlspecialchars($exp['start_date'] ?? '') ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Ngày kết thúc</label>
                                        <input type="date" class="form-control"
                                            name="kinh_nghiem[<?= $index ?>][end_date]"
                                            value="<?= htmlspecialchars($exp['end_date'] ?? '') ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Mô tả công việc</label>
                                    <textarea class="form-control" rows="3"
                                        name="kinh_nghiem[<?= $index ?>][description]"
                                        placeholder="Mô tả công việc..."><?= htmlspecialchars($exp['description'] ?? '') ?></textarea>
                                </div>
                                <button type="button" class="btn btn-danger"
                                    onclick="this.closest('.experience-item').remove()">
                                    <i class="fas fa-trash"></i> Xóa
                                </button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="btn btn-primary" onclick="addExperienceField()">
                            <i class="fas fa-plus"></i> Thêm kinh nghiệm
                        </button>
                    </div>

                    <!-- Mục tiêu -->
                    <div class="section">
                        <h3 class="section-title"><i class="fas fa-bullseye"></i>Mục tiêu</h3>
                        <textarea class="form-control" name="muc_tieu" rows="5"
                            placeholder="Mục tiêu nghề nghiệp..."><?= htmlspecialchars($profile['muc_tieu']) ?></textarea>
                    </div>

                    <!-- Nút submit -->
                    <div class="section text-end">
                        <button type="submit" class="btn btn-primary btn-lg" name="action" value="save">
                            <i class="fas fa-save"></i> Lưu thay đổi
                        </button>
                        <button type="button" class="btn btn-primary btn-lg no-print" onclick="printCV()">
                            <i class="fas fa-print"></i> In CV
                        </button>
                        <a href="sinhvien.php" class="btn btn-outline-secondary btn-lg">
                            <i class="fas fa-sign-out-alt"></i> Thoát
                        </a>
                    </div>
                </form>
            </div>
        </div>



    </div>
    <div class="printable-area" style="display: none;">
        <div class="cv-header">
            <img src="<?= htmlspecialchars($profile['anh_dai_dien']) ?>" class="avatar-preview" alt="Ảnh đại diện">
            <h1>
                <?= htmlspecialchars($profile['ho_ten']) ?>
            </h1>
            <div class="contact-info">
                <?php if (!empty($profile['so_dien_thoai'])): ?>
                <span><i class="fas fa-phone me-2"></i>
                    <?= htmlspecialchars($profile['so_dien_thoai']) ?>
                </span>
                <?php endif; ?>
                <?php if (!empty($profile['email'])): ?>
                <span><i class="fas fa-envelope me-2"></i>
                    <?= htmlspecialchars($profile['email']) ?>
                </span>
                <?php endif; ?>
                <?php if (!empty($profile['dia_chi'])): ?>
                <span><i class="fas fa-map-marker-alt me-2"></i>
                    <?= htmlspecialchars($profile['dia_chi']) ?>
                </span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($profile['gioi_thieu'])): ?>
        <div class="cv-section">
            <h2><i class="fas fa-user me-2"></i>Giới thiệu</h2>
            <div class="cv-about">
                <?= nl2br(htmlspecialchars($profile['gioi_thieu'])) ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($profile['truong_dai_hoc']) || !empty($profile['chuyen_nganh'])): ?>
        <div class="cv-section">
            <h2><i class="fas fa-graduation-cap me-2"></i>Học vấn</h2>
            <div class="education-item">
                <div class="education-school">
                    <?= htmlspecialchars($profile['truong_dai_hoc']) ?>
                </div>
                <div class="education-major">Chuyên ngành:
                    <?= htmlspecialchars($profile['chuyen_nganh']) ?>
                </div>
                <?php if (!empty($profile['nam_tot_nghiep'])): ?>
                <div class="education-year">Năm tốt nghiệp:
                    <?= htmlspecialchars($profile['nam_tot_nghiep']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($profile['ky_nang'])): ?>
        <div class="cv-section">
            <h2><i class="fas fa-tools me-2"></i>Kỹ năng</h2>
            <div class="row">
                <?php foreach ($profile['ky_nang'] as $skill): ?>
                <div class="col-md-6">
                    <div class="skill-item">
                        <div class="skill-name">
                            <?= htmlspecialchars($skill['name']) ?>
                        </div>
                        <div class="progress">
                            <div class="progress-bar" role="progressbar"
                                style="width: <?= htmlspecialchars($skill['level']) ?>%"
                                aria-valuenow="<?= htmlspecialchars($skill['level']) ?>" aria-valuemin="0"
                                aria-valuemax="100"></div>
                        </div>
                        <div class="skill-level">
                            <?= htmlspecialchars($skill['level']) ?>%
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($profile['kinh_nghiem'])): ?>
        <div class="cv-section">
            <h2><i class="fas fa-briefcase me-2"></i>Kinh nghiệm</h2>
            <?php foreach ($profile['kinh_nghiem'] as $exp): ?>
            <div class="experience-item">
                <div class="experience-position">
                    <?= htmlspecialchars($exp['position']) ?>
                </div>
                <?php if (!empty($exp['company'])): ?>
                <div class="experience-company">
                    <?= htmlspecialchars($exp['company']) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($exp['start_date']) || !empty($exp['end_date'])): ?>
                <div class="experience-date">
                    <?= htmlspecialchars($exp['start_date']) ?> -
                    <?= htmlspecialchars($exp['end_date']) ?>
                </div>
                <?php endif; ?>
                <?php if (!empty($exp['description'])): ?>
                <div class="experience-description">
                    <?= nl2br(htmlspecialchars($exp['description'])) ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if (!empty($profile['muc_tieu'])): ?>
        <div class="cv-section">
            <h2><i class="fas fa-bullseye me-2"></i>Mục tiêu nghề nghiệp</h2>
            <div class="cv-objective">
                <?= nl2br(htmlspecialchars($profile['muc_tieu'])) ?>
            </div>
        </div>
        <?php endif; ?>
    </div>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function printCV() {
    // Tạo một bản sao của form để in
    const printContent = document.querySelector('.profile-card').cloneNode(true);
    
    // Loại bỏ các phần tử không cần in
    const elementsToRemove = printContent.querySelectorAll(
        'button, .no-print, .avatar-upload, .btn'
    );
    
    elementsToRemove.forEach(element => element.remove());
    
    // Chuyển các trường dữ liệu thành hiển thị tĩnh
   
    
    // Tạo cửa sổ in
    const printWindow = window.open('', '_blank');
    printWindow.document.open();
    
    // Thêm CSS cho bản in (giữ nguyên style như trang chính)
    printWindow.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>CV của <?= htmlspecialchars($profile['ho_ten']) ?></title>
            <meta charset="UTF-8">
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
            <style>
                /* Giữ nguyên tất cả CSS gốc */
                ${document.querySelector('style').innerHTML}
                
                /* Thêm style riêng cho bản in */
                @media print {
                    body {
                        background: white !important;
                        font-size: 14px;
                    }
                    .profile-card {
                        box-shadow: none !important;
                        border: none !important;
                    }
                    .section {
                        page-break-inside: avoid;
                    }
                    .printed-value {
                        padding: 8px;
                        border-bottom: 1px solid #eee;
                        margin-bottom: 5px;
                    }
                    .skill-item {
                        margin-bottom: 15px;
                    }
                    .skill-level-printed {
                        font-weight: bold;
                        color: var(--primary);
                    }
                    a {
                        text-decoration: none !important;
                    }
                    @page {
                        size: A4;
                        margin: 1cm;
                    }
                }
            </style>
        </head>
        <body>
            <div class="container py-4">
                ${printContent.outerHTML}
            </div>
        </body>
        </html>
    `);
    
    printWindow.document.close();
    setTimeout(() => {
        printWindow.print();
        printWindow.close();
    }, 500);
}

        // Thêm kỹ năng
        function addSkillField() {
            const container = document.getElementById('ky_nang_container');
            const index = container.children.length;

            const div = document.createElement('div');
            div.className = 'row mb-3 skill-item';
            div.innerHTML = `
                <div class="col-md-6">
                    <input type="text" class="form-control" name="ky_nang[${index}][name]" 
                           placeholder="Tên kỹ năng" required>
                </div>
                <div class="col-md-4">
                    <input type="range" class="form-range" name="ky_nang[${index}][level]" 
                           min="0" max="100" value="50"
                           oninput="this.nextElementSibling.value = this.value + '%'">
                    <output>50%</output>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger w-100" 
                            onclick="this.closest('.skill-item').remove()">
                        <i class="fas fa-trash"></i> Xóa
                    </button>
                </div>
            `;
            container.appendChild(div);
        }

        // Thêm kinh nghiệm
        function addExperienceField() {
            const container = document.getElementById('kinh_nghiem_container');
            const index = container.children.length;

            const div = document.createElement('div');
            div.className = 'experience-item mb-4 p-3 border rounded';
            div.innerHTML = `
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Vị trí <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" 
                               name="kinh_nghiem[${index}][position]" 
                               placeholder="Ví dụ: Lập trình viên" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Công ty</label>
                        <input type="text" class="form-control" 
                               name="kinh_nghiem[${index}][company]" 
                               placeholder="Tên công ty">
                    </div>
                </div>
                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Ngày bắt đầu</label>
                        <input type="date" class="form-control" 
                               name="kinh_nghiem[${index}][start_date]">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Ngày kết thúc</label>
                        <input type="date" class="form-control" 
                               name="kinh_nghiem[${index}][end_date]">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mô tả công việc</label>
                    <textarea class="form-control" rows="3"
                              name="kinh_nghiem[${index}][description]"
                              placeholder="Mô tả công việc..."></textarea>
                </div>
                <button type="button" class="btn btn-danger" 
                        onclick="this.closest('.experience-item').remove()">
                    <i class="fas fa-trash"></i> Xóa
                </button>
            `;
            container.appendChild(div);
        }
    </script>
</body>

</html>
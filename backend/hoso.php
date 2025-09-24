<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'nha_tuyen_dung') {
    header("Location: dangnhap.php");
    exit();
}

require_once 'connect.php';

$message = '';
$company_info = [];

// Lấy thông tin công ty
try {
    $stmt = $conn->prepare("SELECT * FROM cong_ty WHERE nguoi_dung_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $company_info = $result->fetch_assoc();
    $stmt->close();
    
    if (!$company_info) {
        $message = '<div class="alert alert-warning">Bạn chưa có thông tin công ty. Vui lòng tạo mới.</div>';
    }
} catch (Exception $e) {
    $message = '<div class="alert alert-danger">Lỗi khi tải thông tin: ' . $e->getMessage() . '</div>';
}

// Xử lý cập nhật
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_company'])) {
    $ten_cong_ty = trim($_POST['ten_cong_ty']);
    $dia_chi = trim($_POST['dia_chi']);
    $website = trim($_POST['website']);
    $mo_ta = trim($_POST['mo_ta']);
    $logo_url = $company_info['logo_url'] ?? '';

    // Validate
    $errors = [];
    if (empty($ten_cong_ty)) $errors[] = "Tên công ty";
    if (empty($dia_chi)) $errors[] = "Địa chỉ";
    if (empty($website)) $errors[] = "Website";
    
    if (!empty($errors)) {
        $message = '<div class="alert alert-danger">Vui lòng điền: ' . implode(", ", $errors) . '</div>';
    } else {
        // Xử lý upload logo
        if (isset($_FILES['logo_url']) && $_FILES['logo_url']['error'] == UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (in_array($_FILES['logo_url']['type'], $allowed_types) && $_FILES['logo_url']['size'] <= $max_size) {
                $upload_dir = 'uploads/logos/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $ext = pathinfo($_FILES['logo_url']['name'], PATHINFO_EXTENSION);
                $new_filename = 'logo_' . $_SESSION['user_id'] . '_' . time() . '.' . $ext;
                $target_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['logo_url']['tmp_name'], $target_path)) {
                    // Xóa logo cũ nếu tồn tại
                    if (!empty($logo_url) && file_exists($logo_url)) {
                        unlink($logo_url);
                    }
                    $logo_url = $target_path;
                }
            }
        }

        // Cập nhật database
        try {
            $stmt = $conn->prepare("UPDATE cong_ty SET 
                                  ten_cong_ty = ?, 
                                  dia_chi = ?, 
                                  website = ?, 
                                  mo_ta = ?, 
                                  logo_url = ?
                                  WHERE nguoi_dung_id = ?");
            
            $stmt->bind_param("sssssi", $ten_cong_ty, $dia_chi, $website, $mo_ta, $logo_url, $_SESSION['user_id']);
            
            if ($stmt->execute()) {
                $message = '<div class="alert alert-success">Cập nhật thành công!</div>';
                // Lấy lại dữ liệu mới
                $stmt = $conn->prepare("SELECT * FROM cong_ty WHERE nguoi_dung_id = ?");
                $stmt->bind_param("i", $_SESSION['user_id']);
                $stmt->execute();
                $result = $stmt->get_result();
                $company_info = $result->fetch_assoc();
            } else {
                $message = '<div class="alert alert-danger">Lỗi khi cập nhật</div>';
            }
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
    <title>Cập nhật công ty</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .logo-preview {
            width: 150px;
            height: 150px;
            object-fit: cover;
            border-radius: 50%;
            border: 2px dashed #ddd;
            padding: 5px;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 20px;
            font-weight: 500;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }
    </style>
</head>

<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4 class="mb-0">Thông tin công ty</h4>
                    </div>

                    <div class="card-body">
                        <?php echo $message; ?>

                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <!-- Cột hình ảnh -->
                                <div class="col-md-4 text-center">
                                    <div class="mb-4">
                                        <img src="<?php echo !empty($company_info['logo_url']) ? htmlspecialchars($company_info['logo_url']) : 'assets/default-logo.png'; ?>"
                                            class="logo-preview mb-2" id="logoPreview">
                                        <input type="file" class="form-control" name="logo_url" accept="image/*"
                                            onchange="previewImage(this)">
                                        <small class="text-muted">Định dạng: JPG, PNG (tối đa 2MB)</small>
                                    </div>

                                    <!-- Hiển thị trạng thái -->
                                    <div class="mb-3">
                                        <label class="form-label">Trạng thái</label>
                                        <?php
                                       $status_text = ($company_info['trang_thai'] == 'hoạt động') ? 'hoạt động' : 
              (($company_info['trang_thai'] == 'bị khóa') ? 'bị khóa' : 'chờ duyệt');
                                        ?>
                                        <div class="status-badge <?php echo $status_class; ?>">
                                            <?php echo $status_text; ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Cột thông tin -->
                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label class="form-label">Tên công ty <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="ten_cong_ty"
                                            value="<?php echo htmlspecialchars($company_info['ten_cong_ty'] ?? ''); ?>"
                                            required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Địa chỉ <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" name="dia_chi"
                                            value="<?php echo htmlspecialchars($company_info['dia_chi'] ?? ''); ?>"
                                            required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Website <span class="text-danger">*</span></label>
                                        <input type="url" class="form-control" name="website"
                                            value="<?php echo htmlspecialchars($company_info['website'] ?? ''); ?>"
                                            required>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label">Mô tả công ty</label>
                                        <textarea class="form-control" name="mo_ta" rows="5"><?php 
                                            echo htmlspecialchars($company_info['mo_ta'] ?? ''); 
                                        ?></textarea>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between mt-4">
                                <a href="nhatuyendung.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-arrow-left"></i> Quay lại
                                </a>
                                <button type="submit" name="update_company" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Lưu thay đổi
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input) {
            const preview = document.getElementById('logoPreview');
            const file = input.files[0];

            if (file) {
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            }
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>

</html>
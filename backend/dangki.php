<?php
require_once 'connect.php';
session_start();
$message = '';

// Kết nối DB
$conn = new mysqli("localhost", "root", "", "tuyendungvieclam");
if ($conn->connect_error) {
    die("Lỗi kết nối: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = trim($_POST['fullname']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $password_confirmation = $_POST['password_confirmation'];
    $account_type = $_POST['account_type'] ?? 'sinh_vien';
    $agreement = isset($_POST['agreement']);

    // Thông tin công ty (chỉ khi là nhà tuyển dụng)
    $company_name = trim($_POST['company_name'] ?? '');
    $company_website = trim($_POST['company_website'] ?? '');
    $company_description = trim($_POST['company_description'] ?? '');

    // Validate cơ bản
    if (!$fullname || !$email || !$password || !$password_confirmation) {
        $message = '<div class="alert alert-danger">Vui lòng điền đầy đủ thông tin.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = '<div class="alert alert-danger">Email không hợp lệ.</div>';
    } elseif (strlen($password) < 6 || strlen($password) > 25) {
        $message = '<div class="alert alert-danger">Mật khẩu phải từ 6 đến 25 ký tự.</div>';
    } elseif ($password !== $password_confirmation) {
        $message = '<div class="alert alert-danger">Mật khẩu xác nhận không khớp.</div>';
    } elseif (!$agreement) {
        $message = '<div class="alert alert-danger">Bạn phải đồng ý với điều khoản.</div>';
    } elseif ($account_type == 'nha_tuyen_dung' && (!$company_name || !$company_website)) {
        $message = '<div class="alert alert-danger">Vui lòng điền đầy đủ thông tin công ty.</div>';
    } else {
        // Kiểm tra email đã tồn tại chưa
        $stmt = $conn->prepare("SELECT id FROM nguoi_dung WHERE email=? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $message = '<div class="alert alert-danger">Email đã được sử dụng.</div>';
        } else {
            // Mã hóa mật khẩu
            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            // Trang thái mặc định khi đăng ký
            $trang_thai = 'chờ duyệt';

            $stmt->close();

            // Bắt đầu transaction
            $conn->begin_transaction();

            try {
                // Thêm user mới
                $stmt = $conn->prepare("INSERT INTO nguoi_dung (ho_ten, email, mat_khau, loai, trang_thai, ngay_tao) VALUES (?, ?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssss", $fullname, $email, $password_hash, $account_type, $trang_thai);

                if (!$stmt->execute()) {
                    throw new Exception("Lỗi khi thêm người dùng");
                }

                $user_id = $conn->insert_id;

                // Nếu là nhà tuyển dụng, thêm thông tin công ty
                if ($account_type == 'nha_tuyen_dung') {
                    $stmt = $conn->prepare("INSERT INTO cong_ty (nguoi_dung_id, ten_cong_ty, website, mo_ta, trang_thai) VALUES (?, ?, ?, ?, ?)");
                    $company_status = 'chờ duyệt'; // Trạng thái ban đầu cho công ty
                    $stmt->bind_param("issss", $user_id, $company_name, $company_website, $company_description, $company_status);
                    
                    if (!$stmt->execute()) {
                        throw new Exception("Lỗi khi thêm công ty");
                    }
                }

                // Commit transaction nếu mọi thứ thành công
                $conn->commit();
                $message = '<div class="alert alert-success">Đăng ký thành công! Bạn có thể <a href="dangnhap.php">đăng nhập</a> ngay.</div>';
                
                // Reset form bằng cách unset POST
                $_POST = array();
            } catch (Exception $e) {
                // Rollback transaction nếu có lỗi
                $conn->rollback();
                $message = '<div class="alert alert-danger">Đã có lỗi xảy ra: ' . $e->getMessage() . '</div>';
            }
        }

        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Đăng ký tài khoản - Jobs IT</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    :root {
      --primary: #4361ee;
      --primary-light: #e0e7ff;
      --secondary: #3f37c9;
      --accent: #f72585;
      --dark: #212529;
      --light: #f8f9fa;
      --gray: #6c757d;
      --success: #4cc9f0;
      --warning: #f8961e;
      --danger: #ef233c;
      --border-radius: 12px;
      --box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
      --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    }

    body {
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
      color: var(--dark);
      line-height: 1.7;
      min-height: 100vh;
      display: flex;
      align-items: center;
      padding: 20px;
    }

    .auth-container {
      display: flex;
      max-width: 1200px;
      width: 100%;
      margin: 0 auto;
      background: white;
      border-radius: var(--border-radius);
      overflow: hidden;
      box-shadow: var(--box-shadow);
      position: relative;
    }

    .auth-form-section {
      flex: 1;
      padding: 3rem;
      position: relative;
      z-index: 2;
      background: white;
    }

    .auth-header {
      margin-bottom: 2.5rem;
      text-align: center;
    }

    .auth-header h2 {
      font-size: 2rem;
      font-weight: 700;
      color: var(--dark);
      margin-bottom: 0.75rem;
      background: linear-gradient(to right, var(--primary), var(--accent));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
    }

    /* Sửa phần input group cho password */
    .password-input-group {
      display: flex;
      align-items: stretch;
    }

    .password-input-group .form-control {
      border-radius: 8px 0 0 8px !important;
    }

    .password-input-group .toggle-password {
      border-radius: 0 8px 8px 0 !important;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 15px;
      background-color: #f1f5f9;
      border: 1px solid #e2e8f0;
      border-left: none;
    }

    .auth-header p {
      color: var(--gray);
      font-size: 1rem;
      max-width: 400px;
      margin: 0 auto;
    }

    .form-group {
      margin-bottom: 1.5rem;
    }

    .form-label {
      font-weight: 500;
      color: var(--dark);
      margin-bottom: 0.75rem;
      display: block;
      font-size: 0.95rem;
    }

    .input-group {
      position: relative;
      margin-bottom: 1rem;
      transition: var(--transition);
    }

    .input-group:focus-within {
      transform: translateY(-2px);
    }

    .input-group-text {
      background-color: var(--primary-light);
      border: 1px solid rgba(67, 97, 238, 0.2);
      color: var(--primary);
      padding: 0.85rem 1rem;
      border-radius: var(--border-radius) 0 0 var(--border-radius);
      transition: var(--transition);
    }

    .form-control {
      width: 100%;
      padding: 0.85rem 1rem;
      border: 1px solid rgba(0, 0, 0, 0.1);
      border-radius: 0 var(--border-radius) var(--border-radius) 0;
      font-size: 1rem;
      transition: var(--transition);
      background-color: white;
      color: var(--dark);
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.03);
    }

    .form-control:focus {
      outline: none;
      border-color: var(--primary);
      box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.15);
    }

    .toggle-password {
      background-color: white;
      border: 1px solid rgba(0, 0, 0, 0.1);
      border-left: none;
      border-radius: 0 var(--border-radius) var(--border-radius) 0;
      padding: 0 1rem;
      cursor: pointer;
      color: var(--gray);
      transition: var(--transition);
    }

    .toggle-password:hover {
      color: var(--primary);
    }

    .password-rules {
      list-style: none;
      padding-left: 0;
      font-size: 0.85rem;
      color: var(--gray);
      margin-top: 0.5rem;
    }

    .password-rules li {
      position: relative;
      padding-left: 1.5rem;
      margin-bottom: 0.35rem;
    }

    .password-rules li:before {
      content: "✓";
      position: absolute;
      left: 0.5rem;
      color: var(--success);
    }

    .form-check {
      margin-bottom: 1.5rem;
      display: flex;
      align-items: center;
    }

    .form-check-input {
      width: 1.2em;
      height: 1.2em;
      margin-right: 0.5rem;
      border: 1px solid rgba(0, 0, 0, 0.1);
      appearance: none;
      -webkit-appearance: none;
      background-color: white;
      border-radius: 4px;
      transition: var(--transition);
      cursor: pointer;
    }

    .form-check-input:checked {
      background-color: var(--primary);
      border-color: var(--primary);
      background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20'%3e%3cpath fill='none' stroke='%23fff' stroke-linecap='round' stroke-linejoin='round' stroke-width='3' d='M6 10l3 3l6-6'/%3e%3c/svg%3e");
    }

    .form-check-label {
      color: var(--gray);
      font-size: 0.95rem;
      cursor: pointer;
    }

    .btn {
      padding: 1rem;
      border-radius: var(--border-radius);
      font-weight: 600;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      border: none;
      font-size: 1rem;
      letter-spacing: 0.5px;
      box-shadow: 0 4px 15px rgba(67, 97, 238, 0.2);
    }

    .btn-primary {
      background-color: var(--primary);
      color: white;
    }

    .btn-primary:hover {
      background-color: var(--secondary);
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(67, 97, 238, 0.3);
    }

    .divider {
      position: relative;
      height: 1px;
      background: linear-gradient(to right, transparent, rgba(0, 0, 0, 0.1), transparent);
      margin: 2rem 0;
    }

    .divider span {
      background-color: white;
      padding: 0 1rem;
      position: absolute;
      top: -15px;
      transform: translate(-50%, -50%);
      color: var(--gray);
      font-size: 0.85rem;
    }

    .social-buttons {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 1rem;
      margin-bottom: 1.5rem;
    }

    .social-btn {
      padding: 0.75rem;
      border-radius: var(--border-radius);
      font-weight: 500;
      display: flex;
      align-items: center;
      justify-content: center;
      color: white;
      text-decoration: none;
      transition: var(--transition);
      font-size: 0.9rem;
      box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .social-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .social-btn i {
      margin-right: 0.5rem;
      font-size: 1.1rem;
    }

    .social-btn.google {
      background-color: #db4437;
    }

    .social-btn.facebook {
      background-color: #4267B2;
    }

    .social-btn.linkedin {
      background-color: #0077b5;
    }

    .login-link {
      text-align: center;
      color: var(--gray);
      font-size: 0.95rem;
    }

    .login-link a {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
      transition: var(--transition);
    }

    .login-link a:hover {
      color: var(--secondary);
      text-decoration: underline;
    }

    .support-info {
      font-size: 0.85rem;
      color: var(--gray);
      margin-top: 2rem;
      text-align: center;
      padding-top: 1rem;
      border-top: 1px solid rgba(0, 0, 0, 0.05);
    }

    .support-info a {
      color: var(--primary);
      text-decoration: none;
      font-weight: 600;
    }

    .company-info {
      display: none;
      margin-top: 2rem;
      padding: 1.5rem;
      background: linear-gradient(to right, #f8f9fa, white);
      border-radius: var(--border-radius);
      border-left: 4px solid var(--primary);
      transition: var(--transition);
      box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.02);
    }

    .company-info h5 {
      color: var(--dark);
      margin-bottom: 1.5rem;
      font-weight: 600;
      position: relative;
      padding-bottom: 0.5rem;
    }

    .company-info h5:after {
      content: '';
      position: absolute;
      left: 0;
      bottom: 0;
      width: 50px;
      height: 3px;
      background: linear-gradient(to right, var(--primary), var(--accent));
      border-radius: 3px;
    }

    .alert {
      padding: 1rem 1.5rem;
      border-radius: var(--border-radius);
      margin-bottom: 2rem;
      font-size: 0.95rem;
      position: relative;
      overflow: hidden;
    }

    .alert:before {
      content: '';
      position: absolute;
      left: 0;
      top: 0;
      width: 4px;
      height: 100%;
    }

    .alert-danger {
      background-color: #fff5f5;
      color: var(--danger);
    }

    .alert-danger:before {
      background-color: var(--danger);
    }

    .alert-success {
      background-color: #f0fff4;
      color: #166534;
    }

    .alert-success:before {
      background-color: #22c55e;
    }

    .hero-section {
      flex: 1;
      padding: 3rem;
      display: none;
      background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
      color: white;
      position: relative;
      overflow: hidden;
    }

    .hero-section:before {
      content: '';
      position: absolute;
      top: -50px;
      right: -50px;
      width: 200px;
      height: 200px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.1);
    }

    .hero-section:after {
      content: '';
      position: absolute;
      bottom: -80px;
      left: -80px;
      width: 300px;
      height: 300px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.1);
    }

    .hero-content {
      position: relative;
      z-index: 2;
      height: 100%;
      display: flex;
      flex-direction: column;
      justify-content: center;
    }

    .hero-title {
      font-size: 2.5rem;
      font-weight: 800;
      line-height: 1.2;
      margin-bottom: 1.5rem;
    }

    .hero-description {
      font-size: 1.1rem;
      opacity: 0.9;
      margin-bottom: 2rem;
    }

    .feature-list {
      list-style: none;
      margin-bottom: 2rem;
    }

    .feature-list li {
      position: relative;
      padding-left: 2rem;
      margin-bottom: 1rem;
    }

    .feature-list li:before {
      content: '✓';
      position: absolute;
      left: 0;
      color: var(--success);
      font-weight: bold;
    }

    .copyright {
      font-size: 0.85rem;
      opacity: 0.8;
      margin-top: auto;
    }

    @media (min-width: 992px) {
      .hero-section {
        display: flex;
      }

      .auth-container {
        min-height: 800px;
      }
    }

    /* Animations */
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

    @keyframes float {
      0% {
        transform: translateY(0px);
      }

      50% {
        transform: translateY(-10px);
      }

      100% {
        transform: translateY(0px);
      }
    }

    .auth-form-section {
      animation: fadeIn 0.6s ease-out forwards;
    }

    .company-info {
      animation: fadeIn 0.4s ease-out;
    }

    .btn-primary {
      animation: float 3s ease-in-out infinite;
      animation-delay: 0.5s;
    }
  </style>
</head>

<body style="background-color: #f1f4f8;">
  <div class="auth-container">

    <div class="auth-form-section">
      <div class="auth-header text-center mb-4">
        <h2>Chào mừng bạn đến với Jobs IT</h2>
        <p>Cùng xây dựng một hồ sơ nổi bật và nhận được các cơ hội sự nghiệp lý tưởng</p>
      </div>

      <!-- Hiển thị thông báo -->
      <?php if (!empty($message)) echo $message; ?>

      <form id="form-register" action="" method="POST" novalidate>
        <div class="mb-3">
          <label for="fullname" class="form-label">Họ và tên</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-user"></i></span>
            <input type="text" id="fullname" name="fullname" class="form-control" placeholder="Nhập họ tên"
              value="<?php echo htmlspecialchars($_POST['fullname'] ?? '') ?>" required />
          </div>
        </div>

        <div class="mb-3">
          <label for="email" class="form-label">Email</label>
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
            <input type="email" id="email" name="email" class="form-control" placeholder="Nhập email"
              value="<?php echo htmlspecialchars($_POST['email'] ?? '') ?>" required />
          </div>
        </div>

        <div class="mb-3">
          <label>Bạn là</label>
          <div class="d-flex gap-3 mb-3">
            <div class="form-check">
              <input class="form-check-input account-type" type="radio" id="account-type-student" name="account_type"
                value="sinh_vien" <?php if (($_POST['account_type'] ?? '' )=='sinh_vien' ||
                !isset($_POST['account_type'])) echo 'checked' ; ?> />
              <label class="form-check-label" for="account-type-student">
                Sinh viên/Ứng viên
              </label>
            </div>
            <div class="form-check">
              <input class="form-check-input account-type" type="radio" id="account-type-employer" name="account_type"
                value="nha_tuyen_dung" <?php if (($_POST['account_type'] ?? '' )=='nha_tuyen_dung' ) echo 'checked' ; ?>
              />
              <label class="form-check-label" for="account-type-employer">
                Nhà tuyển dụng
              </label>
            </div>
          </div>
        </div>

        <!-- Thông tin công ty (chỉ hiển thị khi chọn nhà tuyển dụng) -->
        <div id="company-info-section" class="company-info"
          style="<?php echo (($_POST['account_type'] ?? '')== 'nha_tuyen_dung' ? 'display: block;' : 'display: none;') ?>">
          <h5>Thông tin công ty</h5>

          <div class="mb-3">
            <label for="company_name" class="form-label">Tên công ty <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-building"></i></span>
              <input type="text" id="company_name" name="company_name" class="form-control"
                placeholder="Nhập tên công ty" value="<?php echo htmlspecialchars($_POST['company_name'] ?? '') ?>" />
            </div>
          </div>

          <div class="mb-3">
            <label for="company_website" class="form-label">Website công ty <span class="text-danger">*</span></label>
            <div class="input-group">
              <span class="input-group-text"><i class="fas fa-globe"></i></span>
              <input type="url" id="company_website" name="company_website" class="form-control" placeholder="https://"
                value="<?php echo htmlspecialchars($_POST['company_website'] ?? '') ?>" />
            </div>
          </div>

          <div class="mb-3">
            <label for="company_description" class="form-label">Mô tả công ty</label>
            <textarea id="company_description" name="company_description" class="form-control" rows="3"
              placeholder="Mô tả ngắn về công ty"><?php echo htmlspecialchars($_POST['company_description'] ?? '') ?></textarea>
          </div>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Mật khẩu</label>
          <div class="input-group password-input-group">
            <input type="password" id="password" name="password" class="form-control" placeholder="Nhập mật khẩu"
              required />
            <button type="button" class="toggle-password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
          <ul class="password-rules small text-muted mt-2">
            <li>Mật khẩu từ 6 đến 25 ký tự</li>
            <li>Bao gồm chữ hoa, chữ thường và ký tự số</li>
          </ul>
        </div>

        <div class="mb-3">
          <label for="password_confirmation" class="form-label">Xác nhận mật khẩu</label>
          <div class="input-group password-input-group">
            <input type="password" id="password_confirmation" name="password_confirmation" class="form-control"
              placeholder="Nhập lại mật khẩu" required />
            <button type="button" class="toggle-password">
              <i class="fas fa-eye"></i>
            </button>
          </div>
        </div>


        <div class="form-check mb-3">
          <input class="form-check-input" type="checkbox" id="agreement" name="agreement" <?php if
            (isset($_POST['agreement'])) echo 'checked' ; ?> />
          <label class="form-check-label" for="agreement">
            Tôi đã đọc và đồng ý với <a href="#" target="_blank">Điều khoản dịch vụ</a> và <a href="#"
              target="_blank">Chính sách bảo mật</a>
          </label>
        </div>
        <button type="submit" class="btn btn-primary w-100">Đăng ký</button>
        <div class="divider text-center my-3 text-muted position-relative">
          <span class="bg-white px-2 position-relative">Hoặc đăng nhập bằng</span>
        </div>
        <div class="d-flex flex-column gap-2">
          <a href="#" class="btn btn-outline-danger d-flex align-items-center justify-content-center">
            <i class="fab fa-google me-2"></i> Google
          </a>
          <a href="#" class="btn btn-primary d-flex align-items-center justify-content-center"
            style="background-color: #3b5998;">
            <i class="fab fa-facebook-f me-2"></i> Facebook
          </a>
          <a href="#" class="btn btn-info d-flex align-items-center justify-content-center"
            style="background-color: #0077b5; color:white;">
            <i class="fab fa-linkedin-in me-2"></i> LinkedIn
          </a>
        </div>
        <div class="text-center mt-3">
          Bạn đã có tài khoản? <a href="dangnhap.php">Đăng nhập ngay</a>
        </div>
        <div class="support-info text-center mt-4 text-muted small">
          <p>Bạn gặp khó khăn khi tạo tài khoản? Vui lòng gọi tới số <a href="tel:02466805588"
              class="text-danger fw-bold">(024) 805994</a> (giờ hành chính).</p>
        </div>
      </form>
    </div>
    <div class="hero-section d-none d-md-flex flex-column justify-content-center align-items-center text-white">
      <div class="text-center px-4">
        <h1 class="hero-title">Tiếp lợi thế<br>Nối thành công</h1>
        <p class="hero-description mt-3">Hệ sinh thái nhân sự tiên phong<br>ứng dụng công nghệ tại Việt Nam</p>
        <p class="copyright mt-4">© 2023 CareerConnect. All Rights Reserved.</p>
      </div>
    </div>
  </div>
  <script>
    document.querySelectorAll('.account-type').forEach(radio => {
      radio.addEventListener('change', function () {
        const companyInfoSection = document.getElementById('company-info-section');
        if (this.value === 'nha_tuyen_dung') {
          companyInfoSection.style.display = 'block';

          document.getElementById('company_name').required = true;
          document.getElementById('company_website').required = true;
        } else {
          companyInfoSection.style.display = 'none';
          document.getElementById('company_name').required = false;
          document.getElementById('company_website').required = false;
        }
      });
    });
    document.querySelectorAll('.toggle-password').forEach(button => {
      button.addEventListener('click', function () {
        const input = this.parentNode.querySelector('input');
        const icon = this.querySelector('i');
        if (input.type === 'password') {
          input.type = 'text';
          icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
          input.type = 'password';
          icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
      });
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
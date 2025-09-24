<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

// 1. CÀI ĐẶT VÀ CẤU HÌNH PHPMailer
require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
require __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';
use PHPMailer\PHPMailer\PHPMailer;
// 2. KẾT NỐI DATABASE
$conn = new mysqli("localhost", "root", "", "tuyendungvieclam");
if ($conn->connect_error) {
    die("Lỗi kết nối database: " . $conn->connect_error);
}



define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USERNAME', 'nhuy90331@gmail.com'); // Nên đưa vào biến môi trường
define('SMTP_PASSWORD', 'hborczshanttwuba');   // Nên đưa vào biến môi trường
define('EMAIL_FROM', 'no-reply@jobsit.com');
define('EMAIL_FROM_NAME', 'Jobs IT');
define('BASE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]");
// 4. HÀM GỬI EMAIL RESET MẬT KHẨU
function sendResetPasswordEmail($email, $reset_link) {
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';
        $mail->SMTPDebug = 0; // Tắt debug khi chạy production

        $mail->setFrom(EMAIL_FROM, EMAIL_FROM_NAME);
        $mail->addAddress($email);
        $mail->isHTML(true);
        $mail->Subject = 'Đặt lại mật khẩu - Jobs IT';
        
        $mail->Body = sprintf('
            <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;">
                <h2 style="color: #4361ee;">Đặt lại mật khẩu</h2>
                <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.</p>
                <p style="text-align: center; margin: 25px 0;">
                    <a href="%s" style="background-color: #4361ee; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;">
                        Đặt lại mật khẩu
                    </a>
                </p>
                <p><small>%s</small></p>
                <p><em>Liên kết này sẽ hết hạn sau 1 giờ.</em></p>
            </div>',
            htmlspecialchars($reset_link),
            htmlspecialchars($reset_link)
        );
        
        $mail->AltBody = "Để đặt lại mật khẩu, vui lòng truy cập: $reset_link\n\nLiên kết này sẽ hết hạn sau 1 giờ.";
        
        return $mail->send();
    } catch (Exception $e) {
        error_log("Lỗi gửi email: " . $e->getMessage());
        return false;
    }
}
// Xử lý đăng nhập thành công


// 5. XỬ LÝ FORM
$message = '';
$page = isset($_GET['page']) ? htmlspecialchars($_GET['page']) : 'login';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['forgot_password'])) {
        // Xử lý quên mật khẩu
        $email = trim($_POST['email']);
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = '<div class="alert alert-danger">Email không hợp lệ.</div>';
        } else {
            // Kiểm tra email có tồn tại không
            $stmt = $conn->prepare("SELECT id, reset_attempts, last_reset_request FROM nguoi_dung WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows == 1) {
                $user = $result->fetch_assoc();
                $now = time();
                $lastRequest = strtotime($user['last_reset_request']);
                
                // Kiểm tra giới hạn yêu cầu
                if ($user['reset_attempts'] >= 3) {
                    $timeSinceLast = $now - $lastRequest;
                    if ($timeSinceLast < 3600) {
                        $remainingTime = ceil((3600 - $timeSinceLast)/60);
                        $message = '<div class="alert alert-danger">Bạn đã yêu cầu quá nhiều lần. Vui lòng thử lại sau '.$remainingTime.' phút.</div>';
                    } else {
                        // Reset counter nếu đã quá 1 giờ
                        $resetStmt = $conn->prepare("UPDATE nguoi_dung SET reset_attempts = 0 WHERE email = ?");
                        $resetStmt->bind_param("s", $email);
                        $resetStmt->execute();
                    }
                }
                
                if (empty($message)) {
                    // Tạo token và thời hạn
                    $token = bin2hex(random_bytes(32));
                    $expires = date("Y-m-d H:i:s", time() + 3600);
                    
                    // Cập nhật database
                    $updateStmt = $conn->prepare("UPDATE nguoi_dung SET 
                        reset_token = ?, 
                        reset_expires = ?, 
                        reset_attempts = reset_attempts + 1, 
                        last_reset_request = NOW() 
                        WHERE email = ?");
                    $updateStmt->bind_param("sss", $token, $expires, $email);
                    
                    if ($updateStmt->execute()) {
                        $reset_link = BASE_URL . "/tuyendungvieclam/backend/reset_password.php?token=$token";
                        if (sendResetPasswordEmail($email, $reset_link)) {
                            $message = '<div class="alert alert-success">Hướng dẫn đặt lại mật khẩu đã được gửi đến email của bạn.</div>';
                        } else {
                            $message = '<div class="alert alert-warning">Đã có lỗi xảy ra khi gửi email. Vui lòng thử lại sau.</div>';
                            // Hoàn lại số lần attempt nếu gửi mail thất bại
                            $conn->query("UPDATE nguoi_dung SET reset_attempts = reset_attempts - 1 WHERE email = '$email'");
                        }
                    }
                }
            } else {
                $message = '<div class="alert alert-danger">Email không tồn tại trong hệ thống.</div>';
            }
        }
    } else {
   $email = trim($_POST['email']);
$password = $_POST['password'];

if (empty($email) || empty($password)) {
    $message = '<div class="alert alert-danger">Vui lòng nhập đầy đủ thông tin.</div>';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $message = '<div class="alert alert-danger">Email không hợp lệ.</div>';
} else {
    $stmt = $conn->prepare("SELECT id, ho_ten, email, mat_khau, loai, trang_thai FROM nguoi_dung WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        
        if ($user['trang_thai'] !== 'đang hoạt động') {
            $message = '<div class="alert alert-danger">Tài khoản bị khóa hoặc chưa kích hoạt.</div>';
        } elseif (password_verify($password, $user['mat_khau'])) {
            // Đăng nhập thành công
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['ho_ten'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_type'] = $user['loai'];
            
            // Lưu thông tin user vào session dạng mảng
            $_SESSION['user'] = [
                'id' => $user['id'],
                'ho_ten' => $user['ho_ten'],
                'email' => $user['email'],
                'loai' => $user['loai']
            ];
            
            // Xử lý redirect nếu có
            if (isset($_GET['redirect'])) {
                header("Location: ".urldecode($_GET['redirect']));
                exit();
            }
            
            // Chuyển hướng theo loại tài khoản
            switch ($user['loai']) {
                case 'admin': 
                   header("Location: /tuyendungvieclam/backend/Admin/admin.php");
                    exit();
                case 'nha_tuyen_dung': 
                    header("Location: nhatuyendung.php"); 
                    exit();
                case 'sinh_vien': 
                    header("Location: sinhvien.php"); 
                    exit();
                default: 
                    $message = '<div class="alert alert-danger">Loại tài khoản không hợp lệ.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">Mật khẩu không đúng.</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Email chưa được đăng ký.</div>';
    }
}
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jobs IT - <?php echo htmlspecialchars(ucfirst($page)) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
       :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --secondary: #3f37c9;
            --accent: #f72585;
            --dark: #1a1a2e;
            --light: #f8f9fa;
            --gray: #64748b;
            --danger: #ef233c;
            --success: #2a9d8f;
            --border-radius: 10px;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            color: var(--dark);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            line-height: 1.6;
        }

        .auth-container {
            width: 100%;
            max-width: 480px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            animation: fadeInUp 0.5s ease;
        }

        .auth-header {
            padding: 30px;
            text-align: center;
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }

        .auth-header h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .auth-body {
            padding: 30px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .input-group {
            display: flex;
            border: 1px solid #e2e8f0;
            border-radius: var(--border-radius);
            overflow: hidden;
            transition: var(--transition);
        }

        .input-group:focus-within {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
        }

        .input-group-text {
            padding: 12px 15px;
            background: #f8fafc;
            color: var(--gray);
        }

        .form-control {
            flex: 1;
            padding: 12px 15px;
            border: none;
            outline: none;
            background: white;
        }

        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: var(--border-radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--secondary));
            color: white;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--secondary));
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .btn-link {
            background: none;
            color: var(--primary);
            text-decoration: underline;
            padding: 0;
            width: auto;
            text-decoration:  none;
        }

        .auth-footer {
            padding: 20px;
            text-align: center;
            border-top: 1px solid #f1f5f9;
            font-size: 14px;
            color: var(--gray);
        }

        .alert {
            padding: 12px 20px;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            position: relative;
        }

        .alert-danger {
            background-color: #fee2e2;
            color: #b91c1c;
            border-left: 4px solid var(--danger);
        }

        .alert-success {
            background-color: #dcfce7;
            color: #166534;
            border-left: 4px solid var(--success);
        }

        .text-center {
            text-align: center;
        }

        .mt-3 {
            margin-top: 15px;
        }

        .toggle-password {
            background: none;
            border: none;
            padding: 0 15px;
            color: var(--gray);
            cursor: pointer;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 576px) {
            .auth-header, .auth-body {
                padding: 20px;
            }
            
            .auth-header h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <?php if ($page == 'login'): ?>
            <!-- TRANG ĐĂNG NHẬP -->
            <div class="auth-header">
                <h2>Đăng nhập</h2>
                <p>Chào mừng bạn trở lại</p>
            </div>
            <div class="auth-body">
                <?php echo $message; ?>
                <form method="POST" autocomplete="off">
                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control" required 
                                   value="<?php echo htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="password" class="form-label">Mật khẩu</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" id="password" name="password" class="form-control" required autocomplete="new-password">
                            <button type="button" class="toggle-password"><i class="fas fa-eye"></i></button>
                        </div>
                        <div class="text-center mt-3">
                            <a href="?page=forgot" class="btn-link">Quên mật khẩu?</a>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Đăng nhập</button>
                </form>
            </div>
            <div class="auth-footer">
                Chưa có tài khoản? <a href="dangki.php">Đăng ký ngay</a>
            </div>
        <?php elseif ($page == 'forgot'): ?>
            <!-- TRANG QUÊN MẬT KHẨU -->
            <div class="auth-header">
                <h2>Quên mật khẩu</h2>
                <p>Nhập email để đặt lại mật khẩu</p>
            </div>
            <div class="auth-body">
                <?php echo $message; ?>
                <form method="POST" autocomplete="off">
                    <input type="hidden" name="forgot_password" value="1">
                    <div class="form-group">
                        <label for="email" class="form-label">Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">Gửi yêu cầu</button>
                    <div class="text-center mt-3">
                        <a href="?page=login" class="btn-link">Quay lại đăng nhập</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <script>
        // Hiển thị/ẩn mật khẩu
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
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
</body>
</html>
<?php $conn->close(); ?>
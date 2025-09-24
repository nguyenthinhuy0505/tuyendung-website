<?php
// Bật báo cáo lỗi để debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Kết nối database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tuyendungvieclam";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("<div class='alert alert-danger'>Kết nối database thất bại: " . $conn->connect_error . "</div>");
}

// Khởi tạo biến
$error = '';
$success = '';
$valid_token = false;
$email = '';

// Xử lý token từ URL
if (isset($_GET['token'])) {
    $token = $conn->real_escape_string($_GET['token']);
    
    // Debug: Hiển thị token nhận được
    echo "<!-- Debug: Token received: $token -->";
    
    // Kiểm tra token trong database
    $sql = "SELECT email, reset_expires FROM nguoi_dung WHERE reset_token = ? LIMIT 1";
    $stmt = $conn->prepare($sql);
    
    if ($stmt === false) {
        die("<div class='alert alert-danger'>Lỗi chuẩn bị câu lệnh SQL: " . $conn->error . "</div>");
    }
    
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    // Debug: Số kết quả trả về
    echo "<!-- Debug: Found " . $result->num_rows . " matching tokens -->";
    
    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        $email = $user['email'];
        
        // Kiểm tra thời hạn token
        $now = new DateTime();
        $expires = new DateTime($user['reset_expires']);
        
        if ($expires > $now) {
            $valid_token = true;
            echo "<!-- Debug: Token is valid -->";
        } else {
            $error = "Liên kết đã hết hạn. Vui lòng yêu cầu liên kết mới.";
            echo "<!-- Debug: Token expired -->";
        }
    } else {
        $error = "Liên kết không hợp lệ.";
        echo "<!-- Debug: Token not found -->";
    }
    
    $stmt->close();
}

// Xử lý form submit
if ($_SERVER["REQUEST_METHOD"] == "POST" && $valid_token) {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate mật khẩu
    if (empty($new_password)) {
        $error = "Vui lòng nhập mật khẩu mới";
    } elseif (strlen($new_password) < 8) {
        $error = "Mật khẩu phải có ít nhất 8 ký tự";
    } elseif ($new_password !== $confirm_password) {
        $error = "Mật khẩu xác nhận không khớp";
    } else {
        // Hash mật khẩu mới
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        
        // Cập nhật mật khẩu và xóa token
        $sql = "UPDATE nguoi_dung SET 
                mat_khau = ?, 
                reset_token = NULL, 
                reset_expires = NULL 
                WHERE email = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $hashed_password, $email);
        
        if ($stmt->execute()) {
            $success = "Mật khẩu đã được cập nhật thành công!";
            $valid_token = false; // Đánh dấu token đã sử dụng
        } else {
            $error = "Có lỗi xảy ra khi cập nhật mật khẩu: " . $conn->error;
        }
        
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu - JobsIT</title>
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

        .form-control {
            flex: 1;
            padding: 12px 15px;
            border: none;
            outline: none;
            background: white;
        }

        .toggle-password {
            background: none;
            border: none;
            padding: 0 15px;
            color: var(--gray);
            cursor: pointer;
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
            text-decoration: none;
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
        }

        .text-center {
            text-align: center;
        }

        .mt-3 {
            margin-top: 15px;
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
        <div class="auth-header">
            <h2>Đặt lại mật khẩu</h2>
        </div>
        
        <div class="auth-body">
            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
                <div class="text-center mt-3">
                    <a href="dangnhap.php" class="btn btn-primary">Đăng nhập ngay</a>
                </div>
            <?php elseif (!$valid_token): ?>
                <div class="alert alert-danger">
                    <?= !empty($error) ? htmlspecialchars($error) : 'Liên kết không hợp lệ hoặc đã hết hạn' ?>
                    <div class="mt-2 text-center">
                        <a href="forgot_password.php" class="btn-link">Yêu cầu liên kết mới</a>
                    </div>
                </div>
            <?php else: ?>
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST">
                    <div class="form-group">
                        <label class="form-label" for="new_password">Mật khẩu mới (tối thiểu 8 ký tự)</label>
                        <div class="input-group">
                            <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8">
                            <button type="button" class="toggle-password">👁️</button>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="confirm_password">Xác nhận mật khẩu</label>
                        <div class="input-group">
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="8">
                            <button type="button" class="toggle-password">👁️</button>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Đặt lại mật khẩu</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Hiển thị/ẩn mật khẩu
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const input = this.parentElement.querySelector('input');
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                this.textContent = isPassword ? '👁️‍🗨️' : '👁️';
            });
        });

        // Validate form client-side
        document.querySelector('form')?.addEventListener('submit', function(e) {
            const password = document.getElementById('new_password').value;
            const confirm = document.getElementById('confirm_password').value;
            
            if (password !== confirm) {
                alert('Mật khẩu xác nhận không khớp!');
                e.preventDefault();
            }
        });
    </script>
</body>
</html>
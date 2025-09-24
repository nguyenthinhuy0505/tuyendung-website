<?php
// Kết nối database

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tuyendungvieclam";


// Khởi tạo biến thông báo
$notification = ['type' => '', 'message' => ''];

// Xử lý khi form được submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Lấy và validate dữ liệu
        $cong_ty_id = filter_input(INPUT_POST, 'cong_ty_id', FILTER_SANITIZE_NUMBER_INT);
        $tieu_de = filter_input(INPUT_POST, 'tieu_de', FILTER_SANITIZE_STRING);
        $mo_ta = filter_input(INPUT_POST, 'mo_ta', FILTER_SANITIZE_STRING);
        $dia_diem = filter_input(INPUT_POST, 'dia_diem', FILTER_SANITIZE_STRING);
        $muc_luong = filter_input(INPUT_POST, 'muc_luong', FILTER_SANITIZE_STRING);
        $loai_viec_lam = filter_input(INPUT_POST, 'loai_viec_lam', FILTER_SANITIZE_STRING);
        $han_nop = $_POST['han_nop'];
        $ngay_dang = $_POST['ngay_dang'];
        
        // Chuẩn bị câu lệnh SQL
        $stmt = $conn->prepare("INSERT INTO `viec_lam` 
                               (`cong_ty_id`, `tieu_de`, `mo_ta`, `dia_diem`, `muc_luong`, `loai_viec_lam`, `han_nop`, `ngay_dang`) 
                               VALUES (:cong_ty_id, :tieu_de, :mo_ta, :dia_diem, :muc_luong, :loai_viec_lam, :han_nop, :ngay_dang)");
        
        $stmt->execute([
            ':cong_ty_id' => $cong_ty_id,
            ':tieu_de' => $tieu_de,
            ':mo_ta' => $mo_ta,
            ':dia_diem' => $dia_diem,
            ':muc_luong' => $muc_luong,
            ':loai_viec_lam' => $loai_viec_lam,
            ':han_nop' => $han_nop,
            ':ngay_dang' => $ngay_dang
        ]);
        
        $notification['type'] = 'success';
        $notification['message'] = 'Đăng tin tuyển dụng thành công!';
        
    } catch(PDOException $e) {
        $notification['type'] = 'error';
        $notification['message'] = 'Lỗi: ' . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Form Tuyển Dụng Chuyên Nghiệp</title>
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
  <style>
    /* Biến màu sắc */
    :root {
      --primary: #6c5ce7;
      --primary-dark: #5649c0;
      --secondary: #00cec9;
      --accent: #fd79a8;
      --light: #f8f9fa;
      --dark: #2d3436;
      --gray: #636e72;
      --success: #00b894;
      --error: #d63031;
      --warning: #fdcb6e;
    }

    /* Reset và font chữ */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: 'Poppins', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
    }

    body {
      background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
      color: var(--dark);
      line-height: 1.6;
      min-height: 100vh;
      padding: 2rem;
    }

    /* Container chính */
    .container {
      max-width: 1000px;
      margin: 2rem auto;
      background: white;
      border-radius: 20px;
      box-shadow: 0 15px 50px rgba(0, 0, 0, 0.1);
      overflow: hidden;
      animation: fadeIn 0.6s ease-out;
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

    /* Header */
    .header {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      color: white;
      padding: 2.5rem;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .header::before {
      content: "";
      position: absolute;
      top: -50px;
      right: -50px;
      width: 200px;
      height: 200px;
      background: rgba(255, 255, 255, 0.1);
      border-radius: 50%;
    }

    .header::after {
      content: "";
      position: absolute;
      bottom: -80px;
      left: -80px;
      width: 300px;
      height: 300px;
      background: rgba(255, 255, 255, 0.05);
      border-radius: 50%;
    }

    .header h1 {
      font-size: 2.5rem;
      margin-bottom: 0.5rem;
      position: relative;
      z-index: 1;
      text-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .header p {
      font-size: 1.1rem;
      opacity: 0.9;
      position: relative;
      z-index: 1;
    }

    .header i {
      margin-right: 10px;
    }

    /* Form styling */
    .recruitment-form {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 1.5rem;
      padding: 2.5rem;
    }

    .form-group {
      margin-bottom: 1.5rem;
      position: relative;
    }

    .form-group.full-width {
      grid-column: span 2;
    }

    label {
      display: block;
      margin-bottom: 0.8rem;
      font-weight: 600;
      color: var(--dark);
      font-size: 0.95rem;
      position: relative;
      padding-left: 5px;
    }

    label i {
      margin-right: 8px;
      color: var(--primary);
      width: 20px;
      text-align: center;
    }

    .input-field {
      width: 100%;
      padding: 14px 18px;
      border: 2px solid #e0e3ff;
      border-radius: 12px;
      font-size: 1rem;
      transition: all 0.3s ease;
      background-color: #f8f9ff;
      color: var(--dark);
    }

    .input-field:focus {
      border-color: var(--primary);
      outline: none;
      box-shadow: 0 0 0 4px rgba(108, 92, 231, 0.15);
      background-color: white;
    }

    textarea.input-field {
      min-height: 150px;
      resize: vertical;
      line-height: 1.6;
    }

    select.input-field {
      appearance: none;
      background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='%236c5ce7'%3e%3cpath d='M7 10l5 5 5-5z'/%3e%3c/svg%3e");
      background-repeat: no-repeat;
      background-position: right 18px center;
      background-size: 1.2em;
    }

    /* Button styling */
    .submit-btn {
      background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
      color: white;
      border: none;
      padding: 16px;
      font-size: 1.1rem;
      border-radius: 12px;
      cursor: pointer;
      transition: all 0.4s ease;
      font-weight: 600;
      letter-spacing: 0.5px;
      width: 100%;
      box-shadow: 0 5px 15px rgba(108, 92, 231, 0.2);
      position: relative;
      overflow: hidden;
    }

    .submit-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(108, 92, 231, 0.3);
    }

    .submit-btn:active {
      transform: translateY(1px);
    }

    .submit-btn i {
      margin-right: 10px;
    }

    .submit-btn::after {
      content: "";
      position: absolute;
      top: -50%;
      left: -50%;
      width: 200%;
      height: 200%;
      background: linear-gradient(to right,
          rgba(255, 255, 255, 0) 0%,
          rgba(255, 255, 255, 0.1) 50%,
          rgba(255, 255, 255, 0) 100%);
      transform: rotate(30deg);
      transition: all 0.3s ease;
    }

    .submit-btn:hover::after {
      left: 100%;
    }

    /* Thông báo từ PHP */
    .notification {
      padding: 18px 20px;
      margin: 0 2.5rem;
      border-radius: 12px;
      font-weight: 500;
      display: flex;
      align-items: center;
      animation: slideDown 0.4s ease-out;
      position: relative;
      overflow: hidden;
      box-shadow: 0 3px 10px rgba(0, 0, 0, 0.05);
    }

    @keyframes slideDown {
      from {
        opacity: 0;
        transform: translateY(-20px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .notification i {
      margin-right: 12px;
      font-size: 1.2rem;
    }

    .success {
      background-color: rgba(0, 184, 148, 0.15);
      color: var(--success);
      border-left: 4px solid var(--success);
    }

    .error {
      background-color: rgba(214, 48, 49, 0.15);
      color: var(--error);
      border-left: 4px solid var(--error);
    }

    /* Responsive design */
    @media (max-width: 768px) {
      .recruitment-form {
        grid-template-columns: 1fr;
        padding: 1.5rem;
      }

      .form-group.full-width {
        grid-column: span 1;
      }

      .header {
        padding: 1.8rem;
      }

      .header h1 {
        font-size: 2rem;
      }
    }

    /* Hiệu ứng khi hover input */
    .input-wrapper {
      position: relative;
    }

    .input-wrapper::after {
      content: "";
      position: absolute;
      bottom: 0;
      left: 0;
      width: 0;
      height: 2px;
      background: var(--primary);
      transition: width 0.3s ease;
    }

    .input-field:focus+.input-wrapper::after {
      width: 100%;
    }

    /* Custom checkbox cho loại việc làm nếu cần */
    .checkbox-option {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
    }

    .checkbox-option input {
      margin-right: 10px;
      accent-color: var(--primary);
    }

    /* Date picker custom */
    input[type="date"]::-webkit-calendar-picker-indicator {
      filter: invert(0.5);
      cursor: pointer;
    }

    input[type="date"]::-webkit-calendar-picker-indicator:hover {
      filter: invert(0.3);
    }

    /* Floating labels effect (optional) */
    .floating-label {
      position: relative;
    }

    .floating-label label {
      position: absolute;
      top: 14px;
      left: 18px;
      transition: all 0.3s ease;
      pointer-events: none;
      color: var(--gray);
    }

    .floating-label .input-field:focus+label,
    .floating-label .input-field:not(:placeholder-shown)+label {
      top: -10px;
      left: 10px;
      font-size: 0.8rem;
      background: white;
      padding: 0 8px;
      color: var(--primary);
    }
  </style>
</head>

<body>
  <div class="container">
    <div class="header">
      <h1><i class="fas fa-briefcase"></i> Đăng Tin Tuyển Dụng</h1>
      <p>Điền đầy đủ thông tin bên dưới để đăng tin tuyển dụng</p>
    </div>

    <?php if (!empty($notification['message'])): ?>
    <div class="notification <?= $notification['type'] ?>">
      <?= $notification['message'] ?>
    </div>
    <?php endif; ?>

    <form class="recruitment-form" method="POST" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>">
      <input type="hidden" name="id" value="AUTO_INCREMENT">

      <div class="form-group">
        <label for="cong_ty_id"><i class="fas fa-building"></i> Mã Công Ty</label>
        <input type="text" id="cong_ty_id" name="cong_ty_id" class="input-field" required>
      </div>

      <div class="form-group">
        <label for="tieu_de"><i class="fas fa-heading"></i> Tiêu Đề</label>
        <input type="text" id="tieu_de" name="tieu_de" class="input-field" required
          placeholder="Ví dụ: Tuyển Lập Trình Viên PHP">
      </div>

      <div class="form-group full-width">
        <label for="mo_ta"><i class="fas fa-file-alt"></i> Mô Tả Công Việc</label>
        <textarea id="mo_ta" name="mo_ta" class="input-field" required></textarea>
      </div>

      <div class="form-group">
        <label for="dia_diem"><i class="fas fa-map-marker-alt"></i> Địa Điểm</label>
        <input type="text" id="dia_diem" name="dia_diem" class="input-field" required
          placeholder="Ví dụ: Hà Nội, TP.HCM">
      </div>

      <div class="form-group">
        <label for="muc_luong"><i class="fas fa-money-bill-wave"></i> Mức Lương</label>
        <input type="text" id="muc_luong" name="muc_luong" class="input-field" required
          placeholder="Ví dụ: 15-20 triệu, Thỏa thuận">
      </div>

      <div class="form-group">
        <label for="loai_viec_lam"><i class="fas fa-clock"></i> Loại Việc Làm</label>
        <select id="loai_viec_lam" name="loai_viec_lam" class="input-field" required>
          <option value="">-- Chọn loại việc làm --</option>
          <option value="Toàn thời gian">Toàn thời gian</option>
          <option value="Bán thời gian">Bán thời gian</option>
          <option value="Thực tập">Thực tập</option>
          <option value="Freelance">Freelance</option>
          <option value="Remote">Remote (Làm từ xa)</option>
        </select>
      </div>

      <div class="form-group">
        <label for="han_nop"><i class="fas fa-calendar-times"></i> Hạn Nộp Hồ Sơ</label>
        <input type="date" id="han_nop" name="han_nop" class="input-field" required>
      </div>

      <div class="form-group">
        <label for="ngay_dang"><i class="fas fa-calendar-check"></i> Ngày Đăng</label>
        <input type="date" id="ngay_dang" name="ngay_dang" class="input-field" required>
      </div>

      <div class="form-group full-width">
        <button type="submit" class="submit-btn">
          <i class="fas fa-paper-plane"></i> Đăng Tin Tuyển Dụng
        </button>
      </div>
    </form>
  </div>

  <script>
    // Set ngày đăng mặc định là ngày hiện tại
    document.getElementById('ngay_dang').valueAsDate = new Date();

    // Validate form client-side
    document.querySelector('form').addEventListener('submit', function (e) {
      let isValid = true;

      // Kiểm tra tất cả các trường required
      document.querySelectorAll('[required]').forEach(field => {
        if (!field.value.trim()) {
          field.style.borderColor = '#ff3333';
          isValid = false;
        } else {
          field.style.borderColor = '#e0e0e0';
        }
      });

      if (!isValid) {
        e.preventDefault();
        alert('Vui lòng điền đầy đủ thông tin bắt buộc!');
      }
    });
  </script>
</body>

</html>
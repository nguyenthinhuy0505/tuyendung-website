<?php
session_start();
require_once 'connect.php';
require_once 'auth.php';
require_role(['sinh_vien']);

// Lấy thông tin người dùng từ session
$user_id = $_SESSION['user_id'] ?? 0;

// Khởi tạo biến thông báo
$notification = [];
if (isset($_GET['success'])) {
    $notification['type'] = 'success';
    $notification['message'] = 'Thao tác thành công!';
}

// Khởi tạo biến cho dữ liệu
$user = [];
$jobs = [];
$unread_count = 0;
$latest_notification = 'Không có thông báo mới';

try {
    // Lấy thông tin người dùng
    $stmt = $conn->prepare("SELECT ho_ten, loai FROM nguoi_dung WHERE id = ?");
    if ($stmt === false) {
        throw new Exception("Lỗi chuẩn bị câu lệnh SQL: " . $conn->error);
    }

    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        throw new Exception("Lỗi thực thi câu lệnh SQL: " . $stmt->error);
    }

    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $_SESSION['ho_ten'] = $user['ho_ten'];
        $_SESSION['loai'] = $user['loai'];
        
        // Nếu không phải sinh viên thì chuyển hướng
        if ($_SESSION['loai'] !== 'sinh_vien') {
            header("Location: admin.php");
            exit();
        }
    } else {
        header("Location: dangnhap.php");
        exit();
    }
    $stmt->close();

    // Lấy danh sách việc làm
    $jobs_query = "SELECT v.*, c.ten_cong_ty, c.logo_url 
                   FROM viec_lam v 
                   JOIN cong_ty c ON v.cong_ty_id = c.id 
                   ORDER BY v.ngay_dang DESC 
                   LIMIT 6";
    $jobs_result = $conn->query($jobs_query);
    if ($jobs_result) {
        $jobs = $jobs_result->fetch_all(MYSQLI_ASSOC);
    }

    // Đếm số thông báo chưa đọc
    $count_query = "SELECT COUNT(*) AS unread_count 
                    FROM thong_bao 
                    WHERE nguoi_dung_id = ? AND trang_thai = 'chưa đọc'";
    $stmt = $conn->prepare($count_query);
    if ($stmt === false) {
        throw new Exception("Lỗi chuẩn bị câu lệnh đếm thông báo: " . $conn->error);
    }

    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        throw new Exception("Lỗi thực thi đếm thông báo: " . $stmt->error);
    }

    $count_result = $stmt->get_result()->fetch_assoc();
    $unread_count = (int)($count_result['unread_count'] ?? 0);
    $stmt->close();

    // Lấy thông báo mới nhất (chỉ lấy thông báo chưa đọc)
    $notif_query = "SELECT noi_dung 
                    FROM thong_bao 
                    WHERE nguoi_dung_id = ? AND trang_thai = 'chưa đọc'
                    ORDER BY ngay_tao DESC 
                    LIMIT 1";
    $stmt = $conn->prepare($notif_query);
    if ($stmt === false) {
        throw new Exception("Lỗi chuẩn bị câu lệnh thông báo: " . $conn->error);
    }

    $stmt->bind_param("i", $user_id);
    if (!$stmt->execute()) {
        throw new Exception("Lỗi thực thi lấy thông báo: " . $stmt->error);
    }

    $notif_result = $stmt->get_result()->fetch_assoc();
    if (!empty($notif_result['noi_dung'])) {
        $latest_notification = $notif_result['noi_dung'];
    }
    $stmt->close();

} catch (Exception $e) {
    error_log("Lỗi hệ thống: " . $e->getMessage());
    $notification['type'] = 'error';
    $notification['message'] = 'Đã xảy ra lỗi hệ thống';
} finally {
    if (isset($conn) && $conn instanceof mysqli) {
        $conn->close();
    }
}
$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $message = $_POST['message'];
    $sql = "INSERT INTO chat_messages (user_id, message) VALUES (?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("is", $user_id, $message);

    if ($stmt->execute()) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Tin nhắn đã được gửi']);
        exit;
    } else {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Không thể gửi tin nhắn']);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description"
    content="Jobs IT - Nền tảng hỗ trợ sinh viên Công nghệ Thông tin tìm việc làm, thực tập và phát triển sự nghiệp">
  <title>Jobs IT - Hỗ trợ sinh viên CNTT</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css" />
  <style>
    :root {
      --primary: #4361ee;
      --primary-dark: #3a56d4;
      --secondary: #3f37c9;
      --accent: #4895ef;
      --danger: #f72585;
      --success: #4cf096ff;
      --gray: #adb5bd;
      --light: #f8f9fa;
      --dark: #212529;

      --text-primary: #2b2d42;
      --text-secondary: #6c757d;

      --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.12);
      --shadow-md: 0 4px 6px rgba(0, 0, 0, 0.1);
      --shadow-lg: 0 10px 15px rgba(0, 0, 0, 0.1);

      --radius-sm: 0.25rem;
      --radius-md: 0.5rem;
      --radius-lg: 1rem;

      --transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.6;
      color: var(--text-primary);
      background-color: var(--light);
      -webkit-font-smoothing: antialiased;
    }

    .container {
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 1rem;
    }

    /* Header */
    header {
      background-color: white;
      box-shadow: var(--shadow-sm);
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .header-container {
      display: flex;
      justify-content: space-between;
      align-items: center;
      padding: 1rem 0;
    }

    .logo a {
      font-size: 1.5rem;
      font-weight: 700;
      color: var(--primary);
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .logo-icon {
      font-size: 1.8rem;
    }

    nav ul {
      display: flex;
      list-style: none;
      gap: 1.5rem;
    }

    nav ul li a {
      text-decoration: none;
      color: var(--text-primary);
      font-weight: 500;
      padding: 0.5rem 1rem;
      border-radius: var(--radius-sm);
      transition: var(--transition);
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    nav ul li a:hover {
      color: var(--primary);
      background-color: rgba(67, 97, 238, 0.05);
    }

    .has-dropdown {
      position: relative;
    }

    .has-dropdown ul {
      display: none;
      position: absolute;
      top: 100%;
      left: 0;
      background: white;
      min-width: 220px;
      box-shadow: var(--shadow-lg);
      border-radius: var(--radius-md);
      padding: 0.5rem 0;
      animation: fadeIn 0.3s ease;
    }

    .has-dropdown:hover ul {
      display: block;
    }

    .has-dropdown ul li {
      margin: 0;
    }

    .has-dropdown ul li a {
      padding: 0.75rem 1.5rem;
      width: 100%;
    }

    .auth-buttons {
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0.625rem 1.25rem;
      border-radius: var(--radius-sm);
      font-weight: 500;
      text-decoration: none;
      transition: var(--transition);
      gap: 0.5rem;
      white-space: nowrap;
      font-size: 0.95rem;
    }

    .btn-primary {
      background-color: var(--primary);
      color: white;
      border: 1px solid var(--primary);
    }

    .btn-primary:hover {
      background-color: var(--primary-dark);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    .btn-outline {
      background-color: transparent;
      color: var(--primary);
      border: 1px solid var(--primary);
    }

    .btn-outline:hover {
      background-color: rgba(67, 97, 238, 0.05);
      transform: translateY(-2px);
      box-shadow: var(--shadow-md);
    }

    /* Hero Section */
    .hero {
      background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
      color: white;
      padding: 5rem 0;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .hero::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjAzKSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNwYXR0ZXJuKSIvPjwvc3ZnPg==');
    }

    .hero .container {
      position: relative;
      z-index: 1;
      max-width: 800px;
    }

    .hero h2 {
      font-size: 2.5rem;
      margin-bottom: 1.5rem;
      line-height: 1.3;
      font-weight: 700;
    }

    .hero p {
      font-size: 1.25rem;
      margin-bottom: 2.5rem;
      opacity: 0.9;
    }

    .hero-buttons {
      display: flex;
      justify-content: center;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .hero-btn {
      padding: 0.75rem 1.75rem;
      border-radius: 50px;
      font-weight: 600;
      text-decoration: none;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
    }

    .primary-hero-btn {
      background-color: white;
      color: var(--primary);
      border: 2px solid white;
    }

    .primary-hero-btn:hover {
      background-color: transparent;
      color: white;
      transform: translateY(-2px);
    }

    .secondary-hero-btn {
      background-color: transparent;
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .secondary-hero-btn:hover {
      background-color: rgba(255, 255, 255, 0.1);
      border-color: white;
      transform: translateY(-2px);
    }

    /* Section Common Styles */
    .section {
      padding: 5rem 0;
    }

    .section-title {
      text-align: center;
      max-width: 800px;
      margin: 0 auto 3rem;
    }

    .section-title h3 {
      font-size: 2rem;
      color: var(--text-primary);
      margin-bottom: 1rem;
      font-weight: 700;
    }

    .section-title p {
      font-size: 1.125rem;
      color: var(--text-secondary);
    }

    /* Features Section */
    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 2rem;
    }

    .feature-card {
      background: white;
      border-radius: var(--radius-md);
      padding: 2rem;
      text-align: center;
      transition: var(--transition);
      box-shadow: var(--shadow-sm);
      border: 1px solid rgba(0, 0, 0, 0.05);
      height: 100%;
      display: flex;
      flex-direction: column;
      position: relative;
      overflow: hidden;
    }

    .feature-card:hover {
      transform: translateY(-5px);
      box-shadow: var(--shadow-lg);
    }

    .feature-icon {
      width: 70px;
      height: 70px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1.5rem;
      background-color: rgba(67, 97, 238, 0.1);
      color: var(--primary);
      font-size: 1.75rem;
      transition: var(--transition);
    }

    .feature-card:hover .feature-icon {
      background-color: var(--primary);
      color: white;
    }

    .feature-card h4 {
      font-size: 1.25rem;
      color: var(--text-primary);
      margin-bottom: 1rem;
      font-weight: 600;
    }

    .feature-card p {
      color: var(--text-secondary);
      font-size: 1rem;
      line-height: 1.6;
      margin-bottom: 0;
      flex-grow: 1;
    }

    .featured-jobs {
      padding: 80px 0;
      background-color: #f8fafc;
      position: relative;
    }

    .featured-jobs .container {
      position: relative;
    }

    .featured-jobs .section-title_container {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-bottom: 40px;
      position: relative;
      z-index: 1;

    }



    .featured-jobs .section-title_container h3 {
      font-size: 2.2rem;
      color: var(--dark-color);
      margin-bottom: 10px;
      position: relative;
      padding-bottom: 10px;
    }

    .featured-jobs .section-title_container h3::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 60px;
      height: 3px;
      background: var(--primary-color);
      border-radius: 3px;
      margin-left: 100px;
    }

    .featured-jobs .section-title_container p {
      color: var(--gray-medium);
      font-size: 1.1rem;
      flex-basis: 100%;
    }

    .featured-jobs .view-all {
      color: var(--primary-color);
      text-decoration: none;
      font-weight: 600;
      display: flex;
      align-items: center;
      gap: 5px;
      transition: all 0.3s ease;
    }

    .featured-jobs .view-all:hover {
      color: var(--primary-dark);
      transform: translateX(5px);
    }

    /* Jobs Container */
    .jobs-container {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
      gap: 30px;
    }


    /* Jobs Section */
    .job-card {
      background-color: white;
      border-radius: 12px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
      transition: all 0.3s ease;
      position: relative;
      border: 1px solid #e2e8f0;
    }

    .job-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    }

    .job-badge {
      position: absolute;
      top: 15px;
      right: 15px;
      background: var(--accent-color);
      color: white;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: 600;
      z-index: 1;
    }

    .job-header {
      padding: 25px;
      border-bottom: 1px solid #edf2f7;
      position: relative;
    }

    .job-header h4 {
      font-size: 1.25rem;
      color: var(--dark-color);
      margin-bottom: 15px;
      line-height: 1.4;
    }

    .company {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .company-logo {
      width: 50px;
      height: 50px;
      border-radius: 8px;
      object-fit: contain;
      border: 1px solid #e2e8f0;
      padding: 5px;
      background: white;
    }

    .company-info {
      display: flex;
      flex-direction: column;
    }

    .company-name {
      font-weight: 600;
      color: var(--gray-dark);
      font-size: 0.95rem;
    }

    .job-posted {
      font-size: 0.85rem;
      color: var(--gray-medium);
    }

    .job-details {
      padding: 25px;
    }

    .job-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 15px;
      margin-bottom: 20px;
    }

    .job-meta span {
      display: flex;
      align-items: center;
      gap: 5px;
      font-size: 0.9rem;
      color: var(--gray-dark);
    }

    .job-meta i {
      color: var(--primary-color);
      font-size: 14px;
    }

    .job-description {
      color: var(--gray-dark);
      font-size: 0.95rem;
      line-height: 1.6;
      margin-bottom: 25px;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    .job-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .view-detail {
      color: var(--primary-color);
      text-decoration: none;
      font-weight: 600;
      font-size: 0.95rem;
      transition: all 0.3s ease;
      display: flex;
      align-items: center;
      gap: 5px;
    }

    .view-detail:hover {
      color: var(--primary-dark);
      text-decoration: underline;
    }

    .save-job {
      background: none;
      border: none;
      color: var(--gray-medium);
      cursor: pointer;
      display: flex;
      align-items: center;
      gap: 5px;
      font-size: 0.9rem;
      font-weight: 500;
      transition: all 0.3s ease;
      padding: 5px 10px;
      border-radius: 4px;
    }

    .save-job:hover {
      color: var(--accent-color);
      background: rgba(239, 35, 60, 0.05);
    }

    .save-job i {
      font-size: 16px;
    }

    /* No Jobs */
    .no-jobs {
      grid-column: 1 / -1;
      text-align: center;
      padding: 60px 0;
    }

    .no-jobs img {
      max-width: 300px;
      margin-bottom: 30px;
      opacity: 0.8;
    }

    .no-jobs p {
      color: var(--gray-medium);
      margin-bottom: 25px;
      font-size: 1.1rem;
    }

    .btn-primary {
      display: inline-block;
      padding: 12px 30px;
      background-color: var(--primary-color);
      color: white;
      border-radius: 6px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s ease;
    }

    .btn-primary:hover {
      background-color: var(--primary-dark);
      transform: translateY(-2px);
      box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
    }

    /* Responsive */
    @media (max-width: 992px) {
      .jobs-container {
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      }
    }

    @media (max-width: 768px) {
      .featured-jobs .section-title_container {
        flex-direction: column;
        align-items: flex-start;
      }

      .job-actions {
        flex-direction: column;
        gap: 15px;
        align-items: flex-start;
      }

      .save-job {
        align-self: flex-start;
      }
    }

    @media (max-width: 576px) {
      .featured-jobs {
        padding: 60px 0;
      }

      .featured-jobs .section-title_container h3 {
        font-size: 1.8rem;
      }

      .jobs-container {
        grid-template-columns: 1fr;
      }

      .no-jobs img {
        max-width: 200px;
      }
    }

    /* CTA Section */
    .cta {
      background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
      color: white;
      padding: 5rem 0;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .cta::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjAzKSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNwYXR0ZXJuKSIvPjwvc3ZnPg==');
    }

    .cta .container {
      position: relative;
      z-index: 1;
    }

    .cta h3 {
      font-size: 2.2rem;
      margin-bottom: 1.25rem;
      font-weight: 700;
    }

    .cta p {
      font-size: 1.2rem;
      max-width: 700px;
      margin: 0 auto 2rem;
      opacity: 0.9;
    }

    .cta-buttons {
      display: flex;
      justify-content: center;
      gap: 1rem;
      flex-wrap: wrap;
    }

    /* Footer */
    .site-footer {
      background-color: var(--dark);
      color: white;
      padding: 5rem 0 2rem;
    }

    .footer-content {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 3rem;
      margin-bottom: 3rem;
    }

    .footer-logo {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 1.25rem;
      color: white;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .footer-about p {
      color: rgba(255, 255, 255, 0.7);
      margin-bottom: 1.5rem;
      line-height: 1.6;
      font-size: 0.95rem;
    }

    .social-links {
      display: flex;
      gap: 1rem;
    }

    .social-links a {
      display: flex;
      align-items: center;
      justify-content: center;
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background-color: rgba(255, 255, 255, 0.1);
      color: white;
      transition: var(--transition);
    }

    .social-links a:hover {
      background-color: var(--primary);
      transform: translateY(-3px);
    }

    .footer-links h4,
    .footer-contact h4 {
      font-size: 1.25rem;
      margin-bottom: 1.5rem;
      color: white;
      position: relative;
      padding-bottom: 0.75rem;
    }

    .footer-links h4::after,
    .footer-contact h4::after {
      content: "";
      position: absolute;
      bottom: 0;
      left: 0;
      width: 40px;
      height: 3px;
      background-color: var(--primary);
    }

    .footer-links ul {
      list-style: none;
    }

    .footer-links li {
      margin-bottom: 0.75rem;
    }

    .footer-links a {
      color: rgba(255, 255, 255, 0.7);
      text-decoration: none;
      transition: var(--transition);
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.95rem;
    }

    .footer-links a:hover {
      color: white;
      padding-left: 0.25rem;
    }

    .footer-contact p {
      color: rgba(255, 255, 255, 0.7);
      margin-bottom: 1rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
      font-size: 0.95rem;
    }

    .footer-bottom {
      text-align: center;
      padding-top: 2rem;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      color: rgba(255, 255, 255, 0.5);
      font-size: 0.9rem;
    }

    /* Notification */
    .notification {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 1rem 1.5rem;
      border-radius: var(--radius-sm);
      color: white;
      z-index: 1000;
      box-shadow: var(--shadow-lg);
      animation: slideIn 0.5s, fadeOut 0.5s 2.5s forwards;
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .notification.success {
      background-color: var(--success);
    }

    .notification.error {
      background-color: var(--danger);
    }

    /* User dropdown */
    .user-dropdown {
      position: relative;
    }

    .user-profile {
      display: flex;
      align-items: center;
      padding: 0.5rem 1rem;
      background-color: rgba(67, 97, 238, 0.1);
      border-radius: 50px;
      color: var(--primary);
      font-weight: 500;
      transition: var(--transition);
      cursor: pointer;
      text-decoration: none;
      font-size: 0.95rem;
    }

    .user-profile:hover {
      background-color: rgba(67, 97, 238, 0.2);
    }

    .user-profile i {
      margin-right: 0.5rem;
      font-size: 1.1rem;
    }

    .dropdown-menu {
      display: none;
      position: absolute;
      right: 0;
      top: 100%;
      background: white;
      min-width: 220px;
      box-shadow: var(--shadow-lg);
      border-radius: var(--radius-md);
      padding: 0.5rem 0;
      z-index: 100;
      animation: fadeIn 0.3s ease;
      list-style: none;
    }

    .user-dropdown:hover .dropdown-menu {
      display: block;
    }

    .dropdown-menu li {
      padding: 0;
    }

    .dropdown-menu a {
      color: var(--text-primary);
      display: flex;
      align-items: center;
      padding: 0.75rem 1.5rem;
      transition: var(--transition);
      gap: 0.75rem;
      text-decoration: none;
      font-size: 0.95rem;
    }

    .dropdown-menu a:hover {
      color: var(--primary);
      background-color: rgba(67, 97, 238, 0.05);
      padding-left: 1.75rem;
    }

    /* Animations */
    @keyframes slideIn {
      from {
        transform: translateX(100%);
        opacity: 0;
      }

      to {
        transform: translateX(0);
        opacity: 1;
      }
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(10px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    @keyframes fadeOut {
      from {
        opacity: 1;
      }

      to {
        opacity: 0;
        visibility: hidden;
      }
    }

    /* Responsive adjustments */
    @media (max-width: 992px) {
      .header-container {
        flex-direction: column;
        gap: 1.5rem;
        padding: 1rem 0;
      }

      nav ul {
        flex-wrap: wrap;
        justify-content: center;
      }

      .hero h2 {
        font-size: 2.2rem;
      }

      .hero p {
        font-size: 1.1rem;
      }

      .section {
        padding: 4rem 0;
      }
    }

    @media (max-width: 768px) {
      .hero {
        padding: 4rem 0;
      }

      .hero h2 {
        font-size: 2rem;
      }

      .section-title h3 {
        font-size: 1.75rem;
      }

      .features-grid,
      .jobs-container,
      .resources-grid {
        grid-template-columns: 1fr;
      }

      .job-card,
      .resource-card {
        max-width: 400px;
        margin: 0 auto;
      }
    }

    @media (max-width: 576px) {
      .hero {
        padding: 3rem 0;
      }

      .hero h2 {
        font-size: 1.8rem;
      }

      .hero p,
      .cta p {
        font-size: 1rem;
      }

      .section {
        padding: 3rem 0;
      }

      .footer-content {
        grid-template-columns: 1fr;
        gap: 2rem;
      }
    }

    /* CTA Section */
    .student-cta {
      background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
      color: white;
      padding: 5rem 0;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .student-cta::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSIxMDAlIiBoZWlnaHQ9IjEwMCUiPjxkZWZzPjxwYXR0ZXJuIGlkPSJwYXR0ZXJuIiB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHBhdHRlcm5Vbml0cz0idXNlclNwYWNlT25Vc2UiIHBhdHRlcm5UcmFuc2Zvcm09InJvdGF0ZSg0NSkiPjxyZWN0IHdpZHRoPSIyMCIgaGVpZ2h0PSIyMCIgZmlsbD0icmdiYSgyNTUsMjU1LDI1NSwwLjAzKSIvPjwvcGF0dGVybj48L2RlZnM+PHJlY3Qgd2lkdGg9IjEwMCUiIGhlaWdodD0iMTAwJSIgZmlsbD0idXJsKCNwYXR0ZXJuKSIvPjwvc3ZnPg==');
    }

    .student-cta .container {
      position: relative;
      z-index: 1;
    }

    .student-cta h3 {
      font-size: 2.2rem;
      margin-bottom: 1.25rem;
      font-weight: 700;
    }

    .student-cta p {
      font-size: 1.2rem;
      max-width: 700px;
      margin: 0 auto 2rem;
      opacity: 0.9;
    }

    .cta-buttons {
      display: flex;
      justify-content: center;
      gap: 1rem;
      flex-wrap: wrap;
    }

    .cta-btn {
      padding: 0.75rem 1.75rem;
      border-radius: 50px;
      font-weight: 600;
      text-decoration: none;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1rem;
    }

    .primary-cta-btn {
      background-color: white;
      color: var(--primary);
      border: 2px solid white;
    }

    .primary-cta-btn:hover {
      background-color: transparent;
      color: white;
      transform: translateY(-2px);
    }

    .secondary-cta-btn {
      background-color: transparent;
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .secondary-cta-btn:hover {
      background-color: rgba(255, 255, 255, 0.1);
      border-color: white;
      transform: translateY(-2px);
    }

    /* Responsive adjustments */
    @media (max-width: 768px) {
      .student-cta {
        padding: 4rem 0;
      }

      .student-cta h3 {
        font-size: 2rem;
      }

      .student-cta p {
        font-size: 1.1rem;
      }
    }

    @media (max-width: 576px) {
      .student-cta {
        padding: 3rem 0;
      }

      .student-cta h3 {
        font-size: 1.8rem;
      }

      .student-cta p {
        font-size: 1rem;
      }

      .cta-buttons {
        flex-direction: column;
        align-items: center;
      }

      .cta-btn {
        width: 100%;
        max-width: 250px;
      }
    }

    .feature-card {
      position: relative;
      background: white;
      border-radius: 12px;
      padding: 1.5rem;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
      transition: all 0.3s ease;
      border: 1px solid #e2e8f0;
      overflow: hidden;
      display: flex;
      align-items: center;
      cursor: pointer;
    }

   .notification-modal {
  display: none;
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0,0,0,0.5);
  z-index: 1000;
  justify-content: center;
  align-items: center;
}

.modal-content {
  background: white;
  border-radius: 8px;
  width: 90%;
  max-width: 600px;
  max-height: 80vh;
  overflow-y: auto;
  box-shadow: 0 0 20px rgba(0,0,0,0.2);
}

.modal-header {
  padding: 15px 20px;
  border-bottom: 1px solid #eee;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.modal-header h3 {
  margin: 0;
  color: #2b2d42;
}

.close-modal {
  font-size: 24px;
  cursor: pointer;
  color: #6c757d;
}

.modal-body {
  padding: 20px;
}
   .notification-card {
      border-left: 0px solid #3b82f6;
    }


    .notification-badge {
      position: absolute;
      top: 10px;
      right: 150px;
      background: #ef4444;
      color: white;
      border-radius: 999px;
      padding: 0.25rem 0.5rem;
      font-size: 0.7rem;
      font-weight: bold;
      min-width: 24px;
      text-align: center;
      animation: pulse 1.5s infinite;

    }

    /* Hiệu ứng */
    @keyframes pulse {
      0% {
        transform: scale(1);
      }

      50% {
        transform: scale(1.1);
      }

      100% {
        transform: scale(1);
      }
    }

    @keyframes ring {
      0% {
        transform: rotate(0);
      }

      25% {
        transform: rotate(15deg);
      }

      50% {
        transform: rotate(-15deg);
      }

      75% {
        transform: rotate(10deg);
      }

      100% {
        transform: rotate(0);
      }
    }

    .new-notification {
      animation: ring 0.5s ease 2;
    }
    /* Modal Container */
.notification-modal {
  display: none;
  position: fixed;
  z-index: 1050;
  left: 0;
  top: 0;
  width: 100%;
  height: 100%;
  background-color: rgba(0, 0, 0, 0.6);
  backdrop-filter: blur(3px);
  animation: fadeIn 0.3s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; }
  to { opacity: 1; }
}

/* Modal Content */
.modal-content {
  position: relative;
  background-color: #fff;
  margin: 5% auto;
  padding: 0;
  width: 90%;
  max-width: 600px;
  border-radius: 12px;
  box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
  overflow: hidden;
  transform: translateY(-20px);
  animation: slideDown 0.3s ease-out forwards;
}

@keyframes slideDown {
  to { transform: translateY(0); }
}

/* Header */
.modal-header {
  padding: 18px 24px;
  background: linear-gradient(135deg, #4361ee, #3a0ca3);
  color: white;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.header-content {
  display: flex;
  align-items: center;
  gap: 12px;
}

.modal-header h3 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 600;
}

.modal-header .icon {
  font-size: 1.2rem;
}

.close-modal {
  cursor: pointer;
  font-size: 1.5rem;
  transition: transform 0.2s;
  padding: 4px;
  border-radius: 50%;
  width: 32px;
  height: 32px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.close-modal:hover {
  background-color: rgba(255, 255, 255, 0.2);
  transform: rotate(90deg);
}

/* Body */
.modal-body {
  padding: 24px;
  max-height: 60vh;
  overflow-y: auto;
}

.loading-spinner {
  display: flex;
  justify-content: center;
  align-items: center;
  min-height: 100px;
}

.spinner-container {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 12px;
  color: #64748b;
}

.spinner-container i {
  font-size: 2rem;
}

.spinner-container p {
  margin: 0;
  font-size: 0.95rem;
}

/* Footer */
.modal-footer {
  padding: 16px 24px;
  background-color: #f8fafc;
  border-top: 1px solid #e2e8f0;
  display: flex;
  justify-content: flex-end;
}

.footer-buttons {
  display: flex;
  gap: 12px;
}

.mark-read-btn, .close-btn {
  padding: 10px 18px;
  border: none;
  border-radius: 8px;
  font-size: 0.9rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  gap: 8px;
}

.mark-read-btn {
  background-color: #10b981;
  color: white;
}

.mark-read-btn:hover {
  background-color: #0d9f6e;
  transform: translateY(-1px);
}

.close-btn {
  background-color: #f1f5f9;
  color: #64748b;
  border: 1px solid #e2e8f0;
}

.close-btn:hover {
  background-color: #e2e8f0;
  color: #475569;
}

/* Responsive */
@media (max-width: 768px) {
  .modal-content {
    margin: 10% auto;
    width: 95%;
  }
  
  .modal-header {
    padding: 14px 18px;
  }
  
  .modal-body {
    padding: 18px;
  }
  
  .footer-buttons {
    width: 100%;
  }
  
  .mark-read-btn, .close-btn {
    flex: 1;
    justify-content: center;
  }
}
  
    
    .feature-card:hover {
      transform: translateY(-5px);
    }
    
    .feature-icon {
      font-size: 2.5rem;
      color: #4285f4;
      margin-bottom: 10px;
    }
    
    .popup {
      display: none;
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0,0,0,0.5);
      z-index: 1000;
      align-items: center;
      justify-content: center;
    }
    
    .popup-content {
      background: white;
      padding: 30px;
      border-radius: 10px;
      width: 90%;
      max-width: 400px;
      text-align: center;
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
    
    .popup-content h3 {
      margin-bottom: 20px;
      color: #333;
    }
    
    .popup-content input {
      width: 100%;
      padding: 12px;
      margin: 10px 0;
      border: 1px solid #ddd;
      border-radius: 5px;
      font-size: 16px;
    }
    
    .popup-content button {
      width: 100%;
      padding: 12px;
      background: #4285f4;
      color: white;
      border: none;
      border-radius: 5px;
      font-size: 16px;
      cursor: pointer;
      transition: background 0.3s;
    }
    
    .popup-content button:hover {
      background: #3367d6;
    }
    
   /* Chat Container */
.chat-container {
  display: none;
  position: fixed;
  bottom: 20px;
  right: 20px;
  width: 400px;
  height: 600px;
  background: white;
  border-radius: 10px;
  box-shadow: 0 5px 15px rgba(0,0,0,0.2);
  flex-direction: column;
  overflow: hidden;
  z-index: 1000;
}

.chat-header {
  background: #4361ee;
  color: white;
  padding: 12px 15px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.chat-actions {
  display: flex;
  gap: 10px;
}

.chat-btn {
  background: transparent;
  border: none;
  color: white;
  cursor: pointer;
  font-size: 16px;
  transition: transform 0.3s;
}

.chat-btn:hover {
  transform: rotate(180deg);
}

.close-btn {
  background: transparent;
  border: none;
  color: white;
  cursor: pointer;
  font-size: 20px;
  transition: transform 0.3s;
}

.close-btn:hover {
  transform: scale(1.2);
}

/* Users Panel */
.chat-users {
  width: 2000px;
  background: #f5f7fa;
  border-right: 1px solid #e2e8f0;
  display: flex;
  flex-direction: row;
}

.users-header {
  padding: 10px;
  background: #e2e8f0;
  font-size: 12px;
  font-weight: 600;
  color: #4a5568;
}

.users-list {
  flex: 1;
  overflow-y: auto;
  padding: 5px;
}

.user-item {
  display: flex;
  align-items: center;
  padding: 8px;
  border-radius: 4px;
  cursor: pointer;
  transition: background 0.3s;
}

.user-item:hover {
  background: #ebf4ff;
}

.user-item.active {
  background: #4299e1;
  color: white;
}

.user-avatar {
  width: 30px;
  height: 30px;
  border-radius: 50%;
  background: #3182ce;
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-right: 8px;
  font-size: 12px;
  font-weight: bold;
}

.user-name {
  font-size: 13px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Messages Area */
.chat-messages {
  flex: 1;
  padding: 15px;
  overflow-y: auto;
  background: #f9f9f9;
  display: flex;
  flex-direction: column;
}

.message {
  display: flex;
  margin-bottom: 15px;
  max-width: 80%;
}

.user-message {
  align-self: flex-end;
  flex-direction: row-reverse;
}

.other-message {
  align-self: flex-start;
}

.message-content {
  display: flex;
  flex-direction: column;
}

.user-message .message-content {
  align-items: flex-end;
}

.other-message .message-content {
  align-items: flex-start;
}

.message-bubble {
  padding: 10px 15px;
  border-radius: 18px;
  margin-bottom: 5px;
  position: relative;
}

.user-message .message-bubble {
  background: #4361ee;
  color: white;
  border-radius: 18px 18px 0 18px;
}

.other-message .message-bubble {
  background: white;
  color: #333;
  border-radius: 18px 18px 18px 0;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.message-sender {
  font-size: 12px;
  font-weight: 600;
  margin-bottom: 3px;
  color: #4a5568;
}

.message-text {
  word-wrap: break-word;
}

.message-time {
  font-size: 11px;
  color: #a0aec0;
  margin-top: 3px;
}

.message-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: #e2e8f0;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 8px;
  font-size: 14px;
  font-weight: bold;
  color: #4a5568;
}

/* Input Area */
.chat-input-container {
  display: flex;
  padding: 10px;
  border-top: 1px solid #eee;
  background: white;
}

.chat-input {
  flex: 1;
  padding: 10px 15px;
  border: 1px solid #ddd;
  border-radius: 20px;
  outline: none;
  font-size: 14px;
}

.send-btn {
  margin-left: 10px;
  padding: 0 15px;
  background: #4361ee;
  color: white;
  border: none;
  border-radius: 20px;
  cursor: pointer;
  transition: background 0.3s;
}

.send-btn:hover {
  background: #3a56d4;
}

/* Typing Indicator */
.typing-indicator {
  display: flex;
  padding: 10px 15px;
  background: white;
  border-radius: 18px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
  width: fit-content;
  margin-bottom: 15px;
  align-self: flex-start;
}

.typing-dot {
  width: 8px;
  height: 8px;
  background: #ccc;
  border-radius: 50%;
  margin: 0 2px;
  animation: typingAnimation 1.4s infinite ease-in-out;
}

@keyframes typingAnimation {
  0%, 60%, 100% { transform: translateY(0); }
  30% { transform: translateY(-5px); }
}
    
  </style>
</head>

<body>
  <header>
    <div class="container header-container">
      <div class="logo">
        <a href="index.php" class="footer-logo">
          <span class="logo-icon">👨‍💻</span>
          <span>Jobs IT</span>
        </a>
      </div>
      <nav>
        <ul>
          <li><a href="sinhvien.php"><i class="fas fa-home"></i> Trang chủ</a></li>
          <li class="has-dropdown">
            <a href=""><i class="fas fa-briefcase"></i> Việc làm</a>
            <ul>
              <li><a href="toanthoigian.php"><i class="fas fa-business-time"></i> Toàn thời gian</a></li>
              <li><a href="banthoigian.php"><i class="fas fa-clock"></i> Bán thời gian</a></li>
              <li><a href="thuctap.php"><i class="fas fa-user-graduate"></i> Thực tập</a>
              </li>
              <li><a href="freelance.php"><i class="fas fa-user-tie"></i> Làm việc từ xa</a></li>

            </ul>
          </li>
          <li><a href="hoc_tap.php"><i class="fas fa-book"></i> Học tập</a></li>

          <li><a href="tainguyen.php"><i class="fas fa-folder-open"></i> Tài nguyên</a></li>
        </ul>
      </nav>
      <div class="auth-buttons">
        <?php if(isset($_SESSION['user_id'])): ?>
        <div class="user-dropdown">
          <a href="profileSV.php" class="user-profile">
            <i class="fas fa-user-circle"></i>
            <?= htmlspecialchars($_SESSION['ho_ten']) ?>
          </a>
          <ul class="dropdown-menu">
            <li><a href="profileSV.php"><i class="fas fa-user"></i> Hồ sơ</a></li>
            <li><a href="viec_lam_da_luu.php"><i class="fas fa-bookmark"></i> Đã lưu</a></li>
            <li><a href="logout.php"><i class="fas fa-sign-out-alt"></i> Đăng xuất</a></li>
          </ul>
        </div>
        <?php else: ?>
        <a href="dangnhap.php" class="btn btn-outline">
          <i class="fas fa-sign-in-alt"></i> Đăng nhập
        </a>
        <a href="dangky.php" class="btn btn-primary">
          <i class="fas fa-user-plus"></i> Đăng ký
        </a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- Hero Section -->
  <section class="hero">
    <div class="container">
      <h2>Cộng đồng hỗ trợ sinh viên CNTT phát triển sự nghiệp</h2>
      <p>Kết nối cơ hội thực tập, việc làm chất lượng và nguồn tài nguyên học tập cho sinh viên Công nghệ Thông tin</p>
      <div class="hero-buttons">
        <a href="viec_lam.php" class="hero-btn primary-hero-btn">Tìm việc ngay</a>
        <a href="tai_nguyen.php" class="hero-btn secondary-hero-btn">Khám phá tài nguyên</a>
      </div>
    </div>
  </section>

  <!-- Features Section -->
 <section class="section">
    <div class="container">
      <div class="section-title">
        <h3>Hỗ trợ toàn diện cho sinh viên CNTT</h3>
        <p>Các dịch vụ và công cụ giúp bạn phát triển kỹ năng và sự nghiệp</p>
      </div>

      <div class="features-grid">
        <div class="feature-card">
          <div class="feature-icon">
            <a href="hoc_tap.php"><i class="fas fa-laptop-code"></i></a>
          </div>
          <h4>Học lập trình</h4>
          <p>Tài nguyên học tập đa dạng từ cơ bản đến nâng cao cho mọi ngôn ngữ lập trình phổ biến</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <a href="danhsachcongty.php"><i class="fas fa-briefcase"></i></a>
          </div>
          <h4>Cơ hội thực tập</h4>
          <p>Kết nối với các công ty công nghệ hàng đầu để có trải nghiệm thực tế</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <i class="fas fa-user-tie"></i>
          </div>
          <h4>Mentor hỗ trợ</h4>
          <p>Được hướng dẫn bởi các chuyên gia trong ngành với nhiều năm kinh nghiệm</p>
        </div>
        
        <div class="feature-card">
          <div class="feature-icon">
            <a href="formCV.php"><i class="fas fa-file-alt"></i></a>
          </div>
          <h4>CV chuyên nghiệp</h4>
          <p>Mẫu CV và hướng dẫn viết CV ấn tượng dành riêng cho lập trình viên</p>
        </div>
        
        <div class="feature-card notification-card" id="notificationCard" onclick="showNotificationDetail()">
          <div class="feature-icon">
            <i class="fas fa-bell"></i>
            <?php if (isset($unread_count) && $unread_count > 0): ?>
            <span class="notification-badge" id="notificationBadge">
              <?= $unread_count ?> mới
            </span>
            <?php endif; ?>
          </div>
          <div class="feature-content">
            <h4>Thông báo</h4>
            <p id="notificationPreview">
              Nhấn để xem chi tiết
            </p>
          </div>
        </div>

<div class="feature-card" onclick="toggleChat()">
    <div class="feature-icon">
      <i class="fas fa-users"></i>
    </div>
    <h4>Cộng Đồng IT</h4>
    <p>Kết nối và học hỏi từ cộng đồng</p>
  </div>



<div id="chat-container" class="chat-container">
  <div class="chat-header">
    <span><i class="fas fa-comments"></i> Cộng đồng IT</span>
    <div class="chat-actions">
      <button id="refresh-btn" class="chat-btn" title="Làm mới"><i class="fas fa-sync-alt"></i></button>
      <button class="close-btn" onclick="toggleChat()">×</button>
    </div>
  </div>
  <div class="chat-users">
    <div class="users-header">
      <span>Thành viên trực tuyến (3)</span>
    </div>
    <div class="users-list" id="users-list">
      <!-- Danh sách người dùng sẽ được thêm ở đây -->
    </div>
  </div>
  <div id="chat-messages" class="chat-messages"></div>
  <div class="chat-input-container">
    <input type="text" id="message-input" class="chat-input" placeholder="Nhập tin nhắn..." disabled>
    <button id="send-btn" class="send-btn" onclick="sendMessage()" disabled><i class="fas fa-paper-plane"></i></button>
  </div>
</div>

      </div> <!-- Đóng thẻ features-grid -->
    </div>
</section>

<!-- Modal chi tiết thông báo -->
<div id="notificationDetailModal" class="notification-modal">
  <div class="modal-content">
    <div class="modal-header">
      <div class="header-content">
        <i class="fas fa-bell icon"></i>
        <h3>Chi tiết thông báo</h3>
      </div>
      <span class="close-modal" onclick="closeNotificationModal()">
        <i class="fas fa-times"></i>
      </span>
    </div>
    <div class="modal-body" id="notificationDetailContent">
      <!-- Nội dung sẽ được load bằng AJAX -->
      <div class="loading-spinner">
        <div class="spinner-container">
          <i class="fas fa-spinner fa-spin"></i>
          <p>Đang tải thông báo...</p>
        </div>
      </div>
    </div>
    <div class="modal-footer">
      <div class="footer-buttons">
        <?php if (isset($unread_count) && $unread_count > 0): ?>
        <button onclick="markAllAsRead()" class="mark-read-btn">
          <i class="fas fa-check-double"></i> Đánh dấu tất cả đã đọc
        </button>
        <?php endif; ?>
        <button onclick="closeNotificationModal()" class="close-btn">
          <i class="fas fa-times"></i> Đóng
        </button>
      </div>
    </div>
  </div>
</div>



  <!-- Jobs Section -->
  <section class="featured-jobs">
    <div class="container">
      <div class="section-title_container">
        <h3>Việc làm nổi bật</h3>
        <p>Những cơ hội nghề nghiệp hấp dẫn nhất hiện nay</p>
        <a href="danhsachvieclam.php" class="view-all">Xem tất cả <i class="fas fa-arrow-right"></i></a>
      </div>

      <div class="jobs-container">
        <?php if (!empty($jobs)): ?>
        <?php foreach ($jobs as $job): ?>
        <div class="job-card">
          <div class="job-badge">HOT</div>
          <div class="job-header">
            <h4>
              <?= htmlspecialchars($job['tieu_de']) ?>
            </h4>
            <div class="company">
              <img src="<?= htmlspecialchars($job['logo_url'] ?? 'assets/images/default-company.png') ?>"
                alt="<?= htmlspecialchars($job['ten_cong_ty']) ?>" class="company-logo">
              <div class="company-info">
                <span class="company-name">
                  <?= htmlspecialchars($job['ten_cong_ty']) ?>
                </span>
                <span class="job-posted">
                  <?php 
                                        $posted_date = new DateTime($job['ngay_dang']);
                                        $current_date = new DateTime();
                                        $interval = $posted_date->diff($current_date);
                                        echo $interval->days == 0 ? 'Hôm nay' : ($interval->days == 1 ? '1 ngày trước' : $interval->days . ' ngày trước');
                                    ?>
                </span>
              </div>
            </div>
          </div>

          <div class="job-details">
            <div class="job-meta">
              <span><i class="fas fa-map-marker-alt"></i>
                <?= htmlspecialchars($job['dia_diem']) ?>
              </span>
              <span><i class="fas fa-briefcase"></i>
                <?= htmlspecialchars($job['loai_viec_lam']) ?>
              </span>
              <span><i class="fas fa-money-bill-wave"></i>
                <?= htmlspecialchars($job['muc_luong']) ?>
              </span>
            </div>

            <div class="job-description">
              <?= htmlspecialchars(substr($job['mo_ta'], 0, 100)) ?>...
            </div>

            <div class="job-actions">
              <a href="xemchitietvieclam.php?id=<?= $job['id'] ?>" class="view-detail">Xem chi tiết</a>
              <button class="save-job" data-job-id="<?= $job['id'] ?>">
                <i class="far fa-bookmark"></i> Lưu
              </button>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php else: ?>
        <div class="no-jobs">
          <img src="assets/images/no-job.svg" alt="No jobs available">
          <p>Hiện chưa có việc làm nổi bật nào</p>
          <a href="viec_lam.php" class="btn-primary">Xem tất cả việc làm</a>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <!-- Resources Section -->
 

  <!-- CTA Section -->
  <section class="student-cta">
    <div class="container">
      <h3>Sẵn sàng bắt đầu sự nghiệp IT?</h3>
      <p>Đăng ký tài khoản ngay để không bỏ lỡ các cơ hội việc làm và tài nguyên hữu ích</p>
      <div class="cta-buttons">
        <a href="dangki.php" class="cta-btn primary-cta-btn">Đăng ký miễn phí</a>
        <a href="#" class="cta-btn secondary-cta-btn">Tìm hiểu thêm</a>
      </div>
    </div>
  </section>

  <!-- Footer Section -->
  <footer class="site-footer">
    <div class="container">
      <div class="footer-content">
        <div class="footer-about">
          <div class="footer-logo">Jobs IT</div>
          <p>Nền tảng hỗ trợ sinh viên CNTT tìm kiếm cơ hội việc làm, thực tập và phát triển kỹ năng nghề nghiệp.</p>
          <div class="social-links">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-youtube"></i></a>
            <a href="#"><i class="fab fa-linkedin-in"></i></a>
            <a href="#"><i class="fab fa-github"></i></a>
          </div>
        </div>

        <div class="footer-links">
          <h4>Liên kết nhanh</h4>
          <ul>
            <li><a href="#">Trang chủ</a></li>
            <li><a href="#">Việc làm IT</a></li>
            <li><a href="#">Thực tập</a></li>
            <li><a href="#">Tài nguyên học tập</a></li>
            <li><a href="#">Diễn đàn</a></li>
          </ul>
        </div>

        <div class="footer-links">
          <h4>Hỗ trợ</h4>
          <ul>
            <li><a href="#">Câu hỏi thường gặp</a></li>
            <li><a href="#">Hướng dẫn sử dụng</a></li>
            <li><a href="#">Chính sách bảo mật</a></li>
            <li><a href="#">Điều khoản dịch vụ</a></li>
          </ul>
        </div>

        <div class="footer-contact">
          <h4>Liên hệ</h4>
          <p><i class="fas fa-envelope"></i> support@jobsit.vn</p>
          <p><i class="fas fa-phone-alt"></i> 1900 1234</p>
          <p><i class="fas fa-map-marker-alt"></i> Tòa nhà Innovation, Quận 1, TP.HCM</p>
        </div>
      </div>

      <div class="footer-bottom">
        <p>&copy; 2023 Jobs IT. All rights reserved.</p>
      </div>
    </div>
  </footer>
</body>
  <script src="https://www.gstatic.com/firebasejs/8.10.0/firebase-app.js"></script>
  <script src="https://www.gstatic.com/firebasejs/8.10.0/firebase-database.js"></script>
<script src="https://minnit.chat/js/embed.js?c=1752216300" defer></script>
<script>
  document.addEventListener('DOMContentLoaded', function () {
    // Hàm hiển thị thông báo
    function showNotification(message, type) {
      const notification = document.createElement('div');
      notification.className = `notification ${type}`;
      notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
        `;
      document.body.appendChild(notification);

      setTimeout(() => {
        notification.classList.add('show');
      }, 100);

      setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
      }, 3000);
    }

    // Hàm cập nhật giao diện nút lưu
    function updateSaveButtonUI(button, isSaved) {
      const icon = button.querySelector('i');
      const text = button.querySelector('.save-text');

      icon.className = isSaved ? 'fas fa-bookmark' : 'far fa-bookmark';
      if (text) text.textContent = isSaved ? 'Đã lưu' : 'Lưu';
      button.style.color = isSaved ? '#ff5722' : '#9e9e9e';

      if (isSaved) {
        button.setAttribute('data-saved', 'true');
      } else {
        button.removeAttribute('data-saved');
      }

      // Hiệu ứng
      button.classList.add('save-animate');
      setTimeout(() => {
        button.classList.remove('save-animate');
      }, 300);
    }

    // Xử lý click nút lưu
    document.querySelectorAll('.save-job').forEach(button => {
      button.addEventListener('click', function (e) {
        e.preventDefault();
        const jobId = this.getAttribute('data-job-id');
        const wasSaved = this.getAttribute('data-saved') === 'true';

        const icon = this.querySelector('i');
        icon.className = 'fas fa-spinner fa-spin';
        this.classList.add('saving');

        const formData = new FormData();
        formData.append('action', 'save_job');
        formData.append('job_id', jobId);

        fetch('save_job.php', {
          method: 'POST',
          body: formData
        })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              updateSaveButtonUI(this, data.saved);
              showNotification(
                data.message || (data.saved ? 'Đã lưu việc làm' : 'Đã bỏ lưu việc làm'),
                data.saved ? 'success' : 'info'
              );
            } else {
              showNotification(data.message || 'Có lỗi xảy ra', 'error');
              updateSaveButtonUI(this, wasSaved); // Khôi phục trạng thái nếu lỗi
            }
          })
          .catch(err => {
            console.error(err);
            showNotification('Lỗi kết nối máy chủ', 'error');
            updateSaveButtonUI(this, wasSaved);
          })
          .finally(() => {
            this.classList.remove('saving');
          });
      });
    });

    // Khởi tạo giao diện đúng cho các nút đã lưu sẵn
    document.querySelectorAll('.save-job[data-saved="true"]').forEach(button => {
      updateSaveButtonUI(button, true);
    });
  });
  function updateNotifications() {
    fetch('get_notifications.php')
      .then(response => response.json())
      .then(data => {
        const badge = document.getElementById('notificationBadge');
        const bell = document.getElementById('bellIcon');
        const message = document.querySelector('.feature-content p');

        if (data.unread_count > 0) {
          // Cập nhật số lượng
          if (!badge) {
            const iconDiv = document.querySelector('.feature-icon');
            iconDiv.innerHTML += `<span class="notification-badge" id="notificationBadge">${data.unread_count} mới</span>`;
          } else {
            badge.textContent = data.unread_count + ' mới';
          }

          // Cập nhật nội dung
          message.textContent = data.latest_message;

          // Hiệu ứng chuông rung
          bell.classList.add('new-notification');
          setTimeout(() => {
            bell.classList.remove('new-notification');
          }, 1000);
        } else if (badge) {
          badge.remove();
        }
      });
  }

  // Kiểm tra thông báo mới mỗi 30 giây
  setInterval(updateNotifications, 30000);

  // Kiểm tra ngay khi load trang
  document.addEventListener('DOMContentLoaded', updateNotifications);

// Hiển thị modal chi tiết thông báo
function showNotificationDetail() {
  const modal = document.getElementById('notificationDetailModal');
  modal.style.display = 'flex';
  
  // Load nội dung chi tiết bằng AJAX
  fetch('get_notification_detail.php')
    .then(response => response.json())
    .then(data => {
      const contentDiv = document.getElementById('notificationDetailContent');
      contentDiv.innerHTML = '';
      
      if (data.notifications && data.notifications.length > 0) {
        data.notifications.forEach(notif => {
          const item = document.createElement('div');
          item.className = `notification-item ${notif.trang_thai === 'chưa đọc' ? 'unread' : ''}`;
          item.innerHTML = `
            <p>${notif.noi_dung}</p>
            <div class="notification-time">
              ${new Date(notif.ngay_tao).toLocaleString()}
            </div>
          `;
          contentDiv.appendChild(item);
        });
      } else {
        contentDiv.innerHTML = '<p>Không có thông báo nào</p>';
      }
    })
    .catch(error => {
      console.error('Lỗi khi tải thông báo:', error);
      document.getElementById('notificationDetailContent').innerHTML = 
        '<p class="error">Đã xảy ra lỗi khi tải thông báo</p>';
    });
}

// Đóng modal thông báo
function closeNotificationModal() {
  document.getElementById('notificationDetailModal').style.display = 'none';
}

// Đánh dấu tất cả đã đọc
function markAllAsRead() {
  fetch('mark_as_read.php')
    .then(response => response.json())
    .then(data => {
      if (data.success) {
        // Cập nhật UI
        const badge = document.getElementById('notificationBadge');
        if (badge) badge.remove();
        document.getElementById('notificationPreview').textContent = 'Không có thông báo mới';
        
        // Làm mới danh sách thông báo
        showNotificationDetail();
        
        // Hiển thị thông báo thành công
        alert('Đã đánh dấu tất cả thông báo là đã đọc');
      }
    });
}

// Đóng modal khi click bên ngoài
window.onclick = function(event) {
  const modal = document.getElementById('notificationDetailModal');
  if (event.target === modal) {
    closeNotificationModal();
  }
}
  const firebaseConfig = {
    apiKey: "AIzaSyDU_ZKc-T9bl3f4wFmvm6Y7DlWSusvl67I",
    authDomain: "it-communication.firebaseapp.com",
    databaseURL: "https://it-communication-default-rtdb.firebaseio.com",
    projectId: "it-communication",
    storageBucket: "it-communication.appspot.com",
    messagingSenderId: "850140727956",
    appId: "1:850140727956:web:a816c7f098f3b914cd0281",
    measurementId: "G-P30NF14ME9"
  };
  
  // Khởi tạo Firebase
  // Biến toàn cục
let currentUser = null;
let currentChatUser = null; // Người dùng đang chat cùng
let onlineUsers = {};

// Khởi tạo Firebase
firebase.initializeApp(firebaseConfig);
const database = firebase.database();

// Kiểm tra đăng nhập PHP
const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
const phpUsername = <?php echo isset($_SESSION['ho_ten']) ? json_encode($_SESSION['ho_ten']) : 'null'; ?>;
const phpUserId = <?php echo isset($_SESSION['user_id']) ? json_encode($_SESSION['user_id']) : 'null'; ?>;

// Mở/đóng chat
function toggleChat() {
  if (!currentUser) {
    document.getElementById('login-popup').style.display = 'flex';
    return;
  }
  
  const chatContainer = document.getElementById('chat-container');
  chatContainer.style.display = chatContainer.style.display === 'none' ? 'flex' : 'none';
  
  if (chatContainer.style.display === 'flex') {
    loadOnlineUsers();
    loadGeneralMessages();
  }
}

// Đăng nhập chat
function loginToChat() {
  const usernameInput = document.getElementById('username');
  const username = usernameInput.value.trim();
  
  if (!username) {
    alert('Vui lòng nhập tên của bạn');
    return;
  }
  
  // Nếu đã đăng nhập PHP thì dùng tên từ PHP, không thì dùng tên nhập vào
  currentUser = {
    name: isLoggedIn ? phpUsername : username,
    id: isLoggedIn ? phpUserId : 'guest_' + Date.now(),
    avatar: getAvatarColor(username)
  };
  
  // Đóng popup, mở chat và bật input
  document.getElementById('login-popup').style.display = 'none';
  document.getElementById('chat-container').style.display = 'flex';
  document.getElementById('message-input').disabled = false;
  document.getElementById('send-btn').disabled = false;
  
  // Thông báo đăng nhập
  addSystemMessage(`Bạn đã tham gia phòng chat chung`);
  
  // Cập nhật trạng thái online
  updateUserStatus(true);
  
  // Load tin nhắn và người dùng
  loadOnlineUsers();
  loadGeneralMessages();
  
  // Lắng nghe tin nhắn mới
  listenForNewMessages();
}

// Tạo màu avatar từ tên
function getAvatarColor(name) {
  const colors = ['#4299e1', '#667eea', '#9f7aea', '#f687b3', '#f6ad55', '#68d391', '#4fd1c5'];
  const hash = name.split('').reduce((acc, char) => char.charCodeAt(0) + acc, 0);
  return colors[hash % colors.length];
}

// Cập nhật trạng thái online của người dùng
function updateUserStatus(isOnline) {
  if (!currentUser) return;
  
  const userStatusRef = database.ref('status/' + currentUser.id);
  
  if (isOnline) {
    // Khi online
    userStatusRef.set({
      name: currentUser.name,
      status: 'online',
      lastChanged: firebase.database.ServerValue.TIMESTAMP,
      avatar: currentUser.avatar
    });
    
    // Khi ngắt kết nối
    userStatusRef.onDisconnect().set({
      name: currentUser.name,
      status: 'offline',
      lastChanged: firebase.database.ServerValue.TIMESTAMP,
      avatar: currentUser.avatar
    });
  } else {
    // Khi offline
    userStatusRef.set({
      name: currentUser.name,
      status: 'offline',
      lastChanged: firebase.database.ServerValue.TIMESTAMP,
      avatar: currentUser.avatar
    });
  }
}

// Tải danh sách người dùng online
function loadOnlineUsers() {
  database.ref('status').orderByChild('lastChanged').on('value', (snapshot) => {
    onlineUsers = {};
    const usersList = document.getElementById('users-list');
    usersList.innerHTML = '';
    
    snapshot.forEach((childSnapshot) => {
      const user = childSnapshot.val();
      const userId = childSnapshot.key;
      
      // Bỏ qua chính mình
      if (userId === currentUser.id) return;
      
      onlineUsers[userId] = user;
      
      const userItem = document.createElement('div');
      userItem.className = 'user-item';
      userItem.setAttribute('data-user-id', userId);
      userItem.onclick = () => selectUser(userId);
      
      userItem.innerHTML = `
        <div class="user-avatar" style="background: ${user.avatar}">${user.name.charAt(0).toUpperCase()}</div>
        <div class="user-name">${user.name}</div>
      `;
      
      usersList.appendChild(userItem);
    });
    
    // Hiển thị số lượng người online
    const onlineCount = Object.keys(onlineUsers).length;
    document.querySelector('.users-header span').textContent = 
      `Thành viên trực tuyến (${onlineCount})`;
  });
}

// Chọn người dùng để chat riêng
function selectUser(userId) {
  currentChatUser = userId;
  
  // Highlight người dùng được chọn
  document.querySelectorAll('.user-item').forEach(item => {
    item.classList.remove('active');
    if (item.getAttribute('data-user-id') === userId) {
      item.classList.add('active');
    }
  });
  
  // Load tin nhắn với người này
  loadPrivateMessages(userId);
}

// Tải tin nhắn trong phòng chung
function loadGeneralMessages() {
  database.ref('messages/general').orderByChild('timestamp').limitToLast(50).once('value', (snapshot) => {
    const messagesContainer = document.getElementById('chat-messages');
    messagesContainer.innerHTML = '';
    
    snapshot.forEach((childSnapshot) => {
      const message = childSnapshot.val();
      renderMessage(message);
    });
    
    scrollToBottom();
  });
}

// Tải tin nhắn riêng với người dùng
function loadPrivateMessages(userId) {
  const chatId = getChatId(userId);
  
  database.ref(`messages/private/${chatId}`).orderByChild('timestamp').limitToLast(50).once('value', (snapshot) => {
    const messagesContainer = document.getElementById('chat-messages');
    messagesContainer.innerHTML = '';
    
    snapshot.forEach((childSnapshot) => {
      const message = childSnapshot.val();
      renderMessage(message);
    });
    
    scrollToBottom();
  });
}

// Lắng nghe tin nhắn mới
function listenForNewMessages() {
  // Lắng nghe tin nhắn phòng chung
  database.ref('messages/general').limitToLast(1).on('child_added', (snapshot) => {
    if (!currentChatUser) { // Chỉ hiển thị nếu đang ở phòng chung
      const message = snapshot.val();
      renderMessage(message);
      scrollToBottom();
    }
  });
  
  // Lắng nghe tin nhắn riêng
  database.ref('messages/private').on('child_added', (snapshot) => {
    const chatId = snapshot.key;
    const userId = getOtherUserIdFromChatId(chatId);
    
    // Nếu đang chat với người này hoặc là tin nhắn gửi đi
    if (currentChatUser === userId || chatId.includes(currentUser.id)) {
      snapshot.ref.limitToLast(1).on('child_added', (msgSnapshot) => {
        const message = msgSnapshot.val();
        renderMessage(message);
        scrollToBottom();
      });
    }
  });
}

// Tạo ID chat giữa 2 người dùng
function getChatId(otherUserId) {
  const ids = [currentUser.id, otherUserId].sort();
  return ids.join('_');
}

// Lấy ID người dùng còn lại từ chatId
function getOtherUserIdFromChatId(chatId) {
  const ids = chatId.split('_');
  return ids[0] === currentUser.id ? ids[1] : ids[0];
}

// Hiển thị tin nhắn
function renderMessage(message) {
  const messagesContainer = document.getElementById('chat-messages');
  
  // Tin nhắn hệ thống
  if (message.type === 'system') {
    const systemMsg = document.createElement('div');
    systemMsg.className = 'system-message';
    systemMsg.textContent = message.text;
    messagesContainer.appendChild(systemMsg);
    return;
  }
  
  // Xác định loại tin nhắn (của mình hay người khác)
  const isCurrentUser = message.userId === currentUser.id;
  const messageClass = isCurrentUser ? 'user-message' : 'other-message';
  
  const messageDiv = document.createElement('div');
  messageDiv.className = `message ${messageClass}`;
  
  // Avatar
  const avatarDiv = document.createElement('div');
  avatarDiv.className = 'message-avatar';
  avatarDiv.style.background = message.avatar || '#e2e8f0';
  avatarDiv.textContent = message.name ? message.name.charAt(0).toUpperCase() : '?';
  
  // Nội dung tin nhắn
  const contentDiv = document.createElement('div');
  contentDiv.className = 'message-content';
  
  // Tên người gửi (chỉ hiển thị với tin nhắn người khác)
  if (!isCurrentUser) {
    const senderDiv = document.createElement('div');
    senderDiv.className = 'message-sender';
    senderDiv.textContent = message.name || 'Ẩn danh';
    contentDiv.appendChild(senderDiv);
  }
  
  // Nội dung
  const bubbleDiv = document.createElement('div');
  bubbleDiv.className = 'message-bubble';
  bubbleDiv.textContent = message.text;
  contentDiv.appendChild(bubbleDiv);
  
  // Thời gian
  const timeDiv = document.createElement('div');
  timeDiv.className = 'message-time';
  timeDiv.textContent = formatTime(message.timestamp);
  contentDiv.appendChild(timeDiv);
  
  // Thêm vào DOM
  messageDiv.appendChild(avatarDiv);
  messageDiv.appendChild(contentDiv);
  messagesContainer.appendChild(messageDiv);
}

// Thêm tin nhắn hệ thống
function addSystemMessage(text) {
  const messagesContainer = document.getElementById('chat-messages');
  const systemMsg = document.createElement('div');
  systemMsg.className = 'system-message';
  systemMsg.textContent = text;
  messagesContainer.appendChild(systemMsg);
  scrollToBottom();
}

// Định dạng thời gian
function formatTime(timestamp) {
  if (!timestamp) return '';
  
  const date = new Date(timestamp);
  return date.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
}

// Cuộn xuống dưới cùng
function scrollToBottom() {
  const messagesContainer = document.getElementById('chat-messages');
  messagesContainer.scrollTop = messagesContainer.scrollHeight;
}

// Gửi tin nhắn
function sendMessage() {
  const input = document.getElementById('message-input');
  const message = input.value.trim();
  
  if (!message || !currentUser) return;
  
  // Tạo đối tượng tin nhắn
  const messageObj = {
    text: message,
    name: currentUser.name,
    userId: currentUser.id,
    timestamp: firebase.database.ServerValue.TIMESTAMP,
    avatar: currentUser.avatar
  };
  
  // Gửi tin nhắn
  if (currentChatUser) {
    // Tin nhắn riêng
    const chatId = getChatId(currentChatUser);
    database.ref(`messages/private/${chatId}`).push(messageObj);
  } else {
    // Tin nhắn phòng chung
    database.ref('messages/general').push(messageObj);
  }
  
  input.value = '';
}

// Làm mới chat
document.getElementById('refresh-btn').addEventListener('click', () => {
  if (currentChatUser) {
    loadPrivateMessages(currentChatUser);
  } else {
    loadGeneralMessages();
  }
});

// Bắt sự kiện Enter
document.getElementById('message-input').addEventListener('keypress', (e) => {
  if (e.key === 'Enter') sendMessage();
});

// Tự động đăng nhập nếu đã đăng nhập PHP
if (isLoggedIn) {
  currentUser = {
    name: phpUsername,
    id: phpUserId,
    avatar: getAvatarColor(phpUsername)
  };
  
  document.getElementById('message-input').disabled = false;
  document.getElementById('send-btn').disabled = false;
  
  // Cập nhật trạng thái online
  updateUserStatus(true);
  
  // Load dữ liệu chat
  loadOnlineUsers();
  loadGeneralMessages();
  listenForNewMessages();
}

// Khi đóng trang, cập nhật trạng thái offline
window.addEventListener('beforeunload', () => {
  if (currentUser) {
    updateUserStatus(false);
  }
});
</script>



</html>
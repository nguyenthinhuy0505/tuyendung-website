<?php
session_start();
require_once 'connect.php';
require_once 'auth.php';

// Chặn người không phải nhà tuyển dụng truy cập
require_role(['nha_tuyen_dung']);

// Kiểm tra và lấy tên công ty nếu chưa có trong session
if (!isset($_SESSION['ten_cong_ty'])) {
    try {
        $stmt = $conn->prepare("SELECT ten_cong_ty, logo_url FROM cong_ty WHERE nguoi_dung_id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $company = $result->fetch_assoc();
            $_SESSION['ten_cong_ty'] = $company['ten_cong_ty'];
            $_SESSION['logo_url'] = $company['logo_url'] ?? null;
        } else {
            $_SESSION['ten_cong_ty'] = "Tài khoản công ty";
            $_SESSION['logo_url'] = null;
        }
    } catch (Exception $e) {
        error_log("Lỗi khi lấy thông tin công ty: " . $e->getMessage());
        $_SESSION['ten_cong_ty'] = "Tài khoản công ty";
        $_SESSION['logo_url'] = null;
    } finally {
        if (isset($stmt)) {
            $stmt->close();
        }
    }
}


// Truy vấn lấy danh sách ứng viên
$query = "SELECT 
            ut.id AS ung_tuyen_id,
            ut.ngay_ung_tuyen,
            ut.trang_thai,
            ut.link_CV,
            
            hs.id AS ho_so_id,
            hs.ho_ten,
            hs.anh_dai_dien,
            hs.so_dien_thoai,
            hs.email,
            hs.ky_nang,
          
            vl.id AS viec_lam_id,
            vl.tieu_de AS tieu_de_viec_lam,
            vl.vi_tri,
       
            
            ct.ten_cong_ty,
            ct.logo_url
          FROM ung_tuyen ut
          JOIN ho_so hs ON ut.ho_so_id = hs.id
          JOIN viec_lam vl ON ut.viec_lam_id = vl.id
          JOIN cong_ty ct ON vl.cong_ty_id = ct.id
          WHERE ct.nguoi_dung_id = ?
          ORDER BY ut.ngay_ung_tuyen DESC";

// Thực thi truy vấn
try {
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $applications = $result->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    error_log("Lỗi khi lấy danh sách ứng viên: " . $e->getMessage());
    $applications = [];
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Jobs IT - Nền tảng tuyển dụng cho nhà tuyển dụng</title>
  <meta name="description" content="Jobs IT - Giải pháp tuyển dụng hiệu quả dành cho doanh nghiệp">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

  <style>
    :root {
      --primary-color: #1976d2;
      --secondary-color: #1565c0;
      --accent-color: #ff5722;
      --light-color: #f5f5f5;
      --dark-color: #212121;
      --text-color: #424242;
      --text-light: #757575;
    }

    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Roboto', sans-serif;
      line-height: 1.6;
      color: var(--text-color);
      background-color: #f9f9f9;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 20px;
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

    .user-dropdown {
      position: relative;
      display: inline-block;
    }

    .user-dropdown .user-profile {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.5rem 1rem;
      border-radius: 16px;
      background-color: rgba(67, 97, 238, 0.1);
      color: var(--primary-color);
      font-weight: 500;
      text-decoration: none;
    }

    .user-dropdown .dropdown-menu {
      display: none;
      position: absolute;
      right: 0;
      top: 100%;
      background: white;
      min-width: 200px;
      box-shadow: var(--box-shadow);
      border-radius: var(--border-radius);
      z-index: 100;
      padding: 0.5rem 0;
      animation: fadeIn 0.3s ease;

    }

    .user-dropdown:hover .dropdown-menu {
      display: block;

    }

    .user-dropdown .dropdown-menu li {
      list-style: none;

    }

    .user-dropdown .dropdown-menu li a {
      text-decoration: none;
    }

    .user-dropdown .dropdown-menu a {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.75rem 1.5rem;
      color: var(--dark-color);
      transition: var(--transition);

    }

    .user-dropdown .dropdown-menu a:hover {
      background-color: var(--light-color);
      color: var(--primary-color);

    }

    @keyframes fadeIn {
      from {
        opacity: 0;
        transform: translateY(-10px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }


    /* Employer Hero Section */
    .employer-hero {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      padding: 180px 0 100px;
      text-align: center;
      position: relative;
      overflow: hidden;
    }

    .employer-hero::before {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      right: 0;
      height: 100px;
      background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120" preserveAspectRatio="none"><path d="M0,0V46.29c47.79,22.2,103.59,32.17,158,28,70.36-5.37,136.33-33.31,206.8-37.5C438.64,32.43,512.34,53.67,583,72.05c69.27,18,138.3,24.88,209.4,13.08,36.15-6,69.85-17.84,104.45-29.34C989.49,25,1113-14.29,1200,52.47V0Z" opacity=".25" fill="%23ffffff"></path><path d="M0,0V15.81C13,36.92,27.64,56.86,47.69,72.05,99.41,111.27,165,111,224.58,91.58c31.15-10.15,60.09-26.07,89.67-39.8,40.92-19,84.73-46,130.83-49.67,36.26-2.85,70.9,9.42,98.6,31.56,31.77,25.39,62.32,62,103.63,73,40.44,10.79,81.35-6.69,119.13-24.28s75.16-39,116.92-43.05c59.73-5.85,113.28,22.88,168.9,38.84,30.2,8.66,59,6.17,87.09-7.5,22.43-10.89,48-26.93,60.65-49.24V0Z" opacity=".5" fill="%23ffffff"></path><path d="M0,0V5.63C149.93,59,314.09,71.32,475.83,42.57c43-7.64,84.23-20.12,127.61-26.46,59-8.63,112.48,12.24,165.56,35.4C827.93,77.22,886,95.24,951.2,90c86.53-7,172.46-45.71,248.8-84.81V0Z" fill="%23ffffff"></path></svg>');
      background-size: cover;
      background-repeat: no-repeat;
    }

    .employer-hero h2 {
      font-size: 42px;
      margin-bottom: 20px;
      font-weight: 700;
      max-width: 800px;
      margin-left: auto;
      margin-right: auto;
    }

    .employer-hero p {
      font-size: 18px;
      max-width: 700px;
      margin: 0 auto 40px;
      opacity: 0.9;
    }

    .hero-buttons {
      display: flex;
      justify-content: center;
      gap: 20px;
      margin-top: 30px;
    }

    .hero-btn {
      padding: 15px 35px;
      border-radius: 50px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s;
      font-size: 16px;
    }

    .primary-hero-btn {
      background-color: white;
      color: var(--primary-color);
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
    }

    .primary-hero-btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
    }

    .secondary-hero-btn {
      background-color: transparent;
      color: white;
      border: 2px solid rgba(255, 255, 255, 0.3);
    }

    .secondary-hero-btn:hover {
      background-color: rgba(255, 255, 255, 0.1);
      border-color: white;
    }

    /* Employer Features Section */
    .employer-features {
      padding: 80px 0;
      background-color: white;
    }

    .section-title-container {
      text-align: center;
      margin-bottom: 60px;
    }

    .section-title-container h3 {
      font-size: 32px;
      color: var(--dark-color);
      margin-bottom: 15px;
    }

    .section-title-container p {
      color: var(--text-light);
      max-width: 700px;
      margin: 0 auto;
    }

    .features-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 30px;
    }

    .feature-card {
      background: white;
      border-radius: 10px;
      padding: 25px;
      text-align: center;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
      border: 1px solid rgba(0, 0, 0, 0.05);
      max-width: 280px;
      margin: 0 auto;
      position: relative;
      /* Quan trọng */
    }

    /* Thẻ a phủ toàn bộ nhưng tính toán cả padding */
    .feature-card>a {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 1;
      text-decoration: none;
    }

    /* Nội dung card cần có z-index cao hơn */
    .feature-icon,
    .feature-card h4,
    .feature-card p {
      position: relative;
      z-index: 2;
    }

    .feature-icon {
      background-color: var(--light-color, #e3f2fd);
      width: 70px;
      height: 70px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 18px;
      color: var(--primary-color, #1976d2);
      font-size: 28px;
    }

    .feature-card h4 {
      font-size: 18px;
      margin-bottom: 12px;
      color: var(--dark-color, #333);
      font-weight: 600;
    }

    .feature-card p {
      font-size: 14px;
      color: var(--text-muted, #666);
      line-height: 1.5;
      margin-bottom: 0;
    }

    /* Hiệu ứng hover */
    .feature-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
      border-color: rgba(25, 118, 210, 0.15);
    }

    /* Candidates Section */
  /* CANDIDATES SECTION STYLES */
.candidates-section {
    padding: 4rem 0;
    background-color: #f8fafc;
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
}

.section-title-container {
    text-align: center;
    margin-bottom: 3rem;
}

.section-title-container h3 {
    font-size: 2.2rem;
    color: #1e293b;
    margin-bottom: 0.5rem;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.section-title-container p {
    color: #64748b;
    font-size: 1.1rem;
    max-width: 600px;
    margin: 0 auto;
}

.candidates-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
    gap: 1.8rem;
}

.candidate-card {
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.02);
    overflow: hidden;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid #e2e8f0;
}

.candidate-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.candidate-header {
    display: flex;
    align-items: center;
    padding: 1.5rem;
    border-bottom: 1px solid #f1f5f9;
}

.candidate-avatar {
    width: 72px;
    height: 72px;
    border-radius: 12px;
    overflow: hidden;
    margin-right: 1.5rem;
    flex-shrink: 0;
    background: #f1f5f9;
}

.candidate-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.candidate-info h4 {
    font-size: 1.25rem;
    color: #1e293b;
    margin: 0 0 0.25rem;
    font-weight: 600;
}

.position-title {
    color: #475569;
    margin: 0 0 0.5rem;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
}
.btn-save {
    background: #99a4a0ff;
    color: white;
}

.btn-save:hover {
    background: #059669;
}

.btn-save.saved {
    background: #c9491aff;
}

.btn-save.saved:hover {
    background: #4b5563;
}

.position-divider {
    margin: 0 6px;
    color: #cbd5e1;
}

.status-badge {
    display: inline-block;
    padding: 0.25rem 0.75rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    background: #e2e8f0;
    color: #475569;
}

.status-badge.reviewing {
    background: #bfdbfe;
    color: #1d4ed8;
}

.status-badge.interview {
    background: #c7d2fe;
    color: #4338ca;
}

.status-badge.hired {
    background: #bbf7d0;
    color: #166534;
}

.status-badge.rejected {
    background: #fecaca;
    color: #b91c1c;
}

.candidate-details {
    padding: 1.5rem;
}

.candidate-skills {
    display: flex;
    flex-wrap: wrap;
    gap: 0.5rem;
    margin-bottom: 1.5rem;
}

.skill-tag {
    background: #f1f5f9;
    color: #334155;
    padding: 0.4rem 0.8rem;
    border-radius: 6px;
    font-size: 0.8rem;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
}

.skill-level {
    color: #64748b;
    font-size: 0.7rem;
    font-weight: 400;
}

.company-info {
    display: flex;
    align-items: center;
    padding: 1rem 0;
    margin: 1.5rem 0;
    border-top: 1px solid #f1f5f9;
    border-bottom: 1px solid #f1f5f9;
}

.company-logo {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    object-fit: cover;
    margin-right: 1rem;
    background: #f8fafc;
    padding: 2px;
    border: 1px solid #e2e8f0;
}

.company-details {
    display: flex;
    flex-direction: column;
}

.company-name {
    font-size: 0.95rem;
    color: #1e293b;
    font-weight: 500;
}

.company-department {
    font-size: 0.8rem;
    color: #64748b;
    margin-top: 0.1rem;
}

.candidate-actions {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.application-date {
    color: #64748b;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    gap: 0.4rem;
}

.action-buttons {
    display: flex;
    gap: 0.8rem;
}

.btn {
    display: inline-flex;
    align-items: center;
    padding: 0.5rem 1rem;
    border-radius: 6px;
    font-size: 0.85rem;
    font-weight: 500;
    text-decoration: none;
    transition: all 0.2s ease;
    border: none;
    cursor: pointer;
}

.btn-view-cv {
    background: #ef4444;
    color: white;
}

.btn-view-cv:hover {
    background: #dc2626;
    transform: translateY(-1px);
}

.btn-view-profile {
    background: #3b82f6;
    color: white;
}

.btn-view-profile:hover {
    background: #2563eb;
    transform: translateY(-1px);
}

.btn-primary {
    background: #4f46e5;
    color: white;
    padding: 0.6rem 1.5rem;
    margin-top: 1rem;
}

.btn-primary:hover {
    background: #4338ca;
}

.no-candidates {
    text-align: center;
    grid-column: 1 / -1;
    padding: 4rem 0;
}

.no-candidates img {
    max-width: 220px;
    margin-bottom: 1.5rem;
    opacity: 0.8;
}

.no-candidates p {
    color: #64748b;
    font-size: 1.1rem;
    margin-bottom: 1.5rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .candidates-list {
        grid-template-columns: 1fr;
    }
    
    .candidate-header {
        padding: 1.25rem;
    }
    
    .candidate-details {
        padding: 1.25rem;
    }
    
    .action-buttons {
        flex-direction: column;
        gap: 0.5rem;
        width: 100%;
    }
    
    .btn {
        width: 100%;
        justify-content: center;
    }
}

/* Animation */
@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

.candidate-card {
    animation: fadeIn 0.4s ease-out forwards;
}

.candidate-card:nth-child(1) { animation-delay: 0.1s; }
.candidate-card:nth-child(2) { animation-delay: 0.2s; }
.candidate-card:nth-child(3) { animation-delay: 0.3s; }
    /* Pricing Section */
    .pricing-section {
      padding: 80px 0;
      background-color: white;
    }

    .pricing-plans {
      display: flex;
      justify-content: center;
      gap: 30px;
      flex-wrap: wrap;
    }

    .pricing-card {
      flex: 1;
      min-width: 300px;
      max-width: 350px;
      background: white;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
      transition: transform 0.3s, box-shadow 0.3s;
      border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .pricing-card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.1);
    }

    .pricing-header {
      padding: 30px;
      text-align: center;
      background-color: var(--light-color);
      border-bottom: 1px solid #eee;
    }

    .pricing-name {
      font-size: 22px;
      margin-bottom: 10px;
      color: var(--dark-color);
    }

    .pricing-price {
      font-size: 36px;
      font-weight: 700;
      color: var(--primary-color);
      margin-bottom: 5px;
    }

    .pricing-period {
      color: var(--text-light);
      font-size: 14px;
    }

    .pricing-features {
      padding: 30px;
    }

    .pricing-feature {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
      color: var(--text-color);
    }

    .pricing-feature i {
      color: var(--primary-color);
      margin-right: 10px;
      font-size: 14px;
    }

    .pricing-footer {
      padding: 0 30px 30px;
      text-align: center;
    }

    .pricing-btn {
      display: block;
      padding: 12px;
      background-color: var(--primary-color);
      color: white;
      text-decoration: none;
      border-radius: 4px;
      font-weight: 500;
      transition: background-color 0.3s;
    }

    .pricing-btn:hover {
      background-color: var(--secondary-color);
    }

    .recommended {
      position: relative;
      border: 2px solid var(--primary-color);
    }

    .recommended-badge {
      position: absolute;
      top: 15px;
      right: 15px;
      background-color: var(--accent-color);
      color: white;
      padding: 5px 10px;
      border-radius: 50px;
      font-size: 12px;
      font-weight: 600;
    }

    /* Employer CTA Section */
    .employer-cta {
      background: linear-gradient(135deg, var(--dark-color), #263238);
      color: white;
      padding: 80px 0;
      text-align: center;
    }

    .employer-cta h3 {
      font-size: 32px;
      margin-bottom: 20px;
    }

    .employer-cta p {
      max-width: 700px;
      margin: 0 auto 40px;
      font-size: 18px;
      opacity: 0.9;
    }

    .cta-buttons {
      display: flex;
      justify-content: center;
      gap: 20px;
    }

    .cta-btn {
      padding: 15px 35px;
      border-radius: 50px;
      text-decoration: none;
      font-weight: 600;
      transition: all 0.3s;
      font-size: 16px;
    }

    .primary-cta-btn {
      background-color: white;
      color: var(--primary-color);
    }

    .primary-cta-btn:hover {
      background-color: rgba(255, 255, 255, 0.9);
    }

    .secondary-cta-btn {
      background-color: transparent;
      color: white;
      border: 2px solid white;
    }

    .secondary-cta-btn:hover {
      background-color: rgba(255, 255, 255, 0.1);
    }

    /* Footer */
    footer {
      background-color: var(--dark-color);
      color: white;
      padding: 60px 0 20px;
    }

    .footer-container {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 40px;
      margin-bottom: 40px;
    }

    .footer-logo {
      margin-bottom: 20px;
      font-size: 24px;
      font-weight: 700;
      color: #2563eb;
    }

    .footer-about p {
      margin-bottom: 20px;
      color: #bdc3c7;
    }

    .social-links {
      display: flex;
      gap: 15px;
    }

    .social-links a {
      color: white;
      background-color: rgba(255, 255, 255, 0.1);
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background-color 0.3s;
    }

    .social-links a:hover {
      background-color: var(--primary-color);
    }

    .footer-links h4 {
      font-size: 18px;
      margin-bottom: 20px;
      position: relative;
      padding-bottom: 10px;
    }

    .footer-links h4::after {
      content: '';
      position: absolute;
      bottom: 0;
      left: 0;
      width: 40px;
      height: 2px;
      background-color: var(--primary-color);
    }

    .footer-links ul {
      list-style: none;
    }

    .footer-links li {
      margin-bottom: 10px;
    }

    .footer-links a {
      color: #bdc3c7;
      text-decoration: none;
      transition: color 0.3s;
    }

    .footer-links a:hover {
      color: var(--primary-color);
    }

    .footer-contact p {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
      color: #bdc3c7;
    }

    .footer-contact i {
      margin-right: 10px;
      color: var(--primary-color);
    }

    .copyright {
      text-align: center;
      padding-top: 20px;
      border-top: 1px solid rgba(255, 255, 255, 0.1);
      color: #bdc3c7;
      font-size: 14px;
    }

    /* Responsive */
    @media (max-width: 1200px) {
      .pricing-plans {
        flex-direction: column;
        align-items: center;
      }

      .pricing-card {
        max-width: 400px;
        width: 100%;
      }
    }

    @media (max-width: 992px) {
      .features-grid {
        grid-template-columns: repeat(2, 1fr);
      }

      .footer-container {
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media (max-width: 768px) {
      .header-container {
        flex-direction: column;
      }

      nav ul {
        margin: 20px 0;
        flex-wrap: wrap;
      }

      nav ul li {
        margin: 5px 10px;
      }

      .auth-buttons {
        margin-top: 20px;
      }

      .employer-hero h2 {
        font-size: 32px;
      }

      .hero-buttons {
        flex-direction: column;
        align-items: center;
      }

      .hero-btn {
        width: 100%;
        max-width: 300px;
      }
    }

    @media (max-width: 576px) {
      .features-grid {
        grid-template-columns: 1fr;
      }

      .candidates-container {
        grid-template-columns: 1fr;
      }

      .footer-container {
        grid-template-columns: 1fr;
      }

      .cta-buttons {
        flex-direction: column;
        align-items: center;
      }

      .cta-btn {
        width: 100%;
        max-width: 300px;
      }
    }

    /* Profile Dropdown Styles */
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
          <li><a href="nhatuyendung.php"><i class="fas fa-home"></i> Trang chủ</a></li>
          <li class="has-dropdown">
            <a href="danhsachvieclam.php"><i class="fas fa-briefcase"></i> Việc làm</a>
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
          <a href="hoso.php" class="user-profile">
            <i class="fas fa-user-circle"></i>
            <?= htmlspecialchars($_SESSION['ten_cong_ty']) ?>
          </a>
          <ul class="dropdown-menu">
            <li><a href="hoso.php"><i class="fas fa-user"></i> Hồ sơ</a></li>
            <li><a href="ung_vien_da_luu.php"><i class="fas fa-bookmark"></i> Đã lưu</a></li>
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

  <!-- Employer Hero Section -->
  <section class="employer-hero">
    <div class="container">
      <h2>Tìm kiếm ứng viên chất lượng cho doanh nghiệp của bạn</h2>
      <p>Kết nối với hàng ngàn ứng viên tiềm năng và đẩy nhanh quá trình tuyển dụng với nền tảng hàng đầu Việt Nam</p>

      <div class="hero-buttons">
        <a href="formtuyendung" class="hero-btn primary-hero-btn">Đăng tin tuyển dụng ngay</a>
        <a href="#" class="hero-btn secondary-hero-btn">Tìm hiểu thêm</a>
      </div>
    </div>
  </section>
  <!-- Employer Features Section -->
  <section class="employer-features">
    <div class="container">
      <div class="section-title-container">
        <h3>Giải pháp tuyển dụng toàn diện</h3>
        <p>Các công cụ mạnh mẽ giúp doanh nghiệp của bạn tìm kiếm và thu hút nhân tài hàng đầu</p>
      </div>
      <div class="features-grid">
        <div class="feature-card">
           <a href="danhsachungvien.php" aria-label="Tìm kiếm ứng viên"></a>
          <div class="feature-icon">
            <i class="fas fa-search-plus"></i>
          </div>
          <h4>Tìm kiếm ứng viên</h4>
          <p>Truy cập vào kho ứng viên chất lượng với đa dạng ngành nghề và kinh nghiệm</p>
        </div>
        <div class="feature-card">
          <a href="formtuyendung.php" aria-label="Đăng tin tuyển dụng"></a>
          <div class="feature-card-content">
            <div class="feature-icon" aria-hidden="true">
              <i class="fas fa-bullhorn"></i>
            </div>
            <h4>Đăng tin tuyển dụng</h4>
            <p>Đăng tin dễ dàng và tiếp cận hàng ngàn ứng viên tiềm năng</p>
          </div>
        </div>
        <div class="feature-card">
          <a href="danhsachungvien.php" aria-label="Lọc ứng viên thông minh"></a>
          <div class="feature-card-content">
            <div class="feature-icon" aria-hidden="true">
              <i class="fas fa-filter"></i>
            </div>
            <h4>Lọc ứng viên thông minh</h4>
            <p>Công nghệ AI giúp lọc và đề xuất ứng viên phù hợp nhất</p>
          </div>
        </div>
        <div class="feature-card">
          <a href="danhsachungvien.php" aria-label="Đăng tin tuyển dụng"></a>
          <div class="feature-card-content">
            <div class="feature-icon" aria-hidden="true">
              <i class="fas fa-tasks"></i>
            </div>
            <h4>Quản lý ứng viên</h4>
            <p>Hệ thống quản lý ứng viên từ khi ứng tuyển đến khi tuyển dụng</p>
          </div>
        </div>
        <div class="feature-card">
         
          <div class="feature-card-content">
            <div class="feature-icon" aria-hidden="true">
              <i class="fas fa-video"></i>
            </div>
            <h4>Phỏng vấn trực tuyến</h4>
            <p>Công cụ phỏng vấn online tích hợp ngay trên nền tảng</p>
          </div>
        </div>

        <div class="feature-card">
          <a href="thong_ke.php" aria-label="Báo cáo và  phân tích"></a>
          <div class="feature-card-content">
            <div class="feature-icon" aria-hidden="true">
              <i class="fas fa-chart-bar"></i>
            </div>
            <h4>Báo cáo & Phân tích</h4>
            <p>Theo dõi hiệu quả tuyển dụng với các báo cáo chi tiết</p>
          </div>
        </div>
      </div>
    </div>
  </section>

<section class="candidates-section">
    <div class="container">
        <div class="section-title-container">
            <h3>Ứng viên tiềm năng</h3>
            <p>Kết nối với những ứng viên chất lượng nhất trên thị trường</p>
        </div>
        
        <div class="candidates-list">
            <?php if (!empty($applications)): ?>
                <?php foreach ($applications as $candidate): 
                    // Xử lý dữ liệu JSON nếu có
                    $position_info = json_decode($candidate['vi_tri'] ?? '{}', true);
                    $skills_data = json_decode($candidate['ky_nang'] ?? '[]', true);
                    $title_info = json_decode($candidate['tieu_de_viec_lam'] ?? '{}', true);
                ?>
                <div class="candidate-card">
                    <div class="candidate-header">
                        <div class="candidate-avatar">
                            <img src="<?= !empty($candidate['anh_dai_dien']) ? htmlspecialchars($candidate['anh_dai_dien']) : 'assets/images/default-avatar.jpg' ?>" 
                                 alt="Ảnh đại diện <?= htmlspecialchars($candidate['ho_ten']) ?>">
                        </div>
                        <div class="candidate-info">
                            <h4><?= htmlspecialchars($candidate['ho_ten']) ?></h4>
                            <p class="position-title">
                                <?= htmlspecialchars($title_info['name'] ?? $candidate['tieu_de_viec_lam'] ?? 'Vị trí ứng tuyển') ?>
                                <?php if (!empty($position_info['name'])): ?>
                                    <span class="position-divider">•</span>
                                    <?= htmlspecialchars($position_info['name']) ?>
                                <?php endif; ?>
                            </p>
                            <small class="status-badge <?= strtolower(str_replace(' ', '-', $candidate['trang_thai'])) ?>">
                                <?= htmlspecialchars($candidate['trang_thai']) ?>
                            </small>
                        </div>
                    </div>
                    
                    <div class="candidate-details">
                        <?php if (!empty($skills_data) || !empty($candidate['ky_nang'])): ?>
                        <div class="candidate-skills">
                            <?php 
                            // Ưu tiên hiển thị dữ liệu từ JSON nếu có
                            if (!empty($skills_data) && is_array($skills_data)) {
                                foreach ($skills_data as $skill): 
                                    if (!empty($skill['name'])): ?>
                                    <span class="skill-tag">
                                        <?= htmlspecialchars($skill['name']) ?>
                                        <?php if (!empty($skill['level'])): ?>
                                        <span class="skill-level"><?= $skill['level'] ?>/5</span>
                                        <?php endif; ?>
                                    </span>
                                    <?php endif;
                                endforeach;
                            } else {
                                // Fallback cho dữ liệu cũ (dạng chuỗi)
                                $skills = explode(',', $candidate['ky_nang'] ?? '');
                                foreach ($skills as $skill): 
                                    if (!empty(trim($skill))): ?>
                                    <span class="skill-tag"><?= htmlspecialchars(trim($skill)) ?></span>
                                    <?php endif;
                                endforeach;
                            }
                            ?>
                        </div>
                        <?php endif; ?>
                        
                        <div class="company-info">
                            <img src="<?= htmlspecialchars($candidate['logo_url'] ?? 'assets/images/default-company-logo.png') ?>" 
                                 alt="Logo <?= htmlspecialchars($candidate['ten_cong_ty']) ?>" class="company-logo">
                            <div class="company-details">
                                <span class="company-name"><?= htmlspecialchars($candidate['ten_cong_ty']) ?></span>
                                <?php if (!empty($position_info['department'])): ?>
                                <span class="company-department"><?= htmlspecialchars($position_info['department']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="candidate-actions">
                            <span class="application-date">
                                <i class="fas fa-calendar-alt"></i> 
                                <?= date('d/m/Y', strtotime($candidate['ngay_ung_tuyen'])) ?>
                            </span>
                            <div class="action-buttons">
                                <?php if (!empty($candidate['link_CV'])): ?>
                                <a href="<?= htmlspecialchars($candidate['link_CV']) ?>" class="btn btn-view-cv" target="_blank">
                                    <i class="fas fa-file-pdf"></i> Xem CV
                                </a>
                                <?php endif; ?>
                                <button class="btn btn-save" data-candidate-id="<?= $candidate['ho_so_id'] ?>">
                                    <i class="fas fa-bookmark"></i> Lưu
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-candidates">
                    <img src="assets/images/no-candidates.svg" alt="Không có ứng viên">
                    <p>Hiện chưa có ứng viên nào ứng tuyển</p>
                    <a href="#" class="btn btn-primary">Đăng tin tuyển dụng</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>


  <!-- Pricing Section -->


  <!-- Employer CTA Section -->
  <section class="employer-cta">
    <div class="container">
      <h3>Sẵn sàng cải thiện quy trình tuyển dụng?</h3>
      <p>Đăng ký ngay hôm nay để trải nghiệm nền tảng tuyển dụng hiệu quả nhất</p>

      <div class="cta-buttons">
        <a href="#" class="cta-btn primary-cta-btn">Dùng thử miễn phí</a>
        <a href="#" class="cta-btn secondary-cta-btn">Liên hệ tư vấn</a>
      </div>
    </div>
  </section>

  <footer>
    <div class="container">
      <div class="footer-container">
        <div class="footer-about">

          <p>JOBS IT là nền tảng kết nối nhà tuyển dụng và ứng viên hàng đầu Việt Nam, giúp mọi người
            tìm được công việc phù hợp và xây dựng sự nghiệp thành công.</p>
          <div class="social-links">
            <a href="#"><i class="fab fa-facebook-f"></i></a>
            <a href="#"><i class="fab fa-twitter"></i></a>
            <a href="#"><i class="fab fa-linkedin-in"></i></a>
            <a href="#"><i class="fab fa-instagram"></i></a>
          </div>
        </div>

        <div class="footer-links">
          <h4>Về chúng tôi</h4>
          <ul>
            <li><a href="#">Giới thiệu</a></li>
            <li><a href="#">Đội ngũ</a></li>
            <li><a href="#">Sứ mệnh</a></li>
            <li><a href="#">Tuyển dụng</a></li>
            <li><a href="#">Liên hệ</a></li>
          </ul>
        </div>

        <div class="footer-links">
          <h4>Dành cho ứng viên</h4>
          <ul>
            <li><a href="#">Tìm việc làm</a></li>
            <li><a href="#">Tạo hồ sơ</a></li>
            <li><a href="#">Mẫu CV</a></li>
            <li><a href="#">Lời khuyên nghề nghiệp</a></li>
            <li><a href="#">Câu hỏi thường gặp</a></li>
          </ul>
        </div>

        <div class="footer-contact">
          <h4>Liên hệ</h4>
          <p><i class="fas fa-map-marker-alt"></i> Tòa nhà ABC, 123 Đường XYZ, Quận 1, TP.HCM</p>
          <p><i class="fas fa-phone-alt"></i> (028) 1234 5678</p>
          <p><i class="fas fa-envelope"></i> info@careerconnect.vn</p>
          <p><i class="fas fa-clock"></i> Thứ 2 - Thứ 6: 8:00 - 17:00</p>
        </div>
      </div>

      <div class="copyright">
        <p>&copy; 2023 CareerConnect. All Rights Reserved.</p>
      </div>
    </div>
  </footer>
</body>
<script>
// Thêm JavaScript để xử lý nút Lưu
document.querySelectorAll('.btn-save').forEach(button => {
    button.addEventListener('click', function() {
        const candidateId = this.getAttribute('data-candidate-id');
        const isSaved = this.classList.contains('saved');
        
        // Thay đổi trạng thái UI
        this.classList.toggle('saved');
        const icon = this.querySelector('i');
        
        if (isSaved) {
            this.innerHTML = '<i class="fas fa-bookmark"></i> Lưu';
            // Gửi request xóa khỏi danh sách lưu
            console.log('Đã bỏ lưu ứng viên ID:', candidateId);
        } else {
            this.innerHTML = '<i class="fas fa-check"></i> Đã lưu';
            // Gửi request lưu ứng viên
            console.log('Đã lưu ứng viên ID:', candidateId);
        }
        
        // Ở đây bạn có thể thêm AJAX để gửi request đến server
        // để lưu/bỏ lưu ứng viên vào database
    });
});
</script>

</html>
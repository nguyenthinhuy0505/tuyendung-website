<?php
// Kết nối database
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "tuyendungvieclam";

// Khởi tạo biến thông báo
$notification = ['type' => '', 'message' => ''];

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Xử lý khi form được submit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Lấy và validate dữ liệu
        $cong_ty_id = filter_input(INPUT_POST, 'cong_ty_id', FILTER_SANITIZE_NUMBER_INT);
        $tieu_de = filter_input(INPUT_POST, 'tieu_de', FILTER_SANITIZE_STRING);
        $mo_ta = filter_input(INPUT_POST, 'mo_ta', FILTER_SANITIZE_STRING);
        $dia_diem = filter_input(INPUT_POST, 'dia_diem', FILTER_SANITIZE_STRING);
        $muc_luong = filter_input(INPUT_POST, 'muc_luong', FILTER_SANITIZE_STRING);
        $loai_viec_lam = filter_input(INPUT_POST, 'loai_viec_lam', FILTER_SANITIZE_STRING);
        $han_nop = $_POST['han_nop'];
        $ngay_dang = $_POST['ngay_dang'] ?? date('Y-m-d'); // Nếu không có ngày đăng thì dùng ngày hiện tại
        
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
    }

    // Lấy danh sách việc làm từ database
    $jobs_query = "SELECT v.*, c.ten_cong_ty, c.logo_url
                   FROM viec_lam v 
                   JOIN cong_ty c ON v.cong_ty_id = c.id 
                    WHERE v.trang_thai = 'đã duyệt'
                   ORDER BY v.ngay_dang DESC 
                   LIMIT 3";
    $jobs_stmt = $conn->prepare($jobs_query);
    $jobs_stmt->execute();
    $jobs = $jobs_stmt->fetchAll(PDO::FETCH_ASSOC);

} catch(PDOException $e) {
    $notification['type'] = 'error';
    $notification['message'] = 'Lỗi: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerConnect - Kết nối nhà tuyển dụng và ứng viên</title>
    <meta name="description" content="CareerConnect - Nền tảng kết nối nhà tuyển dụng và ứng viên hàng đầu Việt Nam">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --text-color: #333;
            --text-light: #7f8c8d;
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
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }


        /* Header */
        header {
            background-color: var(--bg-color);
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 100;
            padding: 20px;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Logo Styles */
        .logo {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary-color);
            transition: var(--transition);
        }

        .logo:hover {
            transform: scale(1.02);
        }

        .logo-icon {
            font-size: 1.8rem;
        }

        /* Navigation Styles */
        nav ul {
            display: flex;
            list-style: none;
            gap: 1.5rem;
        }

        nav ul li {
            position: relative;
        }

        nav ul li a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 500;
            color: var(--text-color);
            padding: 0.5rem 0;
            transition: var(--transition);
            border-bottom: 2px solid transparent;
            text-decoration: none;
        }

        nav ul li a:hover {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }

        nav ul li a i {
            font-size: 1.1rem;
        }

        .has-dropdown {
            position: relative;
        }


        /* Dropdown Styles */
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


        /* Auth Buttons Styles */
        .auth-buttons {
            display: flex;
            gap: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.2rem;
            border-radius: var(--border-radius);
            font-weight: 500;
            transition: var(--transition);
            text-decoration: none;
        }

        .btn-outline {
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline:hover {
            background: rgba(37, 99, 235, 0.1);
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            .header-container {
                padding: 1rem;
            }

            nav ul {
                gap: 1rem;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 1rem;
            }

            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }

            .auth-buttons {
                width: 100%;
                justify-content: center;
            }
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 150px 0 100px;
            text-align: center;
        }

        .hero h2 {
            font-size: 42px;
            margin-bottom: 20px;
            font-weight: 700;
        }

        .hero p {
            font-size: 18px;
            max-width: 700px;
            margin: 0 auto 40px;
        }

        .search-box {
            background: white;
            border-radius: 50px;
            padding: 10px;
            max-width: 700px;
            margin: 0 auto;
            display: flex;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .search-box input {
            flex: 1;
            border: none;
            padding: 15px 20px;
            font-size: 16px;
            border-radius: 50px 0 0 50px;
            outline: none;
        }

        .search-box button {
            background-color: var(--accent-color);
            color: white;
            border: none;
            padding: 15px 30px;
            border-radius: 50px;
            font-size: 16px;
            font-weight: 500;
            cursor: pointer;
            transition: background-color 0.3s;
        }


        .search-box button:hover {
            background-color: #c0392b;
        }

        /* Features Section */
        .features {
            padding: 80px 0;
            background-color: white;
        }

        .section-title_container {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-title_container h3 {
            font-size: 32px;
            color: var(--dark-color);
            margin-bottom: 15px;
        }

        .section-title_container p {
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
            text-align: center;
            padding: 30px;
            border-radius: 8px;
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .feature-icon {
            background-color: var(--light-color);
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: var(--primary-color);
            font-size: 30px;
        }

        .feature-card h4 {
            font-size: 20px;
            margin-bottom: 15px;
            color: var(--dark-color);
        }

        /* Jobs Section */
        /* Featured Jobs Section */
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

        /* Job Card */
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

        /* Testimonials */
        .testimonials {
            padding: 80px 0;
            background-color: white;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 30px;
        }

        .testimonial-card {
            background-color: var(--light-color);
            padding: 30px;
            border-radius: 8px;
            position: relative;
        }

        .testimonial-card::before {
            content: '"';
            position: absolute;
            top: 20px;
            left: 20px;
            font-size: 60px;
            color: rgba(0, 0, 0, 0.1);
            font-family: serif;
            line-height: 1;
        }

        .testimonial-content {
            margin-bottom: 20px;
            font-style: italic;
            position: relative;
            z-index: 1;
        }

        .testimonial-author {
            display: flex;
            align-items: center;
        }

        .testimonial-author img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            margin-right: 15px;
            object-fit: cover;
        }

        .author-info h5 {
            font-size: 16px;
            margin-bottom: 5px;
        }

        .author-info p {
            color: var(--text-light);
            font-size: 14px;
        }

        /* CTA Section */
        .cta {
            background: linear-gradient(135deg, var(--dark-color), #34495e);
            color: white;
            padding: 80px 0;
            text-align: center;
        }

        .cta h3 {
            font-size: 32px;
            margin-bottom: 20px;
        }

        .cta p {
            max-width: 700px;
            margin: 0 auto 40px;
            font-size: 18px;
        }

        .cta-buttons {
            display: flex;
            justify-content: center;
            gap: 20px;
        }

        .cta-btn {
            padding: 12px 30px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s;
        }

        .primary-btn {
            background-color: var(--primary-color);
            color: white;
        }

        .primary-btn:hover {
            background-color: var(--secondary-color);
        }

        .secondary-btn {
            background-color: transparent;
            color: white;
            border: 2px solid white;
        }

        .secondary-btn:hover {
            background-color: white;
            color: var(--dark-color);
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
        }

        .footer-logo img {
            height: 40px;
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
        @media (max-width: 992px) {
            .features-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .testimonials-grid {
                grid-template-columns: 1fr;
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
            }

            nav ul li {
                margin: 0 15px;
            }

            .auth-buttons {
                margin-top: 20px;
            }

            .hero h2 {
                font-size: 32px;
            }

            .features-grid {
                grid-template-columns: 1fr;
            }

            .jobs-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 576px) {
            nav ul {
                flex-direction: column;
                align-items: center;
            }

            nav ul li {
                margin: 10px 0;
            }

            .search-box {
                flex-direction: column;
                border-radius: 8px;
            }

            .search-box input {
                border-radius: 8px 8px 0 0;
            }

            .search-box button {
                border-radius: 0 0 8px 8px;
            }

            .cta-buttons {
                flex-direction: column;
                align-items: center;
            }

            .footer-container {
                grid-template-columns: 1fr;
            }
        }



        .logo-text {
            font-family: 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            margin-right: 10px;
            color: #2c3e50;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            text-shadow: 1px 1px 3px rgba(0, 0, 0, 0.1);
            position: relative;
            display: inline-block;
        }

        .logo-text::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 100%;
            height: 3px;
            background: linear-gradient(90deg, #3498db, #2ecc71);
            border-radius: 3px;
        }

        /* ===== GENERAL STYLES ===== */
        .recruitment-process {
            padding: 80px 0;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .text-center {
            text-align: center;
        }

        /* ===== SECTION HEADER ===== */
        .section-header {
            margin-bottom: 60px;
        }

        .section-title {
            font-size: 2.5rem;
            color: #2c3e50;
            margin-bottom: 15px;
            font-weight: 700;
            position: relative;
            display: inline-block;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: #3498db;
            border-radius: 2px;
        }

        .section-subtitle {
            font-size: 1.1rem;
            color: #7f8c8d;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* ===== PROCESS BOXES ===== */
        .process-box {
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            padding: 40px;
            margin-bottom: 40px;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .process-box:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }

        .process-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .process-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            font-size: 1.8rem;
        }

        .employer-process .process-icon {
            background: #e3f2fd;
            color: #1976d2;
        }

        .candidate-process .process-icon {
            background: #f3e5f5;
            color: #8e24aa;
        }

        .process-box h3 {
            font-size: 1.8rem;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .process-box p {
            color: #7f8c8d;
            font-size: 1rem;
        }

        /* ===== PROCESS STEPS ===== */
        .process-steps {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            position: relative;
        }

        .process-steps::before {
            content: '';
            position: absolute;
            top: 40px;
            left: 0;
            right: 0;
            height: 3px;
            background: #ecf0f1;
            z-index: 1;
        }

        .step {
            flex: 0 0 calc(25% - 30px);
            position: relative;
            z-index: 2;
            text-align: center;
            margin-bottom: 30px;
        }

        .candidate-process .step {
            flex: 0 0 calc(33.33% - 30px);
        }

        .step-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: #3498db;
            color: white;
            font-size: 1.3rem;
            font-weight: bold;
            margin-bottom: 20px;
            border: 4px solid white;
            box-shadow: 0 5px 15px rgba(52, 152, 219, 0.3);
        }

        .employer-process .step:nth-child(1) .step-number {
            background: #3498db;
        }

        .employer-process .step:nth-child(2) .step-number {
            background: #2ecc71;
        }

        .employer-process .step:nth-child(3) .step-number {
            background: #f39c12;
        }

        .employer-process .step:nth-child(4) .step-number {
            background: #e74c3c;
        }

        .candidate-process .step:nth-child(1) .step-number {
            background: #9b59b6;
        }

        .candidate-process .step:nth-child(2) .step-number {
            background: #1abc9c;
        }

        .candidate-process .step:nth-child(3) .step-number {
            background: #e67e22;
        }

        .step-content h4 {
            font-size: 1.2rem;
            color: #2c3e50;
            margin-bottom: 10px;
        }

        .step-content p {
            color: #7f8c8d;
            font-size: 0.95rem;
            line-height: 1.5;
        }

        /* ===== CTA BUTTONS ===== */
        .process-cta {
            text-align: center;
            margin-top: 30px;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 50px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-employer {
            background: #1976d2;
            color: white;
            box-shadow: 0 5px 15px rgba(25, 118, 210, 0.3);
        }

        .btn-employer:hover {
            background: #1565c0;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(25, 118, 210, 0.4);
        }

        .btn-candidate {
            background: #8e24aa;
            color: white;
            box-shadow: 0 5px 15px rgba(142, 36, 170, 0.3);
        }

        .btn-candidate:hover {
            background: #7b1fa2;
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(142, 36, 170, 0.4);
        }

        .process-cta p {
            margin-top: 15px;
            font-size: 0.9rem;
            color: #95a5a6;
        }

        /* ===== SMART SYSTEM ===== */
        .smart-system {
            background: white;
            border-radius: 10px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            text-align: center;
            margin-top: 50px;
        }

        .smart-system h3 {
            font-size: 1.8rem;
            color: #2c3e50;
            margin-bottom: 40px;
        }

        .system-features {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
        }

        .feature {
            flex: 0 0 30%;
            padding: 0 15px;
        }

        .feature i {
            font-size: 2.5rem;
            margin-bottom: 20px;
            color: #3498db;
            background: #e3f2fd;
            width: 80px;
            height: 80px;
            line-height: 80px;
            border-radius: 50%;
            display: inline-block;
        }

        .feature p {
            color: #7f8c8d;
            line-height: 1.6;
        }

        /* ===== RESPONSIVE DESIGN ===== */
        @media (max-width: 992px) {
            .step {
                flex: 0 0 calc(50% - 30px);
                margin-bottom: 40px;
            }

            .candidate-process .step {
                flex: 0 0 calc(50% - 30px);
            }

            .process-steps::before {
                display: none;
            }
        }

        @media (max-width: 768px) {
            .section-title {
                font-size: 2rem;
            }

            .process-box {
                padding: 30px 20px;
            }

            .feature {
                flex: 0 0 100%;
                margin-bottom: 30px;
            }

            .feature:last-child {
                margin-bottom: 0;
            }
        }

        @media (max-width: 576px) {
            .step {
                flex: 0 0 100%;
            }

            .candidate-process .step {
                flex: 0 0 100%;
            }

            .section-title::after {
                width: 60px;
            }
        }

        .logo a {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logo a::before {
            content: "👨‍💻";
            font-size: 1.5rem;
        }

        .footer-logo {
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 20px;
            color: white;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-logo::before {
            content: "👨‍💻";
            font-size: 1.5rem;
        }
    </style>
</head>

<body>
    <header>
        <div class="container header-container">
            <div class="logo">
                <span class="logo-icon">👨‍💻</span>
                <span>Jobs IT</span>
                </a>
            </div>
            <nav>
                <ul>
                    <li><a href="index.php"><i class="fas fa-home"></i> Trang chủ</a></li>
                    <li class="has-dropdown">
                        <a href="danhsachvieclam.php"><i class="fas fa-briefcase"></i> Việc làm</a>
                        <ul>
                            <li><a href="toanthoigian.php"><i class="fas fa-business-time"></i> Toàn thời gian</a></li>
                            <li><a href="banthoigian.php"><i class="fas fa-clock"></i> Bán thời gian</a></li>
                            <li><a href="thuctap.php?loai=thuc_tap"><i class="fas fa-user-graduate"></i> Thực tập</a>
                            </li>
                            <li><a href="freelance.php?loai=fresher"><i class="fas fa-user-tie"></i>Việc làm từ xa</a>
                            </li>

                        </ul>
                    </li>
                    <li><a href="hoc_tap.php"><i class="fas fa-book"></i> Học tập</a></li>

                    <li><a href="tainguyen.php"><i class="fas fa-folder-open"></i> Tài nguyên</a></li>
                </ul>
            </nav>
            <div class="auth-buttons">
                <a href="dangnhap.php" class="btn btn-outline">
                    <i class="fas fa-sign-in-alt"></i> Đăng nhập
                </a>
                <a href="dangki.php" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Đăng ký
                </a>
            </div>
        </div>
    </header>
    <!-- Header -->

    <section class="hero">
        <div class="container">
            <h2>Tìm công việc mơ ước của bạn</h2>
            <p>Kết nối với hàng ngàn nhà tuyển dụng hàng đầu và tìm kiếm cơ hội nghề nghiệp phù hợp với kỹ năng và kinh
                nghiệm của bạn.</p>

          <div class="search-container">
    <div class="search-box">
        <input type="text" id="universal-search" placeholder="Nhập tên công ty, vị trí, kỹ năng...">
        <button id="search-btn"><i class="fas fa-search"></i> Tìm kiếm</button>
    </div>
    <div class="search-hint">
        <small>Ví dụ: "Công ty FPT tuyển developer" hoặc "Việc làm Marketing tại TP.HCM"</small>
    </div>
</div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features">
        <div class="container">
            <div class="section-title_container">
                <h3>Tại sao chọn Jobs IT?</h3>
                <p>Chúng tôi cung cấp các công cụ và dịch vụ tốt nhất để giúp bạn tìm được công việc phù hợp</p>
            </div>

            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h4>Hàng ngàn việc làm</h4>
                    <p>Truy cập vào cơ sở dữ liệu việc làm lớn nhất với hàng ngàn cơ hội nghề nghiệp từ các công ty hàng
                        đầu.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <a href="danhsachcongty.php"><i class="fas fa-building"></i></a>
                    </div>
                    <h4>Công ty uy tín</h4>
                    <p>Kết nối với các công ty và nhà tuyển dụng uy tín nhất trên thị trường.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <h4>Phát triển sự nghiệp</h4>
                    <p>Các công cụ và tài nguyên giúp bạn phát triển kỹ năng và thăng tiến trong sự nghiệp.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-tie"></i>
                    </div>
                    <h4>Tư vấn chuyên nghiệp</h4>
                    <p>Đội ngũ chuyên gia sẵn sàng hỗ trợ và tư vấn để bạn có lợi thế cạnh tranh.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-bell"></i>
                    </div>
                    <h4>Thông báo việc làm</h4>
                    <p>Nhận thông báo ngay lập tức khi có việc làm phù hợp với hồ sơ của bạn.</p>
                </div>

                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h4>Bảo mật thông tin</h4>
                    <p>Hệ thống bảo mật cao đảm bảo thông tin cá nhân của bạn luôn an toàn.</p>
                </div>
            </div>
        </div>
    </section>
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
    <section class="recruitment-process">
        <div class="container">
            <div class="section-header text-center">
                <h2 class="section-title">JOBS IT- Nền Tảng Kết Nối Nhà Tuyển Dụng Và Ứng Viên</h2>
                <p class="section-subtitle">Giải pháp toàn diện cho quy trình tuyển dụng từ A-Z</p>
            </div>

            <!-- Dành cho nhà tuyển dụng -->
            <div class="process-box employer-process">
                <div class="process-header">
                    <div class="process-icon">
                        <i class="fas fa-building"></i>
                    </div>
                    <h3>Dành cho Nhà Tuyển Dụng</h3>
                    <p>Đăng tin và tìm kiếm ứng viên chất lượng trong 4 bước đơn giản</p>
                </div>

                <div class="process-steps">
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <h4>Đăng Tin Tuyển Dụng</h4>
                            <p>Tạo tin tuyển dụng chi tiết với đầy đủ thông tin vị trí, yêu cầu và chế độ đãi ngộ</p>
                        </div>
                    </div>

                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <h4>Tiếp Nhận Hồ Sơ</h4>
                            <p>Hệ thống tự động tiếp nhận và phân loại hồ sơ ứng viên phù hợp</p>
                        </div>
                    </div>

                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <h4>Quản Lý Ứng Viên</h4>
                            <p>Sắp xếp, đánh giá và liên hệ ứng viên thông qua hệ thống tích hợp</p>
                        </div>
                    </div>

                    <div class="step">
                        <span class="step-number">4</span>
                        <div class="step-content">
                            <h4>Hoàn Tất Tuyển Dụng</h4>
                            <p>Chốt ứng viên và đánh giá quy trình tuyển dụng</p>
                        </div>
                    </div>
                </div>

                <div class="process-cta">
                    <a href="dangnhap.php" class="btn btn-employer">Đăng Tin Tuyển Dụng Ngay</a>
                    <p>Miễn phí đăng tin trong 7 ngày đầu</p>
                </div>
            </div>

            <!-- Dành cho ứng viên -->
            <div class="process-box candidate-process">
                <div class="process-header">
                    <div class="process-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h3>Dành cho Ứng Viên</h3>
                    <p>Tìm kiếm công việc mơ ước chỉ với 3 bước</p>
                </div>

                <div class="process-steps">
                    <div class="step">
                        <span class="step-number">1</span>
                        <div class="step-content">
                            <h4>Tạo Hồ Sơ Cá Nhân</h4>
                            <p>Điền thông tin và tải lên CV để hệ thống gợi ý việc làm phù hợp</p>
                        </div>
                    </div>

                    <div class="step">
                        <span class="step-number">2</span>
                        <div class="step-content">
                            <h4>Tìm Kiếm & Ứng Tuyển</h4>
                            <p>Khám phá hàng ngàn vị trí hấp dẫn và ứng tuyển chỉ với 1 click</p>
                        </div>
                    </div>

                    <div class="step">
                        <span class="step-number">3</span>
                        <div class="step-content">
                            <h4>Theo Dõi & Phản Hồi</h4>
                            <p>Nhận thông báo trạng thái hồ sơ và lịch phỏng vấn trực tiếp qua ứng dụng</p>
                        </div>
                    </div>
                </div>

                <div class="process-cta">
                    <a href="dangnhap.php" class="btn btn-candidate">Tạo Hồ Sơ Ngay</a>
                    <p>Tăng 80% cơ hội được tuyển dụng với hồ sơ hoàn chỉnh</p>
                </div>
            </div>

            <!-- Hệ thống thông minh -->
            <div class="smart-system">
                <h3>Công Nghệ Thông Minh Đồng Hành Cùng Bạn</h3>
                <div class="system-features">
                    <div class="feature">
                        <i class="fas fa-robot"></i>
                        <p>AI Matching tự động đề xuất ứng viên/nhà tuyển dụng phù hợp</p>
                    </div>
                    <div class="feature">
                        <i class="fas fa-video"></i>
                        <p>Công cụ phỏng vấn trực tuyến tích hợp</p>
                    </div>
                    <div class="feature">
                        <i class="fas fa-shield-alt"></i>
                        <p>Bảo mật thông tin cá nhân ở mức cao nhất</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <h3>Sẵn sàng cho sự nghiệp mới của bạn?</h3>
            <p>Đăng ký ngay hôm nay để kết nối với hàng ngàn cơ hội việc làm hấp dẫn từ các công ty hàng đầu</p>

            <div class="cta-buttons">
                <a href="dangki.php" class="cta-btn primary-btn">Đăng ký ngay</a>
                <a href="#" class="cta-btn secondary-btn">Tìm hiểu thêm</a>
            </div>
        </div>
    </section>

    <!-- Footer -->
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

document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('universal-search');
    const searchBtn = document.getElementById('search-btn');
    
    // Xử lý click nút tìm kiếm
    searchBtn.addEventListener('click', handleSmartSearch);
    
    // Xử lý nhấn Enter
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') handleSmartSearch();
    });
    
    // Hàm chính xử lý tìm kiếm
    function handleSmartSearch() {
        const searchTerm = searchInput.value.trim();
        
        if (!searchTerm) {
            alert('Vui lòng nhập từ khóa tìm kiếm');
            return;
        }
        
        // Phân tích từ khóa
        const searchData = analyzeSearchTerm(searchTerm);
        
        // Chuyển hướng thông minh
        redirectBasedOnAnalysis(searchData);
    }
    
    // Phân tích từ khóa
    function analyzeSearchTerm(term) {
        const lowerTerm = term.toLowerCase();
        
        // Từ khóa chỉ công ty
        const companyKeywords = ['công ty', 'cty', 'company', 'doanh nghiệp', 'tập đoàn'];
        
        // Từ khóa chỉ việc làm
        const jobKeywords = ['tuyển', 'tuyển dụng', 'tuyển nhân viên', 'recruitment', 'job', 'việc làm'];
        
        // Từ khóa địa điểm
        const locationKeywords = ['hà nội', 'hcm', 'đà nẵng', 'tphcm', 'tp. hồ chí minh'];
        
        // Từ khóa ngành nghề
        const jobTitles = ['developer', 'lập trình', 'kế toán', 'marketing', 'designer', 'nhân viên'];
        
        return {
            term: term,
            isCompanySearch: companyKeywords.some(kw => lowerTerm.includes(kw)),
            isJobSearch: jobKeywords.some(kw => lowerTerm.includes(kw)),
            hasLocation: locationKeywords.some(kw => lowerTerm.includes(kw)),
            hasJobTitle: jobTitles.some(kw => lowerTerm.includes(kw))
        };
    }
    
    // Điều hướng thông minh
    function redirectBasedOnAnalysis(data) {
        let url;
        
        // Ưu tiên tìm công ty nếu có từ khóa đặc trưng
        if (data.isCompanySearch && !data.isJobSearch) {
            url = `danhsachcongty.php?search=${encodeURIComponent(data.term)}`;
        } 
        // Ưu tiên tìm việc nếu có từ khóa đặc trưng
        else if (data.isJobSearch || data.hasJobTitle) {
            url = `danhsachvieclam.php?search=${encodeURIComponent(data.term)}`;
        }
        // Mặc định tìm kiếm tổng hợp
        else {
            url = `timkiem.php?search=${encodeURIComponent(data.term)}`;
        }
        
        window.location.href = url;
    }
});
</script>


</html>
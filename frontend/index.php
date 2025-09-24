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
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        header {
            background-color: white;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
        }

        .logo {
            display: flex;
            align-items: center;
        }

        .logo img {
            height: 40px;
            margin-right: 10px;
        }

        .logo h1 {
            color: var(--primary-color);
            font-size: 24px;
            font-weight: 700;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            padding: 20px;
        }

        /* Navigation styles */


        nav ul {
            list-style: none;
            display: flex;
            justify-content: center;
            position: relative;
        }

        nav ul li {
            position: relative;
        }

        nav ul li a {
            color: rgb(25, 8, 8);
            text-decoration: none;
            padding: 15px 35px;
            display: block;
            transition: all 0.3s ease;
        }

        /* Dropdown menu styles */
        nav ul li ul {
            display: none;
            position: absolute;
            background: #7db4ea;
            min-width: 200px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.2);
            border-radius: 0 0 5px 5px;
            z-index: 1000;
        }

        nav ul li:hover>ul {
            display: block;
        }

        nav ul li ul li {
            width: 100%;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        nav ul li ul li a {
            padding: 12px 20px;
        }

        nav ul li ul li a:hover {
            background: #2980b9;
            border-radius: 5px;
        }



        /* Hiệu ứng khi hover mục chính (chỉ thay đổi màu chữ) */
        nav ul li a:hover {
            color: #3498db;
            background: transparent;
        }

        .auth-buttons a {
            margin-left: 15px;
            padding: 8px 20px;
            border-radius: 4px;
            text-decoration: none;
            font-weight: 500;
        }

        .login-btn {
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
        }

        .register-btn {
            background-color: var(--primary-color);
            color: white;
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

        .section-title_container{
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
        .jobs {
            padding: 80px 0;
            background-color: var(--light-color);
        }

        .jobs-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
        }

        .job-card {
            background-color: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s, box-shadow 0.3s;
        }

        .job-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .job-header {
            padding: 20px;
            border-bottom: 1px solid #eee;
        }

        .job-header h4 {
            font-size: 18px;
            margin-bottom: 10px;
        }

        .company {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }

        .company img {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            margin-right: 10px;
            object-fit: cover;
        }

        .job-details {
            padding: 20px;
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
            color: var(--text-light);
            font-size: 14px;
        }

        .job-meta i {
            margin-right: 5px;
            color: var(--primary-color);
        }

        .job-salary {
            color: var(--accent-color);
            font-weight: 500;
        }

        .view-btn {
            display: block;
            text-align: center;
            padding: 10px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 4px;
            font-weight: 500;
            transition: background-color 0.3s;
        }

        .view-btn:hover {
            background-color: var(--secondary-color);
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
    </style>
</head>

<body>
    <!-- Header -->
    <header>
        <div class="container header-container">
            <div class="logo">

                <div class="logo-text">Jobs IT</div>
            </div>
            <nav>
                <ul>
                    <li><a href="#">Trang chủ</a></li>
                    <li class="has-dropdown">
                        <a href="#">Việc làm</a>
                        <ul>
                            <li><a href="">Tìm việc làm</a></li>
                            <li><a href="">Việc làm đã ứng tuyển</a></li>
                            <li><a href="">Việc làm phù hợp</a></li>
                            <li><a href="">Tạo CV</a></li>
                        </ul>
                    </li>
                    <li><a href="#">Công ty</a></li>
                    <li><a href="#">Liên hệ</a></li>
                </ul>
            </nav>

            <div class="auth-buttons">
                <a href="../backend/dangnhap.php" class="login-btn">Đăng nhập</a>
                <a href="../backend/dangki.php" class="register-btn">Đăng ký</a>
            </div>
        </div>
    </header>
    <section class="hero">
        <div class="container">
            <h2>Tìm công việc mơ ước của bạn</h2>
            <p>Kết nối với hàng ngàn nhà tuyển dụng hàng đầu và tìm kiếm cơ hội nghề nghiệp phù hợp với kỹ năng và kinh
                nghiệm của bạn.</p>

            <div class="search-box">
                <input type="text" placeholder="Nhập vị trí, kỹ năng hoặc công ty...">
                <button><i class="fas fa-search"></i> Tìm kiếm</button>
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
                        <i class="fas fa-building"></i>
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

    <!-- Jobs Section -->
    <section class="jobs">
        <div class="container">
            <div class="section-title_container">
                <h3>Việc làm mới nhất</h3>
                <p>Khám phá các cơ hội nghề nghiệp hấp dẫn đang chờ đón bạn</p>
            </div>

            <div class="jobs-container">
                <div class="job-card">
                    <div class="job-header">
                        <h4>Lập trình viên Front-end</h4>
                        <div class="company">
                            <img src="https://via.placeholder.com/40x40" alt="Company Logo">
                            <span>Công ty Cổ phần Công nghệ ABC</span>
                        </div>
                        <span class="job-salary">$1,500 - $2,500</span>
                    </div>

                    <div class="job-details">
                        <div class="job-meta">
                            <span><i class="fas fa-map-marker-alt"></i> Hà Nội</span>
                            <span><i class="fas fa-clock"></i> Toàn thời gian</span>
                            <span><i class="fas fa-calendar-alt"></i> 2 ngày trước</span>
                        </div>
                        <p>Chúng tôi đang tìm kiếm một Lập trình viên Front-end có kinh nghiệm với React.js để tham gia
                            vào đội ngũ phát triển sản phẩm.</p>
                        <a href="#" class="view-btn">Xem chi tiết</a>
                    </div>
                </div>

                <div class="job-card">
                    <div class="job-header">
                        <h4>Nhân viên Kinh doanh</h4>
                        <div class="company">
                            <img src="https://via.placeholder.com/40x40" alt="Company Logo">
                            <span>Công ty TNHH Thương mại XYZ</span>
                        </div>
                        <span class="job-salary">$800 - $1,200 + Hoa hồng</span>
                    </div>

                    <div class="job-details">
                        <div class="job-meta">
                            <span><i class="fas fa-map-marker-alt"></i> TP.HCM</span>
                            <span><i class="fas fa-clock"></i> Toàn thời gian</span>
                            <span><i class="fas fa-calendar-alt"></i> 1 tuần trước</span>
                        </div>
                        <p>Tuyển dụng nhân viên kinh doanh có kinh nghiệm trong lĩnh vực bất động sản, có khả năng giao
                            tiếp tốt và tinh thần làm việc nhóm.</p>
                        <a href="#" class="view-btn">Xem chi tiết</a>
                    </div>
                </div>

                <div class="job-card">
                    <div class="job-header">
                        <h4>Kế toán trưởng</h4>
                        <div class="company">
                            <img src="https://via.placeholder.com/40x40" alt="Company Logo">
                            <span>Tập đoàn Tài chính DEF</span>
                        </div>
                        <span class="job-salary">$2,000 - $3,000</span>
                    </div>

                    <div class="job-details">
                        <div class="job-meta">
                            <span><i class="fas fa-map-marker-alt"></i> Đà Nẵng</span>
                            <span><i class="fas fa-clock"></i> Toàn thời gian</span>
                            <span><i class="fas fa-calendar-alt"></i> 3 ngày trước</span>
                        </div>
                        <p>Cần tuyển Kế toán trưởng có ít nhất 5 năm kinh nghiệm, có chứng chỉ kế toán trưởng và am hiểu
                            về thuế, tài chính doanh nghiệp.</p>
                        <a href="#" class="view-btn">Xem chi tiết</a>
                    </div>
                </div>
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
                    <a href="#" class="btn btn-employer">Đăng Tin Tuyển Dụng Ngay</a>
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
                    <a href="#" class="btn btn-candidate">Tạo Hồ Sơ Ngay</a>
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
                <a href="../backend/dangki.php" class="cta-btn primary-btn">Đăng ký ngay</a>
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

</html>
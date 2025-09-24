<?php
session_start();
require_once 'connect.php';

// Include the authentication and header logic if needed
// require_once 'auth.php';
// require_role(['sinh_vien', 'admin']); // Example, adjust as needed

// Correctly include the resources data file.
// The path should be relative to the current file.
$resourcesData = require_once 'D:\xampp\htdocs\tuyendungvieclam\backend\data\resources.php';
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tài Nguyên Tuyển Dụng Cho Sinh Viên</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Biến màu sắc */
        :root {
            --primary: #4361ee;
            --primary-hover: #3a56d4;
            --secondary: #3f37c9;
            --accent: #f72585;
            --light: #f8f9fa;
            --dark: #212529;
            --gray: #6c757d;
            --light-gray: #e9ecef;
            --white: #ffffff;
            --success: #4bb543;
            --warning: #ffcc00;
            --danger: #ff3333;
        }

        /* Reset CSS */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', 'Roboto', sans-serif;
            line-height: 1.6;
            color: var(--dark);
            background-color: var(--light);
        }

        /* Container */
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        header {
            background-color: var(--white);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 15px 0;
        }

        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        /* Logo */
        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--primary);
            text-decoration: none;
            transition: transform 0.3s ease;
        }

        .logo:hover {
            transform: scale(1.02);
        }

        .logo-icon {
            font-size: 1.8rem;
        }

        /* Navigation */
        nav ul {
            display: flex;
            list-style: none;
            gap: 25px;
        }

        nav ul li {
            position: relative;
        }

        nav ul li a {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--dark);
            text-decoration: none;
            font-weight: 500;
            padding: 8px 0;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
        }

        nav ul li a:hover {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        nav ul li a i {
            font-size: 1.1rem;
        }

        /* Dropdown */
        .dropdown-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            background: var(--white);
            min-width: 220px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            padding: 10px 0;
            animation: fadeIn 0.3s ease;
        }

        .has-dropdown:hover .dropdown-menu {
            display: block;
        }

        .dropdown-menu li {
            margin: 0;
        }

        .dropdown-menu li a {
            padding: 10px 20px;
            width: 100%;
            border-bottom: none;
        }

        /* Auth Buttons */
        .auth-buttons {
            display: flex;
            gap: 15px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-outline {
            border: 1px solid var(--primary);
            color: var(--primary);
            background: transparent;
        }

        .btn-outline:hover {
            background: rgba(67, 97, 238, 0.1);
        }

        .btn-primary {
            background: var(--primary);
            color: var(--white);
            border: 1px solid var(--primary);
        }

        .btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        /* Page Header */
        .page-header {
            text-align: center;
            margin: 40px 0;
            padding-top: 20px;
        }

        .page-header h1 {
            font-size: 2.5rem;
            color: var(--dark);
            margin-bottom: 15px;
            font-weight: 700;
        }

        .page-header p {
            color: var(--gray);
            font-size: 1.1rem;
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
        }

        /* Resources Container */
        .resources-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-bottom: 50px;
        }

        /* Resource Card */
        .resource-card {
            background: var(--white);
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            border: 1px solid var(--light-gray);
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .resource-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
            border-color: var(--primary);
        }

        /* Resource Icon */
        .resource-icon {
            font-size: 2.2rem;
            color: var(--primary);
            margin-bottom: 20px;
            background: rgba(67, 97, 238, 0.1);
            width: 70px;
            height: 70px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Resource Title */
        .resource-title {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 15px;
            font-weight: 600;
        }

        /* Resource Description */
        .resource-desc {
            color: var(--gray);
            margin-bottom: 20px;
            line-height: 1.6;
            flex-grow: 1;
        }

        /* Download Button */
        .download-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: var(--primary);
            color: var(--white);
            padding: 12px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
            margin-top: auto;
        }

        .download-btn:hover {
            background: var(--primary-hover);
            transform: translateY(-2px);
        }

        .download-btn i {
            margin-right: 8px;
            font-size: 1rem;
        }

        /* Resource Tag */
        .resource-tag {
            display: inline-block;
            background: var(--light-gray);
            color: var(--gray);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            margin-top: 15px;
            font-weight: 500;
        }

        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Responsive Design */
        @media (max-width: 1024px) {
            nav ul {
                gap: 15px;
            }
        }

        @media (max-width: 768px) {
            .header-container {
                flex-direction: column;
                gap: 15px;
            }

            nav ul {
                flex-wrap: wrap;
                justify-content: center;
            }

            .auth-buttons {
                width: 100%;
                justify-content: center;
            }

            .page-header h1 {
                font-size: 2rem;
            }

            .resources-container {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .page-header h1 {
                font-size: 1.8rem;
            }
            
            .resource-card {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <main class="container">
        <div class="page-header">
            <h1><i class="fas fa-graduation-cap"></i> <?= htmlspecialchars($resourcesData['title']) ?></h1>
            <p><?= htmlspecialchars($resourcesData['description']) ?></p>
        </div>

        <div class="resources-container">
            <?php if (!empty($resourcesData['resources'])): ?>
                <?php foreach ($resourcesData['resources'] as $resource): ?>
                    <div class="resource-card">
                        <div class="resource-icon">
                            <i class="fas fa-<?= htmlspecialchars($resource['icon']) ?>"></i>
                        </div>
                        <h3 class="resource-title"><?= htmlspecialchars($resource['title']) ?></h3>
                        <p class="resource-desc"><?= htmlspecialchars($resource['description']) ?></p>
                        <a href="<?= htmlspecialchars($resource['link']) ?>" target="_blank" class="download-btn">
                            <i class="fas fa-<?= htmlspecialchars($resource['button_icon']) ?>"></i> <?= htmlspecialchars($resource['button_text']) ?>
                        </a>
                        <span class="resource-tag"><?= htmlspecialchars($resource['tag']) ?></span>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Không có tài nguyên nào được tìm thấy.</p>
            <?php endif; ?>
        </div>
    </main>

</body>
</html>
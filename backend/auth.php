<?php
require_once 'connect.php';

// Bắt đầu session nếu chưa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Kiểm tra đăng nhập và vai trò người dùng
 * @param array $allowed_roles Danh sách các vai trò được phép (optional)
 */
function require_role($allowed_roles = []) {
    // Kiểm tra đã đăng nhập chưa
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: dangnhap.php");
        exit();
    }

    // Kiểm tra vai trò nếu có yêu cầu
    if (!empty($allowed_roles)) {
        if (!isset($_SESSION['user_type']) || !in_array($_SESSION['user_type'], $allowed_roles)) {
            http_response_code(403);
            echo "⛔ Bạn không có quyền truy cập trang này";
            exit();
        }
    }
}

/**
 * Kiểm tra đăng nhập (đơn giản)
 */
function require_login() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    if (!isset($_SESSION['user_id'])) {
        $_SESSION['redirect_url'] = $_SERVER['REQUEST_URI'];
        header("Location: dangnhap.php");
        exit();
    }
}
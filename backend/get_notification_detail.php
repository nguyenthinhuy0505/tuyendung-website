<?php
require_once 'connect.php';
session_start();

header('Content-Type: application/json');

$response = ['notifications' => []];

if (!isset($_SESSION['user_id'])) {
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Lấy tất cả thông báo
    $query = "SELECT noi_dung, ngay_tao, trang_thai 
              FROM thong_bao 
              WHERE nguoi_dung_id = ? 
              ORDER BY ngay_tao DESC";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $response['notifications'][] = $row;
    }
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    error_log("Lỗi khi lấy thông báo: " . $e->getMessage());
}

echo json_encode($response);
?>
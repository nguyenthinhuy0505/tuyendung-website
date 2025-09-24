<?php
require_once 'connect.php';
session_start();

header('Content-Type: application/json');

$response = ['success' => false];

if (!isset($_SESSION['user_id'])) {
    echo json_encode($response);
    exit;
}

$user_id = $_SESSION['user_id'];

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    // Cập nhật trạng thái tất cả thông báo thành đã đọc
    $query = "UPDATE thong_bao SET trang_thai = 'đã đọc' 
              WHERE nguoi_dung_id = ? AND trang_thai = 'chưa đọc'";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    
    $response['success'] = ($stmt->affected_rows > 0);
    
    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    error_log("Lỗi khi đánh dấu đã đọc: " . $e->getMessage());
}

echo json_encode($response);
?>
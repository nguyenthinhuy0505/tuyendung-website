<?php
session_start();
require_once 'connect.php';

require_once 'auth.php';
require_role(['admin']);

$userId = (int)$_POST['id'];

// Kiểm tra không được xóa chính mình
if ($userId === $_SESSION['user_id']) {
    die(json_encode([
        'success' => false,
        'message' => 'Bạn không thể xóa chính tài khoản của mình'
    ]));
}

// Kiểm tra người dùng tồn tại
$checkStmt = $conn->prepare("SELECT id FROM nguoi_dung WHERE id = ?");
$checkStmt->bind_param("i", $userId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    die(json_encode([
        'success' => false,
        'message' => 'Người dùng không tồn tại'
    ]));
}

// Thực hiện xóa người dùng
try {
    // Bắt đầu transaction
    $conn->begin_transaction();
    
    // 1. Xóa các bản ghi liên quan trước (nếu cần)
    $conn->query("DELETE FROM admin_logs WHERE target_id = $userId AND target_type = 'user'");
    // Thêm các bảng khác cần xóa liên quan...
    
    // 2. Xóa người dùng chính
    $deleteStmt = $conn->prepare("DELETE FROM nguoi_dung WHERE id = ?");
    $deleteStmt->bind_param("i", $userId);
    $deleteStmt->execute();
    
    // Kiểm tra có xóa thành công không
    if ($deleteStmt->affected_rows === 0) {
        throw new Exception("Không thể xóa người dùng");
    }
    
    // Ghi log hành động
    $logStmt = $conn->prepare("INSERT INTO admin_logs (admin_id, action, target_id, target_type) VALUES (?, ?, ?, 'user')");
    $action = "Xóa người dùng #$userId";
    $logStmt->bind_param("isi", $_SESSION['user_id'], $action, $userId);
    $logStmt->execute();
    
    // Commit transaction
    $conn->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Đã xóa người dùng thành công'
    ]);
    
} catch (Exception $e) {
    // Rollback nếu có lỗi
    $conn->rollback();
    
    echo json_encode([
        'success' => false,
        'message' => 'Lỗi khi xóa người dùng: ' . $e->getMessage()
    ]);
}
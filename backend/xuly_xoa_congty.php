<?php
session_start();
require_once 'connect.php';
require_once 'auth.php';
require_role();
header('Content-Type: application/json');



// 3. Validate input
if (!isset($_POST['company_id']) || !is_numeric($_POST['company_id'])) {
    echo json_encode(['success' => false, 'message' => 'ID công ty không hợp lệ']);
    exit();
}

$companyId = (int)$_POST['company_id'];

try {
    // 4. Kiểm tra công ty có tồn tại không
    $checkStmt = $conn->prepare("SELECT id FROM cong_ty WHERE id = ?");
    $checkStmt->bind_param("i", $companyId);
    $checkStmt->execute();
    $checkStmt->store_result();
    
    if ($checkStmt->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Công ty không tồn tại']);
        exit();
    }
    $checkStmt->close();

    // 5. Kiểm tra ràng buộc khóa ngoại (nếu cần)
    $checkJobStmt = $conn->prepare("SELECT id FROM viec_lam WHERE cong_ty_id = ? LIMIT 1");
    $checkJobStmt->bind_param("i", $companyId);
    $checkJobStmt->execute();
    $checkJobStmt->store_result();
    
    if ($checkJobStmt->num_rows > 0) {
        echo json_encode([
            'success' => false, 
            'message' => 'Không thể xóa công ty vì có việc làm đang liên kết. Hãy xóa các việc làm trước.'
        ]);
        exit();
    }
    $checkJobStmt->close();

    // 6. Bắt đầu transaction
    $conn->begin_transaction();

    // 7. Xóa các bản ghi liên quan (nếu cần)
    // $conn->query("DELETE FROM bang_lien_quan WHERE cong_ty_id = $companyId");

    // 8. Thực hiện xóa công ty
    $deleteStmt = $conn->prepare("DELETE FROM cong_ty WHERE id = ?");
    $deleteStmt->bind_param("i", $companyId);
    $deleteResult = $deleteStmt->execute();
    $deleteStmt->close();

    if ($deleteResult) {
        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => 'Xóa công ty thành công'
        ]);
    } else {
        $conn->rollback();
        echo json_encode([
            'success' => false,
            'message' => 'Lỗi khi xóa công ty'
        ]);
    }
} catch (Exception $e) {
    $conn->rollback();
    error_log("Lỗi khi xóa công ty: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Đã xảy ra lỗi hệ thống',
        'error' => $e->getMessage() // Chỉ trả về trong môi trường dev
    ]);
}

$conn->close();
?>
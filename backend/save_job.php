<?php
session_start();
require_once 'connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Vui lòng đăng nhập để lưu việc làm']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['action']) || $_POST['action'] !== 'save_job') {
    echo json_encode(['success' => false, 'message' => 'Yêu cầu không hợp lệ']);
    exit();
}

$job_id = intval($_POST['job_id']);
$user_id = $_SESSION['user_id'];

// Kết nối MySQLi
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Lỗi kết nối cơ sở dữ liệu']);
    exit();
}

try {
    // Kiểm tra tồn tại công việc
    $check_job = $conn->prepare("SELECT id FROM viec_lam WHERE id = ?");
    $check_job->bind_param("i", $job_id);
    $check_job->execute();
    $check_job->store_result();
    if ($check_job->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Công việc không tồn tại']);
        $check_job->close();
        $conn->close();
        exit();
    }
    $check_job->close();

    // Kiểm tra đã lưu chưa
    $check_saved = $conn->prepare("SELECT id FROM luu_viec_lam WHERE nguoi_dung_id = ? AND viec_lam_id = ?");
    $check_saved->bind_param("ii", $user_id, $job_id);
    $check_saved->execute();
    $check_saved->store_result();
    $is_saved = $check_saved->num_rows > 0;
    $check_saved->close();

    if ($is_saved) {
        // Bỏ lưu
        $delete = $conn->prepare("DELETE FROM luu_viec_lam WHERE nguoi_dung_id = ? AND viec_lam_id = ?");
        $delete->bind_param("ii", $user_id, $job_id);
        $delete->execute();
        $delete->close();

        echo json_encode(['success' => true, 'saved' => false, 'message' => 'Đã bỏ lưu việc làm']);
    } else {
        // Lưu mới
        $insert = $conn->prepare("INSERT INTO luu_viec_lam (nguoi_dung_id, viec_lam_id) VALUES (?, ?)");
        $insert->bind_param("ii", $user_id, $job_id);
        $insert->execute();
        $insert->close();

        echo json_encode(['success' => true, 'saved' => true, 'message' => 'Đã lưu việc làm thành công']);
    }
    $conn->close();

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Lỗi hệ thống: ' . $e->getMessage()]);
    exit();
}

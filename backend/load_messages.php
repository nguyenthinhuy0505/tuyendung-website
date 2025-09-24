<?php
require_once 'connect.php';

$sql = "SELECT m.message, u.ho_ten AS user_name
        FROM chat_messages m
        JOIN nguoi_dung u ON m.user_id = u.id
        ORDER BY m.created_at DESC
        LIMIT 50";

$result = $conn->query($sql);
$messages = [];

while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

header('Content-Type: application/json');
echo json_encode($messages);
$conn->close();
?>
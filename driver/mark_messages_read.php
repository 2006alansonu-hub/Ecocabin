<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    exit(json_encode(['success'=>false]));
}

$userId = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) {
    exit(json_encode(['success'=>false]));
}

// Mark all unread messages as read
$conn->query("UPDATE messages SET is_read = 1 WHERE receiver_id = $userId");

echo json_encode(['success'=>true]);
?>

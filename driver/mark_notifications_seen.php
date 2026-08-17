<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'driver') {
    http_response_code(403);
    exit('Forbidden');
}

$userId = $_SESSION['user_id'];

// DB connection
$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) {
    http_response_code(500);
    exit('Database connection failed');
}

// Mark all unseen bookings as seen
$stmt = $conn->prepare("
    UPDATE bookings 
    SET seen_by_driver = 1 
    WHERE ride_id IN (SELECT id FROM rides WHERE driver_id = ?) 
      AND seen_by_driver = 0
");
$stmt->bind_param("i", $userId);
$stmt->execute();

echo json_encode(['status' => 'success']);

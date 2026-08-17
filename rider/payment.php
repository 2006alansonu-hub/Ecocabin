<?php
session_start();

// ✅ Ensure rider only
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];

// ✅ Accept booking_id from GET or POST
$booking_id = intval($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
$payment_method = $_POST['payment_method'] ?? 'Cash';

if ($booking_id <= 0) {
    die("Invalid booking ID.");
}

// ✅ DB connection
$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// ✅ Fetch booking details
$stmt = $conn->prepare("
    SELECT b.id, b.status, b.paid, b.seats_booked, r.price
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    WHERE b.id=? AND b.rider_id=?
");
$stmt->bind_param("ii", $booking_id, $userId);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    die("Booking not found.");
}
if ((int)$booking['paid'] === 1) {
    die("Booking already paid.");
}

$total_amount = $booking['seats_booked'] * $booking['price'];

// ✅ Insert payment record
$stmt = $conn->prepare("
    INSERT INTO payments (user_id, booking_id, amount, payment_method, payment_date, status)
    VALUES (?, ?, ?, ?, NOW(), 'Completed')
");
$stmt->bind_param("iids", $userId, $booking_id, $total_amount, $payment_method);
if (!$stmt->execute()) {
    die("Payment failed: " . $conn->error);
}

// ✅ Update booking as paid
$stmt = $conn->prepare("UPDATE bookings SET paid=1, status='Booked' WHERE id=?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment Successful | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container text-center">
    <div class="card shadow-sm mt-5">
        <div class="card-body">
            <h2 class="text-success">Payment Successful ✅</h2>
            <p><strong>Booking ID:</strong> <?= htmlspecialchars($booking_id) ?></p>
            <p><strong>Amount Paid:</strong> ₹<?= number_format($total_amount, 2) ?></p>
            <p><strong>Payment Method:</strong> <?= htmlspecialchars($payment_method) ?></p>
            <p><strong>Status:</strong> Booked</p>
            <a href="my_bookings.php" class="btn btn-primary mt-3">Go to My Bookings</a>
        </div>
    </div>
</div>
</body>
</html>

<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$booking_id = intval($_GET['booking_id'] ?? 0);

if (!$booking_id) die("Invalid booking ID.");

// DB connection
$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Fetch booking not yet paid
$stmt = $conn->prepare("
    SELECT b.id AS booking_id, b.seats_booked, b.status, b.paid,
           r.price, r.source, r.destination, r.date, r.time
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    WHERE b.id=? AND b.rider_id=? AND b.paid=0
");
$stmt->bind_param("ii", $booking_id, $userId);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) die("Invalid or already paid booking.");

$total = $booking['seats_booked'] * $booking['price'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">
    <h2>Confirm Payment</h2>
    <div class="card shadow-sm mt-3">
        <div class="card-body">
            <p><strong>Booking ID:</strong> <?= $booking['booking_id'] ?></p>
            <p><strong>Ride:</strong> <?= htmlspecialchars($booking['source']) ?> → <?= htmlspecialchars($booking['destination']) ?></p>
            <p><strong>Date:</strong> <?= htmlspecialchars($booking['date']) ?> | <strong>Time:</strong> <?= htmlspecialchars($booking['time']) ?></p>
            <p><strong>Seats:</strong> <?= $booking['seats_booked'] ?></p>
            <p><strong>Total Amount:</strong> ₹<?= number_format($total, 2) ?></p>

            <form method="POST" action="payment_process.php">
                <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                <div class="mb-3">
                    <label class="form-label">Payment Method</label>
                    <select name="payment_method" class="form-select" required>
                        <option value="Cash">Cash</option>
                        <option value="UPI">UPI</option>
                        <option value="Card">Credit/Debit Card</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-success">Pay Now</button>
            </form>
            <a href="dashboard.php" class="btn btn-secondary mt-3">Cancel</a>
        </div>
    </div>
</div>
</body>
</html>

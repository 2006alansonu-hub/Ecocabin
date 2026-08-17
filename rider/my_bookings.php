<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) die("Connection failed: ".$conn->connect_error);

$stmt = $conn->prepare("
    SELECT b.id AS booking_id, b.status, b.seats_booked, r.source, r.destination, r.date, r.time, r.price
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    WHERE b.rider_id=?
    ORDER BY r.date DESC, r.time DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
$bookings = $result->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>My Bookings | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">
    <a href="dashboard.php" class="btn btn-secondary mb-3">⬅ Back to Dashboard</a>
    <h2>My Bookings</h2>
    <table class="table table-bordered mt-2">
        <thead class="table-primary">
            <tr>
                <th>Date</th><th>Time</th><th>From</th><th>To</th>
                <th>Seats</th><th>Total (₹)</th><th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
            <tr>
                <td><?= htmlspecialchars($b['date']) ?></td>
                <td><?= htmlspecialchars($b['time']) ?></td>
                <td><?= htmlspecialchars($b['source']) ?></td>
                <td><?= htmlspecialchars($b['destination']) ?></td>
                <td><?= $b['seats_booked'] ?></td>
                <td><?= number_format($b['seats_booked']*$b['price'],2) ?></td>
                <td><?= htmlspecialchars($b['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</body>
</html>

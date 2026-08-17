<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'driver') {
    header("Location: ../login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

$driver_id = $_SESSION['user_id'];

// Cancel booking and restore seats
if (isset($_GET['cancel']) && is_numeric($_GET['cancel'])) {
    $booking_id = (int)$_GET['cancel'];

    $conn->begin_transaction();

    try {
        // Get seats booked, ride_id, rider_id, price, and ride status
        $stmt = $conn->prepare("
            SELECT b.ride_id, b.seats_booked, b.rider_id, r.price, r.status AS ride_status
            FROM bookings b
            JOIN rides r ON b.ride_id = r.id
            WHERE b.id = ? AND b.status = 'Booked' AND r.driver_id = ?
        ");
        $stmt->bind_param("ii", $booking_id, $driver_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            throw new Exception("Booking not found, already cancelled, or ride cannot be modified.");
        }

        $booking = $result->fetch_assoc();

        if ($booking['ride_status'] !== 'Active') {
            throw new Exception("Cannot cancel booking for a ride that is " . $booking['ride_status'] . ".");
        }

        $ride_id = $booking['ride_id'];
        $seats_booked = $booking['seats_booked'];
        $rider_id = $booking['rider_id'];
        $refund_amount = $booking['seats_booked'] * $booking['price'];

        // Cancel booking
        $stmt = $conn->prepare("UPDATE bookings SET status = 'Cancelled' WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();

        // Add seats back
        $stmt = $conn->prepare("UPDATE rides SET seats_available = seats_available + ? WHERE id = ?");
        $stmt->bind_param("ii", $seats_booked, $ride_id);
        $stmt->execute();

        // 🔔 Insert notification for rider (driver is sender)
$msg = "❌ Your booking #$booking_id was cancelled. ₹$refund_amount has been refunded.";
$stmt = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, ride_id, message, sent_at, is_read) 
                        VALUES (?, ?, ?, ?, NOW(), 0)");
$stmt->bind_param("iiis", $driver_id, $rider_id, $ride_id, $msg);
$stmt->execute();

        $conn->commit();
        header("Location: ride_bookings.php?updated=1");
        exit();

    } catch (Exception $e) {
        $conn->rollback();
        echo "<div class='alert alert-danger'>Error cancelling booking: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// Fetch bookings for rides owned by this driver
$sql = "
    SELECT b.id AS booking_id, b.seats_booked, b.status, b.booked_at, b.seen_by_driver,
           r.source, r.destination, r.date, r.time, r.price,
           u.name AS rider_name, u.email, u.phone
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    JOIN users u ON b.rider_id = u.id
    WHERE r.driver_id = ? AND b.status = 'Booked'
    ORDER BY b.seen_by_driver ASC, r.date DESC, r.time DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$bookings = $stmt->get_result();

// Mark all displayed bookings as seen
$stmt_update = $conn->prepare("UPDATE bookings SET seen_by_driver = 1 WHERE ride_id IN (SELECT id FROM rides WHERE driver_id = ?) AND seen_by_driver = 0");
$stmt_update->bind_param("i", $driver_id);
$stmt_update->execute();

// Count new/unseen bookings for badge
$stmt_count = $conn->prepare("SELECT COUNT(*) AS new_count FROM bookings b JOIN rides r ON b.ride_id = r.id WHERE r.driver_id = ? AND b.seen_by_driver = 0 AND b.status = 'Booked'");
$stmt_count->bind_param("i", $driver_id);
$stmt_count->execute();
$result_count = $stmt_count->get_result()->fetch_assoc();
$new_bookings_count = $result_count['new_count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Ride Bookings | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #f4f6f9; }
    .table th { background-color: #0d6efd; color: white; }
    .new-booking { background-color: #fff3cd; } /* Highlight new bookings */
</style>
</head>
<body class="p-4">
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Ride Bookings
            <?php if($new_bookings_count > 0): ?>
                <span class="badge bg-warning text-dark"><?= $new_bookings_count ?> New</span>
            <?php endif; ?>
        </h2>
<div class="d-flex justify-content-between align-items-center mb-4">
        <?php if($new_bookings_count > 0): ?>
            <span class="badge bg-warning text-dark"><?= $new_bookings_count ?> New</span>
        <?php endif; ?>
    </h2>
    <a href="dashboard.php" class="btn btn-primary">⬅ Back to Dashboard</a>
</div>

    </div>

    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            ✅ Booking status updated.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($bookings->num_rows > 0): ?>
        <table class="table table-bordered bg-white shadow-sm align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Rider</th>
                    <th>Contact</th>
                    <th>Seats</th>
                    <th>Total (₹)</th>
                    <th>Status</th>
                    <th style="width: 150px;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $bookings->fetch_assoc()): ?>
                <tr class="<?= $row['seen_by_driver'] == 0 ? 'new-booking' : '' ?>">
                    <td><?= htmlspecialchars($row['date']) ?></td>
                    <td><?= htmlspecialchars($row['time']) ?></td>
                    <td><?= htmlspecialchars($row['source']) ?></td>
                    <td><?= htmlspecialchars($row['destination']) ?></td>
                    <td><?= htmlspecialchars($row['rider_name']) ?></td>
                    <td>
                        📧 <?= htmlspecialchars($row['email']) ?><br>
                        📱 <?= htmlspecialchars($row['phone']) ?>
                    </td>
                    <td><?= $row['seats_booked'] ?></td>
                    <td><?= number_format($row['price'] * $row['seats_booked'], 2) ?></td>
                    <td>
                        <?php if ($row['status'] === 'Booked'): ?>
                            <span class="badge bg-success">Booked</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Cancelled</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if ($row['status'] === 'Booked'): ?>
                            <a href="?cancel=<?= $row['booking_id'] ?>" 
                               class="btn btn-sm btn-danger"
                               onclick="return confirm('Cancel this booking?');">
                               Cancel
                            </a>
                        <?php else: ?>
                            <em>No actions</em>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="alert alert-info">No bookings found for your rides yet.</p>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

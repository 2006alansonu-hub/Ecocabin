<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$userId = (int)$_SESSION['user_id'];
$error = '';
$ride = null;

// Database connection
$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ride_id = intval($_POST['ride_id'] ?? 0);
    $seats   = intval($_POST['seats'] ?? 0);

    if ($ride_id <= 0 || $seats <= 0) {
        $error = "Invalid input.";
    } else {
        // ✅ Fetch ride details
        $stmt = $conn->prepare("SELECT id, source, destination, date, time, price, seats_available, driver_id
                                FROM rides 
                                WHERE id=? AND status='Active'");
        $stmt->bind_param("i", $ride_id);
        $stmt->execute();
        $ride = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$ride) {
            $error = "Ride not found or not active.";
        } elseif ($seats > $ride['seats_available']) {
            $error = "Not enough seats available.";
        } else {
            // ✅ Subscription check
            $subCheck = $conn->prepare("SELECT 1 FROM subscriptions 
                                        WHERE rider_id=? AND CURDATE() BETWEEN start_date AND end_date");
            $subCheck->bind_param("i", $userId);
            $subCheck->execute();
            $subscribed = $subCheck->get_result()->num_rows > 0;
            $subCheck->close();

            if (!$subscribed) {
                $countRes = $conn->prepare("SELECT COUNT(*) AS cnt FROM bookings 
                                            WHERE rider_id=? AND status='Booked'");
                $countRes->bind_param("i", $userId);
                $countRes->execute();
                $cnt = $countRes->get_result()->fetch_assoc()['cnt'] ?? 0;
                $countRes->close();

                if ($cnt >= 5) {
                    echo "<script>alert('Booking limit reached. Subscribe for unlimited rides.'); 
                          window.location='dashboard.php';</script>";
                    exit();
                }
            }

            // ✅ Double-check available seats before inserting
            $seatCheck = $conn->prepare("SELECT seats_available FROM rides WHERE id=? AND status='Active'");
            $seatCheck->bind_param("i", $ride_id);
            $seatCheck->execute();
            $rideSeats = $seatCheck->get_result()->fetch_assoc();
            $seatCheck->close();

            if (!$rideSeats || $rideSeats['seats_available'] < $seats) {
                echo "<script>alert('Not enough seats available.'); window.location='dashboard.php';</script>";
                exit();
            }

            // ✅ Insert booking
            $stmt = $conn->prepare("INSERT INTO bookings (ride_id, rider_id, seats_booked, status, paid) 
                                    VALUES (?, ?, ?, 'Booked', 0)");
            $stmt->bind_param("iii", $ride_id, $userId, $seats);
            $stmt->execute();
            $booking_id = $stmt->insert_id;
            $stmt->close();

            if (!$booking_id) {
                die("Booking failed.");
            }
// ✅ Send booking confirmation notification to rider
$bookingMsg = "✅ Your booking #$booking_id has been confirmed for the ride from {$ride['source']} to {$ride['destination']}.";

// Use driver as the sender instead of system
$driverId = (int)$ride['driver_id'];

$stmtNotif = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, ride_id, message) 
                             VALUES (?, ?, ?, ?)");
$stmtNotif->bind_param("iiis", $driverId, $userId, $ride_id, $bookingMsg);
$stmtNotif->execute();
$stmtNotif->close();


            // ✅ Update available seats
            $update = $conn->prepare("UPDATE rides SET seats_available = seats_available - ? WHERE id=?");
            $update->bind_param("ii", $seats, $ride_id);
            $update->execute();
            $update->close();

            // ✅ System message (only if system user exists)
      // ✅ Remaining booking limit notification (sent from driver to rider)
if (!$subscribed) {
    $remaining = 5 - ($cnt + 1);
    $msg = "ℹ️ You have $remaining bookings left out of 5.";

    $driverId = (int)$ride['driver_id'];

    $stmt2 = $conn->prepare("INSERT INTO messages (sender_id, receiver_id, ride_id, message) 
                             VALUES (?, ?, ?, ?)");
    $stmt2->bind_param("iiis", $driverId, $userId, $ride_id, $msg);
    $stmt2->execute();
    $stmt2->close();
}


            // ✅ Redirect to payment page with booking ID
            header("Location: payment.php?booking_id=" . $booking_id);
            exit();
        }
    }
} else {
    // GET request → Show ride details
    $ride_id = intval($_GET['ride_id'] ?? 0);
    if ($ride_id > 0) {
        $stmt = $conn->prepare("SELECT r.id, r.source, r.destination, r.date, r.time, r.price, r.seats_available, 
                                       u.name AS driver_name, u.email, u.phone
                                FROM rides r
                                JOIN users u ON r.driver_id = u.id
                                WHERE r.id=? AND r.status='Active'");
        $stmt->bind_param("i", $ride_id);
        $stmt->execute();
        $ride = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$ride) $error = "Ride not found or not active.";
    } else {
        $error = "Invalid ride selected.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Book Ride | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4">
<div class="container">
    <a href="matching_rides.php" class="btn btn-secondary mb-3">⬅ Back to Matching Rides</a>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($ride): ?>
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h4>Book Ride from <?= htmlspecialchars($ride['source']) ?> to <?= htmlspecialchars($ride['destination']) ?></h4>
        </div>
        <div class="card-body">
            <p><strong>Date:</strong> <?= htmlspecialchars($ride['date']) ?></p>
            <p><strong>Time:</strong> <?= htmlspecialchars($ride['time']) ?></p>
            <p><strong>Price per seat:</strong> ₹<?= number_format($ride['price'], 2) ?></p>
            <p><strong>Seats available:</strong> <?= $ride['seats_available'] ?></p>
            <p><strong>Driver:</strong> <?= htmlspecialchars($ride['driver_name']) ?></p>
            <p><strong>Contact:</strong> 📧 <?= htmlspecialchars($ride['email']) ?> | 📱 <?= htmlspecialchars($ride['phone']) ?></p>

            <form method="post">
                <input type="hidden" name="ride_id" value="<?= $ride['id'] ?>">
                <div class="mb-3">
                    <label for="seats" class="form-label">Number of Seats</label>
                    <input type="number" class="form-control" id="seats" name="seats" 
                           min="1" max="<?= $ride['seats_available'] ?>" value="1" required>
                </div>
                <button type="submit" class="btn btn-success">Confirm Booking</button>
            </form>
        </div>
    </div>
    <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

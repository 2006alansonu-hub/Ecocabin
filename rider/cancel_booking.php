<?php
// cancel_booking.php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}
$userId = $_SESSION['user_id'];

if (!isset($_GET['booking_id'])) {
    header("Location: my_bookings.php");
    exit();
}

$booking_id = intval($_GET['booking_id']);
if ($booking_id <= 0) {
    header("Location: my_bookings.php");
    exit();
}

$mysqli = new mysqli("localhost","root","","ecocabin_db");
if ($mysqli->connect_error) die("DB Conn Error: ".$mysqli->connect_error);

// Start transaction
$mysqli->begin_transaction();

try {
    // Fetch booking details and ensure it belongs to this rider
    $stmt = $mysqli->prepare("SELECT b.id, b.ride_id, b.rider_id, b.seats_booked, b.status, b.paid, r.driver_id
                              FROM bookings b
                              JOIN rides r ON b.ride_id = r.id
                              WHERE b.id = ? FOR UPDATE");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $booking = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$booking || intval($booking['rider_id']) !== intval($userId)) {
        throw new Exception("Booking not found or access denied.");
    }

    if ($booking['status'] === 'Cancelled') {
        throw new Exception("Booking is already cancelled.");
    }

    $ride_id = intval($booking['ride_id']);
    $seats_booked = intval($booking['seats_booked']);
    $was_paid = intval($booking['paid']) === 1;
    $driver_id = $booking['driver_id'];

    // 1) Update booking status
    $stmt = $mysqli->prepare("UPDATE bookings SET status='Cancelled' WHERE id = ?");
    $stmt->bind_param("i", $booking_id);
    $stmt->execute();
    $stmt->close();

    // 2) Restore seats in rides
    $stmt = $mysqli->prepare("UPDATE rides SET seats_available = seats_available + ? WHERE id = ?");
    $stmt->bind_param("ii", $seats_booked, $ride_id);
    $stmt->execute();
    $stmt->close();

    // 3) If paid, mark payment(s) as refunded (simple DB flag)
    if ($was_paid) {
        // Mark any payments for this booking as Refunded (adjust to your payments schema)
        $stmt = $mysqli->prepare("UPDATE payments SET status='Refunded' WHERE booking_id = ?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $stmt->close();
    }

    // 4) Insert system message(s)
    $system_sender = 0; // 0 = system
    $msg_rider = "Your booking #{$booking_id} has been cancelled. " . ($was_paid ? "Payment refunded." : "No payment found.");
    $stmt = $mysqli->prepare("INSERT INTO messages (sender_id, receiver_id, ride_id, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("iiis", $system_sender, $userId, $ride_id, $msg_rider);
    $stmt->execute();
    $stmt->close();

    // 5) Notify driver as well (optional)
    if ($driver_id) {
        $msg_driver = "Booking #{$booking_id} for your ride (ID: {$ride_id}) has been cancelled by the rider.";
        $stmt = $mysqli->prepare("INSERT INTO messages (sender_id, receiver_id, ride_id, message) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiis", $system_sender, $driver_id, $ride_id, $msg_driver);
        $stmt->execute();
        $stmt->close();
    }

    $mysqli->commit();

    $_SESSION['flash_success'] = "Booking cancelled and seats restored.";
    header("Location: my_bookings.php");
    exit();

} catch (Exception $e) {
    $mysqli->rollback();
    $_SESSION['flash_error'] = "Could not cancel booking: " . $e->getMessage();
    header("Location: my_bookings.php");
    exit();
}

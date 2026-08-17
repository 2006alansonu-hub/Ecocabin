<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$name = $_SESSION['username'] ?? 'Rider';

$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) die("Database connection failed: ".$conn->connect_error);

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['receiver_id'], $_POST['booking_id'], $_POST['message'])) {
    $msg_stmt = $conn->prepare("INSERT INTO chat_messages (booking_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
    $msg_stmt->bind_param("iiis", $_POST['booking_id'], $userId, $_POST['receiver_id'], $_POST['message']);
    $msg_stmt->execute();
    $msg_stmt->close();
}

// Fetch current bookings and associated drivers
$drivers = [];
$driver_stmt = $conn->prepare("
    SELECT u.id AS driver_id, 
           COALESCE(d.full_name, u.name) AS driver_name, 
           MAX(b.id) AS booking_id
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    JOIN users u ON r.driver_id = u.id
    LEFT JOIN drivers d ON r.driver_id = d.user_id
    WHERE b.rider_id = ? AND b.status='Booked'
    GROUP BY u.id, d.full_name, u.name
");

$driver_stmt->bind_param("i", $userId);
$driver_stmt->execute();
$res = $driver_stmt->get_result();
while($row = $res->fetch_assoc()) {
    $drivers[] = $row;
}
$driver_stmt->close();

// If a driver is selected, fetch messages for that booking
$selected_driver_id = $_GET['driver_id'] ?? null;
$selected_booking_id = $_GET['booking_id'] ?? null;
$messages = [];
if ($selected_driver_id && $selected_booking_id) {
    $msg_query = $conn->prepare("
        SELECT cm.*, u.name AS sender_name 
        FROM chat_messages cm
        JOIN users u ON cm.sender_id = u.id
        WHERE cm.booking_id = ? 
        ORDER BY cm.sent_at ASC
    ");
    $msg_query->bind_param("i", $selected_booking_id);
    $msg_query->execute();
    $msg_result = $msg_query->get_result();
    while($m = $msg_result->fetch_assoc()) {
        $messages[] = $m;
    }
    $msg_query->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rider Messages | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
body { background-color: #f4f6f8; font-family: 'Segoe UI', sans-serif; padding-top: 30px; }
.chat-box { max-height: 400px; overflow-y: auto; padding: 15px; border: 1px solid #ddd; border-radius: 10px; background: #fff; }
.message { margin-bottom: 10px; }
.message.sent { text-align: right; }
.message.sent .msg-content { display: inline-block; background: #0d6efd; color: #fff; padding: 8px 12px; border-radius: 12px; }
.message.received .msg-content { display: inline-block; background: #e9ecef; color: #000; padding: 8px 12px; border-radius: 12px; }
</style>
</head>
<body>
<div class="container">

    <!-- Back to Dashboard -->
    <a href="dashboard.php" class="btn btn-secondary mb-3">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>

    <h3 class="mb-4 text-center">Chat with Drivers</h3>

    <div class="row">
        <!-- Driver List -->
        <div class="col-md-3 mb-3">
            <h5>Drivers</h5>
            <ul class="list-group">
                <?php if(empty($drivers)): ?>
                    <li class="list-group-item">No drivers found for current bookings.</li>
                <?php else: ?>
                    <?php foreach($drivers as $d): ?>
                        <a href="?driver_id=<?= $d['driver_id'] ?>&booking_id=<?= $d['booking_id'] ?>" 
                           class="list-group-item list-group-item-action <?= ($d['driver_id'] == $selected_driver_id) ? 'active' : '' ?>">
                           <?= htmlspecialchars($d['driver_name']) ?>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Chat Section -->
        <div class="col-md-9">
            <?php if($selected_driver_id && $selected_booking_id): ?>
                <div class="chat-box mb-3" id="chatBox">
                    <?php if(empty($messages)): ?>
                        <p class="text-muted">No messages yet. Start the conversation!</p>
                    <?php else: ?>
                        <?php foreach($messages as $msg): ?>
                            <div class="message <?= ($msg['sender_id'] == $userId)?'sent':'received' ?>">
                                <div class="msg-content"><?= htmlspecialchars($msg['message']) ?></div>
                                <small class="text-muted d-block"><?= htmlspecialchars($msg['sender_name']) ?> - <?= $msg['sent_at'] ?></small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Send Message Form -->
                <form method="post">
                    <input type="hidden" name="receiver_id" value="<?= $selected_driver_id ?>">
                    <input type="hidden" name="booking_id" value="<?= $selected_booking_id ?>">
                    <div class="input-group">
                        <input type="text" name="message" class="form-control" placeholder="Type your message..." required>
                        <button class="btn btn-primary" type="submit"><i class="fas fa-paper-plane"></i> Send</button>
                    </div>
                </form>
            <?php else: ?>
                <p class="text-muted">Select a driver from the left to start chatting.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const chatBox = document.getElementById('chatBox');
if(chatBox) chatBox.scrollTop = chatBox.scrollHeight;
</script>
</body>
</html>

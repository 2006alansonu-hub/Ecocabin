<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'driver') {
    header("Location: ../login.php");
    exit();
}

$name = $_SESSION['username'] ?? 'Driver';
$userId = $_SESSION['user_id'];

// DB connection
$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}
// Fetch reviews for this driver
$review_stmt = $conn->prepare("
    SELECT r.review_id, r.rating, r.comment, r.date, u.name AS rider_name
    FROM reviews r
    JOIN users u ON r.from_user_id = u.id
    WHERE r.to_user_id = ?
    ORDER BY r.date DESC
");
$review_stmt->bind_param("i", $userId);
$review_stmt->execute();
$reviews_result = $review_stmt->get_result();
$reviews = [];
while ($row = $reviews_result->fetch_assoc()) {
    $reviews[] = $row;
}

$review_stmt->close();


// Check if driver profile exists
$profile_exists = false;
$profile_data = null;
$profile_check = $conn->query("SELECT * FROM drivers WHERE user_id = $userId LIMIT 1");
if ($profile_check && $profile_check->num_rows > 0) {
    $profile_exists = true;
    $profile_data = $profile_check->fetch_assoc();
}

// Count posted rides
// Count posted rides
$ride_count = 0;
$ride_result = $conn->query("SELECT COUNT(*) AS total FROM rides WHERE driver_id = $userId");
if ($ride_result) {
    $ride_count = $ride_result->fetch_assoc()['total'];
}

// Fetch new/unseen bookings
$notif_stmt = $conn->prepare("
    SELECT b.id AS booking_id, r.source, r.destination, r.date, u.name AS rider_name
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    JOIN users u ON b.rider_id = u.id
    WHERE r.driver_id = ? AND b.seen_by_driver = 0 AND b.status = 'Booked'
    ORDER BY b.booked_at DESC
");
$notif_stmt->bind_param("i", $userId);
$notif_stmt->execute();
$notifications = $notif_stmt->get_result();
$new_count = $notifications->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Driver Dashboard | EcoCabin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f4f6f8;
            font-family: 'Segoe UI', sans-serif;
        }
        .top-bar {
            background-color: white;
            padding: 15px 30px;
            border-bottom: 1px solid #ddd;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .dashboard-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            text-align: center;
            transition: 0.3s;
        }
        .dashboard-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 6px 16px rgba(0,0,0,0.08);
        }
        .dashboard-card i {
            font-size: 40px;
            color: #0d6efd;
            margin-bottom: 10px;
        }
        .profile-box {
            background: white;
            border-radius: 12px;
            padding: 20px 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
    </style>
</head>
<body>

<div class="top-bar d-flex justify-content-between align-items-center">
    <!-- Left: Welcome -->
    <h5>Welcome, <?= htmlspecialchars($name) ?> 👋</h5>

    <!-- Right: Notification and Logout -->
    <div class="d-flex align-items-center gap-2">
        <!-- Notification Bell -->
        <button class="btn btn-outline-primary position-relative" type="button" id="notifBell">
            <i class="fas fa-bell"></i>
            <?php if($new_count > 0): ?>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifCount">
                    <?= $new_count ?>
                </span>
            <?php endif; ?>
        </button>
<!-- Feedback Button -->
<button class="btn btn-outline-success btn-sm" type="button" id="feedbackBtn">
    <i class="fas fa-star"></i> Feedback
</button>
<!-- Message Button -->
    <a href="messages.php" class="btn btn-outline-info btn-sm">
        <i class="fas fa-envelope"></i> Messages
    </a>
        <!-- Logout Button -->
        <a href="../logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>
</div>
    <!-- Notification Modal -->
<div class="modal fade" id="notifModal" tabindex="-1" aria-labelledby="notifModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="notifModalLabel">New Ride Bookings</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php if($new_count == 0): ?>
            <p class="text-muted">No new bookings</p>
        <?php else: ?>
            <?php while($row = $notifications->fetch_assoc()): ?>
                <div class="border-bottom mb-2 pb-2">
                    <strong><?= htmlspecialchars($row['rider_name']) ?></strong> booked your ride on <strong><?= htmlspecialchars($row['date']) ?></strong> 
                    from <strong><?= htmlspecialchars($row['source']) ?></strong> to <strong><?= htmlspecialchars($row['destination']) ?></strong>.
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="markSeenBtn" data-bs-dismiss="modal">Mark as Read</button>
      </div>
    </div>
  </div>
</div>

</div>

 <!-- Feedback Modal -->
<div class="modal fade" id="feedbackModal" tabindex="-1" aria-labelledby="feedbackModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="feedbackModalLabel">Rider Feedback</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php if(empty($reviews)): ?>
            <p class="text-muted">No feedback received yet.</p>
        <?php else: ?>
            <table class="table table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Rider Name</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($reviews as $rev): ?>
                        <tr>
                            <td><?= htmlspecialchars($rev['rider_name']) ?></td>
                            <td>
                                <?php for($i=0; $i<$rev['rating']; $i++): ?>
                                    <span class="text-warning">&#9733;</span>
                                <?php endfor; ?>
                            </td>
                            <td><?= htmlspecialchars($rev['comment']) ?></td>
                            <td><?= htmlspecialchars($rev['date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>



<div class="container mt-4">

    <!-- Profile Overview -->
    <div class="profile-box mb-4">
        <h4 class="mb-3 text-primary">Your Profile</h4>
        <?php if ($profile_exists): ?>
            <p><strong>Name:</strong> <?= htmlspecialchars($profile_data['full_name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($profile_data['email']) ?></p>
            <p><strong>Phone:</strong> <?= htmlspecialchars($profile_data['phone']) ?></p>
            <p><strong>Vehicle:</strong> <?= htmlspecialchars($profile_data['vehicle_make'] . ' ' . $profile_data['vehicle_model']) ?> (<?= htmlspecialchars($profile_data['vehicle_number']) ?>)</p>
            <a href="profile.php" class="btn btn-warning btn-sm">Edit Profile</a>
        <?php else: ?>
            <p class="text-muted">You have not created your profile yet.</p>
            <a href="profile.php" class="btn btn-primary btn-sm">Create Profile</a>
        <?php endif; ?>
    </div>

    <!-- Quick Action Cards -->
    <div class="row g-4">
        <div class="col-md-4">
            <div class="dashboard-card">
                <i class="fas fa-plus-circle"></i>
                <h5>Post a Ride</h5>
                <p class="text-muted">Create a new ride for passengers to book.</p>
                <a href="post_ride.php" class="btn btn-primary btn-sm">Post Ride</a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <i class="fas fa-car"></i>
                <h5>My Rides</h5>
                <p class="text-muted">You have posted <strong><?= $ride_count ?></strong> rides so far.</p>
                <a href="my_rides.php" class="btn btn-primary btn-sm">Manage Rides</a>
            </div>
        </div>

        <div class="col-md-4">
            <div class="dashboard-card">
                <i class="fas fa-users"></i>
                <h5>Ride Bookings</h5>
                <p class="text-muted">View passengers who booked your rides.</p>
                <a href="ride_bookings.php" class="btn btn-primary btn-sm">View Bookings</a>
            </div>
        </div>
<!-- Top 3 Reviews Cards -->
<div class="container mt-4">
    <h4 class="mb-3 text-primary">Top 3 Feedbacks</h4>
    <div class="row g-4">
        <?php
        // Get top 3 reviews by rating (descending)
        $top_stmt = $conn->prepare("
            SELECT r.review_id, r.rating, r.comment, r.date, u.name AS rider_name
            FROM reviews r
            JOIN users u ON r.from_user_id = u.id
            WHERE r.to_user_id = ?
            ORDER BY r.rating DESC, r.date DESC
            LIMIT 3
        ");
        $top_stmt->bind_param("i", $userId);
        $top_stmt->execute();
        $top_result = $top_stmt->get_result();

        if($top_result->num_rows == 0):
        ?>
            <p class="text-muted">No feedback received yet.</p>
        <?php else: ?>
            <?php while($rev = $top_result->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="dashboard-card">
                        <h5><?= htmlspecialchars($rev['rider_name']) ?></h5>
                        <p>
                            <?php for($i=0; $i<$rev['rating']; $i++): ?>
                                <span class="text-warning">&#9733;</span>
                            <?php endfor; ?>
                        </p>
                        <p><?= htmlspecialchars($rev['comment']) ?></p>
                        <small class="text-muted"><?= htmlspecialchars($rev['date']) ?></small>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
        <?php $top_stmt->close(); ?>
    </div>
</div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
$(document).ready(function() {
    var notifModal = new bootstrap.Modal(document.getElementById('notifModal'));

    $('#notifBell').on('click', function() {
        notifModal.show();
    });

    $('#markSeenBtn').on('click', function() {
        $.get('mark_notifications_seen.php', function(response) {
            $('#notifCount').remove();
        });
    });
});
// Feedback Modal
var feedbackModal = new bootstrap.Modal(document.getElementById('feedbackModal'));
$('#feedbackBtn').on('click', function() {
    feedbackModal.show();
});

</script>

</body>
</html>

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

// Auto-mark past rides as completed
$conn->query("UPDATE rides SET status='Completed' WHERE date < CURDATE() AND status='Active'");

// Handle delete request
if (isset($_GET['delete'])) {
    $ride_id = (int) $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM rides WHERE id = ? AND driver_id = ?");
    $stmt->bind_param("ii", $ride_id, $driver_id);
    $stmt->execute();
    header("Location: my_rides.php?deleted=1");
    exit();
}

// Fetch rides posted by driver
$stmt = $conn->prepare("SELECT * FROM rides WHERE driver_id = ? ORDER BY date DESC, time DESC");
$stmt->bind_param("i", $driver_id);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>My Rides | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #f4f6f9; }
    .table th { background-color: #0d6efd; color: white; }
</style>
</head>
<body class="p-4">
<div class="container">

    <div class="d-flex justify-content-between align-items-center mb-4">
    <h2>My Rides</h2>
    <div class="d-flex gap-2">
        <a href="dashboard.php" class="btn btn-primary">⬅ Back to Dashboard</a>
        <a href="post_ride.php" class="btn btn-success">+ Post New Ride</a>
    </div>
</div>

    <!-- Alerts -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            ✅ Ride posted successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            ❌ Ride deleted successfully.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Rides Table -->
    <?php if ($result->num_rows > 0): ?>
        <table class="table table-bordered bg-white shadow-sm align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Time</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Seats</th>
                    <th>Price (₹)</th>
                    <th>Status</th>
                    <th style="width: 180px;">Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($row['date']) ?></td>
                    <td><?= htmlspecialchars($row['time']) ?></td>
                    <td><?= htmlspecialchars($row['source']) ?></td>
                    <td><?= htmlspecialchars($row['destination']) ?></td>
                    <td><?= htmlspecialchars($row['seats_available']) ?></td>
                    <td><?= htmlspecialchars($row['price']) ?></td>
                    <td>
                        <?php if ($row['status'] === 'Active'): ?>
                            <span class="badge bg-success">Active</span>
                        <?php elseif ($row['status'] === 'Completed'): ?>
                            <span class="badge bg-secondary">Completed</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Cancelled</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <a href="edit_ride.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <a href="my_rides.php?delete=<?= $row['id'] ?>" 
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Are you sure you want to delete this ride?');">
                           Delete
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p class="alert alert-info">You have not posted any rides yet.</p>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

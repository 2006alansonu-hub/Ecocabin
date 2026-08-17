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

// Validate ride ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: my_rides.php");
    exit();
}
$ride_id = (int) $_GET['id'];

// Fetch ride details
$stmt = $conn->prepare("SELECT * FROM rides WHERE id = ? AND driver_id = ?");
$stmt->bind_param("ii", $ride_id, $driver_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: my_rides.php");
    exit();
}
$ride = $result->fetch_assoc();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $source = trim($_POST['source']);
    $destination = trim($_POST['destination']);
    $date = $_POST['date'];
    $time = $_POST['time'];
    $seats_available = (int) $_POST['seats_available'];
    $price = (float) $_POST['price'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE rides SET source=?, destination=?, date=?, time=?, seats_available=?, price=?, status=? WHERE id=? AND driver_id=?");
    $stmt->bind_param("ssssidsii", $source, $destination, $date, $time, $seats_available, $price, $status, $ride_id, $driver_id);
    $stmt->execute();

    header("Location: my_rides.php?success=1");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Edit Ride | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
    body { background-color: #f4f6f9; }
    .card { border-radius: 10px; }
.back-btn {
    background-color: #0d6efd; /* Bootstrap primary blue */
    color: #fff;
    padding: 10px 18px;
    border-radius: 6px;
    text-decoration: none;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px; /* spacing for icon */
    transition: background 0.3s;
}
.back-btn:hover {
    background-color: #084298; /* darker blue on hover */
    color: #fff;
    text-decoration: none;
}

</style>
</head>
<body class="p-4">
<div class="container">
  <a href="dashboard.php" class="back-btn mb-4">⬅ Back to Dashboard</a>
    <div class="card shadow-sm p-4">
        <h2 class="mb-4">Edit Ride</h2>
        <form method="POST">

            <div class="mb-3">
                <label class="form-label">Pickup Location</label>
                <input type="text" name="source" class="form-control" value="<?= htmlspecialchars($ride['source']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Drop Location</label>
                <input type="text" name="destination" class="form-control" value="<?= htmlspecialchars($ride['destination']) ?>" required>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($ride['date']) ?>" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Time</label>
                    <input type="time" name="time" class="form-control" value="<?= htmlspecialchars($ride['time']) ?>" required>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label">Seats Available</label>
                    <input type="number" name="seats_available" min="1" class="form-control" value="<?= htmlspecialchars($ride['seats_available']) ?>" required>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Price (₹)</label>
                    <input type="number" step="0.01" name="price" class="form-control" value="<?= htmlspecialchars($ride['price']) ?>" required>
    
            </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select" required>
                        <option value="Active" <?= $ride['status'] === 'Active' ? 'selected' : '' ?>>Active</option>
                        <option value="Completed" <?= $ride['status'] === 'Completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="Cancelled" <?= $ride['status'] === 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <button type="submit" class="btn btn-success">Update Ride</button>
                <a href="my_rides.php" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>

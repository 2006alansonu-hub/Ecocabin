<?php
session_start();
include("../db_connect.php");

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
  <title>Available Rides | EcoCabin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
.sidebar {
      width: 220px;
      height: 100vh;
      position: fixed;
      top: 0;
      left: 0;
      background-color: #0d6efd;
      color: white;
      padding: 30px 15px;
    }
    .sidebar h4 { margin-bottom: 40px; font-weight: bold; }
    .sidebar a { color: white; text-decoration: none; display: block; margin-bottom: 20px; }
    .sidebar a:hover { background-color: #0b5ed7; padding-left: 10px; }
    .main-content { margin-left: 220px; padding: 30px; }
    .top-bar {
      background-color: white;
      padding: 15px 30px;
      border-bottom: 1px solid #ddd;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
  </style>
</head>
<body>

<?php include("sidebar.php"); ?>

<div class="main-content">
  <?php include("topbar.php"); ?>

  <div class="mt-4">
    <h3 class="mb-4">🚗 Available Rides</h3>

    <?php
    $today = date("Y-m-d");
    $sql = "SELECT r.*, u.name AS driver_name 
            FROM rides r 
            JOIN users u ON r.driver_id = u.id 
            WHERE date >= ? 
            ORDER BY date ASC, time ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0): ?>
      <table class="table table-bordered bg-white">
        <thead class="table-primary">
          <tr>
            <th>Date</th>
            <th>Time</th>
            <th>From</th>
            <th>To</th>
            <th>Seats</th>
            <th>Cost</th>
            <th>Driver</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($row = $result->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($row['date']) ?></td>
            <td><?= htmlspecialchars($row['time']) ?></td>
            <td><?= htmlspecialchars($row['origin']) ?></td>
            <td><?= htmlspecialchars($row['destination']) ?></td>
            <td><?= htmlspecialchars($row['seats']) ?></td>
            <td>₹<?= htmlspecialchars($row['cost']) ?></td>
            <td><?= htmlspecialchars($row['driver_name']) ?></td>
            <td>
              <a href="book_ride.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-success">Book</a>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    <?php else: ?>
      <p class="alert alert-info">No rides available at the moment.</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>

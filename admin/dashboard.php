<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'admin') {
    header("Location: ../login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) die("Database connection failed: ".$conn->connect_error);

// 1. Fetch Drivers
$drivers = $conn->query("SELECT * FROM drivers ORDER BY user_id DESC")->fetch_all(MYSQLI_ASSOC);

// 2. Fetch Riders
$riders = $conn->query("SELECT * FROM riders ORDER BY user_id DESC")->fetch_all(MYSQLI_ASSOC);

// 3. Fetch Rides
$rides = $conn->query("
    SELECT r.id AS ride_id, r.source, r.destination, r.date, r.time, r.seats_available, r.price,
           d.full_name AS driver_name
    FROM rides r
    JOIN drivers d ON r.driver_id = d.user_id
    ORDER BY r.date DESC, r.time DESC
")->fetch_all(MYSQLI_ASSOC);

// 4. Fetch Bookings
$bookings = $conn->query("
    SELECT b.id AS booking_id, r.source, r.destination, r.date, r.time,
           b.seats_booked, b.status, b.paid,
           ri.full_name AS rider_name, d.full_name AS driver_name
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    JOIN riders ri ON b.rider_id = ri.user_id
    JOIN drivers d ON r.driver_id = d.user_id
    ORDER BY r.date DESC, r.time DESC
")->fetch_all(MYSQLI_ASSOC);

// 5. Fetch Reviews
$reviews = $conn->query("
    SELECT r.review_id, r.rating, r.comment, r.date,
           COALESCE(d1.full_name, ri1.full_name) AS from_user,
           COALESCE(d2.full_name, ri2.full_name) AS to_user
    FROM reviews r
    LEFT JOIN drivers d1 ON r.from_user_id = d1.user_id
    LEFT JOIN riders ri1 ON r.from_user_id = ri1.user_id
    LEFT JOIN drivers d2 ON r.to_user_id = d2.user_id
    LEFT JOIN riders ri2 ON r.to_user_id = ri2.user_id
    ORDER BY r.date DESC
")->fetch_all(MYSQLI_ASSOC);

// 6. Fetch Subscriptions
$subscriptions = $conn->query("
    SELECT s.sub_id, s.rider_id, ri.full_name AS rider_name, s.start_date, s.end_date, s.route
    FROM subscriptions s
    JOIN riders ri ON s.rider_id = ri.user_id
    ORDER BY s.start_date DESC
")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard | EcoCabin</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
<style>
body { 
    font-family: 'Segoe UI', sans-serif; 
    background: #f0f2f5; 
}

.navbar { 
    background: #00796b; 
    box-shadow: 0 4px 6px rgba(0,0,0,0.1); 
}

.navbar-brand { 
    color: #fff !important; 
    font-weight: 700; 
    font-size: 1.4rem;
}

.nav-link { 
    font-weight: 500; 
    transition: 0.3s; 
}

.nav-link:hover { 
    color: #ffe082 !important; 
}

.container { 
    margin-top: 30px; 
}

h2.mb-4 { 
    color: #004d40; 
    font-weight: 700; 
}

.nav-tabs .nav-link { 
    color: #004d40; 
    font-weight: 600; 
}

.nav-tabs .nav-link.active { 
    color: #fff; 
    background-color: #00796b; 
    border-color: #00796b; 
    border-radius: 0.5rem 0.5rem 0 0;
}

.card { 
    margin-bottom: 20px; 
    border-radius: 12px; 
    box-shadow: 0 4px 12px rgba(0,0,0,0.05); 
    background: #fff; 
    transition: 0.3s;
}

.card:hover { 
    box-shadow: 0 8px 20px rgba(0,0,0,0.1); 
}

.table th { 
    background: #00796b; 
    color: #fff; 
}

.table td, .table th { 
    vertical-align: middle; 
    font-size: 0.95rem;
}

.section-title { 
    color: #00796b; 
    font-weight: 700; 
    font-size: 1.2rem; 
    margin-bottom: 15px; 
}

.badge-status { 
    padding: 0.35em 0.65em; 
    border-radius: 0.5rem; 
    font-weight: 600; 
    font-size: 0.85rem; 
}

.badge-booked { background-color: #ffb300; color: #fff; }
.badge-cancelled { background-color: #e53935; color: #fff; }
.badge-completed { background-color: #43a047; color: #fff; }

.table-hover tbody tr:hover { 
    background-color: #e0f2f1; 
}

.text-muted { 
    font-size: 0.85rem; 
}
</style>
</style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">EcoCabin Admin</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link text-white" href="../logout.php">Logout</a></li>
      </ul>
    </div>
  </div>
</nav>

<div class="container my-4">

<h2 class="mb-4">Admin Dashboard</h2>

<!-- Tabs -->
<ul class="nav nav-tabs mb-4" id="adminTab" role="tablist">
  <li class="nav-item" role="presentation">
    <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users" type="button">Users</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="rides-tab" data-bs-toggle="tab" data-bs-target="#rides" type="button">Rides</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="bookings-tab" data-bs-toggle="tab" data-bs-target="#bookings" type="button">Bookings</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews" type="button">Reviews</button>
  </li>
  <li class="nav-item" role="presentation">
    <button class="nav-link" id="subs-tab" data-bs-toggle="tab" data-bs-target="#subscriptions" type="button">Subscriptions</button>
  </li>
</ul>

<div class="tab-content">

<!-- Users Tab -->
<div class="tab-pane fade show active" id="users">
  <div class="row">
    <div class="col-md-6">
      <div class="card p-3">
        <h5 class="section-title">Drivers</h5>
        <?php if(count($drivers)>0): ?>
        <table class="table table-bordered">
          <thead>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th></tr>
          </thead>
          <tbody>
            <?php foreach($drivers as $d): ?>
            <tr>
              <td><?= $d['user_id'] ?></td>
              <td><?= htmlspecialchars($d['full_name']) ?></td>
              <td><?= htmlspecialchars($d['email']) ?></td>
              <td><?= htmlspecialchars($d['phone']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>No drivers<?php endif; ?>
      </div>
    </div>

    <div class="col-md-6">
      <div class="card p-3">
        <h5 class="section-title">Riders</h5>
        <?php if(count($riders)>0): ?>
        <table class="table table-bordered">
          <thead>
            <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th></tr>
          </thead>
          <tbody>
            <?php foreach($riders as $r): ?>
            <tr>
              <td><?= $r['user_id'] ?></td>
              <td><?= htmlspecialchars($r['full_name']) ?></td>
              <td><?= htmlspecialchars($r['email']) ?></td>
              <td><?= htmlspecialchars($r['phone']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php else: ?>No riders<?php endif; ?>
      </div>
    </div>
  </div>
</div>

<!-- Rides Tab -->
<div class="tab-pane fade" id="rides">
  <div class="card p-3">
    <h5 class="section-title">Rides</h5>
    <?php if(count($rides)>0): ?>
    <table class="table table-bordered">
      <thead><tr><th>ID</th><th>Driver</th><th>From</th><th>To</th><th>Date</th><th>Time</th><th>Seats</th><th>Price</th></tr></thead>
      <tbody>
        <?php foreach($rides as $r): ?>
        <tr>
          <td><?= $r['ride_id'] ?></td>
          <td><?= htmlspecialchars($r['driver_name']) ?></td>
          <td><?= htmlspecialchars($r['source']) ?></td>
          <td><?= htmlspecialchars($r['destination']) ?></td>
          <td><?= $r['date'] ?></td>
          <td><?= $r['time'] ?></td>
          <td><?= $r['seats_available'] ?></td>
          <td>₹<?= number_format($r['price'],2) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>No rides<?php endif; ?>
  </div>
</div>

<!-- Bookings Tab -->
<div class="tab-pane fade" id="bookings">
  <div class="card p-3">
    <h5 class="section-title">Bookings</h5>
    <?php if(count($bookings)>0): ?>
    <table class="table table-bordered">
      <thead>
        <tr><th>ID</th><th>Rider</th><th>Driver</th><th>From</th><th>To</th><th>Date</th><th>Time</th><th>Seats</th><th>Status</th><th>Paid</th></tr>
      </thead>
      <tbody>
        <?php foreach($bookings as $b): ?>
        <tr>
          <td><?= $b['booking_id'] ?></td>
          <td><?= htmlspecialchars($b['rider_name']) ?></td>
          <td><?= htmlspecialchars($b['driver_name']) ?></td>
          <td><?= htmlspecialchars($b['source']) ?></td>
          <td><?= htmlspecialchars($b['destination']) ?></td>
          <td><?= $b['date'] ?></td>
          <td><?= $b['time'] ?></td>
          <td><?= $b['seats_booked'] ?></td>
          <td><?= htmlspecialchars($b['status']) ?></td>
          <td><?= $b['paid']?'Yes':'No' ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>No bookings<?php endif; ?>
  </div>
</div>

<!-- Reviews Tab -->
<div class="tab-pane fade" id="reviews">
  <div class="card p-3">
    <h5 class="section-title">Reviews</h5>
    <?php if(count($reviews)>0): ?>
    <table class="table table-bordered">
      <thead><tr><th>From</th><th>To</th><th>Rating</th><th>Comment</th><th>Date</th></tr></thead>
      <tbody>
        <?php foreach($reviews as $r): ?>
        <tr>
          <td><?= htmlspecialchars($r['from_user']) ?></td>
          <td><?= htmlspecialchars($r['to_user']) ?></td>
          <td><?= $r['rating'] ?>/5</td>
          <td><?= nl2br(htmlspecialchars($r['comment'])) ?></td>
          <td><?= $r['date'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>No reviews<?php endif; ?>
  </div>
</div>

<!-- Subscriptions Tab -->
<div class="tab-pane fade" id="subscriptions">
  <div class="card p-3">
    <h5 class="section-title">Subscriptions</h5>
    <?php if(count($subscriptions)>0): ?>
    <table class="table table-bordered">
      <thead><tr><th>ID</th><th>Rider</th><th>Route</th><th>Start</th><th>End</th></tr></thead>
      <tbody>
        <?php foreach($subscriptions as $s): ?>
        <tr>
          <td><?= $s['sub_id'] ?></td>
          <td><?= htmlspecialchars($s['rider_name']) ?></td>
          <td><?= htmlspecialchars($s['route']) ?></td>
          <td><?= $s['start_date'] ?></td>
          <td><?= $s['end_date'] ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php else: ?>No subscriptions<?php endif; ?>
  </div>
</div>

</div> <!-- end tab-content -->

</div> <!-- end container -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

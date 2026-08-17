<?php
session_start();

// Database connection
$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) die("Database connection failed: " . $conn->connect_error);

// Fetch available rides
$rides = [];
$rideResult = $conn->query("
    SELECT 
        r.id AS ride_id, r.source, r.destination, r.date, r.time, r.seats_available, r.price,
        COALESCE(d.full_name, u.name) AS driver_name,
        d.vehicle_make, d.vehicle_model, d.vehicle_number
    FROM rides r
    LEFT JOIN drivers d ON r.driver_id = d.user_id
    LEFT JOIN users u ON r.driver_id = u.id
    WHERE r.date >= CURDATE()
    ORDER BY r.date ASC, r.time ASC
");
if ($rideResult) {
    while ($row = $rideResult->fetch_assoc()) {
        $rides[] = $row;
    }
}
// Fetch latest 5 reviews
$reviews = [];
$reviewResult = $conn->query("
    SELECT d.full_name AS driver_name, r.rating, r.comment, r.date
    FROM reviews r
    JOIN drivers d ON r.to_user_id = d.user_id
    ORDER BY r.date DESC
    LIMIT 5
");
if ($reviewResult) {
    while ($row = $reviewResult->fetch_assoc()) {
        $reviews[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>EcoCabin | Guest Access</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<style>
body { font-family: 'Inter', sans-serif; background: #f0f4f8; }
.hero { background: linear-gradient(to right, #a5d6a7, #66bb6a); padding: 50px 20px; text-align:center; color:#fff; border-radius:12px; margin-bottom:30px;}
.hero h1 { font-size: 2.5rem; margin-bottom: 15px; }
.hero p { font-size: 1.2rem; }
.section-title { color: #2e7d32; margin-bottom: 20px; font-weight: 600; }
.card { transition: transform 0.2s, box-shadow 0.2s; }
.card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
.badge-price { background: #f4b400; color: #fff; }
.badge-seats { background: #388e3c; color:#fff; }
.star { color: #ffb400; }
.restrict-msg { color: #d32f2f; font-weight:500; margin-bottom:15px; }
.search-bar { margin-bottom:30px; }
.search-bar input, .search-bar button { height:45px; }
.btn-home-top {
  position: fixed; top: 20px; left: 20px; z-index:1000;
  border-radius:30px; padding:10px 20px; font-weight:600; color:#fff;
  background: linear-gradient(90deg, #00796b, #43a047); border:none; box-shadow:0 5px 15px rgba(0,0,0,0.2);
  transition: all 0.3s; text-decoration:none;
}
.btn-home-top:hover { background: linear-gradient(90deg, #004d40, #2e7d32); transform: scale(1.05); color:#fff; }
</style>
</head>
<body>
<a href="../index.php" class="btn btn-home-top"><i class="fas fa-home"></i> Home</a>
<div class="container">

<div class="hero">
    <h1>Welcome to EcoCabin</h1>
    <p>Explore rides across Kerala and check out our top-rated drivers. Register or login to book your ride.</p>
    <a href="../register.php" class="btn btn-warning btn-lg me-2">Register</a>
    <a href="../login.php" class="btn btn-light btn-lg">Login</a>
</div>

<p class="restrict-msg">Browsing as Guest: Booking or offering rides is disabled.</p>

<div class="search-bar row g-2 mb-4">
    <div class="col-md-4"><input type="text" id="searchSource" class="form-control" placeholder="Search Source"></div>
    <div class="col-md-4"><input type="text" id="searchDestination" class="form-control" placeholder="Search Destination"></div>
    <div class="col-md-3"><input type="date" id="searchDate" class="form-control"></div>
    <div class="col-md-1"><button class="btn btn-success w-100" onclick="filterRides()">Search</button></div>
</div>

<h4 class="section-title">Available Rides</h4>
<div class="row" id="ridesContainer">
<?php if(count($rides) > 0): ?>
    <?php foreach($rides as $ride): ?>
    <div class="col-md-6 ride-card" 
         data-source="<?= strtolower(htmlspecialchars($ride['source'])) ?>"
         data-destination="<?= strtolower(htmlspecialchars($ride['destination'])) ?>"
         data-date="<?= $ride['date'] ?>">
        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($ride['source']) ?> → <?= htmlspecialchars($ride['destination']) ?></h5>
                <p>
                    <span class="badge badge-seats">Seats: <?= $ride['seats_available'] ?></span>
                    <span class="badge badge-price">₹<?= number_format($ride['price'],2) ?></span>
                </p>
                <p><i class="fa fa-user"></i> Driver: <?= htmlspecialchars($ride['driver_name']) ?></p>
                <p><strong>Date:</strong> <?= $ride['date'] ?> | <strong>Time:</strong> <?= $ride['time'] ?></p>
                <a href="#" class="btn btn-secondary disabled">Book Ride (Login Required)</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <p>No rides available currently.</p>
<?php endif; ?>
</div>

<h4 class="section-title mt-5">Recent Driver Reviews</h4>
<?php if(count($reviews) > 0): ?>
<div class="list-group">
<?php foreach($reviews as $rev): ?>
    <div class="list-group-item mb-2 shadow-sm">
        <h6><?= htmlspecialchars($rev['driver_name']) ?> 
        <?php for($i=0;$i<$rev['rating'];$i++): ?><i class="fa fa-star star"></i><?php endfor; ?></h6>
        <p><?= nl2br(htmlspecialchars($rev['comment'])) ?></p>
        <small class="text-muted">Date: <?= $rev['date'] ?></small>
    </div>
<?php endforeach; ?>
</div>
<?php else: ?>
<p>No reviews available yet.</p>
<?php endif; ?>

</div>

<script>
function filterRides() {
    let source = document.getElementById('searchSource').value.toLowerCase();
    let destination = document.getElementById('searchDestination').value.toLowerCase();
    let date = document.getElementById('searchDate').value;

    document.querySelectorAll('.ride-card').forEach(card => {
        let cardSource = card.getAttribute('data-source');
        let cardDestination = card.getAttribute('data-destination');
        let cardDate = card.getAttribute('data-date');
        let match = true;

        if(source && !cardSource.includes(source)) match = false;
        if(destination && !cardDestination.includes(destination)) match = false;
        if(date && cardDate !== date) match = false;

        card.style.display = match ? 'block' : 'none';
    });
}
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$name = $_SESSION['username'] ?? 'Rider';
$userId = $_SESSION['user_id'];

$conn = new mysqli("localhost", "root", "", "ecocabin_db");
if ($conn->connect_error) die("Database connection failed: ".$conn->connect_error);

// ✅ Mark all messages as read if requested
if (isset($_GET['mark_read']) && $_GET['mark_read'] == 1) {
    $update = $conn->prepare("UPDATE messages SET is_read = 1 WHERE receiver_id = ?");
    $update->bind_param("i", $userId);
    $update->execute();
    exit("ok"); // return simple response to AJAX
}

$maxBookings = 5; // limit for unsubscribed riders
$bookingCount = 0;
$bookingRes = $conn->query("
    SELECT COUNT(*) AS cnt
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    WHERE b.rider_id = $userId
      AND b.status IN ('Pending','Booked')
      AND MONTH(r.date) = MONTH(CURDATE())
      AND YEAR(r.date) = YEAR(CURDATE())
");



if($bookingRes) $bookingCount = $bookingRes->fetch_assoc()['cnt'];

// Check if rider has an active subscription for the current date
$subscription_active = false;
$subRes = $conn->query("SELECT * FROM subscriptions 
                        WHERE rider_id = $userId 
                          AND CURDATE() BETWEEN start_date AND end_date 
                        LIMIT 1");
if ($subRes && $subRes->num_rows > 0) $subscription_active = true;
$remainingBookings = $subscription_active ? null : max(0, $maxBookings - $bookingCount);


// Check profile
$profile_exists = false;
$profile_data = null;
$profile_check = $conn->query("SELECT * FROM riders WHERE user_id = $userId LIMIT 1");
if ($profile_check && $profile_check->num_rows > 0) {
    $profile_exists = true;
    $profile_data = $profile_check->fetch_assoc();
}

// Pending bookings
$pendingBookings = [];
$stmt = $conn->prepare("
    SELECT b.id AS booking_id, r.source, r.destination, r.date, r.time, 
           b.seats_booked, r.price
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    WHERE b.rider_id = ? AND b.status='Pending'
    ORDER BY r.date DESC, r.time DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $pendingBookings[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Rider Dashboard | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<style>
/* General Body */
body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #e0f7fa, #ffffff);
    margin: 0;
    color: #333;
}

/* Top Bar */
.top-bar {
    background: #00796b;
    color: #fff;
    padding: 15px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
    border-bottom-left-radius: 15px;
    border-bottom-right-radius: 15px;
}
.welcome-text {
    font-size: 1.4rem;
    font-weight: 600;
}

/* Notification Bell */
#notifBell {
    background: #004d40;
    border: none;
    color: #fff;
    font-size: 1.1rem;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    position: relative;
}
#notifBell:hover { background: #00695c; }
#notifCount {
    font-size: 0.75rem;
    padding: 4px 7px;
}

/* Container & Cards */
.container {
    padding: 50px 20px;
    max-width: 1200px;
    margin: auto;
}
.profile-box, .subscription-box, .form-box, .pending-box {
    background: #fff;
    border-radius: 15px;
    padding: 25px 30px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.07);
    margin-bottom: 30px;
    transition: transform 0.3s, box-shadow 0.3s;
}
.profile-box:hover, .subscription-box:hover, .form-box:hover, .pending-box:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 35px rgba(0,0,0,0.1);
}

/* Headings */
.profile-box h4, .subscription-box h4, .form-box h4 {
    font-weight: 600;
    color: #00796b;
}

/* Buttons */
.btn-primary {
    background: #00796b;
    border: none;
    padding: 10px 25px;
    font-weight: 500;
    border-radius: 50px;
    transition: background 0.3s, transform 0.2s;
}
.btn-primary:hover {
    background: #004d40;
    transform: scale(1.05);
}
.btn-warning, .btn-success {
    border-radius: 50px;
    font-weight: 500;
}

/* Tables */
table {
    border-collapse: separate;
    border-spacing: 0 10px;
}
table th, table td {
    vertical-align: middle !important;
    text-align: center;
    padding: 12px 10px;
}
.table-danger {
    background: #ffebee !important;
    border-radius: 10px;
}
.table-warning {
    background: #fff3e0 !important;
}

/* Map */
#routeMap {
    height: 450px;
    border-radius: 15px;
    margin-top: 25px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
}

/* Suggestions Box */
.suggestions {
    position: absolute;
    width: 100%;
    background: #fff;
    border: 1px solid #ccc;
    border-radius: 0 0 12px 12px;
    max-height: 200px;
    overflow-y: auto;
    z-index: 1000;
}
.suggestions a {
    padding: 10px 15px;
    display: block;
    text-decoration: none;
    color: #00796b;
    font-weight: 500;
    cursor: pointer;
}
.suggestions a:hover {
    background: #b2dfdb;
}

/* Next Button */
#nextBtn {
    display: none;
    margin-top: 20px;
    background: #00796b;
    color: #fff;
    font-weight: 600;
    padding: 15px 40px;
    border-radius: 50px;
    transition: transform 0.2s, background 0.3s;
}
#nextBtn:hover {
    background: #004d40;
    transform: scale(1.05);
}

/* Modal Customization */
.modal-content {
    border-radius: 20px;
    padding: 20px;
}
.modal-header {
    border-bottom: none;
}
.modal-title {
    font-weight: 600;
    color: #00796b;
}
.btn-close {
    filter: invert(0.5);
}
.top-bar .btn {
    border-radius: 30px;
    font-weight: 500;
    color: #fff !important;   /* force white text */
    padding: 8px 18px;
}
.top-bar .btn-success { background-color: #43a047; border: none; }
.top-bar .btn-danger { background-color: #e53935; border: none; }
.top-bar .btn:hover { opacity: 0.9; transform: scale(1.05); }
.top-bar .btn-info {
    background-color: #0288d1;
    border: none;
}
.top-bar .btn-info:hover {
    opacity: 0.9;
    transform: scale(1.05);
}

</style>


</head>
<body>

<?php
// Fetch unread messages for rider
$notif_stmt = $conn->prepare("
    SELECT message_id, message, sent_at
    FROM messages 
    WHERE receiver_id = ? AND is_read = 0
    ORDER BY sent_at DESC
");
$notif_stmt->bind_param("i", $userId);
$notif_stmt->execute();
$notifications = $notif_stmt->get_result();
$new_count = $notifications->num_rows;
?>
<div class="top-bar d-flex justify-content-between align-items-center">
  <span class="welcome-text">Welcome, <?= htmlspecialchars($_SESSION['username'] ?? 'Rider') ?> 👋</span>
<div class="position-fixed bottom-0 end-0 p-3" style="z-index:1050;" id="toastContainer" hidden></div>

<!-- Bell Icon -->
<div class="d-flex align-items-center gap-2">
  <button class="btn btn-outline-primary position-relative" type="button" id="notifBell">
    <i class="fas fa-bell"></i>
    <?php if($new_count > 0): ?>
        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="notifCount">
            <?= $new_count ?>
        </span>
    <?php endif; ?>
  </button>

  <!-- Bookings Button -->
 <a href="my_bookings.php" class="btn btn-success text-white">
    <i class="fas fa-car-side"></i> My Bookings
</a>
<!-- Review Button -->
<a href="reviews.php" class="btn btn-info text-white">
    <i class="fas fa-star"></i> Provide Review
</a>
<!-- Messages Button -->
  <a href="messages.php" class="btn btn-info text-white">
    <i class="fas fa-envelope"></i> Messages
  </a>
<a href="../logout.php" class="btn btn-danger text-white">
    <i class="fas fa-sign-out-alt"></i> Logout
</a>

</div>

</div>

<div class="container">

<!-- Profile -->
<div class="profile-box">
    <h4 class="mb-3 text-primary">Your Profile</h4>
    <?php if ($profile_exists): ?>
        <p><strong>Name:</strong> <?= htmlspecialchars($profile_data['full_name']) ?></p>
        <p><strong>Email:</strong> <?= htmlspecialchars($profile_data['email']) ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($profile_data['phone']) ?></p>
        <p><strong>Address:</strong> <?= nl2br(htmlspecialchars($profile_data['address'])) ?></p>
        <p><strong>Bio:</strong> <?= nl2br(htmlspecialchars($profile_data['bio'])) ?></p>
        <a href="profile.php" class="btn btn-warning">Edit Profile</a>
    <?php else: ?>
        <p class="text-muted">You have not created your profile yet.</p>
        <a href="profile.php" class="btn btn-primary">Create Profile</a>
    <?php endif; ?>
</div>

<!-- Subscription -->
<?php if ($subscription_active): ?>
<div class="subscription-box text-center text-success">
    <h5>Your EcoCabin Monthly Subscription is Active ✅</h5>
    <p>You can book unlimited rides for this month.</p>
</div>
<?php else: ?>
<div class="subscription-box text-center text-warning">
    <h5>You are not subscribed to EcoCabin Monthly Plan.</h5>
    <p>Subscribe now to enjoy unlimited ride bookings.</p>
    <button class="btn btn-success mt-2" data-bs-toggle="modal" data-bs-target="#subscribeModal">Subscribe Now</button>
</div>

<!-- Subscription Modal -->
<div class="modal fade" id="subscribeModal" tabindex="-1" aria-labelledby="subscribeModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="subscribeModalLabel">EcoCabin Monthly Subscription</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <p>Enjoy unlimited ride bookings this month for just <strong>₹299</strong>.</p>
        <form action="subscribe.php" method="post">
          <input type="hidden" name="rider_id" value="<?= $userId ?>">
          <button type="submit" class="btn btn-success w-100">Confirm & Subscribe</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php endif; ?>

<!-- Book Ride -->
<div class="form-box">
    <h4 class="mb-4 text-primary text-center">Book Your Ride</h4>
    <div class="row g-3 align-items-end">
      <div class="col-md-3 position-relative">
        <label for="pickupInput" class="form-label">Pickup</label>
        <input type="text" id="pickupInput" class="form-control" placeholder="e.g., Idukki Dam">
        <div id="pickupSuggestions" class="suggestions"></div>
      </div>
      <div class="col-md-3 position-relative">
        <label for="dropInput" class="form-label">Drop</label>
        <input type="text" id="dropInput" class="form-control" placeholder="e.g., Kottayam">
        <div id="dropSuggestions" class="suggestions"></div>
      </div>
      <div class="col-md-3">
        <label for="rideDate" class="form-label">Date</label>
        <input type="date" name="date" id="rideDate" class="form-control" required min="<?= date('Y-m-d') ?>">
      </div>
      <div class="col-md-2">
        <label for="passengers" class="form-label">Passengers</label>
        <select id="passengers" class="form-select">
          <option value="">Select</option>
          <?php for ($i=1;$i<=4;$i++): ?>
            <option value="<?= $i ?>"><?= $i ?> Passenger<?= $i>1?'s':'' ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-md-1 text-end">
        <button id="searchBtn" class="btn btn-primary w-100">Search</button>
      </div>
    </div>
</div>

<div id="routeMap"></div>
<div class="text-center">
    <a id="nextBtn" href="#" class="btn btn-success btn-lg">Next</a>
</div>

<!-- Pending Payments -->
<?php if(count($pendingBookings)>0): ?>
<div class="profile-box">
    <h4 class="mb-3 text-info">Pending Payments</h4>
    <table class="table table-bordered">
        <thead class="table-warning">
        <tr>
            <th>Date</th><th>Time</th><th>From</th><th>To</th>
            <th>Seats</th><th>Total (₹)</th><th>Action</th>
        </tr>
        </thead>
        <tbody>
        <?php $today=date('Y-m-d'); foreach($pendingBookings as $b):
            $overdue = ($b['date'] < $today);
        ?>
        <tr class="<?= $overdue?'table-danger':'' ?>">
            <td><?= htmlspecialchars($b['date']) ?></td>
            <td><?= htmlspecialchars($b['time']) ?></td>
            <td><?= htmlspecialchars($b['source']) ?></td>
            <td><?= htmlspecialchars($b['destination']) ?></td>
            <td><?= $b['seats_booked'] ?></td>
            <td><?= number_format($b['price']*$b['seats_booked'],2) ?></td>
            <td>
                <a href="payment.php?booking_id=<?= $b['booking_id'] ?>" class="btn btn-sm <?= $overdue?'btn-danger':'btn-success' ?>">
                    <?= $overdue?'Pay Now ⚠ Overdue':'Pay Now' ?>
                </a>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

</div>

<!-- Notification Modal -->
<div class="modal fade" id="notifModal" tabindex="-1" aria-labelledby="notifModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="notifModalLabel">Unread Messages</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
       <?php
$hasNotifs = false;

// Show booking limit notification first if exists
if(isset($bookingLimitMsg)){
    $hasNotifs = true;
    echo "<div class='border-bottom mb-2 pb-2'>"
       . htmlspecialchars($bookingLimitMsg['message'])
       . "<br><small class='text-muted'>".$bookingLimitMsg['sent_at']."</small></div>";
}

// Then show unread DB messages
if($new_count > 0){
    $hasNotifs = true;
    while($row = $notifications->fetch_assoc()){
        echo "<div class='border-bottom mb-2 pb-2'>"
           . "📩 ".htmlspecialchars($row['message'])
           . "<br><small class='text-muted'>".htmlspecialchars($row['sent_at'])."</small></div>";
    }
}

if(!$hasNotifs){
    echo "<p class='text-muted'>No new messages</p>";
}
?>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-primary" id="markSeenBtn" data-bs-dismiss="modal">Mark as Read</button>
      </div>
    </div>
  </div>
</div>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
let routeMap, carMarker, routeLine, animIndex = 0;
let pickupCoords = null;
let dropCoords = null;

const GEOAPIFY_KEY = "9e6e062d441846da9a461d30c9bd874f";

// Debounce utility to limit API calls
function debounce(func, wait = 300) {
    let timeout;
    return function(...args) {
        clearTimeout(timeout);
        timeout = setTimeout(() => func.apply(this, args), wait);
    }
}

// Geoapify autocomplete with clickable suggestions
function setupGeoapifyAutocomplete(inputId, suggestionsId, setCoords) {
    const input = document.getElementById(inputId);
    const suggDiv = document.getElementById(suggestionsId);
    let timeout = null;

    input.addEventListener('input', () => {
        clearTimeout(timeout);
        const query = input.value.trim();
        suggDiv.innerHTML = '';
        if (query.length < 3) return;

        timeout = setTimeout(async () => {
            try {
                const url = `https://api.geoapify.com/v1/geocode/autocomplete?text=${encodeURIComponent(query)}&limit=5&apiKey=${GEOAPIFY_KEY}`;
                const res = await fetch(url);
                const data = await res.json();
                if (!data.features || data.features.length === 0) return;

                data.features.forEach(f => {
                    const a = document.createElement('a');
                    a.textContent = f.properties.formatted;
                    a.href = "#";
                    a.addEventListener('click', e => {
                        e.preventDefault();
                        input.value = f.properties.formatted;
                        setCoords([f.geometry.coordinates[1], f.geometry.coordinates[0]]);
                        suggDiv.innerHTML = '';
                    });
                    suggDiv.appendChild(a);
                });
            } catch (err) {
                console.error("Geoapify fetch error:", err);
            }
        }, 300);
    });

    // Hide suggestions if clicked outside
    document.addEventListener('click', (e) => {
        if (!suggDiv.contains(e.target) && e.target !== input) {
            suggDiv.innerHTML = '';
        }
    });
}

// Initialize pickup & drop autocomplete
setupGeoapifyAutocomplete('pickupInput', 'pickupSuggestions', coords => pickupCoords = coords);
setupGeoapifyAutocomplete('dropInput', 'dropSuggestions', coords => dropCoords = coords);

// Draw route on map and enable Next button
function drawRoute(pickup, drop, date, passengers) {
    const mapDiv = document.getElementById('routeMap');
    mapDiv.style.display = 'block';

    if (!routeMap) {
        routeMap = L.map('routeMap').setView(pickupCoords, 10);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(routeMap);
    } else {
        routeMap.setView(pickupCoords, 10);
        routeMap.eachLayer(l => { if (l instanceof L.Polyline || l instanceof L.Marker) routeMap.removeLayer(l); });
    }

    fetch(`https://router.project-osrm.org/route/v1/driving/${pickupCoords[1]},${pickupCoords[0]};${dropCoords[1]},${dropCoords[0]}?overview=full&geometries=geojson`)
        .then(res => res.json())
        .then(data => {
            if (!data.routes || !data.routes[0]) return alert('Route not found.');
            const coords = data.routes[0].geometry.coordinates.map(c => [c[1], c[0]]);
            routeLine = L.polyline(coords, { color: 'blue', weight: 5 }).addTo(routeMap);
            L.marker(coords[0]).addTo(routeMap).bindPopup("Pickup").openPopup();
            L.marker(coords[coords.length - 1]).addTo(routeMap).bindPopup("Drop");
            routeMap.fitBounds(routeLine.getBounds());

            carMarker = L.marker(coords[0], {
                icon: L.icon({ iconUrl: 'car.png', iconSize: [50, 50], iconAnchor: [25, 25] })
            }).addTo(routeMap);

            animIndex = 0; animateCar(coords);

            const nextBtn = document.getElementById('nextBtn');
            nextBtn.href = `matching_rides.php?pickup=${encodeURIComponent(pickup)}&drop=${encodeURIComponent(drop)}&date=${encodeURIComponent(date)}&passengers=${encodeURIComponent(passengers)}`;
            nextBtn.style.display = 'inline-block';
        })
        .catch(err => alert('Error fetching route: ' + err));
}

// Animate car along route
function animateCar(path) {
    if (animIndex >= path.length) return;
    carMarker.setLatLng(path[animIndex]);
    animIndex++;
    requestAnimationFrame(() => animateCar(path));
}

// Search button click
document.getElementById('searchBtn').addEventListener('click', () => {
    const pickup = document.getElementById('pickupInput').value.trim();
    const drop = document.getElementById('dropInput').value.trim();
    const date = document.getElementById('rideDate').value;
    const passengers = document.getElementById('passengers').value;

    if (!pickup) return alert("Please enter a pickup location.");
    if (!drop) return alert("Please enter a drop location.");
    if (!date) return alert("Please select a ride date.");
    if (!passengers) return alert("Please select number of passengers.");
    if (!pickupCoords) return alert("Pickup location not found.");
    if (!dropCoords) return alert("Drop location not found.");

    drawRoute(pickup, drop, date, passengers);
});
$(document).ready(function() {
    var notifModal = new bootstrap.Modal(document.getElementById('notifModal'));

    // Open modal on bell click
    $('#notifBell').on('click', function() {
        notifModal.show();
    });
$('#markSeenBtn').on('click', function() {
    $.get('dashboard.php?mark_read=1', function() {
        $('#notifCount').remove(); // fully remove the badge
        $('#notifModal .modal-body').html('<p class="text-muted">No new messages</p>');
    });
});
});
</script>
</body>
</html>

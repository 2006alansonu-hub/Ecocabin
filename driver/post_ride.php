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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $source = $conn->real_escape_string($_POST['pickup']);
    $destination = $conn->real_escape_string($_POST['drop']);
    $date = $conn->real_escape_string($_POST['date']);
    $time = $conn->real_escape_string($_POST['time']);
    $seats = (int) $_POST['seats'];
    $price = (float) $_POST['price'];

    $stmt = $conn->prepare("INSERT INTO rides (driver_id, source, destination, date, time, seats_available, price, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Active')");
    $stmt->bind_param("issssid", $driver_id, $source, $destination, $date, $time, $seats, $price);

    if ($stmt->execute()) {
        header("Location: my_rides.php?success=1");
        exit();
    } else {
        $error = "Failed to post ride. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Post a Ride | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
<style>
body { background-color: #f4f6f8; }
.container-box {
    background: #ffffff;
    border-radius: 10px;
    padding: 25px 30px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.05);
}
.suggestions {
    position: absolute;
    width: 100%;
    background: #fff;
    border: 1px solid #ccc;
    border-top: none;
    z-index: 1000;
    max-height: 200px;
    overflow-y: auto;
}
.suggestions a {
    padding: 10px;
    display: block;
    text-decoration: none;
    color: #333;
    cursor: pointer;
}
.suggestions a:hover { background-color: #f0f0f0; }
#routeMap {
    height: 450px;
    border-radius: 12px;
    margin-top: 30px;
    display: none;
}
</style>
</head>
<body class="p-4">

<div class="container">
    <div class="mb-4 d-flex justify-content-between align-items-center">
    <h2 class="text-primary">🚗 Post a New Ride</h2>
    <div class="d-flex gap-2">
        <a href="dashboard.php" class="btn btn-primary">⬅ Back to Dashboard</a>
        <a href="my_rides.php" class="btn btn-success">My Rides</a>
    </div>
</div>


    <div class="container-box">
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" id="rideForm">
            <div class="row g-3">
                <div class="col-md-6 position-relative">
                    <label class="form-label">Pickup Location</label>
                    <input type="text" name="pickup" id="pickupInput" class="form-control" placeholder="e.g., Idukki Dam" required>
                    <div id="pickupSuggestions" class="suggestions"></div>
                </div>
                <div class="col-md-6 position-relative">
                    <label class="form-label">Drop Location</label>
                    <input type="text" name="drop" id="dropInput" class="form-control" placeholder="e.g., Kottayam" required>
                    <div id="dropSuggestions" class="suggestions"></div>
                </div>
<div class="col-md-4">
    <label class="form-label">Date</label>
    <input type="date" name="date" id="rideDate" class="form-control" required min="<?= date('Y-m-d') ?>">
</div>
<div class="col-md-4">
    <label class="form-label">Time</label>
    <input type="time" name="time" id="rideTime" class="form-control" required>
</div>
                <div class="col-md-2">
                    <label class="form-label">Seats</label>
                    <input type="number" name="seats" class="form-control" min="1" max="10" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Price (₹)</label>
                    <input type="number" name="price" class="form-control" min="0" step="0.01" required>
                </div>
            </div>

            <button type="button" id="previewBtn" class="btn btn-info mt-3">Preview Route</button>
            <button type="submit" class="btn btn-success mt-3">Post Ride</button>
        </form>

        <div id="routeMap"></div>
    </div>
</div>

<script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
<script>
let pickupCoords = null;
let dropCoords = null;
let routeMap = null;
let carMarker = null;
let routeLine = null;
let animIndex = 0;

const GEOAPIFY_KEY = "9e6e062d441846da9a461d30c9bd874f"; // <-- Replace with your Geoapify key

// Autocomplete function using Geoapify
function setupGeoapifyAutocomplete(inputId, suggestionsId, setCoords) {
    const input = document.getElementById(inputId);
    const suggDiv = document.getElementById(suggestionsId);

    let timeout = null;

    input.addEventListener('input', () => {
        clearTimeout(timeout);
        const query = input.value.trim();
        suggDiv.innerHTML = '';
        if (query.length < 3) return; // wait for at least 3 characters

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

    // hide suggestions if user clicks outside
    document.addEventListener('click', (e) => {
        if (!suggDiv.contains(e.target) && e.target !== input) {
            suggDiv.innerHTML = '';
        }
    });
}

// Setup Geoapify for pickup and drop inputs
setupGeoapifyAutocomplete('pickupInput', 'pickupSuggestions', coords => pickupCoords = coords);
setupGeoapifyAutocomplete('dropInput', 'dropSuggestions', coords => dropCoords = coords);

// Draw route using OSRM
function drawRoute() {
    if (!pickupCoords || !dropCoords) {
        alert("Please select both pickup and drop locations.");
        return;
    }

    const mapDiv = document.getElementById('routeMap');
    mapDiv.style.display = 'block';

    if (!routeMap) {
        routeMap = L.map('routeMap').setView(pickupCoords, 10);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(routeMap);
    } else {
        routeMap.setView(pickupCoords, 10);
        routeMap.eachLayer(layer => {
            if (layer instanceof L.Polyline || layer instanceof L.Marker) routeMap.removeLayer(layer);
        });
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
                icon: L.icon({
                    iconUrl: '../rider/car.png', // your car icon path
                    iconSize: [50, 50],
                    iconAnchor: [25, 25]
                })
            }).addTo(routeMap);

            animIndex = 0;
            animateCar(coords);
        });
}

function animateCar(path) {
    if (animIndex >= path.length) return;
    carMarker.setLatLng(path[animIndex]);
    animIndex++;
    requestAnimationFrame(() => animateCar(path));
}

document.getElementById('previewBtn').addEventListener('click', drawRoute);
const dateInput = document.getElementById('rideDate');
const timeInput = document.getElementById('rideTime');

function updateTimeMin() {
    const selectedDate = new Date(dateInput.value);
    const today = new Date();

    // If the selected date is today, restrict the time
    if (selectedDate.toDateString() === today.toDateString()) {
        let hours = today.getHours();
        let minutes = today.getMinutes();
        
        // format as HH:MM
        let hh = hours.toString().padStart(2, '0');
        let mm = minutes.toString().padStart(2, '0');
        timeInput.min = hh + ':' + mm;
    } else {
        timeInput.min = "00:00"; // no restriction for future dates
    }
}

// Run on page load and when date changes
updateTimeMin();
dateInput.addEventListener('change', updateTimeMin);
</script>

</body>
</html>

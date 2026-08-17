<?php
session_start();
include("config.php");

// Get search parameters from GET request
$source = trim($_GET['pickup'] ?? '');
$destination = trim($_GET['drop'] ?? '');
$ride_date = $_GET['date'] ?? '';
$passenger_count = $_GET['passengers'] ?? '';

// Check for missing inputs
if (empty($source) || empty($destination) || empty($ride_date) || empty($passenger_count)) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Search Error - EcoCabin</title>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
    <div class="container mt-5">
        <div class="alert alert-danger text-center shadow-sm">
            <h4 class="alert-heading">Incomplete Search!</h4>
            <p>Please fill in all the required fields to search for a ride:</p>
            <ul class="list-unstyled">
                <?php if (empty($source)) echo "<li>• Pickup location is missing</li>"; ?>
                <?php if (empty($destination)) echo "<li>• Drop location is missing</li>"; ?>
                <?php if (empty($ride_date)) echo "<li>• Ride date is missing</li>"; ?>
                <?php if (empty($passenger_count)) echo "<li>• Passenger count is missing</li>"; ?>
            </ul>
            <hr>
            <a href="dashboard.php" class="btn btn-primary">Go Back to Dashboard</a>
        </div>
    </div>
    </body>
    </html>
    <?php
    exit();
}

// Function to split text into keywords
function getKeywords($text) {
    $text = strtolower(trim($text));
    $words = preg_split('/\s+/', $text);
    return array_filter($words, fn($w) => !empty($w));
}

$sourceKeywords = getKeywords($source);
$destinationKeywords = getKeywords($destination);

// Build dynamic WHERE clause for flexible matching
$whereParts = [];
$params = [];
$types = "";

// Source keywords
if (!empty($sourceKeywords)) {
    $subParts = [];
    foreach ($sourceKeywords as $kw) {
        $subParts[] = "LOWER(source) LIKE ?";
        $params[] = "%$kw%";
        $types .= "s";
    }
    $whereParts[] = "(" . implode(" AND ", $subParts) . ")";
}

// Destination keywords
if (!empty($destinationKeywords)) {
    $subParts = [];
    foreach ($destinationKeywords as $kw) {
        $subParts[] = "LOWER(destination) LIKE ?";
        $params[] = "%$kw%";
        $types .= "s";
    }
    $whereParts[] = "(" . implode(" AND ", $subParts) . ")";
}


// Date and seats
$whereParts[] = "date = ?";
$params[] = $ride_date;
$types .= "s";

$whereParts[] = "seats_available >= ?";
$params[] = $passenger_count;
$types .= "i";

// Final SQL
$sql = "SELECT * FROM rides WHERE " . implode(" AND ", $whereParts) . " ORDER BY date ASC, time ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Matching Rides - EcoCabin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f2f4f8; }
        .card { border-left: 5px solid #198754; }
        .btn-success { background-color: #198754; border: none; }
        .btn-success:hover { background-color: #146c43; }
    </style>
</head>
<body>

<div class="container mt-5">
    <h2 class="mb-4 text-center">
        Available Rides from <strong><?= htmlspecialchars($source) ?></strong>
        to <strong><?= htmlspecialchars($destination) ?></strong>
        on <strong><?= htmlspecialchars($ride_date) ?></strong>
    </h2>

    <?php if ($result->num_rows > 0): ?>
        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="card mb-3 shadow-sm">
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($row['source']) ?> → <?= htmlspecialchars($row['destination']) ?></h5>
                    <p class="card-text mb-1"><strong>Date:</strong> <?= htmlspecialchars($row['date']) ?></p>
                    <p class="card-text mb-1"><strong>Time:</strong> <?= htmlspecialchars($row['time']) ?></p>
                    <p class="card-text mb-1"><strong>Seats Available:</strong> <?= htmlspecialchars($row['seats_available']) ?></p>
                    <p class="card-text mb-1"><strong>Price:</strong> ₹<?= htmlspecialchars($row['price']) ?></p>
                    <p class="card-text"><strong>Status:</strong> <?= htmlspecialchars($row['status']) ?></p>
                    <a href="book_ride.php?ride_id=<?= $row['id'] ?>" class="btn btn-success mt-2">Book Now</a>
                </div>
            </div>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="alert alert-warning text-center shadow-sm">No matching rides found for your search.</div>
    <?php endif; ?>

    <div class="text-center mt-4">
        <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
    </div>
</div>

</body>
</html>

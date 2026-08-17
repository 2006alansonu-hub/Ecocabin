<?php
session_start();
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$userId = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Rider';

$conn = new mysqli("localhost","root","","ecocabin_db");
if ($conn->connect_error) die("DB connection failed: ".$conn->connect_error);

// Handle review submission
$feedback = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_review') {
    $booking_id = intval($_POST['booking_id'] ?? 0);
    $to_user_id  = intval($_POST['to_user_id'] ?? 0);
    $rating = intval($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    // Basic validation
    if ($booking_id <= 0 || $to_user_id <= 0) {
        $feedback = ['type'=>'danger','msg'=>'Invalid booking or driver.'];
    } elseif ($rating < 1 || $rating > 5) {
        $feedback = ['type'=>'danger','msg'=>'Rating must be between 1 and 5.'];
    } else {
        // Optionally: prevent duplicate reviews for same booking/driver by checking existing record.
        // Since reviews table has no booking_id, we'll just insert.
        $stmt = $conn->prepare("INSERT ignore INTO reviews (from_user_id, to_user_id, rating, comment, date) VALUES (?,?,?,?,?)");
        $today = date('Y-m-d');
        if ($stmt) {
            $stmt->bind_param("iiiss", $userId, $to_user_id, $rating, $comment, $today);
            if ($stmt->execute()) {
                $feedback = ['type'=>'success','msg'=>'Review submitted. Thank you!'];
            } else {
                $feedback = ['type'=>'danger','msg'=>'Failed to save review: '.$stmt->error];
            }
            $stmt->close();
        } else {
            $feedback = ['type'=>'danger','msg'=>'DB error: '.$conn->error];
        }
    }
}

// Fetch eligible bookings for review
// Criteria: bookings by this rider, booking status Booked, and ride either Completed OR ride date in past (<= today)
$sql = "
    SELECT 
      b.id AS booking_id, b.booked_at,
      r.id AS ride_id, r.driver_id, r.source, r.destination, r.date, r.time,
      u.name AS driver_name
    FROM bookings b
    JOIN rides r ON b.ride_id = r.id
    JOIN users u ON r.driver_id = u.id
    WHERE b.rider_id = ? 
      AND b.status = 'Booked'
      AND (r.status = 'Completed' OR r.date <= CURDATE())
    ORDER BY r.date DESC, r.time DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $userId);
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Provide Review | EcoCabin</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
/* Small custom styles */
.container { max-width: 1000px; margin-top: 30px; }
.review-btn { min-width: 120px; }
.star { font-size: 1.25rem; color: #ffc107; margin-right: 3px; }
</style>
</head>
<body>
<div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Provide Review</h3>
        <div>
            <a href="dashboard.php" class="btn btn-secondary">⬅ Back to Dashboard</a>
        </div>
    </div>

    <?php if ($feedback): ?>
        <div class="alert alert-<?= htmlspecialchars($feedback['type']) ?>">
            <?= htmlspecialchars($feedback['msg']) ?>
        </div>
    <?php endif; ?>

    <?php if (count($rows) === 0): ?>
        <div class="alert alert-info">No completed/past rides found to review.</div>
    <?php else: ?>
        <div class="card mb-3">
            <div class="card-body">
             
            </div>
        </div>

        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Ride Date</th>
                    <th>Time</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Driver</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['date']) ?></td>
                    <td><?= htmlspecialchars($r['time']) ?></td>
                    <td><?= htmlspecialchars($r['source']) ?></td>
                    <td><?= htmlspecialchars($r['destination']) ?></td>
                    <td><?= htmlspecialchars($r['driver_name']) ?></td>
                    <td>
                        <button class="btn btn-info btn-sm review-btn"
                                data-booking-id="<?= intval($r['booking_id']) ?>"
                                data-driver-id="<?= intval($r['driver_id']) ?>"
                                data-driver-name="<?= htmlspecialchars($r['driver_name'], ENT_QUOTES) ?>">
                            <i class="fas fa-star"></i> Give Review
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<!-- Review Modal -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" id="reviewForm" class="modal-content">
      <input type="hidden" name="action" value="submit_review">
      <input type="hidden" name="booking_id" id="modalBookingId" value="">
      <input type="hidden" name="to_user_id" id="modalDriverId" value="">
      <div class="modal-header">
        <h5 class="modal-title" id="reviewModalLabel">Write a review</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
          <p>Driver: <strong id="modalDriverName"></strong></p>

          <div class="mb-3">
            <label class="form-label">Rating</label>
            <div id="ratingStars">
              <!-- radio buttons for rating 1-5 -->
              <?php for ($i=5;$i>=1;$i--): ?>
                <div class="form-check form-check-inline">
                  <input class="form-check-input rating-input" type="radio" name="rating" id="rating<?= $i ?>" value="<?= $i ?>">
                  <label class="form-check-label" for="rating<?= $i ?>">
                    <?php for ($s=0;$s<$i;$s++): ?><span class="star">&#9733;</span><?php endfor; ?>
                    <small><?= $i ?></small>
                  </label>
                </div>
              <?php endfor; ?>
            </div>
          </div>

          <div class="mb-3">
            <label for="comment" class="form-label">Comment (optional)</label>
            <textarea name="comment" id="comment" class="form-control" rows="4" placeholder="Share your experience..."></textarea>
          </div>

      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Submit Review</button>
      </div>
    </form>
  </div>
</div>

<!-- dependencies -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- fontawesome for icons (optional) -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<script>
$(function(){
    var reviewModal = new bootstrap.Modal(document.getElementById('reviewModal'));

    // Open modal and populate hidden fields
    $('.review-btn').on('click', function(){
        var bookingId = $(this).data('booking-id');
        var driverId  = $(this).data('driver-id');
        var driverName = $(this).data('driver-name');

        $('#modalBookingId').val(bookingId);
        $('#modalDriverId').val(driverId);
        $('#modalDriverName').text(driverName);

        // Reset form
        $('#comment').val('');
        $('.rating-input').prop('checked', false);

        reviewModal.show();
    });

    // Client-side validation before submit
    $('#reviewForm').on('submit', function(e){
        var rating = $('input[name="rating"]:checked').val();
        if (!rating) {
            e.preventDefault();
            alert('Please choose a rating (1-5).');
            return false;
        }
        // allow form to submit normally (POST)
    });
});
</script>
</body>
</html>

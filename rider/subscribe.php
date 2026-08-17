<?php
session_start();
require_once "config.php";

if (!isset($_SESSION['user_id']) || strtolower($_SESSION['role']) !== 'rider') {
    header("Location: ../login.php");
    exit();
}

$rider_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['plan']) && !isset($_POST['confirm_payment'])) {
        // Step 1: Show fake payment screen
        $plan = $_POST['plan'];
        $price = $plan === 'monthly' ? 299 : ($plan === 'quarterly' ? 799 : 0);
        ?>
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <title>Fake Payment | EcoCabin</title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        </head>
        <body class="bg-light">
        <div class="container mt-5">
            <div class="card p-4 shadow-sm">
                <h4 class="text-success mb-3">Confirm Your Payment</h4>
                <p><strong>Plan:</strong> <?= ucfirst($plan) ?> Subscription</p>
                <p><strong>Amount:</strong> ₹<?= $price ?> INR</p>
                <form method="POST">
                    <input type="hidden" name="plan" value="<?= $plan ?>">
                    <input type="hidden" name="confirm_payment" value="yes">
                    <button type="submit" class="btn btn-success">Proceed to Payment ✅</button>
                </form>
            </div>
        </div>
        </body>
        </html>
        <?php
        exit();
    } elseif (isset($_POST['plan']) && isset($_POST['confirm_payment'])) {
        // Step 2: Store in DB and mark as active
        $plan = $_POST['plan'];
        $duration = $plan === 'monthly' ? 30 : ($plan === 'quarterly' ? 90 : 0);
        $start_date = date("Y-m-d");
        $end_date = date("Y-m-d", strtotime("+$duration days"));
        $route = "Unlimited";

        $stmt = $conn->prepare("INSERT INTO subscriptions (rider_id, driver_id, route, start_date, end_date) VALUES (?, NULL, ?, ?, ?)");
        $stmt->bind_param("isss", $rider_id, $route, $start_date, $end_date);
        $stmt->execute();

        $_SESSION['subscription_active'] = true;

        echo "<script>alert('Payment successful! Subscription activated.'); window.location.href = 'dashboard.php';</script>";
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Select Plan | EcoCabin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="card p-4 shadow-sm">
        <h4 class="mb-3">Choose a Subscription Plan</h4>
        <form method="POST">
            <div class="mb-3">
                <select name="plan" class="form-select" required>
                    <option value="">Select a plan</option>
                    <option value="monthly">Monthly - ₹299</option>
                    <option value="quarterly">Quarterly - ₹799</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Subscribe</button>
        </form>
    </div>
</div>
</body>
</html>

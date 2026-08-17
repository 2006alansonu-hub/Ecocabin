<?php
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $email = $_POST['email'];

  // Database check (use your actual DB connection here)
  $conn = new mysqli("localhost", "root", "", "ecocabin_db");

  if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
  }

  $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $stmt->store_result();

  if ($stmt->num_rows > 0) {
    // Simulate sending email (you can add PHPMailer or similar here)
    echo "<script>alert('Password reset link sent to $email'); window.location='login.php';</script>";
  } else {
    echo "<script>alert('Email not found'); window.location='forgot_password.php';</script>";
  }

  $stmt->close();
  $conn->close();
} else {
  header("Location: forgot_password.php");
  exit();
}

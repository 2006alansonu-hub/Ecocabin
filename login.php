<?php
session_start();
include 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // 1. Hardcoded admin login
    if ($email === "admin@ecocabin.com" && $password === "admin123") {
        $_SESSION['user_id'] = 0; // Static ID for admin
        $_SESSION['username'] = "Admin";
        $_SESSION['role'] = "admin";
        header("Location: admin/dashboard.php");
        exit();
    }

    // 2. Normal user login
    $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $name, $db_password, $role);
        $stmt->fetch();

        if (password_verify($password, $db_password)) {
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $name;
            $_SESSION['role'] = $role;

            if (strtolower($role) === 'rider') {
                header("Location: rider/dashboard.php");
            } elseif (strtolower($role) === 'driver') {
                header("Location: driver/dashboard.php");
            } else {
                echo "<script>alert('Unknown user role.'); window.location.href='login.php';</script>";
            }
            exit();
        } else {
            echo "<script>alert('Incorrect password.'); window.location.href='login.php';</script>";
        }
    } else {
        echo "<script>alert('Email not registered. Please register first.'); window.location.href='register.php';</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>EcoCabin | Login</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">

  <style>
    body, html {
      margin: 0;
      padding: 0;
      height: 100%;
      font-family: 'Inter', sans-serif;
      background-color: #f7f7f7;
    }
    .split-layout {
      display: flex;
      height: 100vh;
    }
    .left-side {
      flex: 1;
      background: url('sonu.jpg') no-repeat center center;
      background-size: 820px 800px;
    }
    .right-side {
      flex: 1;
      background-color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 30px;
    }
    .login-box {
      width: 100%;
      max-width: 400px;
    }
    .logo {
      text-align: center;
      font-weight: bold;
      font-size: 24px;
      color: #222;
      margin-bottom: 10px;
    }
    .tagline {
      text-align: center;
      font-size: 22px;
      font-weight: 600;
      margin-bottom: 30px;
      color: #333;
    }
    .tagline span {
      color: #f4b400;
    }
    .form-control {
      border-radius: 25px;
      padding: 12px 20px;
      background-color: #f1f1f1;
      border: none;
      margin-bottom: 15px;
    }
    .form-control:focus {
      background-color: #fff;
      box-shadow: 0 0 0 0.2rem rgba(244, 180, 0, 0.25);
      border: 1px solid #f4b400;
    }
    .btn-yellow {
      background-color: #f4b400;
      color: #fff;
      border: none;
      width: 100%;
      padding: 12px;
      border-radius: 25px;
      font-weight: 600;
      transition: 0.3s;
    }
    .btn-yellow:hover {
      background-color: #e2a900;
    }
    .forgot {
      text-align: right;
      font-size: 13px;
      margin-top: -10px;
      margin-bottom: 15px;
    }
    .forgot a {
      color: #999;
      text-decoration: none;
    }
    .bottom-text {
      text-align: center;
      margin-top: 20px;
      font-size: 14px;
    }
    .bottom-text a {
      color: #f4b400;
      font-weight: 500;
      text-decoration: none;
    }
    @media (max-width: 768px) {
      .split-layout {
        flex-direction: column;
      }
      .left-side {
        height: 200px;
      }
      .right-side {
        flex: none;
        height: 100%;
      }
    }
.btn-home-top {
  position: fixed;
  top: 20px;
  left: 20px;
  z-index: 1000;
  border-radius: 30px;
  padding: 10px 20px;
  font-weight: 600;
  color: #fff;
  background: linear-gradient(90deg, #00796b, #43a047);
  border: none;
  box-shadow: 0 5px 15px rgba(0,0,0,0.2);
  transition: all 0.3s;
  text-decoration: none;
}

.btn-home-top:hover {
  background: linear-gradient(90deg, #004d40, #2e7d32);
  transform: scale(1.05);
  color: #fff;
}


  </style>
</head>
<body>
<a href="index.php" class="btn btn-home-top">
  <i class="fas fa-home"></i> Home
</a>

<div class="split-layout">
  <div class="left-side"></div>

  <div class="right-side">


    <div class="login-box">
      <div class="logo">EcoCabin</div>
      <div class="tagline">Join <span>Us</span> in a Great Journey</div>

      <form method="POST">
        <input type="email" class="form-control" name="email" placeholder="Email Address" required>
        <input type="password" class="form-control" name="password" placeholder="Password" required>
        <div class="forgot"><a href="forgot_password.php">Forgot Password?</a></div>
        <button type="submit" class="btn btn-yellow">Sign In</button>
      </form>
      <div class="bottom-text mt-3">
        Don’t have an account? <a href="register.php">Sign Up</a>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

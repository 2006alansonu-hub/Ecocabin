<?php
session_start();
include 'db_connect.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
   $name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$role = $_POST['role'] ?? '';
$phone = trim($_POST['phone'] ?? '');

$errors = [];

// Name: only letters (spaces allowed)
if (empty($name)) {
    $errors['name'] = "Name is required.";
} elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
    $errors['name'] = "Name should only contain letters and spaces.";
}

// Email: valid format + block common misspelled domains
$common_domains = ["gmail.com", "yahoo.com", "outlook.com", "hotmail.com"];

if (empty($email)) {
    $errors['email'] = "Email is required.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = "Enter a valid email address.";
} else {
    $email_domain = strtolower(substr(strrchr($email, "@"), 1));

    // Check if domain is very close to a common domain (possible typo)
    foreach ($common_domains as $valid_domain) {
        if (levenshtein($email_domain, $valid_domain) <= 2) {
            if ($email_domain !== $valid_domain) {
                $errors['email'] = "Invalid or misspelled email domain. Did you mean @$valid_domain ?";
            }
        }
    }
}


// Phone: exactly 10 digits and not all zeros
if (empty($phone)) {
    $errors['phone'] = "Phone number is required.";
} elseif (!preg_match('/^\d{10}$/', $phone)) {
    $errors['phone'] = "Phone number must be exactly 10 digits.";
} elseif ($phone === "0000000000") {
    $errors['phone'] = "Phone number cannot be all zeros.";
}


// Password: min 8 characters, at least one letter and one number
if (empty($password)) {
    $errors['password'] = "Password is required.";
} elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/', $password)) {
    $errors['password'] = "Password must be at least 8 characters and include both letters and numbers.";
}

// Role required
if (empty($role)) {
    $errors['role'] = "Please select a role.";
}

// ✅ Stop execution if there are errors
if (!empty($errors)) {
    // Don’t insert into DB, just let the form redisplay with errors
} else {
    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");

    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        echo "<script>alert('Email already registered. Please login.'); window.location.href='login.php';</script>";
        exit();
    }

    // Hash password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, phone) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssss", $name, $email, $hashed_password, $role, $phone);

    if ($stmt->execute()) {
        $new_user_id = $stmt->insert_id;

        // Set session and redirect based on role
        $_SESSION['user_id'] = $new_user_id;
        $_SESSION['username'] = $name;
        $_SESSION['role'] = strtolower($role);

        if ($_SESSION['role'] === 'rider') {
            header("Location: rider/dashboard.php");
        } elseif ($_SESSION['role'] === 'driver') {
            header("Location: driver/dashboard.php");
        } elseif ($_SESSION['role'] === 'admin') {
            header("Location: admin/dashboard.php");
        } else {
            echo "<script>alert('Unknown role.'); window.location.href='login.php';</script>";
        }
        exit();
    } else {
        echo "<script>alert('Registration failed. Please try again.'); window.location.href='register.php';</script>";
    }

    $stmt->close();
    $conn->close();
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>EcoCabin | Register</title>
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
      <div class="tagline">Create <span>Your</span> Account</div>

      <form method="POST">
      <input type="text" class="form-control" name="name" placeholder="Full Name"
       value="<?php echo htmlspecialchars($name ?? ''); ?>" required>
<?php if (!empty($errors['name'])): ?>
  <div class="text-danger small"><?php echo $errors['name']; ?></div>
<?php endif; ?>

<input type="email" class="form-control" name="email" placeholder="Email Address"
       value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
<?php if (!empty($errors['email'])): ?>
  <div class="text-danger small"><?php echo $errors['email']; ?></div>
<?php endif; ?>
<input type="password" class="form-control" name="password" placeholder="Password" required>
<?php if (!empty($errors['password'])): ?>
  <div class="text-danger small"><?php echo $errors['password']; ?></div>
<?php endif; ?>

<input type="text" class="form-control" name="phone" id="phone" placeholder="Mobile Number (10 digits)"
       value="<?php echo htmlspecialchars($phone ?? ''); ?>" maxlength="10" required>
<?php if (!empty($errors['phone'])): ?>
  <div class="text-danger small"><?php echo $errors['phone']; ?></div>
<?php endif; ?>

 <select name="role" class="form-control" required>
  <option value="">Select Role</option>
  <option value="rider" <?php echo (isset($role) && $role=='rider')?'selected':''; ?>>Rider</option>
  <option value="driver" <?php echo (isset($role) && $role=='driver')?'selected':''; ?>>Driver</option>
</select>
<?php if (!empty($errors['role'])): ?>
  <div class="text-danger small"><?php echo $errors['role']; ?></div>
<?php endif; ?>

        <button type="submit" class="btn btn-yellow">Sign Up</button>
      </form>
      <div class="bottom-text mt-3">
        Already have an account? <a href="login.php">Sign In</a>
      </div>
    </div>
  </div>
</div>

<script>
  document.getElementById('phone').addEventListener('input', function () {
    this.value = this.value.replace(/\D/g, '').slice(0, 10); // Only numbers, max 10 digits
  });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

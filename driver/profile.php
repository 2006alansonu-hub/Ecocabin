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

$userId = $_SESSION['user_id'];
// Fetch driver profile if exists
$result = $conn->query("SELECT * FROM drivers WHERE user_id = $userId LIMIT 1");

if ($result && $result->num_rows > 0) {
    // ✅ Profile already created
    $profile_data = $result->fetch_assoc();
} else {
    // ✅ No profile yet → fallback to registration data from users table
    $userRes = $conn->query("SELECT name AS full_name, email, phone FROM users WHERE id = $userId LIMIT 1");
    if ($userRes && $userRes->num_rows > 0) {
        $profile_data = $userRes->fetch_assoc();
        // Add missing profile-specific fields
        $profile_data['vehicle_make'] = '';
        $profile_data['vehicle_model'] = '';
        $profile_data['vehicle_number'] = '';
        $profile_data['address'] = '';
        $profile_data['bio'] = '';
    } else {
        // Default empty values if somehow user not found
        $profile_data = [
            'full_name' => '',
            'email' => '',
            'phone' => '',
            'vehicle_make' => '',
            'vehicle_model' => '',
            'vehicle_number' => '',
            'address' => '',
            'bio' => ''
        ];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $vehicle_make = trim($_POST['vehicle_make'] ?? '');
    $vehicle_model = trim($_POST['vehicle_model'] ?? '');
    $vehicle_number = trim($_POST['vehicle_number'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $bio = trim($_POST['bio'] ?? '');

   $errors = [];

/* -------------------------------
   FULL NAME
---------------------------------*/
if (empty($full_name)) {
    $errors['full_name'] = "Full name is required.";
} elseif (!preg_match("/^[a-zA-Z\s]+$/", $full_name)) {
    $errors['full_name'] = "Full name can only contain letters and spaces.";
}

/* -------------------------------
   EMAIL (Enhanced Validation)
---------------------------------*/
$common_domains = ["gmail.com", "yahoo.com", "outlook.com", "hotmail.com"];

if (empty($email)) {
    $errors['email'] = "Email is required.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = "Enter a valid email address.";
} else {

    $email_domain = strtolower(substr(strrchr($email, "@"), 1));

    // 1️⃣ Domain format check
    if (!preg_match('/^[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/', $email_domain)) {
        $errors['email'] = "Invalid email domain format.";
    }

    // 2️⃣ DNS MX record check
    elseif (!checkdnsrr($email_domain, "MX")) {
        $errors['email'] = "Email domain does not exist.";
    }

    // 3️⃣ Levenshtein typo check for common domains
    else {
        foreach ($common_domains as $valid_domain) {
            if (levenshtein($email_domain, $valid_domain) <= 2) {
                if ($email_domain !== $valid_domain) {
                    $errors['email'] = "Invalid or misspelled email domain. Did you mean @$valid_domain?";
                }
            }
        }
    }
}

/* -------------------------------
   PHONE
---------------------------------*/
if (empty($phone)) {
    $errors['phone'] = "Phone number is required.";
} elseif (!preg_match('/^\d{10}$/', $phone)) {
    $errors['phone'] = "Phone number must be exactly 10 digits.";
} elseif ($phone === "0000000000") {
    $errors['phone'] = "Phone number cannot be all zeros.";
}

/* -------------------------------
   VEHICLE MAKE
---------------------------------*/
if (empty($vehicle_make)) {
    $errors['vehicle_make'] = "Vehicle make is required.";
} elseif (!preg_match("/^[a-zA-Z\s]+$/", $vehicle_make)) {
    $errors['vehicle_make'] = "Vehicle make can only contain letters and spaces.";
}

/* -------------------------------
   VEHICLE MODEL
---------------------------------*/
if (empty($vehicle_model)) {
    $errors['vehicle_model'] = "Vehicle model is required.";
} elseif (!preg_match("/^[a-zA-Z0-9\s\-]+$/", $vehicle_model)) {
    $errors['vehicle_model'] = "Vehicle model can only contain letters, numbers, spaces, and hyphens.";
}

/* -------------------------------
   VEHICLE NUMBER
---------------------------------*/
if (empty($vehicle_number)) {
    $errors['vehicle_number'] = "Vehicle number is required.";
} elseif (!preg_match("/^[A-Z]{2}\d{1,2}[A-Z]{1,2}\d{4}$/i", $vehicle_number)) {
    $errors['vehicle_number'] = "Vehicle number format invalid (e.g., MH12AB1234).";
}

/* -------------------------------
   ADDRESS
---------------------------------*/
if (empty($address)) {
    $errors['address'] = "Address is required.";
} elseif (!preg_match("/^[a-zA-Z0-9\s,.'\-]{5,100}$/", $address)) {
    $errors['address'] = "Address must be 5–100 characters and contain valid characters only.";
}

/* -------------------------------
   BIO
---------------------------------*/
if (empty($bio)) {
    $errors['bio'] = "Bio is required.";
} elseif (!preg_match("/^[a-zA-Z0-9\s.,'\"-]{10,300}$/", $bio)) {
    $errors['bio'] = "Bio must be 10–300 characters and contain valid text only.";
}


    // ✅ Display errors or save profile
    if (!empty($errors)) {
        foreach ($errors as $field => $msg) {
            echo "<div class='alert alert-danger'><strong>$field:</strong> $msg</div>";
        }
    } else {
        // Safe to insert/update
        $full_name = $conn->real_escape_string($full_name);
        $email = $conn->real_escape_string($email);
        $phone = $conn->real_escape_string($phone);
        $vehicle_make = $conn->real_escape_string($vehicle_make);
        $vehicle_model = $conn->real_escape_string($vehicle_model);
        $vehicle_number = $conn->real_escape_string($vehicle_number);
        $address = $conn->real_escape_string($address);
        $bio = $conn->real_escape_string($bio);

        if ($result && $result->num_rows > 0) {
            // Update existing profile
            $conn->query("UPDATE drivers SET 
                full_name='$full_name', 
                email='$email', 
                phone='$phone', 
                vehicle_make='$vehicle_make',
                vehicle_model='$vehicle_model',
                vehicle_number='$vehicle_number',
                address='$address', 
                bio='$bio' 
                WHERE user_id=$userId");
        } else {
            // Insert new profile
            $conn->query("INSERT INTO drivers 
                (user_id, full_name, email, phone, vehicle_make, vehicle_model, vehicle_number, address, bio) 
                VALUES ($userId, '$full_name', '$email', '$phone', '$vehicle_make', '$vehicle_model', '$vehicle_number', '$address', '$bio')");
        }

        echo "<script>alert('Profile saved successfully.'); window.location.href='dashboard.php';</script>";
        exit();
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title><?= $profile_data['full_name'] ? 'Edit' : 'Create' ?> Driver Profile</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light p-4">
<div class="container">
   <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="text-primary"><?= $profile_data['full_name'] ? 'Edit' : 'Create' ?> Profile</h2>
    <a href="dashboard.php" class="btn btn-primary">⬅ Back to Dashboard</a>
</div>

    <form method="POST">
        <div class="row">
            <div class="mb-3 col-md-6">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($profile_data['full_name']) ?>" required>
            </div>
            <div class="mb-3 col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($profile_data['email']) ?>" required>
            </div>
        </div>
        <div class="row">
            <div class="mb-3 col-md-6">
                <label class="form-label">Phone</label>
                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($profile_data['phone']) ?>" required>
            </div>
            <div class="mb-3 col-md-6">
                <label class="form-label">Vehicle Make</label>
                <input type="text" name="vehicle_make" class="form-control" value="<?= htmlspecialchars($profile_data['vehicle_make']) ?>">
            </div>
        </div>
        <div class="row">
            <div class="mb-3 col-md-6">
                <label class="form-label">Vehicle Model</label>
                <input type="text" name="vehicle_model" class="form-control" value="<?= htmlspecialchars($profile_data['vehicle_model']) ?>">
            </div>
            <div class="mb-3 col-md-6">
                <label class="form-label">Vehicle Number</label>
                <input type="text" name="vehicle_number" class="form-control" value="<?= htmlspecialchars($profile_data['vehicle_number']) ?>">
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Address</label>
            <textarea name="address" class="form-control"><?= htmlspecialchars($profile_data['address']) ?></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label">Bio</label>
            <textarea name="bio" class="form-control"><?= htmlspecialchars($profile_data['bio']) ?></textarea>
        </div>
        <button type="submit" class="btn btn-success">Save Profile</button>
        <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>
</body>
</html>

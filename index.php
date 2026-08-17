<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>EcoCabin | Smart Carpooling</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <!-- Bootstrap + Google Fonts -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    body {
      font-family: 'Inter', sans-serif;
      margin: 0;
      padding: 0;
      background-color: #fdfdfd;
    }

    /* Navbar */
    .navbar {
      background-color: #ffffff;
      box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
    }

    .navbar-brand {
      font-weight: bold;
      color: #333;
    }

    .nav-link {
      color: #333 !important;
      margin-left: 15px;
      font-weight: 500;
    }

    .nav-link:hover {
      color: #f4b400 !important;
    }

    /* Hero Banner */
    .hero {
      background: url('alan2.JPG') no-repeat center center;
      background-size: 1000px 1000px cover;
      height: 90vh;
      color: white;
      display: flex;
      align-items: center;
      justify-content: center;
      text-align: center;
      position: relative;
    }

    .hero::after {
      content: "";
      background: rgba(0, 0, 0, 0.55);
      position: absolute;
      top: 0; left: 0;
      width: 100%;
      height: 100%;
    }

    .hero-content {
      position: relative;
      z-index: 2;
      max-width: 700px;
    }

    .hero h1 {
      font-size: 48px;
      font-weight: bold;
    }

    .hero p {
      font-size: 20px;
      margin-bottom: 25px;
    }

    .btn-main {
      background-color: #f4b400;
      color: #fff;
      border: none;
      padding: 12px 28px;
      font-size: 16px;
      border-radius: 30px;
      font-weight: 600;
      transition: 0.3s;
    }

    .btn-main:hover {
      background-color: #e2a900;
    }

    /* Features */
    .features {
      padding: 60px 0;
      background-color: #fff;
    }

    .feature-box {
      text-align: center;
      padding: 30px 20px;
      border-radius: 12px;
      transition: 0.3s;
      background-color: #f9f9f9;
      box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    }

    .feature-box:hover {
      transform: translateY(-5px);
    }

    .feature-icon {
      font-size: 40px;
      color: #198754;
      margin-bottom: 15px;
    }

    .feature-title {
      font-weight: 600;
      font-size: 20px;
    }

    /* Footer */
    .footer {
      background-color: #f4f4f4;
      color: #444;
      padding: 25px 0;
      text-align: center;
      font-size: 14px;
    }

    @media (max-width: 768px) {
      .hero h1 {
        font-size: 32px;
      }
    }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
  <div class="container">
    <a class="navbar-brand" href="#">EcoCabin</a>
    <button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon text-dark"></span>
    </button>
    <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
        <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
        <li class="nav-item"><a class="nav-link" href="guest/guest.php">Guest User</a></li>
      </ul>
    </div>
  </div>
</nav>

<!-- Hero Section -->
<section class="hero">
  <div class="hero-content">
    <h1>Carpool Smarter with <span style="color:#f4b400;">EcoCabin</span></h1>
    <p>Save fuel, cut costs, and reduce pollution — one shared ride at a time.</p>
    <a href="register.php" class="btn btn-main">Get Started</a>
  </div>
</section>

<!-- Features Section -->
<section class="features">
  <div class="container">
    <div class="row text-center">
      <div class="col-md-4 mb-4">
        <div class="feature-box">
          <i class="fas fa-car feature-icon"></i>
          <div class="feature-title">Offer a Ride</div>
          <p>Have an empty seat? List your ride and share your route.</p>
        </div>
      </div>
      <div class="col-md-4 mb-4">
        <div class="feature-box">
          <i class="fas fa-map-marker-alt feature-icon"></i>
          <div class="feature-title">Find a Ride</div>
          <p>Discover trusted rides near you for daily or occasional trips.</p>
        </div>
      </div>
      <div class="col-md-4 mb-4">
        <div class="feature-box">
          <i class="fas fa-leaf feature-icon"></i>
          <div class="feature-title">Go Green</div>
          <p>Help reduce traffic and emissions by carpooling in your city.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Footer -->
<footer class="footer">
  &copy; <?php echo date("Y"); ?> EcoCabin. All rights reserved.
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
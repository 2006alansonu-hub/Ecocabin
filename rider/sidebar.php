<div class="sidebar">
  <h4 class="brand">EcoCabin</h4>
  <a href="dashboard.php">🏠 Dashboard</a>
  <a href="profile.php">👤 Profile</a>
  <a href="available_rides.php">🚗 Search Rides</a>
  <a href="my_bookings.php">📋 My Bookings</a>
  <a href="../logout.php" class="logout">🚪 Logout</a>
</div>

<style>
.sidebar {
  width: 220px;
  height: 100vh;
  position: fixed;
  top: 0;
  left: 0;
  background-color: #343a40; /* Dark Gray */
  color: #fff;
  padding: 30px 20px;
  display: flex;
  flex-direction: column;
}

.sidebar .brand {
  font-size: 22px;
  font-weight: bold;
  text-align: center;
  margin-bottom: 40px;
  color: #ffc107; /* Amber highlight */
}

.sidebar a {
  color: #dee2e6;
  text-decoration: none;
  padding: 10px 15px;
  margin-bottom: 10px;
  border-radius: 6px;
  transition: all 0.2s ease-in-out;
}

.sidebar a:hover {
  background-color: #495057;
  color: #ffffff;
}

.sidebar a.logout {
  margin-top: auto;
  background-color: #dc3545;
  color: white;
}

.sidebar a.logout:hover {
  background-color: #c82333;
}
</style>

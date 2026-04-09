<?php
session_start();
if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit;
}

$backUrl = isset($_SESSION['admin']) ? 'dashboard.php' : 'customer/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>About Us - Car Rental</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
</head>
<body class="hold-transition layout-top-nav">
<div class="wrapper">
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container">
        <h2>About Us</h2>
        <p>Welcome to <b>Car Rental System</b>. We provide reliable, affordable, and quality car rental services. 
        Our goal is to make your journey comfortable and stress-free with a wide range of vehicles available for hire.</p>
        <p>✔ Easy Booking<br>✔ Affordable Pricing<br>✔ Trusted Service</p>
        <a href="<?= htmlspecialchars($backUrl) ?>" class="btn btn-primary">Back to Dashboard</a>
      </div>
    </div>
  </div>
</div>
</body>
</html>

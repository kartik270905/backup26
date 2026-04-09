<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
include '../db_connect.php';

// Fetch logged-in user info
$customer_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, name, email FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch all cars
$stmt = $conn->prepare("SELECT * FROM cars ORDER BY id DESC");
$stmt->execute();
$cars = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Dashboard</title>
  <!-- AdminLTE + Bootstrap -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    .car-photo {
      width: 100%;
      height: 160px;
      object-fit: contain;
      background: #f8f9fa;
      padding: 5px;
      border-radius: 8px;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini">
<div class="wrapper">

    <!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a>
      </li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <!-- Welcome message (first) -->
      <li class="nav-item">
        <a class="nav-link">
          <i class="fas fa-user"></i> Welcome, <?= htmlspecialchars($user['name']) ?>
        </a>
      </li>
      <!-- About Us -->
      <li class="nav-item">
        <a href="about.php" class="nav-link"><i class="fas fa-info-circle"></i> About Us</a>
      </li>
      <!-- Contact Us -->
      <li class="nav-item">
        <a href="contact.php" class="nav-link"><i class="fas fa-envelope"></i> Contact Us</a>
      </li>
      <!-- Logout -->
      <li class="nav-item">
        <a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a>
      </li>
    </ul>
  </nav>


  <!-- Sidebar -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="dashboard.php" class="brand-link"><span class="brand-text font-weight-light">Car Rental</span></a>
    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column">
          <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="nav-icon fas fa-car"></i><p>Dashboard</p></a></li>
          <li class="nav-item"><a href="history.php" class="nav-link"><i class="nav-icon fas fa-history"></i><p>Booking History</p></a></li>
          <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="nav-icon fas fa-sign-out-alt"></i><p>Logout</p></a></li>
        </ul>
      </nav>
    </div>
  </aside>

  <!-- Content -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid"><h2>Available Cars</h2></div>
    </div>
    <div class="content-header">
      <div class="container-fluid">
        <h2>Welcome, <?= htmlspecialchars($user['name']) ?> </h2>
        <p class="text-muted">Here are the cars available for booking:</p>
      </div>
    </div>
    <div class="content">
      <div class="container-fluid">
        <div class="row">
          <?php foreach ($cars as $car): ?>
            <div class="col-md-2 col-sm-4 col-6 mb-3">
              <div class="card p-2 text-center">
                <?php if (!empty($car['photo'])): ?>
                  <img src="../<?= htmlspecialchars($car['photo']) ?>" class="car-photo" alt="Car Photo">
                <?php else: ?>
                  <img src="../uploads/no-image.png" class="car-photo" alt="No Image">
                <?php endif; ?>
                <div class="mt-2">
                  <small><b><?= htmlspecialchars($car['brand'].' '.$car['model']) ?></b></small><br>
                  <small class="text-muted">
                    <?= $car['year'] ?> · $<?= number_format($car['price_per_day'], 0) ?>/day
                  </small><br>
                  <button class="btn btn-primary btn-sm mt-1" onclick="openBookingModal(<?= $car['id'] ?>)">Book</button>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="main-footer text-center">
    <strong>Car Rental System</strong> - User Dashboard
  </footer>
</div>

<!-- Booking Modal -->
<div class="modal fade" id="bookingModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title">Book Car</h5>
        <button class="btn-close" data-bs-dismiss="modal">Close</button>
      </div>
      <div class="modal-body">
        <form id="bookingForm">
          <input type="hidden" name="car_id" id="bookingCarId">
          <div class="mb-3">
            <label for="start_date" class="form-label">Start Date</label>
            <input type="date" name="start_date" id="start_date" class="form-control" required>
          </div>
          <div class="mb-3">
            <label for="end_date" class="form-label">End Date</label>
            <input type="date" name="end_date" id="end_date" class="form-control" required>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-warning" onclick="bookCar()">Book</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script>
$(document).ready(function() {
    let bookingModal = $('#bookingModal');

    // Fix close button
    $('#bookingModal .btn-close').on('click', function() {
        bookingModal.modal('hide');
    });

    // Open booking modal
    window.openBookingModal = function(carId) {
        $('#bookingCarId').val(carId);
        bookingModal.modal('show');
    };

    // Book car
    window.bookCar = function() {
        const form = $('#bookingForm')[0];
        if (!form.checkValidity()) {
            form.reportValidity();
            return;
        }
        $.post("book_car.php", $('#bookingForm').serialize(), function(res) {
            alert(res.message || "Booking processed!");
            if (res.success) {
                bookingModal.modal('hide');
                location.reload();
            }
        }, "json").fail(function() {
            alert("Something went wrong with the booking!");
        });
    };
});
</script>
</body>
</html>

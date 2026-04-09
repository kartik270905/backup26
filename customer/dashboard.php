<?php
session_start();
include '../db_connect.php';
require_once '../app_helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$customerId = toFlexibleMongoId($_SESSION['user_id']);
ensureCsrfToken();

try {
    $userQuery = new MongoDB\Driver\Query(['_id' => $customerId], ['limit' => 1]);
    $userCursor = $manager->executeQuery("$db.customers", $userQuery)->toArray();
    $user = $userCursor[0] ?? null;

    if (!$user) {
        session_destroy();
        header('Location: index.php');
        exit;
    }

    $_SESSION['user_name'] = (string) ($user->name ?? 'User');

    $carFilter = [
        '$or' => [
            ['is_available' => ['$in' => [1, '1', true]]],
            ['is_available' => ['$exists' => false]],
        ],
    ];
    $carQuery = new MongoDB\Driver\Query($carFilter, ['sort' => ['created_at' => -1]]);
    $cars = $manager->executeQuery("$db.cars", $carQuery)->toArray();
} catch (Exception $e) {
    error_log('Customer Dashboard Error: ' . $e->getMessage());
    $cars = [];
    $user = (object) ['name' => 'User'];
}

$customerOverview = [
    'available' => count($cars),
    'premium' => 0,
    'averagePrice' => 0,
];
$totalPrice = 0;
foreach ($cars as $car) {
    $price = mongoNumericToFloat($car->price_per_day ?? 0);
    $totalPrice += $price;
    if ($price >= 80) {
        $customerOverview['premium']++;
    }
}
if ($customerOverview['available'] > 0) {
    $customerOverview['averagePrice'] = $totalPrice / $customerOverview['available'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard - Car Rental</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../experience.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <style>
    .car-photo { width: 100%; height: 180px; object-fit: cover; background: #f8f9fa; border-radius: 12px; }
    .car-card { transition: transform 0.2s, box-shadow 0.2s; border-radius: 16px; overflow: hidden; }
    .car-card:hover { transform: translateY(-6px); box-shadow: 0 10px 25px rgba(0,0,0,0.12); }
    .price-pill { display: inline-block; padding: 0.35rem 0.8rem; border-radius: 999px; background: #e8f4ff; color: #0d6efd; font-weight: 600; }
    .meta-chip { display: inline-flex; align-items: center; gap: 0.35rem; background: #f3f4f6; border-radius: 999px; padding: 0.25rem 0.75rem; margin-right: 0.4rem; margin-bottom: 0.4rem; font-size: 0.85rem; }
  </style>
</head>
<body class="hold-transition sidebar-mini experience-page">
<div class="wrapper">

  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item dropdown">
        <a class="nav-link" data-bs-toggle="dropdown" href="#">
          <i class="fas fa-user-circle"></i> <?= h($user->name ?? 'User') ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
          <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
        </ul>
      </li>
    </ul>
  </nav>

  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="dashboard.php" class="brand-link"><span class="brand-text font-weight-light">Car Rental</span></a>
    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column">
          <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="nav-icon fas fa-car"></i><p>Dashboard</p></a></li>
          <li class="nav-item"><a href="history.php" class="nav-link"><i class="nav-icon fas fa-history"></i><p>Booking History</p></a></li>
          <li class="nav-item"><a href="profile.php" class="nav-link"><i class="nav-icon fas fa-user"></i><p>Profile</p></a></li>
          <li class="nav-header">Support</li>
          <li class="nav-item"><a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#aboutModal"><i class="nav-icon fas fa-info-circle"></i><p>About Us</p></a></li>
          <li class="nav-item"><a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="nav-icon fas fa-envelope"></i><p>Contact Us</p></a></li>
        </ul>
      </nav>
    </div>
  </aside>

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid customer-shell">
        <section class="page-hero">
          <div class="page-hero-grid">
            <div>
              <span class="brand-pill"><i class="fas fa-map-location-dot"></i> Customer Dashboard</span>
              <h2>Welcome, <?= h($user->name ?? 'User') ?>. Pick a car that fits your next trip.</h2>
              <p>Browse the currently available fleet, review key vehicle details quickly, and start a booking in just a few steps.</p>
            </div>
            <div class="page-hero-metrics">
              <div class="page-hero-metric"><strong><?= $customerOverview['available'] ?></strong><span>Available Cars</span></div>
              <div class="page-hero-metric"><strong><?= $customerOverview['premium'] ?></strong><span>Premium Picks</span></div>
              <div class="page-hero-metric"><strong><?= formatCurrency($customerOverview['averagePrice']) ?></strong><span>Avg / Day</span></div>
            </div>
          </div>
        </section>

        <div class="customer-summary-grid">
          <div class="customer-summary-card">
            <strong><?= $customerOverview['available'] ?></strong>
            <span>Cars ready to book now</span>
          </div>
          <div class="customer-summary-card">
            <strong><?= $customerOverview['premium'] ?></strong>
            <span>Higher-end options in the fleet</span>
          </div>
          <div class="customer-summary-card">
            <strong><?= formatCurrency($customerOverview['averagePrice']) ?></strong>
            <span>Average daily price across available cars</span>
          </div>
        </div>

        <div class="mt-4">
          <h2 class="user-greeting mb-2">Available cars for your journey</h2>
          <p class="text-muted">Shortlisted with key specs so you can compare faster.</p>
        </div>
      </div>
    </div>
    <div class="content">
      <div class="container-fluid">
        <div class="row">
          <?php if (empty($cars)): ?>
            <div class="col-12">
              <div class="alert alert-info text-center">
                <i class="fas fa-info-circle fa-2x mb-3"></i>
                <h4>No cars currently available</h4>
                <p>Please check back later.</p>
              </div>
            </div>
          <?php else: ?>
            <?php foreach ($cars as $car): ?>
              <div class="col-lg-4 col-md-6 mb-4">
                <div class="card car-card h-100 p-3">
                  <img src="../<?= !empty($car->photo) ? h($car->photo) : 'uploads/no-image.png' ?>" class="car-photo mb-3" alt="Car Image">
                  <div class="card-body px-0 pb-0">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                      <h5 class="mb-0"><?= h(($car->brand ?? '') . ' ' . ($car->model ?? '')) ?></h5>
                      <span class="price-pill"><?= formatCurrency($car->price_per_day ?? 0) ?>/day</span>
                    </div>
                    <div class="mb-2 text-muted">Plate: <?= h($car->number_plate ?? 'N/A') ?></div>
                    <div class="mb-3">
                      <span class="meta-chip"><i class="fas fa-calendar-alt"></i><?= h($car->year ?? 'N/A') ?></span>
                      <span class="meta-chip"><i class="fas fa-cogs"></i><?= h($car->transmission ?? 'Transmission N/A') ?></span>
                      <span class="meta-chip"><i class="fas fa-gas-pump"></i><?= h($car->fuel_type ?? 'Fuel N/A') ?></span>
                    </div>
                    <button class="btn btn-primary w-100" onclick="openBookingModal('<?= h((string) $car->_id) ?>')">Book Now</button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <footer class="main-footer text-center">
    <strong>Car Rental System</strong> &copy; <?= date('Y') ?>
  </footer>
</div>

<div class="modal fade" id="bookingModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">Confirm Booking</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <form id="bookingForm">
          <input type="hidden" name="car_id" id="bookingCarId">
          <div class="mb-3">
            <label class="form-label">Pick-up Date</label>
            <input type="date" name="start_date" id="start_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Return Date</label>
            <input type="date" name="end_date" id="end_date" class="form-control" min="<?= date('Y-m-d') ?>" required>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" onclick="bookCar()">Proceed</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="aboutModal" tabindex="-1" aria-labelledby="aboutModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="aboutModalLabel">About Us</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Welcome to <b>Car Rental System</b>. We provide reliable, affordable, and quality car rental services.</p>
        <p class="mb-2"><b>Our promise:</b></p>
        <ul class="mb-0">
          <li>Easy Booking</li>
          <li>Affordable Pricing</li>
          <li>Trusted Service</li>
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="contactModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="contactModalLabel">Contact Us</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div id="contactModalAlert"></div>
        <form id="contactForm">
          <div class="form-group mb-3">
            <label>Name</label>
            <input type="text" name="name" class="form-control" value="<?= h($user->name ?? '') ?>" required>
          </div>
          <div class="form-group mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= h($user->email ?? '') ?>" required>
          </div>
          <div class="form-group mb-3">
            <label>Message</label>
            <textarea name="message" class="form-control" rows="4" required></textarea>
          </div>
          <button type="submit" class="btn btn-success w-100">Send Message</button>
          <p class="text-muted small mt-2 mb-0 text-center">You can also email us at <b>support@carrental.com</b>.</p>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script>
const appCsrfToken = <?= json_encode(ensureCsrfToken()) ?>;
let bModal = new bootstrap.Modal(document.getElementById('bookingModal'));

function openBookingModal(carId) {
    document.getElementById('bookingCarId').value = carId;
    bModal.show();
}

function bookCar() {
    const form = document.getElementById('bookingForm');
    if (!form.checkValidity()) { form.reportValidity(); return; }

    const formData = new FormData(form);
    fetch('book_car.php', {
        method: 'POST',
        headers: { 'X-CSRF-Token': appCsrfToken },
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        alert(res.message);
        if (res.success) location.reload();
    })
    .catch(() => alert('Connection error.'));
}

const contactModalEl = document.getElementById('contactModal');
if (contactModalEl) {
  const contactModal = new bootstrap.Modal(contactModalEl);
  const contactForm = document.getElementById('contactForm');
  if (contactForm) {
    contactForm.addEventListener('submit', function(e) {
      e.preventDefault();
      const alertEl = document.getElementById('contactModalAlert');
      alertEl.innerHTML = '';

      const formData = new FormData(contactForm);
      formData.append('csrf_token', appCsrfToken);

      fetch('../contact.php', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': appCsrfToken },
        body: formData
      })
      .then(r => r.json())
      .then(res => {
        if (res.success) {
          alertEl.innerHTML = `<div class="alert alert-success mb-0">${res.message}</div>`;
          contactForm.reset();
          setTimeout(() => contactModal.hide(), 1200);
        } else {
          alertEl.innerHTML = `<div class="alert alert-danger mb-0">${res.message || 'Failed'}</div>`;
        }
      })
      .catch(() => {
        alertEl.innerHTML = '<div class="alert alert-danger mb-0">Connection error</div>';
      });
    });
  }
}
</script>
</body>
</html>

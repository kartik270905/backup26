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
    $query = new MongoDB\Driver\Query(['customer_id' => $customerId], ['sort' => ['start_date' => -1]]);
    $rentalDocs = $manager->executeQuery("$db.rentals", $query)->toArray();

    $carMap = fetchDocumentsByIds($manager, "$db.cars", array_map(static function ($rental) {
        return $rental->car_id ?? null;
    }, $rentalDocs));

    $bookings = [];
    foreach ($rentalDocs as $rental) {
        $car = $carMap[(string) toFlexibleMongoId($rental->car_id ?? null)] ?? null;
        $bookings[] = [
            'id' => (string) $rental->_id,
            'brand' => $car->brand ?? 'Unknown',
            'model' => $car->model ?? 'Car',
            'photo' => $car->photo ?? '',
            'start_date' => mongoDateToString($rental->start_date ?? null),
            'end_date' => mongoDateToString($rental->end_date ?? null),
            'total_cost' => mongoNumericToFloat($rental->total_cost ?? 0),
            'status' => normalizedRentalStatus($rental->status ?? 'unknown'),
        ];
    }
} catch (Exception $e) {
    error_log('History Error: ' . $e->getMessage());
    $bookings = [];
}

$historyStats = [
    'total' => count($bookings),
    'active' => 0,
    'spent' => 0,
];
foreach ($bookings as $booking) {
    if (in_array($booking['status'], ['active', 'paid'], true)) {
        $historyStats['active']++;
    }
    $historyStats['spent'] += $booking['total_cost'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Booking History</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../experience.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="hold-transition sidebar-mini experience-page">
<div class="wrapper">

  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav"><li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li></ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
  </nav>

  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="dashboard.php" class="brand-link"><span class="brand-text font-weight-light">Car Rental</span></a>
    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column">
          <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="nav-icon fas fa-car"></i><p>Dashboard</p></a></li>
          <li class="nav-item"><a href="history.php" class="nav-link active"><i class="nav-icon fas fa-history"></i><p>Booking History</p></a></li>
          <li class="nav-item"><a href="profile.php" class="nav-link"><i class="nav-icon fas fa-user"></i><p>Profile</p></a></li>
          <li class="nav-header">Support</li>
          <li class="nav-item"><a class="nav-link" data-toggle="modal" data-target="#aboutModal"><i class="nav-icon fas fa-info-circle"></i><p>About Us</p></a></li>
          <li class="nav-item"><a class="nav-link" data-toggle="modal" data-target="#contactModal"><i class="nav-icon fas fa-envelope"></i><p>Contact Us</p></a></li>
        </ul>
      </nav>
    </div>
  </aside>

  <div class="content-wrapper">
    <div class="content">
      <div class="container-fluid page-shell">
        <section class="page-hero">
          <div class="page-hero-grid">
            <div>
              <span class="brand-pill"><i class="fas fa-history"></i> Trip History</span>
              <h2>Review your past and current bookings in one clean timeline.</h2>
              <p>Track rental dates, payment status, and quick actions like payment confirmation or cancellation.</p>
            </div>
            <div class="page-hero-metrics">
              <div class="page-hero-metric"><strong><?= $historyStats['total'] ?></strong><span>Total Bookings</span></div>
              <div class="page-hero-metric"><strong><?= $historyStats['active'] ?></strong><span>Open Trips</span></div>
              <div class="page-hero-metric"><strong><?= formatCurrency($historyStats['spent']) ?></strong><span>Total Value</span></div>
            </div>
          </div>
        </section>

        <div class="card surface-card">
          <div class="card-body table-responsive surface-card-body p-0">
            <table class="table table-hover text-nowrap">
              <thead class="thead-dark">
                <tr>
                  <th>Photo</th>
                  <th>Car</th>
                  <th>Start Date</th>
                  <th>End Date</th>
                  <th>Total Cost</th>
                  <th>Status</th>
                  <th>Action</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bookings as $booking): ?>
                  <?php
                    $badge = 'secondary';
                    if ($booking['status'] === 'active') {
                        $badge = 'success';
                    } elseif ($booking['status'] === 'paid') {
                        $badge = 'primary';
                    } elseif ($booking['status'] === 'completed') {
                        $badge = 'info';
                    } elseif ($booking['status'] === 'cancelled') {
                        $badge = 'danger';
                    }
                  ?>
                  <tr id="row-<?= h($booking['id']) ?>">
                    <td>
                      <img src="../<?= $booking['photo'] !== '' ? h($booking['photo']) : 'uploads/no-image.png' ?>" class="thumb-image">
                    </td>
                    <td><b><?= h($booking['brand'] . ' ' . $booking['model']) ?></b></td>
                    <td><?= h($booking['start_date']) ?></td>
                    <td><?= h($booking['end_date']) ?></td>
                    <td><?= formatCurrency($booking['total_cost']) ?></td>
                    <td class="status-cell">
                      <span class="badge badge-<?= $badge ?>"><?= h(ucfirst($booking['status'])) ?></span>
                    </td>
                    <td class="action-cell">
                      <?php if (in_array($booking['status'], ['active', 'paid'], true)): ?>
                        <button class="btn btn-danger btn-sm cancel-booking" data-id="<?= h($booking['id']) ?>">Cancel</button>
                      <?php endif; ?>
                      
                      <?php if ($booking['status'] === 'active'): ?>
                        <button
                          class="btn btn-primary btn-sm open-payment-modal"
                          data-id="<?= h($booking['id']) ?>"
                          data-amount="<?= h(number_format($booking['total_cost'], 2, '.', '')) ?>"
                          data-toggle="modal"
                          data-target="#paymentModal"
                        >
                          Pay
                        </button>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($bookings)): ?>
                  <tr><td colspan="7" class="text-center py-4">No bookings found.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="paymentModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Payment Confirmation</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <p>Scan to pay <strong id="paymentModalAmount"><?= formatCurrency(0) ?></strong></p>
        <img src="../uploads/gpay_qr.png" style="width:180px; border:1px solid #eee;" alt="GPay QR">
      </div>
      <div class="modal-footer">
        <button class="btn btn-success confirm-payment" id="confirmPaymentBtn" data-id="">I have paid</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="aboutModal" tabindex="-1" role="dialog" aria-labelledby="aboutModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="aboutModalLabel">About Us</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Welcome to <b>Car Rental System</b>.</p>
        <p class="mb-2">We provide reliable, affordable, and quality car rental services.</p>
        <p class="mb-0"><b>Our promise:</b></p>
        <ul class="mb-0">
          <li>Easy Booking</li>
          <li>Affordable Pricing</li>
          <li>Trusted Service</li>
        </ul>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="contactModal" tabindex="-1" role="dialog" aria-labelledby="contactModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="contactModalLabel">Contact Us</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div id="contactModalAlertHistory"></div>
        <form id="contactFormHistory">
          <div class="form-group mb-3">
            <label>Name</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="form-group mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" required>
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

<div class="modal fade" id="cancelReasonModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white"><h5>Reason for Cancellation</h5></div>
      <div class="modal-body">
        <textarea id="cancelReason" class="form-control" placeholder="Tell us why..."></textarea>
      </div>
      <div class="modal-footer">
        <button type="button" id="confirmCancelBtn" class="btn btn-danger">Confirm Cancellation</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script>
const appCsrfToken = <?= json_encode(ensureCsrfToken()) ?>;
let activeRentalId = null;

$(document).on('click', '.open-payment-modal', function() {
  const rentalId = $(this).data('id');
  const amount = parseFloat($(this).data('amount') || 0);
  $('#confirmPaymentBtn').attr('data-id', rentalId);
  $('#paymentModalAmount').html('&#8377;' + amount.toFixed(2));
});

$(document).on('click', '.cancel-booking', function() {
  activeRentalId = $(this).data('id');
  $('#cancelReasonModal').modal('show');
});

$('#confirmCancelBtn').on('click', function() {
  const reason = $('#cancelReason').val();
  $.ajax({
    url: 'cancel_booking.php',
    method: 'POST',
    data: { rental_id: activeRentalId, reason: reason },
    dataType: 'json',
    headers: { 'X-CSRF-Token': appCsrfToken },
    success: function(res) {
      alert(res.message);
      if (res.success) location.reload();
    },
    error: function() {
      alert('Connection error.');
    }
  });
});

$(document).on('click', '.confirm-payment', function() {
  const rid = $(this).data('id');
  $.ajax({
    url: 'confirm_payment.php',
    method: 'POST',
    data: { rental_id: rid },
    dataType: 'json',
    headers: { 'X-CSRF-Token': appCsrfToken },
    success: function(res) {
      alert(res.message);
      if (res.success) location.reload();
    },
    error: function() {
      alert('Connection error.');
    }
  });
});

$(document).on('submit', '#contactFormHistory', function(e) {
  e.preventDefault();
  const alertWrap = $('#contactModalAlertHistory');
  alertWrap.html('');

  $.ajax({
    url: '../contact.php',
    method: 'POST',
    data: $(this).serialize() + '&csrf_token=' + encodeURIComponent(appCsrfToken),
    dataType: 'json',
    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': appCsrfToken },
    success: function(res) {
      if (res.success) {
        alertWrap.html(`<div class="alert alert-success mb-0">${res.message}</div>`);
        $('#contactFormHistory')[0].reset();
        setTimeout(function() { $('#contactModal').modal('hide'); }, 1200);
      } else {
        alertWrap.html(`<div class="alert alert-danger mb-0">${res.message || 'Failed to send'}</div>`);
      }
    },
    error: function() {
      alertWrap.html('<div class="alert alert-danger mb-0">Connection error</div>');
    }
  });
});
</script>
</body>
</html>

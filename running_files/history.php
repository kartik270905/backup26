<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
include '../db_connect.php';

$customer_id = $_SESSION['user_id'];

$stmt = $conn->prepare("
    SELECT r.id, c.model, c.brand, c.photo, r.start_date, r.end_date, r.total_cost, r.status
    FROM rentals r 
    JOIN cars c ON r.car_id = c.id 
    WHERE r.customer_id = ? 
    ORDER BY r.start_date DESC
");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Booking History</title>
  <!-- AdminLTE -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <!-- jQuery + Bootstrap -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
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
      <li class="nav-item">
        <a href="logout.php" class="nav-link text-danger">
          <i class="fas fa-sign-out-alt"></i> Logout
        </a>
      </li>
    </ul>
  </nav>

  <!-- Sidebar -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="dashboard.php" class="brand-link">
      <span class="brand-text font-weight-light">Car Rental</span>
    </a>
    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column">
          <li class="nav-item">
            <a href="dashboard.php" class="nav-link">
              <i class="nav-icon fas fa-car"></i>
              <p>Available Cars</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="history.php" class="nav-link active">
              <i class="nav-icon fas fa-history"></i>
              <p>Booking History</p>
            </a>
          </li>
          <li class="nav-item">
            <a href="logout.php" class="nav-link text-danger">
              <i class="nav-icon fas fa-sign-out-alt"></i>
              <p>Logout</p>
            </a>
          </li>
        </ul>
      </nav>
    </div>
  </aside>

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h2 class="mb-3">Booking History</h2>
      </div>
    </div>

    <!-- Main content -->
    <div class="content">
      <div class="container-fluid">
        <div class="table-responsive">
          <table class="table table-bordered table-hover">
            <thead class="thead-dark">
              <tr>
                <th>ID</th>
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
                <tr id="row-<?= (int)$booking['id'] ?>">
                  <td><?= (int)$booking['id'] ?></td>
                  <td>
                    <?php if (!empty($booking['photo'])): ?>
                      <img src="../<?= htmlspecialchars($booking['photo']) ?>" 
                           alt="Car Photo" 
                           style="width:80px; height:50px; object-fit:cover; border-radius:5px;">
                    <?php else: ?>
                      <img src="../uploads/no-image.png" 
                           alt="No Photo" 
                           style="width:80px; height:50px; object-fit:cover; border-radius:5px;">
                    <?php endif; ?>
                  </td>
                  <td><?= htmlspecialchars($booking['brand'] . ' ' . $booking['model']) ?></td>
                  <td><?= htmlspecialchars($booking['start_date']) ?></td>
                  <td><?= htmlspecialchars($booking['end_date']) ?></td>
                  <td>$<?= number_format((float)$booking['total_cost'], 2) ?></td>
                  <td class="status-cell">
                    <?php if ($booking['status'] === 'active'): ?>
                      <span class="badge badge-success">Active</span>
                    <?php elseif ($booking['status'] === 'canceled'): ?>
                      <span class="badge badge-danger">Canceled</span>
                    <?php elseif ($booking['status'] === 'completed'): ?>
                      <span class="badge badge-secondary">Completed</span>
                    <?php elseif ($booking['status'] === 'paid'): ?>
                      <span class="badge badge-primary">Paid</span>
                    <?php else: ?>
                      <span class="badge badge-secondary"><?= htmlspecialchars(ucfirst($booking['status'])) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="action-cell">
                    <?php if ($booking['status'] === 'active'): ?>
                      <button class="btn btn-danger btn-sm cancel-booking" data-id="<?= (int)$booking['id'] ?>">
                        <i class="fas fa-times"></i> Cancel
                      </button>
                      <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#paymentModal-<?= (int)$booking['id'] ?>">
                        <i class="fas fa-credit-card"></i> Pay Now
                      </button>
                    <?php else: ?>
                      <em>N/A</em>
                    <?php endif; ?>
                  </td>
                </tr>

                <!-- Payment Modal -->
                <div class="modal fade" id="paymentModal-<?= (int)$booking['id'] ?>" tabindex="-1">
                  <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                      <div class="modal-header">
                        <h5 class="modal-title">Pay Now</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                      </div>
                      <div class="modal-body text-center">
                        <p>Scan the QR code below to pay:</p>
                        <img src="../uploads/paytm_qr.png" alt="Paytm QR" style="width:200px; margin:10px;">
                        <img src="../uploads/gpay_qr.png" alt="GPay QR" style="width:200px; margin:10px;">
                      </div>
                      <div class="modal-footer">
                        <button class="btn btn-success confirm-payment" data-id="<?= (int)$booking['id'] ?>">
                          <i class="fas fa-check"></i> Confirm Payment
                        </button>
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
              <?php if (empty($bookings)): ?>
                <tr>
                  <td colspan="8" class="text-center">No bookings found</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Footer -->
  <footer class="main-footer text-center">
    <strong>Car Rental System</strong> - Customer Panel
  </footer>
</div>

<!-- AdminLTE Script -->
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<script>
$(document).on('click', '.cancel-booking', function () {
  if (!confirm("Are you sure you want to cancel this booking?")) return;

  var $btn = $(this);
  var rentalId = $btn.data('id');

  $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Canceling');

  $.ajax({
    url: 'cancel_booking.php',
    method: 'POST',
    data: { rental_id: rentalId },
    dataType: 'json'
  }).done(function (res) {
    if (res && res.success) {
      alert(res.message || 'Booking canceled successfully');
      var $row = $('#row-' + rentalId);
      $row.find('.status-cell').html('<span class="badge badge-danger">Canceled</span>');
      $row.find('.action-cell').html('<em>N/A</em>');
    } else {
      alert((res && res.message) ? res.message : 'Failed to cancel booking');
      $btn.prop('disabled', false).html('<i class="fas fa-times"></i> Cancel');
    }
  }).fail(function (xhr) {
    alert('Server error: ' + (xhr.responseText || 'Please try again.'));
    $btn.prop('disabled', false).html('<i class="fas fa-times"></i> Cancel');
  });
});

// Confirm payment
$(document).on('click', '.confirm-payment', function () {
  var $btn = $(this);
  var rentalId = $btn.data('id');

  $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Confirming...');

  $.ajax({
    url: 'confirm_payment.php',
    method: 'POST',
    data: { rental_id: rentalId },
    dataType: 'json'
  }).done(function (res) {
    if (res && res.success) {
      alert(res.message || 'Payment confirmed successfully');
      var $row = $('#row-' + rentalId);
      $row.find('.status-cell').html('<span class="badge badge-primary">Paid</span>');
      $row.find('.action-cell').html('<em>N/A</em>');
      $('#paymentModal-' + rentalId).modal('hide'); // ✅ Fix: hide modal after confirm
    } else {
      alert((res && res.message) ? res.message : 'Failed to confirm payment');
      $btn.prop('disabled', false).html('<i class="fas fa-check"></i> Confirm Payment');
    }
  }).fail(function (xhr) {
    alert('Server error: ' + (xhr.responseText || 'Please try again.'));
    $btn.prop('disabled', false).html('<i class="fas fa-check"></i> Confirm Payment');
  });
});
// after AJAX success
if (res && res.success) {
  $('#paymentModal-' + rentalId).modal('hide'); // close that specific modal
  $('#row-' + rentalId).find('.status-cell').html('<span class="badge badge-primary">Paid</span>');
  $('#row-' + rentalId).find('.action-cell').html('<em>N/A</em>');
}

</script>

</body>
</html>


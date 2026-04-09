<?php
session_start();
include '../db_connect.php';
require_once '../app_helpers.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$customerId = toFlexibleMongoId($_SESSION['user_id']);
$successMessage = '';
$errorMessage = '';
ensureCsrfToken();

try {
    $query = new MongoDB\Driver\Query(['_id' => $customerId], ['limit' => 1]);
    $users = $manager->executeQuery("$db.customers", $query)->toArray();

    if (empty($users)) {
        session_destroy();
        header('Location: index.php');
        exit;
    }

    $profile = (array) $users[0];
    $profile['address'] = $profile['address'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfTokenFromRequest()) {
            $errorMessage = 'Your session expired. Please refresh and try again.';
        } else {
            $name = normalizeText($_POST['name'] ?? '');
            $email = normalizeEmail($_POST['email'] ?? '');
            $phone = normalizeText($_POST['phone'] ?? '');
            $address = trim($_POST['address'] ?? '');

            if ($name === '' || $email === '' || $phone === '') {
                $errorMessage = 'Name, email, and phone are required.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errorMessage = 'Please enter a valid email address.';
            } else {
                $emailQuery = new MongoDB\Driver\Query([
                    'email' => $email,
                    '_id' => ['$ne' => $customerId],
                ], ['limit' => 1]);
                $existing = $manager->executeQuery("$db.customers", $emailQuery)->toArray();

                if (!empty($existing)) {
                    $errorMessage = 'Email already registered.';
                } else {
                    $bulk = new MongoDB\Driver\BulkWrite();
                    $bulk->update(
                        ['_id' => $customerId],
                        ['$set' => [
                            'name' => $name,
                            'email' => $email,
                            'phone' => $phone,
                            'address' => $address,
                            'updated_at' => new MongoDB\BSON\UTCDateTime(),
                        ]]
                    );
                    $manager->executeBulkWrite("$db.customers", $bulk);
                    $successMessage = 'Profile updated!';
                    $profile['name'] = $name;
                    $profile['email'] = $email;
                    $profile['phone'] = $phone;
                    $profile['address'] = $address;
                    $_SESSION['user_name'] = $name;
                }
            }
        }
    }

    $bookingStats = ['total_bookings' => 0, 'active_bookings' => 0, 'total_spent' => 0];
    $bookingStats['total_bookings'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'rentals',
        'query' => ['customer_id' => $customerId],
    ]))->toArray()[0]->n ?? 0);

    $bookingStats['active_bookings'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'rentals',
        'query' => [
            'customer_id' => $customerId,
            'status' => ['$in' => ['active', 'paid']],
        ],
    ]))->toArray()[0]->n ?? 0);

    $spentRes = $manager->executeCommand($db, new MongoDB\Driver\Command([
        'aggregate' => 'rentals',
        'pipeline' => [
            ['$match' => ['customer_id' => $customerId]],
            ['$group' => ['_id' => null, 'total' => ['$sum' => '$total_cost']]],
        ],
        'cursor' => new stdClass(),
    ]))->toArray();
    $bookingStats['total_spent'] = !empty($spentRes) ? mongoNumericToFloat($spentRes[0]->total ?? 0) : 0;
} catch (Exception $e) {
    $errorMessage = 'Error: ' . $e->getMessage();
    $profile = ['name' => 'User', 'email' => '', 'phone' => '', 'address' => '', 'license_no' => ''];
    $bookingStats = ['total_bookings' => 0, 'active_bookings' => 0, 'total_spent' => 0];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Profile - Car Rental</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="../experience.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="hold-transition sidebar-mini experience-page">
<div class="wrapper">

  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item dropdown">
        <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#">
          <i class="fas fa-user-circle me-1"></i> <?= h($profile['name']) ?>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-car me-2"></i>Dashboard</a></li>
          <li><a class="dropdown-item" href="history.php"><i class="fas fa-history me-2"></i>Booking History</a></li>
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
          <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="nav-icon fas fa-car"></i><p>Dashboard</p></a></li>
          <li class="nav-item"><a href="history.php" class="nav-link"><i class="nav-icon fas fa-history"></i><p>Booking History</p></a></li>
          <li class="nav-item"><a href="profile.php" class="nav-link active"><i class="nav-icon fas fa-user"></i><p>Profile</p></a></li>
          <li class="nav-header">Support</li>
          <li class="nav-item"><a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#aboutModal"><i class="nav-icon fas fa-info-circle"></i><p>About Us</p></a></li>
          <li class="nav-item"><a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="nav-icon fas fa-envelope"></i><p>Contact Us</p></a></li>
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
              <span class="brand-pill"><i class="fas fa-user-pen"></i> Profile Center</span>
              <h2>Keep your account details ready for every new trip.</h2>
              <p>Update your contact information, review booking totals, and keep your customer profile current without leaving the customer workspace.</p>
            </div>
            <div class="page-hero-metrics">
              <div class="page-hero-metric"><strong><?= $bookingStats['total_bookings'] ?></strong><span>Total Bookings</span></div>
              <div class="page-hero-metric"><strong><?= $bookingStats['active_bookings'] ?></strong><span>Active Trips</span></div>
              <div class="page-hero-metric"><strong><?= formatCurrency($bookingStats['total_spent']) ?></strong><span>Total Spent</span></div>
            </div>
          </div>
        </section>

        <?php if ($successMessage): ?>
          <div class="alert alert-success"><?= h($successMessage) ?></div>
        <?php endif; ?>
        <?php if ($errorMessage): ?>
          <div class="alert alert-danger"><?= h($errorMessage) ?></div>
        <?php endif; ?>

        <div class="row">
          <div class="col-lg-4 mb-4">
            <div class="card surface-card text-center p-4 h-100">
              <div class="mb-3">
                <span class="summary-pill"><i class="fas fa-id-badge"></i> Customer Profile</span>
              </div>
              <h5><?= h($profile['name']) ?></h5>
              <p class="text-muted mb-3"><?= h($profile['email']) ?></p>
              <div class="mini-note mb-2">License: <?= h($profile['license_no'] ?? 'N/A') ?></div>
              <div class="mini-note mb-3">Phone: <?= h($profile['phone'] ?? '-') ?></div>
              <hr>
              <div class="row">
                <div class="col-4"><b><?= $bookingStats['total_bookings'] ?></b><br><small>Total</small></div>
                <div class="col-4 text-warning"><b><?= $bookingStats['active_bookings'] ?></b><br><small>Active</small></div>
                <div class="col-4 text-success"><b><?= formatCurrency($bookingStats['total_spent']) ?></b><br><small>Spent</small></div>
              </div>
            </div>
          </div>

          <div class="col-lg-8 mb-4">
            <div class="card surface-card h-100">
              <div class="card-header bg-primary text-white">Edit Details</div>
              <div class="card-body">
                <form method="post">
                  <?= csrfInput() ?>
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label>Name</label>
                      <input type="text" name="name" class="form-control" value="<?= h($profile['name']) ?>" required>
                    </div>
                    <div class="col-md-6 mt-3 mt-md-0">
                      <label>Email</label>
                      <input type="email" name="email" class="form-control" value="<?= h($profile['email']) ?>" required>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <div class="col-md-6">
                      <label>Phone</label>
                      <input type="text" name="phone" class="form-control" value="<?= h($profile['phone'] ?? '') ?>" required>
                    </div>
                    <div class="col-md-6 mt-3 mt-md-0">
                      <label>License No (Read Only)</label>
                      <input type="text" class="form-control" value="<?= h($profile['license_no'] ?? 'N/A') ?>" readonly>
                    </div>
                  </div>
                  <div class="mb-3">
                    <label>Address</label>
                    <textarea name="address" class="form-control" rows="3"><?= h($profile['address']) ?></textarea>
                  </div>
                  <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
              </div>
            </div>
          </div>
        </div>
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
        <div id="contactModalAlertProfile"></div>
        <form id="contactFormProfile">
          <div class="form-group mb-3">
            <label>Name</label>
            <input type="text" name="name" class="form-control" value="<?= h($profile['name']) ?>" required>
          </div>
          <div class="form-group mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= h($profile['email']) ?>" required>
          </div>
          <div class="form-group mb-3">
            <label>Message</label>
            <textarea name="message" class="form-control" rows="4" required></textarea>
          </div>
          <button type="submit" class="btn btn-success w-100">Send Message</button>
        </form>
      </div>
    </div>
  </div>
</div>
<script>
  const appCsrfToken = <?= json_encode(ensureCsrfToken()) ?>;
  setTimeout(() => { $('.alert').fadeOut(); }, 3000);

  const contactModalEl = document.getElementById('contactModal');
  if (contactModalEl) {
    const contactModal = new bootstrap.Modal(contactModalEl);
    const contactForm = document.getElementById('contactFormProfile');
    if (contactForm) {
      contactForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const alertEl = document.getElementById('contactModalAlertProfile');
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

<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit;
}

include 'db_connect.php';
require_once 'app_helpers.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfTokenFromRequest()) {
        setFlashMessage('danger', 'Your session expired. Please refresh and try again.');
        redirectTo('manage_rentals.php');
    }

    $action = $_POST['action'] ?? '';
    $idStr = $_POST['id'] ?? '';
    $rentalId = toFlexibleMongoId($idStr);

    try {
        if ($rentalId === null) {
            throw new RuntimeException('Invalid rental selected.');
        }

        $existingRental = $manager->executeQuery(
            "$db.rentals",
            new MongoDB\Driver\Query(['_id' => $rentalId], ['limit' => 1])
        )->toArray();
        $rental = $existingRental[0] ?? null;

        if (!$rental) {
            throw new RuntimeException('Rental not found.');
        }

        if ($action === 'delete') {
            $bulk = new MongoDB\Driver\BulkWrite();
            $bulk->delete(['_id' => $rentalId]);
            $manager->executeBulkWrite("$db.rentals", $bulk);
            setFlashMessage('success', 'Rental deleted successfully.');
        } else {
            $statusMap = [
                'complete' => 'completed',
                'paid' => 'paid',
                'cancel' => 'cancelled',
            ];

            if (!isset($statusMap[$action])) {
                throw new RuntimeException('Unsupported rental action.');
            }

            $nextStatus = $statusMap[$action];
            $currentStatus = normalizedRentalStatus($rental->status ?? 'unknown');

            if ($currentStatus === $nextStatus) {
                setFlashMessage('info', 'Rental is already marked as ' . $nextStatus . '.');
            } else {
                $bulk = new MongoDB\Driver\BulkWrite();
                $bulk->update(
                    ['_id' => $rentalId],
                    ['$set' => ['status' => $nextStatus, 'updated_at' => new MongoDB\BSON\UTCDateTime()]]
                );
                $manager->executeBulkWrite("$db.rentals", $bulk);
                setFlashMessage('success', 'Rental status updated to ' . ucfirst($nextStatus) . '.');
            }
        }
    } catch (RuntimeException $e) {
        setFlashMessage('danger', $e->getMessage());
    } catch (Exception $e) {
        error_log('Rental Update Error: ' . $e->getMessage());
        setFlashMessage('danger', 'Rental update failed.');
    }

    redirectTo('manage_rentals.php');
}

ensureCsrfToken();
$flashMessages = consumeFlashMessages();
$rentals = [];
$stats = [
    'active' => 0,
    'paid' => 0,
    'completed' => 0,
    'cancelled' => 0,
    'revenue' => 0,
];

try {
    $expireBulk = new MongoDB\Driver\BulkWrite();
    $expireBulk->update(
        [
            'end_date' => ['$lt' => new MongoDB\BSON\UTCDateTime()],
            'status' => 'active',
        ],
        ['$set' => ['status' => 'completed', 'updated_at' => new MongoDB\BSON\UTCDateTime()]],
        ['multi' => true]
    );
    $manager->executeBulkWrite("$db.rentals", $expireBulk);

    $query = new MongoDB\Driver\Query((object) [], ['sort' => ['created_at' => -1]]);
    $rentalDocs = $manager->executeQuery("$db.rentals", $query)->toArray();

    $carMap = fetchDocumentsByIds($manager, "$db.cars", array_map(static function ($rental) {
        return $rental->car_id ?? null;
    }, $rentalDocs));
    $customerMap = fetchDocumentsByIds($manager, "$db.customers", array_map(static function ($rental) {
        return $rental->customer_id ?? null;
    }, $rentalDocs));

    foreach ($rentalDocs as $rental) {
        $status = normalizedRentalStatus($rental->status ?? 'unknown');
        $car = $carMap[(string) toFlexibleMongoId($rental->car_id ?? null)] ?? null;
        $customer = $customerMap[(string) toFlexibleMongoId($rental->customer_id ?? null)] ?? null;
        $totalCost = mongoNumericToFloat($rental->total_cost ?? 0);

        if (isset($stats[$status])) {
            $stats[$status]++;
        }
        if (in_array($status, ['paid', 'completed'], true)) {
            $stats['revenue'] += $totalCost;
        }

        $rentals[] = [
            'id' => (string) $rental->_id,
            'short_id' => shortMongoId($rental->_id),
            'brand' => $car->brand ?? 'Deleted',
            'model' => $car->model ?? 'Car',
            'photo' => $car->photo ?? '',
            'customer_name' => $customer->name ?? 'Unknown Customer',
            'customer_email' => $customer->email ?? '-',
            'start_date' => mongoDateToString($rental->start_date ?? null),
            'end_date' => mongoDateToString($rental->end_date ?? null),
            'total_cost' => $totalCost,
            'status' => $status,
        ];
    }
} catch (Exception $e) {
    error_log('Rental Fetch Error: ' . $e->getMessage());
    if (empty($flashMessages)) {
        $flashMessages[] = ['type' => 'danger', 'message' => 'Unable to load rentals right now.'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Rentals - MongoDB</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="experience.css">
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
</head>
<body class="hold-transition sidebar-mini experience-page">
<div class="wrapper">

  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <ul class="navbar-nav">
      <li class="nav-item"><a class="nav-link" data-widget="pushmenu" href="#"><i class="fas fa-bars"></i></a></li>
    </ul>
    <ul class="navbar-nav ml-auto">
      <li class="nav-item"><a href="logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
  </nav>

  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <a href="dashboard.php" class="brand-link"><span class="brand-text font-weight-light">Car Rental</span></a>
    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column">
          <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="nav-icon fas fa-tachometer-alt"></i><p>Dashboard</p></a></li>
          <li class="nav-item"><a href="manage_cars.php" class="nav-link"><i class="nav-icon fas fa-car"></i><p>Manage Cars</p></a></li>
          <li class="nav-item"><a href="manage_customers.php" class="nav-link"><i class="nav-icon fas fa-users"></i><p>Manage Customers</p></a></li>
          <li class="nav-item"><a href="manage_rentals.php" class="nav-link active"><i class="nav-icon fas fa-file-contract"></i><p>Manage Rentals</p></a></li>
          <li class="nav-header">Support</li>
          <li class="nav-item"><a href="#" data-toggle="modal" data-target="#aboutAdminModal" class="nav-link"><i class="nav-icon fas fa-info-circle"></i><p>About Us</p></a></li>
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
              <span class="brand-pill"><i class="fas fa-file-contract"></i> Rental Desk</span>
              <h2>Track active bookings, payments, and completion status in one place.</h2>
              <p>Stay on top of each trip lifecycle with a faster overview of customer activity and collected revenue.</p>
            </div>
            <div class="page-hero-metrics">
              <div class="page-hero-metric"><strong><?= $stats['active'] ?></strong><span>Active</span></div>
              <div class="page-hero-metric"><strong><?= $stats['paid'] ?></strong><span>Paid</span></div>
              <div class="page-hero-metric"><strong><?= formatCurrency($stats['revenue']) ?></strong><span>Collected</span></div>
            </div>
          </div>
        </section>

        <?php foreach ($flashMessages as $message): ?>
          <div class="alert alert-<?= h($message['type']) ?>"><?= h($message['message']) ?></div>
        <?php endforeach; ?>

        <div class="stats-strip">
          <div class="stats-tile"><i class="fas fa-car-side"></i><strong><?= $stats['active'] ?></strong><span>Active Rentals</span></div>
          <div class="stats-tile"><i class="fas fa-wallet"></i><strong><?= $stats['paid'] ?></strong><span>Paid Rentals</span></div>
          <div class="stats-tile"><i class="fas fa-check-circle"></i><strong><?= $stats['completed'] ?></strong><span>Completed</span></div>
          <div class="stats-tile"><i class="fas fa-ban"></i><strong><?= $stats['cancelled'] ?></strong><span>Cancelled</span></div>
        </div>

        <div class="card card-outline card-primary surface-card">
          <div class="card-header"><span class="font-weight-bold">Rental Activity</span></div>
          <div class="card-body table-responsive surface-card-body">
            <table class="table table-bordered table-hover">
              <thead class="thead-dark">
                <tr>
                  <th>ID</th>
                  <th>Car</th>
                  <th>Customer</th>
                  <th>Start</th>
                  <th>End</th>
                  <th>Total</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($rentals as $rental): ?>
                  <?php
                    $badge = 'secondary';
                    if ($rental['status'] === 'active') {
                        $badge = 'success';
                    } elseif ($rental['status'] === 'paid') {
                        $badge = 'info';
                    } elseif ($rental['status'] === 'completed') {
                        $badge = 'primary';
                    } elseif ($rental['status'] === 'cancelled') {
                        $badge = 'danger';
                    }
                  ?>
                  <tr>
                    <td><?= h($rental['short_id']) ?></td>
                    <td>
                      <img src="<?= $rental['photo'] !== '' ? h($rental['photo']) : 'uploads/no-image.png' ?>" class="thumb-image">
                      <br><small><?= h($rental['brand'] . ' ' . $rental['model']) ?></small>
                    </td>
                    <td>
                      <strong><?= h($rental['customer_name']) ?></strong><br>
                      <small class="text-muted"><?= h($rental['customer_email']) ?></small>
                    </td>
                    <td><?= h($rental['start_date']) ?></td>
                    <td><?= h($rental['end_date']) ?></td>
                    <td><?= formatCurrency($rental['total_cost']) ?></td>
                    <td><span class="badge badge-<?= $badge ?>"><?= h(ucfirst($rental['status'])) ?></span></td>
                    <td>
                      <form method="post" class="d-inline">
                        <?= csrfInput() ?>
                        <input type="hidden" name="id" value="<?= h($rental['id']) ?>">
                        <button name="action" value="paid" class="btn btn-xs btn-info" onclick="return confirm('Mark as paid?')">Paid</button>
                        <button name="action" value="complete" class="btn btn-xs btn-primary" onclick="return confirm('Mark as completed?')">Done</button>
                        <button name="action" value="cancel" class="btn btn-xs btn-warning" onclick="return confirm('Cancel this rental?')">Cancel</button>
                        <button name="action" value="delete" class="btn btn-xs btn-danger" onclick="return confirm('Delete this rental?')"><i class="fas fa-trash"></i></button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($rentals)): ?>
                  <tr><td colspan="8" class="text-center">No rentals found</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <footer class="main-footer text-center">
    <strong>Car Rental System</strong> - Admin Panel
  </footer>
</div>

<div class="modal fade" id="aboutAdminModal" tabindex="-1" role="dialog" aria-labelledby="aboutAdminModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="aboutAdminModalLabel">About Us</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="mb-2">Car Rental System admin panel.</p>
        <p class="mb-0"><b>Features:</b> Manage cars, customers, and rentals.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>

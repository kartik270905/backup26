<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit;
}

include 'db_connect.php';
require_once 'app_helpers.php';

$stats = [
    'totalCars' => 0,
    'availableCars' => 0,
    'totalCustomers' => 0,
    'totalRentals' => 0,
    'activeRentals' => 0,
    'revenue' => 0,
];
$latestRentals = [];

try {
    $countCommand = static function (string $collection, array $filter = []) {
        return new MongoDB\Driver\Command([
            'count' => $collection,
            'query' => empty($filter) ? (object) [] : $filter,
        ]);
    };

    $stats['totalCars'] = (int) ($manager->executeCommand($db, $countCommand('cars'))->toArray()[0]->n ?? 0);
    $stats['availableCars'] = (int) ($manager->executeCommand($db, $countCommand('cars', ['is_available' => ['$in' => [true, 1, '1']]]))->toArray()[0]->n ?? 0);
    $stats['totalCustomers'] = (int) ($manager->executeCommand($db, $countCommand('customers'))->toArray()[0]->n ?? 0);
    $stats['totalRentals'] = (int) ($manager->executeCommand($db, $countCommand('rentals'))->toArray()[0]->n ?? 0);
    $stats['activeRentals'] = (int) ($manager->executeCommand($db, $countCommand('rentals', ['status' => 'active']))->toArray()[0]->n ?? 0);

    $revenueCommand = new MongoDB\Driver\Command([
        'aggregate' => 'rentals',
        'pipeline' => [
            ['$match' => ['status' => ['$in' => ['paid', 'completed']]]],
            ['$group' => ['_id' => null, 'total' => ['$sum' => '$total_cost']]],
        ],
        'cursor' => new stdClass(),
    ]);
    $revenueResult = $manager->executeCommand($db, $revenueCommand)->toArray();
    $stats['revenue'] = isset($revenueResult[0]->total) ? mongoNumericToFloat($revenueResult[0]->total) : 0;

    $query = new MongoDB\Driver\Query((object) [], [
        'sort' => ['created_at' => -1],
        'limit' => 5,
    ]);
    $rentalDocs = $manager->executeQuery("$db.rentals", $query)->toArray();

    $carMap = fetchDocumentsByIds($manager, "$db.cars", array_map(static function ($rental) {
        return $rental->car_id ?? null;
    }, $rentalDocs));
    $customerMap = fetchDocumentsByIds($manager, "$db.customers", array_map(static function ($rental) {
        return $rental->customer_id ?? null;
    }, $rentalDocs));

    foreach ($rentalDocs as $rental) {
        $car = $carMap[(string) toFlexibleMongoId($rental->car_id ?? null)] ?? null;
        $customer = $customerMap[(string) toFlexibleMongoId($rental->customer_id ?? null)] ?? null;

        $latestRentals[] = [
            'id' => shortMongoId($rental->_id),
            'photo' => $car->photo ?? '',
            'car_name' => trim(($car->brand ?? 'Unknown') . ' ' . ($car->model ?? 'Car')),
            'customer_name' => $customer->name ?? 'Unknown',
            'start_date' => mongoDateToString($rental->start_date ?? null),
            'end_date' => mongoDateToString($rental->end_date ?? null),
            'status' => normalizedRentalStatus($rental->status ?? 'unknown'),
            'total_cost' => mongoNumericToFloat($rental->total_cost ?? 0),
        ];
    }
} catch (Exception $e) {
    die('Database Error: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="experience.css">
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
    <a href="dashboard.php" class="brand-link"><span class="brand-text font-weight-light">Car Rental Admin</span></a>
    <div class="sidebar">
      <nav class="mt-2">
        <ul class="nav nav-pills nav-sidebar flex-column">
          <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="nav-icon fas fa-tachometer-alt"></i><p>Dashboard</p></a></li>
          <li class="nav-item"><a href="manage_cars.php" class="nav-link"><i class="nav-icon fas fa-car"></i><p>Manage Cars</p></a></li>
          <li class="nav-item"><a href="manage_customers.php" class="nav-link"><i class="nav-icon fas fa-users"></i><p>Manage Customers</p></a></li>
          <li class="nav-item"><a href="manage_rentals.php" class="nav-link"><i class="nav-icon fas fa-file-contract"></i><p>Manage Rentals</p></a></li>
          <li class="nav-header">Support</li>
          <li class="nav-item"><a href="#" data-toggle="modal" data-target="#aboutAdminModal" class="nav-link"><i class="nav-icon fas fa-info-circle"></i><p>About Us</p></a></li>
        </ul>
      </nav>
    </div>
  </aside>

  <div class="content-wrapper">
    <div class="content">
      <div class="container-fluid dashboard-shell">
        <section class="dashboard-hero">
          <div>
            <span class="brand-pill"><i class="fas fa-compass"></i> Operations Overview</span>
            <h2 class="mt-3 mb-3">Keep the fleet moving and the numbers clear.</h2>
            <p>Jump straight into the busiest admin workflows, watch live rental activity, and keep availability, customers, and revenue in one view.</p>
            <div class="dashboard-actions">
              <a href="manage_cars.php" class="quick-link"><i class="fas fa-car-side"></i> Review Fleet</a>
              <a href="manage_customers.php" class="quick-link"><i class="fas fa-user-group"></i> Customers</a>
              <a href="manage_rentals.php" class="quick-link"><i class="fas fa-file-circle-check"></i> Rentals</a>
            </div>
          </div>
          <div class="hero-side-panel">
            <div class="meta-label">Collected Revenue</div>
            <div class="meta-value"><?= formatCurrency($stats['revenue']) ?></div>
            <div class="meta-label">Fleet Availability</div>
            <div class="meta-value"><?= $stats['availableCars'] ?>/<?= $stats['totalCars'] ?></div>
            <div class="meta-label">Open Rentals</div>
            <div class="meta-value mb-0"><?= $stats['activeRentals'] ?></div>
          </div>
        </section>

        <div class="row kpi-grid">
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="kpi-card">
              <div class="kpi-icon icon-ocean"><i class="fas fa-car"></i></div>
              <div class="kpi-label">Fleet Size</div>
              <div class="kpi-value"><?= $stats['totalCars'] ?></div>
              <div class="text-muted">Cars currently stored in MongoDB.</div>
            </div>
          </div>
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="kpi-card">
              <div class="kpi-icon icon-emerald"><i class="fas fa-key"></i></div>
              <div class="kpi-label">Available Now</div>
              <div class="kpi-value"><?= $stats['availableCars'] ?></div>
              <div class="text-muted">Ready to be booked immediately.</div>
            </div>
          </div>
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="kpi-card">
              <div class="kpi-icon icon-sun"><i class="fas fa-users"></i></div>
              <div class="kpi-label">Customers</div>
              <div class="kpi-value"><?= $stats['totalCustomers'] ?></div>
              <div class="text-muted">Registered customer records.</div>
            </div>
          </div>
          <div class="col-lg-3 col-md-6 mb-4">
            <div class="kpi-card">
              <div class="kpi-icon icon-ink"><i class="fas fa-file-contract"></i></div>
              <div class="kpi-label">Total Rentals</div>
              <div class="kpi-value"><?= $stats['totalRentals'] ?></div>
              <div class="text-muted">All rental documents in the system.</div>
            </div>
          </div>
        </div>

        <section class="card-surface">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
            <div>
              <span class="section-pill"><i class="fas fa-clock-rotate-left"></i> Latest Activity</span>
              <h5 class="mt-3 mb-1">Newest rental records</h5>
              <p class="text-muted mb-0">A quick view of the most recent bookings with customer and fleet context.</p>
            </div>
            <span class="summary-pill"><i class="fas fa-signal"></i> Active now: <?= $stats['activeRentals'] ?></span>
          </div>

          <div class="table-responsive">
            <table class="table table-borderless align-middle">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Vehicle</th>
                  <th>Customer</th>
                  <th>Schedule</th>
                  <th>Total</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($latestRentals as $rental): ?>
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
                    <td><strong>#<?= h($rental['id']) ?></strong></td>
                    <td>
                      <div class="d-flex align-items-center gap-3">
                        <img src="<?= $rental['photo'] !== '' ? h($rental['photo']) : 'uploads/no-image.png' ?>" class="table-photo" alt="Car photo">
                        <div>
                          <div class="fw-bold"><?= h($rental['car_name']) ?></div>
                          <small class="text-muted">Latest booking in queue</small>
                        </div>
                      </div>
                    </td>
                    <td><?= h($rental['customer_name']) ?></td>
                    <td>
                      <div><?= h($rental['start_date']) ?></div>
                      <small class="text-muted">to <?= h($rental['end_date']) ?></small>
                    </td>
                    <td><?= formatCurrency($rental['total_cost']) ?></td>
                    <td><span class="badge badge-<?= $badge ?> px-3 py-2"><?= h(ucfirst($rental['status'])) ?></span></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($latestRentals)): ?>
                  <tr>
                    <td colspan="6">
                      <div class="empty-state">
                        <i class="fas fa-folder-open"></i>
                        <div class="fw-bold mb-1">No rentals found yet</div>
                        <div>Once new bookings come in, they’ll appear here.</div>
                      </div>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </section>
      </div>
    </div>
  </div>

  <footer class="main-footer text-center"><strong>Car Rental System</strong> - Admin Panel</footer>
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

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
</body>
</html>

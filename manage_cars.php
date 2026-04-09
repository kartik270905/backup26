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
        redirectTo('manage_cars.php');
    }

    $action = $_POST['action'] ?? '';
    $idStr = $_POST['id'] ?? '';
    $docId = toFlexibleMongoId($idStr);

    try {
        if ($action === 'delete') {
            if ($docId === null) {
                setFlashMessage('danger', 'Invalid car selected.');
            } else {
                $rentalCountCommand = new MongoDB\Driver\Command([
                    'count' => 'rentals',
                    'query' => ['car_id' => $docId],
                ]);
                $rentalCountResult = $manager->executeCommand($db, $rentalCountCommand)->toArray();
                $rentalCount = (int) ($rentalCountResult[0]->n ?? 0);

                if ($rentalCount > 0) {
                    setFlashMessage('warning', 'This car has rental history and cannot be deleted.');
                } else {
                    $bulk = new MongoDB\Driver\BulkWrite();
                    $bulk->delete(['_id' => $docId]);
                    $manager->executeBulkWrite("$db.cars", $bulk);
                    setFlashMessage('success', 'Car deleted successfully.');
                }
            }
        } elseif ($action === 'add' || $action === 'edit') {
            $brand = normalizeText($_POST['brand'] ?? '');
            $model = normalizeText($_POST['model'] ?? '');
            $year = (int) ($_POST['year'] ?? 0);
            $price = (float) ($_POST['price_per_day'] ?? 0);
            $plate = strtoupper(normalizeText($_POST['number_plate'] ?? ''));
            $transmission = normalizeText($_POST['transmission'] ?? '');
            $fuelType = normalizeText($_POST['fuel_type'] ?? '');
            $isAvailable = isset($_POST['is_available']);

            if ($brand === '' || $model === '' || $plate === '') {
                throw new RuntimeException('Brand, model, and number plate are required.');
            }
            if ($year < 1990 || $year > ((int) date('Y') + 1)) {
                throw new RuntimeException('Please enter a valid model year.');
            }
            if ($price <= 0) {
                throw new RuntimeException('Price per day must be greater than zero.');
            }
            if ($action === 'edit' && $docId === null) {
                throw new RuntimeException('Invalid car selected for editing.');
            }

            $duplicatePlateFilter = ['number_plate' => $plate];
            if ($action === 'edit') {
                $duplicatePlateFilter['_id'] = ['$ne' => $docId];
            }
            $duplicatePlate = $manager->executeQuery(
                "$db.cars",
                new MongoDB\Driver\Query($duplicatePlateFilter, ['limit' => 1])
            )->toArray();
            if (!empty($duplicatePlate)) {
                throw new RuntimeException('That number plate is already assigned to another car.');
            }

            [$uploaded, $photoPath, $uploadError] = storeUploadedImage($_FILES['photo'] ?? []);
            if (!$uploaded) {
                throw new RuntimeException($uploadError ?: 'Photo upload failed.');
            }

            $data = [
                'brand' => $brand,
                'model' => $model,
                'year' => $year,
                'price_per_day' => $price,
                'number_plate' => $plate,
                'transmission' => $transmission,
                'fuel_type' => $fuelType,
                'is_available' => $isAvailable,
                'updated_at' => new MongoDB\BSON\UTCDateTime(),
            ];
            if ($photoPath !== null) {
                $data['photo'] = $photoPath;
            }

            $bulk = new MongoDB\Driver\BulkWrite();
            if ($action === 'add') {
                $data['created_at'] = new MongoDB\BSON\UTCDateTime();
                $bulk->insert($data);
                $manager->executeBulkWrite("$db.cars", $bulk);
                setFlashMessage('success', 'Car added successfully.');
            } else {
                $bulk->update(['_id' => $docId], ['$set' => $data]);
                $manager->executeBulkWrite("$db.cars", $bulk);
                setFlashMessage('success', 'Car updated successfully.');
            }
        } else {
            setFlashMessage('danger', 'Unsupported action requested.');
        }
    } catch (RuntimeException $e) {
        setFlashMessage('danger', $e->getMessage());
    } catch (Exception $e) {
        error_log('Car Save Error: ' . $e->getMessage());
        setFlashMessage('danger', 'Car changes could not be saved.');
    }

    redirectTo('manage_cars.php');
}

ensureCsrfToken();
$flashMessages = consumeFlashMessages();

try {
    $query = new MongoDB\Driver\Query((object) [], ['sort' => ['created_at' => -1]]);
    $carsCursor = $manager->executeQuery("$db.cars", $query);
    $cars = $carsCursor->toArray();
} catch (Exception $e) {
    error_log('Car Fetch Error: ' . $e->getMessage());
    $cars = [];
    if (empty($flashMessages)) {
        $flashMessages[] = ['type' => 'danger', 'message' => 'Unable to load cars right now.'];
    }
}

$carStats = [
    'total' => count($cars),
    'available' => 0,
    'automatic' => 0,
    'averagePrice' => 0,
];
$priceSum = 0;
foreach ($cars as $car) {
    if (!empty($car->is_available)) {
        $carStats['available']++;
    }
    if (($car->transmission ?? '') === 'Automatic') {
        $carStats['automatic']++;
    }
    $priceSum += mongoNumericToFloat($car->price_per_day ?? 0);
}
if ($carStats['total'] > 0) {
    $carStats['averagePrice'] = $priceSum / $carStats['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Cars - MongoDB</title>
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
          <li class="nav-item"><a href="manage_cars.php" class="nav-link active"><i class="nav-icon fas fa-car"></i><p>Manage Cars</p></a></li>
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
      <div class="container-fluid page-shell">
        <section class="page-hero">
          <div class="page-hero-grid">
            <div>
              <span class="brand-pill"><i class="fas fa-car-side"></i> Fleet Manager</span>
              <h2>Keep the inventory sharp, available, and easy to manage.</h2>
              <p>Update vehicle details, pricing, and availability from one cleaner workspace built for fast admin actions.</p>
            </div>
            <div class="page-hero-metrics">
              <div class="page-hero-metric"><strong><?= $carStats['total'] ?></strong><span>Total Cars</span></div>
              <div class="page-hero-metric"><strong><?= $carStats['available'] ?></strong><span>Available</span></div>
              <div class="page-hero-metric"><strong><?= formatCurrency($carStats['averagePrice']) ?></strong><span>Avg / Day</span></div>
            </div>
          </div>
        </section>

        <?php foreach ($flashMessages as $message): ?>
          <div class="alert alert-<?= h($message['type']) ?>"><?= h($message['message']) ?></div>
        <?php endforeach; ?>

        <div class="card card-outline card-primary surface-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span class="font-weight-bold">Fleet Inventory</span>
            <button class="btn btn-success" data-toggle="modal" data-target="#carModal" onclick="openAddCarModal()"><i class="fas fa-plus"></i> Add Car</button>
          </div>
          <div class="card-body table-responsive surface-card-body">
            <table class="table table-bordered table-hover">
              <thead class="thead-dark"><tr><th>ID</th><th>Photo</th><th>Car</th><th>Details</th><th>Price/Day</th><th>Status</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($cars as $car): ?>
                  <?php $isAvailable = !empty($car->is_available); ?>
                  <tr>
                    <td><?= h(shortMongoId($car->_id)) ?></td>
                    <td>
                      <img src="<?= !empty($car->photo) ? h($car->photo) : 'uploads/no-image.png' ?>" class="thumb-image">
                    </td>
                    <td>
                      <strong><?= h(($car->brand ?? '') . ' ' . ($car->model ?? '')) ?></strong><br>
                      <small class="text-muted"><?= h($car->number_plate ?? '') ?></small>
                    </td>
                    <td>
                      <div>Year: <?= h($car->year ?? '') ?></div>
                      <div>Transmission: <?= h($car->transmission ?? 'Not set') ?></div>
                      <div>Fuel: <?= h($car->fuel_type ?? 'Not set') ?></div>
                    </td>
                    <td><?= formatCurrency($car->price_per_day ?? 0) ?></td>
                    <td><span class="badge badge-<?= $isAvailable ? 'success' : 'secondary' ?>"><?= $isAvailable ? 'Available' : 'Unavailable' ?></span></td>
                    <td>
                      <button
                        type="button"
                        class="btn btn-sm btn-primary"
                        data-toggle="modal"
                        data-target="#carModal"
                        data-id="<?= h((string) $car->_id) ?>"
                        data-brand="<?= h($car->brand ?? '') ?>"
                        data-model="<?= h($car->model ?? '') ?>"
                        data-year="<?= h($car->year ?? '') ?>"
                        data-price="<?= h((string) mongoNumericToFloat($car->price_per_day ?? 0)) ?>"
                        data-plate="<?= h($car->number_plate ?? '') ?>"
                        data-transmission="<?= h($car->transmission ?? '') ?>"
                        data-fuel="<?= h($car->fuel_type ?? '') ?>"
                        data-available="<?= $isAvailable ? '1' : '0' ?>"
                        onclick="openEditCarModal(this)"
                      >
                        Edit
                      </button>
                      <form method="post" class="d-inline">
                        <?= csrfInput() ?>
                        <input type="hidden" name="id" value="<?= h((string) $car->_id) ?>">
                        <button name="action" value="delete" class="btn btn-sm btn-danger" onclick="return confirm('Delete this car?')">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($cars)): ?>
                  <tr><td colspan="7" class="text-center">No cars found</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="carModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
      <form method="post" enctype="multipart/form-data">
        <div class="modal-header bg-primary text-white"><h5 class="modal-title" id="carModalTitle">Add Car</h5><button class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
          <?= csrfInput() ?>
          <input type="hidden" name="id" id="carId">
          <input type="hidden" name="action" id="carAction" value="add">
          <div class="form-group"><label>Brand</label><input type="text" name="brand" id="carBrand" class="form-control" required></div>
          <div class="form-group"><label>Model</label><input type="text" name="model" id="carModel" class="form-control" required></div>
          <div class="form-row">
            <div class="form-group col-md-6"><label>Year</label><input type="number" name="year" id="carYear" class="form-control" min="1990" max="<?= h((string) ((int) date('Y') + 1)) ?>" required></div>
            <div class="form-group col-md-6"><label>Price/Day</label><input type="number" name="price_per_day" id="carPrice" class="form-control" min="1" step="0.01" required></div>
          </div>
          <div class="form-group"><label>Number Plate</label><input type="text" name="number_plate" id="carPlate" class="form-control" required></div>
          <div class="form-row">
            <div class="form-group col-md-6">
              <label>Transmission</label>
              <select name="transmission" id="carTransmission" class="form-control">
                <option value="">Select transmission</option>
                <option value="Automatic">Automatic</option>
                <option value="Manual">Manual</option>
              </select>
            </div>
            <div class="form-group col-md-6">
              <label>Fuel Type</label>
              <select name="fuel_type" id="carFuelType" class="form-control">
                <option value="">Select fuel type</option>
                <option value="Petrol">Petrol</option>
                <option value="Diesel">Diesel</option>
                <option value="Electric">Electric</option>
                <option value="Hybrid">Hybrid</option>
              </select>
            </div>
          </div>
          <div class="form-group form-check">
            <input type="checkbox" name="is_available" id="carAvailable" class="form-check-input" checked>
            <label class="form-check-label" for="carAvailable">Available for booking</label>
          </div>
          <div class="form-group">
            <label>Photo</label>
            <input type="file" name="photo" class="form-control-file" accept=".jpg,.jpeg,.png,.gif,.webp">
            <small class="form-text text-muted">Accepted formats: JPG, PNG, GIF, WEBP. Max size 5 MB.</small>
          </div>
        </div>
        <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Changes</button></div>
      </form>
    </div></div>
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
</div>

<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script>
function openAddCarModal() {
  $('#carModalTitle').text('Add Car');
  $('#carId').val('');
  $('#carAction').val('add');
  $('#carAvailable').prop('checked', true);
}

function openEditCarModal(button) {
  const data = $(button).data();
  $('#carModalTitle').text('Edit Car');
  $('#carId').val(data.id);
  $('#carBrand').val(data.brand);
  $('#carModel').val(data.model);
  $('#carYear').val(data.year);
  $('#carPrice').val(data.price);
  $('#carPlate').val(data.plate);
  $('#carTransmission').val(data.transmission);
  $('#carFuelType').val(data.fuel);
  $('#carAvailable').prop('checked', String(data.available) === '1');
  $('#carAction').val('edit');
}

$('#carModal').on('hidden.bs.modal', function(){
  $(this).find('form')[0].reset();
  openAddCarModal();
});
</script>
</body>
</html>

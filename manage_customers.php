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
        redirectTo('manage_customers.php');
    }

    $action = $_POST['action'] ?? '';
    $idStr = $_POST['id'] ?? '';
    $docId = toFlexibleMongoId($idStr);

    try {
        if ($action === 'delete') {
            if ($docId === null) {
                setFlashMessage('danger', 'Invalid customer selected.');
            } else {
                $rentalCountCommand = new MongoDB\Driver\Command([
                    'count' => 'rentals',
                    'query' => ['customer_id' => $docId],
                ]);
                $rentalCountResult = $manager->executeCommand($db, $rentalCountCommand)->toArray();
                $rentalCount = (int) ($rentalCountResult[0]->n ?? 0);

                if ($rentalCount > 0) {
                    setFlashMessage('warning', 'This customer has rental history and cannot be deleted.');
                } else {
                    $bulk = new MongoDB\Driver\BulkWrite();
                    $bulk->delete(['_id' => $docId]);
                    $manager->executeBulkWrite("$db.customers", $bulk);
                    setFlashMessage('success', 'Customer deleted successfully.');
                }
            }
        } elseif ($action === 'add' || $action === 'edit') {
            $name = normalizeText($_POST['name'] ?? '');
            $email = normalizeEmail($_POST['email'] ?? '');
            $phone = normalizeText($_POST['phone'] ?? '');
            $licenseNo = strtoupper(normalizeText($_POST['license_no'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');

            if ($name === '' || $email === '' || $phone === '' || $licenseNo === '') {
                throw new RuntimeException('Name, email, phone, and license are required.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException('Please enter a valid email address.');
            }
            if ($action === 'add' && strlen($password) < 6) {
                throw new RuntimeException('New customers need a password with at least 6 characters.');
            }
            if ($action === 'edit' && $docId === null) {
                throw new RuntimeException('Invalid customer selected for editing.');
            }

            $duplicateEmailFilter = ['email' => $email];
            $duplicateLicenseFilter = ['license_no' => $licenseNo];
            if ($action === 'edit') {
                $duplicateEmailFilter['_id'] = ['$ne' => $docId];
                $duplicateLicenseFilter['_id'] = ['$ne' => $docId];
            }

            $duplicateEmail = $manager->executeQuery(
                "$db.customers",
                new MongoDB\Driver\Query($duplicateEmailFilter, ['limit' => 1])
            )->toArray();
            if (!empty($duplicateEmail)) {
                throw new RuntimeException('That email address is already registered.');
            }

            $duplicateLicense = $manager->executeQuery(
                "$db.customers",
                new MongoDB\Driver\Query($duplicateLicenseFilter, ['limit' => 1])
            )->toArray();
            if (!empty($duplicateLicense)) {
                throw new RuntimeException('That license number is already in use.');
            }

            $data = [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'license_no' => $licenseNo,
                'updated_at' => new MongoDB\BSON\UTCDateTime(),
            ];

            if ($password !== '') {
                $data['password'] = hashPasswordForStorage($password);
            }

            $bulk = new MongoDB\Driver\BulkWrite();
            if ($action === 'add') {
                if (!isset($data['password'])) {
                    throw new RuntimeException('Password is required for new customers.');
                }
                $data['created_at'] = new MongoDB\BSON\UTCDateTime();
                $bulk->insert($data);
                $manager->executeBulkWrite("$db.customers", $bulk);
                setFlashMessage('success', 'Customer added successfully.');
            } else {
                $bulk->update(['_id' => $docId], ['$set' => $data]);
                $manager->executeBulkWrite("$db.customers", $bulk);
                setFlashMessage('success', 'Customer updated successfully.');
            }
        } else {
            setFlashMessage('danger', 'Unsupported action requested.');
        }
    } catch (RuntimeException $e) {
        setFlashMessage('danger', $e->getMessage());
    } catch (Exception $e) {
        error_log('MongoDB Error: ' . $e->getMessage());
        setFlashMessage('danger', 'Customer changes could not be saved.');
    }

    redirectTo('manage_customers.php');
}

ensureCsrfToken();
$flashMessages = consumeFlashMessages();

try {
    $query = new MongoDB\Driver\Query((object) [], ['sort' => ['created_at' => -1]]);
    $cursor = $manager->executeQuery("$db.customers", $query);
    $customers = $cursor->toArray();
} catch (Exception $e) {
    error_log('Customer Fetch Error: ' . $e->getMessage());
    $customers = [];
    if (empty($flashMessages)) {
        $flashMessages[] = ['type' => 'danger', 'message' => 'Unable to load customers right now.'];
    }
}

$customerStats = [
    'total' => count($customers),
    'withLicense' => 0,
    'recent' => 0,
];
$cutoff = strtotime('-30 days');
foreach ($customers as $customer) {
    if (!empty($customer->license_no)) {
        $customerStats['withLicense']++;
    }
    $createdAt = isset($customer->created_at) ? strtotime(mongoDateToString($customer->created_at)) : false;
    if ($createdAt && $createdAt >= $cutoff) {
        $customerStats['recent']++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Manage Customers - MongoDB</title>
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
          <li class="nav-item"><a href="manage_customers.php" class="nav-link active"><i class="nav-icon fas fa-users"></i><p>Manage Customers</p></a></li>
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
              <span class="brand-pill"><i class="fas fa-users"></i> Customer Hub</span>
              <h2>Keep customer records clean, complete, and ready for bookings.</h2>
              <p>Review contact details, license records, and account updates in a layout that makes support work faster.</p>
            </div>
            <div class="page-hero-metrics">
              <div class="page-hero-metric"><strong><?= $customerStats['total'] ?></strong><span>Total Customers</span></div>
              <div class="page-hero-metric"><strong><?= $customerStats['withLicense'] ?></strong><span>With License</span></div>
              <div class="page-hero-metric"><strong><?= $customerStats['recent'] ?></strong><span>Last 30 Days</span></div>
            </div>
          </div>
        </section>

        <?php foreach ($flashMessages as $message): ?>
          <div class="alert alert-<?= h($message['type']) ?>"><?= h($message['message']) ?></div>
        <?php endforeach; ?>

        <div class="card card-outline card-primary surface-card">
          <div class="card-header d-flex justify-content-between align-items-center">
            <span class="font-weight-bold">Customer Directory</span>
            <button class="btn btn-success" data-toggle="modal" data-target="#customerModal" onclick="openAddCustomerModal()"><i class="fas fa-plus"></i> Add Customer</button>
          </div>
          <div class="card-body table-responsive surface-card-body">
            <table class="table table-bordered table-hover">
              <thead class="thead-dark"><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>License</th><th>Created</th><th>Actions</th></tr></thead>
              <tbody>
                <?php foreach ($customers as $customer): ?>
                  <tr>
                    <td><?= h(shortMongoId($customer->_id)) ?></td>
                    <td><?= h($customer->name ?? '') ?></td>
                    <td><?= h($customer->email ?? '') ?></td>
                    <td><?= h($customer->phone ?? '') ?></td>
                    <td><?= h($customer->license_no ?? '') ?></td>
                    <td><?= h(mongoDateToString($customer->created_at ?? null)) ?></td>
                    <td>
                      <button
                        type="button"
                        class="btn btn-sm btn-primary"
                        data-toggle="modal"
                        data-target="#customerModal"
                        data-id="<?= h((string) $customer->_id) ?>"
                        data-name="<?= h($customer->name ?? '') ?>"
                        data-email="<?= h($customer->email ?? '') ?>"
                        data-phone="<?= h($customer->phone ?? '') ?>"
                        data-license="<?= h($customer->license_no ?? '') ?>"
                        onclick="openEditCustomerModal(this)"
                      >
                        Edit
                      </button>
                      <form method="post" class="d-inline">
                        <?= csrfInput() ?>
                        <input type="hidden" name="id" value="<?= h((string) $customer->_id) ?>">
                        <button name="action" value="delete" class="btn btn-sm btn-danger" onclick="return confirm('Delete this customer?')">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <?php if (empty($customers)): ?><tr><td colspan="7" class="text-center">No customers found</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="customerModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
      <form method="post">
        <div class="modal-header bg-primary text-white"><h5 class="modal-title" id="customerModalTitle">Add Customer</h5><button class="close" data-dismiss="modal">&times;</button></div>
        <div class="modal-body">
          <?= csrfInput() ?>
          <input type="hidden" name="id" id="custId">
          <input type="hidden" name="action" id="custAction" value="add">
          <div class="form-group"><label>Name</label><input type="text" name="name" id="custName" class="form-control" required></div>
          <div class="form-group"><label>Email</label><input type="email" name="email" id="custEmail" class="form-control" required></div>
          <div class="form-group"><label>Phone</label><input type="text" name="phone" id="custPhone" class="form-control" required></div>
          <div class="form-group"><label>License</label><input type="text" name="license_no" id="custLicense" class="form-control" required></div>
          <div class="form-group">
            <label id="custPasswordLabel">Password</label>
            <input type="password" name="password" id="custPassword" class="form-control">
            <small class="form-text text-muted" id="custPasswordHelp">Use at least 6 characters.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-dismiss="modal">Close</button>
          <button type="submit" class="btn btn-primary">Save Changes</button>
        </div>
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
function openAddCustomerModal() {
  $('#customerModalTitle').text('Add Customer');
  $('#custId').val('');
  $('#custAction').val('add');
  $('#custPassword').val('').prop('required', true);
  $('#custPasswordLabel').text('Password');
  $('#custPasswordHelp').text('Use at least 6 characters.');
}

function openEditCustomerModal(button) {
  const data = $(button).data();
  $('#customerModalTitle').text('Edit Customer');
  $('#custId').val(data.id);
  $('#custName').val(data.name);
  $('#custEmail').val(data.email);
  $('#custPhone').val(data.phone);
  $('#custLicense').val(data.license);
  $('#custPassword').val('').prop('required', false);
  $('#custAction').val('edit');
  $('#custPasswordLabel').text('New Password');
  $('#custPasswordHelp').text('Leave blank to keep the current password.');
}

$('#customerModal').on('hidden.bs.modal', function() {
  $(this).find('form')[0].reset();
  openAddCustomerModal();
});
</script>
</body>
</html>

<?php
session_start();
include 'db_connect.php';
require_once 'app_helpers.php';

if (isset($_SESSION['admin'])) {
    redirectTo('dashboard.php');
}

$error = '';
$preview = [
    'cars' => 0,
    'customers' => 0,
    'active' => 0,
];
ensureCsrfToken();

try {
    $preview['cars'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'cars',
        'query' => (object) [],
    ]))->toArray()[0]->n ?? 0);
    $preview['customers'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'customers',
        'query' => (object) [],
    ]))->toArray()[0]->n ?? 0);
    $preview['active'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'rentals',
        'query' => ['status' => 'active'],
    ]))->toArray()[0]->n ?? 0);
} catch (Exception $e) {
    error_log('Login Preview Error: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfTokenFromRequest()) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $username = normalizeText($_POST['username'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username and password are required.';
        } else {
            try {
                $query = new MongoDB\Driver\Query(['username' => $username], ['limit' => 1]);
                $adminArray = $manager->executeQuery("$db.admins", $query)->toArray();
                $admin = !empty($adminArray) ? $adminArray[0] : null;

                if ($admin && verifyStoredPassword($password, $admin->password ?? null)) {
                    if (shouldUpgradeStoredPassword($admin->password ?? null)) {
                        $bulk = new MongoDB\Driver\BulkWrite();
                        $bulk->update(['_id' => $admin->_id], ['$set' => ['password' => hashPasswordForStorage($password)]]);
                        $manager->executeBulkWrite("$db.admins", $bulk);
                    }

                    $_SESSION['admin'] = (string) $admin->username;
                    redirectTo('dashboard.php');
                } else {
                    $error = 'Invalid credentials';
                }
            } catch (MongoDB\Driver\Exception\Exception $e) {
                $error = 'Login error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="experience.css">
</head>
<body class="experience-page">
    <div class="container experience-shell">
        <div class="experience-stage">
            <section class="experience-hero">
                <span class="brand-pill"><i class="fas fa-shield-halved"></i> Admin Access</span>
                <h1>Run the car rental platform from one calm, focused workspace.</h1>
                <p>Track live bookings, manage the fleet, and keep customer operations moving without digging through cluttered screens.</p>
                <div class="dashboard-actions">
                    <span class="quick-link"><i class="fas fa-car-side"></i> Fleet control</span>
                    <span class="quick-link"><i class="fas fa-users"></i> Customer oversight</span>
                    <span class="quick-link"><i class="fas fa-database"></i> MongoDB native</span>
                </div>
                <div class="hero-metrics">
                    <div class="hero-metric">
                        <strong><?= $preview['cars'] ?></strong>
                        <span>Cars in inventory</span>
                    </div>
                    <div class="hero-metric">
                        <strong><?= $preview['customers'] ?></strong>
                        <span>Registered customers</span>
                    </div>
                    <div class="hero-metric">
                        <strong><?= $preview['active'] ?></strong>
                        <span>Active rentals today</span>
                    </div>
                </div>
            </section>

            <section class="login-panel">
                <span class="section-pill"><i class="fas fa-lock"></i> Secure Sign In</span>
                <h3 class="mt-3 mb-2">Welcome back</h3>
                <p class="text-muted mb-4">Use your admin account to access the control room and monitor day-to-day operations.</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger rounded-4"><?= h($error) ?></div>
                <?php endif; ?>

                <form method="post" class="d-grid gap-3">
                    <?= csrfInput() ?>
                    <div>
                        <label class="form-label">Username</label>
                        <input name="username" class="form-control" placeholder="Enter username" value="<?= h($_POST['username'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label class="form-label">Password</label>
                        <input name="password" type="password" class="form-control" placeholder="Enter password" required>
                    </div>
                    <button class="primary-action" type="submit"><i class="fas fa-arrow-right-to-bracket"></i> Login to Dashboard</button>
                </form>

                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 text-muted small">
                        <span><i class="fas fa-circle-check text-success me-1"></i> Passwords auto-upgrade to hashed storage</span>
                        <span><i class="fas fa-bolt text-warning me-1"></i> Fast MongoDB-backed admin panel</span>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
</body>
</html>

<?php
session_start();
include '../db_connect.php';
require_once '../app_helpers.php';

if (isset($_SESSION['user_id'])) {
    redirectTo('dashboard.php');
}

$error = '';
$preview = [
    'cars' => 0,
    'active' => 0,
    'customers' => 0,
];
ensureCsrfToken();

try {
    $preview['cars'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'cars',
        'query' => ['is_available' => ['$in' => [true, 1, '1']]],
    ]))->toArray()[0]->n ?? 0);
    $preview['active'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'rentals',
        'query' => ['status' => 'active'],
    ]))->toArray()[0]->n ?? 0);
    $preview['customers'] = (int) ($manager->executeCommand($db, new MongoDB\Driver\Command([
        'count' => 'customers',
        'query' => (object) [],
    ]))->toArray()[0]->n ?? 0);
} catch (Exception $e) {
    error_log('Customer Login Preview Error: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfTokenFromRequest()) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $email = normalizeEmail($_POST['email'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Email and password are required.';
        } else {
            try {
                $query = new MongoDB\Driver\Query(['email' => $email], ['limit' => 1]);
                $users = $manager->executeQuery("$db.customers", $query)->toArray();
                $user = $users[0] ?? null;

                if ($user && verifyStoredPassword($password, $user->password ?? null)) {
                    if (shouldUpgradeStoredPassword($user->password ?? null)) {
                        $bulk = new MongoDB\Driver\BulkWrite();
                        $bulk->update(
                            ['_id' => $user->_id],
                            ['$set' => ['password' => hashPasswordForStorage($password), 'updated_at' => new MongoDB\BSON\UTCDateTime()]]
                        );
                        $manager->executeBulkWrite("$db.customers", $bulk);
                    }

                    $_SESSION['user_id'] = (string) $user->_id;
                    $_SESSION['user_name'] = (string) ($user->name ?? 'Customer');
                    redirectTo('dashboard.php');
                } else {
                    $error = 'Invalid email or password';
                }
            } catch (Exception $e) {
                $error = 'Database Error: ' . $e->getMessage();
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
    <title>User Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../experience.css">
</head>
<body class="experience-page">
    <div class="container experience-shell">
        <div class="experience-stage">
            <section class="experience-hero">
                <span class="brand-pill"><i class="fas fa-road"></i> Customer Access</span>
                <h1>Book your next ride with a calmer, faster rental flow.</h1>
                <p>Browse available vehicles, track your bookings, and manage your account from one smoother customer area.</p>
                <div class="dashboard-actions">
                    <span class="quick-link"><i class="fas fa-car"></i> Available cars</span>
                    <span class="quick-link"><i class="fas fa-credit-card"></i> Simple payments</span>
                    <span class="quick-link"><i class="fas fa-history"></i> Booking history</span>
                </div>
                <div class="hero-metrics">
                    <div class="hero-metric">
                        <strong><?= $preview['cars'] ?></strong>
                        <span>Cars ready to book</span>
                    </div>
                    <div class="hero-metric">
                        <strong><?= $preview['active'] ?></strong>
                        <span>Trips currently active</span>
                    </div>
                    <div class="hero-metric">
                        <strong><?= $preview['customers'] ?></strong>
                        <span>Drivers already joined</span>
                    </div>
                </div>
            </section>

            <section class="login-panel">
                <span class="section-pill"><i class="fas fa-user-check"></i> Customer Sign In</span>
                <h3 class="mt-3 mb-2">Welcome back</h3>
                <p class="text-muted mb-4">Sign in to book a car, review your rental history, and update your profile details.</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= h($error) ?></div>
                <?php endif; ?>

                <form method="post" class="d-grid gap-3">
                    <?= csrfInput() ?>
                    <div>
                        <label class="form-label">Email Address</label>
                        <input name="email" type="email" class="form-control" placeholder="Enter email" value="<?= h($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label class="form-label">Password</label>
                        <input name="password" type="password" class="form-control" placeholder="Enter password" required>
                    </div>
                    <button class="primary-action" type="submit"><i class="fas fa-arrow-right-to-bracket"></i> Sign In</button>
                </form>

                <p class="mt-4 text-center mb-0 mini-note">
                    Don't have an account?
                    <a href="register.php" class="auth-link">Create one here</a>
                </p>
            </section>
        </div>
    </div>
</body>
</html>

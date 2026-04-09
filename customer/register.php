<?php
session_start();
include '../db_connect.php';
require_once '../app_helpers.php';

if (isset($_SESSION['user_id'])) {
    redirectTo('dashboard.php');
}

$error = '';
$success = '';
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
    error_log('Customer Register Preview Error: ' . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfTokenFromRequest()) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $name = normalizeText($_POST['name'] ?? '');
        $email = normalizeEmail($_POST['email'] ?? '');
        $phone = normalizeText($_POST['phone'] ?? '');
        $licenseNo = strtoupper(normalizeText($_POST['license_no'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

        if ($name === '' || $email === '' || $phone === '' || $licenseNo === '' || $password === '') {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email format.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Passwords do not match.';
        } else {
            try {
                $existingEmail = $manager->executeQuery(
                    "$db.customers",
                    new MongoDB\Driver\Query(['email' => $email], ['limit' => 1])
                )->toArray();
                if (!empty($existingEmail)) {
                    $error = 'Email already registered.';
                } else {
                    $existingLicense = $manager->executeQuery(
                        "$db.customers",
                        new MongoDB\Driver\Query(['license_no' => $licenseNo], ['limit' => 1])
                    )->toArray();

                    if (!empty($existingLicense)) {
                        $error = 'License number already registered.';
                    } else {
                        $bulk = new MongoDB\Driver\BulkWrite();
                        $bulk->insert([
                            'name' => $name,
                            'email' => $email,
                            'phone' => $phone,
                            'license_no' => $licenseNo,
                            'password' => hashPasswordForStorage($password),
                            'created_at' => new MongoDB\BSON\UTCDateTime(),
                        ]);

                        $result = $manager->executeBulkWrite("$db.customers", $bulk);
                        if ($result->getInsertedCount() > 0) {
                            $success = 'Registration successful! You can now log in.';
                            $_POST = [];
                        } else {
                            $error = 'Registration failed. Please try again.';
                        }
                    }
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
    <title>Register - Car Rental</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../experience.css">
</head>
<body class="experience-page">
    <div class="container experience-shell">
        <div class="experience-stage">
            <section class="experience-hero">
                <span class="brand-pill"><i class="fas fa-id-card"></i> Join The Platform</span>
                <h1>Create your account and start booking with confidence.</h1>
                <p>Register once to unlock booking history, faster checkout, and easier trip management on every future rental.</p>
                <div class="hero-metrics">
                    <div class="hero-metric">
                        <strong><?= $preview['cars'] ?></strong>
                        <span>Cars in the system</span>
                    </div>
                    <div class="hero-metric">
                        <strong><?= $preview['customers'] ?></strong>
                        <span>Drivers already registered</span>
                    </div>
                    <div class="hero-metric">
                        <strong><?= $preview['active'] ?></strong>
                        <span>Trips active right now</span>
                    </div>
                </div>
            </section>

            <section class="login-panel">
                <span class="section-pill"><i class="fas fa-user-plus"></i> Create Account</span>
                <h3 class="mt-3 mb-2">Start your customer profile</h3>
                <p class="text-muted mb-4">Add your details once, then browse, book, and manage future rentals more easily.</p>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= h($error) ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?= h($success) ?></div>
                <?php endif; ?>

                <form method="post" class="d-grid gap-3">
                    <?= csrfInput() ?>
                    <div>
                        <label class="form-label">Full Name</label>
                        <input name="name" class="form-control" placeholder="Enter your name" value="<?= h($_POST['name'] ?? '') ?>" required>
                    </div>
                    <div>
                        <label class="form-label">Email Address</label>
                        <input name="email" type="email" class="form-control" placeholder="example@mail.com" value="<?= h($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input name="phone" class="form-control" placeholder="Phone number" value="<?= h($_POST['phone'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mt-3 mt-md-0">
                            <label class="form-label">License No</label>
                            <input name="license_no" class="form-control" placeholder="License ID" value="<?= h($_POST['license_no'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label">Password</label>
                            <input name="password" type="password" class="form-control" placeholder="Create a password" required>
                        </div>
                        <div class="col-md-6 mt-3 mt-md-0">
                            <label class="form-label">Confirm Password</label>
                            <input name="confirm_password" type="password" class="form-control" placeholder="Repeat password" required>
                        </div>
                    </div>
                    <button class="primary-action" type="submit"><i class="fas fa-user-check"></i> Create Account</button>
                </form>

                <p class="mt-4 text-center mb-0 mini-note">
                    Already have an account?
                    <a href="index.php" class="auth-link">Log in here</a>
                </p>
            </section>
        </div>
    </div>
</body>
</html>

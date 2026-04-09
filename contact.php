<?php
session_start();
require_once 'db_connect.php';
require_once 'app_helpers.php';

if (!isset($_SESSION['user_id']) && !isset($_SESSION['admin'])) {
    header('Location: index.php');
    exit;
}

$backUrl = isset($_SESSION['admin']) ? 'dashboard.php' : 'customer/dashboard.php';
$successMessage = '';
$errorMessage = '';
$isAjax = strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
ensureCsrfToken();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfTokenFromRequest()) {
        $errorMessage = 'Security check failed. Please refresh and try again.';
    } else {
        $name = normalizeText($_POST['name'] ?? '');
        $email = normalizeEmail($_POST['email'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || $email === '' || $message === '') {
            $errorMessage = 'Please fill all fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = 'Please enter a valid email.';
        } else {
            try {
                $bulk = new MongoDB\Driver\BulkWrite();
                $bulk->insert([
                    'name' => $name,
                    'email' => $email,
                    'message' => $message,
                    'created_at' => new MongoDB\BSON\UTCDateTime(),
                ]);
                $manager->executeBulkWrite("$db.contacts", $bulk);
                $successMessage = 'Thanks! Your message has been sent.';
            } catch (Exception $e) {
                $errorMessage = 'Unable to send your message: ' . $e->getMessage();
            }
        }
    }

    if ($isAjax) {
        $ok = $errorMessage === '';
        echo json_encode([
            'success' => $ok,
            'message' => $ok ? $successMessage : ($errorMessage ?: 'Failed to send'),
        ]);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - Car Rental</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="experience.css">
</head>
<body class="hold-transition layout-top-nav experience-page">
<div class="wrapper">
    <div class="content-wrapper">
        <div class="content-header">
            <div class="container page-shell">
                <section class="page-hero">
                    <div class="page-hero-grid">
                        <div>
                            <span class="brand-pill">Support Desk</span>
                            <h2>Reach out when you need help with a booking or account issue.</h2>
                            <p>Send a message directly from the platform and we’ll keep your request in the admin support inbox.</p>
                        </div>
                    </div>
                </section>

                <h2>Contact Us</h2>

                <?php if ($successMessage): ?>
                    <div class="alert alert-success"><?= h($successMessage) ?></div>
                <?php endif; ?>

                <?php if ($errorMessage): ?>
                    <div class="alert alert-danger"><?= h($errorMessage) ?></div>
                <?php endif; ?>

                <div class="card card-outline card-primary surface-card">
                    <div class="card-body surface-card-body">
                        <form method="post">
                            <?= csrfInput() ?>
                            <div class="form-group">
                                <label>Name</label>
                                <input type="text" name="name" class="form-control" required value="<?= h($_POST['name'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email" class="form-control" required value="<?= h($_POST['email'] ?? '') ?>">
                            </div>
                            <div class="form-group">
                                <label>Message</label>
                                <textarea name="message" class="form-control" rows="5" required><?= h($_POST['message'] ?? '') ?></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary">Send Message</button>
                            <a href="<?= h($backUrl) ?>" class="btn btn-link">Back</a>
                        </form>
                    </div>
                </div>
                <p class="text-muted mt-3 mb-0">You can also email us at <b>support@carrental.com</b>.</p>
            </div>
        </div>
    </div>
</div>
</body>
</html>

<?php
session_start();
header('Content-Type: application/json');
include '../db_connect.php';
require_once '../app_helpers.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if (!verifyCsrfTokenFromRequest()) {
    echo json_encode(['success' => false, 'message' => 'Security check failed. Please refresh and try again.']);
    exit;
}

$customerId = toFlexibleMongoId($_SESSION['user_id']);
$rentalId = toFlexibleMongoId($_POST['rental_id'] ?? '');

if ($rentalId === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid rental ID']);
    exit;
}

try {
    $bulk = new MongoDB\Driver\BulkWrite();
    $bulk->update(
        [
            '_id' => $rentalId,
            'customer_id' => $customerId,
            'status' => 'active',
        ],
        [
            '$set' => [
                'status' => 'paid',
                'payment_confirmed_at' => new MongoDB\BSON\UTCDateTime(),
                'updated_at' => new MongoDB\BSON\UTCDateTime(),
            ]
        ]
    );

    $result = $manager->executeBulkWrite("$db.rentals", $bulk);

    if ($result->getModifiedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Payment confirmed successfully!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Unable to update payment status. It may already be processed.']);
    }
} catch (Exception $e) {
    error_log('Payment Error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server Error: ' . $e->getMessage()]);
}
?>

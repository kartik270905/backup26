<?php
session_start();
header('Content-Type: application/json');

// 1. Include Native Connection (defines $manager and $db)
include '../db_connect.php';
require_once '../id_utils.php';

// --- Auth check ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Get IDs from POST and Session
$rental_id_str   = $_POST['rental_id'] ?? '';
$customer_id_str = $_SESSION['user_id'];

if (empty($rental_id_str)) {
    echo json_encode(['success' => false, 'message' => 'Invalid rental ID']);
    exit;
}

try {
    // 2. Convert IDs safely for both numeric seed IDs and ObjectId docs.
    $rental_oid = toFlexibleMongoId($rental_id_str);
    $cust_oid   = toFlexibleMongoId($customer_id_str);

    // 3. Prepare Update Logic
    $bulk = new MongoDB\Driver\BulkWrite;

    // Filter: ID must match AND it must belong to this customer AND be 'active'
    $filter = [
        '_id'         => $rental_oid,
        'customer_id' => $cust_oid,
        'status'      => 'active'
    ];

    // Action: Set payment_status to 'paid' and add a timestamp
    $update = [
        '$set' => [
            'payment_status' => 'paid',
            'paid_at'        => new MongoDB\BSON\UTCDateTime() 
        ]
    ];

    $bulk->update($filter, $update);

    // 4. Execute the Write
    $result = $manager->executeBulkWrite("$db.rentals", $bulk);

    if ($result->getModifiedCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'Payment completed successfully!']);
    } else {
        // This triggers if the booking is already paid or the ID didn't match
        echo json_encode(['success' => false, 'message' => 'No changes made. Booking may already be paid.']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
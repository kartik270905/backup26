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
$reason = normalizeText($_POST['reason'] ?? '');

if ($rentalId === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking ID']);
    exit;
}

try {
    $bookingQuery = new MongoDB\Driver\Query([
        '_id' => $rentalId,
        'customer_id' => $customerId,
        'status' => ['$in' => ['active', 'paid']],
    ], ['limit' => 1]);
    $bookingData = $manager->executeQuery("$db.rentals", $bookingQuery)->toArray();
    $booking = $bookingData[0] ?? null;

    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found or cannot be cancelled']);
        exit;
    }

    $carData = $manager->executeQuery("$db.cars", new MongoDB\Driver\Query(['_id' => $booking->car_id], ['limit' => 1]))->toArray();
    $car = $carData[0] ?? null;
    $userData = $manager->executeQuery("$db.customers", new MongoDB\Driver\Query(['_id' => $customerId], ['limit' => 1]))->toArray();
    $user = $userData[0] ?? null;

    $bulk = new MongoDB\Driver\BulkWrite();
    $bulk->update(
        ['_id' => $rentalId],
        ['$set' => [
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
            'updated_at' => new MongoDB\BSON\UTCDateTime(),
        ]]
    );
    $result = $manager->executeBulkWrite("$db.rentals", $bulk);

    if ($result->getModifiedCount() === 0) {
        echo json_encode(['success' => false, 'message' => 'No changes made.']);
        exit;
    }

    $customerName = $user->name ?? 'Customer';
    $customerEmail = $user->email ?? '';
    $carName = $car ? trim(($car->brand ?? '') . ' ' . ($car->model ?? '')) : 'Car';

    $subject = 'Booking Cancellation - Car Rental System';
    $message = "Hello $customerName,\n\nYour booking ($rentalId) has been cancelled.\n\nCar: $carName\nStatus: Cancelled";
    if ($reason !== '') {
        $message .= "\nReason: $reason";
    }
    $message .= "\n\nCar Rental Team";

    if ($customerEmail !== '') {
        @mail($customerEmail, $subject, $message, 'From: noreply@carrental.com');
    }

    $mailDir = __DIR__ . '/mails';
    if (!file_exists($mailDir)) {
        mkdir($mailDir, 0777, true);
    }
    file_put_contents($mailDir . '/cancel_' . time() . '.txt', "To: $customerEmail\nSubject: $subject\n\n$message");

    echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>

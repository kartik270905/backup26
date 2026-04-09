<?php
session_start();
include '../db_connect.php';
require_once '../app_helpers.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

if (!verifyCsrfTokenFromRequest()) {
    echo json_encode(['success' => false, 'message' => 'Security check failed. Please refresh and try again.']);
    exit;
}

$carId = toFlexibleMongoId($_POST['car_id'] ?? '');
$customerId = toFlexibleMongoId($_SESSION['user_id']);
$startDateString = $_POST['start_date'] ?? '';
$endDateString = $_POST['end_date'] ?? '';

$startTs = strtotime($startDateString);
$endTs = strtotime($endDateString);

if ($carId === null || $customerId === null) {
    echo json_encode(['success' => false, 'message' => 'Invalid booking request']);
    exit;
}

if (!$startTs || !$endTs || $startTs >= $endTs || $startTs < strtotime(date('Y-m-d'))) {
    echo json_encode(['success' => false, 'message' => 'Invalid dates provided']);
    exit;
}

try {
    $startBson = new MongoDB\BSON\UTCDateTime($startTs * 1000);
    $endBson = new MongoDB\BSON\UTCDateTime($endTs * 1000);
    $nowBson = new MongoDB\BSON\UTCDateTime();

    $expireBulk = new MongoDB\Driver\BulkWrite();
    $expireBulk->update(
        ['end_date' => ['$lt' => $nowBson], 'status' => 'active'],
        ['$set' => ['status' => 'completed', 'updated_at' => $nowBson]],
        ['multi' => true]
    );
    $manager->executeBulkWrite("$db.rentals", $expireBulk);

    $availabilityQuery = new MongoDB\Driver\Query([
        'car_id' => $carId,
        'status' => ['$in' => ['active', 'paid']],
        'start_date' => ['$lte' => $endBson],
        'end_date' => ['$gte' => $startBson],
    ], ['limit' => 1]);
    $existingRental = $manager->executeQuery("$db.rentals", $availabilityQuery)->toArray();
    if (!empty($existingRental)) {
        echo json_encode(['success' => false, 'message' => 'Car is already booked for these dates']);
        exit;
    }

    $carData = $manager->executeQuery("$db.cars", new MongoDB\Driver\Query(['_id' => $carId], ['limit' => 1]))->toArray();
    if (empty($carData)) {
        throw new RuntimeException('Car not found');
    }
    $car = $carData[0];

    if (isset($car->is_available) && !in_array($car->is_available, [true, 1, '1'], true)) {
        echo json_encode(['success' => false, 'message' => 'This car is currently unavailable']);
        exit;
    }

    $customerData = $manager->executeQuery("$db.customers", new MongoDB\Driver\Query(['_id' => $customerId], ['limit' => 1]))->toArray();
    $customer = $customerData[0] ?? null;

    $days = (int) ceil(($endTs - $startTs) / 86400);
    $totalCost = $days * mongoNumericToFloat($car->price_per_day ?? 0);

    $insertBulk = new MongoDB\Driver\BulkWrite();
    $insertBulk->insert([
        'car_id' => $carId,
        'customer_id' => $customerId,
        'start_date' => $startBson,
        'end_date' => $endBson,
        'total_cost' => $totalCost,
        'status' => 'active',
        'created_at' => $nowBson,
    ]);
    $manager->executeBulkWrite("$db.rentals", $insertBulk);

    if ($customer) {
        $message = 'Booking confirmed for ' . ($car->brand ?? 'Car') . ' ' . ($car->model ?? '') . '. Total: Rs ' . number_format($totalCost, 2);
        @mail($customer->email ?? '', 'Booking Confirmation', $message, 'From: noreply@carrental.com');

        $mailDir = __DIR__ . '/mails';
        if (!file_exists($mailDir)) {
            mkdir($mailDir, 0777, true);
        }
        file_put_contents($mailDir . '/booking_' . time() . '.txt', $message);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Car booked successfully!',
        'total_cost' => $totalCost,
        'days' => $days,
    ]);
} catch (RuntimeException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'System Error: ' . $e->getMessage()]);
}
?>

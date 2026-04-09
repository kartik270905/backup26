<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not authenticated']);
    exit;
}

include '../db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get form data
$customer_id = intval($_SESSION['user_id']);
$car_id = intval($_POST['car_id'] ?? 0);
$start_date = trim($_POST['start_date'] ?? '');
$end_date = trim($_POST['end_date'] ?? '');
$special_requests = trim($_POST['special_requests'] ?? '');
$insurance = isset($_POST['insurance']) ? 1 : 0;
$unlimited_miles = isset($_POST['unlimited_miles']) ? 1 : 0;

// Validation
if ($car_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid car ID']);
    exit;
}

if (empty($start_date) || empty($end_date)) {
    echo json_encode(['success' => false, 'message' => 'Start and end dates are required']);
    exit;
}

$start_date_obj = new DateTime($start_date);
$end_date_obj = new DateTime($end_date);

if ($end_date_obj <= $start_date_obj) {
    echo json_encode(['success' => false, 'message' => 'End date must be after start date']);
    exit;
}

// Check if car exists and get price
$stmt = $conn->prepare("SELECT brand, model, price_per_day FROM cars WHERE id = ?");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$car = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$car) {
    echo json_encode(['success' => false, 'message' => 'Car not found']);
    exit;
}

// Calculate rental duration
$interval = $start_date_obj->diff($end_date_obj);
$days = $interval->days + 1;

// Calculate total cost
$base_cost = $car['price_per_day'] * $days;
$insurance_cost = $insurance ? $base_cost * 0.15 : 0;
$unlimited_miles_cost = $unlimited_miles ? $base_cost * 0.10 : 0;
$total_cost = $base_cost + $insurance_cost + $unlimited_miles_cost;

// Check for car availability
$stmt = $conn->prepare("
    SELECT id FROM rentals 
    WHERE car_id = ? 
    AND status = 'active' 
    AND (
        (start_date <= ? AND end_date >= ?) OR 
        (start_date <= ? AND end_date >= ?) OR 
        (start_date >= ? AND end_date <= ?)
    )
");
$stmt->bind_param("ississi", $car_id, $end_date, $start_date, $end_date, $start_date, $start_date, $end_date);
$stmt->execute();
$conflict = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($conflict) {
    echo json_encode(['success' => false, 'message' => 'Car is not available for the selected dates']);
    exit;
}

// Check customer has no overlapping active rentals for this car
$stmt = $conn->prepare("
    SELECT id FROM rentals 
    WHERE customer_id = ? AND car_id = ? AND status = 'active'
    AND (
        (start_date <= ? AND end_date >= ?) OR 
        (start_date <= ? AND end_date >= ?)
    )
");
$stmt->bind_param("iissii", $customer_id, $car_id, $end_date, $start_date, $end_date, $start_date);
$stmt->execute();
$customer_conflict = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($customer_conflict) {
    echo json_encode(['success' => false, 'message' => 'You already have an active booking for this car']);
    exit;
}

// Insert booking
$stmt = $conn->prepare("
    INSERT INTO rentals (car_id, customer_id, start_date, end_date, total_cost, status, special_requests, insurance, unlimited_miles, created_at) 
    VALUES (?, ?, ?, ?, ?, 'active', ?, ?, ?, NOW())
");
$stmt->bind_param("iissdissi", $car_id, $customer_id, $start_date, $end_date, $total_cost, $special_requests, $insurance, $unlimited_miles);

if ($stmt->execute()) {
    $booking_id = $conn->insert_id;
    
    // Log the booking for audit
    error_log("Booking created: Customer ID $customer_id booked Car ID $car_id for $days days, Total: $$total_cost");
    
    echo json_encode([
        'success' => true, 
        'message' => 'Booking confirmed successfully!',
        'booking_id' => $booking_id,
        'car_name' => $car['brand'] . ' ' . $car['model'],
        'total_cost' => number_format($total_cost, 2),
        'days' => $days
    ]);
} else {
    error_log("Booking failed: " . $stmt->error);
    echo json_encode(['success' => false, 'message' => 'Failed to create booking. Please try again.']);
}

$stmt->close();
$conn->close();
?>
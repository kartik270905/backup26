<?php
session_start();
include '../db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$car_id = intval($_POST['car_id'] ?? 0);
$customer_id = $_SESSION['user_id'];
$start_date = $_POST['start_date'] ?? '';
$end_date   = $_POST['end_date'] ?? '';

// --- Validation ---
if (empty($start_date) || empty($end_date)) {
    echo json_encode(['success' => false, 'message' => 'Start and End dates are required']);
    exit;
}
if (!strtotime($start_date) || !strtotime($end_date)) {
    echo json_encode(['success' => false, 'message' => 'Invalid date format']);
    exit;
}
if (strtotime($start_date) < strtotime(date("Y-m-d"))) {
    echo json_encode(['success' => false, 'message' => 'Start date cannot be in the past']);
    exit;
}
if (strtotime($start_date) >= strtotime($end_date)) {
    echo json_encode(['success' => false, 'message' => 'End date must be after start date']);
    exit;
}

// --- Auto update expired rentals ---
$conn->query("UPDATE rentals SET status='completed' WHERE end_date < CURDATE() AND status='active'");

// --- Check availability ---
$stmt = $conn->prepare("
    SELECT id FROM rentals 
    WHERE car_id = ? 
    AND status = 'active' 
    AND (start_date <= ? AND end_date >= ?)
");
$stmt->bind_param("iss", $car_id, $end_date, $start_date);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    echo json_encode(['success' => false, 'message' => 'Car is already booked for these dates']);
    $stmt->close();
    exit;
}
$stmt->close();

// --- Get car details ---
$stmt = $conn->prepare("SELECT brand, model, price_per_day FROM cars WHERE id = ?");
$stmt->bind_param("i", $car_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows == 0) {
    echo json_encode(['success' => false, 'message' => 'Car not found']);
    $stmt->close();
    exit;
}
$car = $result->fetch_assoc();
$price_per_day = (float)$car['price_per_day'];
$stmt->close();

// --- Get customer info ---
$stmt = $conn->prepare("SELECT name, email FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();
$customer = $result->fetch_assoc();
$stmt->close();

// --- Calculate cost ---
$start = new DateTime($start_date);
$end   = new DateTime($end_date);
$interval = $start->diff($end);
$days = $interval->days;
$total_cost = $days * $price_per_day;

// --- Insert booking with status "active" ---
$stmt = $conn->prepare("
    INSERT INTO rentals (car_id, customer_id, start_date, end_date, total_cost, status) 
    VALUES (?, ?, ?, ?, ?, 'active')
");
$stmt->bind_param("iissd", $car_id, $customer_id, $start_date, $end_date, $total_cost);

if ($stmt->execute()) {
    // Send confirmation email
    $to = $customer['email'];
    $subject = "Booking Confirmation - Car Rental System";
    $message = "
        Hello {$customer['name']},

        Your booking has been confirmed!

        Car: {$car['brand']} {$car['model']}
        Start Date: {$start_date}
        End Date: {$end_date}
        Total Days: {$days}
        Total Cost: $ {$total_cost}

        Thank you for choosing our service.
        Car Rental Team
    ";
    $headers = "From: noreply@carrental.com\r\nReply-To: noreply@carrental.com";

    @mail($to, $subject, $message, $headers);

    // --- Save email copy in /customer/mails/ ---
    $mailDir = __DIR__ . "/mails";
    if (!file_exists($mailDir)) {
        mkdir($mailDir, 0777, true);
    }
    $filename = $mailDir . "/booking_" . time() . "_" . $stmt->insert_id . ".txt";
    $emailContent = "To: $to\nSubject: $subject\n\n$message";
    file_put_contents($filename, $emailContent);

    echo json_encode([
        'success' => true,
        'message' => 'Car booked successfully!',
        'car_id' => $car_id,
        'days' => $days,
        'total_cost' => $total_cost
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
?>

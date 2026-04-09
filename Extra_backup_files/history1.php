<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
include '../db_connect.php';

$customer_id = intval($_SESSION['user_id']);

// Fetch user info
$user_stmt = $conn->prepare("SELECT name, email FROM customers WHERE id = ?");
$user_stmt->bind_param("i", $customer_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
if (!$user) {
    // If user not found, redirect to login
    session_destroy();
    header("Location: ../index.php");
    exit;
}
$user_stmt->close();

// Handle pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 6;
$offset = ($page - 1) * $limit;

// Get total count for pagination
$count_stmt = $conn->prepare("SELECT COUNT(*) as total FROM rentals WHERE customer_id = ?");
$count_stmt->bind_param("i", $customer_id);
$count_stmt->execute();
$total_bookings_result = $count_stmt->get_result()->fetch_assoc();
$total_bookings = $total_bookings_result['total'];
$count_stmt->close();

// Calculate total pages
$total_pages = ceil($total_bookings / $limit);

// Check if columns exist and fetch bookings with basic fields first
$available_columns = [];
$columns_query = $conn->query("SHOW COLUMNS FROM rentals");
while ($column = $columns_query->fetch_assoc()) {
    $available_columns[] = $column['Field'];
}
$columns_query->free();

// Build dynamic query based on available columns
$select_fields = "r.id, r.start_date, r.end_date, r.total_cost, r.status, r.created_at, c.brand, c.model, c.year, c.photo, c.number_plate";

// Add optional fields if they exist
if (in_array('special_requests', $available_columns)) {
    $select_fields .= ", r.special_requests";
}
if (in_array('insurance', $available_columns)) {
    $select_fields .= ", r.insurance";
}
if (in_array('unlimited_miles', $available_columns)) {
    $select_fields .= ", r.unlimited_miles";
}
if (in_array('cancelled_at', $available_columns)) {
    $select_fields .= ", r.cancelled_at";
}

$query = "
    SELECT $select_fields
    FROM rentals r 
    JOIN cars c ON r.car_id = c.id 
    WHERE r.customer_id = ? 
    ORDER BY r.created_at DESC 
    LIMIT ? OFFSET ?
";

$stmt = $conn->prepare($query);
if (!$stmt) {
    error_log("Prepare failed: " . $conn->error);
    $bookings = [];
} else {
    $stmt->bind_param("iii", $customer_id, $limit, $offset);
    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        $bookings = [];
    } else {
        $result = $stmt->get_result();
        $bookings = $result->fetch_all(MYSQLI_ASSOC);
        $result->free();
    }
    $stmt->close();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking History - Car Rental System</title>
    
    <!-- AdminLTE CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #4f46e5;
            --secondary-color: #06b6d4;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-color: #1f2937;
            --light-color: #f8fafc;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .history-hero {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .booking-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            margin-bottom: 1.5rem;
            transition: all 0.3s ease;
            border: 1px solid #e5e7eb;
        }

        .booking-card:hover {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .booking-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1.25rem;
        }

        .booking-header h6 {
            margin: 0;
            font-weight: 600;
            font-size: 1.1rem;
        }

        .booking-meta {
            padding: 0.75rem 1.25rem;
            background: #f8fafc;
            border-bottom: 1px solid #e5e7eb;
        }

        .booking-meta .row > div {
            padding: 0.25rem 0;
        }

        .booking-details {
            padding: 1.25rem;
        }

        .car-info {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            padding: 0.75rem;
            background: #f8fafc;
            border-radius: 8px;
        }

        .car-image-small {
            width: 60px;
            height: 60px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 1rem;
            background: #f3f4f6;
            border: 1px solid #e5e7eb;
        }

        .car-details h6 {
            margin-bottom: 0.25rem;
            color: var(--dark-color);
            font-size: 1rem;
        }

        .car-meta {
            color: #6b7280;
            font-size: 0.85rem;
        }

        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.85rem;
            display: inline-block;
        }

        .status-active {
            background: linear-gradient(135deg, var(--success-color), #059669);
            color: white;
        }

        .status-completed {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            color: white;
        }

        .status-cancelled {
            background: linear-gradient(135deg, var(--danger-color), #dc2626);
            color: white;
        }

        .cost-section {
            border-top: 1px solid #e5e7eb;
            padding-top: 1rem;
            margin-top: 1rem;
        }

        .cost-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            padding: 0.25rem 0;
        }

        .cost-total {
            font-weight: 700;
            font-size: 1.25rem;
            color: var(--primary-color);
            border-top: 2px solid var(--primary-color);
            padding-top: 0.75rem;
            margin-top: 0.75rem;
            padding: 0.5rem 0;
        }

        .action-buttons {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }

        .btn-booking {
            flex: 1;
            min-width: 100px;
            padding: 0.75rem 1rem;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-success-custom {
            background: linear-gradient(135deg, var(--success-color), #059669);
            color: white;
        }

        .btn-warning-custom {
            background: linear-gradient(135deg, var(--warning-color), #d97706);
            color: white;
        }

        .btn-danger-custom {
            background: linear-gradient(135deg, var(--danger-color), #dc2626);
            color: white;
        }

        .btn-secondary-custom {
            background: #6b7280;
            color: white;
        }

        .btn-booking:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            color: white !important;
        }

        .btn-booking:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .pagination-custom {
            display: flex;
            justify-content: center;
            margin-top: 3rem;
            margin-bottom: 2rem;
        }

        .page-item .page-link {
            border: none;
            border-radius: 50%;
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 3px;
            color: var(--primary-color);
            background: white;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .page-item.active .page-link {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
        }

        .page-item .page-link:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(79, 70, 229, 0.3);
        }

        .empty-history {
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .empty-history i {
            font-size: 5rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .empty-history h3 {
            font-size: 1.75rem;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }

        .export-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
        }

        .export-section h5 {
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .export-section p {
            color: #6b7280;
            margin-bottom: 0;
        }

        .btn-export {
            padding: 0.5rem 1rem;
            margin: 0 0.25rem;
            border-radius: 20px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        .stats-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            padding: 1rem;
            text-align: center;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-icon {
            font-size: 1.5rem;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }

        .stat-number {
            font-size: 1.25rem;
            font-weight: 700;
        }

        .special-request-badge {
            background: #dbeafe;
            color: #1e40af;
            padding: 0.25rem 0.75rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
            margin-top: 0.5rem;
        }

        @media (max-width: 768px) {
            .action-buttons {
                flex-direction: column;
            }
            
            .cost-item {
                flex-direction: column;
                align-items: flex-start !important;
                gap: 0.25rem;
            }
            
            .booking-header h6 {
                font-size: 1rem;
            }
            
            .car-info {
                flex-direction: column;
                text-align: center;
            }
            
            .car-image-small {
                margin-right: 0;
                margin-bottom: 0.75rem;
            }
            
            .stats-header .row > div[class*="col-"] {
                margin-bottom: 1rem;
            }
        }

        .loading-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.9);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            z-index: 10;
            border-radius: 15px;
        }

        .spinner {
            width: 40px;
            height: 40px;
            border: 4px solid #f3f3f3;
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin-bottom: 0.5rem;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
        }

        .alert-success-custom {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border-left: 4px solid var(--success-color);
        }

        .alert-danger-custom {
            background: linear-gradient(135deg, #fee2e2, #fecaca);
            color: #991b1b;
            border-left: 4px solid var(--danger-color);
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Navbar -->
    <nav class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button">
                    <i class="fas fa-bars"></i>
                </a>
            </li>
            <li class="nav-item d-none d-sm-inline-block">
                <a href="dashboard.php" class="nav-link">Dashboard</a>
            </li>
        </ul>

        <ul class="navbar-nav ml-auto">
            <li class="nav-item dropdown">
                <a class="nav-link" data-toggle="dropdown" href="#">
                    <i class="fas fa-user-circle fa-lg mr-2"></i>
                    <span><?= htmlspecialchars($user['name']) ?></span>
                    <i class="fas fa-chevron-down ml-1"></i>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <div class="dropdown-item-text">
                        <div class="d-flex align-items-center">
                            <div class="user-avatar" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); width: 50px; height: 50px; font-size: 1.5rem;">
                                <?= strtoupper(substr($user['name'], 0, 1)) ?>
                            </div>
                            <div class="ml-3">
                                <h6 class="mb-1"><?= htmlspecialchars($user['name']) ?></h6>
                                <small class="text-muted"><?= htmlspecialchars($user['email']) ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user mr-2"></i> Profile
                    </a>
                    <a href="dashboard.php" class="dropdown-item">
                        <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                    </a>
                    <div class="dropdown-divider"></div>
                    <a href="logout.php" class="dropdown-item text-danger">
                        <i class="fas fa-sign-out-alt mr-2"></i> Logout
                    </a>
                </div>
            </li>
        </ul>
    </nav>

    <!-- Main Sidebar Container -->
    <aside class="main-sidebar sidebar-dark-primary elevation-4">
        <a href="dashboard.php" class="brand-link">
            <i class="fas fa-car-side brand-image img-circle elevation-3" style="color: white;"></i>
            <span class="brand-text font-weight-light">Car Rental</span>
        </a>

        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="history.php" class="nav-link active">
                            <i class="nav-icon fas fa-history"></i>
                            <p>Booking History</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="favorites.php" class="nav-link">
                            <i class="nav-icon fas fa-heart"></i>
                            <p>Favorites</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="profile.php" class="nav-link">
                            <i class="nav-icon fas fa-user"></i>
                            <p>Profile</p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Header -->
        <div class="stats-header">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="h2 mb-2">
                            <i class="fas fa-history mr-3"></i>
                            Booking History
                        </h1>
                        <p class="lead mb-0">Track all your past and current rentals (<?= $total_bookings ?> total)</p>
                    </div>
                    <div class="col-md-4 text-md-right mt-3 mt-md-0">
                        <div class="row">
                            <div class="col-sm-4">
                                <div class="stat-card">
                                    <i class="fas fa-calendar-check stat-icon"></i>
                                    <div class="stat-number"><?= $total_bookings ?></div>
                                    <div class="text-white-50 small">Total Bookings</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <?php 
                                $total_spent = array_sum(array_column($bookings, 'total_cost'));
                                ?>
                                <div class="stat-card">
                                    <i class="fas fa-dollar-sign stat-icon"></i>
                                    <div class="stat-number">$<?= number_format($total_spent, 2) ?></div>
                                    <div class="text-white-50 small">This Page</div>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <div class="stat-card">
                                    <i class="fas fa-star stat-icon"></i>
                                    <div class="stat-number">4.8</div>
                                    <div class="text-white-50 small">Avg Rating</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Export Section -->
                <div class="export-section">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h5><i class="fas fa-download mr-2 text-primary"></i>Export Your History</h5>
                            <p class="text-muted mb-0">Download your booking history as PDF or Excel for your records.</p>
                        </div>
                        <div class="col-md-4 text-md-right">
                            <div class="btn-group" role="group">
                                <button class="btn btn-outline-primary btn-export" onclick="exportHistory('pdf')">
                                    <i class="fas fa-file-pdf mr-1"></i>PDF
                                </button>
                                <button class="btn btn-outline-success btn-export" onclick="exportHistory('excel')">
                                    <i class="fas fa-file-excel mr-1"></i>Excel
                                </button>
                                <button class="btn btn-outline-secondary btn-export" onclick="printHistory()">
                                    <i class="fas fa-print mr-1"></i>Print
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bookings List -->
                <?php if (empty($bookings)): ?>
                    <div class="empty-history">
                        <i class="fas fa-calendar-times"></i>
                        <h3>No Bookings Yet</h3>
                        <p class="lead">You haven't made any bookings yet. Ready to explore our fleet?</p>
                        <a href="dashboard.php" class="btn btn-primary btn-lg">
                            <i class="fas fa-car mr-2"></i>Browse Cars
                        </a>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($bookings as $booking): ?>
                            <div class="col-lg-6 col-xl-4">
                                <div class="booking-card" data-booking-id="<?= $booking['id'] ?>">
                                    <div class="booking-header">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h6>
                                                <i class="fas fa-car mr-2"></i>
                                                <?= htmlspecialchars($booking['brand'] . ' ' . $booking['model']) ?>
                                            </h6>
                                            <span class="status-badge status-<?= $booking['status'] ?>">
                                                <?= ucfirst($booking['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                    
                                    <div class="booking-meta">
                                        <div class="row">
                                            <div class="col-6">
                                                <small class="text-muted d-block">Rental Period</small>
                                                <div class="font-weight-600">
                                                    <?= date('M j', strtotime($booking['start_date'])) ?> - 
                                                    <?= date('M j, Y', strtotime($booking['end_date'])) ?>
                                                </div>
                                            </div>
                                            <div class="col-6 text-right">
                                                <small class="text-muted d-block">Booked On</small>
                                                <div class="font-weight-600">
                                                    <?= date('M j, Y', strtotime($booking['created_at'])) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="booking-details">
                                        <div class="car-info">
                                            <?php if (!empty($booking['photo'])): ?>
                                                <img src="../<?= htmlspecialchars($booking['photo']) ?>" alt="Car" class="car-image-small" 
                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                <div class="car-image-small d-none d-flex align-items-center justify-content-center text-muted bg-light" style="display: none;">
                                                    <i class="fas fa-car" style="font-size: 1.5rem;"></i>
                                                </div>
                                            <?php else: ?>
                                                <div class="car-image-small d-flex align-items-center justify-content-center text-muted bg-light">
                                                    <i class="fas fa-car" style="font-size: 1.5rem;"></i>
                                                </div>
                                            <?php endif; ?>
                                            <div class="car-details">
                                                <h6><?= htmlspecialchars($booking['brand'] . ' ' . $booking['model']) ?></h6>
                                                <div class="car-meta">
                                                    <i class="fas fa-calendar-alt mr-1"></i><?= $booking['year'] ?> •
                                                    <i class="fas fa-hashtag mr-1 ml-2"></i><?= htmlspecialchars($booking['number_plate']) ?>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <?php 
                                        // Safe access to optional fields
                                        $special_requests = $booking['special_requests'] ?? '';
                                        $insurance = $booking['insurance'] ?? 0;
                                        $unlimited_miles = $booking['unlimited_miles'] ?? 0;
                                        
                                        if (!empty($special_requests)): ?>
                                            <div class="mt-2">
                                                <span class="special-request-badge">
                                                    <i class="fas fa-comment-dots mr-1"></i>
                                                    <?= htmlspecialchars(substr($special_requests, 0, 50)) ?><?= strlen($special_requests) > 50 ? '...' : '' ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <div class="cost-section">
                                            <?php 
                                            // Calculate days
                                            $start_date_obj = new DateTime($booking['start_date']);
                                            $end_date_obj = new DateTime($booking['end_date']);
                                            $interval = $start_date_obj->diff($end_date_obj);
                                            $days = $interval->days + 1;
                                            
                                            // Calculate base cost (reverse engineer from total)
                                            $total_cost = floatval($booking['total_cost']);
                                            $insurance_multiplier = $insurance ? 1.15 : 1;
                                            $miles_multiplier = $unlimited_miles ? 1.10 : 1;
                                            $base_multiplier = 1 / ($insurance_multiplier * $miles_multiplier);
                                            $base_cost = $total_cost * $base_multiplier;
                                            ?>
                                            <div class="cost-item">
                                                <span>Base Rental (<?= $days ?> days × $<?= number_format($booking['total_cost'] / $days, 2) ?>/day)</span>
                                                <span>$<?= number_format($base_cost, 2) ?></span>
                                            </div>
                                            
                                            <?php if ($insurance): ?>
                                                <div class="cost-item">
                                                    <span><i class="fas fa-shield-alt mr-1 text-success"></i>Comprehensive Insurance</span>
                                                    <span class="text-success">+15%</span>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <?php if ($unlimited_miles): ?>
                                                <div class="cost-item">
                                                    <span><i class="fas fa-road mr-1 text-info"></i>Unlimited Miles</span>
                                                    <span class="text-info">+10%</span>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="cost-item cost-total">
                                                <span>Total Amount</span>
                                                <span>$<?= number_format($total_cost, 2) ?></span>
                                            </div>
                                        </div>
                                        
                                        <div class="action-buttons">
                                            <?php if ($booking['status'] === 'active'): ?>
                                                <button class="btn btn-success-custom btn-booking" onclick="extendBooking(<?= $booking['id'] ?>)">
                                                    <i class="fas fa-plus mr-1"></i>Extend
                                                </button>
                                                <button class="btn btn-warning-custom btn-booking" onclick="viewInvoice(<?= $booking['id'] ?>)">
                                                    <i class="fas fa-receipt mr-1"></i>Invoice
                                                </button>
                                                <button class="btn btn-danger-custom btn-booking" onclick="cancelBooking(<?= $booking['id'] ?>)">
                                                    <i class="fas fa-times mr-1"></i>Cancel
                                                </button>
                                            <?php elseif ($booking['status'] === 'cancelled'): ?>
                                                <button class="btn btn-secondary-custom btn-booking" disabled>
                                                    <i class="fas fa-ban mr-1"></i>Cancelled
                                                </button>
                                            <?php else: ?>
                                                <button class="btn btn-primary-custom btn-booking" onclick="rebook(<?= $booking['id'] ?>)">
                                                    <i class="fas fa-redo mr-1"></i>Book Again
                                                </button>
                                                <button class="btn btn-outline-primary btn-booking" onclick="leaveReview(<?= $booking['id'] ?>)">
                                                    <i class="fas fa-star mr-1"></i>Review
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Pagination -->
                    <?php if ($total_pages > 1): ?>
                        <div class="pagination-custom">
                            <nav aria-label="Bookings pagination">
                                <ul class="pagination">
                                    <?php if ($page > 1): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page - 1 ?>" aria-label="Previous">
                                                <span aria-hidden="true">
                                                    <i class="fas fa-chevron-left"></i>
                                                </span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    // Show first page
                                    if ($page > 3): 
                                    ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=1">1</a>
                                        </li>
                                        <?php if ($page > 4): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; 
                                    endif;
                                    
                                    // Show nearby pages
                                    $start_page = max(1, $page - 2);
                                    $end_page = min($total_pages, $page + 2);
                                    
                                    for ($i = $start_page; $i <= $end_page; $i++): 
                                    ?>
                                        <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                                            <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
                                        </li>
                                    <?php endfor; ?>
                                    
                                    <?php 
                                    // Show last page
                                    if ($page < $total_pages - 2): 
                                        if ($page < $total_pages - 3): ?>
                                            <li class="page-item disabled">
                                                <span class="page-link">...</span>
                                            </li>
                                        <?php endif; ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $total_pages ?>"><?= $total_pages ?></a>
                                        </li>
                                    <?php endif; ?>
                                    
                                    <?php if ($page < $total_pages): ?>
                                        <li class="page-item">
                                            <a class="page-link" href="?page=<?= $page + 1 ?>" aria-label="Next">
                                                <span aria-hidden="true">
                                                    <i class="fas fa-chevron-right"></i>
                                                </span>
                                            </a>
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </nav>
                            
                            <div class="text-center mt-3">
                                <small class="text-muted">
                                    Showing <?= (($page - 1) * $limit + 1) ?> to <?= min($page * $limit, $total_bookings) ?> of <?= $total_bookings ?> bookings
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>

                <?php endif; ?>

            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="float-right d-none d-sm-block">
            <b>Total Bookings:</b> <?= $total_bookings ?>
        </div>
        <strong>© 2024 Car Rental System. All rights reserved.</strong>
    </footer>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<script>
$(document).ready(function() {
    
    // Export functionality (placeholder)
    window.exportHistory = function(format) {
        let message = '';
        switch(format.toLowerCase()) {
            case 'pdf':
                message = 'PDF export feature - Integrate with jsPDF library';
                break;
            case 'excel':
                message = 'Excel export feature - Integrate with SheetJS library';
                break;
        }
        
        showNotification(message, 'info');
    };
    
    // Print functionality
    window.printHistory = function() {
        window.print();
    };
    
    // Extend booking (placeholder)
    window.extendBooking = function(bookingId) {
        showNotification('Contact support to extend your booking or use the booking system', 'info');
    };
    
    // View invoice (placeholder)
    window.viewInvoice = function(bookingId) {
        showNotification('Invoice will be available in your email or download section', 'info');
    };
    
    // Cancel booking
    window.cancelBooking = function(bookingId) {
        if (confirm('Are you sure you want to cancel this booking? This action cannot be undone.')) {
            let card = $(`[data-booking-id="${bookingId}"]`);
            let originalText = card.find('.btn-danger-custom').html();
            
            // Show loading overlay
            let loadingOverlay = `
                <div class="loading-overlay">
                    <div class="spinner"></div>
                    <div class="mt-2 text-muted">Cancelling booking...</div>
                </div>
            `;
            card.append(loadingOverlay);
            
            card.find('.btn-danger-custom').prop('disabled', true);
            
            $.ajax({
                url: 'cancel_booking.php',
                type: 'POST',
                data: { booking_id: bookingId },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showNotification(response.message, 'success');
                        // Update card status
                        card.find('.status-badge').removeClass('status-active')
                                   .addClass('status-cancelled')
                                   .html('<i class="fas fa-times-circle mr-1"></i>Cancelled');
                        card.find('.btn-danger-custom').remove()
                                   .after('<button class="btn btn-secondary-custom btn-booking" disabled><i class="fas fa-ban mr-1"></i>Cancelled</button>');
                        card.find('.loading-overlay').fadeOut(300, function() { 
                            $(this).remove(); 
                        });
                    } else {
                        showNotification('Failed to cancel: ' + response.message, 'error');
                        card.find('.loading-overlay').fadeOut(300, function() { 
                            $(this).remove(); 
                        });
                        card.find('.btn-danger-custom').prop('disabled', false);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('Cancel booking error:', error, xhr.responseText);
                    showNotification('Connection error. Please try again or contact support.', 'error');
                    card.find('.loading-overlay').fadeOut(300, function() { 
                        $(this).remove(); 
                    });
                    card.find('.btn-danger-custom').prop('disabled', false);
                }
            });
        }
    };
    
    // Rebook (placeholder)
    window.rebook = function(bookingId) {
        showNotification('Redirecting to book similar car...', 'info');
        setTimeout(() => {
            window.location.href = 'dashboard.php';
        }, 1000);
    };
    
    // Leave review (placeholder)
    window.leaveReview = function(bookingId) {
        showNotification('Review system coming soon! You can rate your experience in the app.', 'info');
    };
    
    // Notification system
    function showNotification(message, type = 'info') {
        let iconClass = '';
        let alertClass = '';
        
        switch(type) {
            case 'success':
                iconClass = 'fas fa-check-circle';
                alertClass = 'alert-success';
                break;
            case 'error':
                iconClass = 'fas fa-exclamation-triangle';
                alertClass = 'alert-danger';
                break;
            case 'warning':
                iconClass = 'fas fa-exclamation-circle';
                alertClass = 'alert-warning';
                break;
            case 'info':
            default:
                iconClass = 'fas fa-info-circle';
                alertClass = 'alert-info';
                break;
        }
        
        let notification = $(`
            <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
                 style="top: 20px; right: 20px; z-index: 9999; min-width: 300px; border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);" role="alert">
                <div class="d-flex align-items-center">
                    <i class="${iconClass} mr-2" style="font-size: 1.2rem;"></i>
                    <span>${message}</span>
                </div>
                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        `);
        
        $('body').append(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            notification.fadeOut(300, function() {
                $(this).alert('close');
            });
        }, 5000);
    }
    
    // Initialize tooltips
    if (typeof $.fn.tooltip === 'function') {
        $('[data-toggle="tooltip"]').tooltip();
    }
    
    // Smooth scrolling for internal links
    $('a[href^="#"]').on('click', function(event) {
        let target = $(this.getAttribute('href'));
        if (target.length) {
            event.preventDefault();
            $('html, body').animate({
                scrollTop: target.offset().top - 70
            }, 500);
        }
    });
    
    // Fix for image loading errors
    $('img').on('error', function() {
        $(this).hide();
        $(this).siblings('.car-image-fallback').show();
    });
});
</script>

</body>
</html>
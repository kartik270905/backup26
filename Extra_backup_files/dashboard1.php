<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}
include '../db_connect.php';

// Fetch logged-in user info
$customer_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT id, name, email, phone FROM customers WHERE id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Fetch all available cars (not currently rented)
$stmt = $conn->prepare("
    SELECT c.*, 
           CASE 
               WHEN r.id IS NULL THEN 'available'
               ELSE 'booked'
           END as status
    FROM cars c 
    LEFT JOIN rentals r ON c.id = r.car_id 
    WHERE r.id IS NULL OR r.status = 'cancelled' OR r.end_date < CURDATE()
    ORDER BY c.id DESC
");
$stmt->execute();
$cars = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch user's booking history (last 5)
$stmt = $conn->prepare("
    SELECT r.id, r.start_date, r.end_date, r.total_cost, r.status, 
           c.brand, c.model, c.year, c.photo
    FROM rentals r 
    JOIN cars c ON r.car_id = c.id 
    WHERE r.customer_id = ? 
    ORDER BY r.start_date DESC 
    LIMIT 5
");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$recent_bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Get booking statistics
$stats = [
    'total_bookings' => $conn->query("SELECT COUNT(*) FROM rentals WHERE customer_id = $customer_id")->fetch_row()[0],
    'total_spent' => $conn->query("SELECT SUM(total_cost) FROM rentals WHERE customer_id = $customer_id")->fetch_row()[0] ?? 0,
    'active_bookings' => $conn->query("SELECT COUNT(*) FROM rentals WHERE customer_id = $customer_id AND status = 'active'")->fetch_row()[0]
];
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Dashboard - Car Rental System</title>
    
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

        .dashboard-hero {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
        }

        .welcome-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: none;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .user-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
        }

        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: none;
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }

        .stat-card.primary .stat-icon {
            background: linear-gradient(135deg, var(--primary-color), #6366f1);
            color: white;
        }

        .stat-card.success .stat-icon {
            background: linear-gradient(135deg, var(--success-color), #059669);
            color: white;
        }

        .stat-card.warning .stat-icon {
            background: linear-gradient(135deg, var(--warning-color), #d97706);
            color: white;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .car-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .car-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: none;
            position: relative;
        }

        .car-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
        }

        .car-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: linear-gradient(45deg, #f0f0f0, #e0e0e0);
            position: relative;
        }

        .car-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .car-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .car-card:hover .car-overlay {
            opacity: 1;
        }

        .car-overlay i {
            color: white;
            font-size: 2rem;
        }

        .car-body {
            padding: 1.5rem;
        }

        .car-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            display: -webkit-box;
            -webkit-line-clamp: 1;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .car-meta {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }

        .price-tag {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1.1rem;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .book-btn {
            width: 100%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .book-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(79, 70, 229, 0.3);
            color: white;
        }

        .history-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }

        .history-item {
            padding: 1rem;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            transition: background 0.2s ease;
        }

        .history-item:hover {
            background: #f8fafc;
        }

        .history-item:last-child {
            border-bottom: none;
        }

        .history-car {
            display: flex;
            align-items: center;
            flex: 1;
            margin-right: 1rem;
        }

        .history-car-img {
            width: 50px;
            height: 50px;
            border-radius: 8px;
            object-fit: cover;
            margin-right: 0.75rem;
            background: #f3f4f6;
        }

        .history-date {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 0.25rem;
        }

        .history-cost {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-completed {
            background: #dbeafe;
            color: #1e40af;
        }

        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        .empty-state i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
        }

        .search-filter {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .filter-group {
            position: relative;
            margin-bottom: 1rem;
        }

        .filter-group input {
            padding-left: 2.5rem;
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            transition: border-color 0.3s ease;
        }

        .filter-group input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        .filter-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
        }

        @media (max-width: 768px) {
            .car-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 1rem;
            }
            
            .car-image {
                height: 150px;
            }
            
            .stat-number {
                font-size: 1.5rem;
            }
        }

        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid #f3f3f3;
            border-top: 3px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .no-cars {
            grid-column: 1 / -1;
            text-align: center;
            padding: 3rem;
            color: #6b7280;
        }

        .no-cars i {
            font-size: 4rem;
            color: #d1d5db;
            margin-bottom: 1rem;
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
                            <div class="user-avatar"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
                            <div class="ml-3">
                                <h6 class="mb-1"><?= htmlspecialchars($user['name']) ?></h6>
                                <small class="text-muted"><?= htmlspecialchars($user['email']) ?></small><br>
                                <small class="text-muted"><?= htmlspecialchars($user['phone']) ?></small>
                            </div>
                        </div>
                    </div>
                    <div class="dropdown-divider"></div>
                    <a href="profile.php" class="dropdown-item">
                        <i class="fas fa-user mr-2"></i> Profile
                    </a>
                    <a href="about.php" class="dropdown-item">
                        <i class="fas fa-info-circle mr-2"></i> About Us
                    </a>
                    <a href="contact.php" class="dropdown-item">
                        <i class="fas fa-envelope mr-2"></i> Contact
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
        <!-- Brand Logo -->
        <a href="dashboard.php" class="brand-link">
            <i class="fas fa-car-side brand-image img-circle elevation-3" style="color: white;"></i>
            <span class="brand-text font-weight-light">Car Rental</span>
        </a>

        <!-- Sidebar -->
        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                    <li class="nav-item">
                        <a href="dashboard.php" class="nav-link active">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p><span>Dashboard</span></p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="history.php" class="nav-link">
                            <i class="nav-icon fas fa-history"></i>
                            <p><span>Booking History</span></p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="favorites.php" class="nav-link">
                            <i class="nav-icon fas fa-heart"></i>
                            <p><span>Favorites</span></p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="profile.php" class="nav-link">
                            <i class="nav-icon fas fa-user"></i>
                            <p><span>Profile</span></p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="#" class="nav-link" data-toggle="control-sidebar">
                            <i class="nav-icon fas fa-cog"></i>
                            <p><span>Settings</span></p>
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
    </aside>

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Hero Section -->
        <div class="dashboard-hero">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="h2 mb-2">Welcome back, <?= htmlspecialchars($user['name']) ?>!</h1>
                        <p class="mb-0 lead">Ready to hit the road? Discover amazing cars waiting for your next adventure.</p>
                    </div>
                    <div class="col-md-4 text-right">
                        <div class="quick-actions">
                            <a href="history.php" class="btn btn-light btn-sm mr-2">
                                <i class="fas fa-history mr-1"></i> My Bookings
                            </a>
                            <a href="favorites.php" class="btn btn-outline-light btn-sm">
                                <i class="fas fa-heart mr-1"></i> Favorites
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-lg-4 col-md-6">
                        <div class="stat-card primary h-100">
                            <div class="stat-icon">
                                <i class="fas fa-car"></i>
                            </div>
                            <div>
                                <div class="stat-number"><?= count($cars) ?></div>
                                <div class="stat-label">Available Cars</div>
                            </div>
                            <div class="mt-3">
                                <a href="#" class="text-primary small">View all <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4 col-md-6">
                        <div class="stat-card success h-100">
                            <div class="stat-icon">
                                <i class="fas fa-calendar-check"></i>
                            </div>
                            <div>
                                <div class="stat-number"><?= $stats['total_bookings'] ?></div>
                                <div class="stat-label">Total Bookings</div>
                            </div>
                            <div class="mt-3">
                                <a href="history.php" class="text-success small">View history <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-lg-4 col-md-6">
                        <div class="stat-card warning h-100">
                            <div class="stat-icon">
                                <i class="fas fa-dollar-sign"></i>
                            </div>
                            <div>
                                <div class="stat-number">$<?= number_format($stats['total_spent'], 2) ?></div>
                                <div class="stat-label">Total Spent</div>
                            </div>
                            <div class="mt-3">
                                <small class="text-muted">Active: <?= $stats['active_bookings'] ?> bookings</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Search & Filter -->
                <div class="search-filter">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="filter-group">
                                <i class="fas fa-search filter-icon"></i>
                                <input type="text" id="carSearch" class="form-control" placeholder="Search cars by brand or model...">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="d-flex justify-content-end">
                                <div class="btn-group" role="group">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="filterCars('all')">
                                        <i class="fas fa-th mr-1"></i>All Cars
                                    </button>
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="filterCars('economy')">
                                        <i class="fas fa-car mr-1"></i>Economy
                                    </button>
                                    <button type="button" class="btn btn-outline-warning btn-sm" onclick="filterCars('premium')">
                                        <i class="fas fa-star mr-1"></i>Premium
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cars Grid -->
                <div id="carsContainer">
                    <?php if (empty($cars)): ?>
                        <div class="no-cars">
                            <i class="fas fa-car-slash"></i>
                            <h3>No Cars Available</h3>
                            <p class="mb-4">Sorry, no cars are currently available for booking.</p>
                            <a href="contact.php" class="btn btn-primary">Contact Support</a>
                        </div>
                    <?php else: ?>
                        <div class="car-grid">
                            <?php foreach ($cars as $car): ?>
                                <div class="car-card" data-brand="<?= strtolower($car['brand']) ?>" data-model="<?= strtolower($car['model']) ?>" data-type="<?= $car['price_per_day'] < 60 ? 'economy' : 'premium' ?>">
                                    <div class="car-image position-relative">
                                        <?php if (!empty($car['photo'])): ?>
                                            <img src="../<?= htmlspecialchars($car['photo']) ?>" alt="<?= htmlspecialchars($car['brand'].' '.$car['model']) ?>">
                                        <?php else: ?>
                                            <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                                                <i class="fas fa-car fa-3x"></i>
                                            </div>
                                        <?php endif; ?>
                                        <div class="car-overlay">
                                            <i class="fas fa-eye"></i>
                                        </div>
                                    </div>
                                    <div class="car-body">
                                        <h5 class="car-title"><?= htmlspecialchars($car['brand'].' '.$car['model']) ?></h5>
                                        <div class="car-meta">
                                            <i class="fas fa-calendar-alt mr-1"></i><?= $car['year'] ?> • 
                                            <i class="fas fa-gas-pump mr-1 ml-2"></i><?= $car['price_per_day'] < 60 ? 'Economy' : 'Premium' ?> •
                                            <i class="fas fa-tachometer-alt mr-1 ml-2"></i><?= rand(10, 30) ?> MPG
                                        </div>
                                        <div class="price-tag">$<?= number_format($car['price_per_day'], 0) ?>/day</div>
                                        <button class="book-btn" onclick="openBookingModal(<?= $car['id'] ?>, '<?= htmlspecialchars($car['brand'].' '.$car['model']) ?>', <?= $car['price_per_day'] ?>)">
                                            <i class="fas fa-calendar-plus mr-2"></i>Book Now
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Bookings -->
                <?php if (!empty($recent_bookings)): ?>
                <div class="row mt-5">
                    <div class="col-12">
                        <div class="history-card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="fas fa-history mr-2"></i>Recent Bookings</h5>
                            </div>
                            <div class="card-body p-0">
                                <?php foreach ($recent_bookings as $booking): ?>
                                    <div class="history-item">
                                        <div class="history-car">
                                            <div class="history-car-img" style="background-image: url('<?= !empty($booking['photo']) ? '../'.$booking['photo'] : '' ?>'); background-size: cover;"></div>
                                            <div>
                                                <div class="font-weight-600"><?= htmlspecialchars($booking['brand'].' '.$booking['model']) ?></div>
                                                <div class="history-date"><?= date('M j, Y', strtotime($booking['start_date'])) ?> - <?= date('M j, Y', strtotime($booking['end_date'])) ?></div>
                                            </div>
                                        </div>
                                        <div class="text-right">
                                            <div class="history-cost">$<?= number_format($booking['total_cost'], 2) ?></div>
                                            <span class="status-badge status-<?= $booking['status'] === 'active' ? 'active' : 'completed' ?>">
                                                <?= ucfirst($booking['status']) ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <div class="text-center p-3 border-top">
                                    <a href="history.php" class="text-primary font-weight-600">View All Bookings <i class="fas fa-arrow-right ml-1"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <div class="float-right d-none d-sm-block">
            <b>Version</b> 2.0.0
        </div>
        <strong>© 2024 Car Rental System. All rights reserved.</strong>
    </footer>

    <!-- Booking Modal -->
    <div class="modal fade" id="bookingModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="bookingTitle">Book Your Car</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div id="carPreview" class="text-center mb-3" style="display: none;">
                                <img id="previewImage" src="" alt="Car Preview" class="img-fluid rounded" style="max-height: 200px; object-fit: cover;">
                                <h6 id="previewTitle" class="mt-2"></h6>
                                <div id="previewPrice" class="text-primary font-weight-bold"></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle mr-2"></i>
                                <strong>Pro Tip:</strong> Book early to secure the best rates and availability!
                            </div>
                        </div>
                    </div>
                    
                    <form id="bookingForm">
                        <input type="hidden" name="car_id" id="bookingCarId">
                        <input type="hidden" name="customer_id" value="<?= $customer_id ?>">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="start_date"><i class="fas fa-calendar-alt mr-1 text-primary"></i>Start Date</label>
                                    <input type="date" name="start_date" id="start_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="end_date"><i class="fas fa-calendar-check mr-1 text-success"></i>End Date</label>
                                    <input type="date" name="end_date" id="end_date" class="form-control" required min="<?= date('Y-m-d') ?>">
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="special_requests"><i class="fas fa-comment-dots mr-1 text-muted"></i>Special Requests</label>
                            <textarea name="special_requests" id="special_requests" class="form-control" rows="3" placeholder="Child seat, GPS, extra insurance, etc..."></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="insurance">
                                    <label class="form-check-label" for="insurance">
                                        Comprehensive Insurance <span class="badge badge-warning ml-2">+15%</span>
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="unlimited_miles">
                                    <label class="form-check-label" for="unlimited_miles">
                                        Unlimited Miles <span class="badge badge-success ml-2">+10%</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="border-top pt-3 mt-3">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="text-muted small">Total Estimated Cost: <span id="estimatedCost">$0.00</span></div>
                                </div>
                                <div class="col-md-6 text-right">
                                    <small class="text-muted">* Prices may vary based on final availability</small>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">
                        <i class="fas fa-times mr-1"></i>Cancel
                    </button>
                    <button type="button" class="btn btn-primary" id="confirmBooking">
                        <span class="booking-text"><i class="fas fa-calendar-plus mr-1"></i>Confirm Booking</span>
                        <span class="loading d-none"><i class="fas fa-spinner fa-spin mr-1"></i>Processing...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<script>
$(document).ready(function() {
    let bookingModal = $('#bookingModal');
    let currentCarPrice = 0;
    let currentCarName = '';
    let currentCarImage = '';

    // Search functionality
    $('#carSearch').on('keyup', function() {
        let searchTerm = $(this).val().toLowerCase();
        $('.car-card').each(function() {
            let brand = $(this).data('brand');
            let model = $(this).data('model');
            if (brand.includes(searchTerm) || model.includes(searchTerm) || searchTerm === '') {
                $(this).fadeIn(300);
            } else {
                $(this).fadeOut(300);
            }
        });
    });

    // Filter functionality
    window.filterCars = function(type) {
        $('.btn-group .btn').removeClass('active');
        $(`button[onclick="filterCars('${type}')"]`).addClass('active');
        
        if (type === 'all') {
            $('.car-card').fadeIn(300);
        } else {
            $('.car-card').each(function() {
                let carType = $(this).data('type');
                if (carType === type) {
                    $(this).fadeIn(300);
                } else {
                    $(this).fadeOut(300);
                }
            });
        }
    };

    // Date validation
    $('#end_date').change(function() {
        let startDate = $('#start_date').val();
        let endDate = $(this).val();
        if (startDate && endDate && new Date(endDate) <= new Date(startDate)) {
            alert('End date must be after start date');
            $(this).val('');
        }
    });

    // Calculate estimated cost
    function calculateCost() {
        let startDate = new Date($('#start_date').val());
        let endDate = new Date($('#end_date').val());
        let days = (endDate - startDate) / (1000 * 60 * 60 * 24) + 1;
        let baseCost = currentCarPrice * days;
        let insurance = $('#insurance').is(':checked') ? baseCost * 0.15 : 0;
        let unlimitedMiles = $('#unlimited_miles').is(':checked') ? baseCost * 0.10 : 0;
        let total = baseCost + insurance + unlimitedMiles;
        
        $('#estimatedCost').text('$' + total.toFixed(2));
    }

    // Event listeners for cost calculation
    $('#start_date, #end_date, #insurance, #unlimited_miles').change(calculateCost);

    // Open booking modal
    window.openBookingModal = function(carId, carName, price, image = '') {
        currentCarPrice = price;
        currentCarName = carName;
        currentCarImage = image ? '../' + image : '';
        
        $('#bookingTitle').html('<i class="fas fa-car mr-2"></i>Book: ' + carName);
        $('#bookingCarId').val(carId);
        $('#previewTitle').text(carName);
        $('#previewPrice').html('<i class="fas fa-dollar-sign mr-1"></i>$' + price + '/day');
        
        if (currentCarImage) {
            $('#previewImage').attr('src', currentCarImage).show();
            $('#carPreview').show();
        } else {
            $('#carPreview').hide();
        }
        
        // Reset form
        $('#bookingForm')[0].reset();
        $('#start_date').val('');
        $('#end_date').val('');
        $('#estimatedCost').text('$0.00');
        
        bookingModal.modal('show');
        $('#start_date').focus();
    };

    // Confirm booking
    $('#confirmBooking').click(function() {
        let $btn = $(this);
        let $text = $('.booking-text');
        let $loading = $('.loading');
        
        if (!$('#bookingForm')[0].checkValidity()) {
            $('#bookingForm')[0].reportValidity();
            return;
        }
        
        $btn.prop('disabled', true);
        $text.hide();
        $loading.show();
        
        let formData = $('#bookingForm').serialize();
        
        $.ajax({
            url: 'book_car.php',
            type: 'POST',
            data: formData,
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showNotification('Booking confirmed!', 'success');
                    bookingModal.modal('hide');
                    setTimeout(() => location.reload(), 1500);
                } else {
                    showNotification('Booking failed: ' + (response.message || 'Unknown error'), 'error');
                }
            },
            error: function() {
                showNotification('Connection error. Please try again.', 'error');
            },
            complete: function() {
                $btn.prop('disabled', false);
                $text.show();
                $loading.hide();
            }
        });
    });

    // Notification system
    function showNotification(message, type) {
        let icon = type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-triangle';
        let bgColor = type === 'success' ? '#d1fae5' : '#fee2e2';
        let textColor = type === 'success' ? '#065f46' : '#991b1b';
        
        let notification = $(`
            <div class="alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed" 
                 style="top: 20px; right: 20px; z-index: 9999; min-width: 300px; border: none; border-radius: 10px; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
                <div class="d-flex align-items-center">
                    <i class="${icon} mr-2" style="font-size: 1.2rem;"></i>
                    <span>${message}</span>
                </div>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            </div>
        `);
        
        $('body').append(notification);
        
        setTimeout(() => {
            notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 4000);
    }

    // Initialize tooltips
    $('[data-toggle="tooltip"]').tooltip();
});
</script>

</body>
</html>
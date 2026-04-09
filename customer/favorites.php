<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

include '../db_connect.php';
$customer_id = intval($_SESSION['user_id']);

// Create favorites table if it doesn't exist
$conn->query("
    CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        customer_id INT NOT NULL,
        car_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (customer_id) REFERENCES customers(id),
        FOREIGN KEY (car_id) REFERENCES cars(id),
        UNIQUE KEY unique_favorite (customer_id, car_id)
    )
");

// Fetch user's favorites
$stmt = $conn->prepare("
    SELECT f.id, f.created_at, c.*, 
           COUNT(r.id) as total_bookings_for_car
    FROM favorites f 
    JOIN cars c ON f.car_id = c.id 
    LEFT JOIN rentals r ON c.id = r.car_id AND r.status = 'active'
    WHERE f.customer_id = ? 
    GROUP BY f.id, c.id 
    ORDER BY f.created_at DESC
");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$favorites = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle actions
$success_message = '';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $car_id = intval($_POST['car_id'] ?? 0);
    
    if ($action === 'add' && $car_id > 0) {
        $stmt = $conn->prepare("INSERT IGNORE INTO favorites (customer_id, car_id) VALUES (?, ?)");
        $stmt->bind_param("ii", $customer_id, $car_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $success_message = 'Car added to favorites!';
            } else {
                $error_message = 'Car is already in your favorites.';
            }
        }
        $stmt->close();
    } elseif ($action === 'remove' && $car_id > 0) {
        $stmt = $conn->prepare("DELETE FROM favorites WHERE customer_id = ? AND car_id = ?");
        $stmt->bind_param("ii", $customer_id, $car_id);
        if ($stmt->execute()) {
            if ($stmt->affected_rows > 0) {
                $success_message = 'Car removed from favorites!';
            } else {
                $error_message = 'Car not found in favorites.';
            }
        }
        $stmt->close();
    }
    
    // Refresh favorites after action
    header("Location: favorites.php");
    exit;
}

// Fetch user info
$user_stmt = $conn->prepare("SELECT name, email FROM customers WHERE id = ?");
$user_stmt->bind_param("i", $customer_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Favorites - Car Rental System</title>
    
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
            --favorite-color: #f59e0b;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .favorites-hero {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
            color: white;
            padding: 2.5rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 25px 25px;
            position: relative;
        }

        .favorites-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 1px;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
        }

        .favorite-count {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0 auto 1rem;
        }

        .cars-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .favorite-car-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            position: relative;
            border-top: 4px solid var(--favorite-color);
        }

        .favorite-car-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .favorite-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: var(--favorite-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            z-index: 2;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }

        .car-image-fav {
            width: 100%;
            height: 220px;
            position: relative;
            overflow: hidden;
        }

        .car-image-fav img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }

        .favorite-car-card:hover .car-image-fav img {
            transform: scale(1.05);
        }

        .car-overlay-fav {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(transparent, rgba(0,0,0,0.7));
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 1rem;
            color: white;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .favorite-car-card:hover .car-overlay-fav {
            opacity: 1;
        }

        .car-body-fav {
            padding: 1.5rem;
        }

        .car-title-fav {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .car-meta-fav {
            color: #6b7280;
            font-size: 0.9rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .car-meta-fav i {
            color: var(--primary-color);
            width: 16px;
        }

        .price-tag-fav {
            background: linear-gradient(135deg, var(--favorite-color), #f97316);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 1.1rem;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .action-buttons-fav {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-fav {
            flex: 1;
            padding: 0.75rem;
            border-radius: 8px;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
            font-size: 0.9rem;
        }

        .btn-primary-fav {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .btn-outline-danger-fav {
            border: 2px solid var(--danger-color);
            color: var(--danger-color);
            background: transparent;
        }

        .btn-fav:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            color: white !important;
        }

        .btn-outline-danger-fav:hover {
            background: var(--danger-color);
            color: white !important;
        }

        .empty-favorites {
            grid-column: 1 / -1;
            text-align: center;
            padding: 4rem 2rem;
            color: #6b7280;
        }

        .empty-favorites i {
            font-size: 6rem;
            color: #d1d5db;
            margin-bottom: 1rem;
            opacity: 0.5;
        }

        .empty-favorites h3 {
            font-size: 1.75rem;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }

        .empty-favorites .lead {
            color: #9ca3af;
            margin-bottom: 2rem;
        }

        .stats-row-fav {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
        }

        .stat-item-fav {
            text-align: center;
            padding: 1rem;
        }

        .stat-icon-fav {
            font-size: 2.5rem;
            color: var(--favorite-color);
            margin-bottom: 0.5rem;
        }

        .stat-number-fav {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
        }

        .stat-label-fav {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .search-section {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
            margin-bottom: 2rem;
        }

        .search-input-fav {
            position: relative;
            max-width: 400px;
        }

        .search-input-fav input {
            padding: 0.75rem 1rem 0.75rem 3rem;
            border: 2px solid #e5e7eb;
            border-radius: 25px;
            width: 100%;
            transition: all 0.3s ease;
        }

        .search-input-fav input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
            outline: none;
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            z-index: 1;
        }

        .filter-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }

        .filter-btn {
            padding: 0.5rem 1rem;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 20px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .filter-btn.active,
        .filter-btn:hover {
            border-color: var(--primary-color);
            background: var(--primary-color);
            color: white;
        }

        @media (max-width: 768px) {
            .cars-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            
            .action-buttons-fav {
                flex-direction: column;
            }
            
            .stats-row-fav {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 1rem;
            }
        }

        .quick-actions {
            background: linear-gradient(135deg, #f8fafc, #e2e8f0);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            text-align: center;
        }

        .quick-action-btn {
            display: inline-flex;
            align-items: center;
            padding: 0.75rem 1.5rem;
            margin: 0 0.5rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .quick-action-btn.primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-color: var(--primary-color);
        }

        .quick-action-btn.secondary {
            background: transparent;
            color: var(--primary-color);
            border-color: var(--primary-color);
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-decoration: none;
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            min-width: 300px;
            border-radius: 10px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            padding: 1rem;
            display: none;
            animation: slideInRight 0.3s ease;
        }

        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        .notification.success {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            color: #065f46;
            border-left: 4px solid var(--success-color);
        }

        .notification.error {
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
                            <div class="user-avatar" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));"><?= strtoupper(substr($user['name'], 0, 1)) ?></div>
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
                        <a href="history.php" class="nav-link">
                            <i class="nav-icon fas fa-history"></i>
                            <p>Booking History</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="favorites.php" class="nav-link active">
                            <i class="nav-icon fas fa-heart"></i>
                            <p><span>Favorites</span> <small class="badge badge-warning right"><?= count($favorites) ?></small></p>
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
        <!-- Favorites Header -->
        <div class="favorites-hero">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-md-8">
                        <h1 class="h2 mb-2">
                            <i class="fas fa-heart mr-3" style="color: var(--favorite-color);"></i>
                            My Favorites
                        </h1>
                        <p class="lead mb-0">Your saved cars for quick access</p>
                    </div>
                    <div class="col-md-4 text-md-right mt-3 mt-md-0">
                        <div class="favorite-count"><?= count($favorites) ?></div>
                        <small class="text-white-50">Cars saved</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                
                <?php if (!empty($success_message)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert" style="border-radius: 10px;">
                        <i class="fas fa-check-circle mr-2"></i>
                        <?= htmlspecialchars($success_message) ?>
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert" style="border-radius: 10px;">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <?= htmlspecialchars($error_message) ?>
                        <button type="button" class="close" data-dismiss="alert">
                            <span>&times;</span>
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Quick Actions -->
                <div class="quick-actions">
                    <h5 class="mb-3"><i class="fas fa-bolt mr-2 text-primary"></i>Quick Actions</h5>
                    <a href="dashboard.php" class="quick-action-btn primary">
                        <i class="fas fa-search mr-2"></i>Browse All Cars
                    </a>
                    <a href="history.php" class="quick-action-btn secondary">
                        <i class="fas fa-history mr-2"></i>My Bookings
                    </a>
                </div>

                <!-- Stats Row -->
                <?php if (!empty($favorites)): ?>
                <div class="stats-row-fav">
                    <div class="stat-item-fav">
                        <i class="fas fa-heart stat-icon-fav"></i>
                        <div class="stat-number-fav"><?= count($favorites) ?></div>
                        <div class="stat-label-fav">Total Favorites</div>
                    </div>
                    <div class="stat-item-fav">
                        <i class="fas fa-star stat-icon-fav"></i>
                        <div class="stat-number-fav"><?= array_sum(array_column($favorites, 'total_bookings_for_car')) ?></div>
                        <div class="stat-label-fav">Popular Choices</div>
                    </div>
                    <div class="stat-item-fav">
                        <i class="fas fa-dollar-sign stat-icon-fav"></i>
                        <div class="stat-number-fav">$<?= number_format(array_sum(array_column($favorites, 'price_per_day')), 0) ?></div>
                        <div class="stat-label-fav">Avg Price/Day</div>
                    </div>
                    <div class="stat-item-fav">
                        <i class="fas fa-calendar-alt stat-icon-fav"></i>
                        <div class="stat-number-fav"><?= count(array_unique(array_column($favorites, 'year'))) ?></div>
                        <div class="stat-label-fav">Model Years</div>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Search & Filter -->
                <div class="search-section">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <div class="search-input-fav">
                                <i class="fas fa-search search-icon"></i>
                                <input type="text" id="favoriteSearch" class="form-control" placeholder="Search your favorites...">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="filter-buttons">
                                <button class="filter-btn active" data-filter="all">All Favorites</button>
                                <button class="filter-btn" data-filter="economy">Economy</button>
                                <button class="filter-btn" data-filter="premium">Premium</button>
                                <button class="filter-btn" data-filter="recent">Recently Added</button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Favorites Grid -->
                <?php if (empty($favorites)): ?>
                    <div class="empty-favorites">
                        <i class="far fa-heart-broken"></i>
                        <h3>No Favorites Yet</h3>
                        <p class="lead">Start exploring our fleet and save your favorite cars for quick access later!</p>
                        <div class="mt-4">
                            <a href="dashboard.php" class="btn btn-primary btn-lg mr-3">
                                <i class="fas fa-car mr-2"></i>Find Cars
                            </a>
                            <a href="history.php" class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-history mr-2"></i>My Bookings
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="cars-grid" id="favoritesGrid">
                        <?php foreach ($favorites as $favorite): ?>
                            <div class="favorite-car-card" 
                                 data-brand="<?= strtolower($favorite['brand']) ?>" 
                                 data-model="<?= strtolower($favorite['model']) ?>"
                                 data-price="<?= $favorite['price_per_day'] ?>"
                                 data-type="<?= $favorite['price_per_day'] < 60 ? 'economy' : 'premium' ?>"
                                 data-added="<?= strtotime($favorite['created_at']) ?>">
                                
                                <div class="favorite-badge">
                                    <i class="fas fa-heart"></i> Saved
                                </div>
                                
                                <div class="car-image-fav">
                                    <?php if (!empty($favorite['photo'])): ?>
                                        <img src="../<?= htmlspecialchars($favorite['photo']) ?>" alt="<?= htmlspecialchars($favorite['brand'].' '.$favorite['model']) ?>">
                                    <?php else: ?>
                                        <div class="d-flex align-items-center justify-content-center h-100 text-muted">
                                            <i class="fas fa-car fa-3x"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div class="car-overlay-fav">
                                        <div class="mb-2">
                                            <i class="fas fa-calendar-alt mr-1"></i>
                                            <span id="days-since-<?= $favorite['id'] ?>"></span> days ago
                                        </div>
                                        <div>
                                            <i class="fas fa-car mr-1"></i>
                                            Booked <?= $favorite['total_bookings_for_car'] ?> times
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="car-body-fav">
                                    <h5 class="car-title-fav"><?= htmlspecialchars($favorite['brand'].' '.$favorite['model']) ?></h5>
                                    <div class="car-meta-fav">
                                        <span><i class="fas fa-calendar-alt"></i> <?= $favorite['year'] ?></span>
                                        <span><i class="fas fa-gas-pump"></i> <?= $favorite['price_per_day'] < 60 ? 'Economy' : 'Premium' ?></span>
                                        <span><i class="fas fa-road"></i> <?= rand(25, 35) ?> MPG</span>
                                    </div>
                                    <div class="price-tag-fav">$<?= number_format($favorite['price_per_day'], 0) ?>/day</div>
                                    
                                    <div class="action-buttons-fav">
                                        <button class="btn btn-primary-fav btn-fav" onclick="bookNow(<?= $favorite['id'] ?>, '<?= htmlspecialchars($favorite['brand'].' '.$favorite['model']) ?>', <?= $favorite['price_per_day'] ?>, '<?= !empty($favorite['photo']) ? htmlspecialchars($favorite['photo']) : '' ?>')">
                                            <i class="fas fa-calendar-plus mr-1"></i>Book Now
                                        </button>
                                        <button class="btn btn-outline-danger-fav btn-fav" onclick="removeFavorite(<?= $favorite['id'] ?>)">
                                            <i class="fas fa-trash mr-1"></i>Remove
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="main-footer">
        <strong>© 2024 Car Rental System.</strong> All rights reserved.
        <div class="float-right d-none d-sm-inline-block">
            <small>Saved <?= count($favorites) ?> favorites</small>
        </div>
    </footer>
</div>

<!-- Notification Container -->
<div id="notificationContainer"></div>

<!-- Scripts -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<script>
$(document).ready(function() {
    
    // Search functionality
    $('#favoriteSearch').on('keyup', function() {
        let searchTerm = $(this).val().toLowerCase();
        $('.favorite-car-card').each(function() {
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
    $('.filter-btn').on('click', function() {
        let filter = $(this).data('filter');
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');
        
        switch(filter) {
            case 'all':
                $('.favorite-car-card').fadeIn(300);
                break;
            case 'economy':
                $('.favorite-car-card[data-type="economy"]').fadeIn(300);
                $('.favorite-car-card[data-type="premium"]').fadeOut(300);
                break;
            case 'premium':
                $('.favorite-car-card[data-type="premium"]').fadeIn(300);
                $('.favorite-car-card[data-type="economy"]').fadeOut(300);
                break;
            case 'recent':
                $('.favorite-car-card').sort(function(a, b) {
                    return $(b).data('added') - $(a).data('added');
                }).each(function() {
                    $(this).fadeIn(300);
                });
                break;
        }
    });
    
    // Calculate days since added
    $('.favorite-car-card').each(function() {
        let addedTime = $(this).data('added') * 1000; // Convert to milliseconds
        let now = Date.now();
        let daysAgo = Math.floor((now - addedTime) / (1000 * 60 * 60 * 24));
        let cardId = $(this).attr('id') || 'card-' + Math.random().toString(36).substr(2, 9);
        $(this).attr('id', cardId);
        
        if (daysAgo === 0) {
            $('#days-since-' + $(this).data('id')).text('Today');
        } else if (daysAgo === 1) {
            $('#days-since-' + $(this).data('id')).text('1 day');
        } else {
            $('#days-since-' + $(this).data('id')).text(daysAgo + ' days');
        }
    });
    
    // Book now functionality
    window.bookNow = function(carId, carName, price, image) {
        // Open booking modal (same as dashboard)
        if (typeof openBookingModal === 'function') {
            openBookingModal(carId, carName, price, image);
        } else {
            // Fallback - redirect to booking page
            window.location.href = `booking.php?car_id=${carId}`;
        }
    };
    
    // Remove from favorites
    window.removeFavorite = function(favoriteId) {
        if (confirm('Remove this car from your favorites?')) {
            let card = $(`[data-favorite-id="${favoriteId}"]`);
            let originalText = card.find('.btn-outline-danger-fav').html();
            
            card.find('.btn-outline-danger-fav')
                .prop('disabled', true)
                .html('<i class="fas fa-spinner fa-spin mr-1"></i>Removing...');
            
            $.ajax({
                url: 'favorites.php',
                type: 'POST',
                data: { action: 'remove', favorite_id: favoriteId, car_id: card.find('.favorite-car-card').data('car-id') },
                dataType: 'json',
                success: function(response) {
                    if (response.success) {
                        showNotification(response.message, 'success');
                        card.fadeOut(300, function() {
                            $(this).remove();
                            
                            // Update favorite count
                            let currentCount = parseInt($('.favorite-count').text());
                            $('.favorite-count').text(currentCount - 1);
                            
                            // Check if no favorites left
                            if ($('.favorite-car-card').length === 0) {
                                location.reload();
                            }
                        });
                    } else {
                        showNotification(response.message, 'error');
                        card.find('.btn-outline-danger-fav')
                            .prop('disabled', false)
                            .html(originalText);
                    }
                },
                error: function() {
                    showNotification('Connection error. Please try again.', 'error');
                    card.find('.btn-outline-danger-fav')
                        .prop('disabled', false)
                        .html(originalText);
                }
            });
        }
    };
    
    // Notification system
    function showNotification(message, type) {
        let notification = $(`
            <div class="notification ${type}">
                <div class="d-flex align-items-center">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'} mr-2"></i>
                    <span>${message}</span>
                </div>
                <button type="button" class="close mt-n1" onclick="$(this).parent().fadeOut(300, function(){$(this).remove()})">
                    <span>&times;</span>
                </button>
            </div>
        `);
        
        $('#notificationContainer').append(notification);
        notification.fadeIn(300);
        
        setTimeout(() => {
            notification.fadeOut(300, function() {
                $(this).remove();
            });
        }, 4000);
    }
    
    // Add to favorites from other pages (for AJAX calls)
    window.addToFavorites = function(carId) {
        $.ajax({
            url: 'favorites.php',
            type: 'POST',
            data: { action: 'add', car_id: carId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showNotification(response.message, 'success');
                    // Update heart icon
                    $(`[data-car-id="${carId}"] .heart-icon`).removeClass('far').addClass('fas text-warning');
                } else {
                    showNotification(response.message, 'error');
                }
            },
            error: function() {
                showNotification('Connection error. Please try again.', 'error');
            }
        });
    };
    
    // Remove from favorites (for AJAX calls)
    window.removeFromFavorites = function(carId) {
        $.ajax({
            url: 'favorites.php',
            type: 'POST',
            data: { action: 'remove', car_id: carId },
            dataType: 'json',
            success: function(response) {
                if (response.success) {
                    showNotification(response.message, 'success');
                    // Update heart icon
                    $(`[data-car-id="${carId}"] .heart-icon`).removeClass('fas text-warning').addClass('far');
                } else {
                    showNotification(response.message, 'error');
                }
            },
            error: function() {
                showNotification('Connection error. Please try again.', 'error');
            }
        });
    };
});
</script>

</body>
</html>
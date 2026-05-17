<?php session_start();
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

// Get statistics
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM users"))['count'];
$total_workers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM workers WHERE status = 'approved'"))['count'];
$pending_workers = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM workers WHERE status = 'pending'"))['count'];
$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings"))['count'];
$pending_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE status = 'pending'"))['count'];
$total_categories = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM categories"))['count'];
$total_services = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM services"))['count'];
$total_revenue = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM bookings WHERE status = 'completed'"))['total'] ?? 0;
$today = date('Y-m-d');
$week_start = date('Y-m-d', strtotime('monday this week'));
$month_start = date('Y-m-01');

// Recent bookings
$recent_bookings = mysqli_query($conn, "SELECT b.*, u.full_name as user_name, s.name as service_name 
                                        FROM bookings b 
                                        JOIN users u ON b.user_id = u.id 
                                        JOIN services s ON b.service_id = s.id 
                                        ORDER BY b.created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>
            
            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="booking-analytics.php?date_from=<?php echo urlencode($today); ?>&date_to=<?php echo urlencode($today); ?>" class="btn btn-sm btn-outline-secondary">Today</a>
                            <a href="booking-analytics.php?date_from=<?php echo urlencode($week_start); ?>&date_to=<?php echo urlencode($today); ?>" class="btn btn-sm btn-outline-secondary">This Week</a>
                            <a href="revenue-report.php?date_from=<?php echo urlencode($month_start); ?>&date_to=<?php echo urlencode($today); ?>" class="btn btn-sm btn-outline-secondary">This Month</a>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <a href="manage-users.php" class="text-decoration-none text-reset d-block">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Users</div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $total_users; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </a>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <a href="manage-workers.php" class="text-decoration-none text-reset d-block">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Active Workers</div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $total_workers; ?></div>
                                        <?php if($pending_workers > 0): ?>
                                            <small class="text-warning"><?php echo $pending_workers; ?> pending approval</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-user-tie fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </a>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <a href="manage-bookings.php" class="text-decoration-none text-reset d-block">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Bookings</div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo $total_bookings; ?></div>
                                        <?php if($pending_bookings > 0): ?>
                                            <small class="text-warning"><?php echo $pending_bookings; ?> pending</small>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </a>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <a href="revenue-report.php" class="text-decoration-none text-reset d-block">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Total Revenue</div>
                                        <div class="h5 mb-0 font-weight-bold"><?php echo format_price($total_revenue); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                        </a>
                    </div>
                </div>

                <!-- Secondary Stats -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <a href="manage-categories.php" class="text-decoration-none text-reset d-block">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-list fa-3x text-primary mb-3"></i>
                                <h5>Categories</h5>
                                <h3 class="mb-0"><?php echo $total_categories; ?></h3>
                            </div>
                        </div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="manage-services.php" class="text-decoration-none text-reset d-block">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-concierge-bell fa-3x text-success mb-3"></i>
                                <h5>Services</h5>
                                <h3 class="mb-0"><?php echo $total_services; ?></h3>
                            </div>
                        </div>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="booking-analytics.php" class="text-decoration-none text-reset d-block">
                        <div class="card">
                            <div class="card-body text-center">
                                <i class="fas fa-star fa-3x text-warning mb-3"></i>
                                <h5>Booking Analytics</h5>
                                <h3 class="mb-0">Open</h3>
                            </div>
                        </div>
                        </a>
                    </div>
                </div>

                <!-- Recent Bookings -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Recent Bookings</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Customer</th>
                                        <th>Service</th>
                                        <th>Date</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($booking = mysqli_fetch_assoc($recent_bookings)): ?>
                                    <tr>
                                        <td>#<?php echo $booking['id']; ?></td>
                                        <td><?php echo $booking['user_name']; ?></td>
                                        <td><?php echo $booking['service_name']; ?></td>
                                        <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                        <td><?php echo format_price($booking['total_price']); ?></td>
                                        <td>
                                            <?php
                                            $badge_class = 'secondary';
                                            if($booking['status'] == 'completed') $badge_class = 'success';
                                            elseif($booking['status'] == 'in_progress') $badge_class = 'info';
                                            elseif($booking['status'] == 'pending') $badge_class = 'warning';
                                            elseif($booking['status'] == 'cancelled') $badge_class = 'danger';
                                            ?>
                                            <span class="badge bg-<?php echo $badge_class; ?>"><?php echo ucfirst($booking['status']); ?></span>
                                        </td>
                                        <td>
                                            <a href="manage-bookings.php?id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-primary">View</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

<?php session_start();
require_once '../config.php';

if (!is_worker_logged_in()) {
    redirect('worker/login.php');
}

$worker_id = $_SESSION['worker_id'];
sync_worker_availability_by_bookings($worker_id);
$worker = get_worker_data($worker_id);

// Get statistics
$total_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE worker_id = $worker_id"))['count'];
$pending_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE worker_id = $worker_id AND status IN ('assigned', 'in_progress')"))['count'];
$completed_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE worker_id = $worker_id AND status = 'completed'"))['count'];
$total_earnings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM bookings WHERE worker_id = $worker_id AND status = 'completed'"))['total'] ?? 0;

// Handle availability update
if (isset($_POST['update_availability'])) {
    $availability = sanitize($_POST['availability']);
    mysqli_query($conn, "UPDATE workers SET availability='$availability' WHERE id=$worker_id");
    sync_worker_availability_by_bookings($worker_id);
    header("Location: dashboard.php?msg=updated");
    exit();
}

// Get assigned jobs
$jobs = mysqli_query($conn, "SELECT b.*, s.name as service_name, s.duration,
                              u.full_name as customer_name, u.phone as customer_phone,
                              c.name as category_name
                              FROM bookings b 
                              JOIN services s ON b.service_id = s.id 
                              JOIN users u ON b.user_id = u.id
                              JOIN categories c ON s.category_id = c.id
                              WHERE b.worker_id = $worker_id 
                              ORDER BY b.booking_date DESC, b.booking_time DESC LIMIT 5");

$message = '';
if (isset($_GET['msg']) && $_GET['msg'] == 'updated') {
    $message = '<div class="alert alert-success alert-dismissible fade show">Availability updated!<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Dashboard - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .sidebar {
            background: #f8f9fa;
            min-height: calc(100vh - 76px);
            padding: 20px;
        }
        .sidebar .nav-link {
            color: #495057;
            padding: 12px 20px;
            margin-bottom: 5px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
        }
        .stat-card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        .worker-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .availability-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
        }

        /* Hamburger Menu Styles */
        .hamburger-btn {
            display: none;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border: none;
            font-size: 1.3rem;
            cursor: pointer;
            padding: 12px;
            color: white;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(13, 110, 253, 0.3);
            transition: all 0.3s ease;
            position: fixed;
            top: 15px;
            left: 15px;
            z-index: 1050;
        }

        .hamburger-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(13, 110, 253, 0.4);
        }

        .hamburger-btn:active {
            transform: scale(0.95);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            backdrop-filter: blur(4px);
            z-index: 999;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        @keyframes slideIn {
            from { transform: translateX(-100%); }
            to { transform: translateX(0); }
        }

        @media (max-width: 768px) {
            .hamburger-btn {
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .sidebar {
                position: fixed;
                top: 0;
                left: -300px;
                width: 300px;
                height: 100%;
                z-index: 1001;
                transition: left 0.35s cubic-bezier(0.4, 0, 0.2, 1);
                overflow-y: auto;
                padding-top: 20px;
                box-shadow: 5px 0 25px rgba(0,0,0,0.15);
            }

            .sidebar.active {
                left: 0;
            }

            .sidebar.active ~ .sidebar-overlay {
                display: block;
            }

            .sidebar::-webkit-scrollbar {
                width: 6px;
            }

            .sidebar::-webkit-scrollbar-track {
                background: #f1f1f1;
            }

            .sidebar::-webkit-scrollbar-thumb {
                background: var(--primary-color);
                border-radius: 3px;
            }

            .sidebar .close-sidebar {
                display: flex;
                align-items: center;
                justify-content: center;
                position: absolute;
                top: 15px;
                right: 15px;
                background: #fee2e2;
                border: none;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                font-size: 1.2rem;
                cursor: pointer;
                color: #dc2626;
                transition: all 0.3s;
            }

            .sidebar .close-sidebar:hover {
                background: #fecaca;
                transform: rotate(90deg);
            }

            .sidebar .text-center {
                padding-top: 30px;
                border-bottom: 2px solid #e5e7eb;
                padding-bottom: 25px;
                margin-bottom: 20px;
            }

            .sidebar .worker-avatar {
                width: 80px;
                height: 80px;
            }

            .sidebar .nav-link {
                padding: 14px 18px;
                margin-bottom: 8px;
                font-size: 15px;
                border-radius: 10px;
            }

            .sidebar .nav-link i {
                width: 24px;
                text-align: center;
            }

            main {
                width: 100% !important;
                padding: 15px !important;
                padding-top: 70px !important;
            }

            /* Mobile Header */
            .mobile-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 15px;
                background: white;
                border-radius: 12px;
                box-shadow: 0 2px 10px rgba(0,0,0,0.08);
                margin-bottom: 20px;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                z-index: 100;
                margin: 0 -12px 20px -12px;
                padding-left: 60px;
            }

            .mobile-header h1 {
                font-size: 1.3rem;
                margin: 0;
            }

            .mobile-header .btn {
                padding: 8px 15px;
                font-size: 13px;
            }

            /* Mobile Stat Cards */
            .stat-card {
                padding: 18px;
                margin-bottom: 12px;
                border-radius: 14px;
            }

            .stat-icon {
                width: 50px;
                height: 50px;
                font-size: 1.3rem;
                border-radius: 14px;
            }

            .stat-card h3 {
                font-size: 1.5rem !important;
            }

            .stat-card small {
                font-size: 11px;
            }

            /* Mobile Skills Card */
            .card.shadow-sm {
                border-radius: 14px;
                margin-bottom: 15px;
            }

            .card-body {
                padding: 15px;
            }

            .card-body h5 {
                font-size: 1rem;
                margin-bottom: 12px;
            }

            .badge {
                font-size: 0.7rem;
                padding: 5px 10px;
            }

            /* Mobile Jobs Table */
            .card.shadow-sm:last-child {
                border-radius: 14px;
                overflow: hidden;
            }

            .card-header {
                padding: 15px;
                flex-direction: column;
                gap: 10px;
                align-items: stretch !important;
            }

            .card-header h5 {
                font-size: 1rem;
                margin-bottom: 0 !important;
            }

            .card-header .btn {
                width: 100%;
            }

            .table {
                font-size: 12px;
            }

            .table th, 
            .table td {
                padding: 10px 8px;
            }

            .table .badge {
                font-size: 0.65rem;
                padding: 4px 8px;
            }

            /* Mobile Empty State */
            .text-center.py-5 {
                padding: 30px 15px !important;
            }

            .text-center.py-5 i {
                font-size: 3rem !important;
            }

            .text-center.py-5 h5 {
                font-size: 1.1rem;
            }

            /* Mobile Modal */
            .modal-dialog {
                margin: 15px;
            }

            .modal-content {
                border-radius: 16px;
            }

            .modal-header {
                padding: 15px 20px;
                border-radius: 16px 16px 0 0;
            }

            .modal-title {
                font-size: 1.1rem;
            }

            .modal-body {
                padding: 20px;
            }

            .modal-footer {
                padding: 15px 20px;
                border-radius: 0 0 16px 16px;
                flex-direction: column;
                gap: 10px;
            }

            .modal-footer .btn {
                width: 100%;
                margin: 0 !important;
            }

            /* Alert improvements */
            .alert {
                padding: 12px 15px;
                font-size: 13px;
                border-radius: 10px;
            }

            /* Form improvements */
            .form-select-lg {
                padding: 12px;
                font-size: 14px;
                border-radius: 10px;
            }
        }

        @media (min-width: 769px) {
            .sidebar .close-sidebar {
                display: none;
            }
            .mobile-header {
                display: none;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Hamburger Button -->
    <button class="hamburger-btn" id="hamburgerBtn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar Overlay for Mobile -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 sidebar" id="workerSidebar">
                <button class="close-sidebar" onclick="toggleSidebar()">
                    <i class="fas fa-times"></i>
                </button>
                <div class="text-center mb-4">
                    <?php if($worker['profile_photo']): ?>
                        <img src="../<?php echo WORKER_PHOTO_DIR . $worker['profile_photo']; ?>" class="worker-avatar mb-3">
                    <?php else: ?>
                        <div class="worker-avatar mx-auto mb-3 bg-primary text-white d-flex align-items-center justify-content-center" style="font-size: 2.5rem;">
                            <?php echo strtoupper(substr($worker['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <h5 class="mb-0"><?php echo $worker['full_name']; ?></h5>
                    <small class="text-muted"><?php echo $worker['email']; ?></small>
                    <div class="mt-2">
                        <?php
                        $badge_color = $worker['availability'] == 'available' ? 'success' : ($worker['availability'] == 'busy' ? 'warning' : 'secondary');
                        ?>
                        <span class="badge bg-<?php echo $badge_color; ?>">
                            <?php echo ucfirst($worker['availability']); ?>
                        </span>
                    </div>
                </div>
                
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="jobs.php">
                            <i class="fas fa-briefcase"></i> My Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="earnings.php">
                            <i class="fas fa-wallet"></i> Earnings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="settings.php">
                            <i class="fas fa-cog"></i> Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-danger" href="../auth/logout.php">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h1 class="h2">Dashboard</h1>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#availabilityModal">
                        <i class="fas fa-toggle-on"></i> Update Availability
                    </button>
                </div>

                <?php echo $message; ?>

                <!-- Statistics Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <i class="fas fa-briefcase"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">Total Jobs</small>
                                    <h3 class="mb-0"><?php echo $total_jobs; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">Active Jobs</small>
                                    <h3 class="mb-0"><?php echo $pending_jobs; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">Completed</small>
                                    <h3 class="mb-0"><?php echo $completed_jobs; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="stat-card">
                            <div class="d-flex align-items-center">
                                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                                    <i class="fas fa-rupee-sign"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">Total Earnings</small>
                                    <h3 class="mb-0"><?php echo format_price($total_earnings); ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Skills Card -->
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="mb-3"><i class="fas fa-tools"></i> Your Skills</h5>
                        <?php 
                        $skills = explode(', ', $worker['skills']);
                        foreach($skills as $skill): 
                        ?>
                            <span class="badge bg-primary me-2 mb-2" style="font-size: 0.9rem; padding: 8px 15px;">
                                <?php echo $skill; ?>
                            </span>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Jobs -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0">Recent Jobs</h5>
                            <a href="jobs.php" class="btn btn-sm btn-outline-primary">View All Jobs</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($jobs) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Job ID</th>
                                            <th>Service</th>
                                            <th>Customer</th>
                                            <th>Date & Time</th>
                                            <th>Location</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($job = mysqli_fetch_assoc($jobs)): ?>
                                        <tr>
                                            <td><strong>#<?php echo $job['id']; ?></strong></td>
                                            <td><?php echo $job['service_name']; ?></td>
                                            <td>
                                                <?php echo $job['customer_name']; ?><br>
                                                <small><?php echo $job['customer_phone']; ?></small>
                                            </td>
                                            <td>
                                                <?php echo date('M d, Y', strtotime($job['booking_date'])); ?><br>
                                                <small><?php echo date('h:i A', strtotime($job['booking_time'])); ?></small>
                                            </td>
                                            <td><?php echo $job['city']; ?></td>
                                            <td><strong><?php echo format_price($job['total_price']); ?></strong></td>
                                            <td>
                                                <?php
                                                $badge_class = 'secondary';
                                                if($job['status'] == 'completed') $badge_class = 'success';
                                                elseif($job['status'] == 'in_progress') $badge_class = 'info';
                                                elseif($job['status'] == 'assigned') $badge_class = 'primary';
                                                ?>
                                                <span class="badge bg-<?php echo $badge_class; ?>">
                                                    <?php echo ucfirst(str_replace('_', ' ', $job['status'])); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-briefcase fa-4x text-muted mb-3"></i>
                                <h5>No jobs assigned yet</h5>
                                <p class="text-muted">Jobs will appear here once admin assigns them to you.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Update Availability Modal -->
    <div class="modal fade" id="availabilityModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Update Availability</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Current Status</label>
                            <select name="availability" class="form-select form-select-lg">
                                <option value="available" <?php echo $worker['availability'] == 'available' ? 'selected' : ''; ?>>
                                    ✅ Available - Ready to take jobs
                                </option>
                                <option value="busy" <?php echo $worker['availability'] == 'busy' ? 'selected' : ''; ?>>
                                    ⏳ Busy - Currently working
                                </option>
                                <option value="offline" <?php echo $worker['availability'] == 'offline' ? 'selected' : ''; ?>>
                                    ⭕ Offline - Not available
                                </option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_availability" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('workerSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const hamburgerBtn = document.getElementById('hamburgerBtn');
            
            sidebar.classList.toggle('active');
            
            if (sidebar.classList.contains('active')) {
                overlay.style.display = 'block';
                hamburgerBtn.style.display = 'none';
            } else {
                overlay.style.display = 'none';
                hamburgerBtn.style.display = 'block';
            }
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('workerSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const hamburgerBtn = document.getElementById('hamburgerBtn');
            
            if (window.innerWidth <= 768 && sidebar.classList.contains('active')) {
                if (!sidebar.contains(e.target) && e.target !== hamburgerBtn && !hamburgerBtn.contains(e.target)) {
                    sidebar.classList.remove('active');
                    overlay.style.display = 'none';
                    hamburgerBtn.style.display = 'block';
                }
            }
        });
    </script>
</body>
</html>

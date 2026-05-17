<?php session_start();
require_once '../config.php';

if (!is_worker_logged_in()) {
    redirect('worker/login.php');
}

ensure_notifications_table();

$worker_id = $_SESSION['worker_id'];
sync_worker_availability_by_bookings($worker_id);
$worker = get_worker_data($worker_id);
ensure_booking_completion_columns();
$min_proof_images = max(2, (int)get_setting('worker_min_proof_images', '2'));
$require_proof_before_approval = get_setting('require_proof_before_approval', '1') === '1';

// Handle job status update
if (isset($_POST['update_status'])) {
    $job_id = intval($_POST['job_id']);
    $status = sanitize($_POST['status']);

    $booking_result = mysqli_query($conn, "SELECT id, status, completion_requested_at, completion_auto_closed FROM bookings WHERE id = $job_id AND worker_id = $worker_id LIMIT 1");
    $booking = mysqli_fetch_assoc($booking_result);

    if (!$booking) {
        header("Location: jobs.php?msg=invalid");
        exit();
    }

    if ($status === 'arrived' && in_array($booking['status'], ['assigned', 'scheduled', 'confirmed'])) {
        $status_set_sql = build_booking_status_update_clause('arrived');
        mysqli_query($conn, "UPDATE bookings SET $status_set_sql WHERE id=$job_id AND worker_id=$worker_id");
        $u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id FROM bookings WHERE id = $job_id LIMIT 1"));
        if ($u) {
            notify_user((int)$u['user_id'], 'Worker Arrived', 'Worker has arrived for booking #' . $job_id . '.', 'booking');
        }
        header("Location: jobs.php?msg=arrived");
        exit();
    }

    if ($status === 'in_progress' && in_array($booking['status'], ['assigned', 'arrived'])) {
        $status_set_sql = build_booking_status_update_clause('in_progress');
        mysqli_query($conn, "UPDATE bookings SET $status_set_sql WHERE id=$job_id AND worker_id=$worker_id");
        $u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id FROM bookings WHERE id = $job_id LIMIT 1"));
        if ($u) {
            notify_user((int)$u['user_id'], 'Work Started', 'Work has started for your booking #' . $job_id . '.', 'booking');
        }
        header("Location: jobs.php?msg=started");
        exit();
    }

    if (!$require_proof_before_approval && $status === 'request_completion' && in_array($booking['status'], ['in_progress', 'arrived'], true)) {
        mysqli_query($conn, "UPDATE bookings SET completion_requested_at = NOW(), completion_auto_closed = 0 WHERE id=$job_id AND worker_id=$worker_id");
        $u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id FROM bookings WHERE id = $job_id LIMIT 1"));
        if ($u) {
            notify_user((int)$u['user_id'], 'Completion Approval Needed', 'Worker requested completion approval for booking #' . $job_id . '.', 'completion_approval');
        }
        header("Location: jobs.php?msg=approval_requested");
        exit();
    }

    header("Location: jobs.php?msg=invalid");
    exit();
}

if (isset($_POST['upload_completion_proof'])) {
    $job_id = intval($_POST['job_id']);
    $booking_result = mysqli_query($conn, "SELECT id, status FROM bookings WHERE id = $job_id AND worker_id = $worker_id LIMIT 1");
    $booking = mysqli_fetch_assoc($booking_result);

    if (!$booking || $booking['status'] === 'completed' || !in_array($booking['status'], ['in_progress', 'arrived'], true)) {
        header("Location: jobs.php?msg=invalid");
        exit();
    }

    if (
        !isset($_FILES['completion_proof'])
        || !is_array($_FILES['completion_proof']['name'])
        || count(array_filter($_FILES['completion_proof']['name'])) < $min_proof_images
    ) {
        header("Location: jobs.php?msg=proof_min_two");
        exit();
    }

    $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB

    $uploaded_files = [];
    $total_files = count($_FILES['completion_proof']['name']);
    for ($i = 0; $i < $total_files; $i++) {
        $name = $_FILES['completion_proof']['name'][$i] ?? '';
        $type = $_FILES['completion_proof']['type'][$i] ?? '';
        $size = (int)($_FILES['completion_proof']['size'][$i] ?? 0);
        $tmp_name = $_FILES['completion_proof']['tmp_name'][$i] ?? '';
        $error = (int)($_FILES['completion_proof']['error'][$i] ?? UPLOAD_ERR_NO_FILE);

        if ($name === '' || $error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($error !== UPLOAD_ERR_OK) {
            header("Location: jobs.php?msg=proof_upload_failed");
            exit();
        }
        if (!in_array($type, $allowed_types, true) || $size > $max_size) {
            header("Location: jobs.php?msg=proof_invalid");
            exit();
        }

        $ext = pathinfo($name, PATHINFO_EXTENSION);
        $proof_name = 'proof_' . $job_id . '_' . time() . '_' . mt_rand(1000, 9999) . '_' . $i . '.' . strtolower($ext);
        $proof_path = JOB_PROOF_DIR . $proof_name;

        if (!move_uploaded_file($tmp_name, '../' . $proof_path)) {
            header("Location: jobs.php?msg=proof_upload_failed");
            exit();
        }
        $uploaded_files[] = $proof_name;
    }

    if (count($uploaded_files) < $min_proof_images) {
        header("Location: jobs.php?msg=proof_min_two");
        exit();
    }

    $proof_names_csv = sanitize(implode(',', $uploaded_files));
    mysqli_query(
        $conn,
        "UPDATE bookings
         SET completion_proof_image = '$proof_names_csv',
             proof_uploaded_at = NOW(),
             completion_requested_at = NOW(),
             completion_auto_closed = 0
         WHERE id=$job_id AND worker_id=$worker_id"
    );
    $u = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id FROM bookings WHERE id = $job_id LIMIT 1"));
    if ($u) {
        notify_user((int)$u['user_id'], 'Completion Approval Needed', 'Worker uploaded work images and requested approval for booking #' . $job_id . '.', 'completion_approval');
    }

    header("Location: jobs.php?msg=approval_requested");
    exit();
}

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where = "WHERE b.worker_id = $worker_id";
if ($filter != 'all') {
    $where .= " AND b.status = '$filter'";
}

$snapshot_query = mysqli_query(
    $conn,
    "SELECT COALESCE(
        MD5(
            GROUP_CONCAT(
                CONCAT_WS('|',
                    b.id,
                    b.status,
                    IFNULL(b.arrived_at, ''),
                    IFNULL(b.completion_requested_at, ''),
                    IFNULL(b.completion_proof_image, ''),
                    IFNULL(b.completion_auto_closed, 0)
                )
                ORDER BY b.id SEPARATOR '||'
            )
        ),
        'empty'
    ) AS snapshot_hash
    FROM bookings b
    $where"
);
$snapshot_row = mysqli_fetch_assoc($snapshot_query);
$status_snapshot_hash = $snapshot_row ? $snapshot_row['snapshot_hash'] : 'empty';

if (isset($_GET['ajax']) && $_GET['ajax'] === 'status_snapshot') {
    header('Content-Type: application/json');
    echo json_encode([
        'hash' => $status_snapshot_hash,
        'server_time' => date('c')
    ]);
    exit();
}

// Get all jobs
$jobs = mysqli_query($conn, "SELECT b.*, s.name as service_name, s.duration,
                              u.full_name as customer_name, u.phone as customer_phone, u.email as customer_email,
                              c.name as category_name
                              FROM bookings b 
                              JOIN services s ON b.service_id = s.id 
                              JOIN users u ON b.user_id = u.id
                              JOIN categories c ON s.category_id = c.id
                              $where
                              ORDER BY b.booking_date DESC, b.booking_time DESC");

$message = '';
$msg = isset($_GET['msg']) ? $_GET['msg'] : '';
if ($msg === 'arrived') {
    $message = '<div class="alert alert-success alert-dismissible fade show">Arrival marked. Customer can now see that you have arrived.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
} elseif ($msg === 'started') {
    $message = '<div class="alert alert-success alert-dismissible fade show">Job started successfully.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
} elseif ($msg === 'approval_requested') {
    $message = '<div class="alert alert-info alert-dismissible fade show">Images uploaded and approval request sent to customer.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
} elseif ($msg === 'proof_min_two') {
    $message = '<div class="alert alert-warning alert-dismissible fade show">Please upload at least ' . (int)$min_proof_images . ' images.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
} elseif (in_array($msg, ['proof_invalid', 'proof_upload_failed', 'invalid'], true)) {
    $message = '<div class="alert alert-danger alert-dismissible fade show">Action failed. Please check details and try again.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Jobs - TaskRabbit Worker</title>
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
        .job-card {
            border: 1px solid #e9ecef;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            background: white;
        }
        .job-card:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }
        .worker-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        /* Hamburger Menu Styles */
        .hamburger-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 8px;
            color: var(--dark-color);
        }

        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 999;
        }

        @media (max-width: 768px) {
            .hamburger-btn {
                display: block;
            }

            .sidebar {
                position: fixed;
                top: 0;
                left: -280px;
                width: 280px;
                height: 100%;
                z-index: 1000;
                transition: left 0.3s ease;
                overflow-y: auto;
                padding-top: 60px;
            }

            .sidebar.active {
                left: 0;
            }

            .sidebar.active ~ .sidebar-overlay {
                display: block;
            }

            .sidebar .close-sidebar {
                display: block;
                position: absolute;
                top: 15px;
                right: 15px;
                background: none;
                border: none;
                font-size: 1.5rem;
                cursor: pointer;
                color: #495057;
            }

            .sidebar .text-center {
                padding-top: 20px;
                border-bottom: 1px solid #dee2e6;
                padding-bottom: 20px;
            }

            .sidebar .nav-link {
                padding: 12px 15px;
            }

            main {
                width: 100% !important;
            }
        }

        @media (min-width: 769px) {
            .sidebar .close-sidebar {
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
                </div>
                
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="jobs.php">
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
                <h1 class="h2 mb-4">My Jobs</h1>

                <?php echo $message; ?>

                <!-- Filter Buttons -->
                <div class="mb-4">
                    <div class="btn-group" role="group">
                        <a href="jobs.php?filter=all" class="btn btn-outline-primary <?php echo $filter == 'all' ? 'active' : ''; ?>">
                            All Jobs
                        </a>
                        <a href="jobs.php?filter=assigned" class="btn btn-outline-info <?php echo $filter == 'assigned' ? 'active' : ''; ?>">
                            Assigned
                        </a>
                        <a href="jobs.php?filter=in_progress" class="btn btn-outline-warning <?php echo $filter == 'in_progress' ? 'active' : ''; ?>">
                            In Progress
                        </a>
                        <a href="jobs.php?filter=arrived" class="btn btn-outline-dark <?php echo $filter == 'arrived' ? 'active' : ''; ?>">
                            Arrived
                        </a>
                        <a href="jobs.php?filter=completed" class="btn btn-outline-success <?php echo $filter == 'completed' ? 'active' : ''; ?>">
                            Completed
                        </a>
                    </div>
                </div>

                <!-- Jobs List -->
                <?php if (mysqli_num_rows($jobs) > 0): ?>
                    <?php while($job = mysqli_fetch_assoc($jobs)): ?>
                    <div class="job-card">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="mb-1">
                                            <i class="fas fa-briefcase text-primary"></i>
                                            <?php echo $job['service_name']; ?>
                                        </h5>
                                        <span class="badge bg-secondary"><?php echo $job['category_name']; ?></span>
                                    </div>
                                    <div>
                                        <?php
                                        $badge_class = 'secondary';
                                        if($job['status'] == 'completed') $badge_class = 'success';
                                        elseif($job['status'] == 'in_progress') $badge_class = 'warning';
                                        elseif($job['status'] == 'assigned') $badge_class = 'info';
                                        elseif($job['status'] == 'arrived') $badge_class = 'dark';
                                        ?>
                                        <span class="badge bg-<?php echo $badge_class; ?> fs-6">
                                            <?php echo ucfirst(str_replace('_', ' ', $job['status'])); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <p class="mb-2">
                                            <i class="fas fa-user text-primary"></i>
                                            <strong>Customer:</strong> <?php echo $job['customer_name']; ?>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-phone text-primary"></i>
                                            <strong>Phone:</strong> <?php echo $job['customer_phone']; ?>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-envelope text-primary"></i>
                                            <strong>Email:</strong> <?php echo $job['customer_email']; ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-2">
                                            <i class="fas fa-calendar text-primary"></i>
                                            <strong>Date:</strong> <?php echo date('M d, Y', strtotime($job['booking_date'])); ?>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-clock text-primary"></i>
                                            <strong>Time:</strong> <?php echo date('h:i A', strtotime($job['booking_time'])); ?>
                                        </p>
                                        <p class="mb-2">
                                            <i class="fas fa-map-marker-alt text-primary"></i>
                                            <strong>Location:</strong> <?php echo $job['city']; ?>
                                        </p>
                                    </div>
                                </div>

                                <div class="alert alert-light mb-3">
                                    <strong><i class="fas fa-map-marked-alt"></i> Address:</strong>
                                    <?php echo $job['address']; ?>, <?php echo $job['city']; ?>
                                </div>

                                <?php if($job['latitude'] && $job['longitude']): ?>
                                <div class="mb-3">
                                    <strong><i class="fas fa-map text-primary"></i> Location Map:</strong>
                                    <iframe
                                        title="Customer Location"
                                        style="height: 220px; width: 100%; border: 1px solid #ddd; border-radius: 5px; margin-top: 10px;"
                                        loading="lazy"
                                        referrerpolicy="no-referrer-when-downgrade"
                                        src="https://maps.google.com/maps?q=<?php echo $job['latitude']; ?>,<?php echo $job['longitude']; ?>&z=15&output=embed">
                                    </iframe>
                                    <div class="mt-2">
                                        <a href="https://www.google.com/maps/dir/?api=1&destination=<?php echo $job['latitude']; ?>,<?php echo $job['longitude']; ?>" target="_blank" class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-directions"></i> Get Directions
                                        </a>
                                        <a href="https://www.google.com/maps/search/?api=1&query=<?php echo $job['latitude']; ?>,<?php echo $job['longitude']; ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                            <i class="fas fa-external-link-alt"></i> Open in Maps
                                        </a>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div class="alert alert-warning mb-3">
                                    <i class="fas fa-info-circle"></i> Customer has not shared exact map coordinates for this booking.
                                </div>
                                <?php endif; ?>

                                <?php
                                $awaiting_approval = !empty($job['completion_requested_at']) && $job['status'] !== 'completed';
                                ?>

                                <?php if ($awaiting_approval): ?>
                                <div class="alert alert-warning mb-3 py-2">
                                    <small>
                                        <i class="fas fa-hourglass-half"></i> Completion approval requested from customer.
                                    </small>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="text-end">
                                    <h3 class="text-success mb-3">
                                        <i class="fas fa-rupee-sign"></i><?php echo number_format($job['total_price'], 2); ?>
                                    </h3>
                                    <p class="text-muted mb-3">
                                        <small>Job ID: #<?php echo $job['id']; ?></small><br>
                                        <small>Duration: <?php echo $job['duration']; ?></small>
                                    </p>
                                    
                                    <div class="d-grid gap-2">
                                        <?php if($job['status'] == 'assigned'): ?>
                                        <button class="btn btn-dark" onclick="updateJobStatus(<?php echo $job['id']; ?>, 'arrived')">
                                            <i class="fas fa-map-marker-alt"></i> Arrived
                                        </button>
                                        <?php endif; ?>

                                        <?php if($job['status'] == 'arrived'): ?>
                                        <button class="btn btn-success" onclick="updateJobStatus(<?php echo $job['id']; ?>, 'in_progress')">
                                            <i class="fas fa-play"></i> Start Work
                                        </button>
                                        <?php endif; ?>
                                        
                                        <?php if($job['status'] == 'in_progress'): ?>
                                        <?php if (empty($job['completion_requested_at'])): ?>
                                        <?php if ($require_proof_before_approval): ?>
                                        <button class="btn btn-primary" onclick="openProofModal(<?php echo (int)$job['id']; ?>)">
                                            <i class="fas fa-camera"></i> Click Images & Ask Approval
                                        </button>
                                        <?php else: ?>
                                        <button class="btn btn-primary" onclick="updateJobStatus(<?php echo (int)$job['id']; ?>, 'request_completion')">
                                            <i class="fas fa-paper-plane"></i> Request Customer Approval
                                        </button>
                                        <?php endif; ?>
                                        <?php else: ?>
                                        <button class="btn btn-outline-secondary" disabled>
                                            <i class="fas fa-hourglass-half"></i> Awaiting Customer Approval
                                        </button>
                                        <?php endif; ?>
                                        <?php endif; ?>
                                        <?php if($job['status'] === 'completed' && !empty($job['completion_proof_image'])): ?>
                                            <?php $proof_images = array_values(array_filter(array_map('trim', explode(',', (string)$job['completion_proof_image'])))); ?>
                                            <?php $proof_visible_for_worker = booking_proof_visible_to_non_admin($job); ?>
                                            <button
                                                type="button"
                                                class="btn btn-outline-success btn-sm"
                                                <?php if ($proof_visible_for_worker): ?>
                                                onclick='openProofGallery(<?php echo (int)$job['id']; ?>, <?php echo json_encode($proof_images, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>)'>
                                                <?php else: ?>
                                                disabled title="Proof visible for 24 hours only"
                                                <?php endif; ?>>
                                                <i class="fas fa-images"></i> View Work Uploads
                                            </button>
                                        <?php endif; ?>
                                        
                                        <button class="btn btn-info btn-sm" onclick="viewJobDetails(<?php echo htmlspecialchars(json_encode($job)); ?>)">
                                            <i class="fas fa-eye"></i> View Details
                                        </button>
                                        
                                        <a href="tel:<?php echo $job['customer_phone']; ?>" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-phone"></i> Call Customer
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <?php if($job['notes']): ?>
                        <div class="mt-3 pt-3 border-top">
                            <strong><i class="fas fa-sticky-note text-warning"></i> Customer Notes:</strong>
                            <p class="mb-0 text-muted fst-italic"><?php echo $job['notes']; ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-briefcase fa-5x text-muted mb-4"></i>
                            <h4>No jobs found</h4>
                            <p class="text-muted mb-0">
                                <?php if($filter != 'all'): ?>
                                    No <?php echo str_replace('_', ' ', $filter); ?> jobs at the moment.
                                <?php else: ?>
                                    Jobs will appear here once admin assigns them to you.
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Update Status Form (Hidden) -->
    <form id="statusForm" method="POST" style="display: none;">
        <input type="hidden" name="job_id" id="status_job_id">
        <input type="hidden" name="status" id="status_value">
        <input type="hidden" name="update_status" value="1">
    </form>

    <!-- Job Details Modal -->
    <div class="modal fade" id="jobModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Job Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Service Information</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th>Service:</th><td id="modal_service"></td></tr>
                                <tr><th>Category:</th><td id="modal_category"></td></tr>
                                <tr><th>Duration:</th><td id="modal_duration"></td></tr>
                                <tr><th>Amount:</th><td id="modal_amount"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Customer Details</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th>Name:</th><td id="modal_customer"></td></tr>
                                <tr><th>Phone:</th><td id="modal_phone"></td></tr>
                                <tr><th>Email:</th><td id="modal_email"></td></tr>
                            </table>
                        </div>
                    </div>
                    <div class="mt-3">
                        <h6 class="text-muted mb-2">Full Address</h6>
                        <p id="modal_address" class="alert alert-light"></p>
                    </div>
                    <div class="mt-3" id="modal_map_wrap" style="display:none;">
                        <h6 class="text-muted mb-2">Customer Location</h6>
                        <p class="mb-2"><strong>Coordinates:</strong> <span id="modal_coordinates"></span></p>
                        <div id="modal_map_links"></div>
                    </div>
                    <div>
                        <h6 class="text-muted mb-2">Notes</h6>
                        <p id="modal_notes" class="text-muted fst-italic"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="proofModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title">Upload Work Images</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="job_id" id="proof_job_id">
                        <label class="form-label">Capture Images (minimum <?php echo (int)$min_proof_images; ?>)</label>
                        <input type="file" name="completion_proof[]" id="proof_images_input" class="d-none" accept="image/jpeg,image/png,image/webp" multiple>
                        <div class="d-flex gap-2 mb-2">
                            <button type="button" class="btn btn-success btn-sm d-none" id="capture_image_btn">
                                <i class="fas fa-circle"></i> Capture
                            </button>
                        </div>
                        <video id="proof_camera_preview" class="w-100 rounded border d-none" autoplay playsinline muted style="max-height: 260px; object-fit: cover;"></video>
                        <div id="captured_count" class="small text-muted mt-2">Captured: 0 images</div>
                        <div id="captured_preview" class="d-flex flex-wrap gap-2 mt-2"></div>
                        <small class="text-muted d-block mt-2">Use camera to capture <?php echo (int)$min_proof_images; ?> or more images. Max 5MB each.</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="upload_completion_proof" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Upload & Ask Approval
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="proofGalleryModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Work Uploads</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="proof_gallery_grid" class="row g-3"></div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let statusSnapshotHash = '<?php echo htmlspecialchars($status_snapshot_hash, ENT_QUOTES); ?>';

        async function pollForLiveUpdates() {
            try {
                const response = await fetch(
                    'jobs.php?ajax=status_snapshot&filter=<?php echo urlencode($filter); ?>&_ts=' + Date.now(),
                    { cache: 'no-store' }
                );

                if (!response.ok) {
                    return;
                }

                const data = await response.json();
                if (data.hash && data.hash !== statusSnapshotHash) {
                    window.location.reload();
                }
            } catch (error) {
                // Silent fail; next poll will retry.
            }
        }

        setInterval(pollForLiveUpdates, 4000);

        function updateJobStatus(jobId, status) {
            let message = 'Are you sure you want to update this job status?';
            if (status === 'arrived') {
                message = 'Mark yourself as arrived? Customer will be notified.';
            }

            if(confirm(message)) {
                document.getElementById('status_job_id').value = jobId;
                document.getElementById('status_value').value = status;
                document.getElementById('statusForm').submit();
            }
        }

        function openProofModal(jobId) {
            document.getElementById('proof_job_id').value = jobId;
            const input = document.getElementById('proof_images_input');
            if (input) {
                input.value = '';
            }
            capturedProofFiles = [];
            renderCapturedImages();
            stopProofCamera();
            const proofModalEl = document.getElementById('proofModal');
            const proofModal = new bootstrap.Modal(proofModalEl);
            proofModal.show();
        }
        
        function viewJobDetails(job) {
            document.getElementById('modal_service').textContent = job.service_name;
            document.getElementById('modal_category').textContent = job.category_name;
            document.getElementById('modal_duration').textContent = job.duration;
            document.getElementById('modal_amount').textContent = '₹' + parseFloat(job.total_price).toFixed(2);
            document.getElementById('modal_customer').textContent = job.customer_name;
            document.getElementById('modal_phone').textContent = job.customer_phone;
            document.getElementById('modal_email').textContent = job.customer_email;
            document.getElementById('modal_address').textContent = job.address + ', ' + job.city;
            document.getElementById('modal_notes').textContent = job.notes || 'No additional notes';

            const modalMapWrap = document.getElementById('modal_map_wrap');
            const modalCoordinates = document.getElementById('modal_coordinates');
            const modalMapLinks = document.getElementById('modal_map_links');

            if (job.latitude && job.longitude) {
                modalMapWrap.style.display = 'block';
                modalCoordinates.textContent = job.latitude + ', ' + job.longitude;
                modalMapLinks.innerHTML =
                    '<a href="https://www.google.com/maps/dir/?api=1&destination=' + job.latitude + ',' + job.longitude + '" target="_blank" class="btn btn-sm btn-outline-primary me-2">' +
                    '<i class="fas fa-directions"></i> Get Directions</a>' +
                    '<a href="https://www.google.com/maps/search/?api=1&query=' + job.latitude + ',' + job.longitude + '" target="_blank" class="btn btn-sm btn-outline-secondary">' +
                    '<i class="fas fa-map-marker-alt"></i> Open in Maps</a>';
            } else {
                modalMapWrap.style.display = 'none';
                modalCoordinates.textContent = '';
                modalMapLinks.innerHTML = '';
            }
            
            new bootstrap.Modal(document.getElementById('jobModal')).show();
        }

        let proofCameraStream = null;
        let capturedProofFiles = [];
        let proofCaptureCounter = 0;

        function stopProofCamera() {
            if (proofCameraStream) {
                proofCameraStream.getTracks().forEach(function (t) { t.stop(); });
                proofCameraStream = null;
            }
            const video = document.getElementById('proof_camera_preview');
            video.classList.add('d-none');
            video.srcObject = null;
            document.getElementById('capture_image_btn').classList.add('d-none');
        }

        function syncCapturedFilesToInput() {
            const input = document.getElementById('proof_images_input');
            const dt = new DataTransfer();
            capturedProofFiles.forEach(function (file) { dt.items.add(file); });
            input.files = dt.files;
        }

        function renderCapturedImages() {
            const container = document.getElementById('captured_preview');
            const label = document.getElementById('captured_count');
            container.innerHTML = '';
            capturedProofFiles.forEach(function (file) {
                const url = URL.createObjectURL(file);
                const img = document.createElement('img');
                img.src = url;
                img.alt = 'Captured proof';
                img.style.width = '72px';
                img.style.height = '72px';
                img.style.objectFit = 'cover';
                img.style.borderRadius = '8px';
                img.style.border = '1px solid #dee2e6';
                container.appendChild(img);
            });
            label.textContent = 'Captured: ' + capturedProofFiles.length + ' image' + (capturedProofFiles.length === 1 ? '' : 's');
            syncCapturedFilesToInput();
        }

        async function startProofCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
                proofCameraStream = stream;
                const video = document.getElementById('proof_camera_preview');
                video.srcObject = stream;
                video.classList.remove('d-none');
                document.getElementById('capture_image_btn').classList.remove('d-none');
            } catch (err) {
                alert('Unable to access camera. Please allow camera permission and try again.');
            }
        }

        document.getElementById('capture_image_btn').addEventListener('click', function () {
            const video = document.getElementById('proof_camera_preview');
            if (!video.videoWidth || !video.videoHeight) {
                return;
            }

            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const ctx = canvas.getContext('2d');
            ctx.drawImage(video, 0, 0);

            canvas.toBlob(function (blob) {
                if (!blob) {
                    return;
                }
                proofCaptureCounter += 1;
                const file = new File([blob], 'camera_proof_' + Date.now() + '_' + proofCaptureCounter + '.jpg', { type: 'image/jpeg' });
                capturedProofFiles.push(file);
                renderCapturedImages();
            }, 'image/jpeg', 0.9);
        });

        document.getElementById('proofModal').addEventListener('hidden.bs.modal', function () {
            stopProofCamera();
        });

        document.getElementById('proofModal').addEventListener('shown.bs.modal', function () {
            startProofCamera();
        });

        document.getElementById('proofModal').addEventListener('submit', function (e) {
            const input = document.getElementById('proof_images_input');
            const count = (input && input.files) ? input.files.length : 0;
            const minRequired = <?php echo (int)$min_proof_images; ?>;
            if (count < minRequired) {
                e.preventDefault();
                alert('Please capture at least ' + minRequired + ' images.');
            }
        });

        function openProofGallery(bookingId, images) {
            const grid = document.getElementById('proof_gallery_grid');
            grid.innerHTML = '';

            (images || []).forEach(function (imgName) {
                const url = '../booking/proof.php?booking_id=' + encodeURIComponent(bookingId) + '&image=' + encodeURIComponent(imgName);
                const col = document.createElement('div');
                col.className = 'col-md-4';
                col.innerHTML =
                    '<a href="' + url + '" target="_blank" class="d-block border rounded p-1 text-decoration-none">' +
                        '<img src="' + url + '" alt="Work upload" class="img-fluid rounded" style="width:100%;height:180px;object-fit:cover;">' +
                    '</a>';
                grid.appendChild(col);
            });

            new bootstrap.Modal(document.getElementById('proofGalleryModal')).show();
        }

        // Hamburger Menu Toggle Function
        function toggleSidebar() {
            const sidebar = document.getElementById('workerSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const hamburgerBtn = document.getElementById('hamburgerBtn');
            
            if (!sidebar) return;
            
            sidebar.classList.toggle('active');
            
            if (sidebar.classList.contains('active')) {
                if (overlay) overlay.style.display = 'block';
                if (hamburgerBtn) hamburgerBtn.style.display = 'none';
            } else {
                if (overlay) overlay.style.display = 'none';
                if (hamburgerBtn) hamburgerBtn.style.display = 'block';
            }
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('workerSidebar');
            const overlay = document.getElementById('sidebarOverlay');
            const hamburgerBtn = document.getElementById('hamburgerBtn');
            
            if (!sidebar) return;
            
            if (window.innerWidth <= 768 && sidebar.classList.contains('active')) {
                if (!sidebar.contains(e.target) && e.target !== hamburgerBtn && (!hamburgerBtn || !hamburgerBtn.contains(e.target))) {
                    sidebar.classList.remove('active');
                    if (overlay) overlay.style.display = 'none';
                    if (hamburgerBtn) hamburgerBtn.style.display = 'block';
                }
            }
        });
    </script>
</body>
</html>

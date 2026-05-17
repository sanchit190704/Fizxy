<?php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

ensure_notifications_table();

$user_id = $_SESSION['user_id'];
$user = get_user_data($user_id);
ensure_booking_completion_columns();

// Handle booking cancellation
if (isset($_GET['cancel']) && isset($_GET['id'])) {
    $booking_id = intval($_GET['id']);
    $status_set_sql = build_booking_status_update_clause('cancelled');
    mysqli_query($conn, "UPDATE bookings SET $status_set_sql WHERE id=$booking_id AND user_id=$user_id");
    $w = mysqli_fetch_assoc(mysqli_query($conn, "SELECT worker_id FROM bookings WHERE id = $booking_id LIMIT 1"));
    if (!empty($w['worker_id'])) {
        sync_worker_availability_by_bookings((int)$w['worker_id']);
        notify_worker((int)$w['worker_id'], 'Booking Cancelled', 'Customer cancelled booking #' . $booking_id . '.', 'job', true);
    }
    header("Location: bookings.php?msg=cancelled");
    exit();
}

// Handle customer completion approval
if (isset($_POST['approve_completion']) && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);

    $booking_result = mysqli_query(
        $conn,
        "SELECT id, status, completion_requested_at
         FROM bookings
         WHERE id = $booking_id AND user_id = $user_id
         LIMIT 1"
    );
    $booking = mysqli_fetch_assoc($booking_result);

    if ($booking && !empty($booking['completion_requested_at']) && $booking['status'] !== 'completed' && (int)($booking['completion_auto_closed'] ?? 0) !== 2) {
        $status_set_sql = build_booking_status_update_clause('completed');
        mysqli_query(
            $conn,
            "UPDATE bookings
             SET $status_set_sql,
                 completion_auto_closed = 0
             WHERE id = $booking_id AND user_id = $user_id"
        );
        $w = mysqli_fetch_assoc(mysqli_query($conn, "SELECT worker_id FROM bookings WHERE id = $booking_id LIMIT 1"));
        if (!empty($w['worker_id'])) {
            sync_worker_availability_by_bookings((int)$w['worker_id']);
            notify_worker((int)$w['worker_id'], 'Completion Approved', 'Customer approved completion for booking #' . $booking_id . '.', 'job', true);
        }
        header("Location: bookings.php?msg=approved");
        exit();
    }

    header("Location: bookings.php?msg=invalid");
    exit();
}

if (isset($_POST['reject_completion']) && isset($_POST['booking_id'])) {
    $booking_id = intval($_POST['booking_id']);

    $booking_result = mysqli_query(
        $conn,
        "SELECT id, status, completion_requested_at, worker_id
         FROM bookings
         WHERE id = $booking_id AND user_id = $user_id
         LIMIT 1"
    );
    $booking = mysqli_fetch_assoc($booking_result);

    if ($booking && !empty($booking['completion_requested_at']) && $booking['status'] !== 'completed') {
        mysqli_query(
            $conn,
            "UPDATE bookings
             SET completion_requested_at = NULL,
                 completion_auto_closed = 2,
                 status = CASE WHEN status = 'arrived' THEN 'arrived' ELSE 'in_progress' END
             WHERE id = $booking_id AND user_id = $user_id"
        );
        if (!empty($booking['worker_id'])) {
            sync_worker_availability_by_bookings((int)$booking['worker_id']);
            notify_worker((int)$booking['worker_id'], 'Completion Rejected', 'Customer rejected completion for booking #' . $booking_id . '. Continue work and request approval again.', 'job', true);
        }
        header("Location: bookings.php?msg=rejected");
        exit();
    }

    header("Location: bookings.php?msg=invalid");
    exit();
}

// Filter by status
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$where = "WHERE b.user_id = $user_id";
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

// Get all bookings
$bookings = mysqli_query($conn, "SELECT b.*, s.name as service_name, s.duration, 
                                  w.full_name as worker_name, w.phone as worker_phone,
                                  c.name as category_name
                                  FROM bookings b 
                                  JOIN services s ON b.service_id = s.id 
                                  JOIN categories c ON s.category_id = c.id
                                  LEFT JOIN workers w ON b.worker_id = w.id
                                  $where
                                  ORDER BY b.created_at DESC");

$message = '';
if (isset($_GET['msg']) && $_GET['msg'] == 'cancelled') {
    $message = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    Booking cancelled successfully!
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
} elseif (isset($_GET['msg']) && $_GET['msg'] == 'approved') {
    $message = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                    Work approved successfully. Booking marked completed.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
} elseif (isset($_GET['msg']) && $_GET['msg'] == 'rejected') {
    $message = '<div class="alert alert-warning alert-dismissible fade show" role="alert">
                    Completion request rejected. Worker has been notified to continue work.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
} elseif (isset($_GET['msg']) && $_GET['msg'] == 'invalid') {
    $message = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                    Unable to process this request.
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-panel.css">
    <style>
        .booking-card {
            border: 1px solid #e3e8ee;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            transition: all 0.3s;
            background: white;
        }
        .booking-card:hover {
            box-shadow: 0 4px 12px rgba(2, 6, 23, 0.06);
        }
        .timeline {
            position: relative;
            padding-left: 30px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 8px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #e9ecef;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 20px;
        }
        .timeline-item::before {
            content: '';
            position: absolute;
            left: -26px;
            top: 5px;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: #e9ecef;
            border: 3px solid white;
        }
        .timeline-item.active::before {
            background: var(--primary-color);
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid user-shell">
        <div class="user-layout">
            <?php $active_page = 'bookings'; include 'includes/sidebar.php'; ?>

            <main class="user-main">
                <div class="user-page-head">
                    <h1>My Bookings</h1>
                    <a href="../pages/services.php" class="btn btn-primary">
                        <i class="fas fa-plus"></i> New Booking
                    </a>
                </div>

                <?php echo $message; ?>

                <!-- Filter Buttons -->
                <div class="mb-4">
                    <div class="btn-group flex-wrap" role="group">
                        <a href="bookings.php?filter=all" class="btn btn-outline-secondary <?php echo $filter == 'all' ? 'active' : ''; ?>">
                            All
                        </a>
                        <a href="bookings.php?filter=pending" class="btn btn-outline-secondary <?php echo $filter == 'pending' ? 'active' : ''; ?>">
                            Pending
                        </a>
                        <a href="bookings.php?filter=confirmed" class="btn btn-outline-secondary <?php echo $filter == 'confirmed' ? 'active' : ''; ?>">
                            Confirmed
                        </a>
                        <a href="bookings.php?filter=assigned" class="btn btn-outline-secondary <?php echo $filter == 'assigned' ? 'active' : ''; ?>">
                            Assigned
                        </a>
                        <a href="bookings.php?filter=scheduled" class="btn btn-outline-secondary <?php echo $filter == 'scheduled' ? 'active' : ''; ?>">
                            Scheduled
                        </a>
                        <a href="bookings.php?filter=arrived" class="btn btn-outline-secondary <?php echo $filter == 'arrived' ? 'active' : ''; ?>">
                            Arrived
                        </a>
                        <a href="bookings.php?filter=in_progress" class="btn btn-outline-secondary <?php echo $filter == 'in_progress' ? 'active' : ''; ?>">
                            In Progress
                        </a>
                        <a href="bookings.php?filter=completed" class="btn btn-outline-secondary <?php echo $filter == 'completed' ? 'active' : ''; ?>">
                            Completed
                        </a>
                        <a href="bookings.php?filter=cancelled" class="btn btn-outline-secondary <?php echo $filter == 'cancelled' ? 'active' : ''; ?>">
                            Cancelled
                        </a>
                    </div>
                </div>

                <!-- Bookings List -->
                <?php if (mysqli_num_rows($bookings) > 0): ?>
                    <?php while($booking = mysqli_fetch_assoc($bookings)): ?>
                    <div class="booking-card">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h5 class="mb-1"><?php echo $booking['service_name']; ?></h5>
                                        <span class="badge bg-secondary"><?php echo $booking['category_name']; ?></span>
                                    </div>
                                    <div>
                                        <?php
                                        $badge_class = 'secondary';
                                        if($booking['status'] == 'completed') $badge_class = 'success';
                                        elseif($booking['status'] == 'in_progress') $badge_class = 'info';
                                        elseif($booking['status'] == 'assigned') $badge_class = 'primary';
                                        elseif($booking['status'] == 'arrived') $badge_class = 'dark';
                                        elseif($booking['status'] == 'pending') $badge_class = 'warning';
                                        elseif($booking['status'] == 'cancelled') $badge_class = 'danger';
                                        ?>
                                        <span class="badge bg-<?php echo $badge_class; ?> fs-6">
                                            <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-md-6">
                                        <p class="mb-1">
                                            <i class="fas fa-calendar text-primary"></i>
                                            <strong>Date:</strong> <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?>
                                        </p>
                                        <p class="mb-1">
                                            <i class="fas fa-clock text-primary"></i>
                                            <strong>Time:</strong> <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                        </p>
                                    </div>
                                    <div class="col-md-6">
                                        <p class="mb-1">
                                            <i class="fas fa-map-marker-alt text-primary"></i>
                                            <strong>Location:</strong> <?php echo $booking['city']; ?>
                                        </p>
                                        <p class="mb-1">
                                            <i class="fas fa-hourglass-half text-primary"></i>
                                            <strong>Duration:</strong> <?php echo $booking['duration']; ?>
                                        </p>
                                    </div>
                                </div>

                                <?php if($booking['worker_name']): ?>
                                <div class="alert alert-info mb-0">
                                    <strong><i class="fas fa-user-tie"></i> Worker Assigned:</strong>
                                    <?php echo $booking['worker_name']; ?> - <?php echo $booking['worker_phone']; ?>
                                </div>
                                <?php endif; ?>

                                <?php if($booking['status'] === 'arrived'): ?>
                                <div class="alert alert-success mt-3 mb-0">
                                    <strong><i class="fas fa-bell"></i> Notification:</strong>
                                    Your worker has arrived at your location.
                                </div>
                                <?php endif; ?>

                                <?php if(!empty($booking['completion_requested_at']) && $booking['status'] !== 'completed' && (int)($booking['completion_auto_closed'] ?? 0) !== 2): ?>
                                <div class="alert alert-warning mt-3 mb-0">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                                        <div>
                                            <strong><i class="fas fa-clipboard-check"></i> Approval Needed:</strong>
                                            Worker marked work as finished. Please approve completion.
                                        </div>
                                        <form method="POST" class="m-0">
                                            <input type="hidden" name="booking_id" value="<?php echo (int)$booking['id']; ?>">
                                            <div class="d-flex gap-2">
                                                <button type="submit" name="approve_completion" class="btn btn-success btn-sm">
                                                    <i class="fas fa-check-circle"></i> Approve Work
                                                </button>
                                                <button type="submit" name="reject_completion" class="btn btn-outline-danger btn-sm">
                                                    <i class="fas fa-times-circle"></i> Reject
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if($booking['status'] === 'completed' && !empty($booking['completion_proof_image'])): ?>
                                <div class="alert alert-light border mt-3 mb-0">
                                    <strong><i class="fas fa-image text-success"></i> Completion Proof:</strong>
                                    <?php if((int)$booking['completion_auto_closed'] === 1): ?>
                                        Auto-completed after no response.
                                    <?php else: ?>
                                        Images uploaded by worker.
                                    <?php endif; ?>
                                    <?php $proof_images = array_values(array_filter(array_map('trim', explode(',', (string)$booking['completion_proof_image'])))); ?>
                                    <?php $proof_visible_for_user = booking_proof_visible_to_non_admin($booking); ?>
                                    <div class="mt-2 d-flex flex-wrap gap-2">
                                        <?php if ($proof_visible_for_user): ?>
                                            <?php foreach ($proof_images as $proof_image): ?>
                                                <a target="_blank" href="../booking/proof.php?booking_id=<?php echo (int)$booking['id']; ?>&image=<?php echo urlencode($proof_image); ?>" class="btn btn-sm btn-outline-success">
                                                    View Image
                                                </a>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Proof visible for 24 hours only.</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="col-md-4">
                                <div class="text-end">
                                    <h3 class="text-primary mb-3"><?php echo format_price($booking['total_price']); ?></h3>
                                    <p class="text-muted mb-3">
                                        <small>Booking ID: #<?php echo $booking['id']; ?></small><br>
                                        <small>Booked: <?php echo time_ago($booking['created_at']); ?></small>
                                    </p>
                                    
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-info btn-sm" onclick="viewBooking(<?php echo htmlspecialchars(json_encode($booking)); ?>)">
                                            <i class="fas fa-eye"></i> View Details
                                        </button>
                                        
                                        <?php if($booking['status'] == 'pending' || $booking['status'] == 'assigned'): ?>
                                        <a href="?cancel=1&id=<?php echo $booking['id']; ?>" 
                                           class="btn btn-outline-danger btn-sm" 
                                           onclick="return confirm('Are you sure you want to cancel this booking?')">
                                            <i class="fas fa-times"></i> Cancel Booking
                                        </a>
                                        <?php endif; ?>
                                        
                                        <?php if($booking['status'] == 'completed'): ?>
                                        <button class="btn btn-success btn-sm">
                                            <i class="fas fa-star"></i> Rate Service
                                        </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="card shadow-sm">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-calendar-times fa-5x text-muted mb-4"></i>
                            <h4>No bookings found</h4>
                            <p class="text-muted mb-4">
                                <?php if($filter != 'all'): ?>
                                    No <?php echo $filter; ?> bookings at the moment.
                                <?php else: ?>
                                    You haven't booked any services yet.
                                <?php endif; ?>
                            </p>
                            <a href="../pages/services.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-search"></i> Browse Services
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <!-- Booking Details Modal -->
    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Booking Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Service Information</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th width="40%">Service:</th><td id="modal_service"></td></tr>
                                <tr><th>Category:</th><td id="modal_category"></td></tr>
                                <tr><th>Duration:</th><td id="modal_duration"></td></tr>
                                <tr><th>Amount:</th><td id="modal_amount" class="text-primary fw-bold"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Booking Details</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th width="40%">Date:</th><td id="modal_date"></td></tr>
                                <tr><th>Time:</th><td id="modal_time"></td></tr>
                                <tr><th>Address:</th><td id="modal_address"></td></tr>
                                <tr><th>Status:</th><td id="modal_status"></td></tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="mb-4" id="worker_section" style="display: none;">
                        <h6 class="text-muted mb-3">Worker Information</h6>
                        <div class="alert alert-info">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-user-tie fa-2x me-3"></i>
                                <div>
                                    <strong id="modal_worker_name"></strong><br>
                                    <small><i class="fas fa-phone"></i> <span id="modal_worker_phone"></span></small>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <h6 class="text-muted mb-3">Booking Timeline</h6>
                        <div class="timeline" id="booking_timeline"></div>
                    </div>
                    
                    <div>
                        <h6 class="text-muted mb-2">Additional Notes</h6>
                        <p id="modal_notes" class="text-muted fst-italic"></p>
                    </div>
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
                    'bookings.php?ajax=status_snapshot&filter=<?php echo urlencode($filter); ?>&_ts=' + Date.now(),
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

        function viewBooking(booking) {
            document.getElementById('modal_service').textContent = booking.service_name;
            document.getElementById('modal_category').textContent = booking.category_name;
            document.getElementById('modal_duration').textContent = booking.duration;
            document.getElementById('modal_amount').textContent = '₹' + parseFloat(booking.total_price).toFixed(2);
            document.getElementById('modal_date').textContent = new Date(booking.booking_date).toLocaleDateString('en-US', {year: 'numeric', month: 'long', day: 'numeric'});
            document.getElementById('modal_time').textContent = booking.booking_time;
            document.getElementById('modal_address').textContent = booking.address + ', ' + booking.city;
            document.getElementById('modal_status').innerHTML = '<span class="badge bg-primary fs-6">' + booking.status.replace('_', ' ').toUpperCase() + '</span>';
            document.getElementById('modal_notes').textContent = booking.notes || 'No additional notes provided';
            
            if(booking.worker_name) {
                document.getElementById('worker_section').style.display = 'block';
                document.getElementById('modal_worker_name').textContent = booking.worker_name;
                document.getElementById('modal_worker_phone').textContent = booking.worker_phone;
            } else {
                document.getElementById('worker_section').style.display = 'none';
            }
            
            // Create timeline
            let timeline = '<div class="timeline-item active"><strong>Booking Created</strong><br><small>' + new Date(booking.created_at).toLocaleString() + '</small></div>';
            
            if(booking.status != 'pending') {
                timeline += '<div class="timeline-item active"><strong>Worker Assigned</strong><br><small>Worker has been assigned to your booking</small></div>';
            }
            if(booking.status == 'arrived' || booking.status == 'in_progress' || booking.status == 'completed') {
                timeline += '<div class="timeline-item active"><strong>Worker Arrived</strong><br><small>Your worker has reached your location</small></div>';
            }
            if(booking.status == 'in_progress') {
                timeline += '<div class="timeline-item active"><strong>Work In Progress</strong><br><small>Worker is currently working on your service</small></div>';
            }
            if(booking.completion_requested_at && booking.status != 'completed') {
                timeline += '<div class="timeline-item active"><strong>Completion Approval Requested</strong><br><small>Worker has asked you to approve completion</small></div>';
            }
            if(booking.status == 'completed') {
                if (booking.completion_auto_closed == 1) {
                    timeline += '<div class="timeline-item active"><strong>Work Completed (Auto)</strong><br><small>Completed with worker proof after customer no response</small></div>';
                } else {
                    timeline += '<div class="timeline-item active"><strong>Work Completed</strong><br><small>Service has been completed successfully</small></div>';
                }
            }
            if(booking.status == 'cancelled') {
                timeline += '<div class="timeline-item active"><strong>Booking Cancelled</strong><br><small>This booking has been cancelled</small></div>';
            }
            
            document.getElementById('booking_timeline').innerHTML = timeline;
            
            new bootstrap.Modal(document.getElementById('bookingModal')).show();
        }
    </script>
</body>
</html>

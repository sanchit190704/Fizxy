<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

ensure_notifications_table();

$message = '';

// Handle booking operations
if (($_SERVER['REQUEST_METHOD'] ?? '') == 'POST') {
    if (isset($_POST['assign_worker'])) {
        $booking_id = intval($_POST['booking_id']);
        $worker_id = intval($_POST['worker_id']);

        $booking_service_result = mysqli_query(
            $conn,
            "SELECT s.name AS service_name, c.name AS category_name
             FROM bookings b
             JOIN services s ON b.service_id = s.id
             LEFT JOIN categories c ON s.category_id = c.id
             WHERE b.id = $booking_id
             LIMIT 1"
        );
        $booking_service = $booking_service_result ? mysqli_fetch_assoc($booking_service_result) : null;

        $worker_available_result = mysqli_query(
            $conn,
            "SELECT id, skills
             FROM workers
             WHERE id = $worker_id
               AND status = 'approved'
               AND NOT EXISTS (
                   SELECT 1 FROM bookings b2
                   WHERE b2.worker_id = workers.id
                     AND b2.status IN ('assigned', 'scheduled', 'confirmed', 'arrived', 'in_progress')
               )
             LIMIT 1"
        );

        $worker_row = $worker_available_result ? mysqli_fetch_assoc($worker_available_result) : null;

        if (!$worker_row) {
            $message = '<div class="alert alert-danger">Selected worker is already busy. Please choose another worker.</div>';
        } elseif (!$booking_service || !worker_can_do_service($worker_row['skills'] ?? '', $booking_service['service_name'] ?? '', $booking_service['category_name'] ?? '')) {
            $message = '<div class="alert alert-danger">Selected worker does not match this service skill. Please choose a suitable worker.</div>';
        } else {
            $status_set_sql = build_booking_status_update_clause('assigned');
            $query = "UPDATE bookings SET worker_id=$worker_id, $status_set_sql WHERE id=$booking_id";
            if (mysqli_query($conn, $query)) {
                sync_worker_availability_by_bookings($worker_id);
                $booking_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id FROM bookings WHERE id = $booking_id LIMIT 1"));
                if ($booking_info) {
                    notify_user((int)$booking_info['user_id'], 'Worker Assigned', 'A worker has been assigned to your booking #' . $booking_id . '.', 'booking');
                }
                notify_worker($worker_id, 'New Job Assigned', 'Booking #' . $booking_id . ' has been assigned to you by admin.', 'job', true);
                $message = '<div class="alert alert-success">Worker assigned successfully!</div>';
            }
        }
    }
    
    if (isset($_POST['update_status'])) {
        $booking_id = intval($_POST['booking_id']);
        $status = sanitize($_POST['status']);
        $status_set_sql = build_booking_status_update_clause($status);

        if ($status_set_sql === '') {
            $message = '<div class="alert alert-danger">Invalid booking status selected.</div>';
        } elseif (mysqli_query($conn, "UPDATE bookings SET $status_set_sql WHERE id=$booking_id")) {
            $booking_info = mysqli_fetch_assoc(mysqli_query($conn, "SELECT user_id, worker_id FROM bookings WHERE id = $booking_id LIMIT 1"));
            if ($booking_info) {
                if (!empty($booking_info['worker_id'])) {
                    sync_worker_availability_by_bookings((int)$booking_info['worker_id']);
                }
                notify_user((int)$booking_info['user_id'], 'Booking Status Updated', 'Your booking #' . $booking_id . ' status is now ' . str_replace('_', ' ', $status) . '.', 'booking');
                if (!empty($booking_info['worker_id'])) {
                    notify_worker((int)$booking_info['worker_id'], 'Job Status Updated', 'Booking #' . $booking_id . ' status is now ' . str_replace('_', ' ', $status) . '.', 'job', true);
                }
            }
            $message = '<div class="alert alert-success">Booking status updated!</div>';
        }
    }
}

// Filters
$booking_id_filter = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;
$name_filter = trim($_GET['name'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$status_filter = $_GET['status'] ?? 'all';
$allowed_status = ['all', 'pending', 'assigned', 'scheduled', 'confirmed', 'arrived', 'in_progress', 'completed', 'cancelled'];
if (!in_array($status_filter, $allowed_status, true)) {
    $status_filter = 'all';
}
$sort_by = $_GET['sort_by'] ?? 'created';
$sort_dir = strtolower($_GET['sort_dir'] ?? 'desc');
if (!in_array($sort_dir, ['asc', 'desc'], true)) {
    $sort_dir = 'desc';
}
$sort_map = [
    'created' => 'b.created_at',
    'id' => 'b.id',
    'customer' => 'u.full_name',
    'service' => 's.name',
    'booking_date' => 'b.booking_date',
    'amount' => 'b.total_price',
    'status' => 'b.status'
];
if (!isset($sort_map[$sort_by])) {
    $sort_by = 'created';
}
$order_sql = $sort_map[$sort_by] . ' ' . strtoupper($sort_dir);
$has_filter_values = $booking_id_filter > 0 || $name_filter !== '' || $date_from !== '' || $date_to !== '' || $status_filter !== 'all';
$has_sort_values = $sort_by !== 'created' || $sort_dir !== 'desc';

$where_parts = [];
if ($booking_id_filter > 0) {
    $where_parts[] = "b.id = " . $booking_id_filter;
}
if ($name_filter !== '') {
    $name_escaped = mysqli_real_escape_string($conn, $name_filter);
    $where_parts[] = "(u.full_name LIKE '%$name_escaped%' OR u.phone LIKE '%$name_escaped%' OR s.name LIKE '%$name_escaped%' OR w.full_name LIKE '%$name_escaped%')";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
    $date_from_escaped = mysqli_real_escape_string($conn, $date_from);
    $where_parts[] = "DATE(b.booking_date) >= '$date_from_escaped'";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
    $date_to_escaped = mysqli_real_escape_string($conn, $date_to);
    $where_parts[] = "DATE(b.booking_date) <= '$date_to_escaped'";
}
if ($status_filter !== 'all') {
    $status_escaped = mysqli_real_escape_string($conn, $status_filter);
    $where_parts[] = "b.status = '$status_escaped'";
}

$where_sql = '';
if (!empty($where_parts)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_parts);
}

// Fetch bookings with related data
$bookings = mysqli_query($conn, "SELECT b.*, u.full_name as user_name, u.phone as user_phone,
                                  s.name as service_name, c.name as category_name, w.full_name as worker_name
                                  FROM bookings b 
                                  JOIN users u ON b.user_id = u.id 
                                  JOIN services s ON b.service_id = s.id 
                                  LEFT JOIN categories c ON s.category_id = c.id
                                  LEFT JOIN workers w ON b.worker_id = w.id
                                  $where_sql
                                  ORDER BY $order_sql");

// Fetch approved workers for assignment
$workers_result = mysqli_query(
    $conn,
    "SELECT id, full_name, skills
     FROM workers
     WHERE status = 'approved'
       AND NOT EXISTS (
           SELECT 1 FROM bookings b2
           WHERE b2.worker_id = workers.id
             AND b2.status IN ('assigned', 'scheduled', 'confirmed', 'arrived', 'in_progress')
       )
     ORDER BY full_name ASC"
);

$available_workers = [];
while ($worker = $workers_result ? mysqli_fetch_assoc($workers_result) : null) {
    $available_workers[] = $worker;
}

$booking_rows = [];
$booking_workers_map = [];
while ($booking = $bookings ? mysqli_fetch_assoc($bookings) : null) {
    $booking_rows[] = $booking;

    $matching_workers = [];
    foreach ($available_workers as $worker) {
        if (worker_can_do_service($worker['skills'] ?? '', $booking['service_name'] ?? '', $booking['category_name'] ?? '')) {
            $matching_workers[] = $worker;
        }
    }
    $booking_workers_map[(int)$booking['id']] = $matching_workers;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Bookings - TaskRabbit Admin</title>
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
                    <h1 class="h2">Manage Bookings</h1>
                </div>

                <?php echo $message; ?>

                <div class="card shadow mb-3">
                    <div class="card-body">
                        <form method="GET">
                            <div class="d-flex gap-2 flex-wrap mb-3">
                                <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#bookingFilterOptions" aria-expanded="<?php echo $has_filter_values ? 'true' : 'false'; ?>" aria-controls="bookingFilterOptions">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#bookingSortOptions" aria-expanded="<?php echo $has_sort_values ? 'true' : 'false'; ?>" aria-controls="bookingSortOptions">
                                    <i class="fas fa-sort me-1"></i> Sort
                                </button>
                                <a href="manage-bookings.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-rotate-left me-1"></i> Reset
                                </a>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    Apply
                                </button>
                            </div>

                            <div id="bookingFilterOptions" class="collapse<?php echo $has_filter_values ? ' show' : ''; ?>">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-2">
                                        <label class="form-label">Booking ID</label>
                                        <input type="number" min="1" name="booking_id" class="form-control" value="<?php echo $booking_id_filter > 0 ? $booking_id_filter : ''; ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Customer / Service / Worker</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($name_filter); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">From Date</label>
                                        <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">To Date</label>
                                        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="confirmed" <?php echo $status_filter === 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                            <option value="assigned" <?php echo $status_filter === 'assigned' ? 'selected' : ''; ?>>Assigned</option>
                                            <option value="scheduled" <?php echo $status_filter === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                                            <option value="arrived" <?php echo $status_filter === 'arrived' ? 'selected' : ''; ?>>Arrived</option>
                                            <option value="in_progress" <?php echo $status_filter === 'in_progress' ? 'selected' : ''; ?>>In Progress</option>
                                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                            <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div id="bookingSortOptions" class="collapse<?php echo $has_sort_values ? ' show' : ''; ?>">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Sort By</label>
                                        <select name="sort_by" class="form-select">
                                            <option value="created" <?php echo $sort_by === 'created' ? 'selected' : ''; ?>>Created Date</option>
                                            <option value="id" <?php echo $sort_by === 'id' ? 'selected' : ''; ?>>Booking ID</option>
                                            <option value="customer" <?php echo $sort_by === 'customer' ? 'selected' : ''; ?>>Customer</option>
                                            <option value="service" <?php echo $sort_by === 'service' ? 'selected' : ''; ?>>Service</option>
                                            <option value="booking_date" <?php echo $sort_by === 'booking_date' ? 'selected' : ''; ?>>Booking Date</option>
                                            <option value="amount" <?php echo $sort_by === 'amount' ? 'selected' : ''; ?>>Amount</option>
                                            <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Status</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Order</label>
                                        <select name="sort_dir" class="form-select">
                                            <option value="desc" <?php echo $sort_dir === 'desc' ? 'selected' : ''; ?>>Desc</option>
                                            <option value="asc" <?php echo $sort_dir === 'asc' ? 'selected' : ''; ?>>Asc</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Customer</th>
                                        <th>Service</th>
                                        <th>Date & Time</th>
                                        <th>Worker</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($booking_rows as $booking): ?>
                                    <tr>
                                        <td>#<?php echo $booking['id']; ?></td>
                                        <td>
                                            <strong><?php echo $booking['user_name']; ?></strong><br>
                                            <small><?php echo $booking['user_phone']; ?></small>
                                        </td>
                                        <td><?php echo $booking['service_name']; ?></td>
                                        <td>
                                            <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?><br>
                                            <small><?php echo date('h:i A', strtotime($booking['booking_time'])); ?></small>
                                        </td>
                                        <td>
                                            <?php if($booking['worker_name']): ?>
                                                <span class="badge bg-info"><?php echo $booking['worker_name']; ?></span>
                                            <?php else: ?>
                                                <span class="text-muted">Not assigned</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo format_price($booking['total_price']); ?></strong></td>
                                        <td>
                                            <?php
                                            $badge_class = 'secondary';
                                            if($booking['status'] == 'completed') $badge_class = 'success';
                                            elseif($booking['status'] == 'in_progress') $badge_class = 'info';
                                            elseif($booking['status'] == 'assigned') $badge_class = 'primary';
                                            elseif($booking['status'] == 'confirmed') $badge_class = 'secondary';
                                            elseif($booking['status'] == 'scheduled') $badge_class = 'dark';
                                            elseif($booking['status'] == 'arrived') $badge_class = 'dark';
                                            elseif($booking['status'] == 'pending') $badge_class = 'warning';
                                            elseif($booking['status'] == 'cancelled') $badge_class = 'danger';
                                            ?>
                                            <span class="badge bg-<?php echo $badge_class; ?>"><?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?></span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-info" onclick="viewBooking(<?php echo htmlspecialchars(json_encode($booking)); ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <?php if(!$booking['worker_id']): ?>
                                                <button class="btn btn-primary" onclick="assignWorker(<?php echo $booking['id']; ?>)">
                                                    <i class="fas fa-user-plus"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-warning" onclick="updateStatus(<?php echo $booking['id']; ?>, '<?php echo $booking['status']; ?>')">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- View Booking Modal -->
    <div class="modal fade" id="viewBookingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Booking Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Customer Information</h6>
                            <table class="table table-sm">
                                <tr><th>Name:</th><td id="view_user_name"></td></tr>
                                <tr><th>Phone:</th><td id="view_user_phone"></td></tr>
                                <tr><th>Address:</th><td id="view_address"></td></tr>
                                <tr><th>City:</th><td id="view_city"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6>Booking Information</h6>
                            <table class="table table-sm">
                                <tr><th>Service:</th><td id="view_service"></td></tr>
                                <tr><th>Worker:</th><td id="view_worker"></td></tr>
                                <tr><th>Date:</th><td id="view_date"></td></tr>
                                <tr><th>Time:</th><td id="view_time"></td></tr>
                                <tr><th>Amount:</th><td id="view_amount"></td></tr>
                                <tr><th>Status:</th><td id="view_status"></td></tr>
                                <tr><th>Booked At:</th><td id="view_booked_at"></td></tr>
                                <tr><th>Assigned At:</th><td id="view_assigned_at"></td></tr>
                                <tr><th>Arrived At:</th><td id="view_arrived_at"></td></tr>
                                <tr><th>Started At:</th><td id="view_started_at"></td></tr>
                                <tr><th>Completed At:</th><td id="view_completed_at"></td></tr>
                                <tr><th>Cancelled At:</th><td id="view_cancelled_at"></td></tr>
                            </table>
                        </div>
                    </div>
                    <div class="mt-3">
                        <h6>Notes</h6>
                        <p id="view_notes" class="text-muted"></p>
                    </div>
                    <div class="mt-3 d-flex gap-2 flex-wrap">
                        <button type="button" id="view_assign_worker_btn" class="btn btn-primary btn-sm d-none">
                            <i class="fas fa-user-plus"></i> Assign Worker
                        </button>
                        <button type="button" id="view_work_images_btn" class="btn btn-outline-success btn-sm d-none">
                            <i class="fas fa-images"></i> View Work Images
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="workImagesModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Work Images</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div id="work_images_grid" class="row g-3"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Worker Modal -->
    <div class="modal fade" id="assignWorkerModal" tabindex="-1">
        <div class="modal-dialog">
 
        <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Assign Worker</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="booking_id" id="assign_booking_id">
                        <div class="mb-3">
                            <label class="form-label">Select Worker</label>
                            <select name="worker_id" id="assign_worker_select" class="form-select" required>
                                <option value="">Choose worker...</option>
                            </select>
                            <small class="text-muted d-block mt-2" id="assign_worker_help">Only workers with matching service skills are shown.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="assign_worker" class="btn btn-primary">Assign Worker</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Update Status Modal -->
    <div class="modal fade" id="updateStatusModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Update Booking Status</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="booking_id" id="status_booking_id">
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" id="status_select" class="form-select" required>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="assigned">Assigned</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="arrived">Arrived</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                                <option value="cancelled">Cancelled</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="update_status" class="btn btn-primary">Update Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const bookingWorkerMap = <?php echo json_encode($booking_workers_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        let currentWorkImages = [];
        let currentWorkImagesBookingId = 0;

        function clearStuckBackdrops() {
            document.querySelectorAll('.modal-backdrop').forEach(function (el) { el.remove(); });
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('padding-right');
        }

        function showModalSafely(modalId) {
            clearStuckBackdrops();
            const modalEl = document.getElementById(modalId);
            if (!modalEl) return;
            const existing = bootstrap.Modal.getInstance(modalEl);
            if (existing) existing.dispose();
            new bootstrap.Modal(modalEl).show();
        }

        function formatTimelineDate(value) {
            if (!value) return 'N/A';
            const normalized = String(value).replace(' ', 'T');
            const dt = new Date(normalized);
            return Number.isNaN(dt.getTime()) ? String(value) : dt.toLocaleString();
        }

        function viewBooking(booking) {
            document.getElementById('view_user_name').textContent = booking.user_name;
            document.getElementById('view_user_phone').textContent = booking.user_phone;
            document.getElementById('view_address').textContent = booking.address;
            document.getElementById('view_city').textContent = booking.city || 'N/A';
            document.getElementById('view_service').textContent = booking.service_name;
            document.getElementById('view_worker').textContent = booking.worker_name || 'Not assigned';
            document.getElementById('view_date').textContent = new Date(booking.booking_date).toLocaleDateString();
            document.getElementById('view_time').textContent = booking.booking_time;
            document.getElementById('view_amount').textContent = 'Rs ' + parseFloat(booking.total_price).toFixed(2);
            document.getElementById('view_status').innerHTML = '<span class="badge bg-primary">' + booking.status + '</span>';
            document.getElementById('view_booked_at').textContent = formatTimelineDate(booking.booked_at || booking.created_at);
            document.getElementById('view_assigned_at').textContent = formatTimelineDate(booking.assigned_at);
            document.getElementById('view_arrived_at').textContent = formatTimelineDate(booking.arrived_at);
            document.getElementById('view_started_at').textContent = formatTimelineDate(booking.started_at);
            document.getElementById('view_completed_at').textContent = formatTimelineDate(booking.completed_at);
            document.getElementById('view_cancelled_at').textContent = formatTimelineDate(booking.cancelled_at);
            document.getElementById('view_notes').textContent = booking.notes || 'No notes';

            const assignBtn = document.getElementById('view_assign_worker_btn');
            const workerId = parseInt(booking.worker_id || 0, 10);
            if (workerId > 0) {
                assignBtn.classList.add('d-none');
                assignBtn.removeAttribute('data-booking-id');
            } else {
                assignBtn.classList.remove('d-none');
                assignBtn.setAttribute('data-booking-id', String(parseInt(booking.id || 0, 10)));
            }

            const viewImagesBtn = document.getElementById('view_work_images_btn');
            currentWorkImages = (booking.completion_proof_image || '')
                .split(',')
                .map(function (v) { return v.trim(); })
                .filter(function (v) { return v.length > 0; });
            currentWorkImagesBookingId = parseInt(booking.id || 0, 10);

            if (currentWorkImages.length > 0) {
                viewImagesBtn.classList.remove('d-none');
            } else {
                viewImagesBtn.classList.add('d-none');
            }
            
            showModalSafely('viewBookingModal');
        }

        document.getElementById('view_work_images_btn').addEventListener('click', function () {
            const grid = document.getElementById('work_images_grid');
            grid.innerHTML = '';

            currentWorkImages.forEach(function (imgName) {
                const url = '../booking/proof.php?booking_id=' + encodeURIComponent(currentWorkImagesBookingId) + '&image=' + encodeURIComponent(imgName);
                const col = document.createElement('div');
                col.className = 'col-md-4';
                col.innerHTML =
                    '<a href="' + url + '" target="_blank" class="d-block border rounded p-1 text-decoration-none">' +
                        '<img src="' + url + '" alt="Work image" class="img-fluid rounded" style="width:100%;height:180px;object-fit:cover;">' +
                    '</a>';
                grid.appendChild(col);
            });

            showModalSafely('workImagesModal');
        });

        document.getElementById('view_assign_worker_btn').addEventListener('click', function () {
            const bookingId = parseInt(this.getAttribute('data-booking-id') || '0', 10);
            if (!bookingId) return;

            const viewModalEl = document.getElementById('viewBookingModal');
            const viewModal = bootstrap.Modal.getInstance(viewModalEl);
            if (viewModal) {
                viewModal.hide();
                viewModal.dispose();
            }
            clearStuckBackdrops();
            setTimeout(function () {
                assignWorker(bookingId);
            }, 60);
        });
        
        function assignWorker(bookingId) {
            document.getElementById('assign_booking_id').value = bookingId;
            const workerSelect = document.getElementById('assign_worker_select');
            const workerHelp = document.getElementById('assign_worker_help');
            const matchingWorkers = bookingWorkerMap[String(bookingId)] || bookingWorkerMap[bookingId] || [];

            workerSelect.innerHTML = '<option value="">Choose worker...</option>';

            matchingWorkers.forEach(function (worker) {
                const option = document.createElement('option');
                option.value = String(worker.id);
                option.textContent = worker.full_name + ' - ' + (worker.skills || 'No skills');
                workerSelect.appendChild(option);
            });

            if (matchingWorkers.length === 0) {
                workerHelp.textContent = 'No available workers match this service skill right now.';
            } else {
                workerHelp.textContent = 'Only workers with matching service skills are shown.';
            }

            showModalSafely('assignWorkerModal');
        }
        
        function updateStatus(bookingId, currentStatus) {
            document.getElementById('status_booking_id').value = bookingId;
            document.getElementById('status_select').value = currentStatus;
            showModalSafely('updateStatusModal');
        }
    </script>
</body>
</html>

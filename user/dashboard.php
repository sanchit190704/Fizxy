<?php session_start();
require_once '../config.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$user = get_user_data($user_id);

$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id"))['count'];
$completed_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id AND status = 'completed'"))['count'];
$pending_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE user_id = $user_id AND status IN ('pending', 'assigned')"))['count'];
$total_spent = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM bookings WHERE user_id = $user_id AND status = 'completed'"))['total'] ?? 0;

$recent_bookings = mysqli_query($conn, "SELECT b.*, s.name as service_name, s.duration,
                                        w.full_name as worker_name, w.phone as worker_phone,
                                        c.name as category_name
                                        FROM bookings b
                                        JOIN services s ON b.service_id = s.id
                                        JOIN categories c ON s.category_id = c.id
                                        LEFT JOIN workers w ON b.worker_id = w.id
                                        WHERE b.user_id = $user_id
                                        ORDER BY b.created_at DESC LIMIT 5");

$completion_rate = $total_bookings > 0 ? round(($completed_bookings / $total_bookings) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-panel.css">
    <style>
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 14px;
        }
        .kpi-card {
            background: #fff;
            border: 1px solid #e3e8ee;
            border-radius: 14px;
            padding: 14px;
        }
        .kpi-label {
            color: #64748b;
            font-size: 0.85rem;
        }
        .kpi-value {
            margin: 4px 0 0;
            color: #0f172a;
            font-size: 1.5rem;
            font-weight: 700;
        }
        .bookings-list {
            display: grid;
            gap: 10px;
        }
        .booking-item {
            border: 1px solid #e6ebf0;
            border-radius: 12px;
            padding: 12px;
            background: #fff;
        }
        .booking-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }
        .booking-meta {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-top: 10px;
        }
        .meta-chip {
            background: #f8fafc;
            border: 1px solid #e8edf3;
            border-radius: 10px;
            padding: 8px 10px;
            font-size: 0.9rem;
        }
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 12px;
            margin-top: 12px;
        }
        @media (max-width: 1100px) {
            .booking-meta {
                grid-template-columns: 1fr;
            }
        }
        @media (max-width: 767px) {
            .kpi-card {
                min-width: 0;
                padding: 12px;
            }
            .kpi-label {
                font-size: 0.95rem;
                white-space: normal;
            }
            .kpi-value {
                font-size: 2rem;
                line-height: 1.1;
            }
            .user-page-head .d-flex.gap-2 {
                width: 100%;
                flex-direction: column;
            }
            .user-page-head .d-flex.gap-2 .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid user-shell">
        <div class="user-layout">
            <?php $active_page = 'dashboard'; include 'includes/sidebar.php'; ?>

            <main class="user-main">
                <section class="user-page-head">
                    <div>
                        <h1>Dashboard</h1>
                        <small class="text-muted">Completion score: <?php echo (int)$completion_rate; ?>%</small>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="../pages/services.php" class="btn btn-primary btn-sm">Explore Services</a>
                        <a href="bookings.php" class="btn btn-outline-secondary btn-sm">Booking Timeline</a>
                    </div>
                </section>

                <section class="kpi-grid">
                    <article class="kpi-card">
                        <p class="kpi-label mb-0">Total Bookings</p>
                        <p class="kpi-value"><?php echo (int)$total_bookings; ?></p>
                    </article>
                    <article class="kpi-card">
                        <p class="kpi-label mb-0">Pending / Assigned</p>
                        <p class="kpi-value"><?php echo (int)$pending_bookings; ?></p>
                    </article>
                    <article class="kpi-card">
                        <p class="kpi-label mb-0">Completed</p>
                        <p class="kpi-value"><?php echo (int)$completed_bookings; ?></p>
                    </article>
                    <article class="kpi-card">
                        <p class="kpi-label mb-0">Total Spent</p>
                        <p class="kpi-value"><?php echo format_price($total_spent); ?></p>
                    </article>
                </section>

                <section class="panel-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="mb-0">Recent Bookings</h5>
                        <a href="bookings.php" class="btn btn-link text-decoration-none p-0">View all</a>
                    </div>

                    <?php if (mysqli_num_rows($recent_bookings) > 0): ?>
                        <div class="bookings-list">
                            <?php while($booking = mysqli_fetch_assoc($recent_bookings)): ?>
                                <?php
                                    $badge_class = 'secondary';
                                    if($booking['status'] == 'completed') $badge_class = 'success';
                                    elseif($booking['status'] == 'in_progress') $badge_class = 'info';
                                    elseif($booking['status'] == 'assigned') $badge_class = 'primary';
                                    elseif($booking['status'] == 'pending') $badge_class = 'warning';
                                    elseif($booking['status'] == 'cancelled') $badge_class = 'danger';
                                ?>
                                <article class="booking-item">
                                    <div class="booking-top">
                                        <div>
                                            <div class="small text-muted">Booking #<?php echo (int)$booking['id']; ?></div>
                                            <strong><?php echo htmlspecialchars($booking['service_name']); ?></strong>
                                            <div class="small text-muted"><?php echo htmlspecialchars($booking['category_name']); ?></div>
                                        </div>
                                        <span class="badge bg-<?php echo $badge_class; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $booking['status'])); ?>
                                        </span>
                                    </div>
                                    <div class="booking-meta">
                                        <div class="meta-chip">
                                            <div class="small text-muted">Schedule</div>
                                            <?php echo date('M d, Y', strtotime($booking['booking_date'])); ?> <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                        </div>
                                        <div class="meta-chip">
                                            <div class="small text-muted">Worker</div>
                                            <?php echo $booking['worker_name'] ? htmlspecialchars($booking['worker_name']) : 'Not assigned'; ?>
                                        </div>
                                        <div class="meta-chip">
                                            <div class="small text-muted">Amount</div>
                                            <?php echo format_price($booking['total_price']); ?>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <button class="btn btn-outline-secondary btn-sm" onclick="viewBooking(<?php echo htmlspecialchars(json_encode($booking), ENT_QUOTES, 'UTF-8'); ?>)">View details</button>
                                    </div>
                                </article>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <p class="text-muted mb-2">No bookings yet.</p>
                            <a href="../pages/services.php" class="btn btn-primary btn-sm">Browse Services</a>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="quick-actions">
                    <article class="panel-card">
                        <h6>Book New Service</h6>
                        <p class="text-muted mb-2">Find the next service you need.</p>
                        <a href="../pages/services.php" class="btn btn-primary btn-sm">Browse Services</a>
                    </article>
                    <article class="panel-card">
                        <h6>View Booking History</h6>
                        <p class="text-muted mb-2">Track all current and past jobs.</p>
                        <a href="bookings.php" class="btn btn-outline-secondary btn-sm">My Bookings</a>
                    </article>
                    <article class="panel-card">
                        <h6>Update Profile</h6>
                        <p class="text-muted mb-2">Manage contact and address details.</p>
                        <a href="profile.php" class="btn btn-outline-secondary btn-sm">Edit Profile</a>
                    </article>
                </section>
            </main>
        </div>
    </div>

    <div class="modal fade" id="bookingModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Booking Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted">Service Information</h6>
                            <table class="table table-sm">
                                <tr><th>Service:</th><td id="modal_service"></td></tr>
                                <tr><th>Category:</th><td id="modal_category"></td></tr>
                                <tr><th>Duration:</th><td id="modal_duration"></td></tr>
                                <tr><th>Amount:</th><td id="modal_amount"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted">Booking Details</h6>
                            <table class="table table-sm">
                                <tr><th>Date:</th><td id="modal_date"></td></tr>
                                <tr><th>Time:</th><td id="modal_time"></td></tr>
                                <tr><th>Address:</th><td id="modal_address"></td></tr>
                                <tr><th>Status:</th><td id="modal_status"></td></tr>
                            </table>
                        </div>
                    </div>
                    <div class="mt-3" id="worker_info" style="display: none;">
                        <h6 class="text-muted">Worker Information</h6>
                        <table class="table table-sm">
                            <tr><th>Name:</th><td id="modal_worker_name"></td></tr>
                            <tr><th>Phone:</th><td id="modal_worker_phone"></td></tr>
                        </table>
                    </div>
                    <div class="mt-3">
                        <h6 class="text-muted">Additional Notes</h6>
                        <p id="modal_notes" class="text-muted"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function getStatusBadge(status) {
            const normalized = (status || '').toLowerCase();
            const classes = { completed: 'success', in_progress: 'info', assigned: 'primary', pending: 'warning', cancelled: 'danger' };
            const badgeClass = classes[normalized] || 'secondary';
            const label = normalized ? normalized.replaceAll('_', ' ') : 'unknown';
            return '<span class="badge bg-' + badgeClass + '">' + label + '</span>';
        }

        function viewBooking(booking) {
            document.getElementById('modal_service').textContent = booking.service_name || '';
            document.getElementById('modal_category').textContent = booking.category_name || '';
            document.getElementById('modal_duration').textContent = booking.duration || '';
            document.getElementById('modal_amount').textContent = 'Rs. ' + parseFloat(booking.total_price || 0).toFixed(2);
            document.getElementById('modal_date').textContent = booking.booking_date ? new Date(booking.booking_date).toLocaleDateString() : '';
            document.getElementById('modal_time').textContent = booking.booking_time || '';
            document.getElementById('modal_address').textContent = (booking.address || '') + ', ' + (booking.city || '');
            document.getElementById('modal_status').innerHTML = getStatusBadge(booking.status);
            document.getElementById('modal_notes').textContent = booking.notes || 'No additional notes';
            if (booking.worker_name) {
                document.getElementById('worker_info').style.display = 'block';
                document.getElementById('modal_worker_name').textContent = booking.worker_name;
                document.getElementById('modal_worker_phone').textContent = booking.worker_phone || '';
            } else {
                document.getElementById('worker_info').style.display = 'none';
            }
            new bootstrap.Modal(document.getElementById('bookingModal')).show();
        }
    </script>
</body>
</html>

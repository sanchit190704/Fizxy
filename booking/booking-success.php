<?php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

$booking_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$booking_id) {
    redirect('pages/services.php');
}

// Fetch booking details
$booking_query = "SELECT b.*, s.name as service_name, s.duration, s.category_id,
                         w.full_name as worker_name, w.phone as worker_phone, w.rating,
                         c.name as category_name
                  FROM bookings b
                  JOIN services s ON b.service_id = s.id
                  JOIN categories c ON s.category_id = c.id
                  LEFT JOIN workers w ON b.worker_id = w.id
                  WHERE b.id = $booking_id AND b.user_id = {$_SESSION['user_id']}";

$booking_result = mysqli_query($conn, $booking_query);

if (mysqli_num_rows($booking_result) == 0) {
    redirect('user/bookings.php');
}

$booking = mysqli_fetch_assoc($booking_result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmed - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <section class="py-5 bg-light">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Success Header -->
                    <div class="text-center mb-5">
                        <div class="success-icon mb-4">
                            <i class="fas fa-check-circle fa-5x text-success"></i>
                        </div>
                        <h1 class="display-5 fw-bold text-success mb-3">Booking Confirmed!</h1>
                        <p class="lead text-muted">Your service has been successfully booked. Here's your booking details.</p>
                    </div>

                    <!-- Booking Details Card -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="fas fa-receipt"></i> Booking Details</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">Service Information</h6>
                                    <table class="table table-sm table-borderless">
                                        <tr><th width="40%">Booking ID:</th><td><strong>#<?php echo $booking['id']; ?></strong></td></tr>
                                        <tr><th>Service:</th><td><?php echo $booking['service_name']; ?></td></tr>
                                        <tr><th>Category:</th><td><?php echo $booking['category_name']; ?></td></tr>
                                        <tr><th>Duration:</th><td><?php echo $booking['duration']; ?></td></tr>
                                        <tr><th>Status:</th><td><span class="badge bg-success">Confirmed</span></td></tr>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    <h6 class="text-muted mb-3">Schedule & Location</h6>
                                    <table class="table table-sm table-borderless">
                                        <tr><th width="40%">Date:</th><td><?php echo date('M d, Y', strtotime($booking['scheduled_date'] ?: $booking['booking_date'])); ?></td></tr>
                                        <tr><th>Time:</th><td><?php echo date('h:i A', strtotime($booking['scheduled_time'] ?: $booking['booking_time'])); ?></td></tr>
                                        <tr><th>Location:</th><td><?php echo $booking['address'] . ', ' . $booking['city']; ?></td></tr>
                                        <tr><th>Payment:</th><td><span class="badge bg-primary">Paid</span></td></tr>
                                    </table>
                                </div>
                            </div>

                            <!-- Worker Information -->
                            <?php if ($booking['worker_name']): ?>
                            <div class="mt-4 pt-4 border-top">
                                <h6 class="text-muted mb-3">Assigned Worker</h6>
                                <div class="worker-info-card p-3 border rounded bg-light">
                                    <div class="d-flex align-items-center">
                                        <div class="worker-avatar me-3">
                                            <?php if(file_exists("../uploads/worker_photos/{$booking['worker_id']}.jpg")): ?>
                                                <img src="../uploads/worker_photos/<?php echo $booking['worker_id']; ?>.jpg" alt="Worker">
                                            <?php else: ?>
                                                <div class="avatar-placeholder">
                                                    <?php echo strtoupper(substr($booking['worker_name'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo $booking['worker_name']; ?></h6>
                                            <div class="worker-rating mb-2">
                                                <small class="text-warning">
                                                    <i class="fas fa-star"></i>
                                                    <?php echo number_format($booking['rating'], 1); ?> Rating
                                                </small>
                                            </div>
                                            <small class="text-muted">
                                                <i class="fas fa-phone"></i> <?php echo $booking['worker_phone']; ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="mt-4 pt-4 border-top">
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Worker Assignment:</strong> A recommended worker will be assigned to your booking soon.
                                    You will receive a notification once the worker is assigned.
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- Price Breakdown -->
                            <div class="mt-4 pt-4 border-top">
                                <h6 class="text-muted mb-3">Payment Summary</h6>
                                <div class="price-breakdown">
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Service Fee</span>
                                        <span><?php echo format_price($booking['estimated_cost']); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Booking Fee</span>
                                        <span><?php echo format_price($booking['booking_fee']); ?></span>
                                    </div>
                                    <?php if (!empty($booking['discount_amount']) && (float)$booking['discount_amount'] > 0): ?>
                                    <div class="d-flex justify-content-between mb-2">
                                        <span>Discount<?php echo !empty($booking['coupon_code']) ? ' (' . htmlspecialchars($booking['coupon_code']) . ')' : ''; ?></span>
                                        <span class="text-success">-<?php echo format_price($booking['discount_amount']); ?></span>
                                    </div>
                                    <?php endif; ?>
                                    <hr>
                                    <div class="d-flex justify-content-between mb-0">
                                        <strong>Total Paid</strong>
                                        <strong class="text-success"><?php echo format_price($booking['total_price']); ?></strong>
                                    </div>
                                </div>
                            </div>

                            <!-- Additional Notes -->
                            <?php if ($booking['notes']): ?>
                            <div class="mt-4 pt-4 border-top">
                                <h6 class="text-muted mb-2">Additional Notes</h6>
                                <p class="text-muted fst-italic"><?php echo $booking['notes']; ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Next Steps -->
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0"><i class="fas fa-list-check"></i> What Happens Next?</h6>
                        </div>
                        <div class="card-body">
                            <div class="timeline">
                                <div class="timeline-item active">
                                    <strong>Booking Confirmed</strong>
                                    <br><small>Your booking has been confirmed and payment processed successfully.</small>
                                </div>
                                <div class="timeline-item <?php echo $booking['worker_name'] ? 'active' : ''; ?>">
                                    <strong>Worker Assignment</strong>
                                    <br><small><?php echo $booking['worker_name'] ? 'Worker has been assigned to your booking.' : 'A suitable worker will be assigned soon.'; ?></small>
                                </div>
                                <div class="timeline-item">
                                    <strong>Service Scheduled</strong>
                                    <br><small>Worker will arrive at the scheduled date and time.</small>
                                </div>
                                <div class="timeline-item">
                                    <strong>Service Completion</strong>
                                    <br><small>Service will be completed and you can rate the experience.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="text-center">
                        <div class="btn-group" role="group">
                            <a href="user/bookings.php" class="btn btn-primary btn-lg">
                                <i class="fas fa-calendar-check"></i> View My Bookings
                            </a>
                            <a href="../pages/services.php" class="btn btn-outline-primary btn-lg">
                                <i class="fas fa-plus"></i> Book Another Service
                            </a>
                        </div>
                    </div>

                    <!-- Contact Support -->
                    <div class="text-center mt-4">
                        <small class="text-muted">
                            Need help? <a href="../pages/contact.php" class="text-decoration-none">Contact Support</a> |
                            <a href="../pages/about.php" class="text-decoration-none">About the Platform</a>
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        .success-icon {
            animation: checkmark 0.8s ease-in-out;
        }

        @keyframes checkmark {
            0% { transform: scale(0); }
            50% { transform: scale(1.2); }
            100% { transform: scale(1); }
        }

        .worker-avatar {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .worker-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .avatar-placeholder {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .timeline {
            position: relative;
            padding-left: 30px;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 15px;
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
            left: -22px;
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

        .price-breakdown {
            font-size: 0.95rem;
        }
    </style>
</body>
</html>

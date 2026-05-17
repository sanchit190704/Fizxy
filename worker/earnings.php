<?php session_start();
require_once '../config.php';

if (!is_worker_logged_in()) {
    redirect('worker/login.php');
}

$worker_id = $_SESSION['worker_id'];
$worker = get_worker_data($worker_id);
ensure_worker_withdrawals_table();
ensure_wallet_tables();
sync_worker_wallet_credits_from_completed_bookings($worker_id);
$message = '';

// Get earnings statistics
$total_earnings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM bookings WHERE worker_id = $worker_id AND status = 'completed'"))['total'] ?? 0;
$this_month_earnings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM bookings WHERE worker_id = $worker_id AND status = 'completed' AND MONTH(booking_date) = MONTH(CURRENT_DATE()) AND YEAR(booking_date) = YEAR(CURRENT_DATE())"))['total'] ?? 0;
$pending_earnings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(total_price) as total FROM bookings WHERE worker_id = $worker_id AND status IN ('assigned', 'in_progress')"))['total'] ?? 0;
$completed_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE worker_id = $worker_id AND status = 'completed'"))['count'];
$reserved_amount = max(0, (float)get_setting('wallet_reserved_amount', '200'));
$wallet_balance = get_worker_wallet_balance($worker_id, true);
$locked_withdrawals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM worker_withdrawals WHERE worker_id = $worker_id AND status IN ('pending', 'processing')"))['total'] ?? 0;
$available_for_withdrawal = max(0, $wallet_balance - $reserved_amount - (float)$locked_withdrawals);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['request_withdrawal'])) {
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
    $method = 'bank_transfer';
    $account_holder_name = sanitize($_POST['account_holder_name'] ?? '');
    $account_number = sanitize($_POST['account_number'] ?? '');
    $ifsc_code = strtoupper(sanitize($_POST['ifsc_code'] ?? ''));
    $passbook_image_name = '';

    if ($amount <= 0) {
        $message = '<div class="alert alert-danger">Please enter a valid withdrawal amount.</div>';
    } elseif ($amount > $available_for_withdrawal) {
        $message = '<div class="alert alert-danger">Withdrawal amount exceeds available balance.</div>';
    } elseif ($account_holder_name === '' || $account_number === '' || $ifsc_code === '') {
        $message = '<div class="alert alert-danger">Please provide account holder name, account number, and IFSC.</div>';
    } elseif (!isset($_FILES['passbook_image']) || (int)($_FILES['passbook_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $message = '<div class="alert alert-danger">Please upload passbook image.</div>';
    } else {
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp'];
        $max_size = 5 * 1024 * 1024;
        $upload_type = (string)($_FILES['passbook_image']['type'] ?? '');
        $upload_size = (int)($_FILES['passbook_image']['size'] ?? 0);
        $upload_tmp = (string)($_FILES['passbook_image']['tmp_name'] ?? '');
        $upload_original_name = (string)($_FILES['passbook_image']['name'] ?? '');

        if (!in_array($upload_type, $allowed_types, true) || $upload_size <= 0 || $upload_size > $max_size) {
            $message = '<div class="alert alert-danger">Passbook image must be JPG, PNG, or WEBP and under 5MB.</div>';
        } else {
            $ext = strtolower(pathinfo($upload_original_name, PATHINFO_EXTENSION));
            if ($ext === '') {
                $ext = 'jpg';
            }
            $passbook_image_name = 'passbook_' . $worker_id . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
            $passbook_target = '../' . WITHDRAWAL_PASSBOOK_DIR . $passbook_image_name;
            if (!move_uploaded_file($upload_tmp, $passbook_target)) {
                $message = '<div class="alert alert-danger">Could not upload passbook image. Please try again.</div>';
            }
        }
    }

    if ($message === '') {
        $insert_ok = mysqli_query(
            $conn,
            "INSERT INTO worker_withdrawals (
                worker_id, amount, method,
                account_holder_name, account_number, ifsc_code, passbook_image,
                account_details, status
             ) VALUES (
                $worker_id, $amount, '$method',
                '$account_holder_name', '$account_number', '$ifsc_code', '$passbook_image_name',
                NULL, 'pending'
             )"
        );

        if ($insert_ok) {
            $message = '<div class="alert alert-success">Withdrawal request submitted successfully.</div>';
            $wallet_balance = get_worker_wallet_balance($worker_id, true);
            $locked_withdrawals = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount), 0) as total FROM worker_withdrawals WHERE worker_id = $worker_id AND status IN ('pending', 'processing')"))['total'] ?? 0;
            $available_for_withdrawal = max(0, $wallet_balance - $reserved_amount - (float)$locked_withdrawals);
        } else {
            if ($passbook_image_name !== '') {
                $uploaded_file_path = '../' . WITHDRAWAL_PASSBOOK_DIR . $passbook_image_name;
                if (file_exists($uploaded_file_path)) {
                    @unlink($uploaded_file_path);
                }
            }
            $message = '<div class="alert alert-danger">Could not submit withdrawal request. Please try again.</div>';
        }
    }
}

$withdrawal_requests = mysqli_query(
    $conn,
    "SELECT *
     FROM worker_withdrawals
     WHERE worker_id = $worker_id
     ORDER BY requested_at DESC
     LIMIT 20"
);

// Get all completed jobs
$completed_bookings = mysqli_query($conn, "SELECT b.*, s.name as service_name, u.full_name as customer_name,
                                           c.name as category_name
                                           FROM bookings b 
                                           JOIN services s ON b.service_id = s.id 
                                           JOIN users u ON b.user_id = u.id
                                           JOIN categories c ON s.category_id = c.id
                                           WHERE b.worker_id = $worker_id AND b.status = 'completed'
                                           ORDER BY b.booking_date DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Earnings - TaskRabbit Worker</title>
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
        .earnings-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: transform 0.3s;
        }
        .earnings-card:hover {
            transform: translateY(-5px);
        }
        .earnings-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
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
    </style>
</head>
<body>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 sidebar">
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
                        <a class="nav-link" href="jobs.php">
                            <i class="fas fa-briefcase"></i> My Jobs
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="earnings.php">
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
                <h1 class="h2 mb-4">My Earnings</h1>
                <?php echo $message; ?>

                <!-- Earnings Overview -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-3 col-md-6">
                        <div class="earnings-card">
                            <div class="d-flex align-items-center">
                                <div class="earnings-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                                    <i class="fas fa-wallet"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">Total Earnings</small>
                                    <h3 class="mb-0 text-success"><?php echo format_price($total_earnings); ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="earnings-card">
                            <div class="d-flex align-items-center">
                                <div class="earnings-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">This Month</small>
                                    <h3 class="mb-0 text-primary"><?php echo format_price($this_month_earnings); ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="earnings-card">
                            <div class="d-flex align-items-center">
                                <div class="earnings-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                    <i class="fas fa-clock"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">Pending</small>
                                    <h3 class="mb-0 text-warning"><?php echo format_price($pending_earnings); ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="earnings-card">
                            <div class="d-flex align-items-center">
                                <div class="earnings-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="ms-3">
                                    <small class="text-muted">Jobs Done</small>
                                    <h3 class="mb-0 text-info"><?php echo $completed_jobs; ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Withdrawal -->
                <div class="row g-4 mb-4">
                    <div class="col-lg-5">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0"><i class="fas fa-money-bill-wave"></i> Request Withdrawal</h5>
                            </div>
                            <div class="card-body">
                                <div class="mb-3">
                                    <small class="text-muted">Available Balance</small>
                                    <h4 class="text-success mb-0"><?php echo format_price($available_for_withdrawal); ?></h4>
                                    <small class="text-muted d-block mt-1">Wallet: <?php echo format_price($wallet_balance); ?> | Reserved: <?php echo format_price($reserved_amount); ?></small>
                                </div>
                                <p class="text-muted mb-3">Click the button below to open withdrawal popup and select amount.</p>
                                <button
                                    type="button"
                                    class="btn btn-primary w-100"
                                    data-bs-toggle="modal"
                                    data-bs-target="#withdrawalModal"
                                    <?php echo $available_for_withdrawal <= 0 ? 'disabled' : ''; ?>
                                >
                                    <i class="fas fa-money-check-dollar me-1"></i> Withdraw
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-7">
                        <div class="card shadow-sm h-100">
                            <div class="card-header bg-white py-3">
                                <h5 class="mb-0"><i class="fas fa-list-check"></i> Recent Withdrawal Requests</h5>
                            </div>
                            <div class="card-body">
                                <?php if ($withdrawal_requests && mysqli_num_rows($withdrawal_requests) > 0): ?>
                                    <div class="table-responsive">
                                        <table class="table table-sm table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Date</th>
                                                    <th>Amount</th>
                                                    <th>Method</th>
                                                    <th>Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php while ($withdrawal = mysqli_fetch_assoc($withdrawal_requests)): ?>
                                                    <?php
                                                        $status_class = 'secondary';
                                                        if ($withdrawal['status'] === 'pending') $status_class = 'warning';
                                                        elseif ($withdrawal['status'] === 'processing') $status_class = 'info';
                                                        elseif ($withdrawal['status'] === 'paid') $status_class = 'success';
                                                        elseif ($withdrawal['status'] === 'rejected') $status_class = 'danger';
                                                    ?>
                                                    <tr>
                                                        <td><?php echo date('M d, Y h:i A', strtotime($withdrawal['requested_at'])); ?></td>
                                                        <td><strong><?php echo format_price($withdrawal['amount']); ?></strong></td>
                                                        <td><?php echo htmlspecialchars(strtoupper((string)$withdrawal['method'])); ?></td>
                                                        <td><span class="badge bg-<?php echo $status_class; ?>"><?php echo ucfirst((string)$withdrawal['status']); ?></span></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="text-muted mb-0">No withdrawal requests yet.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Average Earnings -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="mb-3"><i class="fas fa-chart-line text-success"></i> Average per Job</h5>
                                <h2 class="text-success mb-0">
                                    <?php echo format_price($completed_jobs > 0 ? $total_earnings / $completed_jobs : 0); ?>
                                </h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card shadow-sm">
                            <div class="card-body">
                                <h5 class="mb-3"><i class="fas fa-star text-warning"></i> Completion Rate</h5>
                                <h2 class="text-warning mb-0">
                                    <?php 
                                    $total_jobs = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as count FROM bookings WHERE worker_id = $worker_id"))['count'];
                                    echo $total_jobs > 0 ? round(($completed_jobs / $total_jobs) * 100) : 0;
                                    ?>%
                                </h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Earnings History -->
                <div class="card shadow-sm">
                    <div class="card-header bg-white py-3">
                        <h5 class="mb-0"><i class="fas fa-history"></i> Earnings History</h5>
                    </div>
                    <div class="card-body">
                        <?php if (mysqli_num_rows($completed_bookings) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Job ID</th>
                                            <th>Service</th>
                                            <th>Customer</th>
                                            <th>Duration</th>
                                            <th>Amount Earned</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while($booking = mysqli_fetch_assoc($completed_bookings)): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($booking['booking_date'])); ?></td>
                                            <td><strong>#<?php echo $booking['id']; ?></strong></td>
                                            <td>
                                                <?php echo $booking['service_name']; ?><br>
                                                <small class="text-muted"><?php echo $booking['category_name']; ?></small>
                                            </td>
                                            <td><?php echo $booking['customer_name']; ?></td>
                                            <td>
                                                <?php echo date('h:i A', strtotime($booking['booking_time'])); ?>
                                            </td>
                                            <td>
                                                <strong class="text-success">
                                                    <?php echo format_price($booking['total_price']); ?>
                                                </strong>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-success">
                                            <th colspan="5" class="text-end">Total Earnings:</th>
                                            <th>
                                                <strong class="text-success fs-5">
                                                    <?php echo format_price($total_earnings); ?>
                                                </strong>
                                            </th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-5">
                                <i class="fas fa-wallet fa-4x text-muted mb-3"></i>
                                <h5>No earnings yet</h5>
                                <p class="text-muted">Complete jobs to start earning!</p>
                                <a href="jobs.php" class="btn btn-primary">View My Jobs</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <div class="modal fade" id="withdrawalModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-money-bill-wave me-1"></i> Request Withdrawal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <small class="text-muted">Available Balance</small>
                            <h5 class="text-success mb-0"><?php echo format_price($available_for_withdrawal); ?></h5>
                            <small class="text-muted d-block mt-1">Wallet: <?php echo format_price($wallet_balance); ?> | Reserved: <?php echo format_price($reserved_amount); ?></small>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Amount</label>
                            <input type="number" name="amount" class="form-control" min="1" step="0.01" max="<?php echo htmlspecialchars((string)$available_for_withdrawal); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Holder Name</label>
                            <input type="text" name="account_holder_name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Account Number</label>
                            <input type="text" name="account_number" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">IFSC Code</label>
                            <input type="text" name="ifsc_code" class="form-control text-uppercase" required>
                        </div>
                        <div class="mb-0">
                            <label class="form-label">Passbook Image</label>
                            <input type="file" name="passbook_image" class="form-control" accept="image/jpeg,image/png,image/webp" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="request_withdrawal" class="btn btn-primary">Submit Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

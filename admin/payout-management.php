<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

ensure_wallet_tables();
ensure_worker_withdrawals_table();
ensure_site_settings_table();
sync_worker_wallet_credits_from_completed_bookings();

$message = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (isset($_POST['save_payout_settings'])) {
        $auto_payout_enabled = isset($_POST['auto_payout_enabled']) ? '1' : '0';
        $reserved_amount = isset($_POST['wallet_reserved_amount']) ? (float)$_POST['wallet_reserved_amount'] : 200;
        if ($reserved_amount < 0) {
            $reserved_amount = 0;
        }
        set_setting('auto_payout_enabled', $auto_payout_enabled);
        set_setting('wallet_reserved_amount', (string)$reserved_amount);
        $message = '<div class="alert alert-success">Payout settings updated.</div>';
    }

    if (isset($_POST['process_last_week_payout'])) {
        $result = process_last_week_payouts(true);
        $message = '<div class="alert alert-info">Manual payout run complete. Processed: ' . (int)$result['processed'] . ', Skipped: ' . (int)$result['skipped'] . '.</div>';
    }

    if (isset($_POST['update_withdrawal_status'])) {
        $withdrawal_id = (int)($_POST['withdrawal_id'] ?? 0);
        $new_status = sanitize($_POST['new_status'] ?? '');
        $admin_note = sanitize($_POST['admin_note'] ?? '');
        $allowed_status = ['processing', 'paid', 'rejected'];

        if ($withdrawal_id <= 0 || !in_array($new_status, $allowed_status, true)) {
            $message = '<div class="alert alert-danger">Invalid withdrawal action.</div>';
        } else {
            $withdrawal = mysqli_fetch_assoc(
                mysqli_query(
                    $conn,
                    "SELECT id, worker_id, amount, status
                     FROM worker_withdrawals
                     WHERE id = $withdrawal_id
                     LIMIT 1"
                )
            );

            if (!$withdrawal) {
                $message = '<div class="alert alert-danger">Withdrawal request not found.</div>';
            } elseif ($withdrawal['status'] === 'paid') {
                $message = '<div class="alert alert-warning">This withdrawal is already marked paid.</div>';
            } elseif ($new_status === 'paid') {
                $worker_id_for_withdrawal = (int)$withdrawal['worker_id'];
                $amount_for_withdrawal = (float)$withdrawal['amount'];
                $current_balance = get_worker_wallet_balance($worker_id_for_withdrawal, true);

                if ($amount_for_withdrawal <= 0 || $current_balance < $amount_for_withdrawal) {
                    $message = '<div class="alert alert-danger">Insufficient wallet balance for payout settlement.</div>';
                } else {
                    mysqli_begin_transaction($conn);
                    $ok = true;

                    $update_ok = mysqli_query(
                        $conn,
                        "UPDATE worker_withdrawals
                         SET status = 'paid',
                             admin_note = " . ($admin_note !== '' ? "'$admin_note'" : "admin_note") . ",
                             processed_at = NOW()
                         WHERE id = $withdrawal_id"
                    );
                    if (!$update_ok) {
                        $ok = false;
                    }

                    if ($ok) {
                        $insert_txn_ok = mysqli_query(
                            $conn,
                            "INSERT INTO wallet_transactions (user_id, amount, type, created_at)
                             VALUES ($worker_id_for_withdrawal, $amount_for_withdrawal, 'withdrawal', NOW())"
                        );
                        if (!$insert_txn_ok) {
                            $ok = false;
                        }
                    }

                    if ($ok) {
                        $deduct_ok = mysqli_query(
                            $conn,
                            "UPDATE workers
                             SET wallet_balance = wallet_balance - $amount_for_withdrawal
                             WHERE id = $worker_id_for_withdrawal"
                        );
                        if (!$deduct_ok) {
                            $ok = false;
                        }
                    }

                    if ($ok) {
                        mysqli_commit($conn);
                        $message = '<div class="alert alert-success">Withdrawal marked as paid and wallet debited.</div>';
                    } else {
                        mysqli_rollback($conn);
                        $message = '<div class="alert alert-danger">Failed to process withdrawal payout.</div>';
                    }
                }
            } else {
                $update_ok = mysqli_query(
                    $conn,
                    "UPDATE worker_withdrawals
                     SET status = '$new_status',
                         admin_note = " . ($admin_note !== '' ? "'$admin_note'" : "admin_note") . ",
                         processed_at = CASE WHEN '$new_status' = 'processing' THEN NULL ELSE NOW() END
                     WHERE id = $withdrawal_id"
                );

                if ($update_ok) {
                    $message = '<div class="alert alert-success">Withdrawal status updated.</div>';
                } else {
                    $message = '<div class="alert alert-danger">Failed to update withdrawal status.</div>';
                }
            }
        }
    }
}

$auto_payout_enabled = get_setting('auto_payout_enabled', '1') === '1';
$reserved_amount = (float)get_setting('wallet_reserved_amount', '200');

$last_week_window = get_last_week_window();
$this_week_window = get_this_week_window();
$last_week_earnings = get_last_week_earnings_total();
$this_week_earnings = get_this_week_earnings_total();

$payout_history = mysqli_query(
    $conn,
    "SELECT p.*, w.full_name AS worker_name, w.email AS worker_email
     FROM payouts p
     LEFT JOIN workers w ON w.id = p.user_id
     ORDER BY p.created_at DESC
     LIMIT 100"
);

$workers_snapshot_result = mysqli_query(
    $conn,
    "SELECT w.id, w.full_name, w.email, w.phone, w.city, w.availability, w.created_at,
            w.profile_photo, w.passbook_image,
            w.bank_account_name, w.bank_account_number, w.bank_ifsc,
            w.wallet_balance,
            COALESCE((
                SELECT COUNT(*) FROM bookings b
                WHERE b.worker_id = w.id
            ), 0) AS total_jobs,
            COALESCE((
                SELECT COUNT(*) FROM bookings b
                WHERE b.worker_id = w.id AND b.status = 'completed'
            ), 0) AS completed_jobs,
            COALESCE((
                SELECT COUNT(*) FROM bookings b
                WHERE b.worker_id = w.id AND b.status IN ('assigned','scheduled','arrived','in_progress')
            ), 0) AS active_jobs,
            COALESCE((
                SELECT SUM(b.total_price) FROM bookings b
                WHERE b.worker_id = w.id AND b.status = 'completed'
            ), 0) AS total_earnings,
            COALESCE((
                SELECT SUM(b.tip_amount) FROM bookings b
                WHERE b.worker_id = w.id AND b.status = 'completed'
            ), 0) AS total_tip,
            COALESCE((
                SELECT SUM(p.payout_amount) FROM payouts p
                WHERE p.user_id = w.id AND p.status = 'processed'
            ), 0) AS paid_payouts,
            COALESCE((
                SELECT SUM(amount) FROM worker_withdrawals ww
                WHERE ww.worker_id = w.id AND ww.status IN ('pending','processing')
            ), 0) AS pending_withdrawals,
            COALESCE((
                SELECT SUM(amount) FROM worker_withdrawals ww
                WHERE ww.worker_id = w.id AND ww.status = 'paid'
            ), 0) AS paid_withdrawals
     FROM workers w
     WHERE w.status = 'approved'
     ORDER BY w.full_name ASC"
);

$worker_snapshot_rows = [];
$worker_modal_data = [];

if ($workers_snapshot_result) {
    while ($worker_row = mysqli_fetch_assoc($workers_snapshot_result)) {
        $worker_id = (int)$worker_row['id'];
        $wallet_balance = (float)$worker_row['wallet_balance'];
        $pending_withdrawals = (float)$worker_row['pending_withdrawals'];
        $available_now = max(0, $wallet_balance - $reserved_amount - $pending_withdrawals);

        $booking_rows = [];
        $bookings_result = mysqli_query(
            $conn,
            "SELECT b.id, b.booking_date, b.booking_time, b.status,
                    b.total_price, b.booking_fee, b.discount_amount, b.tip_amount,
                    s.name AS service_name
             FROM bookings b
             LEFT JOIN services s ON s.id = b.service_id
             WHERE b.worker_id = $worker_id
             ORDER BY b.booking_date DESC, b.booking_time DESC, b.id DESC"
        );

        if ($bookings_result) {
            while ($booking = mysqli_fetch_assoc($bookings_result)) {
                $booking_rows[] = [
                    'id' => (int)$booking['id'],
                    'service_name' => (string)($booking['service_name'] ?? 'Service'),
                    'booking_date' => (string)($booking['booking_date'] ?? ''),
                    'booking_time' => (string)($booking['booking_time'] ?? ''),
                    'status' => (string)($booking['status'] ?? ''),
                    'amount' => (float)($booking['total_price'] ?? 0),
                    'booking_fee' => (float)($booking['booking_fee'] ?? 0),
                    'discount' => (float)($booking['discount_amount'] ?? 0),
                    'tip' => (float)($booking['tip_amount'] ?? 0)
                ];
            }
        }

        $worker_row['available_now'] = $available_now;
        $worker_snapshot_rows[] = $worker_row;
        $worker_modal_data[$worker_id] = [
            'id' => $worker_id,
            'full_name' => (string)$worker_row['full_name'],
            'email' => (string)($worker_row['email'] ?? ''),
            'phone' => (string)($worker_row['phone'] ?? ''),
            'city' => (string)($worker_row['city'] ?? ''),
            'availability' => (string)($worker_row['availability'] ?? ''),
            'created_at' => (string)($worker_row['created_at'] ?? ''),
            'profile_photo' => (string)($worker_row['profile_photo'] ?? ''),
            'passbook_image' => (string)($worker_row['passbook_image'] ?? ''),
            'bank_account_name' => (string)($worker_row['bank_account_name'] ?? ''),
            'bank_account_number' => (string)($worker_row['bank_account_number'] ?? ''),
            'bank_ifsc' => (string)($worker_row['bank_ifsc'] ?? ''),
            'wallet_balance' => $wallet_balance,
            'reserved_amount' => (float)$reserved_amount,
            'pending_withdrawals' => $pending_withdrawals,
            'available_now' => $available_now,
            'total_jobs' => (int)$worker_row['total_jobs'],
            'completed_jobs' => (int)$worker_row['completed_jobs'],
            'active_jobs' => (int)$worker_row['active_jobs'],
            'total_earnings' => (float)$worker_row['total_earnings'],
            'total_tip' => (float)$worker_row['total_tip'],
            'paid_payouts' => (float)$worker_row['paid_payouts'],
            'paid_withdrawals' => (float)$worker_row['paid_withdrawals'],
            'bookings' => $booking_rows
        ];
    }
}

$withdrawal_requests = mysqli_query(
    $conn,
    "SELECT ww.*, w.full_name AS worker_name, w.email AS worker_email
     FROM worker_withdrawals ww
     LEFT JOIN workers w ON w.id = ww.worker_id
     ORDER BY ww.requested_at DESC
     LIMIT 100"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payout Management - TaskRabbit Admin</title>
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
                <div class="d-flex justify-content-between align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2 mb-0">Payout Management</h1>
                    <small class="text-muted">Week: <?php echo htmlspecialchars($last_week_window['start_date']); ?> to <?php echo htmlspecialchars($last_week_window['end_date']); ?></small>
                </div>

                <?php echo $message; ?>

                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-success h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-success mb-1">Last Week Earnings</div>
                                <div class="h5 mb-0"><?php echo format_price($last_week_earnings); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-info h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-info mb-1">This Week Earnings</div>
                                <div class="h5 mb-0"><?php echo format_price($this_week_earnings); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-warning h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-warning mb-1">Reserved Amount</div>
                                <div class="h5 mb-0"><?php echo format_price($reserved_amount); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-primary h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-primary mb-1">Auto Payout</div>
                                <div class="h5 mb-0"><?php echo $auto_payout_enabled ? 'ON' : 'OFF'; ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><strong>Payout Controls</strong></div>
                    <div class="card-body">
                        <form method="POST" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">Reserved Wallet Amount</label>
                                <input type="number" name="wallet_reserved_amount" class="form-control" min="0" step="0.01" value="<?php echo htmlspecialchars((string)$reserved_amount); ?>">
                            </div>
                            <div class="col-md-3">
                                <div class="form-check form-switch mt-4">
                                    <input class="form-check-input" type="checkbox" name="auto_payout_enabled" id="auto_payout_enabled" <?php echo $auto_payout_enabled ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="auto_payout_enabled">Auto payout enabled</label>
                                </div>
                            </div>
                            <div class="col-md-5 d-flex gap-2">
                                <button type="submit" name="save_payout_settings" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Save Settings
                                </button>
                                <button type="submit" name="process_last_week_payout" class="btn btn-warning">
                                    <i class="fas fa-bolt me-1"></i> Process Last Week Payout
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><strong>Worker Wallet Snapshot</strong></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Worker</th>
                                        <th>Wallet Balance</th>
                                        <th>Reserved</th>
                                        <th>Pending Withdrawals</th>
                                        <th>Available to Withdraw</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($worker_snapshot_rows)): ?>
                                        <?php foreach ($worker_snapshot_rows as $w): ?>
                                            <tr>
                                                <td>
                                                    <button type="button" class="btn btn-link p-0 text-decoration-none fw-semibold" onclick="openWorkerPayoutModal(<?php echo (int)$w['id']; ?>)">
                                                        <?php echo htmlspecialchars($w['full_name']); ?>
                                                    </button>
                                                    <div><small class="text-muted"><?php echo htmlspecialchars((string)($w['email'] ?? '')); ?></small></div>
                                                </td>
                                                <td><?php echo format_price((float)$w['wallet_balance']); ?></td>
                                                <td><?php echo format_price($reserved_amount); ?></td>
                                                <td><?php echo format_price((float)$w['pending_withdrawals']); ?></td>
                                                <td><strong><?php echo format_price((float)$w['available_now']); ?></strong></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-4">No approved workers found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><strong>Payout History</strong></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Worker</th>
                                        <th>Week</th>
                                        <th>Amount</th>
                                        <th>Status</th>
                                        <th>Created</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($payout_history && mysqli_num_rows($payout_history) > 0): ?>
                                        <?php while ($p = mysqli_fetch_assoc($payout_history)): ?>
                                            <?php
                                                $status_class = 'secondary';
                                                if ($p['status'] === 'processed') $status_class = 'success';
                                                elseif ($p['status'] === 'pending') $status_class = 'warning';
                                                elseif ($p['status'] === 'failed') $status_class = 'danger';
                                            ?>
                                            <tr>
                                                <td>#<?php echo (int)$p['id']; ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars((string)($p['worker_name'] ?? 'Unknown')); ?></strong><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars((string)($p['worker_email'] ?? '')); ?></small>
                                                </td>
                                                <td><?php echo htmlspecialchars($p['week_start_date']); ?> to <?php echo htmlspecialchars($p['week_end_date']); ?></td>
                                                <td><?php echo format_price($p['payout_amount']); ?></td>
                                                <td><span class="badge bg-<?php echo $status_class; ?>"><?php echo ucfirst((string)$p['status']); ?></span></td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($p['created_at'])); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted py-4">No payouts processed yet.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header"><strong>Withdrawal Management</strong></div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Worker</th>
                                        <th>Amount</th>
                                        <th>Bank Details</th>
                                        <th>Passbook</th>
                                        <th>Status</th>
                                        <th>Requested</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($withdrawal_requests && mysqli_num_rows($withdrawal_requests) > 0): ?>
                                        <?php while ($wr = mysqli_fetch_assoc($withdrawal_requests)): ?>
                                            <?php
                                                $wr_status = (string)($wr['status'] ?? 'pending');
                                                $wr_class = 'secondary';
                                                if ($wr_status === 'pending') $wr_class = 'warning';
                                                elseif ($wr_status === 'processing') $wr_class = 'info';
                                                elseif ($wr_status === 'paid') $wr_class = 'success';
                                                elseif ($wr_status === 'rejected') $wr_class = 'danger';
                                            ?>
                                            <tr>
                                                <td>#<?php echo (int)$wr['id']; ?></td>
                                                <td>
                                                    <?php if (isset($worker_modal_data[(int)$wr['worker_id']])): ?>
                                                        <button type="button" class="btn btn-link p-0 text-decoration-none fw-semibold" onclick="openWorkerPayoutModal(<?php echo (int)$wr['worker_id']; ?>)">
                                                            <?php echo htmlspecialchars((string)($wr['worker_name'] ?? 'Unknown')); ?>
                                                        </button><br>
                                                    <?php else: ?>
                                                        <strong><?php echo htmlspecialchars((string)($wr['worker_name'] ?? 'Unknown')); ?></strong><br>
                                                    <?php endif; ?>
                                                    <small class="text-muted"><?php echo htmlspecialchars((string)($wr['worker_email'] ?? '')); ?></small>
                                                </td>
                                                <td><?php echo format_price($wr['amount']); ?></td>
                                                <td>
                                                    <div><strong><?php echo htmlspecialchars((string)($wr['account_holder_name'] ?? 'N/A')); ?></strong></div>
                                                    <small>A/C: <?php echo htmlspecialchars((string)($wr['account_number'] ?? 'N/A')); ?></small><br>
                                                    <small>IFSC: <?php echo htmlspecialchars((string)($wr['ifsc_code'] ?? 'N/A')); ?></small>
                                                </td>
                                                <td>
                                                    <?php if (!empty($wr['passbook_image'])): ?>
                                                        <a href="../<?php echo WITHDRAWAL_PASSBOOK_DIR . rawurlencode((string)$wr['passbook_image']); ?>" target="_blank" class="btn btn-sm btn-outline-success">
                                                            <i class="fas fa-image me-1"></i> View
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted">N/A</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><span class="badge bg-<?php echo $wr_class; ?>"><?php echo ucfirst($wr_status); ?></span></td>
                                                <td><?php echo date('M d, Y h:i A', strtotime($wr['requested_at'])); ?></td>
                                                <td style="min-width: 240px;">
                                                    <?php if ($wr_status !== 'paid'): ?>
                                                        <form method="POST" class="d-flex flex-column gap-2">
                                                            <input type="hidden" name="withdrawal_id" value="<?php echo (int)$wr['id']; ?>">
                                                            <select name="new_status" class="form-select form-select-sm" required>
                                                                <option value="processing" <?php echo $wr_status === 'processing' ? 'selected' : ''; ?>>Mark Processing</option>
                                                                <option value="paid">Mark Paid</option>
                                                                <option value="rejected">Reject</option>
                                                            </select>
                                                            <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Admin note (optional)">
                                                            <button type="submit" name="update_withdrawal_status" class="btn btn-sm btn-primary">Update</button>
                                                        </form>
                                                    <?php else: ?>
                                                        <span class="text-success">Finalized</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">No withdrawal requests found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <div class="modal fade" id="workerPayoutModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title mb-0">Worker Payout Details</h5>
                        <small class="text-muted" id="workerPayoutMeta"></small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="text-muted small">Total Jobs</div>
                                    <div class="h4 mb-0" id="workerPayoutTotalJobs">0</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="text-muted small">Completed Jobs</div>
                                    <div class="h4 mb-0" id="workerPayoutCompletedJobs">0</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="text-muted small">Total Earnings</div>
                                    <div class="h4 mb-0" id="workerPayoutTotalEarnings">₹0.00</div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card h-100">
                                <div class="card-body">
                                    <div class="text-muted small">Tip Amount</div>
                                    <div class="h4 mb-0" id="workerPayoutTotalTip">₹0.00</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <table class="table table-sm table-bordered mb-0">
                                <tr><th>Name</th><td id="workerPayoutName"></td></tr>
                                <tr><th>Email</th><td id="workerPayoutEmail"></td></tr>
                                <tr><th>Phone</th><td id="workerPayoutPhone"></td></tr>
                                <tr><th>City</th><td id="workerPayoutCity"></td></tr>
                                <tr><th>Availability</th><td id="workerPayoutAvailability"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-4">
                            <table class="table table-sm table-bordered mb-0">
                                <tr><th>Wallet Balance</th><td id="workerPayoutWallet"></td></tr>
                                <tr><th>Reserved</th><td id="workerPayoutReserved"></td></tr>
                                <tr><th>Pending Withdrawals</th><td id="workerPayoutPendingWithdrawals"></td></tr>
                                <tr><th>Available Now</th><td id="workerPayoutAvailable"></td></tr>
                                <tr><th>Paid Withdrawals</th><td id="workerPayoutPaidWithdrawals"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-4">
                            <table class="table table-sm table-bordered mb-0">
                                <tr><th>Paid Payouts</th><td id="workerPayoutPaidPayouts"></td></tr>
                                <tr><th>Bank Holder</th><td id="workerPayoutBankName"></td></tr>
                                <tr><th>Account No.</th><td id="workerPayoutBankNumber"></td></tr>
                                <tr><th>IFSC</th><td id="workerPayoutBankIfsc"></td></tr>
                                <tr><th>Registered</th><td id="workerPayoutCreated"></td></tr>
                            </table>
                        </div>
                    </div>

                    <div class="mb-3" id="workerPayoutDocuments"></div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>Booking #</th>
                                    <th>Service</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                    <th>Amount</th>
                                    <th>Booking Fee</th>
                                    <th>Discount</th>
                                    <th>Tip</th>
                                </tr>
                            </thead>
                            <tbody id="workerPayoutBookings">
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No bookings found.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const workerPayoutData = <?php echo json_encode($worker_modal_data, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        const workerPayoutModal = new bootstrap.Modal(document.getElementById('workerPayoutModal'));

        function formatCurrency(amount) {
            return new Intl.NumberFormat('en-IN', {
                style: 'currency',
                currency: 'INR',
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(Number(amount || 0));
        }

        function formatDateTime(dateValue, timeValue) {
            if (!dateValue) {
                return 'N/A';
            }

            const joined = timeValue ? `${dateValue}T${timeValue}` : dateValue;
            const date = new Date(joined);
            if (Number.isNaN(date.getTime())) {
                return timeValue ? `${dateValue} ${timeValue}` : dateValue;
            }
            return date.toLocaleString();
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function statusBadge(status) {
            const normalized = String(status || '').toLowerCase();
            let badge = 'secondary';
            if (normalized === 'completed') badge = 'success';
            else if (normalized === 'assigned' || normalized === 'scheduled') badge = 'info';
            else if (normalized === 'arrived' || normalized === 'in_progress') badge = 'warning';
            else if (normalized === 'cancelled' || normalized === 'rejected') badge = 'danger';
            return `<span class="badge bg-${badge}">${escapeHtml(status || 'Unknown')}</span>`;
        }

        function openWorkerPayoutModal(workerId) {
            const worker = workerPayoutData[String(workerId)] || workerPayoutData[workerId];
            if (!worker) {
                return;
            }

            document.getElementById('workerPayoutMeta').textContent = `Worker #${worker.id}`;
            document.getElementById('workerPayoutTotalJobs').textContent = worker.total_jobs || 0;
            document.getElementById('workerPayoutCompletedJobs').textContent = worker.completed_jobs || 0;
            document.getElementById('workerPayoutTotalEarnings').textContent = formatCurrency(worker.total_earnings);
            document.getElementById('workerPayoutTotalTip').textContent = formatCurrency(worker.total_tip);
            document.getElementById('workerPayoutName').textContent = worker.full_name || 'N/A';
            document.getElementById('workerPayoutEmail').textContent = worker.email || 'N/A';
            document.getElementById('workerPayoutPhone').textContent = worker.phone || 'N/A';
            document.getElementById('workerPayoutCity').textContent = worker.city || 'N/A';
            document.getElementById('workerPayoutAvailability').textContent = worker.availability || 'N/A';
            document.getElementById('workerPayoutWallet').textContent = formatCurrency(worker.wallet_balance);
            document.getElementById('workerPayoutReserved').textContent = formatCurrency(worker.reserved_amount);
            document.getElementById('workerPayoutPendingWithdrawals').textContent = formatCurrency(worker.pending_withdrawals);
            document.getElementById('workerPayoutAvailable').textContent = formatCurrency(worker.available_now);
            document.getElementById('workerPayoutPaidWithdrawals').textContent = formatCurrency(worker.paid_withdrawals);
            document.getElementById('workerPayoutPaidPayouts').textContent = formatCurrency(worker.paid_payouts);
            document.getElementById('workerPayoutBankName').textContent = worker.bank_account_name || 'N/A';
            document.getElementById('workerPayoutBankNumber').textContent = worker.bank_account_number || 'N/A';
            document.getElementById('workerPayoutBankIfsc').textContent = worker.bank_ifsc || 'N/A';
            document.getElementById('workerPayoutCreated').textContent = worker.created_at ? new Date(worker.created_at).toLocaleString() : 'N/A';

            const docs = [];
            if (worker.profile_photo) {
                docs.push(`<a href="../<?php echo WORKER_PHOTO_DIR; ?>${encodeURIComponent(worker.profile_photo)}" target="_blank" class="btn btn-sm btn-outline-info"><i class="fas fa-image me-1"></i>Profile Photo</a>`);
            }
            if (worker.passbook_image) {
                docs.push(`<a href="../<?php echo WORKER_PASSBOOK_DIR; ?>${encodeURIComponent(worker.passbook_image)}" target="_blank" class="btn btn-sm btn-outline-success"><i class="fas fa-book me-1"></i>Passbook Image</a>`);
            }
            document.getElementById('workerPayoutDocuments').innerHTML = docs.length ? docs.join(' ') : '<span class="text-muted">No worker documents available.</span>';

            const bookings = Array.isArray(worker.bookings) ? worker.bookings : [];
            const bookingsMarkup = bookings.length
                ? bookings.map((booking) => `
                    <tr>
                        <td>#${escapeHtml(booking.id)}</td>
                        <td>${escapeHtml(booking.service_name || 'Service')}</td>
                        <td>${escapeHtml(formatDateTime(booking.booking_date, booking.booking_time))}</td>
                        <td>${statusBadge(booking.status)}</td>
                        <td>${escapeHtml(formatCurrency(booking.amount))}</td>
                        <td>${escapeHtml(formatCurrency(booking.booking_fee))}</td>
                        <td>${escapeHtml(formatCurrency(booking.discount))}</td>
                        <td>${escapeHtml(formatCurrency(booking.tip))}</td>
                    </tr>
                `).join('')
                : '<tr><td colspan="8" class="text-center text-muted py-4">No bookings found.</td></tr>';
            document.getElementById('workerPayoutBookings').innerHTML = bookingsMarkup;

            workerPayoutModal.show();
        }
    </script>
</body>
</html>

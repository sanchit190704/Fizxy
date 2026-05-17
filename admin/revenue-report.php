<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

function valid_date_or_default($value, $default) {
    $value = trim((string)$value);
    $dt = DateTime::createFromFormat('Y-m-d', $value);
    return ($dt && $dt->format('Y-m-d') === $value) ? $value : $default;
}

$default_from = date('Y-m-01');
$default_to = date('Y-m-d');
$date_from = valid_date_or_default($_GET['date_from'] ?? '', $default_from);
$date_to = valid_date_or_default($_GET['date_to'] ?? '', $default_to);
if ($date_from > $date_to) {
    $tmp = $date_from;
    $date_from = $date_to;
    $date_to = $tmp;
}

$from_esc = sanitize($date_from);
$to_esc = sanitize($date_to);

$summary = mysqli_fetch_assoc(mysqli_query(
    $conn,
    "SELECT
        COUNT(*) AS completed_bookings,
        COALESCE(SUM(total_price), 0) AS gross_revenue,
        COALESCE(SUM(booking_fee), 0) AS booking_fee_total,
        COALESCE(SUM(discount_amount), 0) AS discount_total,
        COALESCE(AVG(total_price), 0) AS avg_order_value
     FROM bookings
     WHERE status = 'completed'
       AND booking_date BETWEEN '$from_esc' AND '$to_esc'"
)) ?: [
    'completed_bookings' => 0,
    'gross_revenue' => 0,
    'booking_fee_total' => 0,
    'discount_total' => 0,
    'avg_order_value' => 0
];

$trend_result = mysqli_query(
    $conn,
    "SELECT booking_date, COALESCE(SUM(total_price), 0) AS revenue
     FROM bookings
     WHERE status = 'completed'
       AND booking_date BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY booking_date
     ORDER BY booking_date ASC"
);

$trend_labels = [];
$trend_values = [];
while ($row = mysqli_fetch_assoc($trend_result)) {
    $trend_labels[] = date('M d', strtotime($row['booking_date']));
    $trend_values[] = (float)$row['revenue'];
}

$top_services = mysqli_query(
    $conn,
    "SELECT s.name AS service_name,
            COUNT(*) AS total_jobs,
            COALESCE(SUM(b.total_price), 0) AS total_revenue
     FROM bookings b
     INNER JOIN services s ON s.id = b.service_id
     WHERE b.status = 'completed'
       AND b.booking_date BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY b.service_id, s.name
     ORDER BY total_revenue DESC
     LIMIT 8"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Revenue Report - TaskRabbit Admin</title>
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
                <div class="d-flex justify-content-between flex-wrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2 mb-0">Revenue Report</h1>
                    <small class="text-muted">Completed bookings from <?php echo htmlspecialchars($date_from); ?> to <?php echo htmlspecialchars($date_to); ?></small>
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-4">
                                <label class="form-label">From Date</label>
                                <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">To Date</label>
                                <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                            </div>
                            <div class="col-md-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-filter me-1"></i> Apply</button>
                                <a href="revenue-report.php" class="btn btn-outline-secondary w-100">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-warning h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-warning mb-1">Gross Revenue</div>
                                <div class="h5 mb-0"><?php echo format_price($summary['gross_revenue']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-success h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-success mb-1">Completed Jobs</div>
                                <div class="h5 mb-0"><?php echo (int)$summary['completed_bookings']; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-info h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-info mb-1">Avg Order Value</div>
                                <div class="h5 mb-0"><?php echo format_price($summary['avg_order_value']); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-primary h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-primary mb-1">Booking Fees</div>
                                <div class="h5 mb-0"><?php echo format_price($summary['booking_fee_total']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-8 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <strong>Revenue Trend</strong>
                            </div>
                            <div class="card-body">
                                <canvas id="revenueTrendChart" height="110"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <strong>Discount Snapshot</strong>
                            </div>
                            <div class="card-body">
                                <p class="mb-2 text-muted">Total Discounts Given</p>
                                <h4><?php echo format_price($summary['discount_total']); ?></h4>
                                <hr>
                                <p class="mb-2 text-muted">Range</p>
                                <div><?php echo htmlspecialchars($date_from); ?> to <?php echo htmlspecialchars($date_to); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <strong>Top Services by Revenue</strong>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Total Jobs</th>
                                        <th>Total Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (mysqli_num_rows($top_services) > 0): ?>
                                        <?php while ($service = mysqli_fetch_assoc($top_services)): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($service['service_name']); ?></td>
                                                <td><?php echo (int)$service['total_jobs']; ?></td>
                                                <td><?php echo format_price($service['total_revenue']); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="3" class="text-center text-muted py-4">No completed bookings in this date range.</td>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const revenueLabels = <?php echo json_encode($trend_labels); ?>;
        const revenueData = <?php echo json_encode($trend_values); ?>;
        const revenueCanvas = document.getElementById('revenueTrendChart');
        if (revenueCanvas) {
            new Chart(revenueCanvas, {
                type: 'line',
                data: {
                    labels: revenueLabels,
                    datasets: [{
                        label: 'Revenue',
                        data: revenueData,
                        borderColor: '#1d4ed8',
                        backgroundColor: 'rgba(29, 78, 216, 0.14)',
                        tension: 0.3,
                        fill: true
                    }]
                },
                options: {
                    plugins: { legend: { display: false } },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>

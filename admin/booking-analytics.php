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
        COUNT(*) AS total_bookings,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_bookings,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_bookings,
        SUM(CASE WHEN status IN ('assigned', 'scheduled', 'arrived', 'in_progress') THEN 1 ELSE 0 END) AS active_bookings,
        COALESCE(AVG(total_price), 0) AS avg_booking_value
     FROM bookings
     WHERE booking_date BETWEEN '$from_esc' AND '$to_esc'"
)) ?: [
    'total_bookings' => 0,
    'completed_bookings' => 0,
    'cancelled_bookings' => 0,
    'active_bookings' => 0,
    'avg_booking_value' => 0
];

$total_bookings = (int)$summary['total_bookings'];
$completed = (int)$summary['completed_bookings'];
$cancelled = (int)$summary['cancelled_bookings'];
$completion_rate = $total_bookings > 0 ? round(($completed / $total_bookings) * 100, 1) : 0;
$cancellation_rate = $total_bookings > 0 ? round(($cancelled / $total_bookings) * 100, 1) : 0;

$status_result = mysqli_query(
    $conn,
    "SELECT status, COUNT(*) AS count_total
     FROM bookings
     WHERE booking_date BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY status
     ORDER BY count_total DESC"
);
$status_labels = [];
$status_values = [];
while ($row = mysqli_fetch_assoc($status_result)) {
    $status_labels[] = ucwords(str_replace('_', ' ', $row['status']));
    $status_values[] = (int)$row['count_total'];
}

$trend_result = mysqli_query(
    $conn,
    "SELECT booking_date, COUNT(*) AS total
     FROM bookings
     WHERE booking_date BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY booking_date
     ORDER BY booking_date ASC"
);
$trend_labels = [];
$trend_values = [];
while ($row = mysqli_fetch_assoc($trend_result)) {
    $trend_labels[] = date('M d', strtotime($row['booking_date']));
    $trend_values[] = (int)$row['total'];
}

$city_result = mysqli_query(
    $conn,
    "SELECT COALESCE(NULLIF(TRIM(city), ''), 'Unknown') AS city_name, COUNT(*) AS total
     FROM bookings
     WHERE booking_date BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY city_name
     ORDER BY total DESC
     LIMIT 8"
);

$hour_result = mysqli_query(
    $conn,
    "SELECT HOUR(booking_time) AS booking_hour, COUNT(*) AS total
     FROM bookings
     WHERE booking_date BETWEEN '$from_esc' AND '$to_esc'
     GROUP BY booking_hour
     ORDER BY total DESC
     LIMIT 8"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Analytics - TaskRabbit Admin</title>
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
                    <h1 class="h2 mb-0">Booking Analytics</h1>
                    <small class="text-muted">Analysis from <?php echo htmlspecialchars($date_from); ?> to <?php echo htmlspecialchars($date_to); ?></small>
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
                                <a href="booking-analytics.php" class="btn btn-outline-secondary w-100">Reset</a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-primary h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-primary mb-1">Total Bookings</div>
                                <div class="h5 mb-0"><?php echo $total_bookings; ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-success h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-success mb-1">Completion Rate</div>
                                <div class="h5 mb-0"><?php echo $completion_rate; ?>%</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-warning h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-warning mb-1">Cancellation Rate</div>
                                <div class="h5 mb-0"><?php echo $cancellation_rate; ?>%</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-3">
                        <div class="card border-left-info h-100">
                            <div class="card-body">
                                <div class="text-xs text-uppercase text-info mb-1">Avg Booking Value</div>
                                <div class="h5 mb-0"><?php echo format_price($summary['avg_booking_value']); ?></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-8 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <strong>Daily Booking Trend</strong>
                            </div>
                            <div class="card-body">
                                <canvas id="bookingTrendChart" height="110"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <strong>Status Distribution</strong>
                            </div>
                            <div class="card-body">
                                <canvas id="statusChart" height="220"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-lg-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <strong>Top Booking Cities</strong>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>City</th>
                                                <th>Bookings</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (mysqli_num_rows($city_result) > 0): ?>
                                                <?php while ($city = mysqli_fetch_assoc($city_result)): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($city['city_name']); ?></td>
                                                        <td><?php echo (int)$city['total']; ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted py-4">No city data found in selected dates.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-6 mb-3">
                        <div class="card h-100">
                            <div class="card-header">
                                <strong>Peak Booking Hours</strong>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Hour</th>
                                                <th>Bookings</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php if (mysqli_num_rows($hour_result) > 0): ?>
                                                <?php while ($hour = mysqli_fetch_assoc($hour_result)): ?>
                                                    <?php $label = str_pad((string)$hour['booking_hour'], 2, '0', STR_PAD_LEFT) . ':00'; ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($label); ?></td>
                                                        <td><?php echo (int)$hour['total']; ?></td>
                                                    </tr>
                                                <?php endwhile; ?>
                                            <?php else: ?>
                                                <tr>
                                                    <td colspan="2" class="text-center text-muted py-4">No booking hour data found in selected dates.</td>
                                                </tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        const statusLabels = <?php echo json_encode($status_labels); ?>;
        const statusValues = <?php echo json_encode($status_values); ?>;
        const trendLabels = <?php echo json_encode($trend_labels); ?>;
        const trendValues = <?php echo json_encode($trend_values); ?>;

        const trendCanvas = document.getElementById('bookingTrendChart');
        if (trendCanvas) {
            new Chart(trendCanvas, {
                type: 'bar',
                data: {
                    labels: trendLabels,
                    datasets: [{
                        label: 'Bookings',
                        data: trendValues,
                        backgroundColor: 'rgba(15, 118, 110, 0.75)',
                        borderColor: '#0f766e',
                        borderWidth: 1
                    }]
                },
                options: {
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        const statusCanvas = document.getElementById('statusChart');
        if (statusCanvas) {
            new Chart(statusCanvas, {
                type: 'doughnut',
                data: {
                    labels: statusLabels,
                    datasets: [{
                        data: statusValues,
                        backgroundColor: [
                            '#1d4ed8', '#0f766e', '#ea580c', '#dc2626',
                            '#0891b2', '#7c3aed', '#475569', '#16a34a'
                        ]
                    }]
                },
                options: {
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    </script>
</body>
</html>

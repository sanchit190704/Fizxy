<?php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

if (!isset($_SESSION['booking_cart']) || !is_array($_SESSION['booking_cart'])) {
    $_SESSION['booking_cart'] = [];
}

if (isset($_SESSION['booking_data']['service_id'])) {
    $_SESSION['booking_cart'][] = (int)$_SESSION['booking_data']['service_id'];
}

if (isset($_GET['add_service_id'])) {
    $add_service_id = (int)($_GET['add_service_id'] ?? 0);
    if ($add_service_id > 0) {
        $_SESSION['booking_cart'][] = $add_service_id;
    }
    redirect('booking/checkout.php');
}

if (isset($_GET['remove_service_id'])) {
    $remove_service_id = (int)($_GET['remove_service_id'] ?? 0);
    if ($remove_service_id > 0) {
        $_SESSION['booking_cart'] = array_values(array_filter(
            array_map('intval', $_SESSION['booking_cart']),
            function ($id) use ($remove_service_id) {
                return $id > 0 && $id !== $remove_service_id;
            }
        ));
    }
    if (empty($_SESSION['booking_cart'])) {
        unset($_SESSION['booking_data']);
        redirect('pages/services.php');
    }
    $_SESSION['booking_data'] = ['service_id' => (int)$_SESSION['booking_cart'][0]];
    redirect('booking/checkout.php');
}

ensure_booking_coupon_columns();
ensure_booking_tip_columns();
ensure_offers_and_coupons_tables();
ensure_notifications_table();

$booking_cart_service_ids = array_values(array_unique(array_filter(
    array_map('intval', $_SESSION['booking_cart']),
    function ($id) {
        return $id > 0;
    }
)));

if (empty($booking_cart_service_ids)) {
    redirect('pages/services.php');
}

$booking_data = $_SESSION['booking_data'] ?? ['service_id' => $booking_cart_service_ids[0]];
$booking_data['service_id'] = (int)$booking_cart_service_ids[0];
$_SESSION['booking_data'] = $booking_data;
$booking_data_latitude = isset($booking_data['latitude']) ? $booking_data['latitude'] : '';
$booking_data_longitude = isset($booking_data['longitude']) ? $booking_data['longitude'] : '';

$google_maps_enabled = defined('GOOGLE_MAPS_API_KEY')
    && GOOGLE_MAPS_API_KEY !== ''
    && GOOGLE_MAPS_API_KEY !== 'YOUR_GOOGLE_MAPS_API_KEY_HERE';
$user_id = $_SESSION['user_id'];
$user = get_user_data($user_id);
$has_saved_addresses_table = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'user_addresses'")) > 0;
$saved_addresses = [];

if ($has_saved_addresses_table) {
    $saved_addresses_result = mysqli_query(
        $conn,
        "SELECT id, label, address, city, latitude, longitude
         FROM user_addresses
         WHERE user_id = $user_id
         ORDER BY is_default DESC, id DESC"
    );

    while ($saved_address = mysqli_fetch_assoc($saved_addresses_result)) {
        $saved_addresses[] = $saved_address;
    }
}

$has_profile_address = trim((string)($user['address'] ?? '')) !== '' && trim((string)($user['city'] ?? '')) !== '';
$has_any_saved_address = $has_profile_address || !empty($saved_addresses);

// Fetch selected services
$service_ids_sql = implode(',', $booking_cart_service_ids);
$service_query = "SELECT s.*, c.name as category_name FROM services s
                  JOIN categories c ON s.category_id = c.id
                  WHERE s.status = 'active' AND s.id IN ($service_ids_sql)";
$service_result = mysqli_query($conn, $service_query);
$services_by_id = [];
while ($service_row = mysqli_fetch_assoc($service_result)) {
    $services_by_id[(int)$service_row['id']] = $service_row;
}

$selected_services = [];
foreach ($booking_cart_service_ids as $sid) {
    if (isset($services_by_id[$sid])) {
        $selected_services[] = $services_by_id[$sid];
    }
}

if (empty($selected_services)) {
    unset($_SESSION['booking_cart'], $_SESSION['booking_data']);
    redirect('pages/services.php');
}

$_SESSION['booking_cart'] = array_values(array_map(function ($svc) {
    return (int)$svc['id'];
}, $selected_services));
$booking_data['service_id'] = (int)$selected_services[0]['id'];
$_SESSION['booking_data'] = $booking_data;

$service = $selected_services[0];
$selected_service_count = count($selected_services);

// Worker will be fetched in POST handling if specific worker selected
$worker = null;
$auto_assign_enabled = get_setting('auto_assign_recommended_worker', '1') === '1';
$booking_fee_percent = (float)get_setting('booking_fee_percent', '10');
if ($booking_fee_percent < 0) {
    $booking_fee_percent = 0;
} elseif ($booking_fee_percent > 100) {
    $booking_fee_percent = 100;
}
$summary_service_fee = 0.0;
foreach ($selected_services as $selected_service) {
    $summary_service_fee += (float)$selected_service['price'];
}
$summary_booking_fee = $summary_service_fee * ($booking_fee_percent / 100);
$summary_discount = 0.0;
$summary_tip = 0.0;
$summary_total = $summary_service_fee + $summary_booking_fee;
$entered_coupon_code = '';
$entered_tip_amount = 0.0;

// Fetch available workers for selection modal
$available_workers = [];
$available_workers_result = mysqli_query(
    $conn,
    "SELECT w.*,
            (SELECT COUNT(*) FROM bookings b WHERE b.worker_id = w.id AND b.status = 'completed') AS jobs_done
     FROM workers w
     WHERE w.status = 'approved' AND w.availability = 'available'
       AND NOT EXISTS (
           SELECT 1 FROM bookings b2
           WHERE b2.worker_id = w.id
             AND b2.status IN ('assigned', 'scheduled', 'confirmed', 'arrived', 'in_progress')
       )
     ORDER BY w.rating DESC, w.experience_years DESC, w.id ASC"
);

while ($available_worker = mysqli_fetch_assoc($available_workers_result)) {
    if (worker_can_do_all_selected_services($available_worker['skills'] ?? '', $selected_services)) {
        $available_workers[] = $available_worker;
    }
}

if (count($available_workers) > 5) {
    $available_workers = array_slice($available_workers, 0, 5);
}

// Handle booking confirmation
$message = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') == 'POST' && isset($_POST['confirm_booking'])) {
    $job_type = sanitize($_POST['job_type'] ?? 'scheduled');
    if (!in_array($job_type, ['instant', 'scheduled'], true)) {
        $job_type = 'scheduled';
    }

    if ($job_type === 'instant') {
        $scheduled_date = date('Y-m-d');
        $scheduled_time = date('H:i:s');
    } else {
        $scheduled_date = sanitize($_POST['scheduled_date'] ?? '');
        $scheduled_time = sanitize($_POST['scheduled_time'] ?? '');
    }

    $address_mode = sanitize($_POST['address_mode'] ?? ($has_any_saved_address ? 'saved' : 'manual'));
    if (!in_array($address_mode, ['saved', 'manual'], true)) {
        $address_mode = $has_any_saved_address ? 'saved' : 'manual';
    }

    $selected_saved_address_id = isset($_POST['saved_address_id']) ? (int)$_POST['saved_address_id'] : 0;
    $address = '';
    $city = '';
    $latitude = null;
    $longitude = null;

    if ($address_mode === 'saved' && $has_any_saved_address) {
        if ($selected_saved_address_id > 0 && $has_saved_addresses_table) {
            $saved_address_result = mysqli_query(
                $conn,
                "SELECT address, city, latitude, longitude
                 FROM user_addresses
                 WHERE id = $selected_saved_address_id AND user_id = $user_id
                 LIMIT 1"
            );
            $saved_address_row = $saved_address_result ? mysqli_fetch_assoc($saved_address_result) : null;
            if ($saved_address_row) {
                $address = sanitize($saved_address_row['address'] ?? '');
                $city = sanitize($saved_address_row['city'] ?? '');
                $latitude = isset($saved_address_row['latitude']) && $saved_address_row['latitude'] !== null ? (float)$saved_address_row['latitude'] : null;
                $longitude = isset($saved_address_row['longitude']) && $saved_address_row['longitude'] !== null ? (float)$saved_address_row['longitude'] : null;
            }
        } else {
            $address = sanitize($user['address'] ?? '');
            $city = sanitize($user['city'] ?? '');
            $latitude = isset($user['latitude']) && $user['latitude'] !== null ? (float)$user['latitude'] : null;
            $longitude = isset($user['longitude']) && $user['longitude'] !== null ? (float)$user['longitude'] : null;
        }
    } else {
        $address = sanitize($_POST['address'] ?? '');
        $city = sanitize($_POST['city'] ?? '');
        $latitude = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? floatval($_POST['latitude']) : null;
        $longitude = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? floatval($_POST['longitude']) : null;
    }

    $phone = sanitize($_POST['phone'] ?? '');
    $notes = sanitize($_POST['notes']);
    $payment_method = sanitize($_POST['payment_method']);
    $entered_coupon_code = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $entered_tip_amount = isset($_POST['tip_amount']) ? (float)$_POST['tip_amount'] : 0.0;
    if ($entered_tip_amount < 0) {
        $entered_tip_amount = 0.0;
    }
    $summary_tip = (float)round($entered_tip_amount, 0);
    $worker_type = sanitize($_POST['worker_type']);
    $worker_id = isset($_POST['worker_id']) ? intval($_POST['worker_id']) : null;

    if ($phone === '' || $address === '' || $city === '') {
        $message = '<div class="alert alert-danger">Please provide complete contact and address details.</div>';
    } elseif ($address_mode === 'manual' && ($latitude === null || $longitude === null)) {
        $message = '<div class="alert alert-danger">Please set location on map when adding a new address.</div>';
    } elseif ($job_type === 'scheduled' && ($scheduled_date === '' || $scheduled_time === '')) {
        $message = '<div class="alert alert-danger">Please choose date and time for scheduled job.</div>';
    }
    // Resolve worker assignment
    $worker = null;
    if ($worker_type === 'specific') {
        if ($worker_id) {
            $worker_query = "SELECT * FROM workers
                             WHERE id = $worker_id
                               AND status = 'approved'
                               AND availability = 'available'
                               AND NOT EXISTS (
                                   SELECT 1 FROM bookings b2
                                   WHERE b2.worker_id = workers.id
                                     AND b2.status IN ('assigned', 'scheduled', 'confirmed', 'arrived', 'in_progress')
                               )
                             LIMIT 1";
            $worker_result = mysqli_query($conn, $worker_query);
            $worker = mysqli_fetch_assoc($worker_result);
            if ($worker && !worker_can_do_all_selected_services($worker['skills'] ?? '', $selected_services)) {
                $worker = null;
            }
        }
    } elseif ($auto_assign_enabled) {
        // Recommended worker: auto assign the best available worker who matches all selected services.
        $recommended_worker_query = "
            SELECT w.*,
                   (SELECT COUNT(*) FROM bookings b1 WHERE b1.worker_id = w.id AND b1.status IN ('assigned', 'scheduled', 'arrived', 'in_progress')) AS active_jobs
            FROM workers w
            WHERE w.status = 'approved'
              AND w.availability = 'available'
              AND NOT EXISTS (
                  SELECT 1 FROM bookings b2
                  WHERE b2.worker_id = w.id
                    AND b2.status IN ('assigned', 'scheduled', 'confirmed', 'arrived', 'in_progress')
              )
            ORDER BY
                w.rating DESC,
                w.experience_years DESC,
                active_jobs ASC,
                w.id ASC";

        $recommended_worker_result = mysqli_query($conn, $recommended_worker_query);
        while ($recommended_worker = $recommended_worker_result ? mysqli_fetch_assoc($recommended_worker_result) : null) {
            if (worker_can_do_all_selected_services($recommended_worker['skills'] ?? '', $selected_services)) {
                $worker = $recommended_worker;
                break;
            }
        }
    }

    if ($message !== '') {
        // Validation message already set.
    } elseif ($worker_type === 'specific' && !$worker) {
        $message = '<div class="alert alert-danger">Selected worker is not available for the chosen service. Please choose a matching worker.</div>';
    } elseif ($worker_type === 'recommended' && $auto_assign_enabled && !$worker) {
        $message = '<div class="alert alert-danger">No available worker could be auto-assigned right now. Please choose a specific worker or try again shortly.</div>';
    } else {

        // Calculate fees for all selected services
        $subtotal = $summary_service_fee + $summary_booking_fee;
        $discount_amount = 0.0;
        $applied_coupon_code = '';

        if ($entered_coupon_code !== '') {
            $coupon_validation = validate_coupon_for_user($entered_coupon_code, $user_id, $subtotal);
            if (!$coupon_validation['valid']) {
                $message = '<div class="alert alert-danger">' . htmlspecialchars($coupon_validation['message']) . '</div>';
            } else {
                $discount_amount = (float)$coupon_validation['discount'];
                $applied_coupon_code = $coupon_validation['coupon']['code'];
            }
        }

        if ($message !== '') {
            $summary_discount = $discount_amount;
            $summary_total = max(0, $subtotal - $summary_discount + $summary_tip);
        }

        if ($message === '') {
            if ($address_mode === 'manual' && $has_saved_addresses_table) {
                $new_address_label = sanitize($_POST['new_address_label'] ?? '');
                if ($new_address_label === '') {
                    $new_address_label = 'Saved Address';
                }
                $address_safe = sanitize($address);
                $city_safe = sanitize($city);
                $existing_address = mysqli_fetch_assoc(
                    mysqli_query(
                        $conn,
                        "SELECT id FROM user_addresses
                         WHERE user_id = $user_id
                           AND address = '$address_safe'
                           AND city = '$city_safe'
                         LIMIT 1"
                    )
                );
                if (!$existing_address) {
                    mysqli_query(
                        $conn,
                        "INSERT INTO user_addresses (user_id, label, address, city, latitude, longitude)
                         VALUES ($user_id, '$new_address_label', '$address_safe', '$city_safe', " . ($latitude !== null ? (string)$latitude : "NULL") . ", " . ($longitude !== null ? (string)$longitude : "NULL") . ")"
                    );
                }
            }

            $summary_discount = $discount_amount;
            $summary_total = max(0, $subtotal - $discount_amount + $summary_tip);

            $assigned_worker_id_sql = $worker ? (string)$worker['id'] : 'NULL';
            $booking_status = $worker ? 'assigned' : 'pending';
            $assigned_at_sql = $worker ? 'NOW()' : 'NULL';
            $coupon_sql = $applied_coupon_code !== '' ? "'" . sanitize($applied_coupon_code) . "'" : "NULL";
            $created_booking_ids = [];
            $remaining_discount = $discount_amount;
            $remaining_tip = $summary_tip;
            $remaining_subtotal = $subtotal;

            mysqli_begin_transaction($conn);
            $insert_failed = false;

            foreach ($selected_services as $index => $selected_service) {
                $service_fee = (float)$selected_service['price'];
                $booking_fee = $service_fee * ($booking_fee_percent / 100);
                $line_subtotal = $service_fee + $booking_fee;
                $is_last_service = ($index === count($selected_services) - 1);

                if ($is_last_service) {
                    $line_discount = max(0, round($remaining_discount, 2));
                } elseif ($remaining_subtotal > 0) {
                    $line_discount = round(($discount_amount * $line_subtotal) / $subtotal, 2);
                    if ($line_discount > $remaining_discount) {
                        $line_discount = $remaining_discount;
                    }
                } else {
                    $line_discount = 0.0;
                }

                if ($is_last_service) {
                    $line_tip = max(0, round($remaining_tip, 2));
                } elseif ($subtotal > 0) {
                    $line_tip = round(($summary_tip * $line_subtotal) / $subtotal, 2);
                    if ($line_tip > $remaining_tip) {
                        $line_tip = $remaining_tip;
                    }
                } else {
                    $line_tip = 0.0;
                }

                $remaining_discount -= $line_discount;
                $remaining_tip -= $line_tip;
                $remaining_subtotal -= $line_subtotal;
                $line_total_price = max(0, $line_subtotal - $line_discount + $line_tip);
                $payment_ref = 'TXN_' . time() . '_' . $user_id . '_' . (int)$selected_service['id'] . '_' . ($index + 1);

                $query = "INSERT INTO bookings (user_id, service_id, worker_id, booking_date, scheduled_date, scheduled_time,
                                                address, city, latitude, longitude, phone, total_price, booking_fee, discount_amount, tip_amount, estimated_cost,
                                                status, booked_at, assigned_at, last_status_updated_at, payment_status, payment_ref, coupon_code, notes)
                          VALUES ($user_id, " . (int)$selected_service['id'] . ", $assigned_worker_id_sql, CURDATE(), '$scheduled_date', '$scheduled_time',
                          '$address', '$city', " . ($latitude !== null ? "'$latitude'" : "NULL") . ", " . ($longitude !== null ? "'$longitude'" : "NULL") . ",
                          '$phone', $line_total_price, $booking_fee, $line_discount, $line_tip, $service_fee,
                          '$booking_status', NOW(), $assigned_at_sql, NOW(), 'paid', '$payment_ref', $coupon_sql, '$notes')";

                if (!mysqli_query($conn, $query)) {
                    $insert_failed = true;
                    break;
                }
                $created_booking_ids[] = (int)mysqli_insert_id($conn);
            }

            if (!$insert_failed && $applied_coupon_code !== '' && !empty($created_booking_ids)) {
                $coupon_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT id FROM coupons WHERE code = '" . sanitize($applied_coupon_code) . "' LIMIT 1"));
                if ($coupon_row) {
                    $coupon_id = (int)$coupon_row['id'];
                    mysqli_query($conn, "UPDATE coupons SET used_count = used_count + 1 WHERE id = $coupon_id");
                    mysqli_query($conn, "INSERT INTO coupon_usages (coupon_id, user_id, booking_id) VALUES ($coupon_id, $user_id, " . (int)$created_booking_ids[0] . ")");
                }
            }

            if ($insert_failed || empty($created_booking_ids)) {
                mysqli_rollback($conn);
                $message = '<div class="alert alert-danger">Booking failed. Please try again.</div>';
            } else {
                mysqli_commit($conn);

                if (count($created_booking_ids) === 1) {
                    notify_user($user_id, 'Booking Confirmed', 'Your booking #' . $created_booking_ids[0] . ' has been placed successfully.', 'booking');
                } else {
                    notify_user($user_id, 'Bookings Confirmed', count($created_booking_ids) . ' services were booked successfully.', 'booking');
                }

                if ($worker) {
                    sync_worker_availability_by_bookings((int)$worker['id']);
                    if (count($created_booking_ids) === 1) {
                        notify_worker($worker['id'], 'New Job Assigned', 'Booking #' . $created_booking_ids[0] . ' has been assigned to you.', 'job', true);
                    } else {
                        notify_worker($worker['id'], 'New Jobs Assigned', count($created_booking_ids) . ' bookings have been assigned to you.', 'job', true);
                    }
                }

                unset($_SESSION['booking_data'], $_SESSION['booking_cart']);

                if (count($created_booking_ids) === 1) {
                    redirect('booking/booking-success.php?id=' . (int)$created_booking_ids[0]);
                }
                redirect('user/bookings.php?msg=multi_booked');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <?php if ($google_maps_enabled): ?>
    <script src="https://maps.googleapis.com/maps/api/js?key=<?php echo GOOGLE_MAPS_API_KEY; ?>&libraries=places"></script>
    <?php endif; ?>
</head>
<body class="checkout-creative">
    <?php include '../includes/navbar.php'; ?>

    <section class="py-5 checkout-stage">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <nav aria-label="breadcrumb" class="mb-4">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="../pages/services.php">Services</a></li>
                            <li class="breadcrumb-item"><a href="../pages/service-details.php?id=<?php echo (int)$service['id']; ?>"><?php echo htmlspecialchars((string)$service['name']); ?></a></li>
                            <li class="breadcrumb-item active">Checkout</li>
                        </ol>
                    </nav>

                    <div class="checkout-hero mb-4">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h3 class="mb-1">Complete Your Booking</h3>
                                <p class="mb-0">Fast confirmation, smart worker selection, and secure payment.</p>
                            </div>
                            <span class="checkout-badge"><i class="fas fa-bolt me-1"></i> Ready to Confirm</span>
                        </div>
                    </div>

                    <!-- Progress Indicator -->
                    <div class="progress mb-4 checkout-progress" style="height: 8px;">
                        <div class="progress-bar" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                    </div>
                    <div class="d-flex justify-content-between mb-4 checkout-steps">
                        <small class="text-muted"><i class="fas fa-check-circle me-1"></i> Service Selection</small>
                        <small class="text-muted"><i class="fas fa-check-circle me-1"></i> Worker Selection</small>
                        <small class="text-primary fw-bold"><i class="fas fa-star me-1"></i> Checkout</small>
                    </div>

                    <?php echo $message; ?>

                    <div class="row">
                        <!-- Booking Details -->
                        <div class="col-lg-8">
                            <div class="card shadow-sm mb-4 checkout-card">
                                <div class="card-header checkout-card-head">
                                    <h5 class="mb-0"><i class="fas fa-calendar-check"></i> Booking Details</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <!-- Hidden location fields -->
                                        <input type="hidden" id="latitude" name="latitude" value="<?php echo htmlspecialchars((string)$booking_data_latitude); ?>">
                                        <input type="hidden" id="longitude" name="longitude" value="<?php echo htmlspecialchars((string)$booking_data_longitude); ?>">

                                        <!-- Service Information -->
                                        <div class="mb-4">
                                            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                                <h6 class="text-muted mb-0">Selected Services (<?php echo $selected_service_count; ?>)</h6>
                                                <a href="../pages/services.php" class="btn btn-outline-primary btn-sm">
                                                    <i class="fas fa-plus me-1"></i> Add Service
                                                </a>
                                            </div>
                                            <div class="service-list-wrap">
                                                <?php foreach ($selected_services as $selected_service): ?>
                                                <div class="service-list-item d-flex justify-content-between align-items-start gap-3">
                                                    <div class="d-flex align-items-center">
                                                        <div class="service-icon me-3">
                                                            <i class="fas fa-tools"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1"><?php echo htmlspecialchars((string)$selected_service['name']); ?></h6>
                                                            <div class="small text-muted">
                                                                <span class="badge bg-secondary me-1"><?php echo htmlspecialchars((string)$selected_service['category_name']); ?></span>
                                                                <span><i class="fas fa-clock me-1"></i><?php echo htmlspecialchars((string)$selected_service['duration']); ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="text-end">
                                                        <strong class="d-block"><?php echo format_price((float)$selected_service['price']); ?></strong>
                                                        <?php if ($selected_service_count > 1): ?>
                                                        <a class="small text-danger" href="checkout.php?remove_service_id=<?php echo (int)$selected_service['id']; ?>">Remove</a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <!-- Worker Selection -->
                                        <div class="mb-4">
                                            <h6 class="text-muted mb-3">Choose Your Worker</h6>

                                            <input type="hidden" name="worker_type" id="worker_type_input" value="recommended">
                                            <input type="hidden" name="worker_id" id="worker_id_input" value="">

                                            <!-- Recommended Worker Option -->
                                            <div class="worker-option mb-3">
                                                <button type="button" class="worker-card recommended w-100 text-start" id="recommended_worker">
                                                    <div class="d-flex align-items-center">
                                                        <div class="worker-avatar me-3">
                                                            <i class="fas fa-star"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">Recommended Worker</h6>
                                                            <?php if ($auto_assign_enabled): ?>
                                                                <small class="text-muted">Auto-assign best worker by availability, rating and experience</small>
                                                            <?php else: ?>
                                                                <small class="text-muted">Keep unassigned now. Admin will manually assign a worker.</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </button>
                                            </div>

                                            <!-- Specific Worker Selection -->
                                            <div class="worker-option">
                                                <button type="button" class="worker-card specific w-100 text-start" id="open_worker_modal" data-bs-toggle="modal" data-bs-target="#workerSelectModal">
                                                    <div class="d-flex align-items-center">
                                                        <div class="worker-avatar me-3">
                                                            <i class="fas fa-user-tie"></i>
                                                        </div>
                                                        <div>
                                                            <h6 class="mb-1">Choose Specific Worker</h6>
                                                            <small class="text-muted" id="worker_select_text">Select from available workers</small>
                                                        </div>
                                                    </div>
                                                </button>
                                            </div>

                                            <div class="selected-worker-summary mt-3 d-none" id="selected_worker_summary">
                                                <div class="alert alert-success py-2 mb-0">
                                                    <small><i class="fas fa-check-circle"></i> Selected worker: <strong id="selected_worker_name"></strong></small>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Scheduling -->
                                        <div class="mb-4">
                                            <h6 class="text-muted mb-3">Schedule Service</h6>
                                            <div class="job-type-switch mb-3">
                                                <input class="job-type-input" type="radio" name="job_type" id="jobTypeInstant" value="instant">
                                                <label class="job-type-btn" for="jobTypeInstant">
                                                    <i class="fas fa-bolt"></i>
                                                    <span>Instant Job</span>
                                                </label>
                                                <input class="job-type-input" type="radio" name="job_type" id="jobTypeScheduled" value="scheduled" checked>
                                                <label class="job-type-btn" for="jobTypeScheduled">
                                                    <i class="fas fa-clock"></i>
                                                    <span>Schedule Job</span>
                                                </label>
                                            </div>
                                            <div id="scheduledJobFields" class="row">
                                                <div class="col-md-6">
                                                    <label class="form-label">Preferred Date</label>
                                                    <input id="scheduledDateInput" type="date" name="scheduled_date" class="form-control" min="<?php echo date('Y-m-d'); ?>" required>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label">Preferred Time</label>
                                                    <input id="scheduledTimeInput" type="time" name="scheduled_time" class="form-control" required>
                                                </div>
                                            </div>
                                            <small id="instantJobHint" class="text-muted d-none">Instant jobs are booked for current date/time.</small>
                                        </div>

                                        <!-- Contact & Address -->
                                        <div class="mb-4">
                                            <h6 class="text-muted mb-3">Contact & Service Address</h6>
                                            <input type="hidden" id="addressModeInput" name="address_mode" value="<?php echo $has_any_saved_address ? 'saved' : 'manual'; ?>">
                                            <input type="hidden" id="savedAddressIdInput" name="saved_address_id" value="0">
                                            <input type="hidden" id="newAddressLabelInput" name="new_address_label" value="">
                                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                                                <div id="selectedAddressPreview" class="text-muted small">
                                                    <?php if ($has_profile_address): ?>
                                                        Using profile address by default.
                                                    <?php elseif (!empty($saved_addresses)): ?>
                                                        Select a saved address for this job.
                                                    <?php else: ?>
                                                        No saved address found. Please add one.
                                                    <?php endif; ?>
                                                </div>
                                                <div class="d-flex gap-2">
                                                    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addressModal">
                                                        <i class="fas fa-address-book me-1"></i> Address Book
                                                    </button>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label class="form-label">Phone Number</label>
                                                    <input type="tel" name="phone" class="form-control" value="<?php echo $user['phone']; ?>" required>
                                                </div>
                                                <div class="col-md-6 d-none" id="bookingCityField">
                                                    <label class="form-label">City</label>
                                                    <input type="text" id="bookingCity" name="city" class="form-control" value="<?php echo $user['city']; ?>" required>
                                                </div>
                                            </div>
                                            <div class="mt-3 d-none" id="bookingAddressField">
                                                <label class="form-label">Service Address</label>
                                                <textarea id="bookingAddress" name="address" class="form-control" rows="3" required><?php echo $user['address']; ?></textarea>
                                            </div>

                                            <div id="locationStatus" class="mt-2 d-none"></div>

                                            <select id="savedAddressSelect" class="form-select d-none">
                                                <?php if ($has_profile_address): ?>
                                                    <option value="0"
                                                        data-address="<?php echo htmlspecialchars((string)$user['address']); ?>"
                                                        data-city="<?php echo htmlspecialchars((string)$user['city']); ?>"
                                                        data-latitude="<?php echo htmlspecialchars((string)($user['latitude'] ?? '')); ?>"
                                                        data-longitude="<?php echo htmlspecialchars((string)($user['longitude'] ?? '')); ?>"
                                                        data-label="Profile Address"
                                                    >Profile Address</option>
                                                <?php endif; ?>
                                                <?php foreach ($saved_addresses as $saved_address): ?>
                                                    <option
                                                        value="<?php echo (int)$saved_address['id']; ?>"
                                                        data-address="<?php echo htmlspecialchars((string)$saved_address['address']); ?>"
                                                        data-city="<?php echo htmlspecialchars((string)$saved_address['city']); ?>"
                                                        data-latitude="<?php echo htmlspecialchars((string)$saved_address['latitude']); ?>"
                                                        data-longitude="<?php echo htmlspecialchars((string)$saved_address['longitude']); ?>"
                                                        data-label="<?php echo htmlspecialchars((string)$saved_address['label'] !== '' ? (string)$saved_address['label'] : 'Saved Address'); ?>"
                                                    ><?php echo htmlspecialchars((string)$saved_address['label'] !== '' ? (string)$saved_address['label'] : 'Saved Address'); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>

                                        <!-- Additional Notes -->
                                        <div class="mb-4">
                                            <label class="form-label">Additional Notes (Optional)</label>
                                            <textarea name="notes" class="form-control" rows="2" placeholder="Any special requirements or instructions?"></textarea>
                                        </div>

                                        <!-- Payment Method -->
                                        <div class="mb-4">
                                            <h6 class="text-muted mb-3">Payment Method</h6>
                                            <div class="payment-options">
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="radio" name="payment_method" id="upi" value="upi" checked>
                                                    <label class="form-check-label" for="upi">
                                                        <i class="fas fa-mobile-alt text-primary"></i> UPI Payment
                                                    </label>
                                                </div>
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="radio" name="payment_method" id="card" value="card">
                                                    <label class="form-check-label" for="card">
                                                        <i class="fas fa-credit-card text-success"></i> Credit/Debit Card
                                                    </label>
                                                </div>
                                                <div class="form-check">
                                                    <input class="form-check-input" type="radio" name="payment_method" id="wallet" value="wallet">
                                                    <label class="form-check-label" for="wallet">
                                                        <i class="fas fa-wallet text-warning"></i> Digital Wallet
                                                    </label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <label class="form-label">Coupon Code (Optional)</label>
                                            <input type="text" name="coupon_code" class="form-control text-uppercase" maxlength="50" placeholder="Enter coupon code" value="<?php echo htmlspecialchars($entered_coupon_code); ?>">
                                            <small class="text-muted">Enter a valid coupon shared by admin to get discount.</small>
                                        </div>

                                        <div class="mb-4">
                                            <label class="form-label">Tip for Worker (Optional)</label>
                                            <div class="input-group">
                                                <span class="input-group-text">₹</span>
                                                <input
                                                    type="number"
                                                    name="tip_amount"
                                                    id="tipAmountInput"
                                                    class="form-control"
                                                    min="0"
                                                    step="1"
                                                    inputmode="numeric"
                                                    placeholder="0"
                                                    value="<?php echo htmlspecialchars((string)round($entered_tip_amount, 0)); ?>"
                                                >
                                            </div>
                                            <small class="text-muted"></small>
                                        </div>

                                        <button type="submit" name="confirm_booking" class="btn btn-primary btn-lg w-100 confirm-btn">
                                            <i class="fas fa-check-circle"></i> Confirm & Pay Securely
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Price Summary -->
                        <div class="col-lg-4">
                            <div class="card shadow-sm sticky-top checkout-card checkout-summary-card" style="top: 100px;">
                                <div class="card-header bg-light checkout-summary-head">
                                    <h6 class="mb-0"><i class="fas fa-receipt"></i> Price Summary</h6>
                                </div>
                                <div class="card-body">
                                    <div class="price-breakdown">
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Service Fee (<?php echo $selected_service_count; ?>)</span>
                                            <span id="summaryServiceFee"><?php echo format_price($summary_service_fee); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Booking Fee (<?php echo number_format($booking_fee_percent, 2); ?>%)</span>
                                            <span id="summaryBookingFee"><?php echo format_price($summary_booking_fee); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Tip</span>
                                            <span id="summaryTip"><?php echo format_price($summary_tip); ?></span>
                                        </div>
                                        <div class="d-flex justify-content-between mb-2">
                                            <span>Discount</span>
                                            <span class="text-success" id="summaryDiscount">-<?php echo format_price($summary_discount); ?></span>
                                        </div>
                                        <hr>
                                        <div class="d-flex justify-content-between mb-0">
                                            <strong>Total Amount</strong>
                                            <strong class="text-primary" id="summaryTotalAmount"><?php echo format_price($summary_total); ?></strong>
                                        </div>
                                    </div>

                                <div class="mt-4">
                                    <div class="mb-3 small">
                                        <strong>Included Services:</strong>
                                        <ul class="ps-3 mb-0 mt-1">
                                            <?php foreach ($selected_services as $selected_service): ?>
                                            <li><?php echo htmlspecialchars((string)$selected_service['name']); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                    <div class="alert alert-success">
                                        <small>
                                            <i class="fas fa-shield-alt"></i>
                                                <strong>100% Secure Payment</strong><br>
                                                Your payment is protected by bank-level security.
                                            </small>
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <div class="alert alert-info">
                                            <small>
                                                <i class="fas fa-info-circle"></i>
                                                <strong>No Hidden Charges</strong><br>
                                                Final price includes all fees and taxes.
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php include '../includes/footer.php'; ?>

    <!-- Worker Selection Modal -->
    <div class="modal fade" id="workerSelectModal" tabindex="-1" aria-labelledby="workerSelectModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="workerSelectModalLabel">Select Worker</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if (!empty($available_workers)): ?>
                        <div class="worker-modal-list">
                            <?php foreach ($available_workers as $available_worker): ?>
                                <div class="worker-modal-card mb-3"
                                     data-worker-id="<?php echo (int)$available_worker['id']; ?>"
                                     data-worker-name="<?php echo htmlspecialchars($available_worker['full_name']); ?>"
                                     data-worker-rating="<?php echo number_format($available_worker['rating'] ?: 0, 1); ?>"
                                     data-worker-jobs="<?php echo (int)$available_worker['jobs_done']; ?>"
                                     data-worker-cost="<?php echo format_price($summary_service_fee); ?>">
                                    <div class="d-flex align-items-center">
                                        <div class="worker-avatar me-3">
                                            <?php if ($available_worker['profile_photo']): ?>
                                                <img src="uploads/worker_photos/<?php echo htmlspecialchars($available_worker['profile_photo']); ?>" alt="Worker">
                                            <?php else: ?>
                                                <div class="avatar-placeholder">
                                                    <?php echo strtoupper(substr($available_worker['full_name'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($available_worker['full_name']); ?></h6>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-briefcase"></i> Jobs done: <?php echo (int)$available_worker['jobs_done']; ?>
                                            </small>
                                            <small class="text-muted d-block">
                                                <i class="fas fa-rupee-sign"></i> Services total: <?php echo format_price($summary_service_fee); ?>
                                            </small>
                                            <small class="text-warning d-block">
                                                <i class="fas fa-star"></i> Rating: <?php echo number_format($available_worker['rating'] ?: 0, 1); ?>
                                            </small>
                                        </div>
                                        <div>
                                            <button type="button" class="btn btn-outline-primary btn-sm select-worker-btn">Select</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">No workers available at the moment.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Address Modal -->
    <div class="modal fade" id="addressModal" tabindex="-1" aria-labelledby="addressModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="addressModalLabel"><i class="fas fa-map-pin me-2"></i>Select Job Address</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($has_any_saved_address): ?>
                    <div class="mb-4">
                        <h6 class="mb-2">Saved Addresses</h6>
                        <div class="list-group" id="savedAddressList">
                            <?php if ($has_profile_address): ?>
                            <button
                                type="button"
                                class="list-group-item list-group-item-action saved-address-item"
                                data-id="0"
                                data-label="Profile Address"
                                data-address="<?php echo htmlspecialchars((string)$user['address']); ?>"
                                data-city="<?php echo htmlspecialchars((string)$user['city']); ?>"
                                data-latitude="<?php echo htmlspecialchars((string)($user['latitude'] ?? '')); ?>"
                                data-longitude="<?php echo htmlspecialchars((string)($user['longitude'] ?? '')); ?>"
                            >
                                <strong>Profile Address</strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars((string)$user['address']); ?>, <?php echo htmlspecialchars((string)$user['city']); ?></small>
                            </button>
                            <?php endif; ?>
                            <?php foreach ($saved_addresses as $saved_address): ?>
                            <button
                                type="button"
                                class="list-group-item list-group-item-action saved-address-item"
                                data-id="<?php echo (int)$saved_address['id']; ?>"
                                data-label="<?php echo htmlspecialchars((string)$saved_address['label'] !== '' ? (string)$saved_address['label'] : 'Saved Address'); ?>"
                                data-address="<?php echo htmlspecialchars((string)$saved_address['address']); ?>"
                                data-city="<?php echo htmlspecialchars((string)$saved_address['city']); ?>"
                                data-latitude="<?php echo htmlspecialchars((string)$saved_address['latitude']); ?>"
                                data-longitude="<?php echo htmlspecialchars((string)$saved_address['longitude']); ?>"
                            >
                                <strong><?php echo htmlspecialchars((string)$saved_address['label'] !== '' ? (string)$saved_address['label'] : 'Saved Address'); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars((string)$saved_address['address']); ?>, <?php echo htmlspecialchars((string)$saved_address['city']); ?></small>
                            </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0">Add New Address For This Job</h6>
                            <button type="button" class="btn btn-primary btn-sm" id="openAddAddressFormBtn">
                                <i class="fas fa-plus me-1"></i> Add Address
                            </button>
                        </div>
                        <div id="newAddressFormWrap" class="d-none">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Label</label>
                                <input type="text" id="modalAddressLabel" class="form-control" placeholder="Home / Office">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">City</label>
                                <input type="text" id="modalAddressCity" class="form-control" placeholder="Enter city">
                            </div>
                            <div class="col-12">
                                <label class="form-label">Address</label>
                                <textarea id="modalAddressText" class="form-control" rows="3" placeholder="Enter full address"></textarea>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="button" id="modalGetLocationBtn" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-location-crosshairs me-1"></i> Use Current Location
                            </button>
                            <button type="button" id="modalOpenMapPickerBtn" class="btn btn-outline-secondary btn-sm ms-2">
                                <i class="fas fa-map me-1"></i> Select On Map
                            </button>
                            <div id="modalLocationStatus" class="small mt-2 text-muted"></div>
                        </div>
                        <div id="modalMapPickerWrap" class="mt-3 d-none">
                            <div id="modalBookingLocationMap" style="height: 260px; border: 1px solid #dee2e6; border-radius: 8px;"></div>
                            <small class="text-muted d-block mt-2">Pick exact location by clicking map or dragging marker.</small>
                        </div>
                        <div class="mt-3 d-flex gap-2 flex-wrap">
                            <button type="button" class="btn btn-primary" id="useModalAddressBtn">
                                <i class="fas fa-check me-1"></i> Use This Address
                            </button>
                            <small class="text-muted align-self-center">Location must be set before using this address.</small>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Worker selection functionality
        document.addEventListener('DOMContentLoaded', function() {
            const recommendedWorker = document.getElementById('recommended_worker');
            const openWorkerModalBtn = document.getElementById('open_worker_modal');
            const workerTypeInput = document.getElementById('worker_type_input');
            const workerIdInput = document.getElementById('worker_id_input');
            const workerSelectText = document.getElementById('worker_select_text');
            const selectedWorkerSummary = document.getElementById('selected_worker_summary');
            const selectedWorkerName = document.getElementById('selected_worker_name');
            const workerModalElement = document.getElementById('workerSelectModal');
            const workerModal = workerModalElement ? new bootstrap.Modal(workerModalElement) : null;
            const bookingForm = document.querySelector('form');
            const locationStatus = document.getElementById('locationStatus');
            const latitudeInput = document.getElementById('latitude');
            const longitudeInput = document.getElementById('longitude');
            const savedAddressSelect = document.getElementById('savedAddressSelect');
            const bookingAddress = document.getElementById('bookingAddress');
            const bookingCity = document.getElementById('bookingCity');
            const addressModeInput = document.getElementById('addressModeInput');
            const savedAddressIdInput = document.getElementById('savedAddressIdInput');
            const newAddressLabelInput = document.getElementById('newAddressLabelInput');
            const selectedAddressPreview = document.getElementById('selectedAddressPreview');
            const bookingAddressField = document.getElementById('bookingAddressField');
            const bookingCityField = document.getElementById('bookingCityField');
            const addressModalElement = document.getElementById('addressModal');
            const addressModal = addressModalElement ? new bootstrap.Modal(addressModalElement) : null;
            const openAddAddressFormBtn = document.getElementById('openAddAddressFormBtn');
            const newAddressFormWrap = document.getElementById('newAddressFormWrap');
            const modalAddressLabel = document.getElementById('modalAddressLabel');
            const modalAddressCity = document.getElementById('modalAddressCity');
            const modalAddressText = document.getElementById('modalAddressText');
            const useModalAddressBtn = document.getElementById('useModalAddressBtn');
            const modalGetLocationBtn = document.getElementById('modalGetLocationBtn');
            const modalOpenMapPickerBtn = document.getElementById('modalOpenMapPickerBtn');
            const modalLocationStatus = document.getElementById('modalLocationStatus');
            const modalMapPickerWrap = document.getElementById('modalMapPickerWrap');
            const modalBookingLocationMap = document.getElementById('modalBookingLocationMap');
            const jobTypeInstant = document.getElementById('jobTypeInstant');
            const jobTypeScheduled = document.getElementById('jobTypeScheduled');
            const scheduledJobFields = document.getElementById('scheduledJobFields');
            const scheduledDateInput = document.getElementById('scheduledDateInput');
            const scheduledTimeInput = document.getElementById('scheduledTimeInput');
            const instantJobHint = document.getElementById('instantJobHint');
            const tipAmountInput = document.getElementById('tipAmountInput');
            const summaryTip = document.getElementById('summaryTip');
            const summaryTotalAmount = document.getElementById('summaryTotalAmount');
            let bookingMap = null;
            let bookingMapMarker = null;
            const googleMapsEnabled = <?php echo $google_maps_enabled ? 'true' : 'false'; ?>;
            const summarySubtotalValue = <?php echo json_encode(round($summary_service_fee + $summary_booking_fee, 2)); ?>;
            const summaryDiscountValue = <?php echo json_encode(round($summary_discount, 2)); ?>;

            function formatCurrency(amount) {
                return new Intl.NumberFormat('en-IN', {
                    style: 'currency',
                    currency: 'INR',
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }).format(Number(amount || 0));
            }

            function updateTipSummary() {
                if (!tipAmountInput) {
                    return;
                }

                let tip = parseFloat(tipAmountInput.value || '0');
                if (!Number.isFinite(tip) || tip < 0) {
                    tip = 0;
                }

                tip = Math.round(tip);
                tipAmountInput.value = String(tip);

                if (summaryTip) {
                    summaryTip.textContent = formatCurrency(tip);
                }

                if (summaryTotalAmount) {
                    const total = Math.max(0, summarySubtotalValue - summaryDiscountValue + tip);
                    summaryTotalAmount.textContent = formatCurrency(total);
                }
            }

            function requestPosition(options) {
                return new Promise(function(resolve, reject) {
                    navigator.geolocation.getCurrentPosition(resolve, reject, options);
                });
            }

            function getLocationErrorMessage(error) {
                let errorMessage = 'Unable to get your location. ';
                switch (error.code) {
                    case error.PERMISSION_DENIED:
                        errorMessage += 'Please allow location access.';
                        break;
                    case error.POSITION_UNAVAILABLE:
                        errorMessage += 'Location information is unavailable.';
                        break;
                    case error.TIMEOUT:
                        errorMessage += 'Location request timed out.';
                        break;
                    default:
                        errorMessage += 'An unknown error occurred.';
                        break;
                }
                return errorMessage;
            }

            function reverseGeocode(lat, lng) {
                return new Promise(function(resolve) {
                    if (!(window.google && google.maps && google.maps.Geocoder)) {
                        resolve(null);
                        return;
                    }

                    const geocoder = new google.maps.Geocoder();
                    geocoder.geocode({ location: { lat: lat, lng: lng } }, function(results, status) {
                        if (status === 'OK' && results && results.length > 0) {
                            resolve(results[0]);
                        } else {
                            resolve(null);
                        }
                    });
                });
            }

            async function captureAccurateLocation() {
                const primaryOptions = {
                    enableHighAccuracy: true,
                    timeout: 20000,
                    maximumAge: 0
                };

                let bestPosition = await requestPosition(primaryOptions);

                // Retry once when GPS accuracy is weak.
                if (bestPosition.coords.accuracy > 80) {
                    try {
                        if (modalLocationStatus) {
                            modalLocationStatus.innerHTML = '<span class="text-warning"><i class="fas fa-satellite-dish"></i> Improving accuracy...</span>';
                        }
                        const retryPosition = await requestPosition(primaryOptions);
                        if (retryPosition.coords.accuracy < bestPosition.coords.accuracy) {
                            bestPosition = retryPosition;
                        }
                    } catch (retryError) {
                        // Keep first valid position if retry fails.
                    }
                }

                return bestPosition;
            }

            function setMapMarker(lat, lng) {
                if (!bookingMap || !(window.google && google.maps)) {
                    return;
                }
                const point = { lat: Number(lat), lng: Number(lng) };
                if (!bookingMapMarker) {
                    bookingMapMarker = new google.maps.Marker({
                        position: point,
                        map: bookingMap,
                        draggable: true
                    });

                    bookingMapMarker.addListener('dragend', function(event) {
                        applySelectedPoint(event.latLng.lat(), event.latLng.lng(), true);
                    });
                } else {
                    bookingMapMarker.setPosition(point);
                }
                bookingMap.setCenter(point);
            }

            function initMapIfNeeded() {
                if (bookingMap || !(window.google && google.maps) || !modalBookingLocationMap) {
                    return;
                }

                const fallbackLat = latitudeInput.value ? parseFloat(latitudeInput.value) : 20.5937;
                const fallbackLng = longitudeInput.value ? parseFloat(longitudeInput.value) : 78.9629;
                bookingMap = new google.maps.Map(modalBookingLocationMap, {
                    center: { lat: fallbackLat, lng: fallbackLng },
                    zoom: latitudeInput.value && longitudeInput.value ? 15 : 5,
                    mapTypeControl: false,
                    streetViewControl: false,
                    fullscreenControl: false
                });

                bookingMap.addListener('click', function(event) {
                    applySelectedPoint(event.latLng.lat(), event.latLng.lng(), true);
                });

                if (latitudeInput.value && longitudeInput.value) {
                    setMapMarker(parseFloat(latitudeInput.value), parseFloat(longitudeInput.value));
                }
            }

            async function applySelectedPoint(lat, lng, fillAddress) {
                latitudeInput.value = Number(lat).toFixed(6);
                longitudeInput.value = Number(lng).toFixed(6);
                setMapMarker(lat, lng);

                if (fillAddress) {
                    const geocodeResult = await reverseGeocode(Number(lat), Number(lng));
                    if (geocodeResult) {
                        bookingAddress.value = geocodeResult.formatted_address || bookingAddress.value;
                        const locality = geocodeResult.address_components.find(function(component) {
                            return component.types.includes('locality') || component.types.includes('administrative_area_level_2');
                        });
                        if (locality) {
                            bookingCity.value = locality.long_name;
                        }
                    }
                }

                if (modalLocationStatus) {
                    modalLocationStatus.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Location selected: ' + latitudeInput.value + ', ' + longitudeInput.value + '</span>';
                }
            }

            function setRecommendedMode() {
                workerTypeInput.value = 'recommended';
                workerIdInput.value = '';
                selectedWorkerSummary.classList.add('d-none');
                workerSelectText.textContent = 'Select from available workers';
                recommendedWorker.classList.add('active-selection');
                openWorkerModalBtn.classList.remove('active-selection');
            }

            function setJobTypeMode() {
                const isScheduled = !!(jobTypeScheduled && jobTypeScheduled.checked);
                if (scheduledJobFields) {
                    scheduledJobFields.classList.toggle('d-none', !isScheduled);
                }
                if (scheduledDateInput) {
                    scheduledDateInput.required = isScheduled;
                }
                if (scheduledTimeInput) {
                    scheduledTimeInput.required = isScheduled;
                }
                if (instantJobHint) {
                    instantJobHint.classList.toggle('d-none', isScheduled);
                }
            }

            function setAddressMode(mode) {
                if (!addressModeInput) {
                    return;
                }
                addressModeInput.value = mode;
                if (bookingAddressField) bookingAddressField.classList.add('d-none');
                if (bookingCityField) bookingCityField.classList.add('d-none');
                if (bookingAddress) bookingAddress.required = false;
                if (bookingCity) bookingCity.required = false;
            }

            function updateAddressPreview(label, address, city) {
                if (!selectedAddressPreview) {
                    return;
                }
                if (!address && !city) {
                    selectedAddressPreview.innerHTML = '<span class="text-danger">No address selected. Please choose from Address Book.</span>';
                    return;
                }
                const safeLabel = label || 'Selected Address';
                selectedAddressPreview.innerHTML = '<strong>' + safeLabel + '</strong><br><span>' + (address || '') + ', ' + (city || '') + '</span>';
            }

            function applySavedAddressOption(selected) {
                if (!selected) {
                    return;
                }
                const selectedId = selected.getAttribute('value') || '0';
                const label = selected.getAttribute('data-label') || 'Saved Address';
                const selectedLat = selected.getAttribute('data-latitude');
                const selectedLng = selected.getAttribute('data-longitude');
                const selectedAddress = selected.getAttribute('data-address') || '';
                const selectedCity = selected.getAttribute('data-city') || '';

                if (savedAddressIdInput) {
                    savedAddressIdInput.value = selectedId;
                }
                bookingAddress.value = selectedAddress;
                bookingCity.value = selectedCity;
                latitudeInput.value = selectedLat || '';
                longitudeInput.value = selectedLng || '';
                setAddressMode('saved');
                updateAddressPreview(label, selectedAddress, selectedCity);

                if (selectedLat && selectedLng) {
                    setMapMarker(parseFloat(selectedLat), parseFloat(selectedLng));
                    if (modalLocationStatus) {
                        modalLocationStatus.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Saved location applied.</span>';
                    }
                } else {
                    if (modalLocationStatus) {
                        modalLocationStatus.innerHTML = '<span class="text-warning"><i class="fas fa-info-circle"></i> Coordinates not found for this address.</span>';
                    }
                }
            }

            if (recommendedWorker) {
                recommendedWorker.addEventListener('click', setRecommendedMode);
            }

            if (jobTypeInstant) {
                jobTypeInstant.addEventListener('change', setJobTypeMode);
            }
            if (jobTypeScheduled) {
                jobTypeScheduled.addEventListener('change', setJobTypeMode);
            }

            document.querySelectorAll('.saved-address-item').forEach(function(item) {
                item.addEventListener('click', function() {
                    const id = item.getAttribute('data-id') || '0';
                    const label = item.getAttribute('data-label') || 'Saved Address';
                    const address = item.getAttribute('data-address') || '';
                    const city = item.getAttribute('data-city') || '';
                    const lat = item.getAttribute('data-latitude') || '';
                    const lng = item.getAttribute('data-longitude') || '';

                    if (savedAddressIdInput) savedAddressIdInput.value = id;
                    bookingAddress.value = address;
                    bookingCity.value = city;
                    latitudeInput.value = lat;
                    longitudeInput.value = lng;
                    setAddressMode('saved');
                    updateAddressPreview(label, address, city);
                    if (lat && lng) {
                        setMapMarker(parseFloat(lat), parseFloat(lng));
                    }
                    if (addressModal) addressModal.hide();
                });
            });

            if (useModalAddressBtn) {
                useModalAddressBtn.addEventListener('click', function() {
                    const label = (modalAddressLabel && modalAddressLabel.value.trim()) || 'New Address';
                    const city = modalAddressCity ? modalAddressCity.value.trim() : '';
                    const address = modalAddressText ? modalAddressText.value.trim() : '';
                    if (!city || !address) {
                        alert('Please enter city and full address.');
                        return;
                    }
                    if (!latitudeInput.value || !longitudeInput.value) {
                        alert('Please set location using "Use Current Location" or "Select On Map" in this popup.');
                        return;
                    }

                    bookingCity.value = city;
                    bookingAddress.value = address;
                    if (savedAddressIdInput) savedAddressIdInput.value = '0';
                    if (newAddressLabelInput) newAddressLabelInput.value = label;
                    setAddressMode('manual');
                    updateAddressPreview(label, address, city);
                    if (addressModal) addressModal.hide();
                });
            }

            if (openAddAddressFormBtn) {
                openAddAddressFormBtn.addEventListener('click', function() {
                    if (newAddressFormWrap) {
                        newAddressFormWrap.classList.remove('d-none');
                    }
                    if (modalAddressLabel) modalAddressLabel.value = '';
                    if (modalAddressCity) modalAddressCity.value = '';
                    if (modalAddressText) modalAddressText.value = '';
                    latitudeInput.value = '';
                    longitudeInput.value = '';
                    if (modalLocationStatus) {
                        modalLocationStatus.innerHTML = '';
                    }
                    if (modalMapPickerWrap) {
                        modalMapPickerWrap.classList.add('d-none');
                    }
                    setTimeout(function() {
                        if (modalAddressLabel) {
                            modalAddressLabel.focus();
                        }
                    }, 100);
                });
            }

            if (addressModalElement) {
                addressModalElement.addEventListener('show.bs.modal', function() {
                    if (newAddressFormWrap) {
                        newAddressFormWrap.classList.add('d-none');
                    }
                    if (modalMapPickerWrap) {
                        modalMapPickerWrap.classList.add('d-none');
                    }
                    if (modalLocationStatus) {
                        modalLocationStatus.innerHTML = '';
                    }
                });
            }

            document.querySelectorAll('.select-worker-btn').forEach(function(button) {
                button.addEventListener('click', function() {
                    const workerCard = this.closest('.worker-modal-card');
                    const workerId = workerCard.getAttribute('data-worker-id');
                    const workerName = workerCard.getAttribute('data-worker-name');

                    workerTypeInput.value = 'specific';
                    workerIdInput.value = workerId;
                    workerSelectText.textContent = 'Selected: ' + workerName;
                    selectedWorkerName.textContent = workerName;
                    selectedWorkerSummary.classList.remove('d-none');
                    recommendedWorker.classList.remove('active-selection');
                    openWorkerModalBtn.classList.add('active-selection');

                    if (workerModal) {
                        workerModal.hide();
                    }
                });
            });

            // Location functionality (inside address modal)
            if (modalGetLocationBtn) {
                modalGetLocationBtn.addEventListener('click', async function() {
                    if (navigator.geolocation) {
                        if (modalLocationStatus) {
                            modalLocationStatus.innerHTML = '<span class="text-info"><i class="fas fa-spinner fa-spin"></i> Getting your location...</span>';
                        }
                        modalGetLocationBtn.disabled = true;

                        try {
                            const position = await captureAccurateLocation();
                            const latitude = Number(position.coords.latitude);
                            const longitude = Number(position.coords.longitude);
                            const accuracy = Math.round(position.coords.accuracy || 0);

                            latitudeInput.value = latitude.toFixed(6);
                            longitudeInput.value = longitude.toFixed(6);
                            setMapMarker(latitude, longitude);

                            const geocodeResult = await reverseGeocode(latitude, longitude);
                            if (geocodeResult && modalAddressText && !modalAddressText.value.trim()) {
                                modalAddressText.value = geocodeResult.formatted_address;
                            }
                            if (geocodeResult && !bookingAddress.value.trim()) {
                                bookingAddress.value = geocodeResult.formatted_address;
                            }
                            if (geocodeResult && modalAddressCity && !modalAddressCity.value.trim()) {
                                const localityModal = geocodeResult.address_components.find(function(component) {
                                    return component.types.includes('locality') || component.types.includes('administrative_area_level_2');
                                });
                                if (localityModal) {
                                    modalAddressCity.value = localityModal.long_name;
                                }
                            }
                            if (geocodeResult && !bookingCity.value.trim()) {
                                const locality = geocodeResult.address_components.find(function(component) {
                                    return component.types.includes('locality') || component.types.includes('administrative_area_level_2');
                                });
                                if (locality) {
                                    bookingCity.value = locality.long_name;
                                }
                            }

                            if (modalLocationStatus) {
                                modalLocationStatus.innerHTML = '<span class="text-success"><i class="fas fa-check-circle"></i> Location captured. Accuracy: ~' + accuracy + ' meters.</span>';
                            }

                            modalGetLocationBtn.disabled = false;
                            modalGetLocationBtn.innerHTML = '<i class="fas fa-check"></i> Location Set';
                            modalGetLocationBtn.classList.remove('btn-outline-primary');
                            modalGetLocationBtn.classList.add('btn-success');
                        } catch (error) {
                            if (modalLocationStatus) {
                                modalLocationStatus.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> ' + getLocationErrorMessage(error) + '</span>';
                            }
                            modalGetLocationBtn.disabled = false;
                        }
                    } else {
                        if (modalLocationStatus) {
                            modalLocationStatus.innerHTML = '<span class="text-danger"><i class="fas fa-exclamation-triangle"></i> Geolocation is not supported by this browser.</span>';
                        }
                    }
                });
            }

            if (modalOpenMapPickerBtn) {
                modalOpenMapPickerBtn.addEventListener('click', function() {
                    if (!googleMapsEnabled) {
                        if (modalLocationStatus) {
                            modalLocationStatus.innerHTML = '<span class="text-warning"><i class="fas fa-info-circle"></i> Map picker needs a valid Google Maps API key.</span>';
                        }
                        return;
                    }
                    modalMapPickerWrap.classList.toggle('d-none');
                    if (!modalMapPickerWrap.classList.contains('d-none')) {
                        initMapIfNeeded();
                        if (bookingMap) {
                            google.maps.event.trigger(bookingMap, 'resize');
                            if (latitudeInput.value && longitudeInput.value) {
                                setMapMarker(parseFloat(latitudeInput.value), parseFloat(longitudeInput.value));
                            }
                        }
                    }
                });
            }

            // Form validation
            if (bookingForm) {
                bookingForm.addEventListener('submit', function(e) {
                    if (workerTypeInput.value === 'specific' && !workerIdInput.value) {
                        e.preventDefault();
                        alert('Please select a specific worker.');
                        return false;
                    }

                    // Check if location is set
                    const latitude = latitudeInput.value;
                    const longitude = longitudeInput.value;
                    const isManualAddress = addressModeInput && addressModeInput.value === 'manual';
                    if (isManualAddress && (!latitude || !longitude)) {
                        e.preventDefault();
                        alert('Please set location in Address popup for the new address.');
                        return false;
                    }
                });
            }

            if (savedAddressSelect) {
                savedAddressSelect.addEventListener('change', function() {
                    const selected = this.options[this.selectedIndex];
                    if (!selected) {
                        return;
                    }
                    applySavedAddressOption(selected);
                });
            }

            if (tipAmountInput) {
                tipAmountInput.addEventListener('input', updateTipSummary);
                tipAmountInput.addEventListener('change', updateTipSummary);
            }

            // Initialize
            setRecommendedMode();
            setJobTypeMode();
            updateTipSummary();
            if (savedAddressSelect && savedAddressSelect.options.length > 0) {
                const selected = savedAddressSelect.options[savedAddressSelect.selectedIndex];
                applySavedAddressOption(selected);
            } else {
                setAddressMode('manual');
                updateAddressPreview('Address', bookingAddress.value, bookingCity.value);
            }
            if (latitudeInput.value && longitudeInput.value) {
                initMapIfNeeded();
                setMapMarker(parseFloat(latitudeInput.value), parseFloat(longitudeInput.value));
            }
        });
    </script>

    <style>
        .checkout-creative {
            font-family: 'Outfit', sans-serif;
            background:
                radial-gradient(circle at 10% 10%, rgba(14, 165, 233, 0.13) 0%, transparent 36%),
                radial-gradient(circle at 86% 14%, rgba(29, 78, 216, 0.12) 0%, transparent 32%),
                linear-gradient(180deg, #f2f8ff 0%, #f6fbff 45%, #eef4ff 100%);
        }

        .checkout-stage {
            position: relative;
        }

        .checkout-hero {
            padding: 1.2rem 1.4rem;
            border-radius: 1rem;
            color: #fff;
            background: linear-gradient(120deg, #0f766e 0%, #1d4ed8 100%);
            box-shadow: 0 16px 30px rgba(29, 78, 216, 0.22);
        }

        .checkout-hero p {
            color: rgba(255, 255, 255, 0.92);
        }

        .checkout-badge {
            display: inline-flex;
            align-items: center;
            font-size: 0.82rem;
            font-weight: 600;
            color: #0f172a;
            background: #fff;
            padding: 0.45rem 0.7rem;
            border-radius: 999px;
        }

        .checkout-progress {
            border-radius: 999px;
            background: rgba(148, 163, 184, 0.26);
        }

        .checkout-progress .progress-bar {
            border-radius: 999px;
            background: linear-gradient(120deg, #0f766e 0%, #2563eb 100%);
        }

        .checkout-steps small {
            font-weight: 500;
        }

        .checkout-card {
            border: 1px solid #dbe8ff;
            border-radius: 1rem;
            overflow: hidden;
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 14px 28px rgba(15, 23, 42, 0.08);
        }

        .checkout-card-head {
            background: linear-gradient(120deg, #0f766e 0%, #1d4ed8 100%);
            color: #fff;
            border-bottom: 0;
        }

        .checkout-summary-card {
            backdrop-filter: blur(8px);
        }

        .checkout-summary-head {
            border-bottom: 1px solid #dde9ff;
        }

        .job-type-switch {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.75rem;
        }

        .job-type-input {
            position: absolute;
            opacity: 0;
            pointer-events: none;
        }

        .job-type-btn {
            border: 1px solid #cfe0ff;
            border-radius: 0.8rem;
            background: #fff;
            padding: 0.75rem 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .job-type-btn i {
            width: 1.2rem;
            text-align: center;
        }

        #jobTypeInstant:checked + .job-type-btn,
        #jobTypeScheduled:checked + .job-type-btn {
            border-color: transparent;
            color: #fff;
            background: linear-gradient(120deg, #0f766e 0%, #2563eb 100%);
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.22);
        }

        #selectedAddressPreview {
            background: #f7fbff;
            border: 1px dashed #c7dbff;
            border-radius: 0.7rem;
            padding: 0.6rem 0.75rem;
            min-width: 220px;
            max-width: 100%;
        }

        .service-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .service-list-wrap {
            border: 1px solid #e2ebff;
            border-radius: 0.8rem;
            overflow: hidden;
            background: #fff;
        }

        .service-list-item {
            padding: 0.8rem 0.9rem;
            border-bottom: 1px solid #edf2ff;
        }

        .service-list-item:last-child {
            border-bottom: 0;
        }

        .worker-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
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
            font-size: 1.2rem;
            font-weight: bold;
        }

        .worker-info-card {
            background: #f8f9fa;
        }

        .worker-card {
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 10px;
            padding: 14px;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .worker-card:hover,
        .worker-card.active-selection {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(13, 110, 253, 0.15);
            transform: translateY(-1px);
        }

        .worker-modal-card {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            padding: 12px;
            background: #fff;
        }

        .price-breakdown {
            font-size: 0.95rem;
        }

        .payment-options .form-check-label {
            cursor: pointer;
            padding: 10px;
            border-radius: 8px;
            transition: background-color 0.3s;
        }

        .payment-options .form-check-label:hover {
            background-color: #f8f9fa;
        }

        .confirm-btn {
            border: 0;
            background: linear-gradient(120deg, #0f766e 0%, #2563eb 100%);
            box-shadow: 0 14px 24px rgba(37, 99, 235, 0.26);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .confirm-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 18px 28px rgba(37, 99, 235, 0.3);
        }
    </style>
</body>
</html>

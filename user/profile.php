<?php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

$user_id = $_SESSION['user_id'];
$user = get_user_data($user_id);
$error = '';
$success = '';

ensure_user_geo_columns();

$has_latitude_column = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'latitude'")) > 0;
$has_longitude_column = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'longitude'")) > 0;
$has_geo_columns = $has_latitude_column && $has_longitude_column;
$has_saved_addresses_table = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'user_addresses'")) > 0;

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['delete_saved_address']) && $has_saved_addresses_table) {
    $address_id = intval($_POST['address_id'] ?? 0);
    if ($address_id > 0) {
        mysqli_query($conn, "DELETE FROM user_addresses WHERE id = $address_id AND user_id = $user_id");
        $success = 'Saved address deleted.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !isset($_POST['delete_saved_address'])) {
    $full_name = sanitize($_POST['full_name'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    $city = sanitize($_POST['city'] ?? '');

    $latitude = null;
    $longitude = null;
    if ($has_geo_columns) {
        $latitude = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? floatval($_POST['latitude']) : null;
        $longitude = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? floatval($_POST['longitude']) : null;
    }

    if ($full_name === '') {
        $error = 'Full name is required.';
    } else {
        $set_fields = [
            "full_name = '$full_name'",
            "phone = '$phone'",
            "address = '$address'",
            "city = '$city'"
        ];

        if ($has_geo_columns) {
            $set_fields[] = 'latitude = ' . ($latitude !== null ? (string)$latitude : 'NULL');
            $set_fields[] = 'longitude = ' . ($longitude !== null ? (string)$longitude : 'NULL');
        }

        $update_query = 'UPDATE users SET ' . implode(', ', $set_fields) . " WHERE id = $user_id";

        if (mysqli_query($conn, $update_query)) {
            $_SESSION['user_name'] = $full_name;
            $success = 'Profile updated successfully.';

            if ($has_saved_addresses_table && isset($_POST['save_additional_address'])) {
                $address_label = sanitize($_POST['address_label'] ?? '');
                if ($address_label === '') {
                    $address_label = 'Saved Address';
                }

                $address_query = "INSERT INTO user_addresses (user_id, label, address, city, latitude, longitude)
                                  VALUES (
                                      $user_id,
                                      '$address_label',
                                      '$address',
                                      '$city',
                                      " . ($latitude !== null ? (string)$latitude : "NULL") . ",
                                      " . ($longitude !== null ? (string)$longitude : "NULL") . "
                                  )";

                if (mysqli_query($conn, $address_query)) {
                    $success .= ' Address saved for future bookings.';
                } else {
                    $error = 'Profile updated, but saving additional address failed.';
                }
            }

            $user = get_user_data($user_id);
        } else {
            $error = 'Unable to update profile. Please try again.';
        }
    }
}

$total_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS count FROM bookings WHERE user_id = $user_id"))['count'];
$completed_bookings = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS count FROM bookings WHERE user_id = $user_id AND status = 'completed'"))['count'];
$saved_addresses = [];

if ($has_saved_addresses_table) {
    $saved_addresses_result = mysqli_query(
        $conn,
        "SELECT id, label, address, city, latitude, longitude, created_at
         FROM user_addresses
         WHERE user_id = $user_id
         ORDER BY id DESC"
    );

    while ($saved_address = mysqli_fetch_assoc($saved_addresses_result)) {
        $saved_addresses[] = $saved_address;
    }
}

$saved_latitude = ($has_geo_columns && isset($user['latitude']) && $user['latitude'] !== null) ? (float)$user['latitude'] : '';
$saved_longitude = ($has_geo_columns && isset($user['longitude']) && $user['longitude'] !== null) ? (float)$user['longitude'] : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-panel.css">
    <style>
        .profile-card {
            border: 1px solid #e3e8ee;
            border-radius: 14px;
            box-shadow: 0 4px 12px rgba(2, 6, 23, 0.04);
        }
        .stat-chip {
            background: #f1f5f9;
            border-radius: 10px;
            padding: 10px 14px;
            text-align: center;
        }
        .stat-chip h5 {
            margin: 0;
            color: var(--primary-color);
            font-weight: 700;
        }
        .stat-chip small {
            color: #6c757d;
        }
        .location-card {
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 14px;
            background: #f8fafc;
        }
        .saved-address-card {
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 14px;
            background: #fff;
            margin-bottom: 12px;
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid user-shell">
        <div class="user-layout">
            <?php $active_page = 'profile'; include 'includes/sidebar.php'; ?>

            <main class="user-main">
                <div class="user-page-head">
                    <h1>My Profile</h1>
                    <a href="bookings.php" class="btn btn-outline-primary">
                        <i class="fas fa-calendar-check"></i> View Bookings
                    </a>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if (!$has_geo_columns): ?>
                    <div class="alert alert-warning">
                        Map location is visible, but saving coordinates requires `latitude` and `longitude` columns in `users` table.
                    </div>
                <?php endif; ?>

                <div class="row g-4 mb-4">
                    <div class="col-md-3">
                        <div class="stat-chip">
                            <h5><?php echo (int)$total_bookings; ?></h5>
                            <small>Total Bookings</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-chip">
                            <h5><?php echo (int)$completed_bookings; ?></h5>
                            <small>Completed</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-chip">
                            <h5><?php echo htmlspecialchars($user['city'] ?: 'N/A'); ?></h5>
                            <small>City</small>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-chip">
                            <h5><?php echo date('M Y', strtotime($user['created_at'])); ?></h5>
                            <small>Member Since</small>
                        </div>
                    </div>
                </div>

                <div class="card profile-card">
                    <div class="card-body p-4">
                        <h5 class="mb-3">Edit Profile Details</h5>

                        <form method="POST" action="">
                            <input type="hidden" name="latitude" id="latitude" value="<?php echo htmlspecialchars((string)$saved_latitude); ?>">
                            <input type="hidden" name="longitude" id="longitude" value="<?php echo htmlspecialchars((string)$saved_longitude); ?>">

                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name</label>
                                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email Address</label>
                                    <input type="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" readonly>
                                    <small class="text-muted">Email cannot be changed from this page.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone Number</label>
                                    <input type="text" name="phone" class="form-control" value="<?php echo htmlspecialchars($user['phone']); ?>" maxlength="20">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">City</label>
                                    <input type="text" id="city" name="city" class="form-control" value="<?php echo htmlspecialchars($user['city']); ?>" maxlength="50">
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Address</label>
                                    <textarea id="address" name="address" class="form-control" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                </div>
                                <?php if ($has_saved_addresses_table): ?>
                                <div class="col-md-6">
                                    <label class="form-label">Address Label</label>
                                    <input type="text" name="address_label" class="form-control" placeholder="Home, Office, etc.">
                                </div>
                                <?php endif; ?>

                                <div class="col-12">
                                    <label class="form-label">Set Location</label>
                                    <div class="location-card">
                                        <div class="d-grid d-md-block">
                                            <button type="button" id="setCurrentLocation" class="btn btn-outline-primary">
                                                <i class="fas fa-location-crosshairs"></i> Set Current Location
                                            </button>
                                        </div>
                                        <small id="locationStatus" class="text-muted d-block mt-2">Location not set.</small>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 d-flex gap-2">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i> Save Changes
                                </button>
                                <?php if ($has_saved_addresses_table): ?>
                                <button type="submit" name="save_additional_address" value="1" class="btn btn-outline-primary">
                                    <i class="fas fa-bookmark"></i> Save As Additional Address
                                </button>
                                <?php endif; ?>
                                <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if ($has_saved_addresses_table): ?>
                <div class="card profile-card mt-4">
                    <div class="card-body p-4">
                        <h5 class="mb-3">Saved Addresses</h5>
                        <?php if (!empty($saved_addresses)): ?>
                            <?php foreach ($saved_addresses as $saved_address): ?>
                                <div class="saved-address-card">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($saved_address['label'] ?: 'Saved Address'); ?></h6>
                                            <p class="mb-1 text-muted"><?php echo htmlspecialchars($saved_address['address']); ?>, <?php echo htmlspecialchars($saved_address['city']); ?></p>
                                            <?php if ($saved_address['latitude'] && $saved_address['longitude']): ?>
                                                <small class="text-muted d-block mb-2">Coords: <?php echo htmlspecialchars($saved_address['latitude']); ?>, <?php echo htmlspecialchars($saved_address['longitude']); ?></small>
                                                <a class="btn btn-sm btn-outline-primary me-2" target="_blank" href="https://www.google.com/maps/search/?api=1&query=<?php echo $saved_address['latitude']; ?>,<?php echo $saved_address['longitude']; ?>">
                                                    <i class="fas fa-map-marker-alt"></i> Open in Maps
                                                </a>
                                            <?php endif; ?>
                                            <small class="text-muted">Saved on <?php echo date('M d, Y', strtotime($saved_address['created_at'])); ?></small>
                                        </div>
                                        <form method="POST" action="" onsubmit="return confirm('Delete this saved address?');">
                                            <input type="hidden" name="address_id" value="<?php echo (int)$saved_address['id']; ?>">
                                            <button type="submit" name="delete_saved_address" value="1" class="btn btn-sm btn-outline-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="text-muted mb-0">No additional addresses saved yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="alert alert-warning mt-4">
                    Multiple saved addresses require the `user_addresses` table in your database.
                </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const setLocationBtn = document.getElementById('setCurrentLocation');
            const statusEl = document.getElementById('locationStatus');
            const latEl = document.getElementById('latitude');
            const lngEl = document.getElementById('longitude');

            if (latEl.value && lngEl.value) {
                statusEl.textContent = 'Current saved location: ' + latEl.value + ', ' + lngEl.value;
            }

            setLocationBtn.addEventListener('click', function() {
                if (!navigator.geolocation) {
                    statusEl.textContent = 'Geolocation is not supported by this browser.';
                    return;
                }

                statusEl.textContent = 'Getting current location...';
                setLocationBtn.disabled = true;

                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = Number(position.coords.latitude).toFixed(6);
                    const lng = Number(position.coords.longitude).toFixed(6);
                    latEl.value = lat;
                    lngEl.value = lng;
                    statusEl.textContent = 'Location set: ' + lat + ', ' + lng;
                    setLocationBtn.disabled = false;
                }, function() {
                    statusEl.textContent = 'Unable to fetch location. Please allow location permission.';
                    setLocationBtn.disabled = false;
                });
            });
        });
    </script>
</body>
</html>



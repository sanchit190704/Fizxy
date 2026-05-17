<?php
require_once '../config.php';

if (!is_worker_logged_in()) {
    redirect('worker/login.php');
}

ensure_worker_preference_columns();

$worker_id = $_SESSION['worker_id'];
$worker = get_worker_data($worker_id);
$success = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['save_preferences'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;
    $job_alerts = isset($_POST['job_alerts']) ? 1 : 0;

    $update_query = "UPDATE workers
                     SET dark_mode = $dark_mode,
                         email_notifications = $email_notifications,
                         sms_notifications = $sms_notifications,
                         job_alerts = $job_alerts
                     WHERE id = $worker_id";

    if (mysqli_query($conn, $update_query)) {
        $success = 'Preferences updated successfully.';
        $worker = get_worker_data($worker_id);
    } else {
        $error = 'Unable to update preferences. Please try again.';
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - TaskRabbit Worker</title>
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
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            background: var(--primary-color);
            color: white;
        }
        .worker-avatar {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .settings-card {
            border: 0;
            border-radius: 14px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
    </style>
</head>
<body>

    <div class="container-fluid">
        <div class="row">
            <nav class="col-md-3 col-lg-2 sidebar">
                <div class="text-center mb-4">
                    <?php if (!empty($worker['profile_photo'])): ?>
                        <img src="../<?php echo WORKER_PHOTO_DIR . $worker['profile_photo']; ?>" class="worker-avatar mb-3" alt="Worker">
                    <?php else: ?>
                        <div class="worker-avatar mx-auto mb-3 bg-primary text-white d-flex align-items-center justify-content-center" style="font-size: 2.5rem;">
                            <?php echo strtoupper(substr($worker['full_name'], 0, 1)); ?>
                        </div>
                    <?php endif; ?>
                    <h5 class="mb-0"><?php echo htmlspecialchars($worker['full_name']); ?></h5>
                    <small class="text-muted"><?php echo htmlspecialchars($worker['email']); ?></small>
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
                        <a class="nav-link" href="earnings.php">
                            <i class="fas fa-wallet"></i> Earnings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="profile.php">
                            <i class="fas fa-user"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="settings.php">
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

            <main class="col-md-9 col-lg-10 px-md-4 py-4">
                <h1 class="h2 mb-4">Settings</h1>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-lg-6">
                        <div class="card settings-card">
                            <div class="card-body p-4">
                                <h5 class="mb-3"><i class="fas fa-sliders-h"></i> Preferences</h5>
                                <form method="POST">
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="dark_mode" id="dark_mode" <?php echo !empty($worker['dark_mode']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="dark_mode">Enable dark mode</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" <?php echo !empty($worker['email_notifications']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="email_notifications">Email notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="sms_notifications" id="sms_notifications" <?php echo !empty($worker['sms_notifications']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="sms_notifications">SMS notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-4">
                                        <input class="form-check-input" type="checkbox" name="job_alerts" id="job_alerts" <?php echo !empty($worker['job_alerts']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="job_alerts">Job alerts</label>
                                    </div>
                                    <button type="submit" name="save_preferences" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Save Preferences
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</body>
</html>



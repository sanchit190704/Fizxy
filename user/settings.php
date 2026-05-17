<?php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

ensure_user_preference_columns();

$user_id = $_SESSION['user_id'];
$user = get_user_data($user_id);
$success = '';
$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['save_preferences'])) {
    $dark_mode = isset($_POST['dark_mode']) ? 1 : 0;
    $email_notifications = isset($_POST['email_notifications']) ? 1 : 0;
    $sms_notifications = isset($_POST['sms_notifications']) ? 1 : 0;

    $update_query = "UPDATE users
                     SET dark_mode = $dark_mode,
                         email_notifications = $email_notifications,
                         sms_notifications = $sms_notifications
                     WHERE id = $user_id";

    if (mysqli_query($conn, $update_query)) {
        $success = 'Preferences updated successfully.';
        $user = get_user_data($user_id);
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
    <title>Settings - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-panel.css">
    <style>
        .settings-card {
            border: 1px solid #e3e8ee;
            border-radius: 14px;
            box-shadow: 0 4px 12px rgba(2, 6, 23, 0.04);
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container-fluid user-shell">
        <div class="user-layout">
            <?php $active_page = 'settings'; include 'includes/sidebar.php'; ?>

            <main class="user-main">
                <section class="user-page-head">
                    <h1>Settings</h1>
                </section>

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
                                        <input class="form-check-input" type="checkbox" name="dark_mode" id="dark_mode" <?php echo !empty($user['dark_mode']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="dark_mode">Enable dark mode</label>
                                    </div>
                                    <div class="form-check form-switch mb-3">
                                        <input class="form-check-input" type="checkbox" name="email_notifications" id="email_notifications" <?php echo !empty($user['email_notifications']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="email_notifications">Email notifications</label>
                                    </div>
                                    <div class="form-check form-switch mb-4">
                                        <input class="form-check-input" type="checkbox" name="sms_notifications" id="sms_notifications" <?php echo !empty($user['sms_notifications']) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="sms_notifications">SMS notifications</label>
                                    </div>
                                    <button type="submit" name="save_preferences" class="btn btn-primary">
                                        <i class="fas fa-save"></i> Save Preferences
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card settings-card">
                            <div class="card-body p-4">
                                <h5 class="mb-3"><i class="fas fa-lock"></i> Security</h5>
                                <p class="text-muted mb-4">Change your password using your current password.</p>
                                <a href="../auth/forgot-password.php" class="btn btn-outline-primary">
                                    <i class="fas fa-key"></i> Change Password
                                </a>
                            </div>
                        </div>
                    </div>

                </div>
            </main>
        </div>
    </div>
</body>
</html>



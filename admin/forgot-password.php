<?php
require_once '../config.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$recovery_contact = '9579580325';
$error = '';
$success = '';
$step = 'verify';

if (!isset($_SESSION['admin_recovery_verified'])) {
    $_SESSION['admin_recovery_verified'] = false;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'verify') {
        $recovery_value = preg_replace('/\D+/', '', (string)($_POST['recovery_contact'] ?? ''));

        if ($recovery_value === '') {
            $error = 'Recovery authentication is required.';
        } elseif ($recovery_value !== $recovery_contact) {
            $error = 'Recovery authentication did not match.';
        } else {
            $_SESSION['admin_recovery_verified'] = true;
            $success = 'Recovery authentication verified. Set a new password now.';
            $step = 'reset';
        }
    } elseif ($action === 'reset') {
        if (empty($_SESSION['admin_recovery_verified'])) {
            $error = 'Verify recovery authentication before resetting the password.';
        } else {
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';

            if ($new_password === '' || $confirm_password === '') {
                $error = 'Both password fields are required.';
                $step = 'reset';
            } elseif (strlen($new_password) < 8) {
                $error = 'Password must be at least 8 characters long.';
                $step = 'reset';
            } elseif ($new_password !== $confirm_password) {
                $error = 'Passwords do not match.';
                $step = 'reset';
            } else {
                $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $password_hash_sql = sanitize($password_hash);
                $updated = mysqli_query($conn, "UPDATE admin SET password = '$password_hash_sql'");

                if ($updated) {
                    $_SESSION['admin_recovery_verified'] = false;
                    $success = 'Admin password updated successfully. You can login now.';
                    $step = 'done';
                } else {
                    $error = 'Failed to update admin password. Please try again.';
                    $step = 'reset';
                }
            }
        }
    }
}

if (!empty($_SESSION['admin_recovery_verified']) && $step === 'verify') {
    $step = 'reset';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Forgot Password - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="admin-auth">
    <div class="info-card">
        <div class="card shadow-lg">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <i class="fas fa-key text-danger" style="font-size: 2.8rem;"></i>
                    <h2 class="mt-3">Admin Password Recovery</h2>
                    <p class="text-muted mb-0">Use the recovery authentication to reset the admin password.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <?php if ($step === 'verify'): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="verify">
                        <div class="mb-3">
                            <label class="form-label">Recovery Authentication</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-mobile-alt"></i></span>
                                <input type="text" name="recovery_contact" class="form-control" inputmode="numeric" placeholder="Enter recovery number" required>
                            </div>
                            <small class="text-muted">Recovery authentication is set to the configured admin recovery number.</small>
                        </div>
                        <button type="submit" class="btn btn-danger w-100 btn-lg">
                            <i class="fas fa-shield-check"></i> Verify Recovery
                        </button>
                    </form>
                <?php elseif ($step === 'reset'): ?>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="reset">
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" name="new_password" class="form-control" minlength="8" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-danger w-100 btn-lg">
                            <i class="fas fa-sync-alt"></i> Update Password
                        </button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="btn btn-danger w-100 btn-lg">
                        <i class="fas fa-arrow-left"></i> Back to Admin Login
                    </a>
                <?php endif; ?>

                <div class="text-center mt-3">
                    <a href="login.php" class="text-muted">
                        <i class="fas fa-arrow-left"></i> Back to Admin Login
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

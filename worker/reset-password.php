<?php
require_once '../config.php';

ensure_worker_password_reset_columns();

$token = trim($_GET['token'] ?? ($_POST['token'] ?? ''));
$error = '';
$success = '';
$token_hash = $token !== '' ? hash('sha256', $token) : '';
$worker = null;
$is_token_valid = false;

if ($token_hash !== '') {
    $token_hash_escaped = sanitize($token_hash);
    $result = mysqli_query(
        $conn,
        "SELECT id, status, reset_expiry
         FROM workers
         WHERE reset_token = '$token_hash_escaped'
           AND reset_expiry IS NOT NULL
         LIMIT 1"
    );
    $worker = $result ? mysqli_fetch_assoc($result) : null;
    if ($worker) {
        $expiry_ts = strtotime((string)($worker['reset_expiry'] ?? ''));
        $is_token_valid = ($expiry_ts !== false) && ($expiry_ts >= time());
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($token === '' || !$worker || !$is_token_valid) {
        $error = 'Invalid or expired reset link.';
    } elseif (strlen($new_password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (($worker['status'] ?? '') === 'blocked') {
        $error = 'Account is blocked. Contact admin.';
    } else {
        $password_hash = password_hash($new_password, PASSWORD_BCRYPT);
        $update = mysqli_query(
            $conn,
            "UPDATE workers
             SET password = '" . sanitize($password_hash) . "',
                 reset_token = NULL,
                 reset_expiry = NULL
             WHERE id = " . (int)$worker['id']
        );

        if ($update) {
            $success = 'Password reset successful. You can now login.';
        } else {
            $error = 'Failed to update password. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Worker Password - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    <div class="container auth-shell">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="auth-card">
                        <div class="text-center mb-4">
                            <span class="auth-kicker"><i class="fas fa-user-shield"></i> Worker access</span>
                            <h3 class="mt-3 mb-2">Set Worker Password</h3>
                            <p class="text-muted mb-0">Create a new password to return to your worker dashboard.</p>
                        </div>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <?php if (!$success): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
                                <div class="mb-3">
                                    <label class="form-label">New Password</label>
                                    <input type="password" name="new_password" class="form-control" minlength="8" required>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">Update Password</button>
                            </form>
                        <?php endif; ?>

                        <p class="text-center mt-3 mb-0"><a href="login.php">Back to Worker Login</a></p>
                </div>
            </div>
        </div>
    </div>
    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

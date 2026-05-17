<?php
require_once '../config.php';

ensure_user_password_reset_columns();

$error = '';
$success = '';
$email = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $error = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $email_escaped = sanitize($email);
        $user_result = mysqli_query(
            $conn,
            "SELECT id, status, email
             FROM users
             WHERE email = '$email_escaped'
             LIMIT 1"
        );

        if (!$user_result || mysqli_num_rows($user_result) !== 1) {
            $error = 'No matching account found for this email.';
        } else {
            $user = mysqli_fetch_assoc($user_result);
            if (($user['status'] ?? '') !== 'active') {
                $error = 'Account is not active.';
            } else {
                $raw_token = bin2hex(random_bytes(32));
                $token_hash = hash('sha256', $raw_token);
                $expires_at = date('Y-m-d H:i:s', time() + 900);
                $update_ok = mysqli_query(
                    $conn,
                    "UPDATE users
                     SET reset_token = '" . sanitize($token_hash) . "',
                         reset_expiry = '$expires_at'
                     WHERE id = " . (int)$user['id']
                );

                if (!$update_ok) {
                    $error = 'Failed to generate reset link. Please try again.';
                } else {
                    $reset_link = app_url('auth/reset-password.php?token=' . urlencode($raw_token));
                    redirect($reset_link);
                }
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
    <title>Forgot Password - TaskRabbit</title>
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
                            <span class="auth-kicker"><i class="fas fa-key"></i> Password help</span>
                            <h3 class="mt-3 mb-2">Forgot Password</h3>
                            <p class="text-muted mb-0">Enter your email to continue password reset.</p>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo $success; ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Email</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Continue</button>
                        </form>

                        <p class="text-center mt-3 mb-0">
                            <a href="login.php">Back to Login</a>
                        </p>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

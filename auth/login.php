<?php
require_once '../config.php';

function get_safe_login_redirect_target($candidate) {
    $target = trim((string)$candidate);
    if ($target === '') {
        return 'user/dashboard.php';
    }

    // Prevent open redirects to external/protocol-relative URLs.
    if (preg_match('/^[a-z][a-z0-9+\-.]*:/i', $target) || strpos($target, '//') === 0) {
        return 'user/dashboard.php';
    }

    while (strpos($target, '../') === 0) {
        $target = substr($target, 3);
    }
    while (strpos($target, './') === 0) {
        $target = substr($target, 2);
    }

    return $target !== '' ? $target : 'user/dashboard.php';
}

$post_login_redirect = get_safe_login_redirect_target($_GET['redirect'] ?? $_POST['redirect'] ?? '');

if (is_logged_in()) {
    redirect($post_login_redirect);
}

$error = '';
$email = '';
$password = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '') {
        $error = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address';
    } elseif ($password === '') {
        $error = 'Password is required';
    } else {
        $email_escaped = sanitize($email);
        $query = "SELECT * FROM users WHERE email = '$email_escaped' LIMIT 1";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) == 1) {
            $user = mysqli_fetch_assoc($result);

            if (($user['status'] ?? '') !== 'active') {
                $error = 'Account is not active.';
            } elseif (!password_verify($password, (string)$user['password'])) {
                $error = 'Invalid email or password.';
            } else {
                session_regenerate_id(true);
                unset(
                    $_SESSION['admin_id'], $_SESSION['admin_name'],
                    $_SESSION['worker_id'], $_SESSION['worker_name'],
                    $_SESSION['last_activity']
                );
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                redirect($post_login_redirect);
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>

    <div class="container auth-shell">
        <div class="row justify-content-center">
            <div class="col-lg-5 col-md-7 col-sm-10">
                <div class="auth-card">
                        <div class="text-center mb-4">
                            <span class="auth-kicker"><i class="fas fa-lock"></i> Secure access</span>
                            <h2 class="mt-3 mb-2">Customer Login</h2>
                            <p class="text-muted mb-0">Continue to bookings, notifications, and your account details.</p>
                        </div>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <input type="hidden" name="redirect" value="<?php echo htmlspecialchars($post_login_redirect); ?>">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            <div class="text-end mb-3">
                                <a href="forgot-password.php" class="small">Forgot Password?</a>
                            </div>
                            <button type="submit" class="btn btn-primary w-100">Login</button>
                        </form>
                        
                        <p class="text-center mt-3">
                            Don't have an account? <a href="register.php">Sign up here</a>
                        </p>
                        
                        <hr>
                        
                        <p class="text-center mb-0">
                            <small>
                                Are you a worker? <a href="../worker/login.php">Worker Login</a>
                            </small>
                        </p>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

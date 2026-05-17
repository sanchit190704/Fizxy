<?php
require_once '../config.php';

if (is_worker_logged_in()) {
    redirect('worker/dashboard.php');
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
        $query = "SELECT * FROM workers WHERE email = '$email_escaped' LIMIT 1";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) == 1) {
            $worker = mysqli_fetch_assoc($result);

            if ($worker['status'] == 'pending') {
                $error = 'Your application is pending approval';
            } elseif ($worker['status'] == 'rejected') {
                $error = 'Your application has been rejected';
            } elseif ($worker['status'] == 'blocked') {
                $error = 'Your account has been blocked. Contact admin.';
            } elseif (!password_verify($password, (string)$worker['password'])) {
                $error = 'Invalid email or password.';
            } else {
                session_regenerate_id(true);
                unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['user_id'], $_SESSION['user_name']);
                $_SESSION['worker_id'] = $worker['id'];
                $_SESSION['worker_name'] = $worker['full_name'];
                $_SESSION['last_activity'] = time();
                redirect('worker/dashboard.php');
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
    <title>Worker Login - TaskRabbit</title>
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
                            <span class="auth-kicker"><i class="fas fa-briefcase"></i> Worker access</span>
                            <h2 class="mt-3 mb-2">Worker Login</h2>
                            <p class="text-muted mb-0">Access jobs, earnings, profile updates, and notifications.</p>
                        </div>
                        
                        <?php if($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" action="">
                            <div class="mb-3">
                                <label class="form-label">Email Address</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($email); ?>" required>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Password</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                            </div>
                            <div class="text-end mb-3">
                                <a href="forgot-password.php" class="small">Forgot Password?</a>
                            </div>
                            <button type="submit" class="btn btn-primary w-100 btn-lg">
                                <i class="fas fa-sign-in-alt"></i> Login
                            </button>
                        </form>
                        
                        <hr class="my-4">
                        
                        <p class="text-center mb-0">
                            Need assistance? <a href="../pages/contact.php">Contact support</a>
                        </p>
                        
                        <p class="text-center mt-2">
                            <small>Are you a customer? <a href="../auth/login.php">Customer Login</a></small>
                        </p>
                </div>
            </div>
        </div>
    </div>

    <?php include '../includes/footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

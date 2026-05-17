<?php
require_once '../config.php';

if (is_admin_logged_in()) {
    redirect('admin/dashboard.php');
}

$error = '';
$username = '';
$password = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '') {
        $error = 'Username or email is required';
    } elseif ($password === '') {
        $error = 'Password is required';
    } else {
        $username_escaped = sanitize($username);
        $query = "SELECT * FROM admin WHERE username = '$username_escaped' OR email = '$username_escaped' LIMIT 1";
        $result = mysqli_query($conn, $query);

        if (mysqli_num_rows($result) == 1) {
            $admin = mysqli_fetch_assoc($result);
            if (!password_verify($password, (string)$admin['password'])) {
                $error = 'Invalid username/email or password';
            } else {
                session_regenerate_id(true);
                unset(
                    $_SESSION['user_id'], $_SESSION['user_name'],
                    $_SESSION['worker_id'], $_SESSION['worker_name'],
                    $_SESSION['last_activity']
                );
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['username'];
                redirect('admin/dashboard.php');
            }
        } else {
            $error = 'Invalid username/email or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body class="admin-auth">
    <div class="login-card">
        <div class="card shadow-lg">
            <div class="card-body p-5">
                <div class="text-center mb-4">
                    <i class="fas fa-shield-alt text-danger" style="font-size: 3rem;"></i>
                    <h2 class="mt-3">Admin Login</h2>
                    <p class="text-muted">TaskRabbit Admin Panel</p>
                </div>
                
                <?php if($error): ?>
                    <div class="alert alert-danger"><?php echo $error; ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label class="form-label">Username or Email</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input type="text" name="username" class="form-control" value="<?php echo htmlspecialchars($username); ?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mb-3">
                        <a href="forgot-password.php" class="small text-decoration-none">Forgot Password?</a>
                    </div>
                    <button type="submit" class="btn btn-danger w-100 btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <a href="../index.php" class="text-muted">
                        <i class="fas fa-arrow-left"></i> Back to Home
                    </a>
                </div>
                
                <div class="alert alert-info mt-4 mb-0">
                    <small><strong>Tip:</strong> Use your admin username/email and password.</small>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


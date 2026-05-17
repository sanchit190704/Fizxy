<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$message = '';
$current_password = '';
$new_password = '';
$confirm_password = '';
$admin_id = (int)($_SESSION['admin_id'] ?? 0);

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    $admin = $admin_id > 0 ? get_admin_data($admin_id) : null;

    if (!$admin) {
        $message = '<div class="alert alert-danger">Admin account not found.</div>';
    } elseif ($current_password === '' || $new_password === '' || $confirm_password === '') {
        $message = '<div class="alert alert-danger">All password fields are required.</div>';
    } elseif (!password_verify($current_password, (string)$admin['password'])) {
        $message = '<div class="alert alert-danger">Current password is incorrect.</div>';
    } elseif (strlen($new_password) < 8) {
        $message = '<div class="alert alert-danger">New password must be at least 8 characters long.</div>';
    } elseif ($new_password !== $confirm_password) {
        $message = '<div class="alert alert-danger">New password and confirm password do not match.</div>';
    } elseif (hash_equals($current_password, $new_password)) {
        $message = '<div class="alert alert-danger">New password must be different from the current password.</div>';
    } else {
        $password_hash = sanitize(password_hash($new_password, PASSWORD_BCRYPT));
        $updated = mysqli_query($conn, "UPDATE admin SET password = '$password_hash' WHERE id = $admin_id LIMIT 1");

        if ($updated) {
            $message = '<div class="alert alert-success">Password changed successfully.</div>';
            $current_password = '';
            $new_password = '';
            $confirm_password = '';
        } else {
            $message = '<div class="alert alert-danger">Failed to update password. Please try again.</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - TaskRabbit Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php include 'includes/sidebar.php'; ?>

            <main class="col-md-10 ms-sm-auto px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Change Password</h1>
                </div>

                <div class="row justify-content-center">
                    <div class="col-lg-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0"><i class="fas fa-key me-2"></i>Update Admin Password</h5>
                            </div>
                            <div class="card-body">
                                <?php echo $message; ?>
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label class="form-label">Current Password</label>
                                        <input type="password" name="current_password" class="form-control" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">New Password</label>
                                        <input type="password" name="new_password" class="form-control" minlength="8" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Confirm New Password</label>
                                        <input type="password" name="confirm_password" class="form-control" minlength="8" required>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-save me-1"></i> Update Password
                                        </button>
                                        <a href="dashboard.php" class="btn btn-outline-primary">
                                            <i class="fas fa-arrow-left me-1"></i> Back
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

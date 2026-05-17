<?php
$platform_name = get_platform_name();
$site_logo_url = get_site_logo_url();
$admin_display_name = trim((string)($_SESSION['admin_name'] ?? ''));
if ($admin_display_name === '' && isset($_SESSION['admin_id'])) {
    $admin_id = (int)$_SESSION['admin_id'];
    if ($admin_id > 0) {
        $admin_row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT username, email FROM admin WHERE id = $admin_id LIMIT 1"));
        if ($admin_row) {
            $admin_display_name = trim((string)($admin_row['username'] ?? ''));
            if ($admin_display_name === '') {
                $admin_display_name = trim((string)($admin_row['email'] ?? 'Admin'));
            }
            $_SESSION['admin_name'] = $admin_display_name;
        }
    }
}
if ($admin_display_name === '') {
    $admin_display_name = 'Admin';
}
?>
<header class="navbar navbar-dark sticky-top admin-topbar flex-md-nowrap p-0 shadow">
    <a class="navbar-brand col-md-2 me-0 px-3 admin-brand" href="dashboard.php">
        <?php if ($site_logo_url !== ''): ?>
            <img src="<?php echo htmlspecialchars($site_logo_url); ?>" alt="<?php echo htmlspecialchars($platform_name); ?> logo" class="admin-brand-logo">
        <?php else: ?>
            <i class="fas fa-tasks"></i>
        <?php endif; ?>
        <span><?php echo htmlspecialchars($platform_name); ?> Admin</span>
    </a>
    <button class="navbar-toggler position-absolute d-md-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#sidebarMenu">
        <span class="navbar-toggler-icon"></span>
    </button>
    <div class="admin-topbar-actions">
        <div class="dropdown admin-user-dropdown">
            <button class="btn admin-user-link dropdown-toggle px-3" type="button" id="adminUserMenu" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="admin-user-label">
                    <i class="fas fa-user-circle"></i> <?php echo htmlspecialchars($admin_display_name); ?>
                </span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end admin-user-menu" aria-labelledby="adminUserMenu">
                <li><a class="dropdown-item" href="change-password.php"><i class="fas fa-key"></i> Change Password</a></li>
                <li><a class="dropdown-item" href="settings.php"><i class="fas fa-cog"></i> Settings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="../auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
            </ul>
        </div>
    </div>
</header>

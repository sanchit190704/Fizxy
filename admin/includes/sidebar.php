<?php
$platform_name = get_platform_name();
$site_logo_url = get_site_logo_url();
?>
<nav id="sidebarMenu" class="col-md-2 d-md-block sidebar admin-sidebar">
    <div class="position-sticky pt-3">
        <div class="admin-sidebar-brand mx-3 mb-3">
            <a href="dashboard.php" class="admin-sidebar-brand-link">
                <span class="admin-sidebar-brand-mark">
                    <?php if ($site_logo_url !== ''): ?>
                        <img src="<?php echo htmlspecialchars($site_logo_url); ?>" alt="<?php echo htmlspecialchars($platform_name); ?> logo" class="admin-sidebar-logo">
                    <?php else: ?>
                        <i class="fas fa-tasks"></i>
                    <?php endif; ?>
                </span>
                <span class="admin-sidebar-brand-text">
                    <strong><?php echo htmlspecialchars($platform_name); ?></strong>
                    <small>Admin Panel</small>
                </span>
            </a>
        </div>

        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="fas fa-home"></i> Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-categories.php' ? 'active' : ''; ?>" href="manage-categories.php">
                    <i class="fas fa-list"></i> Categories
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-services.php' ? 'active' : ''; ?>" href="manage-services.php">
                    <i class="fas fa-concierge-bell"></i> Services
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-workers.php' ? 'active' : ''; ?>" href="manage-workers.php">
                    <i class="fas fa-user-tie"></i> Workers
                    <?php
                    $pending_count = mysqli_fetch_assoc(mysqli_query($GLOBALS['conn'], "SELECT COUNT(*) as count FROM workers WHERE status = 'pending'"))['count'];
                    if($pending_count > 0):
                    ?>
                    <span class="badge bg-warning rounded-pill ms-auto"><?php echo $pending_count; ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-bookings.php' ? 'active' : ''; ?>" href="manage-bookings.php">
                    <i class="fas fa-calendar-check"></i> Bookings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-offers.php' ? 'active' : ''; ?>" href="manage-offers.php">
                    <i class="fas fa-tags"></i> Offers & Coupons
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage-users.php' ? 'active' : ''; ?>" href="manage-users.php">
                    <i class="fas fa-users"></i> Users
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Reports</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'revenue-report.php' ? 'active' : ''; ?>" href="revenue-report.php">
                    <i class="fas fa-chart-line"></i> Revenue Report
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'booking-analytics.php' ? 'active' : ''; ?>" href="booking-analytics.php">
                    <i class="fas fa-chart-bar"></i> Booking Analytics
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'payout-management.php' ? 'active' : ''; ?>" href="payout-management.php">
                    <i class="fas fa-money-bill-wave"></i> Payout Management
                </a>
            </li>
        </ul>

        <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mt-4 mb-1 text-muted">
            <span>Settings</span>
        </h6>
        <ul class="nav flex-column mb-2">
            <li class="nav-item">
                <a class="nav-link" href="../index.php" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-store"></i> Consumer Page
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" href="../worker/login.php" target="_blank" rel="noopener noreferrer">
                    <i class="fas fa-hard-hat"></i> Worker Page
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>" href="settings.php">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link text-danger" href="../auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </li>
        </ul>
    </div>
</nav>

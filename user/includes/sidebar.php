<?php
if (!isset($user)) {
    return;
}

$active_page = $active_page ?? '';
?>
<aside class="user-sidebar">
    <div class="user-profile-card">
        <div class="user-avatar"><?php echo strtoupper(substr($user['full_name'], 0, 1)); ?></div>
        <h6><?php echo htmlspecialchars($user['full_name']); ?></h6>
        <small><?php echo htmlspecialchars($user['email']); ?></small>
    </div>

    <nav class="user-menu">
        <a class="user-menu-link <?php echo $active_page === 'dashboard' ? 'active' : ''; ?>" href="<?php echo app_url('user/dashboard.php'); ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>
        <a class="user-menu-link <?php echo $active_page === 'bookings' ? 'active' : ''; ?>" href="<?php echo app_url('user/bookings.php'); ?>">
            <i class="fas fa-calendar-check"></i>
            <span>My Bookings</span>
        </a>
        <a class="user-menu-link" href="<?php echo app_url('pages/services.php'); ?>">
            <i class="fas fa-concierge-bell"></i>
            <span>Browse Services</span>
        </a>
        <a class="user-menu-link <?php echo $active_page === 'profile' ? 'active' : ''; ?>" href="<?php echo app_url('user/profile.php'); ?>">
            <i class="fas fa-user"></i>
            <span>My Profile</span>
        </a>
        <a class="user-menu-link <?php echo $active_page === 'settings' ? 'active' : ''; ?>" href="<?php echo app_url('user/settings.php'); ?>">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
        <a class="user-menu-link logout" href="<?php echo app_url('auth/logout.php'); ?>">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
</aside>

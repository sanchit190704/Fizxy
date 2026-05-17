<?php
$platform_name = get_platform_name();
$site_logo_url = get_site_logo_url();
$dark_mode_enabled = false;
$user_unread_notifications = 0;
$current_path = trim(str_replace('\\', '/', parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? ''), '/');
$current_file = basename($current_path);

if (is_logged_in()) {
    ensure_user_preference_columns();
    ensure_notifications_table();
    $nav_user = get_user_data($_SESSION['user_id']);
    $dark_mode_enabled = !empty($nav_user['dark_mode']);
    $user_id = (int)$_SESSION['user_id'];
    $unread_result = mysqli_query($conn, "SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = $user_id AND is_read = 0");
    if ($unread_result) {
        $unread_row = mysqli_fetch_assoc($unread_result);
        $user_unread_notifications = (int)($unread_row['unread_count'] ?? 0);
    }
} elseif (is_worker_logged_in()) {
    ensure_worker_preference_columns();
    $nav_worker = get_worker_data($_SESSION['worker_id']);
    $dark_mode_enabled = !empty($nav_worker['dark_mode']);
}

$is_active = static function (array $needles) use ($current_path, $current_file): string {
    foreach ($needles as $needle) {
        if ($needle === $current_file || strpos($current_path, trim($needle, '/')) !== false) {
            return 'active';
        }
    }
    return '';
};
?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.body.classList.toggle('dark-mode', <?php echo $dark_mode_enabled ? 'true' : 'false'; ?>);
});
</script>
<div class="site-loader" aria-hidden="true">
    <div class="site-loader__inner">
        <div class="loader-animation">
            <div class="loader-ring"></div>
            <div class="loader-ring delay-1"></div>
            <div class="loader-ring delay-2"></div>
            <i class="fas fa-sparkles loader-icon"></i>
        </div>
        <span>Discovering services nearby...</span>

    </div>
</div>
<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container">
        <a class="navbar-brand" href="<?php echo app_url('index.php'); ?>">
            <?php if ($site_logo_url !== ''): ?>
                <img src="<?php echo htmlspecialchars($site_logo_url); ?>" alt="<?php echo htmlspecialchars($platform_name); ?> logo" class="site-brand-logo">
            <?php else: ?>
                <i class="fas fa-sparkles"></i>
            <?php endif; ?>
            <span><?php echo htmlspecialchars($platform_name); ?></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#siteNav" aria-controls="siteNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="siteNav">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?php echo $is_active(['index.php']); ?>" href="<?php echo app_url('index.php'); ?>">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $is_active(['services.php']); ?>" href="<?php echo app_url('pages/services.php'); ?>">Services</a>
                </li>


                <li class="nav-item">
                    <a class="nav-link nav-pill" href="<?php echo app_url('worker/login.php'); ?>">Worker Login</a>
                </li>
                <?php if (is_logged_in()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle <?php echo $is_active(['dashboard.php', 'bookings.php', 'notifications.php', 'profile.php', 'settings.php']); ?>" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-circle"></i> My Account
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo app_url('user/dashboard.php'); ?>">Dashboard</a></li>
                            <li><a class="dropdown-item" href="<?php echo app_url('user/bookings.php'); ?>">My Bookings</a></li>
                            <li><a class="dropdown-item" href="<?php echo app_url('user/notifications.php'); ?>">Notifications</a></li>
                            <li><a class="dropdown-item" href="<?php echo app_url('user/profile.php'); ?>">My Profile</a></li>
                            <li><a class="dropdown-item" href="<?php echo app_url('user/settings.php'); ?>">Settings</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?php echo app_url('auth/logout.php'); ?>">Logout</a></li>
                        </ul>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link nav-notification-link" href="<?php echo app_url('user/notifications.php'); ?>" title="Notifications" aria-label="Notifications">
                            <i class="fas fa-bell"></i>
                            <?php if ($user_unread_notifications > 0): ?>
                                <span class="nav-notification-dot"></span>
                            <?php endif; ?>
                        </a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo app_url('auth/login.php'); ?>">Customer Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-primary ms-lg-2" href="<?php echo app_url('auth/register.php'); ?>">Get Started</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<!-- Fixed Cart Button -->
<div id="cart-fab" class="cart-fab">
    <a href="<?php echo app_url('booking/checkout.php'); ?>" class="cart-link" aria-label="View Cart (0 items)">
        <i class="fas fa-shopping-cart"></i>
        <span class="cart-badge"><?php 
        $cart_count = 0;
        if (isset($_SESSION['booking_cart']) && is_array($_SESSION['booking_cart'])) {
            $cart_count = count(array_filter(array_map('intval', $_SESSION['booking_cart']), fn($id) => $id > 0));
        }
        echo $cart_count ?: 0; 
        ?></span>
    </a>
</div>

<?php
$platform_name = get_platform_name();
$site_logo_url = get_site_logo_url();
?>
<footer class="footer">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-4">
                <div data-reveal>
                    <h5 class="footer-brand">
                        <?php if ($site_logo_url !== ''): ?>
                            <img src="<?php echo htmlspecialchars($site_logo_url); ?>" alt="<?php echo htmlspecialchars($platform_name); ?> logo" class="footer-brand-logo">
                        <?php else: ?>
                            <i class="fas fa-sparkles"></i>
                        <?php endif; ?>
                        <span><?php echo htmlspecialchars($platform_name); ?></span>
                    </h5>
                    <p class="text-muted mt-3 mb-4">A cleaner local-services platform built to convert more visits into real bookings with clear service details, stronger trust signals, and faster checkout paths.</p>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-sm-6 col-lg-2">
                <div data-reveal>
                    <h6 class="fw-bold mb-3">Explore</h6>
                    <ul class="footer-links mobile-grid-list">
                        <li><a href="<?php echo app_url('index.php'); ?>">Home</a></li>
                        <li><a href="<?php echo app_url('pages/services.php'); ?>">Services</a></li>
                        <li><a href="<?php echo app_url('pages/about.php'); ?>">About</a></li>
                        <li><a href="<?php echo app_url('pages/contact.php'); ?>">Contact</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-2">
                <div data-reveal>
                    <h6 class="fw-bold mb-3">Customers</h6>
                    <ul class="footer-links mobile-grid-list">
                        <li><a href="<?php echo app_url('auth/register.php'); ?>">Create Account</a></li>
                        <li><a href="<?php echo app_url('auth/login.php'); ?>">Login</a></li>
                        <li><a href="<?php echo app_url('pages/services.php'); ?>">View Details</a></li>
                        <li><a href="<?php echo app_url('pages/contact.php'); ?>">Get Support</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-2">
                <div data-reveal>
                    <h6 class="fw-bold mb-3">Workers</h6>
                    <ul class="footer-links mobile-grid-list">
                        <li><a href="<?php echo app_url('worker/login.php'); ?>">Worker Login</a></li>
                        <li><a href="<?php echo app_url('worker/forgot-password.php'); ?>">Reset Password</a></li>
                        <li><a href="<?php echo app_url('pages/contact.php'); ?>">Partner Support</a></li>
                        <li><a href="<?php echo app_url('pages/about.php'); ?>">Why Join</a></li>
                    </ul>
                </div>
            </div>
            <div class="col-sm-6 col-lg-2">
                <div data-reveal>
                    <h6 class="fw-bold mb-3">Confidence</h6>
                    <ul class="footer-links mobile-grid-list">
                        <li><a href="<?php echo app_url('pages/services.php'); ?>">Verified Services</a></li>
                        <li><a href="<?php echo app_url('pages/contact.php'); ?>">Contact Team</a></li>
                        <li><a href="<?php echo app_url('auth/forgot-password.php'); ?>">Account Help</a></li>
                        <li><a href="<?php echo app_url('pages/about.php'); ?>">Platform Story</a></li>
                    </ul>
                </div>
            </div>
        </div>
        <hr class="border-secondary-subtle my-4">
        <div class="row gy-2 align-items-center">
            <div class="col-md-6">
                <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($platform_name); ?>. Clean bookings, faster decisions, better service experience.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <p class="text-muted mb-0">Built for mobile-first service discovery and conversion.</p>
            </div>
        </div>
    </div>
</footer>
<script src="<?php echo app_url('assets/js/site.js'); ?>"></script>

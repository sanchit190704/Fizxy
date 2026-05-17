<?php
require_once '../config.php';

$selected_service = trim((string)($_GET['service'] ?? ''));
$success = '';
$error = '';
$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$service_interest = trim((string)($_POST['service_interest'] ?? $selected_service));
$message = trim((string)($_POST['message'] ?? ''));

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if ($name === '' || $email === '' || $message === '') {
        $error = 'Name, email, and message are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $success = 'Thanks. Your message is ready for follow-up. You can wire this form to email or storage next.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - <?php echo htmlspecialchars(get_platform_name()); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="page-hero">
        <div class="container">
            <div class="glass-panel page-hero-card" data-reveal>
                <span class="section-kicker"><i class="fas fa-envelope-open-text"></i> Contact the team</span>
                <h1 class="section-title">A cleaner contact page for support, orders, and custom service requests.</h1>
                <p class="section-copy mb-0">Use this page when customers need help before ordering, want pricing guidance, or need a custom requirement handled outside the standard booking flow.</p>
            </div>
        </div>
    </section>

    <section class="page-section pt-0">
        <div class="container">
            <div class="contact-grid">
                <div class="contact-card" data-reveal>
                    <span class="section-kicker"><i class="fas fa-paper-plane"></i> Send message</span>
                    <h2 class="h3 fw-bold mt-3">Tell us what you need.</h2>

                    <?php if ($error): ?>
                        <div class="alert alert-danger mt-3"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                        <div class="alert alert-success mt-3"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>

                    <form method="post" class="row g-3 mt-1">
                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" value="<?php echo htmlspecialchars($name); ?>" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($email); ?>" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" value="<?php echo htmlspecialchars($phone); ?>" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Service Interest</label>
                            <input type="text" name="service_interest" value="<?php echo htmlspecialchars($service_interest); ?>" class="form-control" placeholder="e.g. Deep Cleaning">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Message</label>
                            <textarea name="message" class="form-control" required><?php echo htmlspecialchars($message); ?></textarea>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-primary">Send Inquiry</button>
                        </div>
                    </form>
                </div>

                <div class="d-grid gap-4">
                    <div class="contact-card" data-reveal>
                        <span class="section-kicker"><i class="fas fa-headset"></i> Contact options</span>
                        <ul class="contact-list mt-3">
                            <li>
                                <div class="service-icon mb-0"><i class="fas fa-phone-volume"></i></div>
                                <div>
                                    <strong>Sales and service help</strong>
                                    <div class="text-muted">Use this form to ask about services, pricing, or custom job scope.</div>
                                </div>
                            </li>
                            <li>
                                <div class="service-icon mb-0"><i class="fas fa-user-shield"></i></div>
                                <div>
                                    <strong>Account assistance</strong>
                                    <div class="text-muted">Login and reset flows now match the same clean style as the rest of the public site.</div>
                                </div>
                            </li>
                            <li>
                                <div class="service-icon mb-0"><i class="fas fa-bolt"></i></div>
                                <div>
                                    <strong>Fast response path</strong>
                                    <div class="text-muted">For customers who are not ready to checkout yet, this page acts as the alternate conversion route.</div>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="cta-panel" data-reveal>
                        <span class="section-kicker" style="background: rgba(255,255,255,0.12); color: #fff;"><i class="fas fa-arrow-right"></i> Or continue browsing</span>
                        <h2 class="h3 fw-bold text-white mt-3">Want to compare options first?</h2>
                        <p class="mb-3">Browse service cards, open detail pages, then return here only if you need assistance.</p>
                        <div class="d-grid gap-2">
                            <a href="services.php" class="btn btn-light fw-bold">View Services</a>
                            <a href="about.php" class="btn btn-outline-light fw-bold">About the Platform</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

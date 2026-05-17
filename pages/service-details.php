<?php
require_once '../config.php';

$service_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$service_query = "
    SELECT s.*, c.name AS category_name, c.icon AS category_icon
    FROM services s
    JOIN categories c ON s.category_id = c.id
    WHERE s.id = $service_id AND s.status = 'active'
";
$service_result = mysqli_query($conn, $service_query);

if (!$service_result || mysqli_num_rows($service_result) === 0) {
    redirect('pages/services.php');
}

$service = mysqli_fetch_assoc($service_result);
$estimated_total = round(((float)$service['price']) * 1.18, 2);
$service_tips = [
    'Share access instructions early so the worker reaches you without delay.',
    'Keep the service area clear 10 to 15 minutes before the appointment.',
    'Use the contact page for special requests before confirming large jobs.',
    'Review the included features first so expectations stay aligned.'
];
$featured_tip = $service_tips[array_rand($service_tips)];
$service_features = [
    'Transparent service pricing',
    'Verified service professional',
    'Mobile-friendly order process',
    'Support available through contact channel'
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['proceed_checkout'])) {
    if (!is_logged_in()) {
        redirect('auth/login.php?redirect=pages/service-details.php?id=' . $service_id);
    }

    if (!isset($_SESSION['booking_cart']) || !is_array($_SESSION['booking_cart'])) {
        $_SESSION['booking_cart'] = [];
    }

    $cart_ids = array_values(array_unique(array_filter(array_map('intval', $_SESSION['booking_cart']), static function ($id) {
        return $id > 0;
    })));
    if (!in_array($service_id, $cart_ids, true)) {
        $cart_ids[] = $service_id;
    }

    $_SESSION['booking_cart'] = $cart_ids;
    $_SESSION['booking_data'] = ['service_id' => $service_id];

    redirect('booking/checkout.php');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($service['name']); ?> - <?php echo htmlspecialchars(get_platform_name()); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<main>
    <section class="page-hero">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-8" data-reveal>
                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb mb-4">
                            <li class="breadcrumb-item"><a href="../index.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="services.php">Services</a></li>
                            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($service['name']); ?></li>
                        </ol>
                    </nav>

                    <div class="glass-panel page-hero-card">
                        <div class="d-flex flex-wrap align-items-center gap-3 mb-4">
                            <div class="detail-icon mb-0"><i class="<?php echo htmlspecialchars($service['category_icon']); ?>"></i></div>
                            <div>
                                <span class="service-chip"><?php echo htmlspecialchars($service['category_name']); ?></span>
                                <h1 class="section-title mb-0 mt-2"><?php echo htmlspecialchars($service['name']); ?></h1>
                            </div>
                        </div>

                        <p class="section-copy"><?php echo nl2br(htmlspecialchars((string)$service['description'])); ?></p>

                        <div class="row g-3 mt-2">
                            <div class="col-md-4">
                                <div class="detail-stat">
                                    <div class="service-icon mb-0"><i class="fas fa-rupee-sign"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Base price</small>
                                        <strong><?php echo format_price($service['price']); ?></strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="detail-stat">
                                    <div class="service-icon mb-0"><i class="far fa-clock"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Duration</small>
                                        <strong><?php echo htmlspecialchars($service['duration']); ?></strong>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="detail-stat">
                                    <div class="service-icon mb-0"><i class="fas fa-star"></i></div>
                                    <div>
                                        <small class="text-muted d-block">Customer rating</small>
                                        <strong>4.8 / 5</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4" data-reveal>
                    <aside class="detail-panel sticky-top" style="top: 110px;">
                        <h2 class="h4 fw-bold">Ready to take action?</h2>
                        <p class="text-muted">Use the primary action to order this service or reach out for a custom requirement first.</p>
                        <div class="d-grid gap-2 mb-4">
                            <?php if (is_logged_in()): ?>
                                <form method="post">
                                    <button type="submit" name="proceed_checkout" class="btn btn-primary w-100">Order This Service</button>
                                </form>
                            <?php else: ?>
                                <a href="../auth/login.php?redirect=pages/service-details.php?id=<?php echo $service_id; ?>" class="btn btn-primary">Login to Order</a>
                            <?php endif; ?>
                        </div>

                        <div class="info-row">
                            <span>Estimated total with taxes</span>
                            <strong><?php echo format_price($estimated_total); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Service category</span>
                            <strong><?php echo htmlspecialchars($service['category_name']); ?></strong>
                        </div>
                        <div class="info-row">
                            <span>Coverage</span>
                            <strong>Verified and supported</strong>
                        </div>
                        <div class="info-row">
                            <span>Best next step</span>
                            <strong>View details, then order</strong>
                        </div>

                        <div class="contact-card mt-4">
                            <small class="section-kicker"><i class="fas fa-lightbulb"></i> Pro tip</small>
                            <p class="mb-0 mt-3"><?php echo htmlspecialchars($featured_tip); ?></p>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </section>

    <section class="page-section pt-0">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-7" data-reveal>
                    <div class="detail-panel">
                        <span class="section-kicker"><i class="fas fa-list-check"></i> Included features</span>
                        <h2 class="h3 fw-bold mt-3">What customers can expect</h2>
                        <ul class="detail-list mt-4">
                            <?php foreach ($service_features as $feature): ?>
                                <li>
                                    <i class="fas fa-check-circle text-success mt-1"></i>
                                    <span><?php echo htmlspecialchars($feature); ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <div class="col-lg-5" data-reveal>
                    <div class="detail-panel">
                        <span class="section-kicker"><i class="fas fa-phone-volume"></i> Need help before ordering?</span>
                        <h2 class="h3 fw-bold mt-3">Talk to the team first.</h2>
                        <p class="text-muted">For larger jobs, urgent requests, or custom requirements, use the contact page. The UI now supports both self-serve ordering and assisted conversion.</p>
                        <div class="d-grid gap-2">
                            <a href="services.php" class="btn btn-outline-primary">View More Services</a>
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

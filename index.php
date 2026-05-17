<?php
require_once 'config.php';

$categories = [];
$categories_result = mysqli_query($conn, "SELECT * FROM categories WHERE status = 'active' ORDER BY name LIMIT 8");
if ($categories_result instanceof mysqli_result) {
    while ($row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $row;
    }
}

$services = [];
$services_result = mysqli_query(
    $conn,
    "SELECT s.*, c.name AS category_name, c.icon AS category_icon
     FROM services s
     JOIN categories c ON s.category_id = c.id
     WHERE s.status = 'active'
     ORDER BY s.created_at DESC
     LIMIT 6"
);
if ($services_result instanceof mysqli_result) {
    while ($row = mysqli_fetch_assoc($services_result)) {
        $services[] = $row;
    }
}

$hero_title = get_ui_setting('hero_title', 'Book trusted local services with a cleaner, faster experience.');
$hero_subtitle = get_ui_setting('hero_subtitle', 'Compare transparent pricing, view service details, and place orders from a polished mobile-first experience.');
$trust_workers = (int) get_ui_setting('trust_workers', 10000);
$trust_jobs = (int) get_ui_setting('trust_jobs', 50000);
$trust_rating = (string) get_ui_setting('trust_rating', '4.8');
$top_categories = array_slice($categories, 0, 4);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(get_platform_name()); ?> - Modern Local Services</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main>
    <section class="page-section hero-shell">
        <div class="container">
            <div class="row g-4 align-items-center">
                <div class="col-lg-6" data-reveal>
                    <span class="section-kicker"><i class="fas fa-bolt"></i> Premium local service experience</span>
                    <h1 class="hero-title"><?php echo htmlspecialchars($hero_title); ?></h1>
                    <p class="hero-lead"><?php echo htmlspecialchars($hero_subtitle); ?></p>

                    <form action="pages/services.php" method="get" class="glass-panel hero-search">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-5">
                                <input type="text" name="search" class="form-control" placeholder="Search AC repair, cleaning, plumbing...">
                            </div>
                            <div class="col-md-4">
                                <select class="form-select" name="sort">
                                    <option value="">Top services first</option>
                                    <option value="price_low">Lowest price</option>
                                    <option value="price_high">Highest price</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-grid">
                                <button type="submit" class="btn btn-primary">Explore</button>
                            </div>
                        </div>
                    </form>

                    <?php if (!empty($top_categories)): ?>
                        <div class="hero-chip-row mt-3">
                            <?php foreach ($top_categories as $category): ?>
                                <a href="pages/services.php?category=<?php echo (int)$category['id']; ?>" class="hero-chip">
                                    <i class="<?php echo htmlspecialchars($category['icon']); ?>"></i>
                                    <span><?php echo htmlspecialchars($category['name']); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="metric-grid">
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($trust_workers); ?>+</div>
                            <div class="metric-label">Verified workers</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value"><?php echo number_format($trust_jobs); ?>+</div>
                            <div class="metric-label">Completed bookings</div>
                        </div>
                        <div class="metric-card">
                            <div class="metric-value"><?php echo htmlspecialchars($trust_rating); ?>/5</div>
                            <div class="metric-label">Average rating</div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6" data-reveal>
                    <div class="hero-visual">
                        <div class="row g-3">
                            <div class="col-7">
                                <div class="visual-card tall d-flex flex-column justify-content-end">
                                    <span class="section-kicker mb-3"><i class="fas fa-shield-halved"></i> Trusted booking flow</span>
                                    <h3 class="fw-bold mb-2">Service details now lead the decision, not generic CTAs.</h3>
                                    <p class="text-muted mb-0">Pricing, features, benefits, and next actions stay clear on mobile and desktop.</p>
                                </div>
                            </div>
                            <div class="col-5">
                                <div class="visual-card mb-3 d-flex flex-column justify-content-center">
                                    <strong>View Details first</strong>
                                    <span class="text-muted">Cleaner path from listing to conversion.</span>
                                </div>
                                <div class="visual-card d-flex flex-column justify-content-center">
                                    <strong>High contrast UI</strong>
                                    <span class="text-muted">Modern surfaces, stronger hierarchy, better readability.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="page-section pt-0">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4" data-reveal>
                    <article class="feature-card">
                        <div class="feature-icon"><i class="fas fa-compass"></i></div>
                        <h3 class="h4 fw-bold">Faster discovery</h3>
                        <p class="text-muted mb-0">The refreshed layout gets users from homepage to service details with fewer dead ends and stronger visual hierarchy.</p>
                    </article>
                </div>
                <div class="col-lg-4" data-reveal>
                    <article class="feature-card">
                        <div class="feature-icon"><i class="fas fa-mobile-screen-button"></i></div>
                        <h3 class="h4 fw-bold">Mobile-first structure</h3>
                        <p class="text-muted mb-0">Cards, filters, sections, buttons, and spacing now adapt cleanly across phone, tablet, and desktop.</p>
                    </article>
                </div>
                <div class="col-lg-4" data-reveal>
                    <article class="feature-card">
                        <div class="feature-icon"><i class="fas fa-chart-line"></i></div>
                        <h3 class="h4 fw-bold">Conversion-focused UI</h3>
                        <p class="text-muted mb-0">Every primary action now pushes users toward service detail pages, contact, and booking instead of weak placeholder buttons.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section id="categories" class="page-section">
        <div class="container">
            <div class="section-heading" data-reveal>
                <span class="section-kicker"><i class="fas fa-table-cells-large"></i> Popular categories</span>
                <h2 class="section-title">Browse by what customers actually need most.</h2>
                <p class="section-copy mb-0">The category section now feels like a marketplace entry point instead of filler. Each card is touch-friendly and visually consistent.</p>
            </div>
            <div class="row g-4">
                <?php foreach ($categories as $category): ?>
                    <div class="col-lg-3 col-md-6" data-reveal>
                        <a href="pages/services.php?category=<?php echo (int)$category['id']; ?>" class="category-card">
                            <div class="category-icon"><i class="<?php echo htmlspecialchars($category['icon']); ?>"></i></div>
                            <h3 class="h5 fw-bold"><?php echo htmlspecialchars($category['name']); ?></h3>
                            <p class="text-muted mb-0"><?php echo htmlspecialchars(substr((string)$category['description'], 0, 110)); ?></p>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="page-section">
        <div class="container">
            <div class="section-heading" data-reveal>
                <span class="section-kicker"><i class="fas fa-fire"></i> Most booked services</span>
                <h2 class="section-title">Modern service cards with real details and stronger CTAs.</h2>
                <p class="section-copy mb-0">All public service actions now lead with “View Details” so customers understand the offer before they order.</p>
            </div>
            <div class="row g-4">
                <?php foreach ($services as $service): ?>
                    <div class="col-lg-4 col-md-6" data-reveal>
                        <article class="service-card">
                            <div class="d-flex justify-content-between align-items-start gap-3">
                                <span class="service-chip"><i class="fas fa-layer-group"></i> <?php echo htmlspecialchars($service['category_name']); ?></span>
                                <strong><?php echo format_price($service['price']); ?></strong>
                            </div>
                            <h3 class="h4 fw-bold mt-3"><?php echo htmlspecialchars($service['name']); ?></h3>
                            <p class="text-muted"><?php echo htmlspecialchars(substr((string)$service['description'], 0, 130)); ?></p>
                            <div class="service-meta">
                                <span><i class="far fa-clock"></i> <?php echo htmlspecialchars($service['duration']); ?></span>
                                <span><i class="fas fa-shield-halved"></i> Verified worker</span>
                                <span><i class="fas fa-tags"></i> Transparent pricing</span>
                                <span><i class="fas fa-phone-volume"></i> Easy support</span>
                            </div>
                                <div class="d-grid gap-2">
                                <a href="pages/service-details.php?id=<?php echo (int)$service['id']; ?>" class="btn btn-primary">View Details</a>
                                <a href="booking/checkout.php?add_service_id=<?php echo (int)$service['id']; ?>" class="btn btn-outline-success add-to-cart-btn">
                                    <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                </a>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="page-section">
        <div class="container">
            <div class="section-heading" data-reveal>
                <span class="section-kicker"><i class="fas fa-route"></i> How it works</span>
                <h2 class="section-title">A cleaner flow from discovery to checkout.</h2>
            </div>
            <div class="row g-4">
                <div class="col-lg-4" data-reveal>
                    <article class="feature-card">
                        <div class="step-badge">1</div>
                        <h3 class="h4 fw-bold">Pick a service</h3>
                        <p class="text-muted mb-0">Search by category or jump straight into the service list with mobile-friendly filters and stronger card structure.</p>
                    </article>
                </div>
                <div class="col-lg-4" data-reveal>
                    <article class="feature-card">
                        <div class="step-badge">2</div>
                        <h3 class="h4 fw-bold">Review details</h3>
                        <p class="text-muted mb-0">Open a dedicated detail page to review description, price, features, estimated cost, and the best next action.</p>
                    </article>
                </div>
                <div class="col-lg-4" data-reveal>
                    <article class="feature-card">
                        <div class="step-badge">3</div>
                        <h3 class="h4 fw-bold">Order with confidence</h3>
                        <p class="text-muted mb-0">Proceed to booking or contact support, all inside a layout designed for clarity, trust, and higher conversion.</p>
                    </article>
                </div>
            </div>
        </div>
    </section>

    <section class="page-section pt-0">
        <div class="container">
            <div class="cta-panel" data-reveal>
                <div class="row g-4 align-items-center">
                    <div class="col-lg-8">
                        <span class="section-kicker" style="background: rgba(255,255,255,0.12); color: #fff;"><i class="fas fa-rocket"></i> Ready to book</span>
                        <h2 class="section-title text-white mb-3">Explore details first, then order faster.</h2>
                        <p class="mb-0">The new direction focuses on cleaner layouts, better mobile behavior, and stronger calls to action that move customers toward booking instead of distraction.</p>
                    </div>
                    <div class="col-lg-4 d-grid gap-2">
                        <a href="pages/services.php" class="btn btn-light fw-bold">Browse Services</a>
                        <a href="pages/contact.php" class="btn btn-outline-light fw-bold">Contact Us</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

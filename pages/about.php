<?php
require_once '../config.php';

$stats = [
    ['icon' => 'fas fa-users', 'value' => number_format((int)get_ui_setting('trust_workers', 10000)) . '+', 'label' => 'verified workers'],
    ['icon' => 'fas fa-clipboard-check', 'value' => number_format((int)get_ui_setting('trust_jobs', 50000)) . '+', 'label' => 'completed jobs'],
    ['icon' => 'fas fa-star', 'value' => htmlspecialchars((string)get_ui_setting('trust_rating', '4.8')) . '/5', 'label' => 'average rating'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About - <?php echo htmlspecialchars(get_platform_name()); ?></title>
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
                <span class="section-kicker"><i class="fas fa-circle-info"></i> About the platform</span>
                <h1 class="section-title">A service marketplace redesigned to feel modern, trustworthy, and fast.</h1>
                <p class="section-copy mb-0">The platform focuses on clear service discovery, better mobile conversion, stronger detail pages, and a more consistent experience across the public site and customer journey.</p>
            </div>
        </div>
    </section>

    <section class="page-section pt-0">
        <div class="container">
            <div class="row g-4">
                <?php foreach ($stats as $stat): ?>
                    <div class="col-md-4" data-reveal>
                        <article class="feature-card text-center">
                            <div class="feature-icon mx-auto"><i class="<?php echo $stat['icon']; ?>"></i></div>
                            <h2 class="section-title h2 mb-2"><?php echo $stat['value']; ?></h2>
                            <p class="text-muted mb-0"><?php echo $stat['label']; ?></p>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="page-section">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-6" data-reveal>
                    <article class="detail-panel h-100">
                        <span class="section-kicker"><i class="fas fa-bullseye"></i> Our mission</span>
                        <h2 class="h3 fw-bold mt-3">Make local service booking feel premium instead of patchy.</h2>
                        <p class="text-muted mb-0">We focus on reducing friction between discovery and booking. Cleaner information architecture, modern visuals, and stronger service-detail pages help customers act with confidence.</p>
                    </article>
                </div>
                <div class="col-lg-6" data-reveal>
                    <article class="detail-panel h-100">
                        <span class="section-kicker"><i class="fas fa-layer-group"></i> What changed</span>
                        <h2 class="h3 fw-bold mt-3">From generic layout to a conversion-focused experience.</h2>
                        <p class="text-muted mb-0">The redesigned public site now uses clearer hierarchy, stronger typography, better contrast, modern cards, more purposeful CTAs, and a mobile-first layout that stays consistent across pages.</p>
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
                        <span class="section-kicker" style="background: rgba(255,255,255,0.12); color: #fff;"><i class="fas fa-people-group"></i> Next step</span>
                        <h2 class="section-title text-white mb-3">See how the new structure works in real booking flows.</h2>
                        <p class="mb-0">Browse services, review the upgraded detail pages, or contact the team for custom requirements and larger orders.</p>
                    </div>
                    <div class="col-lg-4 d-grid gap-2">
                        <a href="services.php" class="btn btn-light fw-bold">View Services</a>
                        <a href="contact.php" class="btn btn-outline-light fw-bold">Contact Us</a>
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

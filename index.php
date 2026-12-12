<?php
require_once __DIR__ . '/config.php';

$categories = $conn->query("SELECT id, name, icon FROM categories WHERE status = 'active' ORDER BY name LIMIT 8");
$services = $conn->query("SELECT s.id, s.name, s.price, s.duration, c.name AS category_name, c.icon
    FROM services s JOIN categories c ON c.id = s.category_id
    WHERE s.status = 'active' AND c.status = 'active' ORDER BY s.id LIMIT 6");

function fixzy_home_text($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Compare local services, see prices and book help for everyday jobs with Fixzy.">
<title>Fixzy | Book local services</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/fixzy-home.css">
</head>
<body class="fixzy-home">
<a class="visually-hidden-focusable" href="#main">Skip to content</a>
<?php require __DIR__ . '/includes/navbar.php'; ?>
<main id="main">
    <section class="fixzy-hero" aria-labelledby="hero-title">
        <div class="container fixzy-hero-grid">
            <div>
                <p class="fixzy-kicker">Local services marketplace</p>
                <h1 id="hero-title">Good help is closer than you think.</h1>
                <p class="fixzy-intro">Find local help for everyday jobs. See what each service costs, choose a time, and track your booking in Fixzy.</p>
                <form class="fixzy-search" action="pages/services.php" method="get" role="search">
                    <label for="hero-search" class="visually-hidden">Search services</label>
                    <input id="hero-search" name="q" type="search" maxlength="100" placeholder="What do you need help with?">
                    <button type="submit" class="fixzy-button">Find services</button>
                </form>
            </div>
            <div class="fixzy-hero-art">
                <div class="fixzy-job-example">
                    <span class="fixzy-icon"><i class="fa-solid fa-screwdriver-wrench" aria-hidden="true"></i></span>
                    <p class="fixzy-kicker">Example booking</p>
                    <h2>Furniture assembly</h2>
                    <ul>
                        <li><i class="fa-regular fa-calendar" aria-hidden="true"></i> Choose your date and time</li>
                        <li><i class="fa-regular fa-clipboard" aria-hidden="true"></i> Share your job details</li>
                        <li><i class="fa-regular fa-circle-check" aria-hidden="true"></i> Track the booking</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    <section class="container fixzy-section" aria-labelledby="categories-title">
        <h2 id="categories-title">Browse by category</h2>
        <?php if ($categories && $categories->num_rows): ?>
            <div class="fixzy-categories">
                <?php while ($category = $categories->fetch_assoc()): ?>
                    <a href="pages/services.php?category=<?= (int) $category['id'] ?>">
                        <span class="fixzy-icon"><i class="<?= fixzy_home_text($category['icon']) ?>" aria-hidden="true"></i></span>
                        <?= fixzy_home_text($category['name']) ?>
                    </a>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p>Service categories will appear here when available.</p>
        <?php endif; ?>
    </section>

    <section class="container fixzy-section" aria-labelledby="services-title">
        <div class="fixzy-heading">
            <h2 id="services-title">Services you can book</h2>
            <a href="pages/services.php">View all services</a>
        </div>
        <?php if ($services && $services->num_rows): ?>
            <div class="fixzy-three">
                <?php while ($service = $services->fetch_assoc()): ?>
                <article class="fixzy-service">
                    <span class="fixzy-icon"><i class="<?= fixzy_home_text($service['icon']) ?>" aria-hidden="true"></i></span>
                    <p class="fixzy-category-name"><?= fixzy_home_text($service['category_name']) ?></p>
                    <h3><?= fixzy_home_text($service['name']) ?></h3>
                    <p><strong><?= fixzy_home_text(format_price($service['price'])) ?></strong> · <?= fixzy_home_text($service['duration']) ?></p>
                    <a href="pages/service-details.php?id=<?= (int) $service['id'] ?>" aria-label="View details for <?= fixzy_home_text($service['name']) ?>">View service</a>
                </article>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p>There are no active services to display right now.</p>
        <?php endif; ?>
    </section>

    <section class="container fixzy-section" id="how-it-works" aria-labelledby="how-title">
        <h2 id="how-title">How booking works</h2>
        <ol class="fixzy-three fixzy-steps">
            <li><h3>Find the right service</h3><p>Check the description, price, and estimated duration.</p></li>
            <li><h3>Request a date and time</h3><p>Sign in, choose when you need help, and share the job details.</p></li>
            <li><h3>Follow your booking</h3><p>Check My Bookings for updates as your request progresses.</p></li>
        </ol>
    </section>

    <section class="container fixzy-section" id="about" aria-labelledby="about-title">
        <div class="fixzy-about">
            <div><p class="fixzy-kicker">About Fixzy</p><h2 id="about-title">A marketplace for local work.</h2></div>
            <p>Fixzy connects people who need a hand with local workers who can do the job. Customers can compare listed services and manage requests in one place. Workers use their own portal to manage assigned jobs and track earnings.</p>
        </div>
    </section>

    <section class="container fixzy-section" id="for-workers" aria-labelledby="worker-title">
        <div class="fixzy-worker">
            <div><p class="fixzy-kicker">For workers</p><h2 id="worker-title">Put your skills to work.</h2><p>Apply to work with Fixzy. Use the worker portal to view assignments and earnings.</p></div>
            <div class="fixzy-actions">
                <a class="fixzy-button" href="pages/become-worker.php">Apply as a worker</a>
                <a class="fixzy-worker-login" href="worker/login.php">Worker sign in</a>
            </div>
        </div>
    </section>

    <section class="container fixzy-section fixzy-faq" id="help" aria-labelledby="faq-title">
        <h2 id="faq-title">Frequently asked questions</h2>
        <details><summary>How do I see what a service costs?</summary><p>Open a service from the catalog to review its listed price, description, and estimated duration.</p></details>
        <details><summary>Do I need an account to book?</summary><p>You can browse without an account. <a href="auth/register.php">Create an account</a> or <a href="auth/login.php">sign in</a> when you’re ready to book.</p></details>
        <details><summary>Where can I check my booking?</summary><p>Sign in to your customer account and open My Bookings to check its status.</p></details>
        <details><summary>How do I work with Fixzy?</summary><p>Use the <a href="pages/become-worker.php">worker application</a> to submit your information. Existing workers can <a href="worker/login.php">sign in to the worker portal</a>.</p></details>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

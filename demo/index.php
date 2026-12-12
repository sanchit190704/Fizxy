<?php
$number = getenv('FIXZY_WHATSAPP_NUMBER') ?: '';
$canBook = preg_match('/\A[1-9][0-9]{7,14}\z/', $number) === 1;
[$categories, $services] = require __DIR__ . '/catalog.php';
$category = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT) ?: 0;
$search = is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'], 0, 400)) : '';
$visible = array_filter($services, static function (array $service) use ($category, $search, $categories): bool {
    [$serviceCategory, $name, $description] = $service;
    return (!$category || $serviceCategory === $category)
        && ($search === '' || stripos("$name $description " . $categories[$serviceCategory][0], $search) !== false);
});
function fixzy_text(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function fixzy_whatsapp(string $number, string $service): string {
    $message = $service === ''
        ? 'Hi Fixzy! I would like help choosing a service.'
        : "Hi Fixzy! I’d like to request $service. Could you share availability and a quote?";
    return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Explore Fixzy’s home service catalog and request a booking through WhatsApp.">
<title>Fixzy | Local help for everyday jobs</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link rel="stylesheet" href="/assets/css/fixzy-home.css">
<link rel="stylesheet" href="/assets/css/fixzy-catalog.css">
<link rel="stylesheet" href="/demo.css">
</head>
<body class="fixzy-home fixzy-catalog">
<a class="visually-hidden-focusable" href="#main">Skip to content</a>
<header class="container demo-header">
    <a href="/" class="demo-logo">fixzy<span>.</span></a>
    <nav aria-label="Main navigation">
        <a href="#services">Services</a>
        <a href="#how">How it works</a>
        <?php if ($canBook): ?><a class="demo-chat" href="<?= fixzy_text(fixzy_whatsapp($number, '')) ?>">Chat on WhatsApp</a><?php endif; ?>
    </nav>
</header>
<main id="main">
    <section class="fixzy-hero" aria-labelledby="hero-title">
        <div class="container catalog-hero">
            <div>
                <p class="fixzy-kicker">Local home services</p>
                <h1 id="hero-title">Your to-do list <em>just got shorter.</em></h1>
                <p class="fixzy-intro">Explore everyday services, from cleaning to small repairs. Request a quote and check availability with Fixzy on WhatsApp.</p>
                <a class="fixzy-button" href="#services">Explore services</a>
            </div>
            <div class="catalog-hero-photo"><img src="/assets/images/catalog-hero.jpg" width="1200" height="800" alt="" fetchpriority="high"></div>
        </div>
    </section>
    <section id="services" class="container catalog-content" aria-labelledby="services-title">
        <div class="catalog-results-heading">
            <div><h2 id="services-title">Browse local services</h2><p><?= count($visible) ?> <?= count($visible) === 1 ? 'service' : 'services' ?></p></div>
            <?php if ($category || $search !== ''): ?><a href="/#services">Clear filters</a><?php endif; ?>
        </div>
        <form class="catalog-search demo-search" action="/#services" method="get" role="search">
            <label class="visually-hidden" for="search">Search services</label>
            <div class="catalog-input"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><input id="search" type="search" name="q" maxlength="100" placeholder="Search services" value="<?= fixzy_text($search) ?>"></div>
            <?php if ($category): ?><input type="hidden" name="category" value="<?= $category ?>"><?php endif; ?>
            <button type="submit" class="fixzy-button">Search</button>
        </form>
        <nav aria-label="Service categories" class="catalog-filters demo-filters">
            <?php foreach ([0 => ['All services', 'fas fa-grip']] + $categories as $id => [$label, $icon]): ?>
                <a href="/?<?= fixzy_text(http_build_query(['category' => $id, 'q' => $search])) ?>#services" <?= $category === $id ? 'aria-current="true"' : '' ?>>
                    <span><i class="<?= fixzy_text($icon) ?>" aria-hidden="true"></i></span><?= fixzy_text($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <?php if ($visible): ?>
            <div class="fixzy-three catalog-grid">
                <?php foreach ($visible as [$categoryId, $name, $description, $duration]): ?>
                    <article class="catalog-card">
                        <div class="catalog-card-header"><span class="fixzy-icon"><i class="<?= fixzy_text($categories[$categoryId][1]) ?>" aria-hidden="true"></i></span><p><?= fixzy_text($categories[$categoryId][0]) ?></p></div>
                        <h3><?= fixzy_text($name) ?></h3>
                        <p class="catalog-description"><?= fixzy_text($description) ?></p>
                        <div class="catalog-card-bottom">
                            <p class="catalog-duration"><i class="fa-regular fa-clock" aria-hidden="true"></i> Typically <?= fixzy_text($duration) ?></p>
                            <?php if ($canBook): ?>
                                <a class="catalog-card-link" href="<?= fixzy_text(fixzy_whatsapp($number, $name)) ?>" aria-label="Request <?= fixzy_text($name) ?> on WhatsApp"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i> Request on WhatsApp</a>
                            <?php else: ?><p class="catalog-duration">Booking is currently unavailable.</p><?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="catalog-empty"><h3>No services found</h3><p>Try a different search or explore a different category.</p><a class="catalog-card-link" href="/#services">Browse all services</a></div>
        <?php endif; ?>
    </section>
    <section id="how" class="container fixzy-section" aria-labelledby="how-title">
        <h2 id="how-title">How to request a service</h2>
        <ol class="fixzy-three fixzy-steps">
            <li><h3>Choose a service</h3><p>Browse the catalog to find the right help for your job.</p></li>
            <li><h3>Send a WhatsApp message</h3><p>The message opens with the service name already filled in. Add your area and preferred date.</p></li>
            <li><h3>Get confirmation from Fixzy</h3><p>Confirm availability and pricing in the conversation before you book.</p></li>
        </ol>
    </section>
</main>
<footer class="demo-footer"><div class="container"><a class="demo-logo" href="/">fixzy<span>.</span></a><span>Service catalog demo</span></div></footer>
</body>
</html>

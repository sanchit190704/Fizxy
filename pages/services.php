<?php
require_once __DIR__ . '/../config.php';

// Get category filter
$category_filter = isset($_GET['category']) && is_string($_GET['category']) ? max(0, (int) $_GET['category']) : 0;
$search_input = $_GET['q'] ?? $_GET['search'] ?? '';
$search = is_string($search_input) ? trim($search_input) : '';
$search = substr($search, 0, 400);
$sort = is_string($_GET['sort'] ?? null) ? $_GET['sort'] : '';
$order_by = match ($sort) {
    'price_low' => 's.price ASC, s.id ASC',
    'price_high' => 's.price DESC, s.id ASC',
    default => 's.created_at DESC, s.id DESC',
};
$search_pattern = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
$filters = array_filter(['q' => $search, 'sort' => $sort], static fn ($value) => $value !== '');
$query = http_build_query($filters);
$search_suffix = $query === '' ? '' : '&amp;' . htmlspecialchars($query, ENT_QUOTES, 'UTF-8');
$all_services_url = $query === '' ? 'services.php' : 'services.php?' . $query;

// Fetch categories for filter
$categories_query = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Build services query
$services_query = "SELECT s.*, c.name as category_name, c.icon as category_icon
                   FROM services s
                   JOIN categories c ON s.category_id = c.id
                   WHERE s.status = 'active' AND c.status = 'active'
                   AND (? = 0 OR s.category_id = ?)
                   AND (s.name LIKE ? ESCAPE '!' OR s.description LIKE ? ESCAPE '!'
                        OR c.name LIKE ? ESCAPE '!')
                   ORDER BY $order_by";
$statement = $conn->prepare($services_query);
$statement->bind_param('iisss', $category_filter, $category_filter, $search_pattern, $search_pattern, $search_pattern);
$statement->execute();
$services_result = $statement->get_result();
$categories = $categories_result->fetch_all(MYSQLI_ASSOC);
$category_label = '';
foreach ($categories as $category) {
    if ((int) $category['id'] === $category_filter) {
        $category_label = $category['name'];
        break;
    }
}
$results_count = $services_result->num_rows;

function fixzy_catalog_text($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Browse Fixzy’s local services. Compare prices and estimated durations, then choose a service to book.">
    <title>Browse Local Services | Fixzy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/fixzy-home.css">
    <link rel="stylesheet" href="../assets/css/fixzy-catalog.css">
</head>
<body class="fixzy-home fixzy-catalog">
<a class="visually-hidden-focusable" href="#main">Skip to content</a>
<?php require __DIR__ . '/../includes/navbar.php'; ?>
<main id="main">
    <section class="fixzy-hero" aria-labelledby="catalog-title">
        <div class="container catalog-hero">
          <div class="catalog-hero-copy">
            <nav class="catalog-breadcrumb" aria-label="Breadcrumb">
                <a href="../index.php">Home</a><span aria-hidden="true">/</span><span aria-current="page">Services</span>
            </nav>
            <h1 id="catalog-title">Your to-do list <em>just got shorter.</em></h1>
            <p class="fixzy-intro">From a leaky tap to moving day, find local help for jobs around your home.</p>
            <form class="catalog-search" action="services.php" method="get" role="search">
                <label class="visually-hidden" for="catalog-search">Search services</label>
                <div class="catalog-input">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input id="catalog-search" name="q" type="search" maxlength="100" placeholder="Search services" value="<?= fixzy_catalog_text($search) ?>">
                </div>
                <?php if ($category_filter > 0): ?>
                    <input type="hidden" name="category" value="<?= $category_filter ?>">
                <?php endif; ?>
                <label class="visually-hidden" for="catalog-sort">Sort services</label>
                <select id="catalog-sort" class="form-select w-auto" name="sort">
                    <option value="">Newest</option>
                    <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price low to high</option>
                    <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price high to low</option>
                </select>
                <button class="fixzy-button" type="submit">Find services</button>
            </form>
          </div>
          <div class="catalog-hero-photo">
              <img src="../assets/images/catalog-hero.jpg" width="1200" height="800" alt="" fetchpriority="high">
          </div>
        </div>
    </section>

    <section class="container catalog-content" aria-labelledby="results-title">
        <h2 class="catalog-category-title">Browse by category</h2>
        <nav class="catalog-filters" aria-label="Service categories">
            <a href="<?= fixzy_catalog_text($all_services_url) ?>" <?= $category_filter === 0 ? 'aria-current="true"' : '' ?>><span><i class="fa-solid fa-grip" aria-hidden="true"></i></span>All services</a>
            <?php foreach ($categories as $category): ?>
                <a href="services.php?category=<?= (int) $category['id'] . $search_suffix ?>" <?= $category_filter === (int) $category['id'] ? 'aria-current="true"' : '' ?>>
                    <span><i class="<?= fixzy_catalog_text($category['icon']) ?>" aria-hidden="true"></i></span>
                    <?= fixzy_catalog_text($category['name']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="catalog-results-heading">
            <div>
                <h2 id="results-title"><?= fixzy_catalog_text($category_label ?: 'Available services') ?></h2>
                <p><?= $results_count ?> <?= $results_count === 1 ? 'service' : 'services' ?><?= $search === '' ? '' : ' matching “' . fixzy_catalog_text($search) . '”' ?></p>
            </div>
            <?php if ($category_filter > 0 || $search !== '' || $sort !== ''): ?>
                <a href="services.php">Clear filters</a>
            <?php endif; ?>
        </div>

        <?php if ($results_count): ?>
            <div class="fixzy-three catalog-grid">
                <?php while ($service = $services_result->fetch_assoc()): ?>
                    <article class="catalog-card">
                        <div class="catalog-card-header">
                            <span class="fixzy-icon"><i class="<?= fixzy_catalog_text($service['category_icon']) ?>" aria-hidden="true"></i></span>
                            <p><?= fixzy_catalog_text($service['category_name']) ?></p>
                        </div>
                        <h3><?= fixzy_catalog_text($service['name']) ?></h3>
                        <p class="catalog-description"><?= fixzy_catalog_text($service['description']) ?></p>
                        <div class="catalog-card-bottom">
                            <p class="catalog-price"><?= fixzy_catalog_text(format_price($service['price'])) ?></p>
                            <?php if (!empty($service['duration'])): ?>
                                <p class="catalog-duration"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= fixzy_catalog_text($service['duration']) ?></p>
                            <?php endif; ?>
                            <a class="catalog-card-link" href="service-details.php?id=<?= (int) $service['id'] ?>" aria-label="View service details for <?= fixzy_catalog_text($service['name']) ?>">View service details</a>
                            <a class="btn btn-outline-success add-to-cart-btn w-100" href="../booking/checkout.php?add_service_id=<?= (int) $service['id'] ?>">Add to cart</a>
                        </div>
                    </article>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="catalog-empty">
                <span class="fixzy-icon"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i></span>
                <h3>No services found</h3>
                <p>Try a different search or browse all categories.</p>
                <a class="catalog-card-link" href="services.php">Browse all services</a>
            </div>
        <?php endif; ?>
    </section>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

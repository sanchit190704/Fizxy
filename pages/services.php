<?php
require_once '../config.php';

$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = trim((string)($_GET['search'] ?? ''));
$sort = trim((string)($_GET['sort'] ?? ''));

$categories_query = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);
$categories = [];
if ($categories_result instanceof mysqli_result) {
    while ($category_row = mysqli_fetch_assoc($categories_result)) {
        $categories[] = $category_row;
    }
}

$where_parts = ["s.status = 'active'"];
if ($category_filter > 0) {
    $where_parts[] = "s.category_id = $category_filter";
}
if ($search !== '') {
    $search_escaped = sanitize($search);
    $where_parts[] = "(s.name LIKE '%$search_escaped%' OR s.description LIKE '%$search_escaped%' OR c.name LIKE '%$search_escaped%')";
}

$order_by = "s.created_at DESC";
if ($sort === 'price_low') {
    $order_by = "s.price ASC";
} elseif ($sort === 'price_high') {
    $order_by = "s.price DESC";
}

$services_query = "
    SELECT s.*, c.name AS category_name, c.icon AS category_icon
    FROM services s
    JOIN categories c ON s.category_id = c.id
    WHERE " . implode(' AND ', $where_parts) . "
    ORDER BY $order_by
";
$services_result = mysqli_query($conn, $services_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Services - <?php echo htmlspecialchars(get_platform_name()); ?></title>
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
                <div class="row g-4 align-items-center">
                    <div class="col-lg-7">
                        <span class="section-kicker"><i class="fas fa-layer-group"></i> Explore services</span>
                        <h1 class="section-title mb-3">Modern service listing built around “View Details”.</h1>
                        <p class="section-copy mb-0">Filter by category, search by need, compare pricing quickly, and move into a detail page that explains the offer before checkout.</p>
                    </div>
                    <div class="col-lg-5">
                        <form method="get" class="row g-3">
                            <div class="col-12">
                                <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" class="form-control" placeholder="Search cleaning, salon, appliance repair...">
                            </div>
                            <div class="col-sm-6">
                                <select class="form-select" name="category">
                                    <option value="0">All categories</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo (int)$category['id']; ?>" <?php echo $category_filter === (int)$category['id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($category['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <select class="form-select" name="sort">
                                    <option value="">Newest first</option>
                                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Lowest price</option>
                                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Highest price</option>
                                </select>
                            </div>
                            <div class="col-12 d-grid">
                                <button type="submit" class="btn btn-primary">Apply Filters</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="page-section pt-0">
        <div class="container">
            <div class="filter-bar mb-4" data-reveal>
                <a href="services.php<?php echo $search !== '' || $sort !== '' ? '?' . http_build_query(array_filter(['search' => $search, 'sort' => $sort])) : ''; ?>" class="filter-pill <?php echo $category_filter === 0 ? 'active' : ''; ?>">
                    <i class="fas fa-border-all"></i> All Services
                </a>
                <?php foreach ($categories as $category): ?>
                    <?php
                    $query = ['category' => $category['id']];
                    if ($search !== '') {
                        $query['search'] = $search;
                    }
                    if ($sort !== '') {
                        $query['sort'] = $sort;
                    }
                    ?>
                    <a href="services.php?<?php echo http_build_query($query); ?>" class="filter-pill <?php echo $category_filter === (int)$category['id'] ? 'active' : ''; ?>">
                        <i class="<?php echo htmlspecialchars($category['icon']); ?>"></i>
                        <?php echo htmlspecialchars($category['name']); ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="row g-4">
                <?php if ($services_result instanceof mysqli_result && mysqli_num_rows($services_result) > 0): ?>
                    <?php while ($service = mysqli_fetch_assoc($services_result)): ?>
                        <div class="col-lg-4 col-md-6" data-reveal>
                            <article class="service-card">
                                <div class="d-flex justify-content-between align-items-start gap-3">
                                    <span class="service-chip"><i class="<?php echo htmlspecialchars($service['category_icon']); ?>"></i> <?php echo htmlspecialchars($service['category_name']); ?></span>
                                    <strong><?php echo format_price($service['price']); ?></strong>
                                </div>
                                <h2 class="h4 fw-bold mt-3"><?php echo htmlspecialchars($service['name']); ?></h2>
                                <p class="text-muted"><?php echo htmlspecialchars(substr((string)$service['description'], 0, 140)); ?></p>
                                <div class="service-meta">
                                    <span><i class="far fa-clock"></i> <?php echo htmlspecialchars($service['duration']); ?></span>
                                    <span><i class="fas fa-shield-halved"></i> Trusted delivery</span>
                                    <span><i class="fas fa-bolt"></i> Fast booking</span>
                                    <span><i class="fas fa-headset"></i> Quick support</span>
                                </div>
                                <div class="d-grid gap-2">
                                    <a href="service-details.php?id=<?php echo (int)$service['id']; ?>" class="btn btn-primary">View Details</a>
                                    <a href="../booking/checkout.php?add_service_id=<?php echo (int)$service['id']; ?>" class="btn btn-outline-success add-to-cart-btn">
                                        <i class="fas fa-cart-plus me-1"></i>Add to Cart
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>

                    <div class="col-12" data-reveal>
                        <div class="detail-panel text-center">
                            <div class="service-icon mx-auto"><i class="fas fa-circle-info"></i></div>
                            <h3 class="fw-bold">No services matched your filters.</h3>
                            <p class="text-muted">Try another category, clear the search term, or view the full catalogue.</p>
                            <a href="services.php" class="btn btn-primary">View All Services</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

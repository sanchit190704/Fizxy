<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

ensure_offers_and_coupons_tables();
ensure_notifications_table();
ensure_user_preference_columns();

$message = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['create_offer'])) {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $discount_type = sanitize($_POST['discount_type'] ?? 'percent');
    $discount_value = (float)($_POST['discount_value'] ?? 0);
    $min_order_amount = (float)($_POST['min_order_amount'] ?? 0);
    $max_discount_amount = $_POST['max_discount_amount'] !== '' ? (float)$_POST['max_discount_amount'] : null;
    $start_date = sanitize($_POST['start_date'] ?? '');
    $end_date = sanitize($_POST['end_date'] ?? '');
    $target_audience = sanitize($_POST['target_audience'] ?? 'all_users');
    $status = sanitize($_POST['status'] ?? 'active');
    $coupon_code = strtoupper(sanitize($_POST['coupon_code'] ?? ''));
    $usage_limit = $_POST['usage_limit'] !== '' ? intval($_POST['usage_limit']) : 'NULL';
    $per_user_limit = max(1, intval($_POST['per_user_limit'] ?? 1));
    $selected_users = isset($_POST['selected_users']) && is_array($_POST['selected_users']) ? $_POST['selected_users'] : [];

    if ($title === '' || $coupon_code === '' || $discount_value <= 0) {
        $message = '<div class="alert alert-danger">Title, coupon code and discount value are required.</div>';
    } else {
        $max_discount_sql = $max_discount_amount !== null ? (string)$max_discount_amount : 'NULL';
        $start_sql = $start_date !== '' ? "'$start_date'" : "NULL";
        $end_sql = $end_date !== '' ? "'$end_date'" : "NULL";

        $offer_query = "INSERT INTO offers (title, description, discount_type, discount_value, min_order_amount, max_discount_amount, start_date, end_date, target_audience, status, created_by)
                        VALUES ('$title', '$description', '$discount_type', $discount_value, $min_order_amount, $max_discount_sql, $start_sql, $end_sql, '$target_audience', '$status', " . intval($_SESSION['admin_id']) . ")";

        if (mysqli_query($conn, $offer_query)) {
            $offer_id = mysqli_insert_id($conn);
            $usage_limit_sql = $usage_limit === 'NULL' ? 'NULL' : (string)$usage_limit;

            $coupon_insert = mysqli_query(
                $conn,
                "INSERT INTO coupons (offer_id, code, usage_limit, per_user_limit, status)
                 VALUES ($offer_id, '$coupon_code', $usage_limit_sql, $per_user_limit, '$status')"
            );

            if (!$coupon_insert) {
                $message = '<div class="alert alert-danger">Offer created, but coupon creation failed. Use unique coupon code.</div>';
            } else {
                $target_user_ids = [];
                if ($target_audience === 'specific_users') {
                    foreach ($selected_users as $uid) {
                        $uid = intval($uid);
                        if ($uid > 0) {
                            mysqli_query($conn, "INSERT IGNORE INTO offer_users (offer_id, user_id) VALUES ($offer_id, $uid)");
                            $target_user_ids[] = $uid;
                        }
                    }
                } else {
                    $all_users = mysqli_query($conn, "SELECT id FROM users WHERE status = 'active'");
                    while ($u = mysqli_fetch_assoc($all_users)) {
                        $target_user_ids[] = (int)$u['id'];
                    }
                }

                foreach ($target_user_ids as $uid) {
                    notify_user(
                        $uid,
                        'New Offer: ' . $title,
                        'Use coupon ' . $coupon_code . ' to get discount on your next booking.',
                        'offer'
                    );
                }

                $message = '<div class="alert alert-success">Offer and coupon created successfully.</div>';
            }
        } else {
            $message = '<div class="alert alert-danger">Failed to create offer.</div>';
        }
    }
}

$users = mysqli_query($conn, "SELECT id, full_name, email FROM users WHERE status = 'active' ORDER BY full_name ASC");
$offers = mysqli_query(
    $conn,
    "SELECT o.*, c.code AS coupon_code, c.usage_limit, c.used_count, c.per_user_limit
     FROM offers o
     LEFT JOIN coupons c ON c.offer_id = o.id
     ORDER BY o.created_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offers & Coupons - Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<div class="container-fluid">
    <div class="row">
        <?php include 'includes/sidebar.php'; ?>
        <main class="col-md-10 ms-sm-auto px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">Offers & Coupons</h1>
            </div>

            <?php echo $message; ?>

            <div class="card shadow mb-4">
                <div class="card-header"><strong>Create Offer</strong></div>
                <div class="card-body">
                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Offer Title</label>
                                <input type="text" name="title" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Discount Type</label>
                                <select name="discount_type" class="form-select">
                                    <option value="percent">Percent</option>
                                    <option value="fixed">Fixed Amount</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Discount Value</label>
                                <input type="number" name="discount_value" min="0.01" step="0.01" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Min Order Amount</label>
                                <input type="number" name="min_order_amount" min="0" step="0.01" class="form-control" value="0">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Max Discount</label>
                                <input type="number" name="max_discount_amount" min="0" step="0.01" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Start Date</label>
                                <input type="date" name="start_date" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">End Date</label>
                                <input type="date" name="end_date" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Coupon Code</label>
                                <input type="text" name="coupon_code" maxlength="50" class="form-control text-uppercase" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Usage Limit</label>
                                <input type="number" name="usage_limit" min="1" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Per User Limit</label>
                                <input type="number" name="per_user_limit" min="1" class="form-control" value="1">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Target Audience</label>
                                <select name="target_audience" id="target_audience" class="form-select">
                                    <option value="all_users">All Users</option>
                                    <option value="specific_users">Specific Users</option>
                                </select>
                            </div>
                            <div class="col-12" id="specific_users_wrap" style="display:none;">
                                <label class="form-label">Select Users</label>
                                <select name="selected_users[]" class="form-select" multiple size="6">
                                    <?php while ($u = mysqli_fetch_assoc($users)): ?>
                                        <option value="<?php echo (int)$u['id']; ?>">
                                            <?php echo htmlspecialchars($u['full_name'] . ' (' . $u['email'] . ')'); ?>
                                        </option>
                                    <?php endwhile; ?>
                                </select>
                                <small class="text-muted">Hold Ctrl to select multiple users.</small>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Description</label>
                                <textarea name="description" class="form-control" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="mt-3">
                            <button class="btn btn-primary" type="submit" name="create_offer">
                                <i class="fas fa-plus"></i> Create Offer & Coupon
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card shadow">
                <div class="card-header"><strong>Existing Offers</strong></div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Coupon</th>
                                    <th>Discount</th>
                                    <th>Target</th>
                                    <th>Usage</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($offers && mysqli_num_rows($offers) > 0): ?>
                                    <?php while ($o = mysqli_fetch_assoc($offers)): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($o['title']); ?></td>
                                            <td><span class="badge bg-dark"><?php echo htmlspecialchars($o['coupon_code'] ?? 'N/A'); ?></span></td>
                                            <td>
                                                <?php
                                                if ($o['discount_type'] === 'percent') {
                                                    echo rtrim(rtrim(number_format((float)$o['discount_value'], 2, '.', ''), '0'), '.') . '%';
                                                } else {
                                                    echo format_price($o['discount_value']);
                                                }
                                                ?>
                                            </td>
                                            <td><?php echo $o['target_audience'] === 'specific_users' ? 'Specific Users' : 'All Users'; ?></td>
                                            <td><?php echo (int)($o['used_count'] ?? 0); ?><?php echo $o['usage_limit'] ? ' / ' . (int)$o['usage_limit'] : ''; ?></td>
                                            <td><span class="badge bg-<?php echo $o['status'] === 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($o['status']); ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="6" class="text-center text-muted">No offers created yet.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('target_audience')?.addEventListener('change', function () {
    const wrap = document.getElementById('specific_users_wrap');
    if (!wrap) return;
    wrap.style.display = this.value === 'specific_users' ? 'block' : 'none';
});
</script>
</body>
</html>



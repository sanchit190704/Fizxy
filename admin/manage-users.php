<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$message = '';

// Handle user actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'block') {
        mysqli_query($conn, "UPDATE users SET status='blocked' WHERE id=$id");
        $message = '<div class="alert alert-warning">User blocked successfully!</div>';
    } elseif ($action == 'unblock') {
        mysqli_query($conn, "UPDATE users SET status='active' WHERE id=$id");
        $message = '<div class="alert alert-success">User unblocked successfully!</div>';
    } elseif ($action == 'delete') {
        mysqli_query($conn, "DELETE FROM users WHERE id=$id");
        $message = '<div class="alert alert-success">User deleted successfully!</div>';
    }
}

// Filters
$user_id_filter = isset($_GET['user_id']) ? intval($_GET['user_id']) : 0;
$name_filter = trim($_GET['name'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$status_filter = $_GET['status'] ?? 'all';
$allowed_status = ['all', 'active', 'blocked'];
if (!in_array($status_filter, $allowed_status, true)) {
    $status_filter = 'all';
}
$sort_by = $_GET['sort_by'] ?? 'joined';
$sort_dir = strtolower($_GET['sort_dir'] ?? 'desc');
if (!in_array($sort_dir, ['asc', 'desc'], true)) {
    $sort_dir = 'desc';
}
$sort_map = [
    'id' => 'u.id',
    'name' => 'u.full_name',
    'email' => 'u.email',
    'bookings' => 'total_bookings',
    'spent' => 'total_spent',
    'status' => 'u.status',
    'joined' => 'u.created_at'
];
if (!isset($sort_map[$sort_by])) {
    $sort_by = 'joined';
}
$order_sql = $sort_map[$sort_by] . ' ' . strtoupper($sort_dir);
$has_filter_values = $user_id_filter > 0 || $name_filter !== '' || $date_from !== '' || $date_to !== '' || $status_filter !== 'all';
$has_sort_values = $sort_by !== 'joined' || $sort_dir !== 'desc';

$where_parts = [];
if ($user_id_filter > 0) {
    $where_parts[] = "u.id = " . $user_id_filter;
}
if ($name_filter !== '') {
    $name_escaped = mysqli_real_escape_string($conn, $name_filter);
    $where_parts[] = "(u.full_name LIKE '%$name_escaped%' OR u.email LIKE '%$name_escaped%' OR u.phone LIKE '%$name_escaped%')";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
    $date_from_escaped = mysqli_real_escape_string($conn, $date_from);
    $where_parts[] = "DATE(u.created_at) >= '$date_from_escaped'";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
    $date_to_escaped = mysqli_real_escape_string($conn, $date_to);
    $where_parts[] = "DATE(u.created_at) <= '$date_to_escaped'";
}
if ($status_filter !== 'all') {
    $status_escaped = mysqli_real_escape_string($conn, $status_filter);
    $where_parts[] = "u.status = '$status_escaped'";
}

$where_sql = '';
if (!empty($where_parts)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_parts);
}

// Fetch users
$users = mysqli_query($conn, "SELECT u.*, 
                               COUNT(b.id) as total_bookings,
                               SUM(CASE WHEN b.status = 'completed' THEN b.total_price ELSE 0 END) as total_spent
                               FROM users u
                               LEFT JOIN bookings b ON u.id = b.user_id
                               $where_sql
                               GROUP BY u.id
                               ORDER BY $order_sql");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - TaskRabbit Admin</title>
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
                    <h1 class="h2">Manage Users</h1>
                </div>

                <?php echo $message; ?>

                <div class="card shadow mb-3">
                    <div class="card-body">
                        <form method="GET">
                            <div class="d-flex gap-2 flex-wrap mb-3">
                                <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#userFilterOptions" aria-expanded="<?php echo $has_filter_values ? 'true' : 'false'; ?>" aria-controls="userFilterOptions">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#userSortOptions" aria-expanded="<?php echo $has_sort_values ? 'true' : 'false'; ?>" aria-controls="userSortOptions">
                                    <i class="fas fa-sort me-1"></i> Sort
                                </button>
                                <a href="manage-users.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-rotate-left me-1"></i> Reset
                                </a>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    Apply
                                </button>
                            </div>

                            <div id="userFilterOptions" class="collapse<?php echo $has_filter_values ? ' show' : ''; ?>">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-2">
                                        <label class="form-label">User ID</label>
                                        <input type="number" min="1" name="user_id" class="form-control" value="<?php echo $user_id_filter > 0 ? $user_id_filter : ''; ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Name / Email / Phone</label>
                                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($name_filter); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">From Date</label>
                                        <input type="date" name="date_from" class="form-control" value="<?php echo htmlspecialchars($date_from); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">To Date</label>
                                        <input type="date" name="date_to" class="form-control" value="<?php echo htmlspecialchars($date_to); ?>">
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Status</label>
                                        <select name="status" class="form-select">
                                            <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All</option>
                                            <option value="active" <?php echo $status_filter === 'active' ? 'selected' : ''; ?>>Active</option>
                                            <option value="blocked" <?php echo $status_filter === 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div id="userSortOptions" class="collapse<?php echo $has_sort_values ? ' show' : ''; ?>">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Sort By</label>
                                        <select name="sort_by" class="form-select">
                                            <option value="joined" <?php echo $sort_by === 'joined' ? 'selected' : ''; ?>>Joined Date</option>
                                            <option value="id" <?php echo $sort_by === 'id' ? 'selected' : ''; ?>>User ID</option>
                                            <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Name</option>
                                            <option value="email" <?php echo $sort_by === 'email' ? 'selected' : ''; ?>>Email</option>
                                            <option value="bookings" <?php echo $sort_by === 'bookings' ? 'selected' : ''; ?>>Total Bookings</option>
                                            <option value="spent" <?php echo $sort_by === 'spent' ? 'selected' : ''; ?>>Total Spent</option>
                                            <option value="status" <?php echo $sort_by === 'status' ? 'selected' : ''; ?>>Status</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label class="form-label">Order</label>
                                        <select name="sort_dir" class="form-select">
                                            <option value="desc" <?php echo $sort_dir === 'desc' ? 'selected' : ''; ?>>Desc</option>
                                            <option value="asc" <?php echo $sort_dir === 'asc' ? 'selected' : ''; ?>>Asc</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card shadow">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>City</th>
                                        <th>Bookings</th>
                                        <th>Total Spent</th>
                                        <th>Status</th>
                                        <th>Joined</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($user = mysqli_fetch_assoc($users)): ?>
                                    <tr>
                                        <td><?php echo $user['id']; ?></td>
                                        <td><strong><?php echo $user['full_name']; ?></strong></td>
                                        <td><?php echo $user['email']; ?></td>
                                        <td><?php echo $user['phone']; ?></td>
                                        <td><?php echo $user['city'] ?: 'N/A'; ?></td>
                                        <td>
                                            <span class="badge bg-info"><?php echo $user['total_bookings']; ?> bookings</span>
                                        </td>
                                        <td><strong><?php echo format_price($user['total_spent']); ?></strong></td>
                                        <td>
                                            <?php if($user['status'] == 'active'): ?>
                                                <span class="badge bg-success">Active</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Blocked</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-info" onclick="viewUser(<?php echo htmlspecialchars(json_encode($user)); ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <?php if($user['status'] == 'active'): ?>
                                                    <a href="?action=block&id=<?php echo $user['id']; ?>" class="btn btn-warning" onclick="return confirm('Block this user?')">
                                                        <i class="fas fa-ban"></i>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="?action=unblock&id=<?php echo $user['id']; ?>" class="btn btn-success" onclick="return confirm('Unblock this user?')">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <a href="?action=delete&id=<?php echo $user['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this user permanently? All their bookings will also be deleted.')">
                                                    <i class="fas fa-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- View User Modal -->
    <div class="modal fade" id="viewUserModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">User Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Personal Information</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th>Name:</th><td id="user_name"></td></tr>
                                <tr><th>Email:</th><td id="user_email"></td></tr>
                                <tr><th>Phone:</th><td id="user_phone"></td></tr>
                                <tr><th>Address:</th><td id="user_address"></td></tr>
                                <tr><th>City:</th><td id="user_city"></td></tr>
                            </table>
                        </div>
                        <div class="col-md-6">
                            <h6 class="text-muted mb-3">Statistics</h6>
                            <table class="table table-sm table-borderless">
                                <tr><th>Total Bookings:</th><td id="user_bookings"></td></tr>
                                <tr><th>Total Spent:</th><td id="user_spent"></td></tr>
                                <tr><th>Status:</th><td id="user_status"></td></tr>
                                <tr><th>Member Since:</th><td id="user_joined"></td></tr>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewUser(user) {
            document.getElementById('user_name').textContent = user.full_name;
            document.getElementById('user_email').textContent = user.email;
            document.getElementById('user_phone').textContent = user.phone || 'N/A';
            document.getElementById('user_address').textContent = user.address || 'N/A';
            document.getElementById('user_city').textContent = user.city || 'N/A';
            document.getElementById('user_bookings').textContent = user.total_bookings;
            document.getElementById('user_spent').textContent = '₹' + parseFloat(user.total_spent).toFixed(2);
            document.getElementById('user_status').innerHTML = '<span class="badge bg-' + (user.status == 'active' ? 'success' : 'danger') + '">' + user.status.toUpperCase() + '</span>';
            document.getElementById('user_joined').textContent = new Date(user.created_at).toLocaleDateString();
            
            new bootstrap.Modal(document.getElementById('viewUserModal')).show();
        }
    </script>
</body>
</html>

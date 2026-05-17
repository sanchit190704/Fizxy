<?php
require_once '../config.php';

if (!is_admin_logged_in()) {
    redirect('admin/login.php');
}

$message = '';

// Handle worker approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        mysqli_query($conn, "UPDATE workers SET status='approved' WHERE id=$id");
        $message = '<div class="alert alert-success">Worker approved successfully!</div>';
    } elseif ($action == 'reject') {
        mysqli_query($conn, "UPDATE workers SET status='rejected' WHERE id=$id");
        $message = '<div class="alert alert-warning">Worker rejected!</div>';
    } elseif ($action == 'block') {
        mysqli_query($conn, "UPDATE workers SET status='blocked' WHERE id=$id");
        $message = '<div class="alert alert-danger">Worker blocked!</div>';
    } elseif ($action == 'unblock') {
        mysqli_query($conn, "UPDATE workers SET status='approved' WHERE id=$id");
        $message = '<div class="alert alert-success">Worker unblocked!</div>';
    } elseif ($action == 'delete') {
        mysqli_query($conn, "DELETE FROM workers WHERE id=$id");
        $message = '<div class="alert alert-success">Worker deleted!</div>';
    }
}

// Filters
$filter = $_GET['filter'] ?? 'all';
$allowed_status = ['all', 'pending', 'approved', 'rejected', 'blocked'];
if (!in_array($filter, $allowed_status, true)) {
    $filter = 'all';
}

$worker_id_filter = isset($_GET['worker_id']) ? intval($_GET['worker_id']) : 0;
$name_filter = trim($_GET['name'] ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to = trim($_GET['date_to'] ?? '');
$sort_by = $_GET['sort_by'] ?? 'registered';
$sort_dir = strtolower($_GET['sort_dir'] ?? 'desc');
if (!in_array($sort_dir, ['asc', 'desc'], true)) {
    $sort_dir = 'desc';
}
$sort_map = [
    'registered' => 'created_at',
    'id' => 'id',
    'name' => 'full_name',
    'email' => 'email',
    'city' => 'city',
    'status' => 'status'
];
if (!isset($sort_map[$sort_by])) {
    $sort_by = 'registered';
}
$order_sql = $sort_map[$sort_by] . ' ' . strtoupper($sort_dir);
$has_filter_values = $worker_id_filter > 0 || $name_filter !== '' || $date_from !== '' || $date_to !== '' || $filter !== 'all';
$has_sort_values = $sort_by !== 'registered' || $sort_dir !== 'desc';

$where_parts = [];
if ($filter !== 'all') {
    $status_escaped = mysqli_real_escape_string($conn, $filter);
    $where_parts[] = "status = '$status_escaped'";
}
if ($worker_id_filter > 0) {
    $where_parts[] = "id = " . $worker_id_filter;
}
if ($name_filter !== '') {
    $name_escaped = mysqli_real_escape_string($conn, $name_filter);
    $where_parts[] = "(full_name LIKE '%$name_escaped%' OR email LIKE '%$name_escaped%' OR phone LIKE '%$name_escaped%' OR skills LIKE '%$name_escaped%')";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_from)) {
    $date_from_escaped = mysqli_real_escape_string($conn, $date_from);
    $where_parts[] = "DATE(created_at) >= '$date_from_escaped'";
}
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_to)) {
    $date_to_escaped = mysqli_real_escape_string($conn, $date_to);
    $where_parts[] = "DATE(created_at) <= '$date_to_escaped'";
}

$where_sql = '';
if (!empty($where_parts)) {
    $where_sql = 'WHERE ' . implode(' AND ', $where_parts);
}

$workers = mysqli_query($conn, "SELECT * FROM workers $where_sql ORDER BY $order_sql");

function worker_filter_url($status, $worker_id_filter, $name_filter, $date_from, $date_to, $sort_by, $sort_dir) {
    $params = ['filter' => $status];
    if ($worker_id_filter > 0) {
        $params['worker_id'] = $worker_id_filter;
    }
    if ($name_filter !== '') {
        $params['name'] = $name_filter;
    }
    if ($date_from !== '') {
        $params['date_from'] = $date_from;
    }
    if ($date_to !== '') {
        $params['date_to'] = $date_to;
    }
    if ($sort_by !== '') {
        $params['sort_by'] = $sort_by;
    }
    if ($sort_dir !== '') {
        $params['sort_dir'] = $sort_dir;
    }
    return 'manage-workers.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Workers - TaskRabbit Admin</title>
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
                    <h1 class="h2">Manage Workers</h1>
                    <div class="btn-group">
                        <a href="<?php echo worker_filter_url('all', $worker_id_filter, $name_filter, $date_from, $date_to, $sort_by, $sort_dir); ?>" class="btn btn-sm btn-outline-primary <?php echo $filter == 'all' ? 'active' : ''; ?>">All</a>
                        <a href="<?php echo worker_filter_url('pending', $worker_id_filter, $name_filter, $date_from, $date_to, $sort_by, $sort_dir); ?>" class="btn btn-sm btn-outline-warning <?php echo $filter == 'pending' ? 'active' : ''; ?>">Pending</a>
                        <a href="<?php echo worker_filter_url('approved', $worker_id_filter, $name_filter, $date_from, $date_to, $sort_by, $sort_dir); ?>" class="btn btn-sm btn-outline-success <?php echo $filter == 'approved' ? 'active' : ''; ?>">Approved</a>
                        <a href="<?php echo worker_filter_url('rejected', $worker_id_filter, $name_filter, $date_from, $date_to, $sort_by, $sort_dir); ?>" class="btn btn-sm btn-outline-danger <?php echo $filter == 'rejected' ? 'active' : ''; ?>">Rejected</a>
                        <a href="<?php echo worker_filter_url('blocked', $worker_id_filter, $name_filter, $date_from, $date_to, $sort_by, $sort_dir); ?>" class="btn btn-sm btn-outline-dark <?php echo $filter == 'blocked' ? 'active' : ''; ?>">Blocked</a>
                    </div>
                </div>

                <?php echo $message; ?>

                <div class="card shadow mb-3">
                    <div class="card-body">
                        <form method="GET">
                            <input type="hidden" name="filter" value="<?php echo htmlspecialchars($filter); ?>">
                            <div class="d-flex gap-2 flex-wrap mb-3">
                                <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#workerFilterOptions" aria-expanded="<?php echo $has_filter_values ? 'true' : 'false'; ?>" aria-controls="workerFilterOptions">
                                    <i class="fas fa-filter me-1"></i> Filter
                                </button>
                                <button class="btn btn-outline-dark btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#workerSortOptions" aria-expanded="<?php echo $has_sort_values ? 'true' : 'false'; ?>" aria-controls="workerSortOptions">
                                    <i class="fas fa-sort me-1"></i> Sort
                                </button>
                                <a href="manage-workers.php" class="btn btn-outline-secondary btn-sm">
                                    <i class="fas fa-rotate-left me-1"></i> Reset
                                </a>
                                <button type="submit" class="btn btn-primary btn-sm">
                                    Apply
                                </button>
                            </div>

                            <div id="workerFilterOptions" class="collapse<?php echo $has_filter_values ? ' show' : ''; ?>">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-2">
                                        <label class="form-label">Worker ID</label>
                                        <input type="number" min="1" name="worker_id" class="form-control" value="<?php echo $worker_id_filter > 0 ? $worker_id_filter : ''; ?>">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Name / Email / Phone / Skills</label>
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
                                </div>
                            </div>

                            <div id="workerSortOptions" class="collapse<?php echo $has_sort_values ? ' show' : ''; ?>">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <label class="form-label">Sort By</label>
                                        <select name="sort_by" class="form-select">
                                            <option value="registered" <?php echo $sort_by === 'registered' ? 'selected' : ''; ?>>Registered Date</option>
                                            <option value="id" <?php echo $sort_by === 'id' ? 'selected' : ''; ?>>Worker ID</option>
                                            <option value="name" <?php echo $sort_by === 'name' ? 'selected' : ''; ?>>Name</option>
                                            <option value="email" <?php echo $sort_by === 'email' ? 'selected' : ''; ?>>Email</option>
                                            <option value="city" <?php echo $sort_by === 'city' ? 'selected' : ''; ?>>City</option>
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
                                        <th>Photo</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th>City</th>
                                        <th>Skills</th>
                                        <th>Status</th>
                                        <th>Registered</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($worker = mysqli_fetch_assoc($workers)): ?>
                                    <tr>
                                        <td><?php echo $worker['id']; ?></td>
                                        <td>
                                            <?php if($worker['profile_photo']): ?>
                                                <img src="../<?php echo WORKER_PHOTO_DIR . $worker['profile_photo']; ?>" width="40" height="40" class="rounded-circle">
                                            <?php else: ?>
                                                <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                                    <?php echo strtoupper(substr($worker['full_name'], 0, 1)); ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td><strong><?php echo $worker['full_name']; ?></strong></td>
                                        <td><?php echo $worker['email']; ?></td>
                                        <td><?php echo $worker['phone']; ?></td>
                                        <td><?php echo $worker['city']; ?></td>
                                        <td><small><?php echo $worker['skills']; ?></small></td>
                                        <td>
                                            <?php
                                            $badge_class = 'secondary';
                                            if($worker['status'] == 'approved') $badge_class = 'success';
                                            elseif($worker['status'] == 'pending') $badge_class = 'warning';
                                            elseif($worker['status'] == 'rejected') $badge_class = 'danger';
                                            elseif($worker['status'] == 'blocked') $badge_class = 'dark';
                                            ?>
                                            <span class="badge bg-<?php echo $badge_class; ?>"><?php echo ucfirst($worker['status']); ?></span>
                                        </td>
                                        <td><?php echo date('M d, Y', strtotime($worker['created_at'])); ?></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button class="btn btn-info" onclick="viewWorker(<?php echo htmlspecialchars(json_encode($worker)); ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                
                                                <?php if($worker['status'] == 'pending'): ?>
                                                    <a href="?action=approve&id=<?php echo $worker['id']; ?>" class="btn btn-success" onclick="return confirm('Approve this worker?')">
                                                        <i class="fas fa-check"></i>
                                                    </a>
                                                    <a href="?action=reject&id=<?php echo $worker['id']; ?>" class="btn btn-danger" onclick="return confirm('Reject this worker?')">
                                                        <i class="fas fa-times"></i>
                                                    </a>
                                                <?php elseif($worker['status'] == 'approved'): ?>
                                                    <a href="?action=block&id=<?php echo $worker['id']; ?>" class="btn btn-warning" onclick="return confirm('Block this worker?')">
                                                        <i class="fas fa-ban"></i>
                                                    </a>
                                                <?php elseif($worker['status'] == 'blocked'): ?>
                                                    <a href="?action=unblock&id=<?php echo $worker['id']; ?>" class="btn btn-success" onclick="return confirm('Unblock this worker?')">
                                                        <i class="fas fa-unlock"></i>
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <a href="?action=delete&id=<?php echo $worker['id']; ?>" class="btn btn-danger" onclick="return confirm('Delete this worker permanently?')">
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

    <!-- View Worker Modal -->
    <div class="modal fade" id="viewWorkerModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Worker Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-4 text-center">
                            <img id="worker_photo" src="" class="img-fluid rounded-circle mb-3" style="max-width: 150px;">
                            <h5 id="worker_name"></h5>
                            <p class="text-muted" id="worker_email"></p>
                        </div>
                        <div class="col-md-8">
                            <table class="table table-bordered">
                                <tr>
                                    <th>Phone</th>
                                    <td id="worker_phone"></td>
                                </tr>
                                <tr>
                                    <th>Address</th>
                                    <td id="worker_address"></td>
                                </tr>
                                <tr>
                                    <th>City</th>
                                    <td id="worker_city"></td>
                                </tr>
                                <tr>
                                    <th>Skills</th>
                                    <td id="worker_skills"></td>
                                </tr>
                                <tr>
                                    <th>Bank Account Holder</th>
                                    <td id="worker_bank_account_name"></td>
                                </tr>
                                <tr>
                                    <th>Bank Account Number</th>
                                    <td id="worker_bank_account_number"></td>
                                </tr>
                                <tr>
                                    <th>IFSC</th>
                                    <td id="worker_bank_ifsc"></td>
                                </tr>
                                <tr>
                                    <th>Total Earnings</th>
                                    <td id="worker_earnings"></td>
                                </tr>
                                <tr>
                                    <th>Availability</th>
                                    <td id="worker_availability"></td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td id="worker_status"></td>
                                </tr>
                                <tr>
                                    <th>Registered</th>
                                    <td id="worker_created"></td>
                                </tr>
                            </table>
                            <div class="d-flex gap-2 flex-wrap" id="worker_documents"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewWorker(worker) {
            document.getElementById('worker_name').textContent = worker.full_name;
            document.getElementById('worker_email').textContent = worker.email;
            document.getElementById('worker_phone').textContent = worker.phone;
            document.getElementById('worker_address').textContent = worker.address || 'N/A';
            document.getElementById('worker_city').textContent = worker.city || 'N/A';
            document.getElementById('worker_skills').textContent = worker.skills || 'N/A';
            document.getElementById('worker_bank_account_name').textContent = worker.bank_account_name || 'N/A';
            document.getElementById('worker_bank_account_number').textContent = worker.bank_account_number || 'N/A';
            document.getElementById('worker_bank_ifsc').textContent = worker.bank_ifsc || 'N/A';
            document.getElementById('worker_earnings').textContent = 'Rs ' + parseFloat(worker.total_earnings || 0).toFixed(2);
            document.getElementById('worker_availability').textContent = worker.availability;
            document.getElementById('worker_status').innerHTML = '<span class="badge bg-primary">' + worker.status + '</span>';
            document.getElementById('worker_created').textContent = new Date(worker.created_at).toLocaleDateString();
            
            if(worker.profile_photo) {
                document.getElementById('worker_photo').src = '../<?php echo WORKER_PHOTO_DIR; ?>' + worker.profile_photo;
            } else {
                document.getElementById('worker_photo').src = 'https://via.placeholder.com/150';
            }

            const docs = [];
            if (worker.id_proof) {
                docs.push('<a href="../<?php echo WORKER_ID_DIR; ?>' + encodeURIComponent(worker.id_proof) + '" target="_blank" class="btn btn-sm btn-primary"><i class="fas fa-id-card me-1"></i>ID Proof</a>');
            }
            if (worker.profile_photo) {
                docs.push('<a href="../<?php echo WORKER_PHOTO_DIR; ?>' + encodeURIComponent(worker.profile_photo) + '" target="_blank" class="btn btn-sm btn-outline-info"><i class="fas fa-image me-1"></i>Profile Photo</a>');
            }
            if (worker.passbook_image) {
                docs.push('<a href="../<?php echo WORKER_PASSBOOK_DIR; ?>' + encodeURIComponent(worker.passbook_image) + '" target="_blank" class="btn btn-sm btn-outline-success"><i class="fas fa-book me-1"></i>Passbook Image</a>');
            }
            document.getElementById('worker_documents').innerHTML = docs.length ? docs.join('') : '<span class="text-muted">No uploaded documents available.</span>';
            
            new bootstrap.Modal(document.getElementById('viewWorkerModal')).show();
        }
    </script>
</body>
</html>


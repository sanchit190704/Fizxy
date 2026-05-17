<?php
require_once '../config.php';

if (!is_worker_logged_in()) {
    redirect('worker/login.php');
}

ensure_notifications_table();
$worker_id = $_SESSION['worker_id'];
$worker = get_worker_data($worker_id);

if (isset($_GET['mark_read'])) {
    $id = intval($_GET['mark_read']);
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE id = $id AND worker_id = $worker_id");
    redirect('worker/notifications.php');
}

if (isset($_POST['mark_all_read'])) {
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE worker_id = $worker_id");
}

$notifications = mysqli_query(
    $conn,
    "SELECT * FROM notifications WHERE worker_id = $worker_id ORDER BY created_at DESC LIMIT 100"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Worker Notifications - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Notifications</h2>
        <form method="POST">
            <button class="btn btn-outline-primary btn-sm" name="mark_all_read" type="submit">Mark All Read</button>
        </form>
    </div>

    <?php if ($notifications && mysqli_num_rows($notifications) > 0): ?>
        <div class="list-group">
            <?php while ($n = mysqli_fetch_assoc($notifications)): ?>
                <div class="list-group-item <?php echo !$n['is_read'] ? 'list-group-item-info' : ''; ?>">
                    <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1"><?php echo htmlspecialchars($n['title']); ?></h6>
                        <small><?php echo date('M d, Y h:i A', strtotime($n['created_at'])); ?></small>
                    </div>
                    <p class="mb-2"><?php echo htmlspecialchars($n['message']); ?></p>
                    <?php if (!$n['is_read']): ?>
                        <a class="btn btn-sm btn-primary" href="notifications.php?mark_read=<?php echo (int)$n['id']; ?>">Mark Read</a>
                    <?php else: ?>
                        <span class="badge bg-success">Read</span>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No notifications yet.</div>
    <?php endif; ?>
</div>
</body>
</html>

<?php
require_once '../config.php';

if (!is_logged_in()) {
    redirect('auth/login.php');
}

ensure_notifications_table();
$user_id = $_SESSION['user_id'];
$user = get_user_data($user_id);

function notification_booking_id($title, $message) {
    $haystack = (string)$title . ' ' . (string)$message;
    if (preg_match('/#(\d+)/', $haystack, $match)) {
        return (int)$match[1];
    }
    return 0;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['notification_action'], $_POST['booking_id'])) {
    $action = sanitize($_POST['notification_action']);
    $booking_id = (int)$_POST['booking_id'];

    $booking = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT id, worker_id, status, completion_requested_at, completion_auto_closed
             FROM bookings
             WHERE id = $booking_id AND user_id = $user_id
             LIMIT 1"
        )
    );

    if ($booking) {
        if ($action === 'approve_completion' && !empty($booking['completion_requested_at']) && $booking['status'] !== 'completed' && (int)($booking['completion_auto_closed'] ?? 0) !== 2) {
            $status_set_sql = build_booking_status_update_clause('completed');
            mysqli_query(
                $conn,
                "UPDATE bookings
                 SET $status_set_sql,
                     completion_auto_closed = 0
                 WHERE id = $booking_id AND user_id = $user_id"
            );

            if (!empty($booking['worker_id'])) {
                sync_worker_availability_by_bookings((int)$booking['worker_id']);
                notify_worker((int)$booking['worker_id'], 'Completion Approved', 'Customer approved completion for booking #' . $booking_id . '.', 'job', true);
            }
            redirect('user/bookings.php?msg=approved');
        }

        if ($action === 'reject_completion' && !empty($booking['completion_requested_at']) && $booking['status'] !== 'completed') {
            mysqli_query(
                $conn,
                "UPDATE bookings
                 SET completion_requested_at = NULL,
                     completion_auto_closed = 2,
                     status = CASE WHEN status = 'arrived' THEN 'arrived' ELSE 'in_progress' END
                 WHERE id = $booking_id AND user_id = $user_id"
            );

            if (!empty($booking['worker_id'])) {
                sync_worker_availability_by_bookings((int)$booking['worker_id']);
                notify_worker((int)$booking['worker_id'], 'Completion Rejected', 'Customer rejected completion for booking #' . $booking_id . '. Continue work and request approval again.', 'job', true);
            }
            redirect('user/bookings.php?msg=rejected');
        }
    }

    redirect('user/notifications.php');
}

// Opening notifications marks all as read so bell dot disappears.
mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id AND is_read = 0");

$notifications = mysqli_query(
    $conn,
    "SELECT * FROM notifications WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 100"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - TaskRabbit</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/user-panel.css">
</head>
<body>
<?php include '../includes/navbar.php'; ?>

<div class="container py-4">
    <section class="user-page-head mb-3">
        <h2 class="mb-0">Notifications</h2>
    </section>

    <?php if ($notifications && mysqli_num_rows($notifications) > 0): ?>
        <div class="panel-card p-0 overflow-hidden">
            <div class="list-group list-group-flush">
                <?php while ($n = mysqli_fetch_assoc($notifications)): ?>
                    <?php
                        $booking_id = notification_booking_id($n['title'] ?? '', $n['message'] ?? '');
                        $target = 'dashboard.php';
                        if ($booking_id > 0) {
                            $target = 'bookings.php';
                        } elseif (($n['type'] ?? '') === 'booking' || ($n['type'] ?? '') === 'job') {
                            $target = 'bookings.php';
                        }

                        $show_completion_actions = false;
                        if ($booking_id > 0) {
                            $completion_booking = mysqli_fetch_assoc(
                                mysqli_query(
                                    $conn,
                                    "SELECT id, status, completion_requested_at, completion_auto_closed
                                     FROM bookings
                                     WHERE id = $booking_id AND user_id = $user_id
                                     LIMIT 1"
                                )
                            );
                            $is_approval_notification =
                                (($n['type'] ?? '') === 'completion_approval')
                                || (stripos((string)($n['title'] ?? ''), 'completion approval') !== false);

                            $show_completion_actions = $is_approval_notification
                                && $completion_booking
                                && !empty($completion_booking['completion_requested_at'])
                                && $completion_booking['status'] !== 'completed'
                                && (int)($completion_booking['completion_auto_closed'] ?? 0) !== 2;
                        }
                    ?>
                    <div class="list-group-item notification-item <?php echo !$n['is_read'] ? 'list-group-item-light' : ''; ?>" data-href="<?php echo htmlspecialchars($target); ?>" role="button" tabindex="0">
                        <div class="d-flex w-100 justify-content-between">
                            <h6 class="mb-1"><?php echo htmlspecialchars($n['title']); ?></h6>
                            <small><?php echo date('M d, Y h:i A', strtotime($n['created_at'])); ?></small>
                        </div>
                        <p class="mb-2"><?php echo htmlspecialchars($n['message']); ?></p>
                        <?php if ($show_completion_actions): ?>
                            <div class="d-flex gap-2 notification-actions">
                                <form method="POST" class="mb-0">
                                    <input type="hidden" name="booking_id" value="<?php echo (int)$booking_id; ?>">
                                    <button class="btn btn-sm btn-success" type="submit" name="notification_action" value="approve_completion">Approve</button>
                                </form>
                                <form method="POST" class="mb-0">
                                    <input type="hidden" name="booking_id" value="<?php echo (int)$booking_id; ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit" name="notification_action" value="reject_completion">Reject</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="panel-card">
            <p class="text-muted mb-0">No notifications yet.</p>
        </div>
    <?php endif; ?>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.notification-item').forEach(function (item) {
        item.addEventListener('click', function () {
            var href = item.getAttribute('data-href');
            if (href) window.location.href = href;
        });

        item.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                var href = item.getAttribute('data-href');
                if (href) window.location.href = href;
            }
        });
    });

    document.querySelectorAll('.notification-actions, .notification-actions *').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    });
});
</script>
</body>
</html>

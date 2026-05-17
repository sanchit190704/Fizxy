<?php
require_once '../config.php';

$booking_id = isset($_GET['booking_id']) ? (int)$_GET['booking_id'] : 0;
$image = isset($_GET['image']) ? trim((string)$_GET['image']) : '';
$image = basename($image);

if ($booking_id <= 0 || $image === '') {
    http_response_code(400);
    exit('Bad request');
}

$booking = mysqli_fetch_assoc(
    mysqli_query(
        $conn,
        "SELECT id, user_id, worker_id, completion_proof_image, proof_uploaded_at, completion_approved_at, created_at
         FROM bookings
         WHERE id = $booking_id
         LIMIT 1"
    )
);

if (!$booking || empty($booking['completion_proof_image'])) {
    http_response_code(404);
    exit('Not found');
}

$images = array_values(array_filter(array_map('trim', explode(',', (string)$booking['completion_proof_image']))));
if (!in_array($image, $images, true)) {
    http_response_code(404);
    exit('Not found');
}

$is_admin = is_admin_logged_in();
$is_user_owner = is_logged_in() && (int)$booking['user_id'] === (int)($_SESSION['user_id'] ?? 0);
$is_worker_owner = is_worker_logged_in() && (int)$booking['worker_id'] === (int)($_SESSION['worker_id'] ?? 0);

if (!$is_admin && !$is_user_owner && !$is_worker_owner) {
    http_response_code(403);
    exit('Forbidden');
}

if (!$is_admin && !booking_proof_visible_to_non_admin($booking)) {
    http_response_code(403);
    exit('Proof visibility expired');
}

$path = JOB_PROOF_DIR . $image;
if (!file_exists($path)) {
    http_response_code(404);
    exit('Not found');
}

$mime = function_exists('mime_content_type') ? mime_content_type($path) : 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
readfile($path);
exit();

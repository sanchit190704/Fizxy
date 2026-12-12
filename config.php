<?php
// Database Configuration
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') === false ? '' : getenv('DB_PASS'));
define('DB_NAME', getenv('DB_NAME') ?: 'taskrabbit_platform');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Set charset to utf8
mysqli_set_charset($conn, "utf8");

function detect_app_cookie_path() {
    $document_root = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $project_root = realpath(__DIR__);

    if ($document_root !== false && $project_root !== false) {
        $normalized_doc_root = str_replace('\\', '/', rtrim($document_root, '\\/'));
        $normalized_project_root = str_replace('\\', '/', rtrim($project_root, '\\/'));

        if (stripos($normalized_project_root, $normalized_doc_root) === 0) {
            $relative_project_path = trim(substr($normalized_project_root, strlen($normalized_doc_root)), '/');
            if ($relative_project_path !== '') {
                return '/' . $relative_project_path . '/';
            }
        }
    }

    return '/';
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Use standard PHP session handling
    // Set cookie parameters for better compatibility
    $cookie_params = [
        'lifetime' => 0, // Cookie expires when browser closes
        'path' => '/',
        'domain' => '',
        'secure' => getenv('RENDER') === 'true' || !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax'
    ];
    
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params($cookie_params);
    } else {
        session_set_cookie_params(
            $cookie_params['lifetime'],
            $cookie_params['path'] . '; samesite=' . $cookie_params['samesite'],
            $cookie_params['domain'],
            $cookie_params['secure'],
            $cookie_params['httponly']
        );
    }

    session_start();
}

// Worker session timeout (configurable from admin settings; default 10 minutes)
if (is_worker_logged_in()) {
    $worker_session_timeout_minutes = max(1, (int)get_setting('worker_session_timeout_minutes', '10'));
    $worker_session_timeout_seconds = $worker_session_timeout_minutes * 60;
    $script_name_for_timeout = strtolower((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $is_worker_area_request = strpos($script_name_for_timeout, '/worker/') !== false;

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $worker_session_timeout_seconds)) {
        unset($_SESSION['worker_id'], $_SESSION['worker_name'], $_SESSION['last_activity']);
        if ($is_worker_area_request) {
            redirect('worker/login.php');
        }
    }
    if (is_worker_logged_in()) {
        $_SESSION['last_activity'] = time();
    }
}

// Base URL (auto-detected from document root + project directory)
$http_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (string)$_SERVER['SERVER_PORT'] === '443');
$scheme = (getenv('RENDER') === 'true' || $is_https) ? 'https' : 'http';

$document_root = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
$project_root = realpath(__DIR__);
$base_path = '/';

if ($document_root !== false && $project_root !== false) {
    $normalized_doc_root = str_replace('\\', '/', rtrim($document_root, '\\/'));
    $normalized_project_root = str_replace('\\', '/', rtrim($project_root, '\\/'));

    if (stripos($normalized_project_root, $normalized_doc_root) === 0) {
        $relative_project_path = trim(substr($normalized_project_root, strlen($normalized_doc_root)), '/');
        $base_path = $relative_project_path === '' ? '/' : '/' . $relative_project_path . '/';
    }
}

// Fallback: derive app base from URL path of current script, useful for Alias/vhost paths like /workerpanel4
$script_name = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$script_filename = isset($_SERVER['SCRIPT_FILENAME']) ? realpath($_SERVER['SCRIPT_FILENAME']) : false;
if ($project_root !== false && $script_filename !== false && $script_name !== '') {
    $normalized_project_root = str_replace('\\', '/', rtrim($project_root, '\\/'));
    $normalized_script_filename = str_replace('\\', '/', rtrim($script_filename, '\\/'));

    if (stripos($normalized_script_filename, $normalized_project_root) === 0) {
        $relative_script_path = str_replace('\\', '/', substr($normalized_script_filename, strlen($normalized_project_root)));
        $relative_script_path = ltrim($relative_script_path, '/');
        $script_name_normalized = str_replace('\\', '/', $script_name);

        if ($relative_script_path !== '' && str_ends_with($script_name_normalized, '/' . $relative_script_path)) {
            $computed_base = substr($script_name_normalized, 0, -strlen('/' . $relative_script_path));
            $computed_base = '/' . trim((string)$computed_base, '/');
            $base_path = rtrim($computed_base, '/') . '/';
            if ($base_path === '//') {
                $base_path = '/';
            }
        }
    }
}

define('BASE_URL', $scheme . '://' . $http_host . $base_path);

// Google Maps API Key (Replace with your actual API key)
define('GOOGLE_MAPS_API_KEY', 'YOUR_GOOGLE_MAPS_API_KEY_HERE');

// Upload directories
define('UPLOAD_DIR', 'uploads/');
define('WORKER_ID_DIR', UPLOAD_DIR . 'worker_ids/');
define('WORKER_PHOTO_DIR', UPLOAD_DIR . 'worker_photos/');
define('WORKER_PASSBOOK_DIR', UPLOAD_DIR . 'worker_passbooks/');
define('JOB_PROOF_DIR', UPLOAD_DIR . 'job_proofs/');
define('WITHDRAWAL_PASSBOOK_DIR', UPLOAD_DIR . 'withdrawal_passbooks/');
define('SITE_ASSET_DIR', UPLOAD_DIR . 'site_assets/');

// Create upload directories if they don't exist
if (!file_exists(WORKER_ID_DIR)) {
    mkdir(WORKER_ID_DIR, 0777, true);
}
if (!file_exists(WORKER_PHOTO_DIR)) {
    mkdir(WORKER_PHOTO_DIR, 0777, true);
}
if (!file_exists(WORKER_PASSBOOK_DIR)) {
    mkdir(WORKER_PASSBOOK_DIR, 0777, true);
}
if (!file_exists(JOB_PROOF_DIR)) {
    mkdir(JOB_PROOF_DIR, 0777, true);
}
if (!file_exists(WITHDRAWAL_PASSBOOK_DIR)) {
    mkdir(WITHDRAWAL_PASSBOOK_DIR, 0777, true);
}
if (!file_exists(SITE_ASSET_DIR)) {
    mkdir(SITE_ASSET_DIR, 0777, true);
}

// Helper Functions
function sanitize($data) {
    global $conn;
    return mysqli_real_escape_string($conn, trim($data));
}

function ensure_user_password_reset_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'reset_token' => "ALTER TABLE users ADD COLUMN reset_token VARCHAR(255) NULL AFTER sms_notifications",
        'reset_expiry' => "ALTER TABLE users ADD COLUMN reset_expiry DATETIME NULL AFTER reset_token"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_worker_password_reset_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'reset_token' => "ALTER TABLE workers ADD COLUMN reset_token VARCHAR(255) NULL AFTER experience_years",
        'reset_expiry' => "ALTER TABLE workers ADD COLUMN reset_expiry DATETIME NULL AFTER reset_token"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM workers LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function redirect($url) {
    $target = trim((string)$url);
    if ($target === '') {
        $target = BASE_URL;
    } elseif (!preg_match('/^https?:\/\//i', $target)) {
        // Treat project-relative paths consistently (e.g. ../worker/login.php -> worker/login.php).
        while (strpos($target, '../') === 0) {
            $target = substr($target, 3);
        }
        while (strpos($target, './') === 0) {
            $target = substr($target, 2);
        }
        if (strpos($target, '/') === 0) {
            $target = rtrim(BASE_URL, '/') . $target;
        } else {
            $target = rtrim(BASE_URL, '/') . '/' . ltrim($target, '/');
        }
    }

    header("Location: " . $target);
    exit();
}

function app_url($path = '') {
    $base = rtrim(BASE_URL, '/');
    $path = ltrim((string)$path, '/');

    return $path === '' ? ($base . '/') : ($base . '/' . $path);
}

function get_platform_name() {
    return get_setting('platform_name', 'TaskRabbit');
}

function get_site_logo_path() {
    return trim((string)get_setting('site_logo_path', ''));
}

function get_site_logo_url() {
    $path = ltrim(get_site_logo_path(), '/');
    if ($path === '') {
        return '';
    }

    $absolute_path = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
    if (!file_exists($absolute_path)) {
        return '';
    }

    return app_url($path);
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function is_worker_logged_in() {
    return isset($_SESSION['worker_id']);
}

function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

function start_login_otp($role, $identifier, $account_id, $target = '') {
    $normalized_identifier = strtolower(trim((string)$identifier));
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);

    $_SESSION['login_otp'] = [
        'role' => (string)$role,
        'identifier' => $normalized_identifier,
        'account_id' => (int)$account_id,
        'target' => (string)$target,
        'code' => $code,
        'expires_at' => time() + 300,
        'attempts' => 0
    ];

    return $code;
}

function get_login_otp_context($role) {
    if (!isset($_SESSION['login_otp']) || !is_array($_SESSION['login_otp'])) {
        return null;
    }

    $otp = $_SESSION['login_otp'];
    if (($otp['role'] ?? '') !== (string)$role) {
        return null;
    }

    if (!isset($otp['expires_at']) || time() > (int)$otp['expires_at']) {
        unset($_SESSION['login_otp']);
        return null;
    }

    return $otp;
}

function clear_login_otp() {
    unset($_SESSION['login_otp']);
}

function verify_login_otp($role, $identifier, $code) {
    $otp = get_login_otp_context($role);
    if (!$otp) {
        return ['ok' => false, 'message' => 'OTP expired. Please request a new OTP.'];
    }

    $normalized_identifier = strtolower(trim((string)$identifier));
    if ($normalized_identifier !== ($otp['identifier'] ?? '')) {
        return ['ok' => false, 'message' => 'OTP is tied to a different account. Please request a new OTP.'];
    }

    if (!preg_match('/^\d{6}$/', (string)$code)) {
        return ['ok' => false, 'message' => 'Enter a valid 6-digit OTP.'];
    }

    if ((int)($otp['attempts'] ?? 0) >= 5) {
        clear_login_otp();
        return ['ok' => false, 'message' => 'Too many failed attempts. Please request a new OTP.'];
    }

    if (!hash_equals((string)$otp['code'], (string)$code)) {
        $_SESSION['login_otp']['attempts'] = (int)($_SESSION['login_otp']['attempts'] ?? 0) + 1;
        return ['ok' => false, 'message' => 'Invalid OTP.'];
    }

    $account_id = (int)($otp['account_id'] ?? 0);
    clear_login_otp();

    if ($account_id <= 0) {
        return ['ok' => false, 'message' => 'Invalid OTP session.'];
    }

    return ['ok' => true, 'account_id' => $account_id];
}

function get_user_data($user_id) {
    global $conn;
    $query = "SELECT * FROM users WHERE id = " . intval($user_id);
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function get_worker_data($worker_id) {
    global $conn;
    $worker_id = intval($worker_id);
    sync_worker_availability_by_bookings($worker_id);
    $query = "SELECT * FROM workers WHERE id = " . $worker_id;
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function normalize_worker_skill_value($value) {
    $value = strtolower(trim((string)$value));
    $value = preg_replace('/\s+/', ' ', $value);
    return $value;
}

function get_worker_skill_tokens($skills) {
    $parts = explode(',', (string)$skills);
    $tokens = [];

    foreach ($parts as $part) {
        $normalized = normalize_worker_skill_value($part);
        if ($normalized !== '') {
            $tokens[$normalized] = true;
        }
    }

    return array_keys($tokens);
}

function worker_can_do_service($worker_skills, $service_name, $category_name = '') {
    $tokens = get_worker_skill_tokens($worker_skills);
    if (empty($tokens)) {
        return false;
    }

    $service_name = normalize_worker_skill_value($service_name);
    $category_name = normalize_worker_skill_value($category_name);

    return in_array($service_name, $tokens, true) || ($category_name !== '' && in_array($category_name, $tokens, true));
}

function worker_can_do_all_selected_services($worker_skills, array $services) {
    foreach ($services as $service) {
        $service_name = (string)($service['name'] ?? $service['service_name'] ?? '');
        $category_name = (string)($service['category_name'] ?? '');
        if (!worker_can_do_service($worker_skills, $service_name, $category_name)) {
            return false;
        }
    }

    return !empty($services);
}

function get_admin_data($admin_id) {
    global $conn;
    $query = "SELECT * FROM admin WHERE id = " . intval($admin_id);
    $result = mysqli_query($conn, $query);
    return mysqli_fetch_assoc($result);
}

function sync_worker_availability_by_bookings($worker_id) {
    global $conn;

    $worker_id = (int)$worker_id;
    if ($worker_id <= 0) {
        return;
    }

    $active_jobs_result = mysqli_query(
        $conn,
        "SELECT COUNT(*) AS active_count
         FROM bookings
         WHERE worker_id = $worker_id
           AND status IN ('assigned', 'scheduled', 'confirmed', 'arrived', 'in_progress')"
    );
    $active_jobs_row = $active_jobs_result ? mysqli_fetch_assoc($active_jobs_result) : null;
    $active_count = $active_jobs_row ? (int)$active_jobs_row['active_count'] : 0;

    $worker_result = mysqli_query($conn, "SELECT availability FROM workers WHERE id = $worker_id LIMIT 1");
    $worker = $worker_result ? mysqli_fetch_assoc($worker_result) : null;
    if (!$worker) {
        return;
    }

    $current = (string)$worker['availability'];

    if ($active_count > 0) {
        if ($current !== 'busy') {
            mysqli_query($conn, "UPDATE workers SET availability = 'busy' WHERE id = $worker_id");
        }
        return;
    }

    if ($current === 'busy') {
        mysqli_query($conn, "UPDATE workers SET availability = 'available' WHERE id = $worker_id");
    }
}

function format_price($price) {
    return '₹' . number_format($price, 2);
}

function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M d, Y', $time);
}

function ensure_booking_completion_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'booked_at' => "ALTER TABLE bookings ADD COLUMN booked_at DATETIME NULL AFTER booking_time",
        'confirmed_at' => "ALTER TABLE bookings ADD COLUMN confirmed_at DATETIME NULL AFTER booked_at",
        'assigned_at' => "ALTER TABLE bookings ADD COLUMN assigned_at DATETIME NULL AFTER confirmed_at",
        'scheduled_at' => "ALTER TABLE bookings ADD COLUMN scheduled_at DATETIME NULL AFTER assigned_at",
        'arrived_at' => "ALTER TABLE bookings ADD COLUMN arrived_at DATETIME NULL AFTER scheduled_time",
        'started_at' => "ALTER TABLE bookings ADD COLUMN started_at DATETIME NULL AFTER arrived_at",
        'completed_at' => "ALTER TABLE bookings ADD COLUMN completed_at DATETIME NULL AFTER started_at",
        'cancelled_at' => "ALTER TABLE bookings ADD COLUMN cancelled_at DATETIME NULL AFTER completed_at",
        'last_status_updated_at' => "ALTER TABLE bookings ADD COLUMN last_status_updated_at DATETIME NULL AFTER cancelled_at",
        'completion_requested_at' => "ALTER TABLE bookings ADD COLUMN completion_requested_at DATETIME NULL AFTER arrived_at",
        'completion_approved_at' => "ALTER TABLE bookings ADD COLUMN completion_approved_at DATETIME NULL AFTER completion_requested_at",
        'completion_proof_image' => "ALTER TABLE bookings ADD COLUMN completion_proof_image VARCHAR(255) NULL AFTER completion_approved_at",
        'proof_uploaded_at' => "ALTER TABLE bookings ADD COLUMN proof_uploaded_at DATETIME NULL AFTER completion_proof_image",
        'completion_auto_closed' => "ALTER TABLE bookings ADD COLUMN completion_auto_closed TINYINT(1) DEFAULT 0 AFTER proof_uploaded_at"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM bookings LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    mysqli_query($conn, "UPDATE bookings SET booked_at = COALESCE(booked_at, created_at) WHERE booked_at IS NULL");
    mysqli_query($conn, "UPDATE bookings SET last_status_updated_at = COALESCE(last_status_updated_at, created_at) WHERE last_status_updated_at IS NULL");

    $ensured = true;
}

function build_booking_status_update_clause($status) {
    $status = trim((string)$status);
    $allowed_status = ['pending', 'confirmed', 'assigned', 'scheduled', 'arrived', 'in_progress', 'completed', 'cancelled'];
    if (!in_array($status, $allowed_status, true)) {
        return '';
    }

    $safe_status = sanitize($status);
    $set_parts = [
        "status = '$safe_status'",
        "last_status_updated_at = NOW()"
    ];

    if ($status === 'confirmed') {
        $set_parts[] = "confirmed_at = COALESCE(confirmed_at, NOW())";
    } elseif ($status === 'assigned') {
        $set_parts[] = "assigned_at = COALESCE(assigned_at, NOW())";
    } elseif ($status === 'scheduled') {
        $set_parts[] = "scheduled_at = COALESCE(scheduled_at, NOW())";
    } elseif ($status === 'arrived') {
        $set_parts[] = "arrived_at = COALESCE(arrived_at, NOW())";
    } elseif ($status === 'in_progress') {
        $set_parts[] = "started_at = COALESCE(started_at, NOW())";
    } elseif ($status === 'completed') {
        $set_parts[] = "completed_at = COALESCE(completed_at, NOW())";
        $set_parts[] = "completion_approved_at = COALESCE(completion_approved_at, NOW())";
    } elseif ($status === 'cancelled') {
        $set_parts[] = "cancelled_at = COALESCE(cancelled_at, NOW())";
    }

    return implode(', ', $set_parts);
}

function ensure_user_geo_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'latitude' => "ALTER TABLE users ADD COLUMN latitude DECIMAL(10, 8) NULL AFTER city",
        'longitude' => "ALTER TABLE users ADD COLUMN longitude DECIMAL(11, 8) NULL AFTER latitude"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_user_preference_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'dark_mode' => "ALTER TABLE users ADD COLUMN dark_mode TINYINT(1) DEFAULT 0 AFTER status",
        'email_notifications' => "ALTER TABLE users ADD COLUMN email_notifications TINYINT(1) DEFAULT 1 AFTER dark_mode",
        'sms_notifications' => "ALTER TABLE users ADD COLUMN sms_notifications TINYINT(1) DEFAULT 0 AFTER email_notifications"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_worker_preference_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'dark_mode' => "ALTER TABLE workers ADD COLUMN dark_mode TINYINT(1) DEFAULT 0 AFTER availability",
        'email_notifications' => "ALTER TABLE workers ADD COLUMN email_notifications TINYINT(1) DEFAULT 1 AFTER dark_mode",
        'sms_notifications' => "ALTER TABLE workers ADD COLUMN sms_notifications TINYINT(1) DEFAULT 0 AFTER email_notifications",
        'job_alerts' => "ALTER TABLE workers ADD COLUMN job_alerts TINYINT(1) DEFAULT 1 AFTER sms_notifications"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM workers LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_booking_coupon_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'coupon_code' => "ALTER TABLE bookings ADD COLUMN coupon_code VARCHAR(50) NULL AFTER payment_ref",
        'discount_amount' => "ALTER TABLE bookings ADD COLUMN discount_amount DECIMAL(10, 2) DEFAULT 0.00 AFTER booking_fee"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM bookings LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_booking_tip_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'tip_amount' => "ALTER TABLE bookings ADD COLUMN tip_amount DECIMAL(10, 2) DEFAULT 0.00 AFTER discount_amount"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM bookings LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_notifications_table() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $table_exists = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'notifications'")) > 0;
    if (!$table_exists) {
        mysqli_query(
            $conn,
            "CREATE TABLE notifications (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NULL,
                worker_id INT NULL,
                title VARCHAR(200) NOT NULL,
                message TEXT NOT NULL,
                type VARCHAR(50) DEFAULT 'general',
                is_read TINYINT(1) DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_user_read (user_id, is_read),
                INDEX idx_worker_read (worker_id, is_read)
            )"
        );
    }

    $ensured = true;
}

function ensure_offers_and_coupons_tables() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $offers_exists = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'offers'")) > 0;
    if (!$offers_exists) {
        mysqli_query(
            $conn,
            "CREATE TABLE offers (
                id INT PRIMARY KEY AUTO_INCREMENT,
                title VARCHAR(150) NOT NULL,
                description TEXT NULL,
                discount_type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
                discount_value DECIMAL(10, 2) NOT NULL,
                min_order_amount DECIMAL(10, 2) DEFAULT 0.00,
                max_discount_amount DECIMAL(10, 2) NULL,
                start_date DATE NULL,
                end_date DATE NULL,
                target_audience ENUM('all_users','specific_users') DEFAULT 'all_users',
                status ENUM('active','inactive') DEFAULT 'active',
                created_by INT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )"
        );
    }

    $offer_users_exists = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'offer_users'")) > 0;
    if (!$offer_users_exists) {
        mysqli_query(
            $conn,
            "CREATE TABLE offer_users (
                id INT PRIMARY KEY AUTO_INCREMENT,
                offer_id INT NOT NULL,
                user_id INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                UNIQUE KEY uniq_offer_user (offer_id, user_id)
            )"
        );
    }

    $coupons_exists = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'coupons'")) > 0;
    if (!$coupons_exists) {
        mysqli_query(
            $conn,
            "CREATE TABLE coupons (
                id INT PRIMARY KEY AUTO_INCREMENT,
                offer_id INT NOT NULL,
                code VARCHAR(50) UNIQUE NOT NULL,
                usage_limit INT NULL,
                used_count INT DEFAULT 0,
                per_user_limit INT DEFAULT 1,
                status ENUM('active','inactive') DEFAULT 'active',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )"
        );
    }

    $coupon_usages_exists = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'coupon_usages'")) > 0;
    if (!$coupon_usages_exists) {
        mysqli_query(
            $conn,
            "CREATE TABLE coupon_usages (
                id INT PRIMARY KEY AUTO_INCREMENT,
                coupon_id INT NOT NULL,
                user_id INT NOT NULL,
                booking_id INT NULL,
                used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_coupon_user (coupon_id, user_id)
            )"
        );
    }

    $ensured = true;
}

function ensure_worker_payout_columns() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $required_columns = [
        'bank_account_name' => "ALTER TABLE workers ADD COLUMN bank_account_name VARCHAR(120) NULL AFTER total_earnings",
        'bank_account_number' => "ALTER TABLE workers ADD COLUMN bank_account_number VARCHAR(40) NULL AFTER bank_account_name",
        'bank_ifsc' => "ALTER TABLE workers ADD COLUMN bank_ifsc VARCHAR(20) NULL AFTER bank_account_number",
        'upi_id' => "ALTER TABLE workers ADD COLUMN upi_id VARCHAR(120) NULL AFTER bank_ifsc",
        'passbook_image' => "ALTER TABLE workers ADD COLUMN passbook_image VARCHAR(255) NULL AFTER upi_id"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM workers LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_worker_withdrawals_table() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS worker_withdrawals (
            id INT PRIMARY KEY AUTO_INCREMENT,
            worker_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            method VARCHAR(50) NOT NULL DEFAULT 'bank_transfer',
            account_holder_name VARCHAR(120) NULL,
            account_number VARCHAR(40) NULL,
            ifsc_code VARCHAR(20) NULL,
            passbook_image VARCHAR(255) NULL,
            account_details TEXT NULL,
            status ENUM('pending','processing','paid','rejected') NOT NULL DEFAULT 'pending',
            admin_note TEXT NULL,
            requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            processed_at DATETIME NULL,
            INDEX idx_worker_status (worker_id, status),
            INDEX idx_requested_at (requested_at),
            CONSTRAINT fk_worker_withdrawals_worker FOREIGN KEY (worker_id) REFERENCES workers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $required_columns = [
        'account_holder_name' => "ALTER TABLE worker_withdrawals ADD COLUMN account_holder_name VARCHAR(120) NULL AFTER method",
        'account_number' => "ALTER TABLE worker_withdrawals ADD COLUMN account_number VARCHAR(40) NULL AFTER account_holder_name",
        'ifsc_code' => "ALTER TABLE worker_withdrawals ADD COLUMN ifsc_code VARCHAR(20) NULL AFTER account_number",
        'passbook_image' => "ALTER TABLE worker_withdrawals ADD COLUMN passbook_image VARCHAR(255) NULL AFTER ifsc_code"
    ];

    foreach ($required_columns as $column_name => $alter_sql) {
        $column_exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM worker_withdrawals LIKE '$column_name'")) > 0;
        if (!$column_exists) {
            mysqli_query($conn, $alter_sql);
        }
    }

    $ensured = true;
}

function ensure_worker_wallet_balance_column() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $exists = mysqli_num_rows(mysqli_query($conn, "SHOW COLUMNS FROM workers LIKE 'wallet_balance'")) > 0;
    if (!$exists) {
        mysqli_query($conn, "ALTER TABLE workers ADD COLUMN wallet_balance DECIMAL(10,2) NOT NULL DEFAULT 0.00 AFTER total_earnings");
    }

    $ensured = true;
}

function ensure_wallet_tables() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    ensure_worker_wallet_balance_column();

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS payouts (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            week_start_date DATE NOT NULL,
            week_end_date DATE NOT NULL,
            payout_amount DECIMAL(10,2) NOT NULL,
            status ENUM('pending','processed','failed','cancelled') NOT NULL DEFAULT 'processed',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            processed_at DATETIME NULL,
            UNIQUE KEY uniq_week_user (user_id, week_start_date, week_end_date),
            INDEX idx_payout_created (created_at),
            CONSTRAINT fk_payouts_worker FOREIGN KEY (user_id) REFERENCES workers(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    mysqli_query(
        $conn,
        "CREATE TABLE IF NOT EXISTS wallet_transactions (
            id INT PRIMARY KEY AUTO_INCREMENT,
            user_id INT NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            type ENUM('credit','debit','payout','withdrawal') NOT NULL,
            booking_id INT NULL,
            payout_id INT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_wallet_user_time (user_id, created_at),
            INDEX idx_wallet_type_time (type, created_at),
            UNIQUE KEY uniq_credit_booking (booking_id, type),
            CONSTRAINT fk_wallet_worker FOREIGN KEY (user_id) REFERENCES workers(id) ON DELETE CASCADE,
            CONSTRAINT fk_wallet_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
            CONSTRAINT fk_wallet_payout FOREIGN KEY (payout_id) REFERENCES payouts(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
    );

    $ensured = true;
}

function get_last_week_window($reference_ts = null) {
    $ref = $reference_ts === null ? time() : (int)$reference_ts;
    $current_monday_ts = strtotime('monday this week 00:00:00', $ref);
    $last_monday_ts = strtotime('-7 days', $current_monday_ts);
    $last_sunday_ts = $current_monday_ts - 1;

    return [
        'start' => date('Y-m-d H:i:s', $last_monday_ts),
        'end' => date('Y-m-d H:i:s', $last_sunday_ts),
        'start_date' => date('Y-m-d', $last_monday_ts),
        'end_date' => date('Y-m-d', $last_sunday_ts)
    ];
}

function get_this_week_window($reference_ts = null) {
    $ref = $reference_ts === null ? time() : (int)$reference_ts;
    $current_monday_ts = strtotime('monday this week 00:00:00', $ref);

    return [
        'start' => date('Y-m-d H:i:s', $current_monday_ts),
        'end' => date('Y-m-d H:i:s', $ref),
        'start_date' => date('Y-m-d', $current_monday_ts),
        'end_date' => date('Y-m-d', $ref)
    ];
}

function recalculate_worker_wallet_balance($worker_id) {
    global $conn;
    ensure_wallet_tables();

    $worker_id = (int)$worker_id;
    if ($worker_id <= 0) {
        return 0.0;
    }

    $row = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT COALESCE(SUM(CASE WHEN type = 'credit' THEN amount ELSE -amount END), 0) AS balance
             FROM wallet_transactions
             WHERE user_id = $worker_id"
        )
    );

    $balance = (float)($row['balance'] ?? 0);
    mysqli_query($conn, "UPDATE workers SET wallet_balance = $balance WHERE id = $worker_id");
    return $balance;
}

function get_worker_wallet_balance($worker_id, $recalculate = false) {
    global $conn;
    ensure_wallet_tables();

    $worker_id = (int)$worker_id;
    if ($worker_id <= 0) {
        return 0.0;
    }

    if ($recalculate) {
        return recalculate_worker_wallet_balance($worker_id);
    }

    $row = mysqli_fetch_assoc(mysqli_query($conn, "SELECT wallet_balance FROM workers WHERE id = $worker_id LIMIT 1"));
    return (float)($row['wallet_balance'] ?? 0);
}

function sync_worker_wallet_credits_from_completed_bookings($worker_id = null) {
    global $conn;
    ensure_wallet_tables();

    $worker_filter = '';
    if ($worker_id !== null) {
        $wid = (int)$worker_id;
        if ($wid > 0) {
            $worker_filter = " AND b.worker_id = $wid";
        }
    }

    $query = mysqli_query(
        $conn,
        "SELECT b.id, b.worker_id, b.total_price,
                COALESCE(b.completed_at, b.completion_approved_at, b.created_at) AS credit_created_at
         FROM bookings b
         LEFT JOIN wallet_transactions wt
           ON wt.booking_id = b.id
          AND wt.type = 'credit'
         WHERE b.status = 'completed'
           AND b.worker_id IS NOT NULL
           AND wt.id IS NULL
           $worker_filter
         ORDER BY b.id ASC"
    );

    if (!$query) {
        return 0;
    }

    $inserted = 0;
    while ($row = mysqli_fetch_assoc($query)) {
        $booking_id = (int)$row['id'];
        $uid = (int)$row['worker_id'];
        $amount = (float)$row['total_price'];
        $created_at = sanitize((string)$row['credit_created_at']);

        if ($uid <= 0 || $amount <= 0) {
            continue;
        }

        $insert_ok = mysqli_query(
            $conn,
            "INSERT INTO wallet_transactions (user_id, amount, type, booking_id, created_at)
             VALUES ($uid, $amount, 'credit', $booking_id, '$created_at')"
        );

        if ($insert_ok) {
            mysqli_query($conn, "UPDATE workers SET wallet_balance = wallet_balance + $amount WHERE id = $uid");
            $inserted++;
        }
    }

    return $inserted;
}

function get_last_week_earnings_total() {
    global $conn;
    ensure_wallet_tables();
    $window = get_last_week_window();
    $start = sanitize($window['start']);
    $end = sanitize($window['end']);

    $row = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT COALESCE(SUM(amount), 0) AS total
             FROM wallet_transactions
             WHERE type = 'credit'
               AND created_at BETWEEN '$start' AND '$end'"
        )
    );

    return (float)($row['total'] ?? 0);
}

function get_this_week_earnings_total() {
    global $conn;
    ensure_wallet_tables();
    $window = get_this_week_window();
    $start = sanitize($window['start']);
    $end = sanitize($window['end']);

    $row = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT COALESCE(SUM(amount), 0) AS total
             FROM wallet_transactions
             WHERE type = 'credit'
               AND created_at BETWEEN '$start' AND '$end'"
        )
    );

    return (float)($row['total'] ?? 0);
}

function process_last_week_payouts($force = false) {
    global $conn;

    ensure_wallet_tables();
    ensure_site_settings_table();

    if (!$force) {
        $today_weekday = (int)date('N');
        if ($today_weekday !== 1) {
            return ['processed' => 0, 'skipped' => 0, 'message' => 'Payout is processed only on Monday.'];
        }

        $auto_enabled = get_setting('auto_payout_enabled', '1') === '1';
        if (!$auto_enabled) {
            return ['processed' => 0, 'skipped' => 0, 'message' => 'Auto payout is disabled.'];
        }
    }

    sync_worker_wallet_credits_from_completed_bookings();

    $window = get_last_week_window();
    $start = sanitize($window['start']);
    $end = sanitize($window['end']);
    $week_start_date = sanitize($window['start_date']);
    $week_end_date = sanitize($window['end_date']);

    $credits = mysqli_query(
        $conn,
        "SELECT user_id, COALESCE(SUM(amount), 0) AS week_earnings
         FROM wallet_transactions
         WHERE type = 'credit'
           AND created_at BETWEEN '$start' AND '$end'
         GROUP BY user_id"
    );

    if (!$credits) {
        return ['processed' => 0, 'skipped' => 0, 'message' => 'Unable to fetch weekly earnings.'];
    }

    $processed = 0;
    $skipped = 0;

    while ($row = mysqli_fetch_assoc($credits)) {
        $user_id = (int)$row['user_id'];
        $week_earnings = (float)$row['week_earnings'];

        if ($user_id <= 0 || $week_earnings <= 0) {
            $skipped++;
            continue;
        }

        $already = mysqli_num_rows(
            mysqli_query(
                $conn,
                "SELECT id FROM payouts
                 WHERE user_id = $user_id
                   AND week_start_date = '$week_start_date'
                   AND week_end_date = '$week_end_date'
                 LIMIT 1"
            )
        ) > 0;

        if ($already) {
            $skipped++;
            continue;
        }

        mysqli_begin_transaction($conn);
        $ok = true;

        $insert_payout = mysqli_query(
            $conn,
            "INSERT INTO payouts (user_id, week_start_date, week_end_date, payout_amount, status, processed_at)
             VALUES ($user_id, '$week_start_date', '$week_end_date', $week_earnings, 'processed', NOW())"
        );
        if (!$insert_payout) {
            $ok = false;
        }

        $payout_id = $insert_payout ? (int)mysqli_insert_id($conn) : 0;
        if ($ok) {
            $insert_txn = mysqli_query(
                $conn,
                "INSERT INTO wallet_transactions (user_id, amount, type, payout_id, created_at)
                 VALUES ($user_id, $week_earnings, 'payout', $payout_id, NOW())"
            );
            if (!$insert_txn) {
                $ok = false;
            }
        }

        if ($ok) {
            $balance_update = mysqli_query($conn, "UPDATE workers SET wallet_balance = wallet_balance - $week_earnings WHERE id = $user_id");
            if (!$balance_update) {
                $ok = false;
            }
        }

        if ($ok) {
            mysqli_commit($conn);
            $processed++;
        } else {
            mysqli_rollback($conn);
            $skipped++;
        }
    }

    return [
        'processed' => $processed,
        'skipped' => $skipped,
        'message' => 'Weekly payout process completed.'
    ];
}

function notify_user($user_id, $title, $message, $type = 'general') {
    global $conn;
    ensure_notifications_table();
    ensure_user_preference_columns();

    $user_id = intval($user_id);
    if ($user_id <= 0) {
        return false;
    }

    $pref = mysqli_fetch_assoc(mysqli_query($conn, "SELECT email_notifications, sms_notifications FROM users WHERE id = $user_id LIMIT 1"));
    if (!$pref) {
        return false;
    }

    if (empty($pref['email_notifications']) && empty($pref['sms_notifications'])) {
        return false;
    }

    $title = sanitize($title);
    $message = sanitize($message);
    $type = sanitize($type);

    return mysqli_query(
        $conn,
        "INSERT INTO notifications (user_id, worker_id, title, message, type, is_read)
         VALUES ($user_id, NULL, '$title', '$message', '$type', 0)"
    );
}

function notify_worker($worker_id, $title, $message, $type = 'general', $is_job_alert = false) {
    global $conn;
    ensure_notifications_table();
    ensure_worker_preference_columns();

    $worker_id = intval($worker_id);
    if ($worker_id <= 0) {
        return false;
    }

    $pref = mysqli_fetch_assoc(
        mysqli_query(
            $conn,
            "SELECT email_notifications, sms_notifications, job_alerts
             FROM workers
             WHERE id = $worker_id
             LIMIT 1"
        )
    );
    if (!$pref) {
        return false;
    }

    if ($is_job_alert && empty($pref['job_alerts'])) {
        return false;
    }

    if (empty($pref['email_notifications']) && empty($pref['sms_notifications']) && !$is_job_alert) {
        return false;
    }

    $title = sanitize($title);
    $message = sanitize($message);
    $type = sanitize($type);

    return mysqli_query(
        $conn,
        "INSERT INTO notifications (user_id, worker_id, title, message, type, is_read)
         VALUES (NULL, $worker_id, '$title', '$message', '$type', 0)"
    );
}

function validate_coupon_for_user($coupon_code, $user_id, $order_amount) {
    global $conn;
    ensure_offers_and_coupons_tables();

    $coupon_code = sanitize($coupon_code);
    $user_id = intval($user_id);
    $order_amount = (float)$order_amount;

    if ($coupon_code === '') {
        return ['valid' => false, 'message' => 'Coupon code is required.'];
    }

    $query = mysqli_query(
        $conn,
        "SELECT c.*, o.id AS offer_id, o.title, o.discount_type, o.discount_value, o.min_order_amount,
                o.max_discount_amount, o.start_date, o.end_date, o.target_audience, o.status AS offer_status
         FROM coupons c
         JOIN offers o ON o.id = c.offer_id
         WHERE c.code = '$coupon_code' AND c.status = 'active'
         LIMIT 1"
    );
    $coupon = $query ? mysqli_fetch_assoc($query) : null;

    if (!$coupon) {
        return ['valid' => false, 'message' => 'Invalid or inactive coupon code.'];
    }

    if ($coupon['offer_status'] !== 'active') {
        return ['valid' => false, 'message' => 'This offer is not active.'];
    }

    $today = date('Y-m-d');
    if (!empty($coupon['start_date']) && $coupon['start_date'] > $today) {
        return ['valid' => false, 'message' => 'This coupon is not active yet.'];
    }
    if (!empty($coupon['end_date']) && $coupon['end_date'] < $today) {
        return ['valid' => false, 'message' => 'This coupon has expired.'];
    }

    if ($coupon['target_audience'] === 'specific_users') {
        $allowed = mysqli_num_rows(
            mysqli_query($conn, "SELECT id FROM offer_users WHERE offer_id = {$coupon['offer_id']} AND user_id = $user_id LIMIT 1")
        ) > 0;
        if (!$allowed) {
            return ['valid' => false, 'message' => 'This coupon is not available for your account.'];
        }
    }

    if (!empty($coupon['usage_limit']) && (int)$coupon['used_count'] >= (int)$coupon['usage_limit']) {
        return ['valid' => false, 'message' => 'Coupon usage limit has been reached.'];
    }

    $user_usage_count = mysqli_fetch_assoc(
        mysqli_query($conn, "SELECT COUNT(*) AS cnt FROM coupon_usages WHERE coupon_id = {$coupon['id']} AND user_id = $user_id")
    );
    $used_by_user = (int)($user_usage_count['cnt'] ?? 0);
    if (!empty($coupon['per_user_limit']) && $used_by_user >= (int)$coupon['per_user_limit']) {
        return ['valid' => false, 'message' => 'You have already used this coupon the maximum number of times.'];
    }

    $min_order_amount = (float)($coupon['min_order_amount'] ?? 0);
    if ($order_amount < $min_order_amount) {
        return ['valid' => false, 'message' => 'Minimum order amount for this coupon is ' . number_format($min_order_amount, 2) . '.'];
    }

    $discount = 0.0;
    if ($coupon['discount_type'] === 'percent') {
        $discount = $order_amount * ((float)$coupon['discount_value'] / 100);
    } else {
        $discount = (float)$coupon['discount_value'];
    }

    $max_discount = (float)($coupon['max_discount_amount'] ?? 0);
    if ($max_discount > 0 && $discount > $max_discount) {
        $discount = $max_discount;
    }

    if ($discount > $order_amount) {
        $discount = $order_amount;
    }

    return [
        'valid' => true,
        'coupon' => $coupon,
        'discount' => round($discount, 2),
        'message' => 'Coupon applied successfully.'
    ];
}

function ensure_site_settings_table() {
    global $conn;
    static $ensured = false;

    if ($ensured) {
        return;
    }

    $table_exists = mysqli_num_rows(mysqli_query($conn, "SHOW TABLES LIKE 'site_settings'")) > 0;
    if (!$table_exists) {
        $create_query = "CREATE TABLE site_settings (
                            setting_key VARCHAR(100) PRIMARY KEY,
                            setting_value TEXT NOT NULL,
                            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        )";
        mysqli_query($conn, $create_query);
    }

    $default_settings = [
        'auto_assign_recommended_worker' => '1',
        'auto_payout_enabled' => '1',
        'wallet_reserved_amount' => '200',
        'booking_fee_percent' => '10',
        'worker_session_timeout_minutes' => '10',
        'proof_visibility_hours_user_worker' => '24',
        'proof_retention_days' => '15',
        'worker_min_proof_images' => '2',
        'require_proof_before_approval' => '1',
        'platform_name' => 'TaskRabbit',
        'support_email' => 'support@example.com',
        'support_phone' => '',
        'site_logo_path' => ''
    ];

    foreach ($default_settings as $key => $value) {
        $key_escaped = sanitize($key);
        $exists = mysqli_num_rows(
            mysqli_query($conn, "SELECT setting_key FROM site_settings WHERE setting_key = '$key_escaped' LIMIT 1")
        ) > 0;

        if (!$exists) {
            $value_escaped = sanitize($value);
            mysqli_query(
                $conn,
                "INSERT INTO site_settings (setting_key, setting_value) VALUES ('$key_escaped', '$value_escaped')"
            );
        }
    }

    $ensured = true;
}

function get_setting($key, $default = null) {
    global $conn;
    ensure_site_settings_table();

    $key = sanitize($key);
    $query = mysqli_query($conn, "SELECT setting_value FROM site_settings WHERE setting_key = '$key' LIMIT 1");
    if ($query && mysqli_num_rows($query) > 0) {
        $row = mysqli_fetch_assoc($query);
        return $row['setting_value'];
    }

    return $default;
}

function get_ui_setting($key, $default = null) {
    $raw = get_setting($key, $default);
    if ($raw === null || $raw === '') {
        return $default;
    }
    if (is_json($raw)) {
        return json_decode($raw, true);
    }
    return $raw;
}

function is_json($string) {
    json_decode($string);
    return (json_last_error() == JSON_ERROR_NONE);
}


function set_setting($key, $value) {
    global $conn;
    ensure_site_settings_table();

    $key = sanitize($key);
    $value = sanitize((string)$value);

    $query = "INSERT INTO site_settings (setting_key, setting_value)
              VALUES ('$key', '$value')
              ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";
    return mysqli_query($conn, $query);
}

function booking_proof_timestamp($booking) {
    if (!empty($booking['proof_uploaded_at'])) {
        return strtotime($booking['proof_uploaded_at']);
    }
    if (!empty($booking['completion_approved_at'])) {
        return strtotime($booking['completion_approved_at']);
    }
    if (!empty($booking['created_at'])) {
        return strtotime($booking['created_at']);
    }
    return 0;
}

function booking_proof_visible_to_non_admin($booking) {
    $ts = booking_proof_timestamp($booking);
    if ($ts <= 0) {
        return false;
    }
    $hours = max(1, (int)get_setting('proof_visibility_hours_user_worker', '24'));
    return (time() - $ts) <= ($hours * 60 * 60);
}

function cleanup_old_booking_proofs() {
    global $conn;
    static $cleaned = false;

    if ($cleaned || !table_exists('bookings')) {
        return;
    }

    $query = mysqli_query(
        $conn,
        "SELECT id, completion_proof_image, proof_uploaded_at, completion_approved_at, created_at
         FROM bookings
         WHERE completion_proof_image IS NOT NULL
           AND completion_proof_image <> ''"
    );

    if (!$query) {
        $cleaned = true;
        return;
    }

    while ($row = mysqli_fetch_assoc($query)) {
        $ts = booking_proof_timestamp($row);
        if ($ts <= 0) {
            continue;
        }

        $retention_days = max(1, (int)get_setting('proof_retention_days', '15'));
        if ((time() - $ts) < ($retention_days * 24 * 60 * 60)) {
            continue;
        }

        $images = array_values(array_filter(array_map('trim', explode(',', (string)$row['completion_proof_image']))));
        foreach ($images as $img) {
            $safe = basename($img);
            $path = JOB_PROOF_DIR . $safe;
            if ($safe !== '' && file_exists($path)) {
                @unlink($path);
            }
        }

        $booking_id = (int)$row['id'];
        mysqli_query(
            $conn,
            "UPDATE bookings
             SET completion_proof_image = NULL,
                 proof_uploaded_at = NULL
             WHERE id = $booking_id"
        );
    }

    $cleaned = true;
}

function table_exists($table_name) {
    global $conn;
    $table_name = sanitize($table_name);
    $result = mysqli_query($conn, "SHOW TABLES LIKE '$table_name'");
    return $result && mysqli_num_rows($result) > 0;
}

function ensure_app_schema() {
    static $bootstrapped = false;
    if ($bootstrapped) {
        return;
    }

    if (table_exists('users')) {
        ensure_user_preference_columns();
        ensure_user_geo_columns();
    }

    if (table_exists('workers')) {
        ensure_worker_preference_columns();
        ensure_worker_payout_columns();
    }

    if (table_exists('bookings')) {
        ensure_booking_completion_columns();
        ensure_booking_coupon_columns();
        ensure_booking_tip_columns();
    }

    ensure_notifications_table();
    ensure_offers_and_coupons_tables();
    ensure_worker_withdrawals_table();
    ensure_wallet_tables();
    ensure_site_settings_table();
    cleanup_old_booking_proofs();

    $bootstrapped = true;
}

ensure_app_schema();
?>


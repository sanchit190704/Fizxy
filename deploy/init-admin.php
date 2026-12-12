<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = new mysqli(getenv('DB_HOST'), getenv('DB_USER'), getenv('DB_PASS'), getenv('DB_NAME'), 3306);
    if ($db->query('SELECT id FROM admin LIMIT 1')->num_rows !== 0) {
        exit;
    }
    $password = getenv('FIXZY_ADMIN_PASSWORD');
    if (!is_string($password) || strlen($password) < 16) {
        throw new RuntimeException('Admin bootstrap password is missing or too short.');
    }
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $statement = $db->prepare("INSERT INTO admin (username, email, password) VALUES ('admin', 'admin@fixzy.invalid', ?)");
    $statement->bind_param('s', $hash);
    $statement->execute();
} catch (Throwable $error) {
    fwrite(STDERR, "Waiting for the database and admin bootstrap configuration.\n");
    exit(1);
}

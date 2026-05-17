<?php
require_once dirname(__DIR__) . '/config.php';

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    echo "This script is CLI only.\n";
    exit(1);
}

$result = process_last_week_payouts(false);

echo '[' . date('Y-m-d H:i:s') . '] ';
echo 'Weekly payout run -> Processed: ' . (int)($result['processed'] ?? 0);
echo ', Skipped: ' . (int)($result['skipped'] ?? 0);
echo ', Message: ' . (string)($result['message'] ?? '');
echo PHP_EOL;

<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/listings.php';
require_once __DIR__ . '/../includes/requests.php';

$refunded = weva_billing_process_due_refunds(250);
printf("WEVA automatic refunds processed: %d%s", $refunded, PHP_EOL);

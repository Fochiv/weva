<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/listings.php';
require_once __DIR__ . '/includes/listing-media.php';

header('X-Content-Type-Options: nosniff');
$imageId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$preview = ($_GET['preview'] ?? '') === '1';
if ($preview) {
    auth_start_session();
}
listing_stream_image($imageId === false || $imageId === null ? 0 : (int) $imageId, $preview);

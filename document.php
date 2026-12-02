<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/listings.php';
require_once __DIR__ . '/includes/listing-media.php';

auth_start_session();
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
$documentId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
listing_stream_document($documentId === false || $documentId === null ? 0 : (int) $documentId);

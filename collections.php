<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/listings.php';
require_once __DIR__ . '/includes/collections.php';

auth_start_session();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');

$respond = static function (int $status, array $payload): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    $respond(405, ['ok' => false, 'error' => 'method_not_allowed']);
}
if (!auth_csrf_is_valid()) {
    $respond(419, ['ok' => false, 'error' => 'csrf_expired']);
}

$user = auth_current_user();
if ($user === null) {
    $respond(401, ['ok' => false, 'error' => 'authentication_required']);
}
if (!in_array((string) $user['role_code'], ['user', 'owner', 'agent'], true)) {
    $respond(403, ['ok' => false, 'error' => 'role_forbidden']);
}

$payload = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($payload)) {
    $respond(400, ['ok' => false, 'error' => 'invalid_payload']);
}

try {
    $userId = (int) $user['id'];
    $action = $payload['action'] ?? '';
    if ($action === 'favorite') {
        $listingId = filter_var($payload['listing_id'] ?? null, FILTER_VALIDATE_INT);
        if ($listingId === false || $listingId === null || $listingId < 1 || !is_bool($payload['saved'] ?? null)) {
            $respond(422, ['ok' => false, 'error' => 'invalid_favorite']);
        }
        collection_set_favorite($userId, $listingId, $payload['saved']);
        $respond(200, ['ok' => true, 'favorites' => collection_favorite_ids($userId)]);
    }

    if ($action === 'compare') {
        if (!is_array($payload['listing_ids'] ?? null)) {
            $respond(422, ['ok' => false, 'error' => 'invalid_comparison']);
        }
        $ids = collection_normalize_ids($payload['listing_ids'], 4);
        if (count($ids) > 3) {
            $respond(422, ['ok' => false, 'error' => 'comparison_limit']);
        }
        $savedIds = collection_update_comparison($userId, $ids);
        $respond(200, ['ok' => true, 'comparisons' => $savedIds]);
    }

    if ($action === 'sync') {
        $result = collection_merge_browser_state(
            $userId,
            is_array($payload['favorites'] ?? null) ? $payload['favorites'] : [],
            is_array($payload['comparisons'] ?? null) ? $payload['comparisons'] : []
        );
        $respond(200, ['ok' => true] + $result);
    }

    $respond(422, ['ok' => false, 'error' => 'unknown_action']);
} catch (InvalidArgumentException $error) {
    $respond(422, ['ok' => false, 'error' => 'invalid_selection']);
} catch (Throwable $error) {
    error_log('WEVA collection action failed: ' . $error->getMessage());
    $respond(500, ['ok' => false, 'error' => 'save_failed']);
}

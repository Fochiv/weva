<?php
declare(strict_types=1);

$testDriver = getenv('WEVA_TEST_DB_DRIVER') ?: 'sqlite';
$testDatabase = null;
if ($testDriver === 'sqlite') {
    $testDatabase = sys_get_temp_dir() . '/weva-billing-' . bin2hex(random_bytes(6)) . '.sqlite';
    putenv('WEVA_DB_DRIVER=sqlite');
    putenv('WEVA_SQLITE_PATH=' . $testDatabase);
} elseif ($testDriver === 'mysql') {
    if (getenv('WEVA_DB_NAME') !== 'weva_billing_test') {
        throw new RuntimeException('MySQL billing tests only run against the disposable weva_billing_test database.');
    }
    putenv('WEVA_DB_DRIVER=mysql');
} else {
    throw new RuntimeException('WEVA_TEST_DB_DRIVER must be sqlite or mysql.');
}

require_once __DIR__ . '/../database/migrate.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/listings.php';
require_once __DIR__ . '/../includes/requests.php';

function billing_test_expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Billing test failed: ' . $message);
    }
}

function billing_test_user(PDO $pdo, string $role, string $suffix): int
{
    $roleStatement = $pdo->prepare('SELECT id FROM roles WHERE code = ?');
    $roleStatement->execute([$role]);
    $roleId = (int) $roleStatement->fetchColumn();
    $insert = $pdo->prepare(
        'INSERT INTO users (role_id, email, password_hash) VALUES (?, ?, ?)'
    );
    $insert->execute([$roleId, 'billing-' . $suffix . '@example.test', password_hash('test-password', PASSWORD_DEFAULT)]);
    $userId = (int) $pdo->lastInsertId();
    $pdo->prepare(
        "INSERT INTO user_profiles (user_id, first_name, last_name, display_name, biography, preferred_language)
         VALUES (?, ?, '', ?, '', 'fr')"
    )->execute([$userId, ucfirst($role), ucfirst($role) . ' test']);
    return $userId;
}

function billing_test_listing(PDO $pdo, int $ownerId, string $suffix): int
{
    $categoryId = (int) $pdo->query('SELECT id FROM listing_categories ORDER BY id LIMIT 1')->fetchColumn();
    $statement = $pdo->prepare(
        "INSERT INTO listings (owner_user_id, category_id, title, description, status, availability_status)
         VALUES (?, ?, ?, '', 'published', 'available')"
    );
    $statement->execute([$ownerId, $categoryId, 'Billing test listing ' . $suffix]);
    return (int) $pdo->lastInsertId();
}

function billing_test_requests(PDO $pdo, int $listingId, int $requesterId, int $count): array
{
    $statement = $pdo->prepare(
        'INSERT INTO requests (listing_id, requester_user_id, intent) VALUES (?, ?, ?)'
    );
    $ids = [];
    for ($index = 0; $index < $count; $index++) {
        $statement->execute([$listingId, $requesterId, 'information']);
        $ids[] = (int) $pdo->lastInsertId();
    }
    return $ids;
}

try {
    $pdo = weva_db();
    $ownerId = billing_test_user($pdo, 'owner', 'owner');
    $requesterId = billing_test_user($pdo, 'user', 'requester');
    $adminId = billing_test_user($pdo, 'admin', 'admin');
    $pdo->prepare("INSERT INTO wallets (user_id, balance_amount) VALUES (?, 10000)")
        ->execute([$ownerId]);

    $fivePersonListing = billing_test_listing($pdo, $ownerId, 'five');
    $fiveIds = billing_test_requests($pdo, $fivePersonListing, $requesterId, 5);
    $fiveResult = weva_billing_accept_requests($fiveIds, $ownerId);
    billing_test_expect($fiveResult['total_amount'] === 1000, '5 selected requests use 250 FCFA each after one free contact.');
    billing_test_expect($fiveResult['free_count'] === 1 && $fiveResult['balance_after'] === 9000, 'The first accepted contact is free and the remaining four are debited atomically.');
    $counts = $pdo->query(
        "SELECT transaction_type, COUNT(*) AS amount FROM wallet_transactions
         WHERE request_id IN (" . implode(',', array_map('intval', $fiveIds)) . ")
         GROUP BY transaction_type"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    billing_test_expect((int) ($counts['contact_free'] ?? 0) === 1 && (int) ($counts['contact_charge'] ?? 0) === 4, 'Each accepted contact has one ledger entry.');

    $tenPersonListing = billing_test_listing($pdo, $ownerId, 'ten');
    $tenIds = billing_test_requests($pdo, $tenPersonListing, $requesterId, 10);
    $tenResult = weva_billing_accept_requests($tenIds, $ownerId);
    billing_test_expect($tenResult['total_amount'] === 1800, '10 selected requests use 200 FCFA each after one free contact.');

    $singleIds = billing_test_requests($pdo, $tenPersonListing, $requesterId, 1);
    $singleResult = weva_billing_accept_requests($singleIds, $ownerId);
    billing_test_expect($singleResult['total_amount'] === 300, 'A later one-person acceptance uses the individual rate.');

    $insufficientListing = billing_test_listing($pdo, $ownerId, 'insufficient');
    $freeRequest = billing_test_requests($pdo, $insufficientListing, $requesterId, 1);
    weva_billing_accept_requests($freeRequest, $ownerId);
    $paidRequest = billing_test_requests($pdo, $insufficientListing, $requesterId, 1);
    $pdo->prepare('UPDATE wallets SET balance_amount = 100 WHERE user_id = ?')->execute([$ownerId]);
    $balanceBeforeFailure = weva_billing_wallet_balance($ownerId);
    try {
        weva_billing_accept_requests($paidRequest, $ownerId);
        billing_test_expect(false, 'Insufficient credit must reject a paid acceptance.');
    } catch (WevaRequestActionException $error) {
        billing_test_expect($error->getMessage() === 'wallet_insufficient', 'Insufficient credit has a specific error.');
    }
    $paidStatus = $pdo->prepare('SELECT status FROM requests WHERE id = ?');
    $paidStatus->execute([$paidRequest[0]]);
    billing_test_expect($paidStatus->fetchColumn() === 'pending', 'Insufficient balance leaves the request pending.');
    billing_test_expect(weva_billing_wallet_balance($ownerId) === $balanceBeforeFailure, 'Insufficient balance does not change the wallet.');
    $pdo->prepare('UPDATE wallets SET balance_amount = 10000 WHERE user_id = ?')->execute([$ownerId]);

    $refundListing = billing_test_listing($pdo, $ownerId, 'refund');
    $refundFirst = billing_test_requests($pdo, $refundListing, $requesterId, 1);
    weva_billing_accept_requests($refundFirst, $ownerId);
    $refundPaid = billing_test_requests($pdo, $refundListing, $requesterId, 1);
    weva_billing_accept_requests($refundPaid, $ownerId);
    $pdo->prepare("UPDATE requests SET expires_at = '2000-01-01 00:00:00' WHERE id = ?")
        ->execute([$refundPaid[0]]);
    $beforeRefund = weva_billing_wallet_balance($ownerId);
    billing_test_expect(weva_billing_process_due_refunds(10) === 1, 'An expired paid contact is refunded.');
    billing_test_expect(weva_billing_wallet_balance($ownerId) === $beforeRefund + 300, 'The refund credits the listing owner wallet.');
    $expiredStatus = $pdo->prepare('SELECT status FROM requests WHERE id = ?');
    $expiredStatus->execute([$refundPaid[0]]);
    billing_test_expect($expiredStatus->fetchColumn() === 'expired', 'A paid unshared request changes to expired.');
    billing_test_expect(weva_billing_process_due_refunds(10) === 0, 'Running refunds again does not duplicate the credit.');
    $refundTransactions = $pdo->prepare("SELECT COUNT(*) FROM wallet_transactions WHERE request_id = ? AND transaction_type = 'refund'");
    $refundTransactions->execute([$refundPaid[0]]);
    billing_test_expect((int) $refundTransactions->fetchColumn() === 1, 'The refund ledger entry is idempotent.');
    $walletLedger = weva_billing_wallet_transactions($ownerId);
    billing_test_expect($walletLedger !== [], 'The wallet history returns recorded ledger entries.');
    $adminLedger = weva_billing_admin_transactions(200);
    billing_test_expect((bool) array_filter(
        $adminLedger,
        static fn (array $transaction): bool => (int) $transaction['request_id'] === $refundPaid[0]
            && $transaction['transaction_type'] === 'refund'
    ), 'Administrators can review refund transactions.');
    $adminRequests = weva_request_admin_list(200);
    billing_test_expect((bool) array_filter(
        $adminRequests,
        static fn (array $request): bool => (int) $request['id'] === $refundPaid[0]
            && (int) $request['refunded_amount'] === 300
    ), 'The admin request list shows the real refund amount.');

    $sharedListing = billing_test_listing($pdo, $ownerId, 'shared');
    $sharedFree = billing_test_requests($pdo, $sharedListing, $requesterId, 1);
    weva_billing_accept_requests($sharedFree, $ownerId);
    $sharedPaid = billing_test_requests($pdo, $sharedListing, $requesterId, 1);
    weva_billing_accept_requests($sharedPaid, $ownerId);
    $pdo->prepare("UPDATE requests SET expires_at = '2000-01-01 00:00:00', phone_shared_at = CURRENT_TIMESTAMP WHERE id = ?")
        ->execute([$sharedPaid[0]]);
    billing_test_expect(weva_billing_process_due_refunds(10) === 0, 'A shared number prevents refund.');

    $cancelledListing = billing_test_listing($pdo, $ownerId, 'cancelled');
    $cancelledFree = billing_test_requests($pdo, $cancelledListing, $requesterId, 1);
    weva_billing_accept_requests($cancelledFree, $ownerId);
    $cancelledPaid = billing_test_requests($pdo, $cancelledListing, $requesterId, 1);
    weva_billing_accept_requests($cancelledPaid, $ownerId);
    weva_request_cancel($cancelledPaid[0], $requesterId);
    $pdo->prepare("UPDATE requests SET expires_at = '2000-01-01 00:00:00' WHERE id = ?")
        ->execute([$cancelledPaid[0]]);
    $beforeCancelledRefund = weva_billing_wallet_balance($ownerId);
    billing_test_expect(weva_billing_process_due_refunds(10) === 1, 'A cancelled accepted contact is refunded after expiry.');
    billing_test_expect(weva_billing_wallet_balance($ownerId) === $beforeCancelledRefund + 300, 'Cancelled contact refund returns to the wallet.');
    $cancelledStatus = $pdo->prepare('SELECT status FROM requests WHERE id = ?');
    $cancelledStatus->execute([$cancelledPaid[0]]);
    billing_test_expect($cancelledStatus->fetchColumn() === 'cancelled', 'Refunding does not overwrite a prior cancellation.');

    weva_billing_save_admin_rules($adminId, [
        'individual_amount' => 350,
        'group_5_amount' => 275,
        'group_5_min' => 4,
        'group_10_amount' => 225,
        'group_10_min' => 8,
        'refund_hours' => 24,
    ]);
    $updatedConfig = weva_billing_admin_config();
    billing_test_expect($updatedConfig['individual_amount'] === 350
        && $updatedConfig['group_5_min'] === 4
        && $updatedConfig['refund_hours'] === 24, 'Admin pricing and refund settings persist.');
    billing_test_expect(weva_billing_tier_for_group($pdo, 4)['amount_per_person'] === 275
        && weva_billing_tier_for_group($pdo, 8)['amount_per_person'] === 225, 'Admin changes update group thresholds and prices.');
    $auditCount = $pdo->query("SELECT COUNT(*) FROM admin_logs WHERE action_code = 'pricing_rules_updated'")->fetchColumn();
    billing_test_expect((int) $auditCount === 1, 'Admin pricing changes are audited.');

    echo "WEVA billing tests passed.\n";
} finally {
    if (is_string($testDatabase) && is_file($testDatabase)) {
        unlink($testDatabase);
    }
}

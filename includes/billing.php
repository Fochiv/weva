<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function weva_billing_refund_hours(?PDO $pdo = null): int
{
    $pdo ??= weva_db();
    $statement = $pdo->prepare("SELECT value_json FROM settings WHERE setting_key = 'request_refund_hours'");
    $statement->execute();
    $raw = $statement->fetchColumn();
    if (!is_string($raw)) {
        return 48;
    }

    $value = json_decode($raw, true);
    $hours = filter_var($value, FILTER_VALIDATE_INT);
    return $hours !== false && $hours >= 1 && $hours <= 720 ? $hours : 48;
}

function weva_billing_rules(?PDO $pdo = null): array
{
    $pdo ??= weva_db();
    $rows = $pdo->query(
        'SELECT rule_code, label_fr, label_en, min_people, max_people, amount_per_person, currency, is_active
         FROM pricing_rules ORDER BY sort_order, min_people'
    )->fetchAll();
    $rules = [];
    foreach ($rows as $row) {
        $rules[(string) $row['rule_code']] = $row;
    }

    foreach (['first_contact_free', 'individual_contact', 'group_5_to_9', 'group_10_plus'] as $requiredCode) {
        if (!isset($rules[$requiredCode])) {
            throw new RuntimeException('A required WEVA pricing rule is missing.');
        }
    }
    $groupFiveStart = (int) $rules['group_5_to_9']['min_people'];
    $groupTenStart = (int) $rules['group_10_plus']['min_people'];
    if ($groupFiveStart < 2 || $groupTenStart <= $groupFiveStart) {
        throw new RuntimeException('The configured WEVA pricing tiers overlap or are invalid.');
    }
    if ((int) $rules['individual_contact']['is_active'] !== 1
        || (int) $rules['group_5_to_9']['is_active'] !== 1
        || (int) $rules['group_10_plus']['is_active'] !== 1
    ) {
        throw new RuntimeException('A required WEVA pricing tier is inactive.');
    }

    return $rules;
}

function weva_billing_admin_config(?PDO $pdo = null): array
{
    $pdo ??= weva_db();
    $rules = weva_billing_rules($pdo);
    return [
        'individual_amount' => (int) $rules['individual_contact']['amount_per_person'],
        'group_5_amount' => (int) $rules['group_5_to_9']['amount_per_person'],
        'group_5_min' => (int) $rules['group_5_to_9']['min_people'],
        'group_10_amount' => (int) $rules['group_10_plus']['amount_per_person'],
        'group_10_min' => (int) $rules['group_10_plus']['min_people'],
        'refund_hours' => weva_billing_refund_hours($pdo),
    ];
}

function weva_billing_tier_for_group(PDO $pdo, int $groupSize): array
{
    if ($groupSize < 1) {
        throw new WevaRequestActionException('request_invalid');
    }
    $rules = weva_billing_rules($pdo);
    $groupFiveStart = (int) $rules['group_5_to_9']['min_people'];
    $groupTenStart = (int) $rules['group_10_plus']['min_people'];
    $ruleCode = $groupSize >= $groupTenStart
        ? 'group_10_plus'
        : ($groupSize >= $groupFiveStart ? 'group_5_to_9' : 'individual_contact');
    $rule = $rules[$ruleCode];

    return [
        'code' => $ruleCode,
        'label_fr' => (string) $rule['label_fr'],
        'label_en' => (string) $rule['label_en'],
        'min_people' => (int) $rule['min_people'],
        'max_people' => $rule['max_people'] === null ? null : (int) $rule['max_people'],
        'amount_per_person' => max(0, (int) $rule['amount_per_person']),
        'currency' => (string) $rule['currency'],
    ];
}

function weva_billing_wallet_balance(int $userId, ?PDO $pdo = null): int
{
    $pdo ??= weva_db();
    $statement = $pdo->prepare('SELECT balance_amount FROM wallets WHERE user_id = ? AND status = ?');
    $statement->execute([$userId, 'active']);
    $balance = $statement->fetchColumn();
    return $balance === false ? 0 : (int) $balance;
}

function weva_billing_wallet_transactions(int $userId, int $limit = 50): array
{
    $pdo = weva_db();
    $limit = max(1, min($limit, 100));
    $statement = $pdo->prepare(
        'SELECT wt.id, wt.request_id, wt.transaction_type, wt.status, wt.amount,
                wt.balance_after, wt.currency, wt.description, wt.created_at, l.title AS listing_title
         FROM wallets w
         INNER JOIN wallet_transactions wt ON wt.wallet_id = w.id
         LEFT JOIN requests r ON r.id = wt.request_id
         LEFT JOIN listings l ON l.id = r.listing_id
         WHERE w.user_id = ?
         ORDER BY wt.created_at DESC, wt.id DESC
         LIMIT ' . $limit
    );
    $statement->execute([$userId]);
    return $statement->fetchAll();
}

function weva_billing_admin_transactions(int $limit = 100): array
{
    $pdo = weva_db();
    $limit = max(1, min($limit, 200));
    return $pdo->query(
        'SELECT wt.id, wt.request_id, wt.transaction_type, wt.status, wt.amount,
                wt.balance_after, wt.currency, wt.provider_code, wt.created_at,
                p.display_name, p.first_name, p.last_name, l.title AS listing_title
         FROM wallet_transactions wt
         INNER JOIN wallets w ON w.id = wt.wallet_id
         INNER JOIN users u ON u.id = w.user_id
         LEFT JOIN user_profiles p ON p.user_id = u.id
         LEFT JOIN requests r ON r.id = wt.request_id
         LEFT JOIN listings l ON l.id = r.listing_id
         ORDER BY wt.created_at DESC, wt.id DESC
         LIMIT ' . $limit
    )->fetchAll();
}

function weva_billing_admin_metrics(): array
{
    $row = weva_db()->query(
        "SELECT COUNT(*) AS transaction_count,
                COALESCE(SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END), 0) AS total_debits,
                COALESCE(SUM(CASE WHEN transaction_type = 'refund' THEN amount ELSE 0 END), 0) AS total_refunds
         FROM wallet_transactions"
    )->fetch();
    return [
        'transaction_count' => (int) ($row['transaction_count'] ?? 0),
        'total_debits' => (int) ($row['total_debits'] ?? 0),
        'total_refunds' => (int) ($row['total_refunds'] ?? 0),
    ];
}

function weva_billing_format_amount(int $amount, string $locale): string
{
    $separator = $locale === 'en' ? ',' : ' ';
    $formatted = number_format(abs($amount), 0, '.', $separator) . ' FCFA';
    if ($amount < 0) {
        return '−' . $formatted;
    }
    if ($amount > 0) {
        return '+' . $formatted;
    }
    return '0 FCFA';
}

function weva_billing_format_balance(int $amount, string $locale): string
{
    $separator = $locale === 'en' ? ',' : ' ';
    return number_format(max(0, $amount), 0, '.', $separator) . ' FCFA';
}

function weva_billing_quote(int $listingId, int $walletOwnerId, int $groupSize): array
{
    if ($listingId < 1 || $walletOwnerId < 1 || $groupSize < 1) {
        throw new WevaRequestActionException('request_invalid');
    }
    $pdo = weva_db();
    $tier = weva_billing_tier_for_group($pdo, $groupSize);
    $firstAccepted = $pdo->prepare(
        'SELECT 1 FROM requests WHERE listing_id = ? AND accepted_at IS NOT NULL LIMIT 1'
    );
    $firstAccepted->execute([$listingId]);
    $firstContactFree = $firstAccepted->fetchColumn() === false;
    $freeCount = $firstContactFree ? 1 : 0;
    $paidCount = max(0, $groupSize - $freeCount);
    return [
        'group_size' => $groupSize,
        'tier_code' => $tier['code'],
        'unit_amount' => $tier['amount_per_person'],
        'first_contact_free' => $firstContactFree,
        'free_count' => $freeCount,
        'paid_count' => $paidCount,
        'total_amount' => $paidCount * $tier['amount_per_person'],
        'balance_amount' => weva_billing_wallet_balance($walletOwnerId, $pdo),
        'currency' => $tier['currency'],
    ];
}

function weva_billing_save_admin_rules(int $adminUserId, array $input): void
{
    $values = [];
    foreach (['individual_amount', 'group_5_amount', 'group_5_min', 'group_10_amount', 'group_10_min', 'refund_hours'] as $key) {
        $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT);
        if ($value === false || $value < 0) {
            throw new WevaRequestActionException('billing_rules_invalid');
        }
        $values[$key] = $value;
    }

    if ($values['individual_amount'] > 10000000
        || $values['group_5_amount'] > 10000000
        || $values['group_10_amount'] > 10000000
        || $values['group_5_min'] < 2
        || $values['group_5_min'] > 100
        || $values['group_10_min'] <= $values['group_5_min']
        || $values['group_10_min'] > 1000
        || $values['refund_hours'] < 1
        || $values['refund_hours'] > 720
    ) {
        throw new WevaRequestActionException('billing_rules_invalid');
    }

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $rules = [
            ['individual_contact', 1, $values['group_5_min'] - 1, $values['individual_amount']],
            ['group_5_to_9', $values['group_5_min'], $values['group_10_min'] - 1, $values['group_5_amount']],
            ['group_10_plus', $values['group_10_min'], null, $values['group_10_amount']],
        ];
        $updateRule = $pdo->prepare(
            'UPDATE pricing_rules
             SET min_people = ?, max_people = ?, amount_per_person = ?, is_active = 1,
                 updated_at = CURRENT_TIMESTAMP
             WHERE rule_code = ?'
        );
        foreach ($rules as [$code, $minimum, $maximum, $amount]) {
            $updateRule->execute([$minimum, $maximum, $amount, $code]);
            if ($updateRule->rowCount() !== 1) {
                $exists = $pdo->prepare('SELECT 1 FROM pricing_rules WHERE rule_code = ?');
                $exists->execute([$code]);
                if ($exists->fetchColumn() === false) {
                    throw new RuntimeException('A required WEVA pricing rule is missing.');
                }
            }
        }

        $setting = $pdo->prepare("SELECT 1 FROM settings WHERE setting_key = 'request_refund_hours'");
        $setting->execute();
        $refundJson = json_encode($values['refund_hours'], JSON_THROW_ON_ERROR);
        if ($setting->fetchColumn() === false) {
            $saveSetting = $pdo->prepare(
                "INSERT INTO settings (setting_key, value_json, value_type, updated_by_user_id)
                 VALUES ('request_refund_hours', ?, 'integer', ?)"
            );
            $saveSetting->execute([$refundJson, $adminUserId]);
        } else {
            $saveSetting = $pdo->prepare(
                "UPDATE settings
                 SET value_json = ?, value_type = 'integer', updated_by_user_id = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE setting_key = 'request_refund_hours'"
            );
            $saveSetting->execute([$refundJson, $adminUserId]);
        }

        $audit = $pdo->prepare(
            "INSERT INTO admin_logs (admin_user_id, action_code, entity_type, summary, metadata_json, ip_address, user_agent)
             VALUES (?, 'pricing_rules_updated', 'pricing_rules', ?, ?, ?, ?)"
        );
        $audit->execute([
            $adminUserId,
            'WEVA contact pricing and refund window updated',
            json_encode($values, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
            substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512),
        ]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_billing_handle_admin_post(string $page, string $locale, ?array $user): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST'
        || ($_POST['_billing_action'] ?? '') !== 'save_rules'
    ) {
        return;
    }
    if (!auth_csrf_is_valid()) {
        auth_flash_set('csrf_expired');
        auth_redirect_to_page('settings', $locale, true);
    }
    if ($page !== 'settings' || $user === null || ($user['role_code'] ?? '') !== 'admin') {
        auth_flash_set('billing_rules_forbidden');
        auth_redirect_to_page('settings', $locale, true);
    }
    try {
        weva_billing_save_admin_rules((int) $user['id'], is_array($_POST['pricing'] ?? null) ? $_POST['pricing'] : []);
        auth_flash_set('billing_rules_saved');
    } catch (WevaRequestActionException $error) {
        auth_flash_set($error->getMessage());
    } catch (Throwable $error) {
        error_log('WEVA pricing settings update failed: ' . $error->getMessage());
        auth_flash_set('billing_rules_error');
    }
    auth_redirect_to_page('settings', $locale, true);
}

function weva_billing_accept_requests(array $requestIds, int $managerId): array
{
    if ($managerId < 1 || $requestIds === [] || count($requestIds) > 100) {
        throw new WevaRequestActionException('request_invalid');
    }
    $validatedIds = [];
    foreach ($requestIds as $candidateId) {
        if (!is_scalar($candidateId)) {
            throw new WevaRequestActionException('request_invalid');
        }
        $validId = filter_var($candidateId, FILTER_VALIDATE_INT);
        if ($validId === false || $validId === null || $validId < 1) {
            throw new WevaRequestActionException('request_invalid');
        }
        $validatedIds[] = (int) $validId;
    }
    $requestIds = array_values(array_unique($validatedIds));

    $pdo = weva_db();
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
    $pdo->beginTransaction();
    try {
        $listingIds = $pdo->prepare("SELECT listing_id FROM requests WHERE id IN ($placeholders)");
        $listingIds->execute($requestIds);
        $foundListingIds = array_map('intval', $listingIds->fetchAll(PDO::FETCH_COLUMN));
        $requestedListings = array_values(array_unique($foundListingIds));
        if (count($requestedListings) !== 1 || count($foundListingIds) !== count($requestIds)) {
            throw new WevaRequestActionException('request_not_found');
        }
        $listingId = $requestedListings[0];
        if ($driver === 'sqlite') {
            $pdo->exec('UPDATE listings SET updated_at = updated_at WHERE id = ' . $listingId);
        }
        $listingSql = 'SELECT owner_user_id, agent_user_id FROM listings WHERE id = ?';
        if ($driver === 'mysql') {
            $listingSql .= ' FOR UPDATE';
        }
        $listingStatement = $pdo->prepare($listingSql);
        $listingStatement->execute([$listingId]);
        $listing = $listingStatement->fetch();
        if (!is_array($listing)
            || !in_array($managerId, [(int) $listing['owner_user_id'], (int) ($listing['agent_user_id'] ?? 0)], true)
        ) {
            throw new WevaRequestActionException('request_not_found');
        }

        $requestSql = "SELECT id, requester_user_id, status, created_at
                       FROM requests WHERE listing_id = ? AND id IN ($placeholders)
                       ORDER BY created_at, id";
        if ($driver === 'mysql') {
            $requestSql .= ' FOR UPDATE';
        }
        $requestStatement = $pdo->prepare($requestSql);
        $requestStatement->execute(array_merge([$listingId], $requestIds));
        $requests = $requestStatement->fetchAll();
        if (count($requests) !== count($requestIds)) {
            throw new WevaRequestActionException('request_not_found');
        }
        foreach ($requests as $request) {
            if ($request['status'] !== 'pending') {
                throw new WevaRequestActionException('request_already_updated');
            }
        }

        $acceptedCount = $pdo->prepare(
            'SELECT COUNT(*) FROM requests WHERE listing_id = ? AND accepted_at IS NOT NULL'
        );
        $acceptedCount->execute([$listingId]);
        $firstContactFree = (int) $acceptedCount->fetchColumn() === 0;
        $groupSize = count($requests);
        $tier = weva_billing_tier_for_group($pdo, $groupSize);
        $freeCount = $firstContactFree ? 1 : 0;
        $paidCount = max(0, $groupSize - $freeCount);
        $unitAmount = (int) $tier['amount_per_person'];
        $totalAmount = $paidCount * $unitAmount;
        $walletOwnerId = (int) $listing['owner_user_id'];

        $insertWallet = $driver === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
        $ensureWallet = $pdo->prepare($insertWallet . " INTO wallets (user_id, currency) VALUES (?, 'XAF')");
        $ensureWallet->execute([$walletOwnerId]);
        $walletSql = 'SELECT id, balance_amount, status FROM wallets WHERE user_id = ?';
        if ($driver === 'mysql') {
            $walletSql .= ' FOR UPDATE';
        }
        $walletStatement = $pdo->prepare($walletSql);
        $walletStatement->execute([$walletOwnerId]);
        $wallet = $walletStatement->fetch();
        if (!is_array($wallet) || $wallet['status'] !== 'active') {
            throw new WevaRequestActionException('wallet_unavailable');
        }
        $startingBalance = (int) $wallet['balance_amount'];
        if ($startingBalance < $totalAmount) {
            throw new WevaRequestActionException('wallet_insufficient');
        }
        if ($totalAmount > 0) {
            $updateWallet = $pdo->prepare(
                'UPDATE wallets SET balance_amount = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND balance_amount = ? AND status = ?'
            );
            $updateWallet->execute([$startingBalance - $totalAmount, (int) $wallet['id'], $startingBalance, 'active']);
            if ($updateWallet->rowCount() !== 1) {
                throw new WevaRequestActionException('wallet_insufficient');
            }
        }

        $refundHours = weva_billing_refund_hours($pdo);
        $expirationExpression = $driver === 'sqlite'
            ? "datetime(CURRENT_TIMESTAMP, '+' || ? || ' hours')"
            : 'DATE_ADD(CURRENT_TIMESTAMP, INTERVAL ? HOUR)';
        $acceptRequest = $pdo->prepare(
            "UPDATE requests SET status = 'accepted', accepted_at = CURRENT_TIMESTAMP,
                expires_at = $expirationExpression, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = 'pending'"
        );
        $insertTransaction = $pdo->prepare(
            'INSERT INTO wallet_transactions
                (wallet_id, request_id, transaction_type, status, amount, balance_after,
                 currency, idempotency_key, description, metadata_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $currentBalance = $startingBalance;
        $inserted = [];
        foreach ($requests as $index => $request) {
            $isFree = $firstContactFree && $index === 0;
            $charge = $isFree ? 0 : $unitAmount;
            $transactionAmount = -$charge;
            $currentBalance -= $charge;
            $requestId = (int) $request['id'];

            $acceptRequest->execute([$refundHours, $requestId]);
            if ($acceptRequest->rowCount() !== 1) {
                throw new WevaRequestActionException('request_already_updated');
            }
            weva_request_insert_history($pdo, $requestId, $managerId, 'pending', 'accepted', 'accepted');
            weva_request_insert_notification($pdo, (int) $request['requester_user_id'], $requestId, 'request_accepted');
            $metadata = [
                'pricing_rule' => $isFree ? 'first_contact_free' : $tier['code'],
                'group_size' => $groupSize,
                'first_contact_free' => $firstContactFree,
                'unit_amount' => $charge,
                'refund_hours' => $refundHours,
            ];
            $insertTransaction->execute([
                (int) $wallet['id'],
                $requestId,
                $isFree ? 'contact_free' : 'contact_charge',
                'completed',
                $transactionAmount,
                $currentBalance,
                'XAF',
                'request-charge:' . $requestId,
                $isFree ? 'First accepted contact for this listing' : 'Accepted contact charged to WEVA credit',
                json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ]);
            $inserted[] = $requestId;
        }

        $pdo->commit();
        return [
            'listing_id' => $listingId,
            'accepted_request_ids' => $inserted,
            'group_size' => $groupSize,
            'free_count' => $freeCount,
            'unit_amount' => $unitAmount,
            'total_amount' => $totalAmount,
            'balance_after' => $startingBalance - $totalAmount,
            'tier_code' => $tier['code'],
        ];
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_billing_refund_request(int $requestId): bool
{
    $pdo = weva_db();
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $defaultRefundHours = weva_billing_refund_hours($pdo);
    $dueExpression = $driver === 'sqlite'
        ? "datetime(r.expires_at) <= datetime('now')"
        : 'r.expires_at <= CURRENT_TIMESTAMP';
    $pdo->beginTransaction();
    try {
        $requestSql = "SELECT r.id, r.requester_user_id, r.status, r.phone_shared_at, r.expires_at,
                              charge.wallet_id, charge.amount, charge.metadata_json,
                              w.user_id AS wallet_owner_user_id
                       FROM requests r
                       INNER JOIN wallet_transactions charge ON charge.request_id = r.id
                       INNER JOIN wallets w ON w.id = charge.wallet_id
                       WHERE r.id = ? AND r.status IN ('accepted', 'cancelled')
                         AND r.phone_shared_at IS NULL AND r.expires_at IS NOT NULL
                         AND $dueExpression
                         AND charge.transaction_type = 'contact_charge' AND charge.amount < 0
                         AND charge.idempotency_key = ?
                       LIMIT 1";
        if ($driver === 'mysql') {
            $requestSql .= ' FOR UPDATE';
        }
        $statement = $pdo->prepare($requestSql);
        $statement->execute([$requestId, 'request-charge:' . $requestId]);
        $request = $statement->fetch();
        if (!is_array($request)) {
            $pdo->commit();
            return false;
        }

        $refundKey = 'request-refund:' . $requestId;
        $existing = $pdo->prepare('SELECT 1 FROM wallet_transactions WHERE idempotency_key = ?');
        $existing->execute([$refundKey]);
        if ($existing->fetchColumn() !== false) {
            $pdo->commit();
            return false;
        }

        $walletSql = 'SELECT balance_amount, status FROM wallets WHERE id = ?';
        if ($driver === 'mysql') {
            $walletSql .= ' FOR UPDATE';
        }
        $walletStatement = $pdo->prepare($walletSql);
        $walletStatement->execute([(int) $request['wallet_id']]);
        $wallet = $walletStatement->fetch();
        if (!is_array($wallet) || $wallet['status'] !== 'active') {
            throw new WevaRequestActionException('wallet_unavailable');
        }

        $refundAmount = abs((int) $request['amount']);
        $newBalance = (int) $wallet['balance_amount'] + $refundAmount;
        $chargeMetadata = json_decode((string) ($request['metadata_json'] ?? ''), true);
        $refundHours = is_array($chargeMetadata) && filter_var($chargeMetadata['refund_hours'] ?? null, FILTER_VALIDATE_INT) !== false
            ? (int) $chargeMetadata['refund_hours']
            : $defaultRefundHours;
        $updateWallet = $pdo->prepare(
            'UPDATE wallets SET balance_amount = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $updateWallet->execute([$newBalance, (int) $request['wallet_id']]);
        $metadata = json_encode([
            'source_transaction_key' => 'request-charge:' . $requestId,
            'refund_hours' => $refundHours,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $insert = $pdo->prepare(
            'INSERT INTO wallet_transactions
                (wallet_id, request_id, transaction_type, status, amount, balance_after,
                 currency, idempotency_key, description, metadata_json)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([
            (int) $request['wallet_id'],
            $requestId,
            'refund',
            'completed',
            $refundAmount,
            $newBalance,
            'XAF',
            $refundKey,
            'Automatic refund: WhatsApp number not shared before expiry',
            $metadata,
        ]);

        if ($request['status'] === 'accepted') {
            $expire = $pdo->prepare(
                "UPDATE requests SET status = 'expired', updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status = 'accepted' AND phone_shared_at IS NULL"
            );
            $expire->execute([$requestId]);
            if ($expire->rowCount() === 1) {
                weva_request_insert_history($pdo, $requestId, null, 'accepted', 'expired', 'refund_auto');
                weva_request_insert_notification($pdo, (int) $request['requester_user_id'], $requestId, 'request_expired');
            }
        }
        weva_request_insert_notification($pdo, (int) $request['wallet_owner_user_id'], $requestId, 'request_refunded');
        $pdo->commit();
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_billing_process_due_refunds(int $limit = 25): int
{
    $pdo = weva_db();
    $driver = (string) $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $limit = max(1, min($limit, 250));
    $dueExpression = $driver === 'sqlite'
        ? "datetime(r.expires_at) <= datetime('now')"
        : 'r.expires_at <= CURRENT_TIMESTAMP';
    $refundKeyExpression = $driver === 'sqlite'
        ? "'request-refund:' || CAST(r.id AS TEXT)"
        : "CONCAT('request-refund:', r.id)";
    $chargeKeyExpression = $driver === 'sqlite'
        ? "'request-charge:' || CAST(r.id AS TEXT)"
        : "CONCAT('request-charge:', r.id)";
    $statement = $pdo->query(
        "SELECT r.id
         FROM requests r
         INNER JOIN wallet_transactions charge
            ON charge.request_id = r.id AND charge.transaction_type = 'contact_charge'
               AND charge.amount < 0 AND charge.idempotency_key = $chargeKeyExpression
         WHERE r.status IN ('accepted', 'cancelled')
           AND r.phone_shared_at IS NULL AND r.expires_at IS NOT NULL
           AND $dueExpression
           AND NOT EXISTS (
               SELECT 1 FROM wallet_transactions refund
               WHERE refund.idempotency_key = $refundKeyExpression
           )
         ORDER BY r.expires_at, r.id
         LIMIT $limit"
    );
    $requestIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    $processed = 0;
    foreach ($requestIds as $requestId) {
        if (weva_billing_refund_request($requestId)) {
            $processed++;
        }
    }
    return $processed;
}

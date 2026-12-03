<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/listings.php';

final class WevaRequestActionException extends RuntimeException
{
}

require_once __DIR__ . '/billing.php';

function weva_request_notification_copy(string $type): array
{
    $copy = [
        'request_received' => [
            'fr' => ['Nouvel intérêt reçu', 'Une personne souhaite des informations ou une visite pour votre annonce.'],
            'en' => ['New interest received', 'Someone would like information or a visit for your listing.'],
        ],
        'request_accepted' => [
            'fr' => ['Demande acceptée', 'Le professionnel a accepté votre demande. Vous pouvez choisir de partager votre numéro.'],
            'en' => ['Request accepted', 'The professional accepted your request. You can choose to share your number.'],
        ],
        'request_refused' => [
            'fr' => ['Demande refusée', 'Le professionnel ne peut pas donner suite à cette demande.'],
            'en' => ['Request declined', 'The professional cannot proceed with this request.'],
        ],
        'request_cancelled' => [
            'fr' => ['Demande annulée', 'La personne a annulé sa demande.'],
            'en' => ['Request cancelled', 'The person cancelled their request.'],
        ],
        'phone_shared' => [
            'fr' => ['Numéro WhatsApp partagé', 'La personne a choisi de partager son numéro pour organiser la suite.'],
            'en' => ['WhatsApp number shared', 'The person chose to share their number to arrange next steps.'],
        ],
        'request_refunded' => [
            'fr' => ['Crédit remboursé', 'Le numéro n’a pas été partagé dans le délai prévu. Le crédit a été recrédité au portefeuille du propriétaire.'],
            'en' => ['Credit refunded', 'The number was not shared before the deadline. The credit was returned to the listing owner’s wallet.'],
        ],
        'request_expired' => [
            'fr' => ['Demande expirée', 'Le délai de partage du numéro est écoulé. Vous pouvez envoyer une nouvelle demande si vous le souhaitez.'],
            'en' => ['Request expired', 'The number-sharing window has ended. You can send a new request if you wish.'],
        ],
    ];

    return $copy[$type] ?? $copy['request_received'];
}

function weva_request_insert_history(
    PDO $pdo,
    int $requestId,
    ?int $actorId,
    ?string $previousStatus,
    string $newStatus,
    string $note
): void {
    $statement = $pdo->prepare(
        'INSERT INTO request_status_history
            (request_id, changed_by_user_id, previous_status, new_status, note)
         VALUES (?, ?, ?, ?, ?)'
    );
    $statement->execute([$requestId, $actorId, $previousStatus, $newStatus, $note]);
}

function weva_request_insert_notification(PDO $pdo, int $userId, int $requestId, string $type): void
{
    if ($userId < 1) {
        return;
    }
    $localizedCopy = weva_request_notification_copy($type);
    $fr = $localizedCopy['fr'];
    $en = $localizedCopy['en'];
    $statement = $pdo->prepare(
        'INSERT INTO notifications
            (user_id, notification_type, title_fr, title_en, body_fr, body_en, payload_json)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $userId,
        $type,
        $fr[0],
        $en[0],
        $fr[1],
        $en[1],
        json_encode(['request_id' => $requestId], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
    ]);
}

function weva_request_manager_ids(PDO $pdo, int $listingId): array
{
    $statement = $pdo->prepare('SELECT owner_user_id, agent_user_id FROM listings WHERE id = ?');
    $statement->execute([$listingId]);
    $listing = $statement->fetch();
    if (!is_array($listing)) {
        return [];
    }

    $managerIds = array_unique(array_filter([
        (int) $listing['owner_user_id'],
        (int) ($listing['agent_user_id'] ?? 0),
    ], static fn (int $id): bool => $id > 0));

    return array_values($managerIds);
}

function weva_request_notify_managers(PDO $pdo, int $listingId, int $requestId, string $type): void
{
    foreach (weva_request_manager_ids($pdo, $listingId) as $managerId) {
        weva_request_insert_notification($pdo, $managerId, $requestId, $type);
    }
}

function weva_request_status_label(string $status, string $locale): string
{
    $key = match ($status) {
        'pending' => 'pending',
        'accepted' => 'accepted',
        'refused' => 'refused',
        'cancelled' => 'cancelled',
        'expired' => 'expired',
        default => 'pending',
    };
    return t('labels.' . $key);
}

function weva_request_intent_label(string $intent, string $locale): string
{
    if ($intent === 'visit') {
        return $locale === 'en' ? 'Visit' : 'Visite';
    }
    return $locale === 'en' ? 'More information' : 'Plus d’informations';
}

function weva_request_period_label(?string $period, string $locale): string
{
    $labels = [
        'this_week' => ['Cette semaine', 'This week'],
        'weekend' => ['Ce week-end', 'This weekend'],
        'flexible' => ['Flexible', 'Flexible'],
    ];
    if (!isset($labels[$period ?? ''])) {
        return '';
    }
    return $labels[$period][$locale === 'en' ? 1 : 0];
}

function weva_request_history_label(array $event, string $locale): string
{
    $status = (string) ($event['new_status'] ?? '');
    $note = (string) ($event['note'] ?? '');
    if ($note === 'request_created') {
        return $locale === 'en' ? 'Request sent' : 'Demande envoyée';
    }
    if ($note === 'phone_shared') {
        return $locale === 'en' ? 'Number shared' : 'Numéro partagé';
    }
    if ($note === 'refund_auto') {
        return $locale === 'en' ? 'Credit refunded' : 'Crédit remboursé';
    }
    return match ($status) {
        'accepted' => $locale === 'en' ? 'Accepted' : 'Acceptée',
        'refused' => $locale === 'en' ? 'Declined' : 'Refusée',
        'cancelled' => $locale === 'en' ? 'Cancelled' : 'Annulée',
        'expired' => $locale === 'en' ? 'Expired' : 'Expirée',
        default => $locale === 'en' ? 'Updated' : 'Mise à jour',
    };
}

function weva_request_whatsapp_url(?string $phone): ?string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if (!is_string($digits) || strlen($digits) < 8 || strlen($digits) > 15) {
        return null;
    }
    return 'https://wa.me/' . $digits;
}

function weva_request_create(int $requesterId, array $input): int
{
    $listingId = filter_var($input['listing_id'] ?? null, FILTER_VALIDATE_INT);
    $listingId = $listingId === false || $listingId === null ? 0 : (int) $listingId;
    $listing = $listingId > 0 ? listing_find_public($listingId) : null;
    if ($listing === null) {
        throw new WevaRequestActionException('request_listing_unavailable');
    }
    if (listing_can_manage($listingId, $requesterId)) {
        throw new WevaRequestActionException('request_own_listing');
    }

    $intent = (string) ($input['intent'] ?? '');
    $intent = $intent === 'visit' ? 'visit' : ($intent === 'info' || $intent === 'information' ? 'information' : '');
    if ($intent === '') {
        throw new WevaRequestActionException('request_invalid');
    }
    $period = (string) ($input['preferred_visit_period'] ?? '');
    $allowedPeriods = ['this_week', 'weekend', 'flexible'];
    if (!in_array($period, $allowedPeriods, true)) {
        $period = null;
    }

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $listingCheckSql = "SELECT id FROM listings
                            WHERE id = ? AND status = 'published' AND availability_status = 'available'
                              AND deleted_at IS NULL";
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $listingCheckSql .= ' FOR UPDATE';
        }
        $listingCheck = $pdo->prepare($listingCheckSql);
        $listingCheck->execute([$listingId]);
        if ($listingCheck->fetchColumn() === false) {
            throw new WevaRequestActionException('request_listing_unavailable');
        }
        $active = $pdo->prepare(
            "SELECT id FROM requests
             WHERE listing_id = ? AND requester_user_id = ? AND status IN ('pending', 'accepted')
             LIMIT 1"
        );
        $active->execute([$listingId, $requesterId]);
        if ($active->fetchColumn() !== false) {
            throw new WevaRequestActionException('request_duplicate');
        }

        $statement = $pdo->prepare(
            'INSERT INTO requests
                (listing_id, requester_user_id, intent, preferred_visit_period, status)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$listingId, $requesterId, $intent, $period, 'pending']);
        $requestId = (int) $pdo->lastInsertId();
        weva_request_insert_history($pdo, $requestId, $requesterId, null, 'pending', 'request_created');
        weva_request_notify_managers($pdo, $listingId, $requestId, 'request_received');
        $pdo->commit();
        return $requestId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_request_professional_record(PDO $pdo, int $requestId): ?array
{
    $statement = $pdo->prepare(
        'SELECT r.id, r.listing_id, r.requester_user_id, r.status, r.phone_shared_at,
                l.owner_user_id, l.agent_user_id, l.title
         FROM requests r
         INNER JOIN listings l ON l.id = r.listing_id
         WHERE r.id = ?'
    );
    $statement->execute([$requestId]);
    $record = $statement->fetch();
    return is_array($record) ? $record : null;
}

function weva_request_update_status(int $requestId, int $managerId, string $nextStatus): void
{
    if (!in_array($nextStatus, ['accepted', 'refused'], true)) {
        throw new WevaRequestActionException('request_invalid');
    }
    if ($nextStatus === 'accepted') {
        weva_billing_accept_requests([$requestId], $managerId);
        return;
    }

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $request = weva_request_professional_record($pdo, $requestId);
        if ($request === null
            || !in_array($managerId, [(int) $request['owner_user_id'], (int) ($request['agent_user_id'] ?? 0)], true)
        ) {
            throw new WevaRequestActionException('request_not_found');
        }
        if ($request['status'] !== 'pending') {
            throw new WevaRequestActionException('request_already_updated');
        }

        if ($nextStatus === 'accepted') {
            $update = $pdo->prepare(
                "UPDATE requests SET status = 'accepted', accepted_at = CURRENT_TIMESTAMP,
                    updated_at = CURRENT_TIMESTAMP WHERE id = ? AND status = 'pending'"
            );
        } else {
            $update = $pdo->prepare(
                "UPDATE requests SET status = 'refused', updated_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND status = 'pending'"
            );
        }
        $update->execute([$requestId]);
        if ($update->rowCount() !== 1) {
            throw new WevaRequestActionException('request_already_updated');
        }

        weva_request_insert_history($pdo, $requestId, $managerId, 'pending', $nextStatus, $nextStatus);
        weva_request_insert_notification(
            $pdo,
            (int) $request['requester_user_id'],
            $requestId,
            $nextStatus === 'accepted' ? 'request_accepted' : 'request_refused'
        );
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_request_cancel(int $requestId, int $requesterId): void
{
    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            "SELECT r.status, r.phone_shared_at, r.listing_id
             FROM requests r WHERE r.id = ? AND r.requester_user_id = ?"
        );
        $statement->execute([$requestId, $requesterId]);
        $request = $statement->fetch();
        if (!is_array($request)) {
            throw new WevaRequestActionException('request_not_found');
        }
        if (!in_array($request['status'], ['pending', 'accepted'], true) || $request['phone_shared_at'] !== null) {
            throw new WevaRequestActionException('request_cannot_cancel');
        }

        $update = $pdo->prepare(
            "UPDATE requests SET status = 'cancelled', cancelled_at = CURRENT_TIMESTAMP,
                updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND requester_user_id = ? AND status IN ('pending', 'accepted')
               AND phone_shared_at IS NULL"
        );
        $update->execute([$requestId, $requesterId]);
        if ($update->rowCount() !== 1) {
            throw new WevaRequestActionException('request_cannot_cancel');
        }

        weva_request_insert_history($pdo, $requestId, $requesterId, (string) $request['status'], 'cancelled', 'cancelled');
        weva_request_notify_managers($pdo, (int) $request['listing_id'], $requestId, 'request_cancelled');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_request_share_phone(int $requestId, int $requesterId, string $phoneInput): void
{
    $phone = auth_normalize_phone($phoneInput);
    if ($phone === null) {
        throw new WevaRequestActionException('request_invalid_phone');
    }

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $statement = $pdo->prepare(
            'SELECT r.status, r.phone_shared_at, r.listing_id
             FROM requests r WHERE r.id = ? AND r.requester_user_id = ?'
        );
        $statement->execute([$requestId, $requesterId]);
        $request = $statement->fetch();
        if (!is_array($request)) {
            throw new WevaRequestActionException('request_not_found');
        }
        if ($request['status'] !== 'accepted' || $request['phone_shared_at'] !== null) {
            throw new WevaRequestActionException('request_share_unavailable');
        }

        $profile = $pdo->prepare(
            'UPDATE user_profiles
             SET whatsapp_number = ?, whatsapp_consent_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE user_id = ?'
        );
        $profile->execute([$phone, $requesterId]);

        $update = $pdo->prepare(
            "UPDATE requests SET phone_shared_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND requester_user_id = ? AND status = 'accepted' AND phone_shared_at IS NULL"
        );
        $update->execute([$requestId, $requesterId]);
        if ($update->rowCount() !== 1) {
            throw new WevaRequestActionException('request_share_unavailable');
        }

        weva_request_insert_history($pdo, $requestId, $requesterId, 'accepted', 'accepted', 'phone_shared');
        weva_request_notify_managers($pdo, (int) $request['listing_id'], $requestId, 'phone_shared');
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_request_list_for_user(int $userId): array
{
    $statement = weva_db()->prepare(
        'SELECT r.id, r.listing_id, r.intent, r.preferred_visit_period, r.status,
                r.accepted_at, r.phone_shared_at, r.expires_at, r.cancelled_at, r.created_at, r.updated_at,
                l.title AS listing_title, l.status AS listing_status, l.availability_status,
                agent.id AS listing_agent_id,
                loc.city, loc.district,
                owner_profile.first_name AS owner_first_name, owner_profile.last_name AS owner_last_name,
                owner_profile.display_name AS owner_display_name,
                agent_profile.first_name AS agent_first_name, agent_profile.last_name AS agent_last_name,
                agent_profile.display_name AS agent_display_name,
                requester_profile.whatsapp_number AS current_whatsapp_number,
                CASE
                    WHEN r.phone_shared_at IS NOT NULL THEN COALESCE(
                        CASE
                            WHEN l.agent_user_id IS NOT NULL AND agent_profile.whatsapp_consent_at IS NOT NULL
                                THEN COALESCE(NULLIF(agent_profile.whatsapp_number, \'\'), agent.phone_e164)
                        END,
                        CASE
                            WHEN owner_profile.whatsapp_consent_at IS NOT NULL
                                THEN COALESCE(NULLIF(owner_profile.whatsapp_number, \'\'), owner.phone_e164)
                        END
                    )
                    ELSE NULL
                END AS manager_whatsapp_number
         FROM requests r
         INNER JOIN listings l ON l.id = r.listing_id
         LEFT JOIN locations loc ON loc.id = l.location_id
         INNER JOIN users owner ON owner.id = l.owner_user_id
         LEFT JOIN user_profiles owner_profile ON owner_profile.user_id = owner.id
         LEFT JOIN users agent ON agent.id = l.agent_user_id
         LEFT JOIN user_profiles agent_profile ON agent_profile.user_id = agent.id
         LEFT JOIN user_profiles requester_profile ON requester_profile.user_id = r.requester_user_id
         WHERE r.requester_user_id = ?
         ORDER BY r.created_at DESC, r.id DESC'
    );
    $statement->execute([$userId]);
    $requests = $statement->fetchAll();
    foreach ($requests as &$request) {
        $isAgent = $request['listing_agent_id'] !== null;
        $name = $isAgent
            ? trim((string) ($request['agent_display_name'] ?: ''))
            : trim((string) ($request['owner_display_name'] ?: ''));
        if ($name === '') {
            $name = trim((string) ($isAgent ? $request['agent_first_name'] : $request['owner_first_name']) . ' '
                . (string) ($isAgent ? $request['agent_last_name'] : $request['owner_last_name']));
        }
        $request['manager_name'] = $name;
    }
    unset($request);
    return $requests;
}

function weva_request_list_for_manager(int $managerId): array
{
    $statement = weva_db()->prepare(
        'SELECT r.id, r.listing_id, r.requester_user_id, r.intent, r.preferred_visit_period,
                r.status, r.accepted_at, r.phone_shared_at, r.cancelled_at, r.created_at, r.updated_at,
                l.title AS listing_title, l.owner_user_id AS billing_owner_id,
                l.availability_status, loc.city, loc.district,
                requester_profile.first_name AS requester_first_name,
                requester_profile.last_name AS requester_last_name,
                requester_profile.display_name AS requester_display_name,
                CASE
                    WHEN r.status = \'accepted\' AND r.phone_shared_at IS NOT NULL
                        THEN COALESCE(NULLIF(requester_profile.whatsapp_number, \'\'), requester.phone_e164)
                    ELSE NULL
                END AS requester_whatsapp_number
         FROM requests r
         INNER JOIN listings l ON l.id = r.listing_id
         LEFT JOIN locations loc ON loc.id = l.location_id
         INNER JOIN users requester ON requester.id = r.requester_user_id
         LEFT JOIN user_profiles requester_profile ON requester_profile.user_id = requester.id
         WHERE l.owner_user_id = ? OR l.agent_user_id = ?
         ORDER BY CASE r.status WHEN \'pending\' THEN 0 WHEN \'accepted\' THEN 1 ELSE 2 END,
                  r.created_at DESC, r.id DESC'
    );
    $statement->execute([$managerId, $managerId]);
    $requests = $statement->fetchAll();
    foreach ($requests as &$request) {
        $name = trim((string) ($request['requester_display_name'] ?? ''));
        if ($name === '') {
            $name = trim((string) $request['requester_first_name'] . ' ' . (string) $request['requester_last_name']);
        }
        $request['requester_name'] = $name;
        $request['requester_initials'] = strtoupper(
            substr((string) ($request['requester_first_name'] ?? ''), 0, 1)
            . substr((string) ($request['requester_last_name'] ?? ''), 0, 1)
        );
        if ($request['requester_initials'] === '') {
            $request['requester_initials'] = 'W';
        }
    }
    unset($request);
    return $requests;
}

function weva_request_admin_list(int $limit = 100): array
{
    $limit = max(1, min($limit, 250));
    $statement = weva_db()->query(
        'SELECT r.id, r.requester_user_id, r.status, r.accepted_at, r.phone_shared_at,
                r.expires_at, r.created_at, l.title AS listing_title,
                requester_profile.display_name AS requester_display_name,
                requester_profile.first_name AS requester_first_name,
                requester_profile.last_name AS requester_last_name,
                owner_profile.display_name AS owner_display_name,
                owner_profile.first_name AS owner_first_name,
                owner_profile.last_name AS owner_last_name,
                COALESCE((SELECT SUM(-wt.amount) FROM wallet_transactions wt
                          WHERE wt.request_id = r.id AND wt.transaction_type = \'contact_charge\'), 0) AS charged_amount,
                COALESCE((SELECT SUM(wt.amount) FROM wallet_transactions wt
                          WHERE wt.request_id = r.id AND wt.transaction_type = \'refund\'), 0) AS refunded_amount
         FROM requests r
         INNER JOIN listings l ON l.id = r.listing_id
         LEFT JOIN user_profiles requester_profile ON requester_profile.user_id = r.requester_user_id
         LEFT JOIN user_profiles owner_profile ON owner_profile.user_id = l.owner_user_id
         ORDER BY r.created_at DESC, r.id DESC
         LIMIT ' . $limit
    );
    $requests = $statement->fetchAll();
    foreach ($requests as &$request) {
        $request['requester_name'] = trim((string) ($request['requester_display_name'] ?? ''))
            ?: trim((string) ($request['requester_first_name'] ?? '') . ' ' . (string) ($request['requester_last_name'] ?? ''));
        $request['owner_name'] = trim((string) ($request['owner_display_name'] ?? ''))
            ?: trim((string) ($request['owner_first_name'] ?? '') . ' ' . (string) ($request['owner_last_name'] ?? ''));
    }
    unset($request);
    return $requests;
}

function weva_request_history_for_ids(array $requestIds): array
{
    $ids = array_values(array_unique(array_filter(
        array_map(static fn ($id): int => (int) $id, $requestIds),
        static fn (int $id): bool => $id > 0
    )));
    $history = [];
    foreach (array_chunk($ids, 400) as $chunk) {
        $placeholders = implode(',', array_fill(0, count($chunk), '?'));
        $statement = weva_db()->prepare(
            "SELECT request_id, previous_status, new_status, note, created_at
             FROM request_status_history WHERE request_id IN ($placeholders)
             ORDER BY created_at ASC, id ASC"
        );
        $statement->execute($chunk);
        foreach ($statement->fetchAll() as $event) {
            $history[(int) $event['request_id']][] = $event;
        }
    }
    return $history;
}

function weva_notifications_for_user(int $userId, int $limit = 50): array
{
    $limit = max(1, min($limit, 100));
    $statement = weva_db()->prepare(
        'SELECT n.id, n.notification_type, n.title_fr, n.title_en, n.body_fr, n.body_en,
                n.payload_json, n.created_at, nr.read_at
         FROM notifications n
         LEFT JOIN notification_reads nr ON nr.notification_id = n.id AND nr.user_id = n.user_id
         WHERE n.user_id = ?
         ORDER BY n.created_at DESC, n.id DESC
         LIMIT ' . $limit
    );
    $statement->execute([$userId]);
    return $statement->fetchAll();
}

function weva_notification_unread_count(int $userId): int
{
    $statement = weva_db()->prepare(
        'SELECT COUNT(*) FROM notifications n
         WHERE n.user_id = ?
           AND NOT EXISTS (
               SELECT 1 FROM notification_reads nr
               WHERE nr.notification_id = n.id AND nr.user_id = n.user_id
           )'
    );
    $statement->execute([$userId]);
    return (int) $statement->fetchColumn();
}

function weva_notifications_mark_all_read(int $userId): void
{
    $pdo = weva_db();
    $insert = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite' ? 'INSERT OR IGNORE' : 'INSERT IGNORE';
    $statement = $pdo->prepare(
        $insert . ' INTO notification_reads (notification_id, user_id)
         SELECT id, ? FROM notifications WHERE user_id = ?'
    );
    $statement->execute([$userId, $userId]);
}

function weva_request_handle_post(string $page, string $locale, ?array $user): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        return;
    }
    $action = $_POST['_request_action'] ?? '';
    if (!is_string($action) || $action === '') {
        return;
    }

    $redirectPage = $page;
    $redirectQuery = [];
    if ($action === 'create') {
        $listingId = filter_var($_POST['listing_id'] ?? null, FILTER_VALIDATE_INT);
        if ($listingId !== false && $listingId !== null && $listingId > 0) {
            $redirectQuery = ['listing_id' => (int) $listingId];
        }
    }

    if (!auth_csrf_is_valid()) {
        auth_flash_set('csrf_expired');
        auth_redirect_to_page($redirectPage, $locale, false, $redirectQuery);
    }
    if ($user === null) {
        auth_flash_set('auth_required');
        auth_redirect_to_page('login', $locale);
    }

    $userId = (int) $user['id'];
    $role = (string) $user['role_code'];
    try {
        switch ($action) {
            case 'create':
                if ($page !== 'request' || !in_array($role, ['user', 'owner', 'agent'], true)) {
                    throw new WevaRequestActionException('request_forbidden');
                }
                weva_request_create($userId, $_POST);
                auth_flash_set('request_created');
                $redirectPage = 'requests';
                $redirectQuery = [];
                break;

            case 'accept':
            case 'accept_group':
            case 'refuse':
                if (!in_array($page, ['owner-requests', 'dashboard', 'agent-dashboard'], true)
                    || !in_array($role, ['owner', 'agent'], true)
                ) {
                    throw new WevaRequestActionException('request_forbidden');
                }
                if ($action === 'accept_group') {
                    if ($page !== 'owner-requests' || !is_array($_POST['request_ids'] ?? null)) {
                        throw new WevaRequestActionException('request_forbidden');
                    }
                    $requestIds = $_POST['request_ids'];
                    if (count($requestIds) < 2) {
                        throw new WevaRequestActionException('request_invalid');
                    }
                    weva_billing_accept_requests($requestIds, $userId);
                    auth_flash_set('request_group_accepted');
                    $redirectPage = 'owner-requests';
                    $redirectQuery = [];
                    break;
                }
                $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
                if ($requestId === false || $requestId === null || $requestId < 1) {
                    throw new WevaRequestActionException('request_not_found');
                }
                weva_request_update_status((int) $requestId, $userId, $action === 'accept' ? 'accepted' : 'refused');
                auth_flash_set($action === 'accept' ? 'request_accepted_by_manager' : 'request_refused_by_manager');
                $redirectPage = $page === 'dashboard' || $page === 'agent-dashboard' ? $page : 'owner-requests';
                $redirectQuery = [];
                break;

            case 'cancel':
                if ($page !== 'requests') {
                    throw new WevaRequestActionException('request_forbidden');
                }
                $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
                if ($requestId === false || $requestId === null || $requestId < 1) {
                    throw new WevaRequestActionException('request_not_found');
                }
                weva_request_cancel((int) $requestId, $userId);
                auth_flash_set('request_cancelled_by_user');
                $redirectPage = 'requests';
                break;

            case 'share_phone':
                if ($page !== 'requests') {
                    throw new WevaRequestActionException('request_forbidden');
                }
                $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT);
                if ($requestId === false || $requestId === null || $requestId < 1) {
                    throw new WevaRequestActionException('request_not_found');
                }
                $phone = is_string($_POST['whatsapp_number'] ?? null) ? $_POST['whatsapp_number'] : '';
                weva_request_share_phone((int) $requestId, $userId, $phone);
                auth_flash_set('request_phone_shared');
                $redirectPage = 'requests';
                break;

            case 'notifications_read_all':
                if ($page !== 'notifications') {
                    throw new WevaRequestActionException('request_forbidden');
                }
                weva_notifications_mark_all_read($userId);
                auth_flash_set('notifications_marked_read');
                $redirectPage = 'notifications';
                break;

            default:
                throw new WevaRequestActionException('request_invalid');
        }
    } catch (WevaRequestActionException $error) {
        auth_flash_set($error->getMessage());
    } catch (Throwable $error) {
        error_log('WEVA request action failed: ' . $error->getMessage());
        auth_flash_set('request_error');
    }

    auth_redirect_to_page($redirectPage, $locale, false, $redirectQuery);
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function weva_admin_actor_is_active(int $userId): bool
{
    if ($userId < 1) {
        return false;
    }
    $statement = weva_db()->prepare(
        "SELECT COUNT(*)
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.status = 'active' AND r.code = 'admin'"
    );
    $statement->execute([$userId]);
    return (int) $statement->fetchColumn() === 1;
}

function weva_admin_require_actor(PDO $pdo, int $userId): void
{
    if (!weva_admin_actor_is_active($userId)) {
        throw new RuntimeException('An active administrator is required for this action.');
    }
}

function weva_admin_write_log(
    PDO $pdo,
    int $adminUserId,
    string $actionCode,
    string $entityType,
    ?int $entityId,
    string $summary,
    array $metadata = []
): void {
    weva_admin_require_actor($pdo, $adminUserId);
    if (!preg_match('/^[a-z][a-z0-9_]{1,63}$/', $actionCode)
        || !preg_match('/^[a-z][a-z0-9_]{0,63}$/', $entityType)
    ) {
        throw new InvalidArgumentException('The audit event is invalid.');
    }
    $metadataJson = $metadata === []
        ? null
        : json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $statement = $pdo->prepare(
        'INSERT INTO admin_logs
            (admin_user_id, action_code, entity_type, entity_id, summary, metadata_json, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $adminUserId,
        $actionCode,
        $entityType,
        $entityId,
        substr($summary, 0, 500),
        $metadataJson,
        substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 512),
    ]);
}

function weva_admin_dashboard_metrics(): array
{
    $pdo = weva_db();
    $metrics = [
        'users_total' => 0,
        'owners' => 0,
        'agents' => 0,
        'suspended_users' => 0,
        'requests_total' => 0,
        'transactions_total' => 0,
        'wallet_balance' => 0,
    ];
    foreach ($pdo->query(
        'SELECT r.code AS role_code, u.status, COUNT(*) AS total
         FROM users u INNER JOIN roles r ON r.id = u.role_id
         GROUP BY r.code, u.status'
    )->fetchAll() as $row) {
        $count = (int) $row['total'];
        $metrics['users_total'] += $count;
        if ($row['role_code'] === 'owner') {
            $metrics['owners'] += $count;
        } elseif ($row['role_code'] === 'agent') {
            $metrics['agents'] += $count;
        }
        if ($row['status'] === 'suspended') {
            $metrics['suspended_users'] += $count;
        }
    }
    $metrics['requests_total'] = (int) $pdo->query('SELECT COUNT(*) FROM requests')->fetchColumn();
    $metrics['transactions_total'] = (int) $pdo->query('SELECT COUNT(*) FROM wallet_transactions')->fetchColumn();
    $metrics['wallet_balance'] = (int) $pdo->query('SELECT COALESCE(SUM(balance_amount), 0) FROM wallets')->fetchColumn();
    return $metrics;
}

function weva_admin_user_list(string $search = '', string $role = '', string $status = '', int $limit = 50, int $offset = 0): array
{
    $search = trim($search);
    if (strlen($search) > 120) {
        $search = substr($search, 0, 120);
    }
    $allowedRoles = ['user', 'owner', 'agent', 'admin'];
    $allowedStatuses = ['active', 'suspended'];
    $where = [];
    $params = [];
    if ($search !== '') {
        $where[] = '(u.email LIKE :search_email OR u.phone_e164 LIKE :search_phone OR p.first_name LIKE :search_first OR p.last_name LIKE :search_last OR p.display_name LIKE :search_display)';
        $like = '%' . $search . '%';
        $params['search_email'] = $like;
        $params['search_phone'] = $like;
        $params['search_first'] = $like;
        $params['search_last'] = $like;
        $params['search_display'] = $like;
    }
    if (in_array($role, $allowedRoles, true)) {
        $where[] = 'r.code = :role';
        $params['role'] = $role;
    }
    if (in_array($status, $allowedStatuses, true)) {
        $where[] = 'u.status = :status';
        $params['status'] = $status;
    }
    $limit = max(1, min(100, $limit));
    $offset = max(0, $offset);
    $sql = 'SELECT u.id, u.email, u.phone_e164, u.status, u.created_at,
                   u.email_verified_at, u.phone_verified_at, r.code AS role_code,
                   p.first_name, p.last_name, p.display_name
            FROM users u
            INNER JOIN roles r ON r.id = u.role_id
            LEFT JOIN user_profiles p ON p.user_id = u.id'
        . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where))
        . ' ORDER BY u.created_at DESC, u.id DESC LIMIT :row_limit OFFSET :row_offset';
    $statement = weva_db()->prepare($sql);
    foreach ($params as $name => $value) {
        $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
    }
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->bindValue(':row_offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function weva_admin_category_list(): array
{
    return weva_db()->query(
        'SELECT c.id, c.code, c.label_fr, c.label_en, c.is_active,
                (SELECT COUNT(*) FROM listings l WHERE l.category_id = c.id AND l.deleted_at IS NULL) AS listing_count
         FROM listing_categories c ORDER BY c.sort_order, c.id'
    )->fetchAll();
}

function weva_admin_listing_type_list(): array
{
    return weva_db()->query(
        'SELECT t.id, t.code, t.label_fr, t.label_en, t.is_active,
                c.label_fr AS category_label_fr, c.label_en AS category_label_en,
                (SELECT COUNT(*) FROM listings l WHERE l.listing_type_id = t.id AND l.deleted_at IS NULL) AS listing_count
         FROM listing_types t
         INNER JOIN listing_categories c ON c.id = t.category_id
         ORDER BY c.sort_order, c.id, t.sort_order, t.id'
    )->fetchAll();
}

function weva_admin_update_category(int $adminUserId, int $categoryId, bool $active): void
{
    if ($categoryId < 1) {
        throw new InvalidArgumentException('Choose a valid category.');
    }
    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        weva_admin_require_actor($pdo, $adminUserId);
        $query = $pdo->prepare('SELECT code, is_active FROM listing_categories WHERE id = ?');
        $query->execute([$categoryId]);
        $category = $query->fetch();
        if (!is_array($category)) {
            throw new InvalidArgumentException('The category was not found.');
        }
        $previous = (bool) $category['is_active'];
        if ($previous === $active) {
            throw new InvalidArgumentException('The category already has this status.');
        }
        $pdo->prepare('UPDATE listing_categories SET is_active = ? WHERE id = ?')
            ->execute([$active ? 1 : 0, $categoryId]);
        weva_admin_write_log(
            $pdo,
            $adminUserId,
            'listing_category_updated',
            'listing_category',
            $categoryId,
            'Listing category visibility changed',
            ['code' => (string) $category['code'], 'previous' => $previous, 'active' => $active]
        );
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_admin_set_user_status(int $adminUserId, int $targetUserId, string $status, string $reason = ''): void
{
    if ($targetUserId < 1 || !in_array($status, ['active', 'suspended'], true)) {
        throw new InvalidArgumentException('Choose a valid account status.');
    }
    if (strlen($reason) > 500) {
        throw new InvalidArgumentException('The decision note is too long.');
    }
    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        weva_admin_require_actor($pdo, $adminUserId);
        if ($adminUserId === $targetUserId) {
            throw new InvalidArgumentException('An administrator cannot change their own account status.');
        }
        $targetQuery = 'SELECT u.status, r.code AS role_code
                        FROM users u INNER JOIN roles r ON r.id = u.role_id
                        WHERE u.id = ?';
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $targetQuery .= ' FOR UPDATE';
        }
        $query = $pdo->prepare($targetQuery);
        $query->execute([$targetUserId]);
        $target = $query->fetch();
        if (!is_array($target) || !in_array($target['role_code'], ['user', 'owner', 'agent'], true)) {
            throw new InvalidArgumentException('Only public member accounts can be managed here.');
        }
        $previous = (string) $target['status'];
        if (!in_array($previous, ['active', 'suspended'], true) || $previous === $status) {
            throw new InvalidArgumentException('The account already has this status or cannot be changed.');
        }
        $update = $pdo->prepare(
            'UPDATE users SET status = ?, auth_version = auth_version + 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = ?'
        );
        $update->execute([$status, $targetUserId, $previous]);
        if ($update->rowCount() !== 1) {
            throw new RuntimeException('The account changed while this decision was being saved.');
        }
        $suspended = $status === 'suspended';
        weva_admin_write_log(
            $pdo,
            $adminUserId,
            $suspended ? 'user_suspended' : 'user_reactivated',
            'user',
            $targetUserId,
            $suspended ? 'Member account suspended' : 'Member account reactivated',
            ['previous_status' => $previous, 'new_status' => $status, 'reason' => trim($reason)]
        );
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function weva_admin_audit_list(int $limit = 100, int $offset = 0): array
{
    $limit = max(1, min(200, $limit));
    $offset = max(0, $offset);
    $statement = weva_db()->prepare(
        'SELECT l.id, l.admin_user_id, l.action_code, l.entity_type, l.entity_id,
                l.summary, l.metadata_json, l.created_at,
                p.first_name, p.last_name, p.display_name
         FROM admin_logs l
         LEFT JOIN user_profiles p ON p.user_id = l.admin_user_id
         ORDER BY l.created_at DESC, l.id DESC
         LIMIT :row_limit OFFSET :row_offset'
    );
    $statement->bindValue(':row_limit', $limit, PDO::PARAM_INT);
    $statement->bindValue(':row_offset', $offset, PDO::PARAM_INT);
    $statement->execute();
    return $statement->fetchAll();
}

function weva_admin_audit_action_label(string $actionCode, string $locale): string
{
    $labels = [
        'pricing_rules_updated' => ['fr' => 'Tarifs et délai de remboursement modifiés', 'en' => 'Pricing and refund period updated'],
        'listing_verification_approved' => ['fr' => 'Justificatifs du bien validés', 'en' => 'Property documents approved'],
        'listing_verification_rejected' => ['fr' => 'Justificatifs du bien refusés', 'en' => 'Property documents rejected'],
        'user_suspended' => ['fr' => 'Compte utilisateur suspendu', 'en' => 'Member account suspended'],
        'user_reactivated' => ['fr' => 'Compte utilisateur réactivé', 'en' => 'Member account reactivated'],
        'listing_category_updated' => ['fr' => 'Visibilité d’une catégorie modifiée', 'en' => 'Listing category visibility changed'],
    ];
    return $labels[$actionCode][$locale === 'en' ? 'en' : 'fr']
        ?? ($locale === 'en' ? 'Administrator action' : 'Action administrateur');
}

function weva_admin_handle_post(string $page, string $locale, ?array $user): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        return;
    }
    $action = $_POST['_admin_action'] ?? null;
    if (!is_string($action) || $action === '') {
        return;
    }
    if (!is_array($user) || (string) ($user['role_code'] ?? '') !== 'admin') {
        http_response_code(403);
        exit;
    }
    if (!function_exists('auth_csrf_is_valid') || !auth_csrf_is_valid()) {
        auth_flash_set('admin_csrf');
        auth_redirect_to_page($page, $locale, true);
    }
    $redirectQuery = [];
    if ($page === 'users') {
        foreach (['q', 'role', 'status', 'offset'] as $key) {
            if (is_string($_GET[$key] ?? null) && $_GET[$key] !== '') {
                $redirectQuery[$key] = $_GET[$key];
            }
        }
    }
    try {
        $adminId = (int) ($user['id'] ?? 0);
        if ($action === 'set_user_status' && $page === 'users') {
            $targetId = filter_var($_POST['user_id'] ?? null, FILTER_VALIDATE_INT);
            $statusInput = $_POST['status'] ?? null;
            if (!is_string($statusInput)) {
                throw new InvalidArgumentException('The account status is invalid.');
            }
            $status = $statusInput;
            $reasonInput = $_POST['reason'] ?? '';
            if (!is_string($reasonInput)) {
                throw new InvalidArgumentException('The decision note is invalid.');
            }
            $reason = trim($reasonInput);
            weva_admin_set_user_status(
                $adminId,
                $targetId === false || $targetId === null ? 0 : (int) $targetId,
                $status,
                $reason
            );
            auth_flash_set($status === 'suspended' ? 'admin_user_suspended' : 'admin_user_reactivated');
        } elseif ($action === 'set_category_status' && $page === 'settings') {
            $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
            $activeInput = $_POST['active'] ?? null;
            if (!is_string($activeInput) || !in_array($activeInput, ['0', '1'], true)) {
                throw new InvalidArgumentException('The category status is invalid.');
            }
            $active = $activeInput === '1';
            weva_admin_update_category(
                $adminId,
                $categoryId === false || $categoryId === null ? 0 : (int) $categoryId,
                $active
            );
            auth_flash_set('admin_category_saved');
        } else {
            throw new InvalidArgumentException('This administrator action is not available here.');
        }
    } catch (InvalidArgumentException $error) {
        auth_flash_set('admin_action_invalid');
    } catch (Throwable $error) {
        error_log('WEVA administrator action failed: ' . $error->getMessage());
        auth_flash_set('admin_action_failed');
    }
    auth_redirect_to_page($page, $locale, true, $redirectQuery);
}

<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');

    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    $isSecure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || $forwardedProto === 'https';
    $cookiePath = function_exists('app_base_path') ? rtrim(app_base_path(), '/') . '/' : '/';

    session_name('WEVA_SESSION');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath === '' ? '/' : $cookiePath,
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function auth_csrf_token(): string
{
    auth_start_session();
    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function auth_csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(auth_csrf_token()) . '">';
}

function auth_csrf_is_valid(): bool
{
    auth_start_session();
    $expected = $_SESSION['_csrf_token'] ?? '';
    $provided = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    return is_string($expected)
        && $expected !== ''
        && is_string($provided)
        && $provided !== ''
        && hash_equals($expected, $provided);
}

function auth_flash_set(string $key): void
{
    auth_start_session();
    $_SESSION['_auth_flash'] = ['key' => $key];
}

function auth_flash_take(): ?array
{
    auth_start_session();
    $flash = $_SESSION['_auth_flash'] ?? null;
    unset($_SESSION['_auth_flash']);

    return is_array($flash) && isset($flash['key']) && is_string($flash['key'])
        ? ['key' => $flash['key']]
        : null;
}

function auth_current_user(): ?array
{
    static $checked = false;
    static $user = null;
    if ($checked) {
        return $user;
    }
    $checked = true;

    auth_start_session();
    $userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
    if ($userId === false || $userId === null || $userId < 1) {
        return null;
    }

    $statement = weva_db()->prepare(
        'SELECT u.id, u.role_id, u.email, u.phone_e164, u.status, u.auth_version,
                r.code AS role_code, p.first_name, p.last_name, p.display_name,
                p.preferred_language
         FROM users u
         INNER JOIN roles r ON r.id = u.role_id
         LEFT JOIN user_profiles p ON p.user_id = u.id
         WHERE u.id = ?'
    );
    $statement->execute([$userId]);
    $record = $statement->fetch();

    if (!is_array($record)
        || $record['status'] !== 'active'
        || (int) $record['auth_version'] !== (int) ($_SESSION['auth_version'] ?? 0)
    ) {
        unset($_SESSION['user_id'], $_SESSION['auth_version']);
        return null;
    }

    $user = $record;
    return $user;
}

function auth_role_home(string $role, ?string $locale = null): string
{
    $locale = $locale === 'en' ? 'en' : 'fr';
    return match ($role) {
        'admin' => base_url('admin/' . $locale . '/?p=dashboard'),
        'owner' => base_url($locale . '/?p=dashboard'),
        'agent' => base_url($locale . '/?p=agent-dashboard'),
        default => base_url($locale . '/'),
    };
}

function auth_redirect_for_role(string $role, ?string $locale = null): void
{
    header('Location: ' . auth_role_home($role, $locale), true, 303);
    exit;
}

function auth_redirect_to_page(string $page, string $locale, bool $isAdmin = false, array $query = []): void
{
    $locale = $locale === 'en' ? 'en' : 'fr';
    $path = ($isAdmin ? 'admin/' : '') . $locale . '/';
    $url = base_url($path) . '?p=' . rawurlencode($page);
    if ($query !== []) {
        $url .= '&' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }
    header('Location: ' . $url, true, 303);
    exit;
}

function auth_require_roles(array $roles, string $locale): void
{
    $user = auth_current_user();
    if ($user === null) {
        auth_flash_set('auth_required');
        auth_redirect_to_page('login', $locale);
    }
    if (!in_array($user['role_code'], $roles, true)) {
        auth_flash_set('role_forbidden');
        auth_redirect_for_role((string) $user['role_code'], $locale);
    }
}

function auth_normalize_phone(string $input): ?string
{
    $input = trim($input);
    if ($input === '') {
        return null;
    }

    $hasPlus = str_starts_with($input, '+');
    $digits = preg_replace('/\D+/', '', $input);
    if (!is_string($digits) || $digits === '') {
        return null;
    }

    if ($hasPlus) {
        $phone = '+' . $digits;
    } elseif (strlen($digits) === 12 && str_starts_with($digits, '237')) {
        $phone = '+' . $digits;
    } elseif (strlen($digits) === 10 && str_starts_with($digits, '0')) {
        $phone = '+237' . substr($digits, 1);
    } elseif (strlen($digits) === 9) {
        $phone = '+237' . $digits;
    } else {
        return null;
    }

    return preg_match('/^\+[1-9][0-9]{7,14}$/', $phone) === 1 ? $phone : null;
}

function auth_normalize_identifier(string $input): ?array
{
    $input = trim($input);
    if ($input === '' || strlen($input) > 254) {
        return null;
    }

    if (filter_var($input, FILTER_VALIDATE_EMAIL)) {
        return ['type' => 'email', 'value' => strtolower($input)];
    }

    $phone = auth_normalize_phone($input);
    return $phone === null ? null : ['type' => 'phone', 'value' => $phone];
}

function auth_password_is_valid(string $password): bool
{
    return strlen($password) >= 12 && strlen($password) <= 72;
}

function auth_create_account(string $roleCode, array $account, array $profile): int
{
    if (!in_array($roleCode, ['user', 'owner', 'agent'], true)) {
        throw new InvalidArgumentException('Public registration is not permitted for this role.');
    }
    $displayName = trim((string) ($profile['first_name'] ?? '') . ' ' . (string) ($profile['last_name'] ?? ''));
    if (strlen($displayName) > 160) {
        throw new InvalidArgumentException('The combined display name is too long.');
    }

    $pdo = weva_db();
    $roleStatement = $pdo->prepare('SELECT id FROM roles WHERE code = ?');
    $roleStatement->execute([$roleCode]);
    $roleId = $roleStatement->fetchColumn();
    if ($roleId === false) {
        throw new RuntimeException('The requested account role is not configured.');
    }

    $pdo->beginTransaction();
    try {
        $userStatement = $pdo->prepare(
            'INSERT INTO users (role_id, email, phone_e164, password_hash)
             VALUES (?, ?, ?, ?)'
        );
        $userStatement->execute([
            (int) $roleId,
            $account['email'],
            $account['phone'],
            password_hash($account['password'], PASSWORD_DEFAULT),
        ]);
        $userId = (int) $pdo->lastInsertId();

        $profileStatement = $pdo->prepare(
            'INSERT INTO user_profiles (user_id, first_name, last_name, display_name, biography, preferred_language)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $profileStatement->execute([
            $userId,
            $profile['first_name'],
            $profile['last_name'],
            $displayName,
            '',
            $profile['language'],
        ]);

        $pdo->commit();
        return $userId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function auth_login_attempt_hash(string $identifier): string
{
    return hash('sha256', strtolower(trim($identifier)));
}

function auth_utc_now(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s');
}

function auth_login_is_locked(string $identityHash): bool
{
    $pdo = weva_db();
    $statement = $pdo->prepare('SELECT failures, window_started_at, locked_until FROM auth_login_attempts WHERE identity_hash = ?');
    $statement->execute([$identityHash]);
    $attempt = $statement->fetch();
    if (!is_array($attempt)) {
        return false;
    }

    $now = auth_utc_now();
    if (is_string($attempt['locked_until']) && $attempt['locked_until'] > $now) {
        return true;
    }

    $windowStart = (string) $attempt['window_started_at'];
    $windowLimit = (new DateTimeImmutable($now, new DateTimeZone('UTC')))
        ->modify('-15 minutes')
        ->format('Y-m-d H:i:s');
    if ($windowStart < $windowLimit) {
        $delete = $pdo->prepare('DELETE FROM auth_login_attempts WHERE identity_hash = ?');
        $delete->execute([$identityHash]);
    }

    return false;
}

function auth_record_login_failure(string $identityHash): void
{
    $pdo = weva_db();
    $now = auth_utc_now();
    $windowLimit = (new DateTimeImmutable($now, new DateTimeZone('UTC')))
        ->modify('-15 minutes')
        ->format('Y-m-d H:i:s');

    $pdo->beginTransaction();
    try {
        $select = $pdo->prepare('SELECT failures, window_started_at FROM auth_login_attempts WHERE identity_hash = ?');
        $select->execute([$identityHash]);
        $attempt = $select->fetch();

        if (!is_array($attempt) || (string) $attempt['window_started_at'] < $windowLimit) {
            $delete = $pdo->prepare('DELETE FROM auth_login_attempts WHERE identity_hash = ?');
            $delete->execute([$identityHash]);
            $insert = $pdo->prepare(
                'INSERT INTO auth_login_attempts (identity_hash, failures, window_started_at, locked_until)
                 VALUES (?, 1, ?, NULL)'
            );
            $insert->execute([$identityHash, $now]);
        } else {
            $failures = (int) $attempt['failures'] + 1;
            $lockedUntil = $failures >= 8
                ? (new DateTimeImmutable($now, new DateTimeZone('UTC')))->modify('+15 minutes')->format('Y-m-d H:i:s')
                : null;
            $update = $pdo->prepare(
                'UPDATE auth_login_attempts
                 SET failures = ?, locked_until = ?, window_started_at = ?
                 WHERE identity_hash = ?'
            );
            $update->execute([
                $failures,
                $lockedUntil,
                $attempt['window_started_at'],
                $identityHash,
            ]);
        }

        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function auth_clear_login_failures(string $identityHash): void
{
    $statement = weva_db()->prepare('DELETE FROM auth_login_attempts WHERE identity_hash = ?');
    $statement->execute([$identityHash]);
}

function auth_login(string $identifier, string $password): ?array
{
    $normalized = auth_normalize_identifier($identifier);
    $lookupValue = $normalized['value'] ?? '';
    $identityHash = auth_login_attempt_hash($lookupValue !== '' ? $lookupValue : $identifier);
    if (auth_login_is_locked($identityHash)) {
        return null;
    }

    $pdo = weva_db();
    $statement = $pdo->prepare(
        'SELECT u.id, u.password_hash, u.status, u.auth_version, r.code AS role_code
         FROM users u INNER JOIN roles r ON r.id = u.role_id
         WHERE (u.email = ? OR u.phone_e164 = ?)'
    );
    $email = ($normalized['type'] ?? '') === 'email' ? $normalized['value'] : '';
    $phone = ($normalized['type'] ?? '') === 'phone' ? $normalized['value'] : '';
    $statement->execute([$email, $phone]);
    $user = $statement->fetch();

    $dummyHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $passwordMatches = password_verify($password, is_array($user) ? (string) $user['password_hash'] : $dummyHash);
    if (!is_array($user) || $user['status'] !== 'active' || !$passwordMatches) {
        auth_record_login_failure($identityHash);
        return null;
    }

    auth_clear_login_failures($identityHash);
    $update = $pdo->prepare('UPDATE users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?');
    $update->execute([(int) $user['id']]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['auth_version'] = (int) $user['auth_version'];

    return ['id' => (int) $user['id'], 'role_code' => (string) $user['role_code']];
}

function auth_logout(): void
{
    auth_start_session();
    $_SESSION = [];
    session_regenerate_id(true);
}

function auth_reset_sender(): ?callable
{
    $path = __DIR__ . '/../config/password-reset.local.php';
    if (!is_file($path)) {
        return null;
    }

    $config = require $path;
    $sender = is_array($config) ? ($config['sender'] ?? null) : null;
    return is_callable($sender) ? $sender : null;
}

function auth_issue_password_reset(string $identifier, string $locale): bool
{
    $sender = auth_reset_sender();
    $normalized = auth_normalize_identifier($identifier);
    if ($sender === null || $normalized === null) {
        return false;
    }

    $column = $normalized['type'] === 'email' ? 'email' : 'phone_e164';
    $statement = weva_db()->prepare(
        'SELECT id, email, phone_e164 FROM users WHERE ' . $column . ' = ? AND status = ?'
    );
    $statement->execute([$normalized['value'], 'active']);
    $user = $statement->fetch();
    if (!is_array($user)) {
        return false;
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $expiresAt = (new DateTimeImmutable('now', new DateTimeZone('UTC')))
        ->modify('+1 hour')
        ->format('Y-m-d H:i:s');
    $pdo = weva_db();

    $pdo->beginTransaction();
    try {
        $cleanup = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? OR expires_at <= ?');
        $cleanup->execute([(int) $user['id'], auth_utc_now()]);
        $insert = $pdo->prepare(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at)
             VALUES (?, ?, ?)'
        );
        $insert->execute([(int) $user['id'], $tokenHash, $expiresAt]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    $destination = (string) $user[$column];
    $link = base_url(($locale === 'en' ? 'en' : 'fr') . '/')
        . '?p=reset-password&token=' . rawurlencode($token);
    try {
        $sent = $sender($destination, $link);
    } catch (Throwable) {
        $sent = false;
    }

    if ($sent !== true) {
        $delete = $pdo->prepare('DELETE FROM password_reset_tokens WHERE token_hash = ?');
        $delete->execute([$tokenHash]);
        return false;
    }

    return true;
}

function auth_reset_token_is_valid(string $token): bool
{
    if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
        return false;
    }
    $statement = weva_db()->prepare(
        'SELECT id FROM password_reset_tokens WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?'
    );
    $statement->execute([hash('sha256', $token), auth_utc_now()]);
    return $statement->fetchColumn() !== false;
}

function auth_complete_password_reset(string $token, string $password): bool
{
    if (!auth_password_is_valid($password) || !auth_reset_token_is_valid($token)) {
        return false;
    }

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $find = $pdo->prepare(
            'SELECT id, user_id FROM password_reset_tokens
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?'
        );
        $find->execute([hash('sha256', $token), auth_utc_now()]);
        $reset = $find->fetch();
        if (!is_array($reset)) {
            $pdo->rollBack();
            return false;
        }

        $usedAt = auth_utc_now();
        $markUsed = $pdo->prepare(
            'UPDATE password_reset_tokens
             SET used_at = ?
             WHERE id = ? AND used_at IS NULL AND expires_at > ?'
        );
        $markUsed->execute([$usedAt, (int) $reset['id'], $usedAt]);
        if ($markUsed->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }

        $updateUser = $pdo->prepare(
            'UPDATE users
             SET password_hash = ?, auth_version = auth_version + 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND status = ?'
        );
        $updateUser->execute([password_hash($password, PASSWORD_DEFAULT), (int) $reset['user_id'], 'active']);
        if ($updateUser->rowCount() !== 1) {
            $pdo->rollBack();
            return false;
        }

        $deleteOthers = $pdo->prepare('DELETE FROM password_reset_tokens WHERE user_id = ? AND id <> ?');
        $deleteOthers->execute([(int) $reset['user_id'], (int) $reset['id']]);
        $pdo->commit();

        unset($_SESSION['user_id'], $_SESSION['auth_version']);
        session_regenerate_id(true);
        return true;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function auth_handle_post(string $page, string $locale, bool $isAdmin): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        return;
    }
    $action = $_POST['_auth_action'] ?? null;
    if (!is_string($action) || $action === '') {
        return;
    }
    if (!auth_csrf_is_valid()) {
        auth_flash_set('csrf_expired');
        auth_redirect_to_page(
            in_array($action, ['request_reset', 'complete_reset'], true) ? 'forgot-password' : 'login',
            $locale
        );
    }

    if ($action === 'login') {
        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $user = $identifier !== '' && $password !== '' ? auth_login($identifier, $password) : null;
        if ($user === null) {
            auth_flash_set('login_invalid');
            auth_redirect_to_page('login', $locale, $isAdmin);
        }
        auth_flash_set('login_success');
        auth_redirect_for_role($user['role_code'], $locale);
    }

    if ($action === 'register_user' || $action === 'register_professional') {
        $roleCode = $action === 'register_user' ? 'user' : (string) ($_POST['role'] ?? '');
        if ($action === 'register_professional' && !in_array($roleCode, ['owner', 'agent'], true)) {
            auth_flash_set('invalid_registration');
            auth_redirect_to_page('register', $locale);
        }

        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $phone = auth_normalize_phone((string) ($_POST['phone'] ?? ''));
        $emailInput = trim((string) ($_POST['email'] ?? ''));
        $email = $emailInput === '' ? null : strtolower($emailInput);
        $password = (string) ($_POST['password'] ?? '');
        $termsAccepted = isset($_POST['terms']) && (string) $_POST['terms'] === '1';

        if ($firstName === '' || strlen($firstName) > 100
            || $lastName === '' || strlen($lastName) > 100
            || $phone === null
            || ($email !== null && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191))
            || !auth_password_is_valid($password)
            || !$termsAccepted
        ) {
            auth_flash_set('invalid_registration');
            auth_redirect_to_page($action === 'register_user' ? 'register-user' : 'register', $locale);
        }

        try {
            $userId = auth_create_account(
                $roleCode,
                ['email' => $email, 'phone' => $phone, 'password' => $password],
                ['first_name' => $firstName, 'last_name' => $lastName, 'language' => $locale]
            );
            $user = auth_login_by_id($userId);
            auth_flash_set('account_created');
            auth_redirect_for_role($user['role_code'], $locale);
        } catch (PDOException $error) {
            if (in_array((string) $error->getCode(), ['23000', '19'], true)) {
                auth_flash_set('account_exists');
                auth_redirect_to_page($action === 'register_user' ? 'register-user' : 'register', $locale);
            }
            throw $error;
        }
    }

    if ($action === 'request_reset') {
        auth_issue_password_reset((string) ($_POST['identifier'] ?? ''), $locale);
        auth_flash_set('reset_requested');
        auth_redirect_to_page('forgot-password', $locale);
    }

    if ($action === 'complete_reset') {
        $token = (string) ($_POST['token'] ?? '');
        $password = (string) ($_POST['password'] ?? '');
        $confirmation = (string) ($_POST['password_confirmation'] ?? '');
        if ($password !== $confirmation || !auth_password_is_valid($password)) {
            auth_flash_set('reset_invalid');
            auth_redirect_to_page('reset-password', $locale, false, ['token' => $token]);
        }
        if (!auth_complete_password_reset($token, $password)) {
            auth_flash_set('reset_invalid');
            auth_redirect_to_page('forgot-password', $locale);
        }
        auth_flash_set('reset_complete');
        auth_redirect_to_page('login', $locale);
    }

    if ($action === 'logout') {
        auth_logout();
        auth_flash_set('logged_out');
        auth_redirect_to_page('login', $locale);
    }
}

function auth_login_by_id(int $userId): array
{
    $statement = weva_db()->prepare(
        'SELECT u.id, u.auth_version, r.code AS role_code
         FROM users u INNER JOIN roles r ON r.id = u.role_id
         WHERE u.id = ? AND u.status = ?'
    );
    $statement->execute([$userId, 'active']);
    $user = $statement->fetch();
    if (!is_array($user)) {
        throw new RuntimeException('The new account could not be loaded.');
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['auth_version'] = (int) $user['auth_version'];
    return ['id' => (int) $user['id'], 'role_code' => (string) $user['role_code']];
}

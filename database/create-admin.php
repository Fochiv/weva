<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/database.php';

function admin_prompt(string $label): string
{
    fwrite(STDOUT, $label);
    return trim((string) fgets(STDIN));
}

function admin_prompt_password(string $label): string
{
    fwrite(STDOUT, $label);

    if (PHP_OS_FAMILY === 'Windows') {
        $script = '$secure = Read-Host -AsSecureString; '
            . '$ptr = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure); '
            . 'try { [Console]::Write([Runtime.InteropServices.Marshal]::PtrToStringBSTR($ptr)) } '
            . 'finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($ptr) }';
        $password = shell_exec('powershell.exe -NoLogo -NoProfile -Command ' . escapeshellarg($script));
        fwrite(STDOUT, PHP_EOL);
        if (!is_string($password)) {
            throw new RuntimeException('PowerShell is required to enter the password without displaying it.');
        }
        return rtrim($password, "\r\n");
    }

    $terminalState = trim((string) shell_exec('stty -g 2>/dev/null'));
    if ($terminalState === '') {
        throw new RuntimeException('Run this command from an interactive terminal to enter the password safely.');
    }

    shell_exec('stty -echo');
    try {
        $password = rtrim((string) fgets(STDIN), "\r\n");
    } finally {
        shell_exec('stty ' . escapeshellarg($terminalState));
        fwrite(STDOUT, PHP_EOL);
    }

    return $password;
}

try {
    $email = strtolower(admin_prompt('Admin email: '));
    $firstName = admin_prompt('First name: ');
    $lastName = admin_prompt('Last name: ');
    $password = admin_prompt_password('Password (12–72 characters): ');
    $confirmation = admin_prompt_password('Confirm password: ');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 191) {
        throw new InvalidArgumentException('Enter a valid email address.');
    }
    if ($firstName === '' || $lastName === '' || strlen($firstName) > 100 || strlen($lastName) > 100
        || strlen(trim($firstName . ' ' . $lastName)) > 160
    ) {
        throw new InvalidArgumentException('Enter a first name and last name (up to 100 characters each).');
    }
    if (strlen($password) < 12 || strlen($password) > 72 || !hash_equals($password, $confirmation)) {
        throw new InvalidArgumentException('Passwords must match and contain 12 to 72 characters.');
    }

    $pdo = weva_db();
    $roleStatement = $pdo->prepare('SELECT id FROM roles WHERE code = ?');
    $roleStatement->execute(['admin']);
    $roleId = $roleStatement->fetchColumn();
    if ($roleId === false) {
        throw new RuntimeException('The admin role is missing. Run php database/migrate.php first.');
    }

    $pdo->beginTransaction();
    try {
        $userStatement = $pdo->prepare(
            'INSERT INTO users (role_id, email, password_hash, status)
             VALUES (?, ?, ?, ?)'
        );
        $userStatement->execute([
            (int) $roleId,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            'active',
        ]);
        $userId = (int) $pdo->lastInsertId();

        $profileStatement = $pdo->prepare(
            'INSERT INTO user_profiles (user_id, first_name, last_name, display_name, biography)
             VALUES (?, ?, ?, ?, ?)'
        );
        $profileStatement->execute([$userId, $firstName, $lastName, trim($firstName . ' ' . $lastName), '']);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    fwrite(STDOUT, 'Admin account created. No password was displayed or stored in the project.' . PHP_EOL);
} catch (Throwable $error) {
    fwrite(STDERR, 'Admin account was not created: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

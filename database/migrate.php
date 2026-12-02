<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../includes/database.php';

$config = weva_database_config();
$driver = (string) ($config['driver'] ?? '');
if (!in_array($driver, ['sqlite', 'mysql'], true)) {
    throw new RuntimeException('The configured database driver is not supported.');
}

$schemaPath = __DIR__ . '/schema.' . $driver . '.sql';
$schema = file_get_contents($schemaPath);
if ($schema === false) {
    throw new RuntimeException('The database schema file could not be read.');
}

$pdo = weva_db();
$statementCount = 0;
foreach (explode(';', $schema) as $statement) {
    $statement = trim($statement);
    if ($statement === '') {
        continue;
    }
    $pdo->exec($statement);
    $statementCount++;
}

if ($driver === 'sqlite') {
    $userColumns = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('auth_version', $userColumns, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN auth_version INTEGER NOT NULL DEFAULT 1');
        $statementCount++;
    }
    $listingColumns = $pdo->query('PRAGMA table_info(listings)')->fetchAll(PDO::FETCH_COLUMN, 1);
    foreach ([
        'advance_months' => 'INTEGER NOT NULL DEFAULT 0',
        'deposit_amount' => 'INTEGER NOT NULL DEFAULT 0',
        'agency_fee_amount' => 'INTEGER NOT NULL DEFAULT 0',
        'visit_fee_amount' => 'INTEGER NOT NULL DEFAULT 0',
    ] as $column => $definition) {
        if (!in_array($column, $listingColumns, true)) {
            $pdo->exec('ALTER TABLE listings ADD COLUMN ' . $column . ' ' . $definition);
            $statementCount++;
        }
    }
} else {
    $authVersionColumn = $pdo->query("SHOW COLUMNS FROM users LIKE 'auth_version'")->fetch();
    if (!is_array($authVersionColumn)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN auth_version BIGINT UNSIGNED NOT NULL DEFAULT 1');
        $statementCount++;
    }
    foreach ([
        'advance_months' => 'SMALLINT UNSIGNED NOT NULL DEFAULT 0',
        'deposit_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
        'agency_fee_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
        'visit_fee_amount' => 'BIGINT UNSIGNED NOT NULL DEFAULT 0',
    ] as $column => $definition) {
        $listingColumn = $pdo->query('SHOW COLUMNS FROM listings LIKE ' . $pdo->quote($column))->fetch();
        if (!is_array($listingColumn)) {
            $pdo->exec('ALTER TABLE listings ADD COLUMN ' . $column . ' ' . $definition);
            $statementCount++;
        }
    }
}

if ($driver === 'sqlite') {
    $verificationSql = $pdo->query(
        "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'verification_records'"
    )->fetchColumn();

    if (is_string($verificationSql) && str_contains(strtolower($verificationSql), 'check')) {
        $pdo->exec('PRAGMA foreign_keys = OFF');
        try {
            $pdo->beginTransaction();
            $pdo->exec('ALTER TABLE verification_records RENAME TO verification_records_previous');
            $pdo->exec(
                "CREATE TABLE verification_records (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    user_id INTEGER,
                    listing_id INTEGER,
                    verification_type TEXT NOT NULL,
                    status TEXT NOT NULL DEFAULT 'pending',
                    submitted_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    reviewed_by_user_id INTEGER,
                    reviewed_at TEXT,
                    review_note TEXT NOT NULL DEFAULT '',
                    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    FOREIGN KEY (user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE CASCADE,
                    FOREIGN KEY (listing_id) REFERENCES listings(id) ON UPDATE CASCADE ON DELETE CASCADE,
                    FOREIGN KEY (reviewed_by_user_id) REFERENCES users(id) ON UPDATE CASCADE ON DELETE SET NULL
                )"
            );
            $pdo->exec(
                'INSERT INTO verification_records (
                    id, user_id, listing_id, verification_type, status, submitted_at,
                    reviewed_by_user_id, reviewed_at, review_note, created_at, updated_at
                ) SELECT
                    id, user_id, listing_id, verification_type, status, submitted_at,
                    reviewed_by_user_id, reviewed_at, review_note, created_at, updated_at
                FROM verification_records_previous'
            );
            $pdo->exec('DROP TABLE verification_records_previous');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_verifications_user_status ON verification_records(user_id, status)');
            $pdo->exec('CREATE INDEX IF NOT EXISTS idx_verifications_listing_status ON verification_records(listing_id, status)');
            $pdo->commit();
            $statementCount++;
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        } finally {
            $pdo->exec('PRAGMA foreign_keys = ON');
        }
    }
}

printf("WEVA %s schema ready (%d statements).%s", strtoupper($driver), $statementCount, PHP_EOL);

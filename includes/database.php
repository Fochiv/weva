<?php
declare(strict_types=1);

function weva_database_config(): array
{
    static $config = null;
    if ($config === null) {
        $loaded = require __DIR__ . '/../config/database.php';
        if (!is_array($loaded)) {
            throw new RuntimeException('Database configuration is invalid.');
        }
        $config = $loaded;
    }

    return $config;
}

function weva_db(): PDO
{
    static $connection = null;
    if ($connection instanceof PDO) {
        return $connection;
    }

    $config = weva_database_config();
    $driver = (string) ($config['driver'] ?? '');
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];

    if ($driver === 'sqlite') {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            throw new RuntimeException('PDO SQLite is required for the local Replit database.');
        }

        $databasePath = trim((string) ($config['sqlite_path'] ?? ''));
        if ($databasePath === '') {
            throw new RuntimeException('Set WEVA_SQLITE_PATH or configure sqlite_path.');
        }
        if (!preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $databasePath)) {
            $databasePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . $databasePath;
        }

        $directory = dirname($databasePath);
        if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
            throw new RuntimeException('Unable to create the local database directory.');
        }

        $connection = new PDO('sqlite:' . $databasePath, null, null, $options);
        $connection->exec('PRAGMA foreign_keys = ON');
        $connection->exec('PRAGMA busy_timeout = 5000');

        return $connection;
    }

    if ($driver !== 'mysql') {
        throw new RuntimeException('Unsupported database driver. Use sqlite or mysql.');
    }
    if (!in_array('mysql', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException('PDO MySQL is required when WEVA_DB_DRIVER=mysql.');
    }

    $mysql = $config['mysql'] ?? [];
    $host = trim((string) ($mysql['host'] ?? ''));
    $port = (int) ($mysql['port'] ?? 0);
    $database = trim((string) ($mysql['database'] ?? ''));
    $username = (string) ($mysql['username'] ?? '');
    $password = (string) ($mysql['password'] ?? '');
    $charset = strtolower(trim((string) ($mysql['charset'] ?? 'utf8mb4')));

    if ($host === '' || preg_match('/[;\\s]/', $host) || $port < 1 || $port > 65535) {
        throw new RuntimeException('Configure a valid MySQL host and port in database.local.php or environment variables.');
    }
    if ($database === '' || !preg_match('/^[A-Za-z0-9_$-]+$/', $database)) {
        throw new RuntimeException('Configure a valid MySQL database name in database.local.php or environment variables.');
    }
    if (!in_array($charset, ['utf8mb4'], true)) {
        throw new RuntimeException('Only the utf8mb4 MySQL character set is supported.');
    }

    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);
    $options[PDO::ATTR_EMULATE_PREPARES] = false;
    $connection = new PDO($dsn, $username, $password, $options);

    return $connection;
}

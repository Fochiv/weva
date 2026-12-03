<?php
declare(strict_types=1);

$isReplitRuntime = getenv('REPL_ID') !== false || getenv('REPLIT_DEV_DOMAIN') !== false;
$config = [
    // Replit keeps an isolated SQLite file; non-Replit hosting fails closed to MySQL.
    'driver' => $isReplitRuntime ? 'sqlite' : 'mysql',
    'sqlite_path' => dirname(__DIR__) . '/storage/weva.sqlite',
    'storage_path' => '',
    'mysql' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => '',
        'username' => '',
        'password' => '',
        'charset' => 'utf8mb4',
    ],
];

$localConfigPath = __DIR__ . '/database.local.php';
if (is_file($localConfigPath)) {
    $localConfig = require $localConfigPath;
    if (!is_array($localConfig)) {
        throw new RuntimeException('The local database configuration must return an array.');
    }
    $config = array_replace_recursive($config, $localConfig);
}

$environmentVariables = [
    'driver' => 'WEVA_DB_DRIVER',
    'sqlite_path' => 'WEVA_SQLITE_PATH',
    'storage_path' => 'WEVA_PRIVATE_STORAGE_DIR',
    'mysql.host' => 'WEVA_DB_HOST',
    'mysql.port' => 'WEVA_DB_PORT',
    'mysql.database' => 'WEVA_DB_NAME',
    'mysql.username' => 'WEVA_DB_USER',
    'mysql.password' => 'WEVA_DB_PASSWORD',
    'mysql.charset' => 'WEVA_DB_CHARSET',
];

foreach ($environmentVariables as $key => $variable) {
    $value = getenv($variable);
    if ($value === false) {
        continue;
    }

    $parts = explode('.', $key);
    $target = &$config;
    foreach ($parts as $part) {
        if ($part === end($parts)) {
            $target[$part] = $value;
        } else {
            $target = &$target[$part];
        }
    }
    unset($target);
}

if (isset($config['mysql']['port'])) {
    $config['mysql']['port'] = (int) $config['mysql']['port'];
}

$config['driver'] = strtolower(trim((string) $config['driver']));

return $config;

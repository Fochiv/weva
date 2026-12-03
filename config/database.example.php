<?php
declare(strict_types=1);

// Copy this file to database.local.php and replace the placeholders locally.
// Never commit database.local.php or place real credentials in this example.
return [
    'driver' => 'mysql',
    // Optional absolute path outside public_html for private photo/document uploads.
    'storage_path' => '',
    'mysql' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'YOUR_HOSTINGER_OR_WAMP_DATABASE',
        'username' => 'YOUR_DATABASE_USER',
        'password' => 'REPLACE_THIS_LOCALLY',
        'charset' => 'utf8mb4',
    ],
];

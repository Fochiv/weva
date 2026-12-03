<?php
declare(strict_types=1);

$testDatabase = sys_get_temp_dir() . '/weva-deployment-' . bin2hex(random_bytes(6)) . '.sqlite';
$testStorage = sys_get_temp_dir() . '/weva-private-uploads-' . bin2hex(random_bytes(6));
putenv('WEVA_DB_DRIVER=sqlite');
putenv('WEVA_SQLITE_PATH=' . $testDatabase);

require_once __DIR__ . '/../database/migrate.php';
require_once __DIR__ . '/../includes/listing-media.php';

function deployment_test_expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException('Deployment test failed: ' . $message);
    }
}

function deployment_test_remove_directory(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }
    foreach (scandir($directory) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $path = $directory . DIRECTORY_SEPARATOR . $entry;
        if (is_dir($path) && !is_link($path)) {
            deployment_test_remove_directory($path);
        } else {
            unlink($path);
        }
    }
    rmdir($directory);
}

try {
    deployment_test_expect(
        listing_storage_root() === dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads',
        'the local default still stores uploads under the project storage directory.'
    );

    $documentDirectory = $testStorage . DIRECTORY_SEPARATOR . 'listings' . DIRECTORY_SEPARATOR . '82' . DIRECTORY_SEPARATOR . 'documents';
    if (!mkdir($documentDirectory, 0700, true) && !is_dir($documentDirectory)) {
        throw new RuntimeException('Could not create the temporary external storage folder.');
    }
    $documentPath = $documentDirectory . DIRECTORY_SEPARATOR . 'proof.pdf';
    file_put_contents($documentPath, 'isolated test data');

    putenv('WEVA_PRIVATE_STORAGE_DIR=' . $testStorage);
    deployment_test_expect(listing_storage_root() === $testStorage, 'an absolute private uploads folder can be configured for shared hosting.');
    deployment_test_expect(
        listing_private_file_path('storage/uploads/listings/82/documents/proof.pdf') === realpath($documentPath),
        'existing relative database paths resolve inside the configured private folder.'
    );
    deployment_test_expect(
        listing_private_file_path('storage/uploads/listings/82/../outside.pdf') === null,
        'path traversal is rejected when private uploads are stored outside the web root.'
    );
    deployment_test_expect(
        listing_private_file_path('storage/uploads-other/listings/82/documents/proof.pdf') === null,
        'paths outside the expected uploads prefix are rejected.'
    );
    deployment_test_expect(
        listing_create_media_directory(83, 'images') === realpath($testStorage . DIRECTORY_SEPARATOR . 'listings' . DIRECTORY_SEPARATOR . '83' . DIRECTORY_SEPARATOR . 'images'),
        'new upload folders are created under the configured private storage path.'
    );

    putenv('WEVA_PRIVATE_STORAGE_DIR=relative/uploads');
    $relativePathBlocked = false;
    try {
        listing_storage_root();
    } catch (RuntimeException) {
        $relativePathBlocked = true;
    }
    deployment_test_expect($relativePathBlocked, 'relative upload paths are rejected rather than resolved ambiguously.');

    echo "WEVA deployment path tests passed.\n";
} finally {
    putenv('WEVA_PRIVATE_STORAGE_DIR');
    if (is_file($testDatabase)) {
        unlink($testDatabase);
    }
    deployment_test_remove_directory($testStorage);
}

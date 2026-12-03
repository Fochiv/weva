<?php
declare(strict_types=1);

require_once __DIR__ . '/listings.php';

function listing_storage_root(): string
{
    $environmentPath = getenv('WEVA_PRIVATE_STORAGE_DIR');
    $configuredPath = $environmentPath === false
        ? trim((string) (weva_database_config()['storage_path'] ?? ''))
        : trim($environmentPath);
    if ($configuredPath === '') {
        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads';
    }
    if (!preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~', $configuredPath)) {
        throw new RuntimeException('The private upload directory must be an absolute path.');
    }
    $normalizedPath = rtrim(str_replace('\\', DIRECTORY_SEPARATOR, $configuredPath), DIRECTORY_SEPARATOR);
    if ($normalizedPath === '' || $normalizedPath === DIRECTORY_SEPARATOR
        || preg_match('/^[A-Za-z]:$/', $normalizedPath) === 1
    ) {
        throw new RuntimeException('The private upload directory cannot be a filesystem root.');
    }
    return $normalizedPath;
}

function listing_private_file_path(string $relativePath): ?string
{
    if ($relativePath === '' || str_contains($relativePath, "\0") || str_contains($relativePath, '..')) {
        return null;
    }
    $normalized = str_replace('\\', '/', $relativePath);
    if (!str_starts_with($normalized, 'storage/uploads/listings/')) {
        return null;
    }
    $relativePath = substr($normalized, strlen('storage/uploads/'));
    $root = realpath(listing_storage_root());
    if ($root === false) {
        return null;
    }
    $absolute = realpath($root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    if ($absolute === false || !is_file($absolute)) {
        return null;
    }
    $rootPrefix = rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    return str_starts_with($absolute, $rootPrefix) ? $absolute : null;
}

function listing_media_url(int $imageId, bool $preview = false): string
{
    $url = base_url('media.php') . '?id=' . $imageId;
    return $preview ? $url . '&preview=1' : $url;
}

function listing_document_url(int $documentId): string
{
    return base_url('document.php') . '?id=' . $documentId;
}

function listing_uploaded_files(array $upload): array
{
    if (!isset($upload['error'])) {
        return [];
    }
    $fields = ['name', 'type', 'tmp_name', 'error', 'size'];
    $multi = is_array($upload['name'] ?? null);
    $count = $multi ? count($upload['name']) : 1;
    $files = [];
    for ($index = 0; $index < $count; $index++) {
        $file = [];
        foreach ($fields as $field) {
            $file[$field] = $multi
                ? ($upload[$field][$index] ?? null)
                : ($upload[$field] ?? null);
        }
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $files[] = $file;
    }
    return $files;
}

function listing_upload_error_message(int $error): string
{
    return match ($error) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'A file exceeds the allowed upload size.',
        UPLOAD_ERR_PARTIAL => 'A file upload was interrupted. Try again.',
        UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the uploaded file.',
        default => 'Choose a valid file and try again.',
    };
}

function listing_upload_max_bytes(): int
{
    return 1536 * 1024;
}

function listing_upload_batch_limit(): int
{
    return 4;
}

function listing_create_media_directory(int $listingId, string $kind): string
{
    if ($listingId < 1 || !in_array($kind, ['images', 'documents'], true)) {
        throw new InvalidArgumentException('The upload destination is invalid.');
    }
    $directory = listing_storage_root() . DIRECTORY_SEPARATOR . 'listings'
        . DIRECTORY_SEPARATOR . $listingId . DIRECTORY_SEPARATOR . $kind;
    if (!is_dir($directory) && !mkdir($directory, 0770, true) && !is_dir($directory)) {
        throw new RuntimeException('The server could not create a private upload directory.');
    }
    $root = realpath(listing_storage_root());
    $realDirectory = realpath($directory);
    if ($root === false || $realDirectory === false
        || !str_starts_with($realDirectory, rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)
    ) {
        throw new RuntimeException('The upload directory is outside private storage.');
    }
    return $realDirectory;
}

function listing_upload_photos(int $listingId, int $userId, array $upload): void
{
    if (!listing_can_manage($listingId, $userId)) {
        throw new RuntimeException('Listing access was not found.');
    }
    $files = listing_uploaded_files($upload);
    if ($files === []) {
        throw new InvalidArgumentException('Choose at least one photo to upload.');
    }
    if (count($files) > listing_upload_batch_limit()) {
        throw new InvalidArgumentException('Upload up to four photos at a time.');
    }
    $countQuery = weva_db()->prepare('SELECT COUNT(*) FROM listing_images WHERE listing_id = ?');
    $countQuery->execute([$listingId]);
    if ((int) $countQuery->fetchColumn() + count($files) > 10) {
        throw new InvalidArgumentException('A listing can contain up to 10 photos.');
    }

    $directory = listing_create_media_directory($listingId, 'images');
    $pdo = weva_db();
    $pdo->beginTransaction();
    $moved = [];
    try {
        foreach ($files as $file) {
            $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException(listing_upload_error_message($error));
            }
            $temporary = $file['tmp_name'] ?? '';
            $size = (int) ($file['size'] ?? 0);
            if (!is_string($temporary) || !is_uploaded_file($temporary) || $size < 1 || $size > listing_upload_max_bytes()) {
                throw new InvalidArgumentException('Each photo must be a valid image under 1.5 MB.');
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($temporary);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $dimensions = @getimagesize($temporary);
            if (!is_string($mime) || !isset($allowed[$mime]) || !is_array($dimensions)
                || ($dimensions['mime'] ?? '') !== $mime
                || (int) ($dimensions[0] ?? 0) < 1 || (int) ($dimensions[1] ?? 0) < 1
                || (int) $dimensions[0] > 10000 || (int) $dimensions[1] > 10000
                || (int) $dimensions[0] * (int) $dimensions[1] > 40000000
            ) {
                throw new InvalidArgumentException('Photos must be JPEG, PNG, or WebP images with valid dimensions.');
            }
            $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;
            if (!move_uploaded_file($temporary, $absolutePath)) {
                throw new RuntimeException('The server could not save one of the photos.');
            }
            $moved[] = $absolutePath;
            $relativePath = 'storage/uploads/listings/' . $listingId . '/images/' . $filename;
            $alt = substr(trim((string) ($file['name'] ?? '')), 0, 255);
            $insert = $pdo->prepare(
                'INSERT INTO listing_images
                    (listing_id, file_path, alt_text_fr, alt_text_en, mime_type, file_size_bytes, sort_order, is_cover)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $sortQuery = $pdo->prepare('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM listing_images WHERE listing_id = ?');
            $sortQuery->execute([$listingId]);
            $sortOrder = (int) $sortQuery->fetchColumn();
            $insert->execute([$listingId, $relativePath, $alt, $alt, $mime, $size, $sortOrder, $sortOrder === 0 ? 1 : 0]);
        }
        $pdo->prepare('UPDATE listings SET updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$listingId]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($moved as $path) {
            @unlink($path);
        }
        throw $error;
    }
}

function listing_upload_documents(int $listingId, int $userId, array $upload): void
{
    if (!listing_can_manage($listingId, $userId)) {
        throw new RuntimeException('Listing access was not found.');
    }
    $files = listing_uploaded_files($upload);
    if ($files === []) {
        throw new InvalidArgumentException('Choose at least one supporting document to upload.');
    }
    if (count($files) > listing_upload_batch_limit()) {
        throw new InvalidArgumentException('Upload up to four supporting documents at a time.');
    }
    $directory = listing_create_media_directory($listingId, 'documents');
    $pdo = weva_db();
    $pdo->beginTransaction();
    $moved = [];
    try {
        foreach ($files as $file) {
            $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
            if ($error !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException(listing_upload_error_message($error));
            }
            $temporary = $file['tmp_name'] ?? '';
            $size = (int) ($file['size'] ?? 0);
            if (!is_string($temporary) || !is_uploaded_file($temporary) || $size < 1 || $size > listing_upload_max_bytes()) {
                throw new InvalidArgumentException('Each document must be under 1.5 MB.');
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($temporary);
            $allowed = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
            if (!is_string($mime) || !isset($allowed[$mime])) {
                throw new InvalidArgumentException('Documents must be PDF, JPEG, or PNG files.');
            }
            if (str_starts_with($mime, 'image/')) {
                $dimensions = @getimagesize($temporary);
                if (!is_array($dimensions) || ($dimensions['mime'] ?? '') !== $mime
                    || (int) ($dimensions[0] ?? 0) < 1 || (int) ($dimensions[1] ?? 0) < 1
                    || (int) $dimensions[0] > 10000 || (int) $dimensions[1] > 10000
                    || (int) $dimensions[0] * (int) $dimensions[1] > 40000000
                ) {
                    throw new InvalidArgumentException('The image document is not valid.');
                }
            }
            $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
            $absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;
            if (!move_uploaded_file($temporary, $absolutePath)) {
                throw new RuntimeException('The server could not save one of the documents.');
            }
            $moved[] = $absolutePath;
            $relativePath = 'storage/uploads/listings/' . $listingId . '/documents/' . $filename;
            $originalName = basename(str_replace('\\', '/', (string) ($file['name'] ?? 'document')));
            $originalName = preg_replace('/[\x00-\x1F\x7F]/u', '', $originalName) ?? 'document';
            $originalName = substr($originalName, 0, 255);
            $insert = $pdo->prepare(
                "INSERT INTO listing_documents
                    (listing_id, document_type, file_path, original_name, mime_type, file_size_bytes, status)
                 VALUES (?, 'ownership', ?, ?, ?, ?, 'pending')"
            );
            $insert->execute([$listingId, $relativePath, $originalName, $mime, $size]);
        }
        $pdo->prepare("UPDATE listings SET verification_status = 'pending', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$listingId]);
        $record = $pdo->prepare(
            "INSERT INTO verification_records (listing_id, verification_type, status)
             VALUES (?, 'listing_documents', 'pending')"
        );
        $record->execute([$listingId]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        foreach ($moved as $path) {
            @unlink($path);
        }
        throw $error;
    }
}

function listing_remove_photo(int $listingId, int $userId, int $imageId): void
{
    if (!listing_can_manage($listingId, $userId) || $imageId < 1) {
        throw new RuntimeException('Photo access was not found.');
    }
    $pdo = weva_db();
    $statement = $pdo->prepare('SELECT file_path FROM listing_images WHERE id = ? AND listing_id = ?');
    $statement->execute([$imageId, $listingId]);
    $path = $statement->fetchColumn();
    if (!is_string($path)) {
        throw new RuntimeException('Photo access was not found.');
    }
    $delete = $pdo->prepare('DELETE FROM listing_images WHERE id = ? AND listing_id = ?');
    $delete->execute([$imageId, $listingId]);
    if ($delete->rowCount() === 1) {
        $file = listing_private_file_path($path);
        if ($file !== null) {
            @unlink($file);
        }
        $nextCover = $pdo->prepare(
            'SELECT id FROM listing_images WHERE listing_id = ? ORDER BY sort_order, id LIMIT 1'
        );
        $nextCover->execute([$listingId]);
        $coverId = $nextCover->fetchColumn();
        if ($coverId !== false) {
            $pdo->prepare('UPDATE listing_images SET is_cover = 0 WHERE listing_id = ?')->execute([$listingId]);
            $pdo->prepare('UPDATE listing_images SET is_cover = 1 WHERE id = ? AND listing_id = ?')
                ->execute([(int) $coverId, $listingId]);
        }
    }
}

function listing_stream_image(int $imageId, bool $preview = false): void
{
    if ($imageId < 1) {
        http_response_code(404);
        exit;
    }
    $statement = weva_db()->prepare(
        'SELECT i.file_path, i.mime_type, l.id AS listing_id, l.status, l.availability_status,
                l.deleted_at
         FROM listing_images i INNER JOIN listings l ON l.id = i.listing_id WHERE i.id = ?'
    );
    $statement->execute([$imageId]);
    $image = $statement->fetch();
    if (!is_array($image)) {
        http_response_code(404);
        exit;
    }
    $user = $preview && function_exists('auth_current_user') ? auth_current_user() : null;
    $public = $image['status'] === 'published'
        && $image['availability_status'] === 'available'
        && $image['deleted_at'] === null;
    $authorizedPreview = $preview && is_array($user)
        && ((string) ($user['role_code'] ?? '') === 'admin'
            || listing_can_manage((int) $image['listing_id'], (int) $user['id']));
    if (!$public && !$authorizedPreview) {
        http_response_code(404);
        exit;
    }
    $path = listing_private_file_path((string) $image['file_path']);
    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if ($path === null || !in_array($image['mime_type'], $allowedMimes, true)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $image['mime_type']);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="weva-listing-image"');
    header($authorizedPreview && !$public ? 'Cache-Control: no-store, private' : 'Cache-Control: public, max-age=86400');
    header('Content-Length: ' . (string) filesize($path));
    readfile($path);
}

function listing_document_access_allowed(int $listingId, array $user): bool
{
    if ($listingId < 1 || (int) ($user['id'] ?? 0) < 1 || (string) ($user['status'] ?? '') !== 'active') {
        return false;
    }
    if ((string) ($user['role_code'] ?? '') === 'admin') {
        return true;
    }
    return in_array((string) ($user['role_code'] ?? ''), ['owner', 'agent'], true)
        && listing_can_manage($listingId, (int) $user['id']);
}

function listing_stream_document(int $documentId): void
{
    if ($documentId < 1 || !function_exists('auth_current_user')) {
        http_response_code(404);
        exit;
    }
    $user = auth_current_user();
    if (!is_array($user)) {
        http_response_code(404);
        exit;
    }
    $statement = weva_db()->prepare(
        'SELECT d.file_path, d.original_name, d.mime_type, l.id AS listing_id, l.deleted_at
         FROM listing_documents d INNER JOIN listings l ON l.id = d.listing_id WHERE d.id = ?'
    );
    $statement->execute([$documentId]);
    $document = $statement->fetch();
    if (!is_array($document) || $document['deleted_at'] !== null) {
        http_response_code(404);
        exit;
    }
    if (!listing_document_access_allowed((int) $document['listing_id'], $user)) {
        http_response_code(404);
        exit;
    }
    $path = listing_private_file_path((string) $document['file_path']);
    $allowedMimes = ['application/pdf', 'image/jpeg', 'image/png'];
    if ($path === null || !in_array($document['mime_type'], $allowedMimes, true)) {
        http_response_code(404);
        exit;
    }
    $name = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $document['original_name']) ?: 'document';
    header('Content-Type: ' . $document['mime_type']);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: attachment; filename="' . $name . '"; filename*=UTF-8\'\'' . rawurlencode((string) $document['original_name']));
    header('Cache-Control: no-store, private');
    header('Content-Length: ' . (string) filesize($path));
    readfile($path);
}


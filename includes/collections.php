<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/listings.php';

function collection_normalize_ids(mixed $values, int $limit = 100): array
{
    if (!is_array($values)) {
        return [];
    }

    $ids = [];
    foreach ($values as $value) {
        $id = filter_var($value, FILTER_VALIDATE_INT);
        if ($id !== false && $id !== null && $id > 0 && !in_array($id, $ids, true)) {
            $ids[] = $id;
            if (count($ids) >= $limit) {
                break;
            }
        }
    }

    return $ids;
}

function collection_public_ids(array $listingIds): array
{
    $ids = collection_normalize_ids($listingIds, 100);
    if ($ids === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = weva_db()->prepare(
        "SELECT id FROM listings
         WHERE id IN ($placeholders) AND status = 'published'
           AND availability_status = 'available' AND deleted_at IS NULL"
    );
    $statement->execute($ids);
    $available = array_fill_keys(array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN)), true);

    return array_values(array_filter($ids, static fn (int $id): bool => isset($available[$id])));
}

function collection_favorite_ids(int $userId): array
{
    if ($userId < 1) {
        return [];
    }

    $delete = weva_db()->prepare(
        "DELETE FROM favorites
         WHERE user_id = ? AND listing_id NOT IN (
            SELECT id FROM listings
            WHERE status = 'published' AND availability_status = 'available' AND deleted_at IS NULL
         )"
    );
    $delete->execute([$userId]);

    $statement = weva_db()->prepare(
        'SELECT f.listing_id FROM favorites f
         INNER JOIN listings l ON l.id = f.listing_id
         WHERE f.user_id = ? AND l.status = ? AND l.availability_status = ? AND l.deleted_at IS NULL
         ORDER BY f.created_at DESC, f.listing_id DESC'
    );
    $statement->execute([$userId, 'published', 'available']);
    return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
}

function collection_favorite_listings(int $userId): array
{
    if ($userId < 1) {
        return [];
    }

    $statement = weva_db()->prepare(
        listing_select_sql()
        . " INNER JOIN favorites f ON f.listing_id = l.id AND f.user_id = ?
           WHERE l.status = 'published' AND l.availability_status = 'available'
             AND l.deleted_at IS NULL
           ORDER BY f.created_at DESC, f.listing_id DESC"
    );
    $statement->execute([$userId]);
    return $statement->fetchAll();
}

function collection_comparison_id(int $userId): int
{
    $statement = weva_db()->prepare(
        'SELECT id FROM comparisons WHERE user_id = ? ORDER BY updated_at DESC, id DESC LIMIT 1'
    );
    $statement->execute([$userId]);
    return (int) ($statement->fetchColumn() ?: 0);
}

function collection_comparison_ids(int $userId): array
{
    if ($userId < 1) {
        return [];
    }

    $comparisonId = collection_comparison_id($userId);
    if ($comparisonId < 1) {
        return [];
    }

    $statement = weva_db()->prepare(
        'SELECT listing_id FROM comparison_items WHERE comparison_id = ? ORDER BY sort_order, created_at, listing_id'
    );
    $statement->execute([$comparisonId]);
    $storedIds = array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    $availableIds = collection_public_ids($storedIds);

    if ($storedIds !== $availableIds) {
        collection_update_comparison($userId, $availableIds);
    }

    return $availableIds;
}

function collection_update_comparison(int $userId, array $listingIds): array
{
    if ($userId < 1) {
        throw new InvalidArgumentException('A signed-in account is required.');
    }
    $ids = collection_normalize_ids($listingIds, 4);
    if (count($ids) > 3) {
        throw new InvalidArgumentException('Compare up to three listings at a time.');
    }
    $ids = collection_public_ids($ids);

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $comparisonId = collection_comparison_id($userId);
        if ($comparisonId < 1) {
            $create = $pdo->prepare('INSERT INTO comparisons (user_id, title) VALUES (?, ?)');
            $create->execute([$userId, '']);
            $comparisonId = (int) $pdo->lastInsertId();
        }

        $delete = $pdo->prepare('DELETE FROM comparison_items WHERE comparison_id = ?');
        $delete->execute([$comparisonId]);

        $insert = $pdo->prepare(
            'INSERT INTO comparison_items (comparison_id, listing_id, sort_order) VALUES (?, ?, ?)'
        );
        foreach ($ids as $position => $listingId) {
            $insert->execute([$comparisonId, $listingId, $position]);
        }

        $update = $pdo->prepare('UPDATE comparisons SET updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $update->execute([$comparisonId]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }

    return $ids;
}

function collection_set_favorite(int $userId, int $listingId, bool $saved): void
{
    if ($userId < 1 || $listingId < 1) {
        throw new InvalidArgumentException('The favorite selection is invalid.');
    }

    if (!$saved) {
        $delete = weva_db()->prepare('DELETE FROM favorites WHERE user_id = ? AND listing_id = ?');
        $delete->execute([$userId, $listingId]);
        return;
    }

    if (!in_array($listingId, collection_public_ids([$listingId]), true)) {
        throw new InvalidArgumentException('This listing is no longer available.');
    }

    $driver = weva_db()->getAttribute(PDO::ATTR_DRIVER_NAME);
    $sql = $driver === 'sqlite'
        ? 'INSERT OR IGNORE INTO favorites (user_id, listing_id) VALUES (?, ?)'
        : 'INSERT IGNORE INTO favorites (user_id, listing_id) VALUES (?, ?)';
    $insert = weva_db()->prepare($sql);
    $insert->execute([$userId, $listingId]);
}

function collection_merge_browser_state(int $userId, array $favoriteIds, array $comparisonIds): array
{
    $pendingFavorites = collection_public_ids(collection_normalize_ids($favoriteIds, 100));
    foreach ($pendingFavorites as $listingId) {
        collection_set_favorite($userId, $listingId, true);
    }

    $pendingComparison = collection_public_ids(collection_normalize_ids($comparisonIds, 4));
    if (count($pendingComparison) > 3) {
        $pendingComparison = array_slice($pendingComparison, 0, 3);
    }
    $savedComparison = collection_comparison_ids($userId);
    $mergedComparison = array_slice(array_values(array_unique(array_merge($pendingComparison, $savedComparison))), 0, 3);
    if ($pendingComparison !== []) {
        $mergedComparison = collection_update_comparison($userId, $mergedComparison);
    }

    return [
        'favorites' => collection_favorite_ids($userId),
        'comparisons' => $mergedComparison,
    ];
}

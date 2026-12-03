<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

function listing_features(): array
{
    return [
        'balcony' => ['fr' => 'Balcon', 'en' => 'Balcony'],
        'parking' => ['fr' => 'Parking', 'en' => 'Parking'],
        'water' => ['fr' => 'Eau courante', 'en' => 'Running water'],
        'electricity' => ['fr' => 'Électricité', 'en' => 'Electricity'],
        'security' => ['fr' => 'Sécurité', 'en' => 'Security'],
        'internet' => ['fr' => 'Internet', 'en' => 'Internet'],
        'generator' => ['fr' => 'Groupe électrogène', 'en' => 'Generator'],
        'furnished' => ['fr' => 'Meublé', 'en' => 'Furnished'],
    ];
}

function listing_format_amount(int $amount, string $locale): string
{
    return number_format($amount, 0, $locale === 'fr' ? ',' : '.', $locale === 'fr' ? ' ' : ',');
}

function listing_period_label(string $period, string $locale): string
{
    return match ($period) {
        'night' => $locale === 'en' ? '/ night' : '/ nuit',
        'day' => $locale === 'en' ? '/ day' : '/ jour',
        'total' => $locale === 'en' ? 'total' : 'au total',
        default => $locale === 'en' ? '/ month' : '/ mois',
    };
}

function listing_location_label(array $listing): string
{
    $district = trim((string) ($listing['district'] ?? ''));
    $city = trim((string) ($listing['city'] ?? ''));
    return trim($district . ($district !== '' && $city !== '' ? ', ' : '') . $city);
}

function listing_status_label(array $listing, string $locale): string
{
    if (($listing['status'] ?? '') === 'draft') {
        return $locale === 'en' ? 'Draft' : 'Brouillon';
    }
    if (($listing['status'] ?? '') === 'hidden') {
        return $locale === 'en' ? 'Hidden' : 'Masquée';
    }
    if (($listing['availability_status'] ?? '') === 'rented') {
        return $locale === 'en' ? 'Rented' : 'Louée';
    }
    if (($listing['status'] ?? '') === 'published') {
        return $locale === 'en' ? 'Published' : 'Publiée';
    }
    return $locale === 'en' ? 'Available' : 'Disponible';
}

function listing_compare_value(array $listing, string $field, string $locale): string
{
    return match ($field) {
        'price' => listing_format_amount((int) $listing['price_amount'], $locale)
            . ' FCFA ' . listing_period_label((string) $listing['price_period'], $locale),
        'move_in' => listing_format_amount(
            (int) $listing['price_amount'] * (int) $listing['advance_months']
                + (int) $listing['deposit_amount'] + (int) $listing['agency_fee_amount']
                + (int) $listing['visit_fee_amount'],
            $locale
        ) . ' FCFA',
        'advance' => (int) $listing['advance_months'] > 0
            ? (int) $listing['advance_months'] . ' ' . ($locale === 'en' ? 'months' : 'mois')
            : '—',
        'area' => $listing['area_square_meters'] !== null ? (string) $listing['area_square_meters'] . ' m²' : '—',
        'rooms' => $listing['bedrooms'] !== null ? (int) $listing['bedrooms'] . ' ' . ($locale === 'en' ? 'bedrooms' : 'chambres') : '—',
        'bathrooms' => $listing['bathrooms'] !== null ? (int) $listing['bathrooms'] . ' ' . ($locale === 'en' ? 'bathrooms' : 'douches') : '—',
        'verification' => ($listing['verification_status'] ?? '') === 'verified'
            ? ($locale === 'en' ? 'Verified property' : 'Bien vérifié')
            : ($locale === 'en' ? 'Not verified' : 'Non vérifié'),
        'availability' => ($listing['availability_status'] ?? '') === 'available'
            ? ($locale === 'en' ? 'Available' : 'Disponible')
            : listing_status_label($listing, $locale),
        'location' => listing_location_label($listing),
        default => '—',
    };
}

function listing_categories(): array
{
    return weva_db()->query(
        'SELECT id, code, label_fr, label_en
         FROM listing_categories WHERE is_active = 1 ORDER BY sort_order, id'
    )->fetchAll();
}

function listing_types(?int $categoryId = null): array
{
    $sql = 'SELECT t.id, t.category_id, t.code, t.label_fr, t.label_en,
                   c.code AS category_code, c.label_fr AS category_label_fr,
                   c.label_en AS category_label_en
            FROM listing_types t
            INNER JOIN listing_categories c ON c.id = t.category_id
            WHERE t.is_active = 1 AND c.is_active = 1';
    $params = [];
    if ($categoryId !== null) {
        $sql .= ' AND t.category_id = ?';
        $params[] = $categoryId;
    }
    $sql .= ' ORDER BY t.sort_order, t.id';
    $statement = weva_db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function listing_type_by_code(string $code): ?array
{
    $statement = weva_db()->prepare(
        'SELECT t.id, t.code, t.category_id, c.code AS category_code
         FROM listing_types t
         INNER JOIN listing_categories c ON c.id = t.category_id
         WHERE t.code = ? AND t.is_active = 1 AND c.is_active = 1'
    );
    $statement->execute([$code]);
    $type = $statement->fetch();
    return is_array($type) ? $type : null;
}

function listing_select_sql(): string
{
    return 'SELECT l.id, l.owner_user_id, l.agent_user_id, l.category_id, l.listing_type_id,
                   l.location_id, l.title, l.description, l.price_amount, l.currency,
                   l.price_period, l.advance_months, l.deposit_amount, l.agency_fee_amount,
                   l.visit_fee_amount, l.status, l.verification_status, l.availability_status,
                   l.available_from, l.bedrooms, l.bathrooms, l.area_square_meters,
                   l.furnished, l.view_count, l.created_at, l.updated_at, l.published_at,
                   c.code AS category_code, c.label_fr AS category_label_fr,
                   c.label_en AS category_label_en,
                   t.code AS type_code, t.label_fr AS type_label_fr, t.label_en AS type_label_en,
                   loc.city, loc.district, loc.address_hint, loc.latitude, loc.longitude,
                   up.display_name AS owner_display_name, up.first_name AS owner_first_name,
                   up.last_name AS owner_last_name, owner.email_verified_at, owner.phone_verified_at,
                   owner_role.code AS owner_role_code,
                   (SELECT li.id FROM listing_images li
                    WHERE li.listing_id = l.id
                    ORDER BY li.is_cover DESC, li.sort_order, li.id LIMIT 1) AS cover_image_id
            FROM listings l
            INNER JOIN listing_categories c ON c.id = l.category_id
            LEFT JOIN listing_types t ON t.id = l.listing_type_id
            LEFT JOIN locations loc ON loc.id = l.location_id
            LEFT JOIN user_profiles up ON up.user_id = l.owner_user_id
            INNER JOIN users owner ON owner.id = l.owner_user_id
            LEFT JOIN roles owner_role ON owner_role.id = owner.role_id';
}

function listing_search(array $filters = [], int $limit = 60): array
{
    $where = [
        "l.status = 'published'",
        "l.availability_status = 'available'",
        'l.deleted_at IS NULL',
    ];
    $params = [];

    $query = trim((string) ($filters['q'] ?? ''));
    if ($query !== '') {
        $query = substr($query, 0, 120);
        $where[] = '(l.title LIKE ? OR l.description LIKE ? OR loc.city LIKE ? OR loc.district LIKE ?)';
        $pattern = '%' . $query . '%';
        array_push($params, $pattern, $pattern, $pattern, $pattern);
    }

    $category = (string) ($filters['category'] ?? '');
    if (preg_match('/^[a-z0-9-]{1,32}$/', $category) === 1) {
        $where[] = 'c.code = ?';
        $params[] = $category;
    }

    foreach (['min_price' => '>=', 'max_price' => '<='] as $key => $operator) {
        $value = $filters[$key] ?? null;
        if (is_string($value) && preg_match('/^\d{1,12}$/', $value) === 1) {
            $where[] = 'l.price_amount ' . $operator . ' ?';
            $params[] = (int) $value;
        } elseif (is_int($value) && $value >= 0) {
            $where[] = 'l.price_amount ' . $operator . ' ?';
            $params[] = $value;
        }
    }

    if (!empty($filters['verified'])) {
        $where[] = "l.verification_status = 'verified'";
    }

    $order = match ((string) ($filters['sort'] ?? 'recommended')) {
        'price-asc' => 'l.price_amount ASC, l.id DESC',
        'price-desc' => 'l.price_amount DESC, l.id DESC',
        'recent' => 'l.published_at DESC, l.id DESC',
        default => "CASE WHEN l.verification_status = 'verified' THEN 0 ELSE 1 END, l.published_at DESC, l.id DESC",
    };
    $limit = max(1, min(100, $limit));
    $sql = listing_select_sql()
        . ' WHERE ' . implode(' AND ', $where)
        . ' ORDER BY ' . $order
        . ' LIMIT ' . $limit;
    $statement = weva_db()->prepare($sql);
    $statement->execute($params);
    return $statement->fetchAll();
}

function listing_find_public(int $listingId, bool $incrementViews = false): ?array
{
    if ($listingId < 1) {
        return null;
    }
    if ($incrementViews) {
        $update = weva_db()->prepare(
            "UPDATE listings SET view_count = view_count + 1
             WHERE id = ? AND status = 'published' AND availability_status = 'available' AND deleted_at IS NULL"
        );
        $update->execute([$listingId]);
    }
    $statement = weva_db()->prepare(
        listing_select_sql()
        . " WHERE l.id = ? AND l.status = 'published' AND l.availability_status = 'available' AND l.deleted_at IS NULL"
    );
    $statement->execute([$listingId]);
    $listing = $statement->fetch();
    return is_array($listing) ? $listing : null;
}

function listing_find_public_many(array $listingIds): array
{
    $ids = [];
    foreach ($listingIds as $listingId) {
        $id = filter_var($listingId, FILTER_VALIDATE_INT);
        if ($id !== false && $id > 0 && !in_array($id, $ids, true)) {
            $ids[] = $id;
        }
    }
    $ids = array_slice($ids, 0, 3);
    if ($ids === []) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = weva_db()->prepare(
        listing_select_sql()
        . " WHERE l.id IN ($placeholders) AND l.status = 'published'
              AND l.availability_status = 'available' AND l.deleted_at IS NULL"
    );
    $statement->execute($ids);
    $found = [];
    foreach ($statement->fetchAll() as $listing) {
        $found[(int) $listing['id']] = $listing;
    }

    $ordered = [];
    foreach ($ids as $id) {
        if (isset($found[$id])) {
            $ordered[] = $found[$id];
        }
    }
    return $ordered;
}

function listing_can_manage(int $listingId, int $userId): bool
{
    if ($listingId < 1 || $userId < 1) {
        return false;
    }
    $statement = weva_db()->prepare(
        'SELECT 1 FROM listings
         WHERE id = ? AND deleted_at IS NULL AND (owner_user_id = ? OR agent_user_id = ?)'
    );
    $statement->execute([$listingId, $userId, $userId]);
    return $statement->fetchColumn() !== false;
}

function listing_find_managed(int $listingId, int $userId): ?array
{
    if (!listing_can_manage($listingId, $userId)) {
        return null;
    }
    $statement = weva_db()->prepare(
        listing_select_sql() . ' WHERE l.id = ? AND l.deleted_at IS NULL'
    );
    $statement->execute([$listingId]);
    $listing = $statement->fetch();
    return is_array($listing) ? $listing : null;
}

function listing_manager_list(int $userId): array
{
    $statement = weva_db()->prepare(
        listing_select_sql()
        . ' WHERE l.deleted_at IS NULL AND (l.owner_user_id = ? OR l.agent_user_id = ?)
           ORDER BY l.updated_at DESC, l.id DESC'
    );
    $statement->execute([$userId, $userId]);
    return $statement->fetchAll();
}

function listing_reset_verification(PDO $pdo, int $listingId): void
{
    $count = $pdo->prepare('SELECT COUNT(*) FROM listing_documents WHERE listing_id = ?');
    $count->execute([$listingId]);
    $hasDocuments = (int) $count->fetchColumn() > 0;
    $status = $hasDocuments ? 'pending' : 'unverified';
    $pdo->prepare('UPDATE listings SET verification_status = ? WHERE id = ?')->execute([$status, $listingId]);
    if (!$hasDocuments) {
        return;
    }
    $pdo->prepare("UPDATE listing_documents SET status = 'pending' WHERE listing_id = ?")->execute([$listingId]);
    $record = $pdo->prepare(
        "SELECT id FROM verification_records
         WHERE listing_id = ? AND verification_type = 'listing_documents'
         ORDER BY submitted_at DESC, id DESC LIMIT 1"
    );
    $record->execute([$listingId]);
    $recordId = $record->fetchColumn();
    if ($recordId === false) {
        $pdo->prepare(
            "INSERT INTO verification_records (listing_id, verification_type, status)
             VALUES (?, 'listing_documents', 'pending')"
        )->execute([$listingId]);
        return;
    }
    $pdo->prepare(
        "UPDATE verification_records
         SET status = 'pending', reviewed_by_user_id = NULL, reviewed_at = NULL,
             review_note = '', updated_at = CURRENT_TIMESTAMP
         WHERE id = ?"
    )->execute([(int) $recordId]);
}

function listing_admin_review_list(): array
{
    return weva_db()->query(
        listing_select_sql()
        . " WHERE l.deleted_at IS NULL
            AND l.verification_status IN ('pending', 'rejected')
            AND EXISTS (
                SELECT 1 FROM listing_documents d
                WHERE d.listing_id = l.id AND d.status IN ('pending', 'rejected')
            )
           ORDER BY l.updated_at DESC, l.id DESC LIMIT 100"
    )->fetchAll();
}

function listing_admin_all(string $search = '', string $status = '', int $limit = 100): array
{
    $where = ['l.deleted_at IS NULL'];
    $params = [];
    $search = trim(substr($search, 0, 120));
    if ($search !== '') {
        $where[] = '(l.title LIKE ? OR loc.city LIKE ? OR loc.district LIKE ? OR up.display_name LIKE ? OR owner.email LIKE ?)';
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    if (in_array($status, ['draft', 'published', 'hidden'], true)) {
        $where[] = 'l.status = ?';
        $params[] = $status;
    }
    $limit = max(1, min(200, $limit));
    $statement = weva_db()->prepare(
        listing_select_sql()
        . ' WHERE ' . implode(' AND ', $where)
        . ' ORDER BY l.updated_at DESC, l.id DESC LIMIT ' . $limit
    );
    $statement->execute($params);
    return $statement->fetchAll();
}

function listing_admin_counts(): array
{
    $row = weva_db()->query(
        "SELECT SUM(CASE WHEN deleted_at IS NULL THEN 1 ELSE 0 END) AS total,
                SUM(CASE WHEN status = 'published' AND deleted_at IS NULL THEN 1 ELSE 0 END) AS published,
                SUM(CASE WHEN verification_status = 'pending' AND deleted_at IS NULL THEN 1 ELSE 0 END) AS pending,
                SUM(CASE WHEN verification_status = 'verified' AND deleted_at IS NULL THEN 1 ELSE 0 END) AS verified
         FROM listings"
    )->fetch();
    return [
        'total' => (int) ($row['total'] ?? 0),
        'published' => (int) ($row['published'] ?? 0),
        'pending' => (int) ($row['pending'] ?? 0),
        'verified' => (int) ($row['verified'] ?? 0),
    ];
}

function listing_images(int $listingId): array
{
    $statement = weva_db()->prepare(
        'SELECT id, file_path, alt_text_fr, alt_text_en, mime_type, file_size_bytes,
                sort_order, is_cover
         FROM listing_images WHERE listing_id = ? ORDER BY is_cover DESC, sort_order, id'
    );
    $statement->execute([$listingId]);
    return $statement->fetchAll();
}

function listing_documents(int $listingId): array
{
    $statement = weva_db()->prepare(
        'SELECT id, original_name, mime_type, file_size_bytes, status, created_at
         FROM listing_documents WHERE listing_id = ? ORDER BY created_at DESC, id DESC'
    );
    $statement->execute([$listingId]);
    return $statement->fetchAll();
}

function listing_count_by_status(int $userId): array
{
    $statement = weva_db()->prepare(
        'SELECT status, availability_status, COUNT(*) AS total
         FROM listings WHERE deleted_at IS NULL AND (owner_user_id = ? OR agent_user_id = ?)
         GROUP BY status, availability_status'
    );
    $statement->execute([$userId, $userId]);
    $counts = ['total' => 0, 'available' => 0, 'draft' => 0, 'hidden' => 0, 'rented' => 0];
    foreach ($statement->fetchAll() as $row) {
        $total = (int) $row['total'];
        $counts['total'] += $total;
        if ($row['status'] === 'draft') {
            $counts['draft'] += $total;
        } elseif ($row['status'] === 'hidden') {
            $counts['hidden'] += $total;
        }
        if ($row['status'] === 'published' && $row['availability_status'] === 'available') {
            $counts['available'] += $total;
        }
        if ($row['availability_status'] === 'rented') {
            $counts['rented'] += $total;
        }
    }
    return $counts;
}

function listing_create_draft(array $user, string $typeCode): int
{
    $type = listing_type_by_code($typeCode);
    if ($type === null) {
        throw new InvalidArgumentException('Choose an available listing type.');
    }
    $userId = (int) ($user['id'] ?? 0);
    $role = (string) ($user['role_code'] ?? '');
    if ($userId < 1 || !in_array($role, ['owner', 'agent'], true)) {
        throw new RuntimeException('Only owners and agents can create listings.');
    }

    $statement = weva_db()->prepare(
        'INSERT INTO listings
            (owner_user_id, agent_user_id, category_id, listing_type_id, title, description, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $statement->execute([
        $userId,
        $role === 'agent' ? $userId : null,
        (int) $type['category_id'],
        (int) $type['id'],
        '',
        '',
        'draft',
    ]);
    return (int) weva_db()->lastInsertId();
}

function listing_update_location(int $listingId, int $userId, array $input): void
{
    if (!listing_can_manage($listingId, $userId)) {
        throw new RuntimeException('Listing access was not found.');
    }
    $city = trim((string) ($input['city'] ?? ''));
    $district = trim((string) ($input['district'] ?? ''));
    $address = trim((string) ($input['address_hint'] ?? ''));
    if ($city === '' || strlen($city) > 120 || $district === '' || strlen($district) > 120 || strlen($address) > 255) {
        throw new InvalidArgumentException('Enter a valid city, neighbourhood, and optional landmark.');
    }

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
    $statement = $pdo->prepare('SELECT location_id FROM listings WHERE id = ? AND deleted_at IS NULL');
    $statement->execute([$listingId]);
    $locationId = $statement->fetchColumn();
    if ($locationId === false || $locationId === null) {
        $insert = $pdo->prepare(
            'INSERT INTO locations (country_code, country_name, city, district, address_hint)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute(['CM', 'Cameroun', $city, $district, $address]);
        $locationId = (int) $pdo->lastInsertId();
        $update = $pdo->prepare(
            'UPDATE listings SET location_id = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?'
        );
        $update->execute([$locationId, $listingId]);
    } else {
        $updateLocation = $pdo->prepare(
            'UPDATE locations SET country_code = ?, country_name = ?, city = ?, district = ?, address_hint = ?
             WHERE id = ?'
        );
        $updateLocation->execute(['CM', 'Cameroun', $city, $district, $address, (int) $locationId]);
        $pdo->prepare('UPDATE listings SET updated_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$listingId]);
    }
    listing_reset_verification($pdo, $listingId);
    $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function listing_optional_integer(array $input, string $field, int $max): ?int
{
    $value = trim((string) ($input[$field] ?? ''));
    if ($value === '') {
        return null;
    }
    if (preg_match('/^\d{1,9}$/', $value) !== 1 || (int) $value > $max) {
        throw new InvalidArgumentException('One of the numeric listing values is invalid.');
    }
    return (int) $value;
}

function listing_money_value(array $input, string $field, bool $required = false): int
{
    $value = trim((string) ($input[$field] ?? ''));
    if ($value === '' && !$required) {
        return 0;
    }
    if (preg_match('/^\d{1,12}$/', $value) !== 1) {
        throw new InvalidArgumentException('Enter valid amounts in FCFA without separators.');
    }
    $amount = (int) $value;
    if (($required && $amount < 1) || $amount > 999999999999) {
        throw new InvalidArgumentException('The price is outside the supported range.');
    }
    return $amount;
}

function listing_update_details(int $listingId, int $userId, array $input): void
{
    if (!listing_can_manage($listingId, $userId)) {
        throw new RuntimeException('Listing access was not found.');
    }
    $title = trim((string) ($input['title'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $type = listing_type_by_code((string) ($input['type_code'] ?? ''));
    $period = (string) ($input['price_period'] ?? 'month');
    if ($type === null || strlen($title) < 4 || strlen($title) > 200
        || $description === '' || strlen($description) > 5000
        || !in_array($period, ['month', 'night', 'day', 'total'], true)
    ) {
        throw new InvalidArgumentException('Check the listing type, title, description, and price period.');
    }

    $price = listing_money_value($input, 'price_amount', true);
    $deposit = listing_money_value($input, 'deposit_amount');
    $agencyFee = listing_money_value($input, 'agency_fee_amount');
    $visitFee = listing_money_value($input, 'visit_fee_amount');
    $advanceMonths = listing_optional_integer($input, 'advance_months', 24) ?? 0;
    $bedrooms = listing_optional_integer($input, 'bedrooms', 50);
    $bathrooms = listing_optional_integer($input, 'bathrooms', 50);
    $areaInput = trim((string) ($input['area_square_meters'] ?? ''));
    $area = null;
    if ($areaInput !== '') {
        if (!is_numeric($areaInput) || (float) $areaInput <= 0 || (float) $areaInput > 100000) {
            throw new InvalidArgumentException('Enter a valid area in square metres.');
        }
        $area = round((float) $areaInput, 2);
    }
    $availableFrom = trim((string) ($input['available_from'] ?? ''));
    if ($availableFrom !== '') {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $availableFrom);
        if (!$date || $date->format('Y-m-d') !== $availableFrom) {
            throw new InvalidArgumentException('Choose a valid availability date.');
        }
    } else {
        $availableFrom = null;
    }
    $furnished = isset($input['furnished']) && (string) $input['furnished'] === '1' ? 1 : 0;
    $selectedFeatures = $input['features'] ?? [];
    if (!is_array($selectedFeatures)) {
        throw new InvalidArgumentException('Choose listing features from the available options.');
    }
    $featureCatalog = listing_features();
    $selectedFeatures = array_values(array_unique(array_filter(
        array_map(static fn ($code): string => is_string($code) ? $code : '', $selectedFeatures),
        static fn (string $code): bool => isset($featureCatalog[$code]) && $code !== 'furnished'
    )));
    if ($furnished === 1 && !in_array('furnished', $selectedFeatures, true)) {
        $selectedFeatures[] = 'furnished';
    }

    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare(
            'UPDATE listings
             SET category_id = ?, listing_type_id = ?, title = ?, description = ?,
                 price_amount = ?, currency = ?, price_period = ?, advance_months = ?,
                 deposit_amount = ?, agency_fee_amount = ?, visit_fee_amount = ?,
                 available_from = ?, bedrooms = ?, bathrooms = ?, area_square_meters = ?,
                 furnished = ?, verification_status = CASE
                    WHEN EXISTS (SELECT 1 FROM listing_documents d WHERE d.listing_id = listings.id)
                    THEN ? ELSE ? END,
                 updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL'
        );
        $update->execute([
            (int) $type['category_id'],
            (int) $type['id'],
            $title,
            $description,
            $price,
            'XAF',
            $period,
            $advanceMonths,
            $deposit,
            $agencyFee,
            $visitFee,
            $availableFrom,
            $bedrooms,
            $bathrooms,
            $area,
            $furnished,
            'pending',
            'unverified',
            $listingId,
        ]);
        $pdo->prepare('DELETE FROM listing_amenities WHERE listing_id = ?')->execute([$listingId]);
        $insertFeature = $pdo->prepare(
            'INSERT INTO listing_amenities (listing_id, amenity_code, label_fr, label_en) VALUES (?, ?, ?, ?)'
        );
        foreach ($selectedFeatures as $code) {
            $insertFeature->execute([$listingId, $code, $featureCatalog[$code]['fr'], $featureCatalog[$code]['en']]);
        }
        listing_reset_verification($pdo, $listingId);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function listing_publish(int $listingId, int $userId): void
{
    $listing = listing_find_managed($listingId, $userId);
    if ($listing === null) {
        throw new RuntimeException('Listing access was not found.');
    }
    $imageCount = weva_db()->prepare('SELECT COUNT(*) FROM listing_images WHERE listing_id = ?');
    $imageCount->execute([$listingId]);
    if ($listing['location_id'] === null || trim((string) $listing['title']) === ''
        || (int) $listing['price_amount'] < 1 || (int) $imageCount->fetchColumn() < 1
    ) {
        throw new InvalidArgumentException('Add the location, a valid price, listing details, and at least one photo before publishing.');
    }

    $update = weva_db()->prepare(
        "UPDATE listings
         SET status = 'published', availability_status = 'available',
             verification_status = CASE WHEN EXISTS (
                SELECT 1 FROM listing_documents d WHERE d.listing_id = listings.id
             ) THEN verification_status ELSE 'unverified' END,
             published_at = COALESCE(published_at, CURRENT_TIMESTAMP), updated_at = CURRENT_TIMESTAMP
         WHERE id = ? AND deleted_at IS NULL"
    );
    $update->execute([$listingId]);
}

function listing_set_state(int $listingId, int $userId, string $state): void
{
    if (!listing_can_manage($listingId, $userId)) {
        throw new RuntimeException('Listing access was not found.');
    }
    if ($state === 'published') {
        listing_publish($listingId, $userId);
        return;
    }

    $changes = match ($state) {
        'hidden' => ['status' => 'hidden'],
        'rented' => ['availability_status' => 'rented'],
        'available' => ['availability_status' => 'available'],
        default => throw new InvalidArgumentException('Choose a supported listing status.'),
    };
    $set = [];
    $values = [];
    foreach ($changes as $column => $value) {
        $set[] = $column . ' = ?';
        $values[] = $value;
    }
    $set[] = 'updated_at = CURRENT_TIMESTAMP';
    $values[] = $listingId;
    $statement = weva_db()->prepare(
        'UPDATE listings SET ' . implode(', ', $set) . ' WHERE id = ? AND deleted_at IS NULL'
    );
    $statement->execute($values);
}

function listing_soft_delete(int $listingId, int $userId): void
{
    if (!listing_can_manage($listingId, $userId)) {
        throw new RuntimeException('Listing access was not found.');
    }
    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        $files = $pdo->prepare(
            'SELECT file_path FROM listing_images WHERE listing_id = ?
             UNION ALL SELECT file_path FROM listing_documents WHERE listing_id = ?
             UNION ALL SELECT file_path FROM listing_videos WHERE listing_id = ?'
        );
        $files->execute([$listingId, $listingId, $listingId]);
        $paths = $files->fetchAll(PDO::FETCH_COLUMN);
        $statement = $pdo->prepare(
            "UPDATE listings SET status = 'deleted', deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$listingId]);
        $pdo->prepare('DELETE FROM listing_images WHERE listing_id = ?')->execute([$listingId]);
        $pdo->prepare('DELETE FROM listing_documents WHERE listing_id = ?')->execute([$listingId]);
        $pdo->prepare('DELETE FROM listing_videos WHERE listing_id = ?')->execute([$listingId]);
        $pdo->commit();
        if (function_exists('listing_private_file_path')) {
            foreach ($paths as $relativePath) {
                $path = listing_private_file_path((string) $relativePath);
                if ($path !== null) {
                    @unlink($path);
                }
            }
        }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function listing_admin_review(int $listingId, int $adminId, string $decision, string $note = ''): void
{
    if (!in_array($decision, ['approved', 'rejected'], true) || $listingId < 1 || $adminId < 1) {
        throw new InvalidArgumentException('Choose a valid verification decision.');
    }
    if (strlen($note) > 1000) {
        throw new InvalidArgumentException('The verification note is too long.');
    }
    $pdo = weva_db();
    $pdo->beginTransaction();
    try {
        weva_admin_require_actor($pdo, $adminId);
        $documents = $pdo->prepare(
            "SELECT COUNT(*) FROM listing_documents
             WHERE listing_id = ? AND status IN ('pending', 'rejected')"
        );
        $documents->execute([$listingId]);
        if ((int) $documents->fetchColumn() < 1) {
            throw new InvalidArgumentException('A listing needs a submitted ownership document before it can be reviewed.');
        }
        $updateListing = $pdo->prepare(
            'UPDATE listings SET verification_status = ?, updated_at = CURRENT_TIMESTAMP
             WHERE id = ? AND deleted_at IS NULL'
        );
        $updateListing->execute([$decision === 'approved' ? 'verified' : 'rejected', $listingId]);
        if ($updateListing->rowCount() !== 1) {
            throw new RuntimeException('Listing access was not found.');
        }
        $updateDocuments = $pdo->prepare(
            'UPDATE listing_documents SET status = ? WHERE listing_id = ? AND status IN (?, ?)'
        );
        $updateDocuments->execute([$decision, $listingId, 'pending', 'rejected']);

        $record = $pdo->prepare(
            "SELECT id FROM verification_records
             WHERE listing_id = ? AND verification_type = 'listing_documents'
             ORDER BY submitted_at DESC, id DESC LIMIT 1"
        );
        $record->execute([$listingId]);
        $recordId = $record->fetchColumn();
        if ($recordId === false) {
            $insert = $pdo->prepare(
                "INSERT INTO verification_records
                    (listing_id, verification_type, status, reviewed_by_user_id, reviewed_at, review_note)
                 VALUES (?, 'listing_documents', ?, ?, CURRENT_TIMESTAMP, ?)"
            );
            $insert->execute([$listingId, $decision, $adminId, substr($note, 0, 1000)]);
        } else {
            $updateRecord = $pdo->prepare(
                'UPDATE verification_records
                 SET status = ?, reviewed_by_user_id = ?, reviewed_at = CURRENT_TIMESTAMP,
                     review_note = ?, updated_at = CURRENT_TIMESTAMP
                 WHERE id = ?'
            );
            $updateRecord->execute([$decision, $adminId, substr($note, 0, 1000), (int) $recordId]);
        }
        weva_admin_write_log(
            $pdo,
            $adminId,
            $decision === 'approved' ? 'listing_verification_approved' : 'listing_verification_rejected',
            'listing',
            $listingId,
            $decision === 'approved' ? 'Property documents approved' : 'Property documents rejected',
            ['decision' => $decision, 'note' => trim($note)]
        );
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function listing_page_url(string $page, int $listingId, string $locale = 'fr', bool $isAdmin = false): string
{
    $locale = $locale === 'en' ? 'en' : 'fr';
    $prefix = base_url(($isAdmin ? 'admin/' : '') . $locale . '/');
    return $prefix . '?p=' . rawurlencode($page) . '&id=' . $listingId;
}

function listing_handle_post(string $page, string $locale, ?array $user, bool $isAdmin = false): void
{
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
        return;
    }
    $action = $_POST['_listing_action'] ?? null;
    if (!is_string($action) || $action === '') {
        return;
    }
    if (!function_exists('auth_csrf_is_valid') || !auth_csrf_is_valid()) {
        if (function_exists('auth_flash_set')) {
            auth_flash_set('listing_csrf');
        }
        auth_redirect_to_page($page, $locale, $isAdmin);
    }
    if ($user === null) {
        auth_flash_set('auth_required');
        auth_redirect_to_page('login', $locale);
    }

    $userId = (int) ($user['id'] ?? 0);
    $id = filter_var($_POST['listing_id'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $listingId = $id === false || $id === null ? 0 : (int) $id;
    try {
        if ($isAdmin) {
            if ((string) ($user['role_code'] ?? '') !== 'admin' || $action !== 'review_verification') {
                throw new RuntimeException('This action is not available.');
            }
            $decisionInput = $_POST['decision'] ?? null;
            $noteInput = $_POST['review_note'] ?? '';
            if (!is_string($decisionInput) || !is_string($noteInput)) {
                throw new InvalidArgumentException('The verification decision is invalid.');
            }
            $decision = $decisionInput;
            listing_admin_review($listingId, $userId, $decision, $noteInput);
            auth_flash_set($decision === 'approved' ? 'listing_verified' : 'listing_verification_rejected');
            auth_redirect_to_page('verifications', $locale, true);
        }

        if (!in_array((string) ($user['role_code'] ?? ''), ['owner', 'agent'], true)) {
            throw new RuntimeException('Only owners and agents can manage listings.');
        }

        if ($action === 'create') {
            $listingId = listing_create_draft($user, (string) ($_POST['type_code'] ?? ''));
            auth_flash_set('listing_draft_created');
            auth_redirect_to_page('publish-location', $locale, false, ['id' => $listingId]);
        }

        if (!listing_can_manage($listingId, $userId)) {
            throw new RuntimeException('Listing access was not found.');
        }

        switch ($action) {
            case 'save_location':
                listing_update_location($listingId, $userId, $_POST);
                auth_flash_set('listing_saved');
                auth_redirect_to_page('publish-details', $locale, false, ['id' => $listingId]);
            case 'save_details':
                listing_update_details($listingId, $userId, $_POST);
                auth_flash_set('listing_saved');
                auth_redirect_to_page('publish-photos', $locale, false, ['id' => $listingId]);
            case 'upload_photos':
                listing_upload_photos($listingId, $userId, $_FILES['photos'] ?? []);
                auth_flash_set('listing_photos_saved');
                auth_redirect_to_page('publish-photos', $locale, false, ['id' => $listingId]);
            case 'remove_photo':
                listing_remove_photo($listingId, $userId, (int) ($_POST['photo_id'] ?? 0));
                auth_flash_set('listing_photos_saved');
                auth_redirect_to_page($page === 'edit-listing' ? 'edit-listing' : 'publish-photos', $locale, false, ['id' => $listingId]);
            case 'upload_documents':
                listing_upload_documents($listingId, $userId, $_FILES['documents'] ?? []);
                auth_flash_set('listing_documents_saved');
                auth_redirect_to_page('publish-documents', $locale, false, ['id' => $listingId]);
            case 'update_listing':
                listing_update_location($listingId, $userId, $_POST);
                listing_update_details($listingId, $userId, $_POST);
                auth_flash_set('listing_saved');
                auth_redirect_to_page('edit-listing', $locale, false, ['id' => $listingId]);
            case 'publish':
                listing_publish($listingId, $userId);
                auth_flash_set('listing_published');
                auth_redirect_to_page('owner-listings', $locale);
            case 'set_state':
                $state = (string) ($_POST['state'] ?? '');
                listing_set_state($listingId, $userId, $state);
                auth_flash_set(match ($state) {
                    'hidden' => 'listing_hidden',
                    'rented' => 'listing_rented',
                    'available' => 'listing_available',
                    default => 'listing_published',
                });
                auth_redirect_to_page('owner-listings', $locale);
            case 'delete':
                listing_soft_delete($listingId, $userId);
                auth_flash_set('listing_deleted');
                auth_redirect_to_page('owner-listings', $locale);
            default:
                throw new InvalidArgumentException('Unknown listing action.');
        }
    } catch (InvalidArgumentException $error) {
        auth_flash_set('listing_invalid');
        auth_redirect_to_page($page, $locale, false, $listingId > 0 ? ['id' => $listingId] : []);
    } catch (Throwable $error) {
        error_log('WEVA listing action failed: ' . $error->getMessage());
        auth_flash_set('listing_failed');
        auth_redirect_to_page($page, $locale, $isAdmin, $listingId > 0 ? ['id' => $listingId] : []);
    }
}


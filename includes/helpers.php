<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $key): string
{
    global $copy;
    $value = $copy;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $key;
        }
        $value = $value[$part];
    }

    return is_string($value) ? $value : $key;
}

function app_base_path(): string
{
    static $basePath = null;
    if ($basePath !== null) {
        return $basePath;
    }

    $projectRoot = realpath(__DIR__ . '/..');
    $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    if ($projectRoot !== false && $documentRoot !== false) {
        $projectPath = rtrim(str_replace('\\', '/', $projectRoot), '/');
        $documentPath = rtrim(str_replace('\\', '/', $documentRoot), '/');

        if (strcasecmp($projectPath, $documentPath) === 0) {
            return $basePath = '';
        }

        $documentPrefix = rtrim($documentPath, '/') . '/';
        if (strncasecmp($projectPath, $documentPrefix, strlen($documentPrefix)) === 0) {
            return $basePath = '/' . trim(substr($projectPath, strlen($documentPrefix)), '/');
        }
    }

    $scriptName = str_replace('\\', '/', (string) (parse_url((string) ($_SERVER['SCRIPT_NAME'] ?? ''), PHP_URL_PATH) ?? ''));
    foreach ([
        '/admin/fr/index.php', '/admin/en/index.php', '/admin/login.php', '/admin/index.php',
        '/fr/index.php', '/en/index.php', '/index.php',
    ] as $suffix) {
        if (strlen($scriptName) >= strlen($suffix) && strcasecmp(substr($scriptName, -strlen($suffix)), $suffix) === 0) {
            $prefix = substr($scriptName, 0, -strlen($suffix));
            $prefix = trim($prefix, '/');
            return $basePath = $prefix === '' ? '' : '/' . $prefix;
        }
    }

    return $basePath = '';
}

function base_url(string $path = ''): string
{
    $path = ltrim($path, '/');
    $basePath = app_base_path();
    return $basePath . ($path === '' ? '/' : '/' . $path);
}

function page_url(string $page, ?string $language = null): string
{
    global $locale, $isAdmin;
    $language ??= $locale;
    $prefix = base_url(($isAdmin ? 'admin/' : '') . $language . '/');
    return $prefix . '?p=' . rawurlencode($page);
}

function switch_language_url(string $language): string
{
    global $page, $isAdmin;
    $prefix = base_url(($isAdmin ? 'admin/' : '') . $language . '/');
    return $prefix . '?p=' . rawurlencode($page);
}

function asset(string $path): string
{
    return base_url('assets/' . ltrim($path, '/'));
}

function localized(array $values): string
{
    global $locale;
    return (string) ($values[$locale] ?? $values['fr'] ?? '');
}

function icon(string $name, string $extra = ''): string
{
    return '<i class="bi bi-' . e($name) . ($extra !== '' ? ' ' . e($extra) : '') . '" aria-hidden="true"></i>';
}

function listing_card(array $listing, bool $showCompare = true, bool $manage = false): void
{
    global $locale, $collectionFavoriteIds, $collectionComparisonIds;
    $title = (string) ($listing['title'] ?? '');
    $categoryCode = (string) ($listing['category_code'] ?? '');
    $category = t('categories.' . $categoryCode);
    $listingId = (int) ($listing['id'] ?? 0);
    $isFavorite = in_array($listingId, $collectionFavoriteIds ?? [], true);
    $isCompared = in_array($listingId, $collectionComparisonIds ?? [], true);
    $detailUrl = function_exists('listing_page_url')
        ? listing_page_url('listing', $listingId, $locale)
        : page_url('listing');
    $imageId = (int) ($listing['cover_image_id'] ?? 0);
    $imageUrl = $imageId > 0 && function_exists('listing_media_url')
        ? listing_media_url($imageId, $manage)
        : asset('images/listing-apartment.svg');
    $city = trim((string) ($listing['city'] ?? ''));
    $district = trim((string) ($listing['district'] ?? ''));
    $location = trim($district . ($district !== '' && $city !== '' ? ', ' : '') . $city);
    $amount = number_format(
        (int) ($listing['price_amount'] ?? 0),
        0,
        $locale === 'fr' ? ',' : '.',
        $locale === 'fr' ? ' ' : ','
    );
    $period = match ((string) ($listing['price_period'] ?? 'month')) {
        'night' => $locale === 'en' ? '/ night' : '/ nuit',
        'day' => $locale === 'en' ? '/ day' : '/ jour',
        'total' => $locale === 'en' ? 'total' : 'au total',
        default => $locale === 'en' ? '/ month' : '/ mois',
    };
    $verified = ($listing['verification_status'] ?? '') === 'verified';
    $searchText = strtolower($title . ' ' . $location . ' ' . (string) ($listing['description'] ?? ''));
    ?>
    <article class="listing-card" data-listing-card data-category="<?= e($categoryCode) ?>" data-price="<?= (int) ($listing['price_amount'] ?? 0) ?>" data-availability="<?= e((string) ($listing['availability_status'] ?? 'available')) ?>" data-verified="<?= $verified ? 'true' : 'false' ?>" data-search="<?= e($searchText) ?>">
        <div class="listing-card__photo">
            <a class="photo-link" href="<?= e($detailUrl) ?>" aria-label="<?= e(t('actions.viewListing')) ?>: <?= e($title) ?>">
                <img src="<?= e($imageUrl) ?>" alt="<?= e($title) ?>" loading="lazy">
            </a>
            <?php if ($verified): ?><span class="photo-badge"><?= icon('patch-check-fill') ?> <?= e(t('labels.propertyVerified')) ?></span><?php endif; ?>
            <button class="icon-button favorite-button" type="button" data-favorite="<?= $listingId ?>" data-favorite-add-label="<?= e(t('actions.favorite')) ?>" data-favorite-remove-label="<?= e(t('actions.removeFavorite')) ?>" aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>" aria-label="<?= e($isFavorite ? t('actions.removeFavorite') : t('actions.favorite')) ?>"><?= icon('heart') ?></button>
            <?php if ($showCompare): ?><label class="compare-chip"><input type="checkbox" data-compare="<?= $listingId ?>" <?= $isCompared ? 'checked' : '' ?>> <span><?= e(t('actions.compare')) ?></span></label><?php endif; ?>
        </div>
        <div class="listing-card__body">
            <div class="listing-card__eyebrow"><span class="category-dot category-dot--<?= e($categoryCode) ?>"></span><?= e($category) ?></div>
            <h3><a href="<?= e($detailUrl) ?>"><?= e($title) ?></a></h3>
            <p class="listing-card__location"><?= icon('geo-alt') ?> <?= e($location) ?></p>
            <div class="listing-card__facts">
                <?php if ($listing['bedrooms'] !== null): ?><span><?= icon('door-open') ?> <?= (int) $listing['bedrooms'] ?> <?= e($locale === 'en' ? 'beds' : 'ch.') ?></span><?php endif; ?>
                <?php if ($listing['bathrooms'] !== null): ?><span><?= icon('droplet') ?> <?= (int) $listing['bathrooms'] ?> <?= e($locale === 'en' ? 'baths' : 'douches') ?></span><?php endif; ?>
                <?php if ($listing['area_square_meters'] !== null): ?><span><?= icon('arrows-angle-expand') ?> <?= e((string) $listing['area_square_meters']) ?> m²</span><?php endif; ?>
            </div>
            <p class="listing-card__price"><strong><?= e($amount) ?> FCFA</strong> <span><?= e($period) ?></span></p>
            <div class="listing-card__trust">
                <?php if ($verified): ?><span class="verified-pill"><?= icon('patch-check-fill') ?> <?= e(t('labels.propertyVerified')) ?></span><?php endif; ?>
                <span><?= icon('check-circle') ?> <?= e(t('labels.available')) ?></span>
            </div>
        </div>
    </article>
    <?php
}

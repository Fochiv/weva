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

function listing_card(array $listing, bool $showCompare = true): void
{
    $title = localized($listing['title']);
    $category = t('categories.' . $listing['category']);
    $detailUrl = page_url('listing');
    ?>
    <article class="listing-card" data-listing-card data-category="<?= e($listing['category']) ?>" data-price="<?= e(preg_replace('/\D+/', '', $listing['price'])) ?>" data-availability="confirmed" data-verified="true" data-search="<?= e(strtolower($title . ' ' . $listing['location']['fr'] . ' ' . $listing['location']['en'])) ?>">
        <div class="listing-card__photo">
            <a class="photo-link" href="<?= e($detailUrl) ?>" aria-label="<?= e(t('actions.viewListing')) ?>: <?= e($title) ?>">
                <img src="<?= e(asset('images/' . $listing['image'])) ?>" alt="<?= e($title) ?>" loading="lazy">
            </a>
            <?php if ($listing['tour']): ?><span class="photo-badge"><?= icon('badge-vr') ?> <?= e(t('labels.tour360')) ?></span><?php endif; ?>
            <button class="icon-button favorite-button" type="button" data-favorite="<?= e($listing['id']) ?>" aria-pressed="false" aria-label="<?= e(t('actions.favorite')) ?>"><?= icon('heart') ?></button>
            <?php if ($showCompare): ?><label class="compare-chip"><input type="checkbox" data-compare="<?= e($listing['id']) ?>"> <span><?= e(t('actions.compare')) ?></span></label><?php endif; ?>
        </div>
        <div class="listing-card__body">
            <div class="listing-card__eyebrow"><span class="category-dot category-dot--<?= e($listing['category']) ?>"></span><?= e($category) ?></div>
            <h3><a href="<?= e($detailUrl) ?>"><?= e($title) ?></a></h3>
            <p class="listing-card__location"><?= icon('geo-alt') ?> <?= e(localized($listing['location'])) ?></p>
            <div class="listing-card__facts"><span><?= icon('door-open') ?> <?= e(localized($listing['rooms'])) ?></span><span><?= icon('droplet') ?> <?= e(localized($listing['bathrooms'])) ?></span><span><?= icon('arrows-angle-expand') ?> <?= e($listing['area']) ?> m²</span></div>
            <p class="listing-card__price"><strong><?= e($listing['price']) ?></strong> <span><?= e(localized($listing['period'])) ?></span></p>
            <div class="listing-card__trust"><span class="verified-pill"><?= icon('patch-check-fill') ?> <?= e(t('labels.verified')) ?></span><span><?= icon('arrow-repeat') ?> <?= e(localized($listing['freshness'])) ?></span></div>
        </div>
    </article>
    <?php
}

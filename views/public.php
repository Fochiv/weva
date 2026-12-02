<?php
$isEnglish = $locale === 'en';
$listingFlashNotice = is_array($authFlash ?? null)
    && isset($authFlash['key'])
    && isset($copy['listingManagement']['flash'][$authFlash['key']])
        ? t('listingManagement.flash.' . $authFlash['key'])
        : null;
$authMessages = [
    'auth_required' => ['fr' => 'Connectez-vous pour accéder à cette page.', 'en' => 'Sign in to access this page.'],
    'role_forbidden' => ['fr' => 'Cette page n’est pas accessible avec ce type de compte.', 'en' => 'This page is not available to this account type.'],
    'csrf_expired' => ['fr' => 'Le formulaire a expiré. Réessayez.', 'en' => 'The form expired. Please try again.'],
    'login_invalid' => ['fr' => 'Identifiants incorrects ou compte indisponible.', 'en' => 'The credentials are incorrect or the account is unavailable.'],
    'login_success' => ['fr' => 'Connexion réussie.', 'en' => 'You are signed in.'],
    'invalid_registration' => ['fr' => 'Vérifiez les champs, acceptez les conditions et utilisez un mot de passe de 12 à 72 caractères.', 'en' => 'Check the fields, accept the terms, and use a password between 12 and 72 characters.'],
    'account_exists' => ['fr' => 'Un compte utilise déjà cet e-mail ou ce numéro.', 'en' => 'An account already uses that email address or phone number.'],
    'account_created' => ['fr' => 'Votre compte est créé.', 'en' => 'Your account has been created.'],
    'reset_requested' => ['fr' => 'Si ces coordonnées correspondent à un compte, des instructions seront envoyées lorsqu’un mode d’envoi sera configuré.', 'en' => 'If these details match an account, instructions will be sent once a delivery method is configured.'],
    'reset_invalid' => ['fr' => 'Ce lien est invalide, expiré ou déjà utilisé. Demandez-en un nouveau.', 'en' => 'This link is invalid, expired, or already used. Request a new one.'],
    'reset_complete' => ['fr' => 'Le mot de passe a été remplacé. Connectez-vous avec le nouveau.', 'en' => 'Your password was changed. Sign in with the new one.'],
    'logged_out' => ['fr' => 'Vous êtes déconnecté(e).', 'en' => 'You are signed out.'],
];
$authNotice = null;
if (is_array($authFlash ?? null) && isset($authMessages[$authFlash['key'] ?? ''])) {
    $authNotice = $authMessages[$authFlash['key']][$locale] ?? null;
}
$requestMessageKeys = [
    'request_created' => 'requestFlow.created',
    'request_accepted_by_manager' => 'requestFlow.acceptedByManager',
    'request_refused_by_manager' => 'requestFlow.refusedByManager',
    'request_cancelled_by_user' => 'requestFlow.cancelledByUser',
    'request_phone_shared' => 'requestFlow.phoneShared',
    'notifications_marked_read' => 'requestFlow.notificationsRead',
    'request_listing_unavailable' => 'requestFlow.listingUnavailable',
    'request_own_listing' => 'requestFlow.ownListing',
    'request_invalid' => 'requestFlow.invalid',
    'request_duplicate' => 'requestFlow.duplicate',
    'request_not_found' => 'requestFlow.notFound',
    'request_already_updated' => 'requestFlow.alreadyUpdated',
    'request_cannot_cancel' => 'requestFlow.cannotCancel',
    'request_share_unavailable' => 'requestFlow.shareUnavailable',
    'request_invalid_phone' => 'requestFlow.invalidPhone',
    'request_forbidden' => 'requestFlow.forbidden',
    'request_error' => 'requestFlow.error',
];
$requestNoticeKey = is_array($authFlash ?? null) ? ($requestMessageKeys[$authFlash['key'] ?? ''] ?? null) : null;
$requestNotice = $requestNoticeKey === null ? null : t($requestNoticeKey);
$profileDisplayName = trim((string) ($authUser['display_name'] ?? ''));
$profileDisplayName = $profileDisplayName !== '' ? $profileDisplayName : ($isEnglish ? 'WEVA member' : 'Membre WEVA');
$profileFirstName = trim((string) ($authUser['first_name'] ?? ''));
$profileLastName = trim((string) ($authUser['last_name'] ?? ''));
$profileInitials = '';
foreach ([$profileFirstName, $profileLastName] as $namePart) {
    if ($namePart !== '' && preg_match('/^./u', $namePart, $firstCharacter) === 1) {
        $profileInitials .= strtoupper($firstCharacter[0]);
    }
}
$profileInitials = $profileInitials !== '' ? $profileInitials : 'W';
$profileRole = (string) ($authUser['role_code'] ?? '');
$profileRoleLabel = match ($profileRole) {
    'admin' => $isEnglish ? 'Administrator' : 'Administrateur',
    'agent' => $isEnglish ? 'Real estate agent' : 'Agent immobilier',
    'owner' => $isEnglish ? 'Property owner' : 'Propriétaire',
    default => $isEnglish ? 'User' : 'Utilisateur',
};
$isProfessional = in_array($profileRole, ['owner', 'agent'], true);
$publishPages = ['publish' => 1, 'publish-location' => 2, 'publish-details' => 3, 'publish-photos' => 4, 'publish-tour' => 5, 'publish-documents' => 6];
$step = $publishPages[$page] ?? 1;
$pageHeading = t('titles.' . $page);

if ($listingFlashNotice !== null): ?>
    <div class="container"><div class="notice notice--soft" role="status"><?= e($listingFlashNotice) ?></div></div>
<?php endif; ?>
<?php if ($authNotice !== null): ?>
    <div class="container"><div class="notice notice--soft" role="status"><?= e($authNotice) ?></div></div>
<?php endif; ?>
<?php if ($requestNotice !== null): ?>
    <div class="container"><div class="notice notice--soft" role="status"><?= e($requestNotice) ?></div></div>
<?php endif; ?>

<?php if ($page === 'home'): ?>
    <section class="hero container">
        <div class="hero-copy">
            <p class="eyebrow"><?= e(t('home.eyebrow')) ?></p>
            <h1><?= e(t('home.title')) ?></h1>
            <p class="hero-subtitle"><?= e(t('home.subtitle')) ?></p>
            <form class="search-bar" action="<?= e(page_url('explore')) ?>" method="get">
                <input type="hidden" name="p" value="explore">
                <label class="search-field"><?= icon('search') ?><input type="search" name="q" placeholder="<?= e(t('home.searchPlaceholder')) ?>" aria-label="<?= e(t('home.searchPlaceholder')) ?>"></label>
                <label class="search-select"><span class="visually-hidden"><?= e(t('categories.habiter')) ?></span><select name="category"><option value=""><?= e($isEnglish ? 'All spaces' : 'Tous les espaces') ?></option><option value="habiter"><?= e(t('categories.habiter')) ?></option><option value="sejourner"><?= e(t('categories.sejourner')) ?></option><option value="travailler"><?= e(t('categories.travailler')) ?></option><option value="celebrer"><?= e(t('categories.celebrer')) ?></option></select></label>
                <button class="button button--primary search-submit" type="submit"><?= icon('arrow-right') ?><span><?= e(t('actions.search')) ?></span></button>
            </form>
        </div>
        <div class="hero-stamp"><span><?= icon('patch-check-fill') ?></span><strong><?= e(t('labels.verified')) ?></strong><small><?= e($isEnglish ? 'Spaces you can trust' : 'Des espaces de confiance') ?></small></div>
        <div class="hero-line-art" aria-hidden="true"></div>
    </section>

    <section class="section container">
        <div class="section-heading"><div><p class="eyebrow"><?= e(t('home.nearby')) ?></p><h2><?= e(t('home.popular')) ?></h2></div><a class="text-link" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.viewAll')) ?> <?= icon('arrow-up-right') ?></a></div>
        <?php if ($featured !== []): ?>
            <div class="listing-grid listing-grid--home"><?php foreach ($featured as $item) listing_card($item); ?></div>
        <?php else: ?>
            <div class="empty-state"><span><?= icon('house') ?></span><h3><?= e(t('listingManagement.emptyHome')) ?></h3></div>
        <?php endif; ?>
    </section>

    <section class="owner-banner container">
        <div class="owner-banner__mark"><?= icon('house-heart-fill') ?></div>
        <div><p class="eyebrow eyebrow--light"><?= e(t('home.ownerEyebrow')) ?></p><h2><?= e(t('home.ownerTitle')) ?></h2><p><?= e(t('home.ownerText')) ?></p></div>
        <a class="button button--peach" href="<?= e(page_url('publish')) ?>"><?= e(t('actions.publishSpace')) ?> <?= icon('arrow-right') ?></a>
    </section>

    <section class="section container">
        <div class="section-heading"><div><p class="eyebrow"><?= e($isEnglish ? 'Four ways to find your place' : 'Quatre façons de trouver votre place') ?></p><h2><?= e(t('home.categories')) ?></h2></div></div>
        <div class="category-grid">
            <?php foreach (['habiter' => 'house-heart', 'sejourner' => 'key', 'travailler' => 'shop-window', 'celebrer' => 'balloon'] as $category => $iconName): ?>
                <a class="category-card category-card--<?= e($category) ?>" href="<?= e(page_url('explore')) ?>&category=<?= e($category) ?>">
                    <span class="category-icon"><?= icon($iconName) ?></span><span><strong><?= e(t('categories.' . $category)) ?></strong><small><?= e(t('categoryDescriptions.' . $category)) ?></small></span><?= icon('arrow-up-right', 'category-arrow') ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="featured-panel container">
        <div class="featured-copy"><p class="eyebrow"><?= e(t('home.featured')) ?> <span class="eyebrow-number">01 / 04</span></p><h2><?= e(t('home.featuredTitle')) ?></h2><p><?= e(t('home.featuredText')) ?></p><a class="button button--primary" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?> <?= icon('arrow-right') ?></a></div>
        <?php if ($featured !== []): ?>
            <?php $spotlight = $featured[0]; ?>
            <a class="featured-image" href="<?= e(listing_page_url('listing', (int) $spotlight['id'], $locale)) ?>">
                <img src="<?= e((int) ($spotlight['cover_image_id'] ?? 0) > 0 ? listing_media_url((int) $spotlight['cover_image_id']) : asset('images/listing-apartment.svg')) ?>" alt="<?= e($spotlight['title']) ?>" loading="lazy">
                <?php if ($spotlight['verification_status'] === 'verified'): ?><span><?= icon('patch-check-fill') ?> <?= e(t('labels.propertyVerified')) ?></span><?php endif; ?>
            </a>
        <?php else: ?>
            <div class="featured-image"><div class="empty-state"><span><?= icon('house') ?></span><p><?= e(t('listingManagement.emptyHome')) ?></p></div></div>
        <?php endif; ?>
    </section>

    <section class="section container trust-strip"><div><span class="trust-icon"><?= icon('shield-check') ?></span><h2><?= e(t('home.trustTitle')) ?></h2><p><?= e(t('home.trustText')) ?></p></div><a class="text-link" href="<?= e(page_url('help')) ?>"><?= e(t('footer.safety')) ?> <?= icon('arrow-up-right') ?></a></section>
    <section class="cta-panel container"><h2><?= e(t('home.ctaTitle')) ?></h2><p><?= e(t('home.ctaText')) ?></p><div><a class="button button--primary" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?></a><a class="button button--light-outline" href="<?= e(page_url('publish')) ?>"><?= e(t('actions.publishSpace')) ?></a></div></section>

<?php elseif ($page === 'explore'): ?>
    <section class="container page-section">
        <div class="page-heading page-heading--inline"><div><p class="eyebrow"><?= e(t('explore.city')) ?></p><h1><?= e(t('titles.explore')) ?></h1></div><button class="button button--soft" type="button" data-toggle-map><?= icon('map') ?> <span data-map-label><?= e(t('actions.showMap')) ?></span></button></div>
        <form class="search-bar search-bar--wide" action="<?= e(page_url('explore')) ?>" method="get"><input type="hidden" name="p" value="explore"><label class="search-field"><?= icon('search') ?><input type="search" name="q" placeholder="<?= e(t('explore.where')) ?>" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>" data-search-input aria-label="<?= e(t('explore.where')) ?>"></label><button class="button button--primary" type="submit"><?= e(t('actions.search')) ?></button></form>
        <div class="category-tabs"><?php foreach (['habiter', 'sejourner', 'travailler', 'celebrer'] as $category): ?><a href="<?= e(page_url('explore')) ?>&category=<?= e($category) ?>" data-filter-category="<?= e($category) ?>" class="category-tab <?= ($listingFilters['category'] ?? '') === $category ? 'is-active' : '' ?>"><?= e(t('categories.' . $category)) ?></a><?php endforeach; ?></div>
        <div class="filter-row">
            <button class="filter-pill" type="button" data-filter-open><?= e(t('explore.price')) ?> <?= icon('chevron-down') ?></button>
            <button class="filter-pill" type="button" data-filter-open><?= e(t('explore.type')) ?> <?= icon('chevron-down') ?></button>
            <button class="filter-pill filter-pill--verified" type="button" data-filter-open><?= icon('patch-check-fill') ?> <?= e(t('explore.verified')) ?></button>
            <button class="filter-pill" type="button" data-filter-open><?= icon('sliders') ?> <?= e(t('explore.more')) ?></button>
        </div>
        <form class="filter-drawer" action="<?= e(page_url('explore')) ?>" method="get" data-filter-drawer hidden>
            <input type="hidden" name="p" value="explore">
            <input type="hidden" name="q" value="<?= e(is_string($_GET['q'] ?? null) ? $_GET['q'] : '') ?>">
            <label><?= e($isEnglish ? 'Min price (FCFA)' : 'Prix min. (FCFA)') ?><input class="form-control" name="min_price" type="number" min="0" inputmode="numeric" value="<?= e($listingFilters['min_price']) ?>" data-min-price placeholder="0"></label>
            <label><?= e($isEnglish ? 'Max price (FCFA)' : 'Prix max. (FCFA)') ?><input class="form-control" name="max_price" type="number" min="0" inputmode="numeric" value="<?= e($listingFilters['max_price']) ?>" data-max-price placeholder="∞"></label>
            <label><?= e(t('explore.type')) ?><select class="form-select" name="category" data-filter-type><option value=""><?= e($isEnglish ? 'All types' : 'Tous les types') ?></option><?php foreach ($listingCategories as $category): ?><option value="<?= e($category['code']) ?>" <?= $listingFilters['category'] === $category['code'] ? 'selected' : '' ?>><?= e($isEnglish ? $category['label_en'] : $category['label_fr']) ?></option><?php endforeach; ?></select></label>
            <label class="filter-verified"><span><?= e(t('listingManagement.showVerified')) ?></span><input type="checkbox" name="verified" value="1" <?= $listingFilters['verified'] ? 'checked' : '' ?> data-filter-verified></label>
            <label><?= e(t('explore.sort')) ?><select class="form-select" name="sort" data-sort><option value="recommended" <?= $listingFilters['sort'] === 'recommended' ? 'selected' : '' ?>><?= e($isEnglish ? 'Recommended' : 'Recommandés') ?></option><option value="price-asc" <?= $listingFilters['sort'] === 'price-asc' ? 'selected' : '' ?>><?= e($isEnglish ? 'Lowest price' : 'Prix croissant') ?></option><option value="price-desc" <?= $listingFilters['sort'] === 'price-desc' ? 'selected' : '' ?>><?= e($isEnglish ? 'Highest price' : 'Prix décroissant') ?></option><option value="recent" <?= $listingFilters['sort'] === 'recent' ? 'selected' : '' ?>><?= e($isEnglish ? 'Newest' : 'Plus récentes') ?></option></select></label>
            <button class="button button--primary button--small" type="submit" data-close-filters><?= e(t('listingManagement.applyFilters')) ?></button>
        </form>
        <div class="results-heading"><div><h2><?= e(t('explore.available')) ?></h2><p><?= count($listings) ?> <?= e(t('listingManagement.listingCount')) ?></p></div><span class="results-view"><?= icon('list-ul') ?> <?= e(t('actions.showList')) ?></span></div>
        <div class="map-placeholder" data-map-placeholder hidden><div class="map-roads"></div><p><?= e(t('explore.mapNote')) ?></p></div>
        <div class="listing-grid listing-grid--results" data-listings><?php foreach ($listings as $item) listing_card($item); ?></div>
        <?php if ($listings === []): ?><div class="empty-state"><span><?= icon('search') ?></span><h3><?= e(t('listingManagement.emptySearch')) ?></h3></div><?php endif; ?>
    </section>

<?php elseif ($page === 'listing'): ?>
    <?php if ($listingNotFound || $listingDetail === null): ?>
        <section class="container page-section"><div class="empty-state"><span><?= icon('house-x') ?></span><h1><?= e(t('listingManagement.notFound')) ?></h1><a class="button button--primary" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?></a></div></section>
    <?php else: ?>
        <?php
        $detailPrice = listing_format_amount((int) $listingDetail['price_amount'], $locale);
        $detailPeriod = listing_period_label((string) $listingDetail['price_period'], $locale);
        $detailLocation = listing_location_label($listingDetail);
        $detailOwner = trim((string) ($listingDetail['owner_display_name'] ?? ''));
        if ($detailOwner === '') {
            $detailOwner = trim((string) ($listingDetail['owner_first_name'] ?? '') . ' ' . (string) ($listingDetail['owner_last_name'] ?? ''));
        }
        $detailOwnerRole = ($listingDetail['owner_role_code'] ?? '') === 'agent'
            ? ($isEnglish ? 'Real estate agent' : 'Agent immobilier')
            : ($isEnglish ? 'Property owner' : 'Propriétaire');
        $detailMoveIn = (int) $listingDetail['price_amount'] * (int) $listingDetail['advance_months']
            + (int) $listingDetail['deposit_amount'] + (int) $listingDetail['agency_fee_amount']
            + (int) $listingDetail['visit_fee_amount'];
        $detailCover = $listingDetailImages[0] ?? null;
        ?>
    <section class="container page-section listing-detail">
        <div class="gallery-grid"><div class="gallery-main"><?php if ($detailCover): ?><img src="<?= e(listing_media_url((int) $detailCover['id'], $listingDetail['status'] !== 'published')) ?>" alt="<?= e($listingDetail['title']) ?>"><?php else: ?><img src="<?= e(asset('images/listing-apartment.svg')) ?>" alt="<?= e($listingDetail['title']) ?>"><?php endif; ?><span class="gallery-label"><?= icon('images') ?> <?= count($listingDetailImages) ?> <?= e($isEnglish ? 'photos' : 'photos') ?></span></div><?php if (count($listingDetailImages) > 1): ?><div class="gallery-side"><?php foreach (array_slice($listingDetailImages, 1, 2) as $detailImage): ?><img src="<?= e(listing_media_url((int) $detailImage['id'], $listingDetail['status'] !== 'published')) ?>" alt="<?= e($listingDetail['title']) ?>"><?php endforeach; ?><span class="soft-tag"><?= count($listingDetailImages) ?> <?= e($isEnglish ? 'photos' : 'photos') ?></span></div><?php endif; ?></div>
        <div class="detail-layout"><div class="detail-main">
            <div class="detail-title"><div><p class="eyebrow"><?= e($detailLocation) ?></p><h1><?= e($listingDetail['title']) ?></h1></div><?php $detailFavorite = in_array((int) $listingDetail['id'], $collectionFavoriteIds, true); ?><button class="icon-button favorite-button favorite-button--large" type="button" data-favorite="<?= (int) $listingDetail['id'] ?>" data-favorite-add-label="<?= e(t('actions.favorite')) ?>" data-favorite-remove-label="<?= e(t('actions.removeFavorite')) ?>" aria-pressed="<?= $detailFavorite ? 'true' : 'false' ?>" aria-label="<?= e($detailFavorite ? t('actions.removeFavorite') : t('actions.favorite')) ?>"><?= icon('heart') ?></button></div>
            <div class="badge-row"><span class="soft-tag"><?= e($isEnglish ? $listingDetail['type_label_en'] : $listingDetail['type_label_fr']) ?></span><?php if ($listingDetail['verification_status'] === 'verified'): ?><span class="verified-pill"><?= icon('patch-check-fill') ?> <?= e(t('listingManagement.verified')) ?></span><?php endif; ?><?php if (!empty($listingDetail['email_verified_at']) || !empty($listingDetail['phone_verified_at'])): ?><span class="verified-pill"><?= icon('patch-check-fill') ?> <?= e(t('labels.ownerVerified')) ?></span><?php endif; ?></div>
            <div class="availability-callout"><span><?= icon('check-circle-fill') ?></span><div><strong><?= e(t('labels.available')) ?></strong><?php if (!empty($listingDetail['available_from'])): ?><small><?= e($isEnglish ? 'Available from ' : 'Disponible à partir du ') ?><?= e($listingDetail['available_from']) ?></small><?php endif; ?></div></div>
            <div class="price-block"><strong><?= e($detailPrice) ?> FCFA</strong><span><?= e($detailPeriod) ?></span><?php if ((int) $listingDetail['furnished'] === 1): ?><p><?= e($isEnglish ? 'Furnished' : 'Meublé') ?></p><?php endif; ?></div>
            <div class="fact-strip"><?php if ($listingDetail['bedrooms'] !== null): ?><span><?= icon('door-open') ?> <?= (int) $listingDetail['bedrooms'] ?> <?= e($isEnglish ? 'bedrooms' : 'chambres') ?></span><?php endif; ?><?php if ($listingDetail['bathrooms'] !== null): ?><span><?= icon('droplet') ?> <?= (int) $listingDetail['bathrooms'] ?> <?= e($isEnglish ? 'bathrooms' : 'douches') ?></span><?php endif; ?><?php if ($listingDetail['area_square_meters'] !== null): ?><span><?= icon('arrows-angle-expand') ?> <?= e((string) $listingDetail['area_square_meters']) ?> m²</span><?php endif; ?></div>
            <section class="detail-section"><h2><?= e(t('listing.descriptionTitle')) ?></h2><p class="body-copy"><?= nl2br(e($listingDetail['description'])) ?></p></section>
            <?php if ($detailMoveIn > 0 && $listingDetail['price_period'] !== 'total'): ?>
                <section class="cost-card"><p class="eyebrow"><?= e($isEnglish ? 'PRICE DETAILS' : 'DÉTAIL DU PRIX') ?></p><h2><?= e(t('listing.realCost')) ?></h2><dl>
                    <?php if ((int) $listingDetail['advance_months'] > 0): ?><div><dt><?= e(t('listing.advance')) ?> · <?= (int) $listingDetail['advance_months'] ?> <?= e($isEnglish ? 'months' : 'mois') ?></dt><dd><?= e(listing_format_amount((int) $listingDetail['price_amount'] * (int) $listingDetail['advance_months'], $locale)) ?> FCFA</dd></div><?php endif; ?>
                    <?php if ((int) $listingDetail['deposit_amount'] > 0): ?><div><dt><?= e(t('listing.deposit')) ?></dt><dd><?= e(listing_format_amount((int) $listingDetail['deposit_amount'], $locale)) ?> FCFA</dd></div><?php endif; ?>
                    <?php if ((int) $listingDetail['agency_fee_amount'] > 0): ?><div><dt><?= e(t('listing.agencyFee')) ?></dt><dd><?= e(listing_format_amount((int) $listingDetail['agency_fee_amount'], $locale)) ?> FCFA</dd></div><?php endif; ?>
                    <?php if ((int) $listingDetail['visit_fee_amount'] > 0): ?><div><dt><?= e(t('listing.visitFee')) ?></dt><dd><?= e(listing_format_amount((int) $listingDetail['visit_fee_amount'], $locale)) ?> FCFA</dd></div><?php endif; ?>
                </dl><div class="cost-total"><span><?= e(t('listing.totalMoveIn')) ?></span><strong><?= e(listing_format_amount($detailMoveIn, $locale)) ?> FCFA</strong></div></section>
            <?php endif; ?>
            <?php if ($listingDetailAmenities !== []): ?><section class="detail-section"><h2><?= e(t('listing.amenities')) ?></h2><div class="tag-list"><?php foreach ($listingDetailAmenities as $amenity): ?><span class="soft-tag"><?= icon('check2') ?> <?= e($isEnglish ? $amenity['label_en'] : $amenity['label_fr']) ?></span><?php endforeach; ?></div></section><?php endif; ?>
            <section class="detail-section location-panel"><h2><?= e(t('listing.location')) ?></h2><div class="mini-map"><div class="map-roads"></div><span class="map-pin map-pin--one"><?= icon('geo-alt-fill') ?></span></div><p><?= e($detailLocation) ?></p><?php if (trim((string) $listingDetail['address_hint']) !== ''): ?><small><?= e($listingDetail['address_hint']) ?></small><?php endif; ?></section>
            <section class="owner-card"><div class="avatar avatar--large"><?= e(strtoupper(substr($detailOwner, 0, 1))) ?></div><div><strong><?= e($detailOwner !== '' ? $detailOwner : ($isEnglish ? 'WEVA member' : 'Membre WEVA')) ?></strong><span><?= e($detailOwnerRole) ?></span></div></section>
            <div class="safety-note"><?= icon('shield-check') ?> <?= e(t('listing.noPay')) ?></div>
        </div><aside class="detail-aside"><div class="sticky-price"><strong><?= e($detailPrice) ?> FCFA <small><?= e($detailPeriod) ?></small></strong><span><?= e(t('labels.available')) ?></span><a class="button button--primary" href="<?= e(page_url('request')) ?>&listing_id=<?= (int) $listingDetail['id'] ?>"><?= e(t('actions.interested')) ?></a><button class="button button--outline" type="button" data-compare="<?= (int) $listingDetail['id'] ?>" aria-pressed="<?= in_array((int) $listingDetail['id'], $collectionComparisonIds, true) ? 'true' : 'false' ?>"><?= e(t('actions.compare')) ?></button><small><?= e(t('listing.noPay')) ?></small></div></aside></div>
    </section>
    <div class="mobile-action-bar"><strong><?= e($detailPrice) ?> FCFA <small><?= e($detailPeriod) ?></small></strong><a class="button button--primary" href="<?= e(page_url('request')) ?>&listing_id=<?= (int) $listingDetail['id'] ?>"><?= e(t('actions.interested')) ?></a></div>
    <?php endif; ?>

<?php elseif ($page === 'request'): ?>
    <section class="container page-section narrow-page">
        <?php if (!is_array($requestListing)): ?>
            <div class="empty-state"><span><?= icon('house-x') ?></span><h1><?= e(t('listingManagement.notFound')) ?></h1><a class="button button--primary" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?></a></div>
        <?php else: ?>
            <a class="back-link" href="<?= e(listing_page_url('listing', (int) $requestListing['id'], $locale)) ?>"><?= icon('arrow-left') ?> <?= e(t('actions.viewListing')) ?></a>
            <div class="request-summary"><img src="<?= e((int) ($requestListing['cover_image_id'] ?? 0) > 0 ? listing_media_url((int) $requestListing['cover_image_id']) : asset('images/listing-apartment.svg')) ?>" alt="<?= e($requestListing['title']) ?>"><div><strong><?= e($requestListing['title']) ?></strong><span><?= e(listing_location_label($requestListing)) ?> · <?= e(listing_format_amount((int) $requestListing['price_amount'], $locale)) ?> FCFA / <?= e(listing_period_label((string) $requestListing['price_period'], $locale)) ?></span></div></div>
            <div class="request-panel"><p class="eyebrow"><?= e($isEnglish ? 'NO MESSAGES REQUIRED' : 'SANS MESSAGE À ÉCRIRE') ?></p><h1><?= e(t('request.title')) ?></h1><p><?= e(t('request.subtitle')) ?></p>
                <?php if ($requestListingIsOwn): ?>
                    <div class="notice notice--soft" role="status"><?= e(t('requestFlow.ownListing')) ?></div>
                <?php else: ?>
                    <form method="post" action="<?= e(page_url('request')) ?>">
                        <?= auth_csrf_field() ?>
                        <input type="hidden" name="_request_action" value="create">
                        <input type="hidden" name="listing_id" value="<?= (int) $requestListing['id'] ?>">
                        <fieldset><legend><?= e(t('request.what')) ?></legend><label class="choice-card is-selected"><input type="radio" name="intent" value="visit" checked><span><?= icon('calendar2-heart') ?></span><strong><?= e(t('actions.visit')) ?></strong></label><label class="choice-card"><input type="radio" name="intent" value="info"><span><?= icon('info-circle') ?></span><strong><?= e(t('actions.moreInfo')) ?></strong></label></fieldset>
                        <fieldset><legend><?= e(t('request.when')) ?></legend><div class="choice-pills"><label><input type="radio" name="preferred_visit_period" value="this_week"><span><?= e($isEnglish ? 'This week' : 'Cette semaine') ?></span></label><label class="is-selected"><input type="radio" name="preferred_visit_period" value="weekend" checked><span><?= e($isEnglish ? 'This weekend' : 'Ce week-end') ?></span></label><label><input type="radio" name="preferred_visit_period" value="flexible"><span><?= e(t('request.flexible')) ?></span></label></div></fieldset>
                        <div class="request-flow"><div><span>1</span><small><?= e(t('request.step1')) ?></small></div><div><span>2</span><small><?= e(t('request.step2')) ?></small></div><div><span>3</span><small><?= e(t('request.step3')) ?></small></div></div>
                        <p class="privacy-note"><?= icon('lock-fill') ?> <?= e(t('request.privacy')) ?></p><button class="button button--primary button--full" type="submit"><?= e(t('actions.sendRequest')) ?> <?= icon('arrow-right') ?></button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'requests'): ?>
    <?php
    $activeRequestCount = count(array_filter($myRequests, static fn (array $request): bool => in_array($request['status'], ['pending', 'accepted'], true)));
    $completedRequestCount = count($myRequests) - $activeRequestCount;
    ?>
    <section class="container page-section"><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'YOUR ACTIVITY' : 'VOTRE ACTIVITÉ') ?></p><h1><?= e(t('titles.requests')) ?></h1><p><?= e(t('requests.subtitle')) ?></p></div>
        <div class="notice notice--soft"><?= icon('chat-square-text') ?> <span><?= e(t('requests.noChat')) ?></span></div>
        <div class="segmented-control" role="group" aria-label="<?= e(t('titles.requests')) ?>">
            <button class="is-active" type="button" data-request-tab="all"><?= e(t('requests.all')) ?> · <?= count($myRequests) ?></button>
            <button type="button" data-request-tab="active"><?= e(t('requests.active')) ?> · <?= $activeRequestCount ?></button>
            <button type="button" data-request-tab="done"><?= e(t('requests.done')) ?> · <?= $completedRequestCount ?></button>
        </div>
        <?php if ($myRequests === []): ?>
            <div class="empty-state"><span><?= icon('chat-square-text') ?></span><p><?= e(t('requests.empty')) ?></p><a class="button button--primary" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?></a></div>
        <?php else: ?>
            <div class="request-list">
                <?php foreach ($myRequests as $request): ?>
                    <?php
                    $requestId = (int) $request['id'];
                    $requestHistory = $requestHistoryByRequestId[$requestId] ?? [];
                    $requestLocation = trim((string) ($request['district'] ?? '') . ', ' . (string) ($request['city'] ?? ''), ', ');
                    $whatsappUrl = weva_request_whatsapp_url($request['manager_whatsapp_number'] ?? null);
                    $canCancelRequest = in_array($request['status'], ['pending', 'accepted'], true) && $request['phone_shared_at'] === null;
                    ?>
                    <article class="request-card" data-request-card data-request-status="<?= e($request['status']) ?>">
                        <div class="request-card__top">
                            <div class="request-property"><img src="<?= e(asset('images/listing-apartment.svg')) ?>" alt=""><div><strong><?= e($request['listing_title']) ?></strong><span><?= e($requestLocation !== '' ? $requestLocation : ($isEnglish ? 'Cameroon' : 'Cameroun')) ?> · <?= e(weva_request_intent_label($request['intent'], $locale)) ?><?= weva_request_period_label($request['preferred_visit_period'], $locale) !== '' ? ' · ' . e(weva_request_period_label($request['preferred_visit_period'], $locale)) : '' ?></span></div></div>
                            <span class="status-pill <?= $request['status'] === 'accepted' ? 'status-pill--accepted' : (in_array($request['status'], ['refused', 'cancelled'], true) ? 'status-pill--warning' : '') ?>"><?= e(weva_request_status_label($request['status'], $locale)) ?></span>
                        </div>
                        <p class="request-date"><?= e(t('requestFlow.updated')) ?> · <?= e($request['updated_at']) ?><?= $request['manager_name'] !== '' ? ' · ' . e($request['manager_name']) : '' ?></p>
                        <?php if ($request['status'] === 'accepted' && $request['phone_shared_at'] === null): ?>
                            <div class="notice notice--olive"><?= icon('check-circle-fill') ?> <?= e(t('requests.acceptedMessage')) ?></div>
                            <form class="inline-phone-form" method="post" action="<?= e(page_url('requests')) ?>">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="_request_action" value="share_phone">
                                <input type="hidden" name="request_id" value="<?= $requestId ?>">
                                <label><?= e(t('requests.numberPrompt')) ?><input class="form-control" type="tel" name="whatsapp_number" value="<?= e($request['current_whatsapp_number'] ?: ($authUser['phone_e164'] ?? '')) ?>" placeholder="+237 6 00 00 00 00" autocomplete="tel" required><small><?= e(t('requests.phoneHint')) ?></small></label>
                                <button class="button button--primary" type="submit"><?= e(t('requestFlow.sharePhone')) ?> <?= icon('whatsapp') ?></button>
                                <small class="muted"><?= e(t('requests.shareNotice')) ?></small>
                            </form>
                        <?php elseif ($request['phone_shared_at'] !== null): ?>
                            <div class="notice notice--olive"><?= icon('telephone-fill') ?> <?= e(t('requestFlow.phoneShared')) ?></div>
                            <?php if ($whatsappUrl !== null): ?><a class="button button--whatsapp button--small" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer"><?= icon('whatsapp') ?> <?= e(t('actions.whatsapp')) ?></a><?php endif; ?>
                        <?php elseif ($request['status'] === 'refused'): ?>
                            <p class="body-copy"><?= e($isEnglish ? 'The professional declined this request.' : 'Le professionnel a refusé cette demande.') ?></p>
                        <?php endif; ?>
                        <?php if ($canCancelRequest): ?>
                            <form method="post" action="<?= e(page_url('requests')) ?>">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="_request_action" value="cancel">
                                <input type="hidden" name="request_id" value="<?= $requestId ?>">
                                <button class="button button--outline button--small" type="submit"><?= e(t('requests.cancelRequest')) ?></button>
                            </form>
                        <?php endif; ?>
                        <?php if ($requestHistory !== []): ?>
                            <details class="request-history"><summary><?= e(t('requestFlow.history')) ?></summary><ol><?php foreach ($requestHistory as $event): ?><li><span><?= e(weva_request_history_label($event, $locale)) ?></span><time><?= e($event['created_at']) ?></time></li><?php endforeach; ?></ol></details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'favorites'): ?>
    <section class="container page-section"><div class="page-heading page-heading--inline"><div><p class="eyebrow"><span data-favorites-count><?= count($collectionFavoriteIds) ?></span> <?= e(t('collections.savedOnAccount')) ?></p><h1><?= e(t('titles.favorites')) ?></h1></div><a class="text-link" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?> <?= icon('arrow-right') ?></a></div><p class="section-intro"><?= e(t('collections.favoritesIntro')) ?></p>
        <div class="filter-row filter-row--scroll"><button class="filter-pill is-selected" type="button" data-favorite-category="all"><?= e($isEnglish ? 'All' : 'Tous') ?></button><button class="filter-pill" type="button" data-favorite-category="habiter"><?= e(t('favorites.live')) ?></button><button class="filter-pill" type="button" data-favorite-category="sejourner"><?= e(t('favorites.stay')) ?></button><button class="filter-pill" type="button" data-favorite-category="travailler"><?= e(t('favorites.work')) ?></button><button class="filter-pill" type="button" data-favorite-category="celebrer"><?= e(t('categories.celebrer')) ?></button></div>
        <div class="listing-grid listing-grid--favorites" data-listings><?php foreach ($listings as $item) listing_card($item); ?></div>
        <div class="empty-state" data-favorites-empty <?= $listings === [] ? '' : 'hidden' ?>><span><?= icon('heart') ?></span><p><?= e(t('collections.emptyFavorites')) ?></p><a class="button button--primary" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?></a></div>
    </section>

<?php elseif ($page === 'compare'): ?>
    <section class="container page-section">
        <div class="page-heading page-heading--inline"><div><p class="eyebrow"><?= count($selectedListings) ?> <?= e(t(count($selectedListings) === 1 ? 'collections.oneSelectedForCompare' : 'collections.manySelectedForCompare')) ?></p><h1><?= e(t('titles.compare')) ?></h1></div><a class="button button--soft" href="<?= e(page_url('explore')) ?>"><?= icon('plus') ?> <?= e(t('collections.addToCompare')) ?></a></div>
        <?php if (count($selectedListings) < 2): ?>
            <div class="empty-state"><span><?= icon('arrow-left-right') ?></span><h2><?= e(t('collections.chooseTwo')) ?></h2><a class="button button--primary" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?></a></div>
        <?php else: ?>
            <div class="comparison-table comparison-table--count-<?= count($selectedListings) ?>" role="region" tabindex="0" aria-label="<?= e(t('collections.comparisonTable')) ?>">
                <div class="comparison-header"><div></div><?php foreach ($selectedListings as $item): ?><div class="comparison-property"><img src="<?= e((int) ($item['cover_image_id'] ?? 0) > 0 ? listing_media_url((int) $item['cover_image_id']) : asset('images/listing-apartment.svg')) ?>" alt="<?= e($item['title']) ?>"><strong><?= e($item['title']) ?></strong><span><?= e(listing_location_label($item)) ?></span><a class="text-link" href="<?= e(listing_page_url('listing', (int) $item['id'], $locale)) ?>"><?= e(t('actions.viewListing')) ?></a><button class="text-link" type="button" data-compare="<?= (int) $item['id'] ?>" aria-pressed="true"><?= e(t('collections.removeFromCompare')) ?></button></div><?php endforeach; ?></div>
                <?php foreach ([
                    [t('compare.monthly'), 'price'],
                    [t('compare.movein'), 'move_in'],
                    [t('compare.advance'), 'advance'],
                    [t('compare.area'), 'area'],
                    [$isEnglish ? 'Bedrooms' : 'Chambres', 'rooms'],
                    [$isEnglish ? 'Bathrooms' : 'Douches', 'bathrooms'],
                    [t('compare.location'), 'location'],
                    [t('compare.trust'), 'verification'],
                    [t('compare.availability'), 'availability'],
                ] as [$label, $field]): ?>
                    <div class="comparison-row"><strong><?= e($label) ?></strong><?php foreach ($selectedListings as $item): ?><span><?= e(listing_compare_value($item, $field, $locale)) ?></span><?php endforeach; ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'register-user'): ?>
    <section class="container page-section auth-layout">
        <div class="auth-aside">
            <p class="eyebrow"><?= e($isEnglish ? 'FIND YOUR NEXT SPACE' : 'TROUVEZ VOTRE PROCHAIN ESPACE') ?></p>
            <h1><?= e(t('auth.userRegisterTitle')) ?></h1>
            <p><?= e(t('auth.userRegisterHint')) ?></p>
            <div class="auth-art"><?= icon('heart-fill') ?><span><?= e(t('brand.tagline')) ?></span></div>
        </div>
        <div class="auth-card">
            <div class="auth-card-heading"><h2><?= e(t('auth.userRegisterTitle')) ?></h2><p><?= e(t('auth.userRegisterHint')) ?></p></div>
            <form method="post" action="<?= e(page_url('register-user')) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_auth_action" value="register_user">
                <div class="form-grid-two">
                    <label class="form-label"><?= e(t('auth.firstName')) ?><input class="form-control" name="first_name" autocomplete="given-name" maxlength="100" required></label>
                    <label class="form-label"><?= e(t('auth.lastName')) ?><input class="form-control" name="last_name" autocomplete="family-name" maxlength="100" required></label>
                </div>
                <label class="form-label"><?= e(t('auth.phone')) ?><div class="phone-input"><span>+237</span><input type="tel" name="phone" autocomplete="tel" placeholder="6 00 00 00 00" inputmode="tel" required></div><small><?= e($isEnglish ? 'Enter your local number or its international format.' : 'Saisissez votre numéro local ou son format international.') ?></small></label>
                <label class="form-label"><?= e(t('auth.email')) ?><input class="form-control" name="email" type="email" autocomplete="email" maxlength="191"></label>
                <label class="form-label"><?= e(t('auth.password')) ?><input class="form-control" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required><small><?= e($isEnglish ? 'Use 12 to 72 characters.' : 'Utilisez entre 12 et 72 caractères.') ?></small></label>
                <label class="check-line"><input type="checkbox" name="terms" value="1" required> <?= e(t('auth.terms')) ?></label>
                <button class="button button--primary button--full" type="submit"><?= e(t('auth.createUserAccount')) ?></button>
            </form>
            <p class="auth-switch"><?= e(t('auth.professionalSignupPrompt')) ?> <a href="<?= e(page_url('register')) ?>"><?= e(t('auth.professionalSignupLink')) ?></a></p>
        </div>
    </section>

<?php elseif ($page === 'forgot-password'): ?>
    <section class="container page-section auth-layout">
        <div class="auth-aside">
            <p class="eyebrow"><?= e($isEnglish ? 'ACCOUNT ACCESS' : 'ACCÈS AU COMPTE') ?></p>
            <h1><?= e(t('auth.forgotTitle')) ?></h1>
            <p><?= e(t('auth.forgotHint')) ?></p>
            <div class="auth-art"><?= icon('lock-fill') ?><span><?= e(t('brand.tagline')) ?></span></div>
        </div>
        <div class="auth-card">
            <div class="auth-card-heading"><h2><?= e(t('auth.forgotTitle')) ?></h2><p><?= e(t('auth.forgotHint')) ?></p></div>
            <form method="post" action="<?= e(page_url('forgot-password')) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_auth_action" value="request_reset">
                <label class="form-label"><?= e(t('auth.resetField')) ?><input class="form-control" name="identifier" type="text" autocomplete="username" required></label>
                <div class="notice notice--soft"><p><?= e($isEnglish ? 'Password-reset delivery is inactive until a sender is configured. No SMS or email is sent now.' : 'L’envoi du lien est désactivé tant qu’un expéditeur n’est pas configuré. Aucun SMS ni e-mail n’est envoyé pour le moment.') ?></p></div>
                <button class="button button--primary button--full" type="submit"><?= e(t('auth.resetSubmit')) ?></button>
            </form>
            <p class="auth-switch"><a href="<?= e(page_url('login')) ?>"><?= e(t('auth.backToLogin')) ?></a></p>
        </div>
    </section>

<?php elseif ($page === 'reset-password'): ?>
    <?php $resetToken = is_string($_GET['token'] ?? null) ? $_GET['token'] : ''; $resetTokenValid = auth_reset_token_is_valid($resetToken); ?>
    <section class="container page-section auth-layout">
        <div class="auth-aside">
            <p class="eyebrow"><?= e($isEnglish ? 'ACCOUNT ACCESS' : 'ACCÈS AU COMPTE') ?></p>
            <h1><?= e($isEnglish ? 'Choose a new password' : 'Choisissez un nouveau mot de passe') ?></h1>
            <p><?= e($isEnglish ? 'Reset links expire after one hour and can only be used once.' : 'Les liens expirent après une heure et ne peuvent être utilisés qu’une fois.') ?></p>
            <div class="auth-art"><?= icon('lock-fill') ?><span><?= e(t('brand.tagline')) ?></span></div>
        </div>
        <div class="auth-card">
            <?php if ($resetTokenValid): ?>
                <div class="auth-card-heading"><h2><?= e($isEnglish ? 'Set your password' : 'Définir votre mot de passe') ?></h2><p><?= e($isEnglish ? 'Use 12 to 72 characters.' : 'Utilisez entre 12 et 72 caractères.') ?></p></div>
                <form method="post" action="<?= e(page_url('reset-password')) ?>">
                    <?= auth_csrf_field() ?>
                    <input type="hidden" name="_auth_action" value="complete_reset">
                    <input type="hidden" name="token" value="<?= e($resetToken) ?>">
                    <label class="form-label"><?= e(t('auth.password')) ?><input class="form-control" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
                    <label class="form-label"><?= e($isEnglish ? 'Confirm password' : 'Confirmer le mot de passe') ?><input class="form-control" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required></label>
                    <button class="button button--primary button--full" type="submit"><?= e($isEnglish ? 'Save new password' : 'Enregistrer le nouveau mot de passe') ?></button>
                </form>
            <?php else: ?>
                <div class="auth-card-heading"><h2><?= e($isEnglish ? 'Reset link unavailable' : 'Lien de réinitialisation indisponible') ?></h2><p><?= e($authNotice ?? ($isEnglish ? 'The link is invalid or has expired.' : 'Le lien est invalide ou a expiré.')) ?></p></div>
                <a class="button button--primary button--full" href="<?= e(page_url('forgot-password')) ?>"><?= e(t('auth.resetSubmit')) ?></a>
            <?php endif; ?>
            <p class="auth-switch"><a href="<?= e(page_url('login')) ?>"><?= e(t('auth.backToLogin')) ?></a></p>
        </div>
    </section>

<?php elseif ($page === 'login' || $page === 'register'): ?>
    <section class="container page-section auth-layout"><div class="auth-aside"><p class="eyebrow"><?= e($isEnglish ? 'A SPACE TO CALL YOURS' : 'UN ESPACE À VOUS') ?></p><h1><?= e($page === 'login' ? t('auth.loginTitle') : t('auth.registerTitle')) ?></h1><p><?= e($page === 'login' ? t('auth.loginHint') : t('auth.registerHint')) ?></p><div class="auth-art"><?= icon('house-heart-fill') ?><span><?= e(t('brand.tagline')) ?></span></div></div>
        <div class="auth-card"><?php if ($page === 'login'): ?>
            <div class="auth-card-heading"><h2><?= e(t('nav.login')) ?></h2><p><?= e(t('auth.loginHint')) ?></p></div>
            <form method="post" action="<?= e(page_url('login')) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_auth_action" value="login">
                <label class="form-label"><?= e($isEnglish ? 'Phone number or email' : 'Téléphone ou e-mail') ?><input class="form-control" name="identifier" type="text" autocomplete="username" placeholder="<?= e($isEnglish ? 'Phone or email address' : 'Numéro de téléphone ou adresse e-mail') ?>" required></label>
                <label class="form-label"><?= e(t('auth.password')) ?><input class="form-control" name="password" type="password" autocomplete="current-password" maxlength="72" required></label>
                <div class="form-between"><a href="<?= e(page_url('forgot-password')) ?>"><?= e(t('auth.forgot')) ?></a></div>
                <button class="button button--primary button--full" type="submit"><?= e(t('nav.login')) ?> <?= icon('arrow-right') ?></button>
            </form>
            <div class="auth-divider"><span><?= e(t('auth.or')) ?></span></div>
            <p class="auth-switch"><?= e($isEnglish ? 'New to Weva?' : 'Nouveau sur Weva ?') ?> <a href="<?= e(page_url('register-user')) ?>"><?= e(t('auth.userSignupLink')) ?></a></p>
            <?php else: ?>
            <div class="step-dots"><span class="is-active"><?= e(t('auth.stepAccount')) ?></span><span><?= e(t('auth.stepProperty')) ?></span><span><?= e(t('auth.stepProof')) ?></span></div>
            <form method="post" action="<?= e(page_url('register')) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_auth_action" value="register_professional">
                <label class="form-label"><?= e(t('auth.role')) ?><select class="form-select" name="role" required><option value="owner"><?= e(t('auth.owner')) ?></option><option value="agent"><?= e(t('auth.agent')) ?></option></select></label>
                <div class="form-grid-two">
                    <label class="form-label"><?= e(t('auth.firstName')) ?><input class="form-control" name="first_name" autocomplete="given-name" maxlength="100" required></label>
                    <label class="form-label"><?= e(t('auth.lastName')) ?><input class="form-control" name="last_name" autocomplete="family-name" maxlength="100" required></label>
                </div>
                <label class="form-label"><?= e(t('auth.phone')) ?><div class="phone-input"><span>+237</span><input type="tel" name="phone" autocomplete="tel" placeholder="6 00 00 00 00" inputmode="tel" required></div><small><?= e($isEnglish ? 'Enter your local number or its international format.' : 'Saisissez votre numéro local ou son format international.') ?></small></label>
                <p class="form-hint"><?= icon('whatsapp') ?> <?= e(t('auth.whatsapp')) ?></p>
                <label class="form-label"><?= e(t('auth.email')) ?><input class="form-control" name="email" type="email" autocomplete="email" maxlength="191"></label>
                <label class="form-label"><?= e(t('auth.password')) ?><input class="form-control" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required><small><?= e($isEnglish ? 'Use 12 to 72 characters.' : 'Utilisez entre 12 et 72 caractères.') ?></small></label>
                <label class="form-label"><?= e(t('auth.city')) ?><input class="form-control" value="Douala" disabled></label>
                <div class="notice notice--soft"><div><strong><?= e(t('auth.next')) ?></strong><p><?= e(t('auth.nextText')) ?></p></div></div>
                <label class="check-line"><input type="checkbox" name="terms" value="1" required> <?= e(t('auth.terms')) ?></label>
                <button class="button button--primary button--full" type="submit"><?= e($isEnglish ? 'Create my account' : 'Créer mon compte') ?></button>
            </form>
            <p class="auth-switch"><?= e(t('auth.userSignupPrompt')) ?> <a href="<?= e(page_url('register-user')) ?>"><?= e(t('auth.userSignupLink')) ?></a></p>
            <?php endif; ?></div>
    </section>

<?php elseif ($page === 'agents'): ?>
    <section class="container page-section"><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'LOCAL EXPERTS' : 'DES PROFESSIONNELS LOCAUX') ?></p><h1><?= e(t('titles.agents')) ?></h1><p><?= e($isEnglish ? 'Meet verified professionals who know their neighbourhood.' : 'Rencontrez des professionnels vérifiés qui connaissent leur quartier.') ?></p></div><form class="search-bar search-bar--wide"><label class="search-field"><?= icon('search') ?><input type="search" placeholder="<?= e($isEnglish ? 'Search by name or area' : 'Rechercher par nom ou quartier') ?>"></label><button class="button button--primary" type="button" data-toast="<?= e($isEnglish ? 'Search filters applied.' : 'Filtres de recherche appliqués.') ?>"><?= e(t('actions.search')) ?></button></form><div class="agent-grid"><?php foreach ([['Mireille Eyenga', 'ME', 'Bonamoussadi, Douala', '18'], ['Paul Nguema', 'PN', 'Akwa, Douala', '12'], ['Clarisse Mboa', 'CM', 'Bonapriso, Douala', '24']] as $agent): ?><article class="agent-card"><div class="avatar avatar--large"><?= e($agent[1]) ?></div><span class="verified-pill"><?= icon('patch-check-fill') ?> <?= e($isEnglish ? 'Identity verified' : 'Identité vérifiée') ?></span><h2><?= e($agent[0]) ?></h2><p><?= icon('geo-alt') ?> <?= e($agent[2]) ?></p><div class="agent-stats"><strong><?= e($agent[3]) ?> <small><?= e($isEnglish ? 'spaces' : 'espaces') ?></small></strong><strong>4.9 <small><?= e($isEnglish ? 'rating' : 'avis') ?></small></strong></div><a class="button button--outline button--full" href="<?= e(page_url('listing')) ?>"><?= e(t('actions.viewProfile')) ?></a></article><?php endforeach; ?></div></section>

<?php elseif ($page === 'notifications'): ?>
    <section class="container page-section narrow-page">
        <div class="page-heading page-heading--inline">
            <div><p class="eyebrow"><?= e($isEnglish ? 'YOUR UPDATES' : 'VOS MISES À JOUR') ?> · <?= $notificationUnreadCount ?></p><h1><?= e(t('titles.notifications')) ?></h1></div>
            <?php if ($notificationUnreadCount > 0): ?>
                <form method="post" action="<?= e(page_url('notifications')) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_request_action" value="notifications_read_all"><button class="text-link" type="submit"><?= e(t('requestFlow.markAllRead')) ?></button></form>
            <?php endif; ?>
        </div>
        <?php if ($notificationItems === []): ?>
            <div class="empty-state"><span><?= icon('bell') ?></span><p><?= e(t('requestFlow.notificationEmpty')) ?></p></div>
        <?php else: ?>
            <div class="notification-list">
                <?php foreach ($notificationItems as $notification): ?>
                    <?php
                    $payload = json_decode((string) ($notification['payload_json'] ?? ''), true);
                    $notificationRequestId = is_array($payload) ? (int) ($payload['request_id'] ?? 0) : 0;
                    $notificationTarget = in_array($profileRole, ['owner', 'agent'], true) ? 'owner-requests' : 'requests';
                    $notificationUrl = page_url($notificationTarget)
                        . ($notificationRequestId > 0 ? '&request_id=' . $notificationRequestId : '');
                    $notificationIcon = match ($notification['notification_type']) {
                        'request_accepted' => 'check-circle-fill',
                        'request_refused', 'request_cancelled' => 'x-circle-fill',
                        'phone_shared' => 'telephone-fill',
                        default => 'people-fill',
                    };
                    ?>
                    <article class="notification-card <?= $notification['read_at'] === null ? 'is-unread' : '' ?>">
                        <span class="notification-icon notification-icon--plum"><?= icon($notificationIcon) ?></span>
                        <div><strong><?= e($isEnglish ? $notification['title_en'] : $notification['title_fr']) ?></strong><p><?= e($isEnglish ? $notification['body_en'] : $notification['body_fr']) ?></p><a class="text-link" href="<?= e($notificationUrl) ?>"><?= e(t('actions.seeRequests')) ?> <?= icon('arrow-right') ?></a></div>
                        <time datetime="<?= e($notification['created_at']) ?>"><?= e($notification['created_at']) ?></time>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'dashboard' || $page === 'agent-dashboard'): ?>
    <?php
    $professionalPendingRequests = array_values(array_filter($professionalRequests, static fn (array $request): bool => $request['status'] === 'pending'));
    $professionalAcceptedRequests = array_values(array_filter($professionalRequests, static fn (array $request): bool => $request['status'] === 'accepted'));
    ?>
    <section class="container page-section owner-dashboard"><div class="owner-greeting"><div class="avatar"><?= e($profileInitials) ?></div><div><p class="eyebrow"><?= e($profileRoleLabel) ?></p><h1><?= e(($isEnglish ? 'Hello, ' : 'Bonjour, ') . $profileDisplayName) ?></h1><p><?= (int) $myListingCounts['total'] ?> <?= e($isEnglish ? 'listings' : 'annonces') ?> · <?= (int) $myListingCounts['available'] ?> <?= e($isEnglish ? 'available' : 'disponibles') ?> · <?= (int) $myListingCounts['rented'] ?> <?= e($isEnglish ? 'rented' : 'louées') ?></p></div><a class="button button--primary" href="<?= e(page_url('publish')) ?>"><?= icon('plus') ?> <?= e(t('actions.addListing')) ?></a></div>
        <p class="eyebrow"><?= e($isEnglish ? 'REQUEST ACTIVITY' : 'ACTIVITÉ DES DEMANDES') ?></p><div class="metric-grid"><article class="metric-card"><strong><?= count($professionalRequests) ?></strong><span><?= e(t('dashboard.interested')) ?></span></article><article class="metric-card"><strong><?= count($professionalPendingRequests) ?></strong><span><?= e(t('dashboard.toHandle')) ?></span></article><article class="metric-card metric-card--accent"><strong><?= count($professionalAcceptedRequests) ?></strong><span><?= e(t('labels.accepted')) ?></span></article></div>
        <a class="pricing-callout" href="<?= e(page_url('pricing')) ?>"><span><?= icon('info-circle') ?></span><div><strong><?= e(t('dashboard.pricing')) ?></strong><small><?= e(t('dashboard.groupDiscount')) ?></small></div><span><?= e(t('nav.pricing')) ?> <?= icon('arrow-right') ?></span></a>
        <div class="section-heading"><div><h2><?= e(t('dashboard.people')) ?></h2><p><?= count($professionalPendingRequests) ?> <?= e($isEnglish ? 'waiting for a response' : 'en attente de réponse') ?></p></div><a class="text-link" href="<?= e(page_url('owner-requests')) ?>"><?= e(t('actions.viewAll')) ?></a></div>
        <?php if ($professionalRequests === []): ?>
            <div class="empty-state"><span><?= icon('people') ?></span><p><?= e(t('requests.emptyForManager')) ?></p></div>
        <?php else: ?>
            <article class="dashboard-request-group">
                <?php foreach (array_slice($professionalRequests, 0, 3) as $request): ?>
                    <?php $requestId = (int) $request['id']; $requestHistory = $requestHistoryByRequestId[$requestId] ?? []; ?>
                    <div class="owner-request-row"><span class="avatar"><?= e($request['requester_initials']) ?></span><div><strong><?= e($request['requester_name'] !== '' ? $request['requester_name'] : ($isEnglish ? 'WEVA member' : 'Membre WEVA')) ?></strong><small><?= e($request['listing_title']) ?> · <?= e(weva_request_intent_label($request['intent'], $locale)) ?><?= weva_request_period_label($request['preferred_visit_period'], $locale) !== '' ? ' · ' . e(weva_request_period_label($request['preferred_visit_period'], $locale)) : '' ?></small></div>
                        <?php if ($request['status'] === 'pending'): ?><form method="post" action="<?= e(page_url($page)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_request_action" value="accept"><input type="hidden" name="request_id" value="<?= $requestId ?>"><button class="button button--primary button--small" type="submit"><?= e(t('actions.accept')) ?></button></form>
                        <?php else: ?><span class="status-pill <?= $request['status'] === 'accepted' ? 'status-pill--accepted' : 'status-pill--warning' ?>"><?= e(weva_request_status_label($request['status'], $locale)) ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <a class="text-link centered-link" href="<?= e(page_url('owner-requests')) ?>"><?= e(t('actions.seeRequests')) ?> <?= icon('arrow-right') ?></a>
            </article>
        <?php endif; ?>
        <div class="section-heading"><div><h2><?= e(t('dashboard.listingCount')) ?></h2></div><a class="text-link" href="<?= e(page_url('owner-listings')) ?>"><?= e(t('actions.viewAll')) ?></a></div>
        <?php if ($myListings !== []): ?><div class="owner-listing-stack"><?php foreach (array_slice($myListings, 0, 3) as $item): ?>
            <article class="owner-listing-card"><img src="<?= e((int) ($item['cover_image_id'] ?? 0) > 0 ? listing_media_url((int) $item['cover_image_id'], true) : asset('images/listing-apartment.svg')) ?>" alt="<?= e($item['title']) ?>"><div class="owner-listing-copy">
                <span class="status-pill <?= in_array($item['status'], ['draft', 'hidden'], true) || $item['availability_status'] === 'rented' ? 'status-pill--warning' : '' ?>"><?= e(listing_status_label($item, $locale)) ?></span>
                <h3><?= e($item['title'] !== '' ? $item['title'] : t('listingManagement.draft')) ?></h3><p><?= e(listing_location_label($item)) ?> · <?= (int) $item['view_count'] ?> <?= e(t('dashboard.views')) ?></p>
                <strong><?= e(listing_format_amount((int) $item['price_amount'], $locale)) ?> FCFA <small><?= e(listing_period_label((string) $item['price_period'], $locale)) ?></small></strong>
                <div class="owner-card-actions"><a class="button button--soft button--small" href="<?= e(listing_page_url('edit-listing', (int) $item['id'], $locale)) ?>"><?= e(t('actions.edit')) ?></a>
                    <?php if ($item['status'] === 'draft'): ?><a class="button button--outline button--small" href="<?= e(listing_page_url('publish-location', (int) $item['id'], $locale)) ?>"><?= e($isEnglish ? 'Continue draft' : 'Continuer le brouillon') ?></a>
                    <?php elseif ($item['availability_status'] === 'rented' && $item['status'] !== 'hidden'): ?><form method="post" action="<?= e(page_url($page)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="set_state"><input type="hidden" name="listing_id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="state" value="available"><button class="button button--outline button--small" type="submit"><?= e($isEnglish ? 'Mark available' : 'Marquer disponible') ?></button></form>
                    <?php elseif ($item['status'] === 'hidden'): ?><form method="post" action="<?= e(page_url($page)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="set_state"><input type="hidden" name="listing_id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="state" value="published"><button class="button button--outline button--small" type="submit"><?= e($isEnglish ? 'Republish' : 'Republier') ?></button></form>
                    <?php else: ?><form method="post" action="<?= e(page_url($page)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="set_state"><input type="hidden" name="listing_id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="state" value="rented"><button class="button button--outline button--small" type="submit"><?= e(t('actions.markAsRented')) ?></button></form><?php endif; ?>
                </div>
            </div></article>
        <?php endforeach; ?></div><?php else: ?><div class="empty-state"><span><?= icon('house') ?></span><p><?= e(t('listingManagement.emptyOwner')) ?></p><a class="button button--primary" href="<?= e(page_url('publish')) ?>"><?= e(t('listingManagement.create')) ?></a></div><?php endif; ?>
    </section>

<?php elseif ($page === 'pricing'): ?>
    <section class="container page-section narrow-page"><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'NO INTERNAL MESSAGING' : 'PAS DE MESSAGERIE INTERNE') ?></p><h1><?= e($pageHeading) ?></h1><p><?= e(t('owner.howTitle')) ?></p></div>
        <div class="process-list"><?php for ($i = 1; $i <= 4; $i++): ?><article><span class="process-number"><?= $i ?></span><div><strong><?= e(t('owner.how' . $i)) ?></strong><p><?= e(t('owner.how' . $i . 'Text')) ?></p></div></article><?php endfor; ?></div>
        <div class="price-hero"><p class="eyebrow eyebrow--light"><?= e(t('owner.priceTitle')) ?></p><strong>300 FCFA</strong><div class="price-split"><span>150 FCFA<small><?= e($isEnglish ? 'You see their number' : 'Vous voyez son numéro') ?></small></span><span>150 FCFA<small><?= e($isEnglish ? 'They see yours' : 'Elle voit le vôtre') ?></small></span></div><p><?= e($isEnglish ? 'Free for people searching. Listing your space stays free.' : 'Gratuit pour la personne qui cherche. Publier votre annonce reste gratuit.') ?></p><div class="notice notice--peach"><?= icon('gift') ?> <?= e(t('owner.freeFirst')) ?></div></div>
        <section class="detail-section"><h2><?= e(t('owner.groupTitle')) ?></h2><p><?= e(t('owner.groupHint')) ?></p><div class="pricing-table"><div><strong><?= e($isEnglish ? '1 to 4 people' : '1 à 4 personnes') ?></strong><span>300 FCFA / <?= e(t('labels.perPerson')) ?></span></div><div><strong><?= e($isEnglish ? '5 to 9 people' : '5 à 9 personnes') ?></strong><span><b>−50</b> 250 FCFA / <?= e(t('labels.perPerson')) ?></span></div><div><strong><?= e($isEnglish ? '10 or more' : '10 personnes et +') ?></strong><span><b>−100</b> 200 FCFA / <?= e(t('labels.perPerson')) ?></span></div></div><p class="section-intro"><?= e($isEnglish ? 'Example: 5 people = 1,250 FCFA instead of 1,500 FCFA.' : 'Exemple : 5 personnes = 1 250 FCFA au lieu de 1 500 FCFA.') ?></p><div class="notice notice--olive"><?= icon('shield-check') ?> <?= e(t('owner.groupGuarantee')) ?></div><p class="muted"><?= e(t('owner.paymentHint')) ?></p></section>
    </section>

<?php elseif ($page === 'publish' || $page === 'publish-location' || $page === 'publish-details' || $page === 'publish-photos' || $page === 'publish-tour' || $page === 'publish-documents' || $page === 'photo-guide'): ?>
    <?php if ($page === 'photo-guide'): ?>
        <section class="camera-demo"><div class="camera-top"><a href="<?= e(page_url('publish-photos')) ?>"><?= icon('x-lg') ?></a><span><?= e(t('publish.photoStep')) ?></span><button type="button" data-toast="<?= e($isEnglish ? 'Help is not connected in this demo.' : 'L’aide n’est pas reliée dans cette démonstration.') ?>"><?= icon('question-circle') ?></button></div><div class="camera-view"><img src="<?= e(asset('images/listing-studio.svg')) ?>" alt=""><span class="camera-guides"></span><div class="camera-copy"><small><?= e(t('publish.roomSalon')) ?></small><strong><?= e(t('publish.photoInstruction')) ?></strong></div></div><div class="camera-feedback"><span>◉ <?= e($isEnglish ? 'Too dark' : 'Trop sombre') ?></span><span class="is-good">✓ <?= e($isEnglish ? 'Angle OK' : 'Angle OK') ?></span><span>⌕ <?= e($isEnglish ? 'Sharp' : 'Net') ?></span></div><div class="camera-warning"><?= icon('sun') ?> <?= e(t('publish.tooDark')) ?></div><div class="camera-controls"><a href="<?= e(page_url('publish-photos')) ?>" class="button button--outline"><?= e(t('actions.retake')) ?></a><button class="camera-shutter" type="button" data-toast="<?= e($isEnglish ? 'Demo photo captured.' : 'Photo de démonstration prise.') ?>"><?= icon('camera-fill') ?></button><button class="button button--soft" type="button" data-toast="<?= e($isEnglish ? 'Demo photo kept.' : 'Photo de démonstration conservée.') ?>"><?= e(t('actions.keepAnyway')) ?></button></div><div class="camera-bottom"><a href="<?= e(page_url('publish-photos')) ?>"><?= icon('images') ?> <?= e($isEnglish ? 'Gallery' : 'Galerie') ?></a><a href="<?= e(page_url('publish-photos')) ?>"><?= e($isEnglish ? 'Skip' : 'Passer') ?> <?= icon('arrow-right') ?></a></div></section>
    <?php else: ?>
        <?php if ($page !== 'publish' && ($listingNotFound || $managedListing === null)): ?>
            <section class="container page-section"><div class="empty-state"><span><?= icon('house-x') ?></span><h1><?= e(t('listingManagement.notFound')) ?></h1><a class="button button--primary" href="<?= e(page_url('owner-listings')) ?>"><?= e(t('titles.owner-listings')) ?></a></div></section>
        <?php else: ?>
        <section class="container page-section publish-layout"><div class="publish-toolbar"><a class="back-link" href="<?= e($step > 1 && $managedListing ? listing_page_url(array_keys($publishPages)[$step - 2], (int) $managedListing['id'], $locale) : page_url('dashboard')) ?>"><?= icon('arrow-left') ?> <?= e($isEnglish ? 'Your spaces' : 'Vos espaces') ?></a><span><?= e(str_replace('6', (string) $step, t('publish.steps'))) ?></span><a class="text-link" href="<?= e(page_url('dashboard')) ?>"><?= e(t('actions.saveExit')) ?></a></div>
            <div class="publish-progress" aria-label="<?= e($isEnglish ? 'Publication progress' : 'Progression de publication') ?>"><?php for ($i = 1; $i <= 6; $i++): ?><span class="<?= $i <= $step ? 'is-done' : '' ?>"></span><?php endfor; ?></div>
            <div class="publish-content"><p class="eyebrow"><?= e(t('publish.steps')) ?></p><h1><?= e(t($page === 'publish' ? 'publish.chooseTitle' : ($page === 'publish-location' ? 'publish.placeTitle' : ($page === 'publish-details' ? 'publish.detailTitle' : ($page === 'publish-photos' ? 'publish.photosTitle' : ($page === 'publish-tour' ? 'publish.tourTitle' : 'publish.documentsTitle')))))) ?></h1>
            <p class="section-intro"><?php if ($page === 'publish'): ?><?= e(t('publish.chooseHint')) ?><?php elseif ($page === 'publish-location'): ?><?= e(t('publish.placeHint')) ?><?php elseif ($page === 'publish-details'): ?><?= e(t('publish.detailHint')) ?><?php elseif ($page === 'publish-photos'): ?><?= e(t('publish.photosCount')) ?><?php elseif ($page === 'publish-tour'): ?><?= e(t('publish.tourHint')) ?><?php else: ?><?= e(t('publish.documentsHint')) ?><?php endif; ?></p>
            <?php if ($page === 'publish'): ?><form method="post" action="<?= e(page_url('publish')) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="create"><div class="publish-type-grid"><?php foreach ($listingTypes as $type): $iconName = match ($type['category_code']) {'habiter' => 'house-heart', 'sejourner' => 'door-open', 'travailler' => 'briefcase', default => 'balloon'}; ?><button class="publish-type-card" type="submit" name="type_code" value="<?= e($type['code']) ?>"><span><?= icon($iconName) ?></span><strong><?= e($isEnglish ? $type['label_en'] : $type['label_fr']) ?></strong><small><?= e($isEnglish ? $type['category_label_en'] : $type['category_label_fr']) ?></small></button><?php endforeach; ?></div></form><p class="free-time"><?= icon('clock') ?> <?= e(t('publish.freeTime')) ?></p>
            <?php elseif ($page === 'publish-location'): ?><form method="post" action="<?= e(listing_page_url('publish-location', (int) $managedListing['id'], $locale)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="save_location"><input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>"><div class="form-grid-two"><label class="form-label"><?= e(t('publish.country')) ?><select class="form-select" disabled><option><?= e($isEnglish ? 'Cameroon' : 'Cameroun') ?></option></select></label><label class="form-label"><?= e(t('publish.city')) ?><input class="form-control" name="city" required maxlength="120" value="<?= e($managedListing['city'] ?? '') ?>" placeholder="<?= e($isEnglish ? 'Douala' : 'Douala') ?>"></label></div><label class="form-label"><?= e(t('publish.district')) ?><input class="form-control" name="district" required maxlength="120" value="<?= e($managedListing['district'] ?? '') ?>" placeholder="<?= e($isEnglish ? 'Neighbourhood' : 'Quartier') ?>"></label><label class="form-label"><?= e(t('publish.street')) ?><input class="form-control" name="address_hint" maxlength="255" value="<?= e($managedListing['address_hint'] ?? '') ?>" placeholder="<?= e($isEnglish ? 'Nearby landmark (optional)' : 'Point de repère proche (facultatif)') ?>"></label><div class="notice notice--soft"><?= icon('geo-alt-fill') ?> <?= e($isEnglish ? 'Only the city and neighbourhood are required. No map or location service is connected.' : 'La ville et le quartier suffisent. Aucun service de carte ou de géolocalisation n’est connecté.') ?></div><button class="button button--primary button--full" type="submit"><?= e(t('actions.continue')) ?> <?= icon('arrow-right') ?></button></form>
            <?php elseif ($page === 'publish-details'): ?><form method="post" action="<?= e(listing_page_url('publish-details', (int) $managedListing['id'], $locale)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="save_details"><input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>">
                <label class="form-label"><?= e(t('listingManagement.type')) ?><select class="form-select" name="type_code" required><?php foreach ($listingTypes as $type): ?><option value="<?= e($type['code']) ?>" <?= $managedListing['type_code'] === $type['code'] ? 'selected' : '' ?>><?= e($isEnglish ? $type['label_en'] : $type['label_fr']) ?></option><?php endforeach; ?></select></label>
                <label class="form-label"><?= e(t('publish.listingTitle')) ?><input class="form-control" name="title" required minlength="4" maxlength="200" value="<?= e($managedListing['title']) ?>"></label>
                <label class="form-label"><?= e($isEnglish ? 'Description' : 'Description') ?><textarea class="form-control" name="description" rows="5" maxlength="5000" required><?= e($managedListing['description']) ?></textarea></label>
                <div class="form-grid-two"><label class="form-label"><?= e(t('publish.bedrooms')) ?><input class="form-control" name="bedrooms" type="number" min="0" max="50" value="<?= e((string) ($managedListing['bedrooms'] ?? '')) ?>"></label><label class="form-label"><?= e(t('publish.showers')) ?><input class="form-control" name="bathrooms" type="number" min="0" max="50" value="<?= e((string) ($managedListing['bathrooms'] ?? '')) ?>"></label><label class="form-label"><?= e(t('publish.area')) ?><input class="form-control" name="area_square_meters" type="number" min="0.01" step="0.01" max="100000" value="<?= e((string) ($managedListing['area_square_meters'] ?? '')) ?>"></label><label class="form-label"><?= e(t('listingManagement.availableFrom')) ?><input class="form-control" name="available_from" type="date" value="<?= e((string) ($managedListing['available_from'] ?? '')) ?>"></label></div>
                <label class="check-line"><input type="checkbox" name="furnished" value="1" <?= (int) $managedListing['furnished'] === 1 ? 'checked' : '' ?>> <?= e(t('publish.furnished')) ?></label>
                <h2><?= e(t('publish.conditions')) ?></h2>
                <div class="form-grid-two"><label class="form-label"><?= e(t('listingManagement.amount')) ?><input class="form-control" name="price_amount" type="number" min="1" required value="<?= (int) $managedListing['price_amount'] > 0 ? (int) $managedListing['price_amount'] : '' ?>"></label><label class="form-label"><?= e(t('listingManagement.pricePeriod')) ?><select class="form-select" name="price_period"><option value="month" <?= $managedListing['price_period'] === 'month' ? 'selected' : '' ?>><?= e(t('listingManagement.monthly')) ?></option><option value="night" <?= $managedListing['price_period'] === 'night' ? 'selected' : '' ?>><?= e(t('listingManagement.nightly')) ?></option><option value="day" <?= $managedListing['price_period'] === 'day' ? 'selected' : '' ?>><?= e(t('listingManagement.daily')) ?></option><option value="total" <?= $managedListing['price_period'] === 'total' ? 'selected' : '' ?>><?= e(t('listingManagement.total')) ?></option></select></label>
                    <label class="form-label"><?= e(t('publish.advance')) ?><select class="form-select" name="advance_months"><?php foreach ([0, 1, 2, 3, 6, 12, 24] as $months): ?><option value="<?= $months ?>" <?= (int) $managedListing['advance_months'] === $months ? 'selected' : '' ?>><?= $months === 0 ? ($isEnglish ? 'Not specified' : 'Non précisée') : $months . ' ' . ($isEnglish ? 'months' : 'mois') ?></option><?php endforeach; ?></select></label>
                    <label class="form-label"><?= e(t('publish.deposit')) ?><input class="form-control" name="deposit_amount" type="number" min="0" value="<?= (int) $managedListing['deposit_amount'] ?>"></label><label class="form-label"><?= e(t('publish.commission')) ?><input class="form-control" name="agency_fee_amount" type="number" min="0" value="<?= (int) $managedListing['agency_fee_amount'] ?>"></label><label class="form-label"><?= e(t('publish.visitFee')) ?><input class="form-control" name="visit_fee_amount" type="number" min="0" value="<?= (int) $managedListing['visit_fee_amount'] ?>"></label></div>
                <h2><?= e(t('listingManagement.features')) ?></h2><div class="tag-list"><?php foreach (listing_features() as $code => $feature): if ($code === 'furnished') continue; ?><label class="soft-tag"><input type="checkbox" name="features[]" value="<?= e($code) ?>" <?= in_array($code, $managedListingAmenities, true) ? 'checked' : '' ?>> <?= e($isEnglish ? $feature['en'] : $feature['fr']) ?></label><?php endforeach; ?></div>
                <button class="button button--primary button--full" type="submit"><?= e(t('actions.continue')) ?> <?= e($isEnglish ? 'to photos' : 'vers les photos') ?></button></form>
            <?php elseif ($page === 'publish-photos'): ?><p class="section-intro"><?= e(t('listingManagement.photosHelp')) ?></p><form method="post" enctype="multipart/form-data" action="<?= e(listing_page_url('publish-photos', (int) $managedListing['id'], $locale)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="upload_photos"><input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>"><label class="form-label"><?= e(t('listingManagement.photos')) ?><input class="form-control" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required data-upload-input data-max-files="4" data-max-bytes="1572864"></label><button class="button button--primary" type="submit"><?= e(t('listingManagement.uploadPhotos')) ?></button></form>
                <?php if ($managedListingImages !== []): ?><div class="photo-checklist"><?php foreach ($managedListingImages as $image): ?><article class="photo-room is-complete"><img src="<?= e(listing_media_url((int) $image['id'], true)) ?>" alt="<?= e($image['alt_text_fr']) ?>"><span><?= e($image['alt_text_fr']) ?></span><form method="post" action="<?= e(listing_page_url('publish-photos', (int) $managedListing['id'], $locale)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="remove_photo"><input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>"><input type="hidden" name="photo_id" value="<?= (int) $image['id'] ?>"><button class="icon-button" type="submit" aria-label="<?= e(t('listingManagement.removePhoto')) ?>"><?= icon('trash3') ?></button></form></article><?php endforeach; ?></div><?php else: ?><div class="notice notice--soft"><?= e(t('listingManagement.noPhotos')) ?></div><?php endif; ?>
            <?php elseif ($page === 'publish-tour'): ?><div class="notice notice--soft"><?= icon('info-circle') ?> <?= e($isEnglish ? '360° tours are not connected yet. Continue to supporting documents or publish without them.' : 'Les visites 360° ne sont pas encore connectées. Continuez vers les justificatifs ou publiez sans cette option.') ?></div>
            <?php else: ?><form method="post" enctype="multipart/form-data" action="<?= e(listing_page_url('publish-documents', (int) $managedListing['id'], $locale)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="upload_documents"><input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>"><label class="form-label"><?= e(t('listingManagement.documents')) ?><input class="form-control" type="file" name="documents[]" accept="application/pdf,image/jpeg,image/png" multiple required data-upload-input data-max-files="4" data-max-bytes="1572864"></label><p class="form-hint"><?= e(t('listingManagement.documentsHelp')) ?></p><button class="button button--soft" type="submit"><?= e(t('listingManagement.uploadDocuments')) ?></button></form>
                <?php if ($managedListingDocuments !== []): ?><div class="document-list"><?php foreach ($managedListingDocuments as $document): ?><article><span class="document-icon"><?= icon('file-earmark-lock') ?></span><div><strong><?= e($document['original_name']) ?></strong><small><?= e($document['status']) ?> · <?= e(number_format((int) $document['file_size_bytes'] / 1024, 0)) ?> KB</small></div><a class="button button--soft button--small" href="<?= e(listing_document_url((int) $document['id'])) ?>"><?= e(t('listingManagement.privateDocument')) ?></a></article><?php endforeach; ?></div><?php else: ?><p class="section-intro"><?= e(t('listingManagement.noDocuments')) ?></p><?php endif; ?>
                <div class="notice notice--soft"><?= icon('lock-fill') ?> <?= e(t('listingManagement.publishWithoutDocs')) ?></div>
            <?php endif; ?>
            <div class="publish-actions">
                <?php if ($page === 'publish-photos'): ?><a class="button button--primary button--full" href="<?= e(listing_page_url('publish-documents', (int) $managedListing['id'], $locale)) ?>"><?= e(t('actions.continue')) ?> <?= icon('arrow-right') ?></a>
                <?php elseif ($page === 'publish-tour'): ?><a class="button button--primary button--full" href="<?= e(listing_page_url('publish-documents', (int) $managedListing['id'], $locale)) ?>"><?= e(t('actions.continue')) ?> <?= icon('arrow-right') ?></a>
                <?php elseif ($page === 'publish-documents'): ?><form method="post" action="<?= e(listing_page_url('publish-documents', (int) $managedListing['id'], $locale)) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="publish"><input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>"><button class="button button--primary button--full" type="submit"><?= e(t('actions.publishNow')) ?></button></form><a class="text-link centered-link" href="<?= e(page_url('owner-listings')) ?>"><?= e($isEnglish ? 'Save as a draft' : 'Garder comme brouillon') ?></a><?php endif; ?>
            </div>
            </div>
        </section>
    <?php endif; ?>
    <?php endif; ?>

<?php elseif ($page === 'owner-requests'): ?>
    <?php
    $professionalPendingCount = count(array_filter($professionalRequests, static fn (array $request): bool => $request['status'] === 'pending'));
    $professionalAcceptedCount = count(array_filter($professionalRequests, static fn (array $request): bool => $request['status'] === 'accepted'));
    ?>
    <section class="container page-section">
        <div class="page-heading page-heading--inline"><div><p class="eyebrow"><?= e(t('requestFlow.professionalTitle')) ?></p><h1><?= e(t('titles.owner-requests')) ?></h1></div><a class="text-link" href="<?= e(page_url('notifications')) ?>"><?= e(t('titles.notifications')) ?> · <?= $notificationUnreadCount ?></a></div>
        <div class="notice notice--soft"><?= icon('lock-fill') ?> <span><?= e(t('requestFlow.messageNotStored')) ?></span></div>
        <div class="segmented-control" role="group" aria-label="<?= e(t('titles.owner-requests')) ?>">
            <button class="is-active" type="button" data-request-tab="all"><?= e(t('requests.all')) ?> · <?= count($professionalRequests) ?></button>
            <button type="button" data-request-tab="pending"><?= e(t('labels.pending')) ?> · <?= $professionalPendingCount ?></button>
            <button type="button" data-request-tab="accepted"><?= e(t('labels.accepted')) ?> · <?= $professionalAcceptedCount ?></button>
            <button type="button" data-request-tab="done"><?= e(t('requests.done')) ?> · <?= count($professionalRequests) - $professionalPendingCount - $professionalAcceptedCount ?></button>
        </div>
        <?php if ($professionalRequests === []): ?>
            <div class="empty-state"><span><?= icon('people') ?></span><p><?= e(t('requests.emptyForManager')) ?></p></div>
        <?php else: ?>
            <div class="owner-requests-list">
                <?php foreach ($professionalRequests as $request): ?>
                    <?php
                    $requestId = (int) $request['id'];
                    $requestHistory = $requestHistoryByRequestId[$requestId] ?? [];
                    $requestLocation = trim((string) ($request['district'] ?? '') . ', ' . (string) ($request['city'] ?? ''), ', ');
                    $whatsappUrl = weva_request_whatsapp_url($request['requester_whatsapp_number'] ?? null);
                    ?>
                    <article class="owner-request-card request-card" data-request-card data-request-status="<?= e($request['status']) ?>">
                        <span class="avatar"><?= e($request['requester_initials']) ?></span>
                        <div class="owner-request-info">
                            <strong><?= e($request['requester_name'] !== '' ? $request['requester_name'] : ($isEnglish ? 'WEVA member' : 'Membre WEVA')) ?></strong>
                            <span><?= e($request['listing_title']) ?> · <?= e($requestLocation !== '' ? $requestLocation : ($isEnglish ? 'Cameroon' : 'Cameroun')) ?></span>
                            <small><?= e(weva_request_intent_label($request['intent'], $locale)) ?><?= weva_request_period_label($request['preferred_visit_period'], $locale) !== '' ? ' · ' . e(weva_request_period_label($request['preferred_visit_period'], $locale)) : '' ?> · <?= e($request['created_at']) ?></small>
                        </div>
                        <span class="status-pill <?= $request['status'] === 'accepted' ? 'status-pill--accepted' : (in_array($request['status'], ['refused', 'cancelled'], true) ? 'status-pill--warning' : '') ?>"><?= e(weva_request_status_label($request['status'], $locale)) ?></span>
                        <?php if ($request['status'] === 'pending'): ?>
                            <div class="owner-request-actions">
                                <form method="post" action="<?= e(page_url('owner-requests')) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_request_action" value="accept"><input type="hidden" name="request_id" value="<?= $requestId ?>"><button class="button button--primary button--small" type="submit"><?= e(t('actions.accept')) ?></button></form>
                                <form method="post" action="<?= e(page_url('owner-requests')) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_request_action" value="refuse"><input type="hidden" name="request_id" value="<?= $requestId ?>"><button class="button button--outline button--small" type="submit"><?= e(t('actions.refuse')) ?></button></form>
                            </div>
                        <?php elseif ($request['status'] === 'accepted' && $request['phone_shared_at'] === null): ?>
                            <p class="muted"><?= e(t('requestFlow.numberWaiting')) ?></p>
                        <?php elseif ($request['phone_shared_at'] !== null): ?>
                            <div class="contact-number"><span><?= e(t('requestFlow.sharedNumber')) ?></span><strong><?= e($request['requester_whatsapp_number'] ?? '') ?></strong>
                                <?php if ($whatsappUrl !== null): ?><a class="button button--whatsapp button--small" href="<?= e($whatsappUrl) ?>" target="_blank" rel="noopener noreferrer"><?= icon('whatsapp') ?> <?= e(t('actions.whatsapp')) ?></a><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($requestHistory !== []): ?>
                            <details class="request-history"><summary><?= e(t('requestFlow.history')) ?></summary><ol><?php foreach ($requestHistory as $event): ?><li><span><?= e(weva_request_history_label($event, $locale)) ?></span><time><?= e($event['created_at']) ?></time></li><?php endforeach; ?></ol></details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php elseif ($page === 'owner-listings'): ?>
    <section class="container page-section"><div class="page-heading page-heading--inline"><div><p class="eyebrow"><?= (int) $myListingCounts['total'] ?> <?= e(t('listingManagement.listingCount')) ?></p><h1><?= e(t('titles.owner-listings')) ?></h1></div><a class="button button--primary" href="<?= e(page_url('publish')) ?>"><?= icon('plus') ?> <?= e(t('actions.addListing')) ?></a></div>
        <?php if ($myListings !== []): ?><div class="owner-listing-stack"><?php foreach ($myListings as $item): ?>
            <article class="owner-listing-card owner-listing-card--large"><img src="<?= e((int) ($item['cover_image_id'] ?? 0) > 0 ? listing_media_url((int) $item['cover_image_id'], true) : asset('images/listing-apartment.svg')) ?>" alt="<?= e($item['title']) ?>"><div class="owner-listing-copy">
                <span class="status-pill <?= in_array($item['status'], ['draft', 'hidden'], true) || $item['availability_status'] === 'rented' ? 'status-pill--warning' : '' ?>"><?= e(listing_status_label($item, $locale)) ?></span>
                <h2><?= e($item['title'] !== '' ? $item['title'] : t('listingManagement.draft')) ?></h2><p><?= e(listing_location_label($item)) ?> · <?= (int) $item['view_count'] ?> <?= e(t('dashboard.views')) ?></p>
                <strong><?= e(listing_format_amount((int) $item['price_amount'], $locale)) ?> FCFA <small><?= e(listing_period_label((string) $item['price_period'], $locale)) ?></small></strong>
                <div class="owner-card-actions"><a class="button button--soft button--small" href="<?= e(listing_page_url('edit-listing', (int) $item['id'], $locale)) ?>"><?= e(t('actions.edit')) ?></a>
                    <?php if ($item['status'] === 'draft'): ?><a class="button button--outline button--small" href="<?= e(listing_page_url('publish-location', (int) $item['id'], $locale)) ?>"><?= e($isEnglish ? 'Continue draft' : 'Continuer le brouillon') ?></a>
                    <?php else: ?><form method="post" action="<?= e(page_url('owner-listings')) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_listing_action" value="set_state"><input type="hidden" name="listing_id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="state" value="<?= $item['status'] === 'hidden' ? 'published' : ($item['availability_status'] === 'rented' ? 'available' : 'rented') ?>"><button class="button button--outline button--small" type="submit"><?= e($item['status'] === 'hidden' ? ($isEnglish ? 'Republish' : 'Republier') : ($item['availability_status'] === 'rented' ? ($isEnglish ? 'Mark available' : 'Marquer disponible') : t('actions.markAsRented'))) ?></button></form><?php endif; ?>
                    <a class="button button--outline button--small" href="<?= e(listing_page_url('delete-listing', (int) $item['id'], $locale)) ?>"><?= e(t('actions.deleteListing')) ?></a>
                </div>
            </div></article>
        <?php endforeach; ?></div><?php else: ?><div class="empty-state"><span><?= icon('house') ?></span><p><?= e(t('listingManagement.emptyOwner')) ?></p><a class="button button--primary" href="<?= e(page_url('publish')) ?>"><?= e(t('listingManagement.create')) ?></a></div><?php endif; ?>
    </section>

<?php elseif ($page === 'wallet'): ?>
    <section class="container page-section narrow-page"><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'PAYMENTS AND CONTACTS' : 'PAIEMENTS ET CONTACTS') ?></p><h1><?= e(t('titles.wallet')) ?></h1></div><div class="wallet-card"><span><?= e(t('settings.wallet')) ?></span><strong>300 FCFA</strong><p><?= e(t('settings.balance')) ?></p><a class="button button--peach" href="<?= e(page_url('pricing')) ?>"><?= e(t('nav.pricing')) ?></a></div><section class="detail-section"><h2><?= e($isEnglish ? 'Transaction history' : 'Historique des transactions') ?></h2><?php foreach (($isEnglish ? ['First accepted contact · Free|Today · 09:15|0 FCFA', 'Contact refund|Sunday · 16:22|+300 FCFA', 'Accepted contact|October 20 · 12:40|−300 FCFA'] : ['Premier contact accepté · Offert|Aujourd’hui · 09:15|0 FCFA', 'Remboursement de contact|Dimanche · 16:22|+300 FCFA', 'Contact accepté|20 octobre · 12:40|−300 FCFA']) as $entry): [$label, $when, $amount] = explode('|', $entry); ?><div class="transaction-row"><div><strong><?= e($label) ?></strong><small><?= e($when) ?></small></div><b><?= e($amount) ?></b></div><?php endforeach; ?></section></section>

<?php elseif ($page === 'profile'): ?>
    <section class="container page-section profile-page">
        <div class="profile-hero">
            <div class="avatar avatar--xl"><?= e($profileInitials) ?></div>
            <div>
                <p class="eyebrow"><?= e($profileRoleLabel) ?></p>
                <h1><?= e($profileDisplayName) ?></h1>
                <p><?= e($isEnglish ? 'WEVA account' : 'Compte WEVA') ?></p>
                <div class="badge-row">
                    <?php if (!empty($authUser['phone_e164'])): ?><span class="verified-pill"><?= icon('telephone') ?> <?= e($authUser['phone_e164']) ?></span><?php endif; ?>
                    <?php if (!empty($authUser['email'])): ?><span class="verified-pill"><?= icon('envelope') ?> <?= e($authUser['email']) ?></span><?php endif; ?>
                </div>
                <a class="button button--outline" href="<?= e(page_url('settings')) ?>"><?= e(t('actions.modifyProfile')) ?></a>
            </div>
        </div>
        <?php if ($isProfessional): ?>
            <div class="verification-progress"><div><strong><?= e($isEnglish ? 'Professional account' : 'Compte professionnel') ?></strong><span><?= e($profileRoleLabel) ?></span></div><p><?= e($isEnglish ? 'Your publishing and management pages are reserved for this role.' : 'Les pages de publication et de gestion sont réservées à ce rôle.') ?></p><a href="<?= e(page_url('publish')) ?>"><?= e(t('actions.publishSpace')) ?> <?= icon('arrow-right') ?></a></div>
            <a class="owner-dashboard-link" href="<?= e(page_url($profileRole === 'agent' ? 'agent-dashboard' : 'dashboard')) ?>"><span><?= icon('speedometer2') ?></span><div><strong><?= e($isEnglish ? 'Your professional dashboard' : 'Votre tableau de bord professionnel') ?></strong><small><?= e(t('dashboard.summary')) ?></small></div><?= icon('chevron-right') ?></a>
        <?php endif; ?>
        <?php
        $profileItems = [
            ['requests', $isEnglish ? 'My requests' : 'Mes demandes', 'chat-square-text'],
            ['favorites', $isEnglish ? 'Favorites' : 'Favoris', 'heart'],
            ['notifications', $isEnglish ? 'Notifications' : 'Notifications', 'bell'],
        ];
        if ($isProfessional) {
            $profileItems[] = ['owner-listings', $isEnglish ? 'My listings' : 'Mes annonces', 'building'];
        }
        ?>
        <div class="profile-menu">
            <?php foreach ($profileItems as [$targetPage, $label, $iconName]): ?>
                <a href="<?= e(page_url($targetPage)) ?>"><span><?= icon($iconName) ?></span><strong><?= e($label) ?></strong><?= icon('chevron-right') ?></a>
            <?php endforeach; ?>
        </div>
        <div class="profile-menu">
            <a href="<?= e(page_url('settings')) ?>"><span><?= icon('globe2') ?></span><strong><?= e(t('settings.language')) ?></strong><small>FR · EN</small><?= icon('chevron-right') ?></a>
            <a href="<?= e(page_url('settings')) ?>"><span><?= icon('gear') ?></span><strong><?= e(t('titles.settings')) ?></strong><?= icon('chevron-right') ?></a>
            <a href="<?= e(page_url('help')) ?>"><span><?= icon('life-preserver') ?></span><strong><?= e(t('footer.help')) ?></strong><?= icon('chevron-right') ?></a>
        </div>
        <div class="install-card"><span><?= icon('phone') ?></span><div><strong><?= e($isEnglish ? 'Install Weva' : 'Installer Weva') ?></strong><p><?= e($isEnglish ? 'Opens like an app from your home screen.' : 'S’ouvre comme une appli depuis votre écran d’accueil.') ?></p></div><button class="button button--soft button--small" type="button" data-install><?= e(t('actions.install')) ?></button></div>
        <form method="post" action="<?= e(page_url('profile')) ?>">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="_auth_action" value="logout">
            <button class="button button--outline button--full" type="submit"><?= e(t('actions.logOut')) ?></button>
        </form>
        <p class="app-version">Weva v0.2 · <?= e($isEnglish ? 'Made with care in Douala' : 'Fait avec soin à Douala') ?></p>
    </section>

<?php elseif ($page === 'settings'): ?>
    <section class="container page-section narrow-page"><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'YOUR DETAILS, YOUR CHOICE' : 'VOS COORDONNÉES, VOTRE CHOIX') ?></p><h1><?= e(t('titles.settings')) ?></h1></div><div class="settings-profile"><div class="avatar"><?= e($profileInitials) ?></div><div><strong><?= e($profileDisplayName) ?></strong><span><?= e($profileRoleLabel) ?></span></div><a class="text-link" href="<?= e(page_url('profile')) ?>"><?= e(t('actions.modifyProfile')) ?></a></div>
        <section class="settings-group"><h2><?= e(t('settings.coordinates')) ?></h2><div class="settings-row"><div><strong><?= e(t('auth.phone')) ?></strong><span><?= e($authUser['phone_e164'] ?: ($isEnglish ? 'Not provided' : 'Non renseigné')) ?></span></div></div><div class="settings-row"><div><strong><?= e(t('auth.email')) ?></strong><span><?= e($authUser['email'] ?: ($isEnglish ? 'Not provided' : 'Non renseigné')) ?></span></div></div><div class="settings-row"><div><strong><?= e(t('auth.password')) ?></strong><span><?= e($isEnglish ? 'Reset it using a secure link.' : 'Réinitialisez-le avec un lien sécurisé.') ?></span></div><a class="text-link" href="<?= e(page_url('forgot-password')) ?>"><?= e($isEnglish ? 'Reset password' : 'Réinitialiser') ?></a></div></section>
        <?php if ($isProfessional): ?>
        <section class="settings-group"><h2><?= e(t('settings.verification')) ?></h2><div class="settings-row"><div><strong><?= e($isEnglish ? 'Identity' : 'Identité') ?></strong><span><?= e($isEnglish ? 'Verification status will appear here.' : 'Le statut de vérification apparaîtra ici.') ?></span></div><span class="status-pill"><?= e(t('labels.pending')) ?></span></div><div class="settings-row"><div><strong><?= e(t('settings.documents')) ?></strong><span><?= e($isEnglish ? 'Property documents' : 'Justificatifs des biens') ?></span></div><a class="button button--soft button--small" href="<?= e(page_url('publish-documents')) ?>"><?= e(t('actions.addDocument')) ?></a></div></section>
        <section class="settings-group"><h2><?= e(t('settings.payments')) ?></h2><div class="wallet-summary"><div><strong><?= e(t('settings.wallet')) ?></strong><span>300 FCFA</span><small><?= e(t('settings.balance')) ?></small></div><a class="text-link" href="<?= e(page_url('pricing')) ?>"><?= e(t('nav.pricing')) ?></a></div><div class="settings-row"><div><strong><?= e(t('settings.paymentMethods')) ?></strong><span><?= e($isEnglish ? 'No payment method connected.' : 'Aucun moyen de paiement connecté.') ?></span></div></div><div class="settings-row"><div><strong><?= e(t('settings.history')) ?></strong><span><?= e($isEnglish ? 'No transactions yet.' : 'Aucune transaction pour le moment.') ?></span></div><a class="text-link" href="<?= e(page_url('wallet')) ?>"><?= e($isEnglish ? 'View' : 'Voir') ?></a></div></section>
        <?php endif; ?>
        <section class="settings-group"><h2><?= e($isEnglish ? 'NOTIFICATIONS' : 'NOTIFICATIONS') ?></h2><?php foreach (($isEnglish ? ['New interested people|When someone shows interest', 'Shared numbers|When a contact shares their number', 'Availability reminders|Every 7 days per listing', 'Offers and discounts|Group discounts and promotions', 'Receive by SMS too|Helpful if you rarely open the app'] : ['Nouvelles personnes intéressées|Dès que quelqu’un se dit intéressé', 'Numéros partagés|Quand un contact partage son numéro', 'Rappels de disponibilité|Tous les 7 jours par annonce', 'Offres et remises|Remises de groupe, promotions', 'Recevoir aussi par SMS|Utile si vous ouvrez peu l’appli']) as $row): [$title, $desc] = explode('|', $row); ?><div class="settings-row"><div><strong><?= e($title) ?></strong><span><?= e($desc) ?></span></div><button class="switch-control is-on" type="button" role="switch" aria-checked="true" data-switch></button></div><?php endforeach; ?></section>
        <section class="settings-group"><h2><?= e(t('settings.language')) ?></h2><div class="language-choices"><a href="<?= e(switch_language_url('fr')) ?>" class="<?= $locale === 'fr' ? 'is-current' : '' ?>">Français</a><a href="<?= e(switch_language_url('en')) ?>" class="<?= $locale === 'en' ? 'is-current' : '' ?>">English</a></div></section>
        <form method="post" action="<?= e(page_url('settings')) ?>"><?= auth_csrf_field() ?><input type="hidden" name="_auth_action" value="logout"><button class="button button--outline button--full" type="submit"><?= e(t('actions.logOut')) ?></button></form>
    </section>

<?php elseif ($page === 'edit-listing'): ?>
    <?php require __DIR__ . '/listing-edit.php'; ?>

<?php elseif ($page === 'delete-listing'): ?>
    <?php require __DIR__ . '/listing-delete.php'; ?>

<?php elseif ($page === 'accept-first'): ?>
    <section class="container page-section narrow-page"><a class="back-link" href="<?= e(page_url('dashboard')) ?>"><?= icon('arrow-left') ?> <?= e($isEnglish ? 'Your spaces' : 'Vos espaces') ?></a><div class="bottom-sheet-demo"><span class="sheet-grabber"></span><span class="notification-icon notification-icon--peach"><?= icon('gift') ?></span><h1><?= e(t('owner.firstOffer')) ?></h1><p><?= e(t('owner.acceptFirstCopy')) ?></p><div class="request-property"><span class="avatar">AT</span><div><strong>Arnaud T.</strong><span><?= e(t('titles.listing')) ?> · <?= e(t('labels.weekend')) ?></span></div></div><div class="price-line"><span><?= e($isEnglish ? 'This contact' : 'Ce contact') ?></span><strong><s>300 FCFA</s> <b>0 FCFA</b></strong></div><p class="muted"><?= e(t('owner.priceLine')) ?> <a href="<?= e(page_url('pricing')) ?>"><?= e(t('nav.pricing')) ?></a></p><button class="button button--primary button--full" type="button" data-toast="<?= e($isEnglish ? 'First contact accepted for free in this demo.' : 'Premier contact accepté gratuitement dans cette démonstration.') ?>"><?= e($isEnglish ? 'Accept for free' : 'Accepter gratuitement') ?></button><a class="text-link centered-link" href="<?= e(page_url('dashboard')) ?>"><?= e(t('actions.later')) ?></a></div></section>

<?php elseif ($page === 'accept-single'): ?>
    <section class="container page-section narrow-page"><a class="back-link" href="<?= e(page_url('owner-requests')) ?>"><?= icon('arrow-left') ?> <?= e($isEnglish ? 'Your spaces' : 'Vos espaces') ?></a><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'NEW INTEREST' : 'NOUVEL INTÉRÊT') ?></p><h1><?= e(t('titles.accept-single')) ?></h1></div><div class="request-card"><div class="request-property"><span class="avatar">SN</span><div><strong>Sandrine N.</strong><span><?= e($isEnglish ? 'Street-level shop, Akwa' : 'Boutique au rez-de-chaussée, Akwa') ?> · <?= e(t('labels.week')) ?></span></div></div></div><div class="pricing-breakdown"><div><span><?= e(t('owner.acceptSingleHint')) ?></span><strong>150 FCFA</strong></div><div><span><?= e(t('owner.sheSees')) ?></span><strong>150 FCFA</strong></div><div class="cost-total"><span><?= e(t('owner.total')) ?></span><strong>300 FCFA</strong></div></div><h2><?= e($isEnglish ? 'Pay with' : 'Payer avec') ?></h2><div class="payment-options"><label class="payment-option is-selected"><input type="radio" name="pay" checked><span class="payment-logo">W</span><span><strong>Crédit Weva</strong><small><?= e(t('owner.walletAvailable')) ?></small></span></label><label class="payment-option"><input type="radio" name="pay"><span class="payment-logo payment-logo--mtn">MTN</span><span><strong>MTN Mobile Money</strong><small>•• 12</small></span></label><label class="payment-option"><input type="radio" name="pay"><span class="payment-logo payment-logo--orange">OM</span><span><strong>Orange Money</strong><small><?= e($isEnglish ? 'Add a number' : 'Ajouter un numéro') ?></small></span></label></div><div class="notice notice--olive"><?= icon('shield-check') ?> <?= e(t('owner.refund')) ?></div><p class="muted"><?= e(t('owner.groupHint')) ?></p><button class="button button--primary button--full" type="button" data-toast="<?= e($isEnglish ? 'Accept and payment preview.' : 'Aperçu de l’acceptation et du paiement.') ?>"><?= e($isEnglish ? 'Accept · pay with my credit' : 'Accepter · payer avec mon crédit') ?></button><a class="text-link centered-link" href="<?= e(page_url('owner-requests')) ?>"><?= e(t('actions.refuse')) ?></a></section>

<?php elseif ($page === 'accept-group'): ?>
    <section class="container page-section narrow-page"><a class="back-link" href="<?= e(page_url('owner-requests')) ?>"><?= icon('arrow-left') ?> <?= e($isEnglish ? 'Your spaces' : 'Vos espaces') ?></a><div class="page-heading"><p class="eyebrow"><?= e(t('owner.groupAcceptTitle')) ?></p><h1><?= e(t('titles.accept-group')) ?></h1><p><?= e(t('titles.listing')) ?> · Bonamoussadi</p></div><div class="group-people"><?php foreach (array_slice($requests, 1) as $request): ?><div class="owner-request-row"><span class="avatar"><?= e($request['initials']) ?></span><div><strong><?= e($request['name']) ?></strong><small><?= e(localized($request['intent'])) ?></small></div><span class="verified-pill"><?= icon('patch-check-fill') ?></span></div><?php endforeach; ?></div><div class="pricing-breakdown"><div><span>5 × 300 FCFA</span><strong>1 500 FCFA</strong></div><div><span><?= e($isEnglish ? 'Group discount' : 'Remise de groupe') ?></span><strong>−250 FCFA</strong></div><div class="cost-total"><span><?= e(t('owner.total')) ?></span><strong>1 250 FCFA</strong></div><p><?= e(t('owner.groupTotal')) ?></p></div><div class="payment-option"><span class="payment-logo payment-logo--mtn">MTN</span><span><strong>MTN Mobile Money</strong><small>•• 12</small></span><button class="text-link" type="button" data-toast="<?= e($isEnglish ? 'Payment method chooser preview.' : 'Aperçu du choix du moyen de paiement.') ?>"><?= e($isEnglish ? 'Change' : 'Changer') ?></button></div><div class="notice notice--olive"><?= icon('shield-check') ?> <?= e(t('owner.groupGuarantee')) ?></div><button class="button button--primary button--full" type="button" data-toast="<?= e($isEnglish ? 'Group acceptance payment preview.' : 'Aperçu de l’acceptation groupée.') ?>"><?= e($isEnglish ? 'Pay 1,250 FCFA and accept' : 'Payer 1 250 FCFA et accepter') ?></button></section>

<?php elseif ($page === 'contact-unlocked'): ?>
    <section class="container page-section narrow-page"><div class="success-hero"><span class="success-icon"><?= icon('telephone-fill') ?></span><p class="eyebrow"><?= e($isEnglish ? 'CONTACT UNLOCKED' : 'CONTACT DÉBLOQUÉ') ?></p><h1><?= e($page === 'contact-unlocked' ? t('titles.contact-unlocked') : t('titles.contact-flow')) ?></h1><p><?= e(t('owner.released')) ?></p></div><div class="request-progress"><span class="is-done"><?= e($isEnglish ? 'Request' : 'Demande') ?></span><span class="is-done"><?= e(t('labels.accepted')) ?></span><span class="is-done"><?= e($isEnglish ? 'Number' : 'Numéro') ?></span><span class="is-done">WhatsApp</span></div><div class="request-card"><div class="request-property"><span class="avatar">AT</span><div><strong>Arnaud T.</strong><span><?= e(t('titles.listing')) ?> · <?= e(t('labels.weekend')) ?></span></div></div><div class="contact-number"><span><?= e($isEnglish ? 'WhatsApp number' : 'Numéro WhatsApp') ?></span><strong>+237 6 00 00 00 01</strong></div></div><div class="message-preview"><div><strong><?= e($isEnglish ? 'Message ready to send' : 'Message prêt à envoyer') ?></strong><button class="text-link" type="button" data-toast="<?= e($isEnglish ? 'Message edit preview.' : 'Aperçu de modification du message.') ?>"><?= e($isEnglish ? 'Edit' : 'Modifier') ?></button></div><p><?= e(t('owner.preparedMessage')) ?></p></div><p class="privacy-note"><?= icon('bell') ?> <?= e($isEnglish ? 'Weva notifies Arnaud before opening WhatsApp.' : 'Weva prévient Arnaud avant d’ouvrir WhatsApp.') ?></p><a class="button button--whatsapp button--full" href="https://wa.me/237600000001?text=Bonjour%20Arnaud"><?= icon('whatsapp') ?> <?= e(t('actions.whatsapp')) ?></a><section class="detail-section"><h2><?= e($isEnglish ? 'After the visit' : 'Après la visite') ?></h2><div class="choice-pills"><button type="button" data-toast="<?= e($isEnglish ? 'Visit marked as scheduled.' : 'Visite marquée comme prévue.') ?>"><?= e($isEnglish ? 'Visit scheduled' : 'Visite prévue') ?></button><button type="button" data-toast="<?= e($isEnglish ? 'Listing marked as rented.' : 'Annonce marquée comme louée.') ?>"><?= e($isEnglish ? 'Rented to Arnaud' : 'Loué à Arnaud') ?></button><button type="button" data-toast="<?= e($isEnglish ? 'No follow-up selected.' : 'Pas de suite sélectionné.') ?>"><?= e($isEnglish ? 'No follow-up' : 'Pas de suite') ?></button></div></section></section>

<?php elseif ($page === 'help'): ?>
    <section class="container page-section narrow-page"><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'WEVA TRUST' : 'CONFIANCE WEVA') ?></p><h1><?= e(t('titles.help')) ?></h1><p><?= e(t('home.trustText')) ?></p></div><div class="process-list"><article><span class="process-number"><?= icon('person-check') ?></span><div><strong><?= e($isEnglish ? 'People are checked' : 'Les personnes sont vérifiées') ?></strong><p><?= e($isEnglish ? 'Phone and identity checks help build confidence between members.' : 'La vérification du téléphone et de l’identité renforce la confiance entre membres.') ?></p></div></article><article><span class="process-number"><?= icon('house-check') ?></span><div><strong><?= e($isEnglish ? 'Property documents are reviewed' : 'Les justificatifs des biens sont examinés') ?></strong><p><?= e($isEnglish ? 'Only listings reviewed by WEVA receive the verified property badge.' : 'Seules les annonces validées par WEVA reçoivent le badge « Bien vérifié ».') ?></p></div></article><article><span class="process-number"><?= icon('chat-square-text') ?></span><div><strong><?= e($isEnglish ? 'No internal messaging' : 'Pas de messagerie interne') ?></strong><p><?= e($isEnglish ? 'Weva uses clear request states. Phone numbers stay private until shared by both sides.' : 'Weva utilise des statuts clairs. Les numéros restent privés jusqu’à leur partage volontaire.') ?></p></div></article><article><span class="process-number"><?= icon('shield-lock') ?></span><div><strong><?= e($isEnglish ? 'Visit before you pay' : 'Visitez avant de payer') ?></strong><p><?= e(t('listing.noPay')) ?></p></div></article></div><a class="button button--primary button--full" href="<?= e(page_url('explore')) ?>"><?= e(t('actions.exploreSpaces')) ?></a></section>

<?php elseif ($page === 'contact-flow'): ?>
    <section class="container page-section flow-page"><div class="page-heading"><p class="eyebrow"><?= e($isEnglish ? 'A SIMPLE, PRIVATE INTRODUCTION' : 'UNE MISE EN RELATION SIMPLE ET PRIVÉE') ?></p><h1><?= e(t('titles.contact-flow')) ?></h1><p><?= e($isEnglish ? 'A clear request, a choice on each side and no messages stored on Weva.' : 'Une demande claire, un choix de chaque côté et aucun message conservé sur Weva.') ?></p></div><div class="flow-lanes"><section class="flow-lane"><h2><?= e($isEnglish ? 'RENTER · ARNAUD' : 'CHERCHEUR · ARNAUD') ?></h2><div class="flow-step"><?= icon('heart') ?><strong><?= e(t('actions.interested')) ?></strong><small><?= e($isEnglish ? 'Chooses a visit and a time' : 'Choisit la visite et le moment') ?></small></div><div class="flow-arrow">↓</div><div class="flow-step"><?= icon('bell') ?><strong><?= e($isEnglish ? 'Request accepted?' : 'Demande acceptée ?') ?></strong><small><?= e($isEnglish ? 'Mireille asks for his number' : 'Mireille demande son numéro') ?></small></div><div class="flow-branches"><div><?= icon('telephone') ?><strong><?= e($isEnglish ? 'Shares it' : 'Le partage') ?></strong><small><?= e($isEnglish ? 'Both numbers are revealed' : 'Les deux numéros sont visibles') ?></small></div><div><?= icon('hourglass-split') ?><strong><?= e($isEnglish ? 'No reply in 48h' : 'Pas de réponse sous 48 h') ?></strong><small><?= e($isEnglish ? 'Owner gets credit back' : 'Crédit rendu au propriétaire') ?></small></div></div><div class="flow-step flow-step--whatsapp"><?= icon('whatsapp') ?><strong><?= e(t('actions.whatsapp')) ?></strong><small><?= e($isEnglish ? 'A prepared message opens in WhatsApp' : 'Un message prêt s’ouvre dans WhatsApp') ?></small></div></section><section class="flow-lane"><h2><?= e($isEnglish ? 'OWNER · MIREILLE' : 'PROPRIÉTAIRE · MIREILLE') ?></h2><div class="flow-step"><?= icon('bell') ?><strong><?= e($isEnglish ? 'New interest notification' : 'Notification de nouvel intérêt') ?></strong><small><?= e($isEnglish ? 'Visit preference and verification badges' : 'Préférence de visite et badges de vérification') ?></small></div><div class="flow-arrow">↓</div><div class="flow-step"><strong><?= e($isEnglish ? 'Accept or decline' : 'Accepter ou refuser') ?></strong><small><?= e($isEnglish ? 'Declining is always free' : 'Refuser est toujours gratuit') ?></small></div><div class="flow-branches"><div><strong>0 FCFA</strong><small><?= e($isEnglish ? 'First accepted contact' : 'Premier contact accepté') ?></small></div><div><strong>300 FCFA</strong><small><?= e($isEnglish ? 'Then, less for groups' : 'Puis, moins cher en groupe') ?></small></div></div><div class="flow-step flow-step--whatsapp"><?= icon('telephone') ?><strong><?= e($isEnglish ? 'Number shared' : 'Numéro partagé') ?></strong><small><?= e($isEnglish ? 'Owner contacts renter directly' : 'Le propriétaire contacte directement') ?></small></div></section></div><div class="notice notice--olive flow-footnote"><?= icon('shield-check') ?> <?= e($isEnglish ? 'Every WEVA step updates a notification and request status. No private message is stored.' : 'Chaque étape WEVA met à jour une notification et le statut de la demande. Aucun message privé n’est conservé.') ?></div></section>

<?php else: ?>
    <section class="container page-section"><div class="empty-state"><span><?= icon('house-heart') ?></span><h1><?= e($pageHeading) ?></h1><p><?= e(t('home.ctaText')) ?></p><a class="button button--primary" href="<?= e(page_url('home')) ?>"><?= e(t('nav.home')) ?></a></div></section>
<?php endif; ?>

<?php
declare(strict_types=1);

$locale ??= 'fr';
$isAdmin ??= false;

require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin.php';
require_once __DIR__ . '/includes/listings.php';
require_once __DIR__ . '/includes/listing-media.php';
require_once __DIR__ . '/includes/collections.php';
require_once __DIR__ . '/includes/requests.php';
auth_start_session();
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, private');

$locale = $locale === 'en' ? 'en' : 'fr';

if (isset($_GET['p']) && is_string($_GET['p'])) {
    $page = preg_replace('/[^a-z0-9-]/', '', strtolower($_GET['p']));
} else {
    $page = $isAdmin ? 'login' : 'home';
}
$page = is_string($page) && $page !== '' ? $page : 'home';

auth_handle_post($page, $locale, $isAdmin);
$authUser = auth_current_user();

$publicPages = [
    'home', 'explore', 'listing', 'request', 'requests', 'favorites', 'compare',
    'login', 'register', 'register-user', 'forgot-password', 'reset-password',
    'agents', 'notifications', 'dashboard', 'agent-dashboard', 'pricing',
    'publish', 'publish-location', 'publish-details', 'publish-photos',
    'publish-tour', 'publish-documents', 'photo-guide', 'owner-requests',
    'owner-listings', 'wallet', 'settings', 'profile', 'edit-listing',
    'delete-listing', 'contact-flow', 'accept-first', 'accept-single',
    'accept-group', 'contact-unlocked', 'help',
];
$adminPages = ['login', 'dashboard', 'users', 'listings', 'verifications', 'requests', 'transactions', 'settings', 'audit'];
$validPages = $isAdmin ? $adminPages : $publicPages;
if (!in_array($page, $validPages, true)) {
    $page = $isAdmin ? 'login' : 'home';
}

$authUser = auth_current_user();
if ($isAdmin) {
    if ($page === 'login' && $authUser !== null) {
        auth_redirect_for_role((string) $authUser['role_code'], $locale);
    }
    if ($page !== 'login') {
        auth_require_roles(['admin'], $locale);
    }
} else {
    if (in_array($page, ['login', 'register', 'register-user'], true) && $authUser !== null) {
        auth_redirect_for_role((string) $authUser['role_code'], $locale);
    }

    $protectedPageRoles = [
        'request' => ['user', 'owner', 'agent'],
        'requests' => ['user', 'owner', 'agent'],
        'favorites' => ['user', 'owner', 'agent'],
        'compare' => ['user', 'owner', 'agent'],
        'notifications' => ['user', 'owner', 'agent'],
        'profile' => ['user', 'owner', 'agent'],
        'settings' => ['user', 'owner', 'agent'],
        'dashboard' => ['owner'],
        'agent-dashboard' => ['agent'],
        'publish' => ['owner', 'agent'],
        'publish-location' => ['owner', 'agent'],
        'publish-details' => ['owner', 'agent'],
        'publish-photos' => ['owner', 'agent'],
        'publish-tour' => ['owner', 'agent'],
        'publish-documents' => ['owner', 'agent'],
        'photo-guide' => ['owner', 'agent'],
        'owner-requests' => ['owner', 'agent'],
        'owner-listings' => ['owner', 'agent'],
        'wallet' => ['owner', 'agent'],
        'edit-listing' => ['owner', 'agent'],
        'delete-listing' => ['owner', 'agent'],
        'contact-flow' => ['owner', 'agent'],
        'accept-first' => ['owner', 'agent'],
        'accept-single' => ['owner', 'agent'],
        'accept-group' => ['owner', 'agent'],
        'contact-unlocked' => ['owner', 'agent'],
    ];
    if (isset($protectedPageRoles[$page])) {
        auth_require_roles($protectedPageRoles[$page], $locale);
    }
}

if (!$isAdmin && in_array($page, ['accept-first', 'accept-single', 'accept-group'], true)) {
    auth_redirect_to_page('owner-requests', $locale);
}
if (!$isAdmin && in_array($page, ['contact-flow', 'contact-unlocked'], true)) {
    auth_redirect_to_page('requests', $locale);
}

if (!$isAdmin && $page === 'photo-guide') {
    $photoListingId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    auth_redirect_to_page(
        $photoListingId !== false && $photoListingId !== null && $photoListingId > 0 ? 'publish-photos' : 'publish',
        $locale,
        false,
        $photoListingId !== false && $photoListingId !== null && $photoListingId > 0 ? ['id' => (int) $photoListingId] : []
    );
}

$authUser = auth_current_user();
if ($isAdmin) {
    weva_admin_handle_post($page, $locale, $authUser);
    weva_billing_handle_admin_post($page, $locale, $authUser);
} elseif (is_array($authUser)) {
    try {
        weva_billing_process_due_refunds(25);
    } catch (Throwable $error) {
        error_log('WEVA automatic refund processing failed: ' . $error->getMessage());
    }
}
listing_handle_post($page, $locale, $authUser, $isAdmin);
weva_request_handle_post($page, $locale, $authUser);

$listingFilters = [
    'q' => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
    'category' => is_string($_GET['category'] ?? null) ? $_GET['category'] : '',
    'min_price' => is_string($_GET['min_price'] ?? null) ? $_GET['min_price'] : '',
    'max_price' => is_string($_GET['max_price'] ?? null) ? $_GET['max_price'] : '',
    'sort' => is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'recommended',
    'verified' => (($_GET['verified'] ?? '') === '1'),
];
$listingCategories = listing_categories();
$listingTypes = listing_types();
$listings = listing_search($listingFilters);
$featured = listing_search(['sort' => 'recommended'], 3);
$myListings = [];
$myListingCounts = ['total' => 0, 'available' => 0, 'draft' => 0, 'hidden' => 0, 'rented' => 0];
$listingDetail = null;
$listingDetailImages = [];
$listingDetailAmenities = [];
$managedListing = null;
$managedListingImages = [];
$managedListingDocuments = [];
$managedListingAmenities = [];
$selectedListings = [];
$collectionFavoriteIds = [];
$collectionComparisonIds = [];
$requestListing = null;
$requestListingIsOwn = false;
$myRequests = [];
$professionalRequests = [];
$requestHistoryByRequestId = [];
$notificationItems = [];
$notificationUnreadCount = 0;
$walletBalance = 0;
$walletTransactions = [];
$billingRules = [];
$billingAdminConfig = [];
$adminBillingTransactions = [];
$adminBillingMetrics = ['transaction_count' => 0, 'total_debits' => 0, 'total_refunds' => 0];
$adminRequestItems = [];
$adminMetrics = [
    'users_total' => 0,
    'owners' => 0,
    'agents' => 0,
    'suspended_users' => 0,
    'requests_total' => 0,
    'transactions_total' => 0,
    'wallet_balance' => 0,
];
$adminUserFilters = ['q' => '', 'role' => '', 'status' => '', 'offset' => 0];
$adminUsers = [];
$adminListings = [];
$adminListingFilters = ['q' => '', 'status' => ''];
$adminCategories = [];
$adminListingTypes = [];
$adminAuditEvents = [];
$adminReviewListings = [];
$adminListingCounts = ['total' => 0, 'published' => 0, 'pending' => 0, 'verified' => 0];
$listingNotFound = false;

if (is_array($authUser) && in_array((string) $authUser['role_code'], ['owner', 'agent'], true)) {
    $myListings = listing_manager_list((int) $authUser['id']);
    $myListingCounts = listing_count_by_status((int) $authUser['id']);
}
if (is_array($authUser) && in_array((string) $authUser['role_code'], ['user', 'owner', 'agent'], true)) {
    $collectionFavoriteIds = collection_favorite_ids((int) $authUser['id']);
    $collectionComparisonIds = collection_comparison_ids((int) $authUser['id']);
    $notificationUnreadCount = weva_notification_unread_count((int) $authUser['id']);
    if ($page === 'notifications') {
        $notificationItems = weva_notifications_for_user((int) $authUser['id']);
    }
    if ($page === 'requests') {
        $myRequests = weva_request_list_for_user((int) $authUser['id']);
    }
    if (in_array((string) $authUser['role_code'], ['owner', 'agent'], true)
        && in_array($page, ['dashboard', 'agent-dashboard', 'owner-requests'], true)
    ) {
        $professionalRequests = weva_request_list_for_manager((int) $authUser['id']);
    }
    if (in_array((string) $authUser['role_code'], ['owner', 'agent'], true)) {
        $walletBalance = weva_billing_wallet_balance((int) $authUser['id']);
        if (in_array($page, ['wallet', 'settings'], true)) {
            $walletTransactions = weva_billing_wallet_transactions((int) $authUser['id']);
        }
    }
}

if (!$isAdmin && $page === 'pricing') {
    $billingRules = weva_billing_rules();
}
if ($isAdmin && $page === 'settings') {
    $billingAdminConfig = weva_billing_admin_config();
}
if ($isAdmin && $page === 'transactions') {
    $adminBillingTransactions = weva_billing_admin_transactions();
    $adminBillingMetrics = weva_billing_admin_metrics();
}
if ($isAdmin && in_array($page, ['dashboard', 'users'], true)) {
    $adminMetrics = weva_admin_dashboard_metrics();
}
if ($isAdmin && $page === 'users') {
    $adminUserFilters = [
        'q' => is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'], 0, 120)) : '',
        'role' => is_string($_GET['role'] ?? null) ? $_GET['role'] : '',
        'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
        'offset' => max(0, (int) ($_GET['offset'] ?? 0)),
    ];
    $adminUsers = weva_admin_user_list(
        $adminUserFilters['q'],
        $adminUserFilters['role'],
        $adminUserFilters['status'],
        50,
        $adminUserFilters['offset']
    );
}
if ($isAdmin && $page === 'listings') {
    $adminListingFilters = [
        'q' => is_string($_GET['q'] ?? null) ? trim(substr($_GET['q'], 0, 120)) : '',
        'status' => is_string($_GET['status'] ?? null) ? $_GET['status'] : '',
    ];
    $adminListings = listing_admin_all($adminListingFilters['q'], $adminListingFilters['status']);
}
if ($isAdmin && $page === 'settings') {
    $adminCategories = weva_admin_category_list();
    $adminListingTypes = weva_admin_listing_type_list();
}
if ($isAdmin && in_array($page, ['dashboard', 'audit'], true)) {
    $adminAuditEvents = weva_admin_audit_list($page === 'dashboard' ? 6 : 100);
}
if ($isAdmin && $page === 'requests') {
    $adminRequestItems = weva_request_admin_list();
}

if ($page === 'request') {
    $requestListingId = filter_var($_GET['listing_id'] ?? null, FILTER_VALIDATE_INT);
    if ($requestListingId !== false && $requestListingId !== null && $requestListingId > 0) {
        $requestListing = listing_find_public((int) $requestListingId, false);
        if (is_array($requestListing) && is_array($authUser)) {
            $requestListingIsOwn = listing_can_manage((int) $requestListing['id'], (int) $authUser['id']);
        }
    }
}

if ($myRequests !== [] || $professionalRequests !== []) {
    $requestIds = array_merge(
        array_column($myRequests, 'id'),
        array_column($professionalRequests, 'id')
    );
    $requestHistoryByRequestId = weva_request_history_for_ids($requestIds);
}

if ($page === 'home') {
    $listings = $featured;
}
if ($page === 'favorites' && is_array($authUser)) {
    $listings = collection_favorite_listings((int) $authUser['id']);
}

if ($page === 'listing') {
    $listingId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($listingId !== false && $listingId !== null && $listingId > 0) {
        if (is_array($authUser) && in_array((string) $authUser['role_code'], ['owner', 'agent'], true)) {
            $listingDetail = listing_find_managed((int) $listingId, (int) $authUser['id']);
        }
        $listingDetail ??= listing_find_public((int) $listingId, true);
    }
    if ($listingDetail === null) {
        $listingNotFound = true;
        http_response_code(404);
    } else {
        $listingDetailImages = listing_images((int) $listingDetail['id']);
        $amenityQuery = weva_db()->prepare(
            'SELECT amenity_code, label_fr, label_en FROM listing_amenities
             WHERE listing_id = ? ORDER BY id'
        );
        $amenityQuery->execute([(int) $listingDetail['id']]);
        $listingDetailAmenities = $amenityQuery->fetchAll();
    }
}

if (in_array($page, ['publish-location', 'publish-details', 'publish-photos', 'publish-tour', 'publish-documents', 'edit-listing', 'delete-listing'], true)) {
    $listingId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    if ($listingId !== false && $listingId !== null && $listingId > 0 && is_array($authUser)) {
        $managedListing = listing_find_managed((int) $listingId, (int) $authUser['id']);
        if ($managedListing !== null) {
            $managedListingImages = listing_images((int) $managedListing['id']);
            $managedListingDocuments = listing_documents((int) $managedListing['id']);
            $amenityQuery = weva_db()->prepare(
                'SELECT amenity_code FROM listing_amenities WHERE listing_id = ?'
            );
            $amenityQuery->execute([(int) $managedListing['id']]);
            $managedListingAmenities = $amenityQuery->fetchAll(PDO::FETCH_COLUMN);
        }
    }
    if ($managedListing === null) {
        $listingNotFound = true;
        http_response_code(404);
    }
}

if ($page === 'compare') {
    $selectedListings = listing_find_public_many($collectionComparisonIds);
}

if ($isAdmin && in_array($page, ['dashboard', 'listings', 'verifications', 'settings'], true)) {
    $adminReviewListings = listing_admin_review_list();
    $adminListingCounts = listing_admin_counts();
}
if ($isAdmin && $page === 'verifications' && isset($_GET['id'])) {
    $reviewListingId = filter_var($_GET['id'], FILTER_VALIDATE_INT);
    if ($reviewListingId !== false && $reviewListingId !== null && $reviewListingId > 0) {
        $adminReviewListings = array_values(array_filter(
            $adminReviewListings,
            static fn (array $listing): bool => (int) $listing['id'] === (int) $reviewListingId
        ));
    }
}

$authFlash = auth_flash_take();
$copy = require __DIR__ . '/i18n/' . ($locale === 'en' ? 'en' : 'fr') . '.php';

$pageTitle = $isAdmin
    ? ($page === 'login' ? t('admin.loginTitle') : t('admin.nav.' . $page))
    : t('titles.' . $page);
$documentTitle = 'WEVA · ' . $pageTitle;
require __DIR__ . '/includes/header.php';

if ($isAdmin) {
    require __DIR__ . '/views/admin.php';
} else {
    require __DIR__ . '/views/public.php';
}

require __DIR__ . '/includes/footer.php';

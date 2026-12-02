<?php
declare(strict_types=1);

$locale ??= 'fr';
$isAdmin ??= false;

require __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/auth.php';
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
$adminPages = ['login', 'dashboard', 'users', 'listings', 'verifications', 'requests', 'transactions', 'settings'];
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

$authFlash = auth_flash_take();
$copy = require __DIR__ . '/i18n/' . ($locale === 'en' ? 'en' : 'fr') . '.php';
require __DIR__ . '/includes/data.php';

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

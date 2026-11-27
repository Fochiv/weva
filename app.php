<?php
declare(strict_types=1);

$locale ??= 'fr';
$isAdmin ??= false;
$page = isset($_GET['p']) ? preg_replace('/[^a-z0-9-]/', '', strtolower((string) $_GET['p'])) : ($isAdmin ? 'login' : 'home');
$page = $page ?: 'home';

require __DIR__ . '/includes/helpers.php';
require __DIR__ . '/includes/data.php';
$copy = require __DIR__ . '/i18n/' . ($locale === 'en' ? 'en' : 'fr') . '.php';

$publicPages = [
    'home', 'explore', 'listing', 'request', 'requests', 'favorites', 'compare',
    'login', 'register', 'register-user', 'forgot-password', 'agents', 'notifications', 'dashboard', 'pricing',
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

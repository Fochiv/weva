<!doctype html>
<html lang="<?= e($locale) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#74163A">
    <meta name="description" content="<?= e(t('meta.description')) ?>">
    <meta name="csrf-token" content="<?= e(auth_csrf_token()) ?>">
    <title><?= e($documentTitle) ?></title>
    <link rel="manifest" href="<?= e(base_url('manifest.webmanifest')) ?>">
    <link rel="icon" href="<?= e(asset('icons/weva-192.png')) ?>" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=DM+Serif+Display&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= e(asset('css/app.css')) ?>?v=9" rel="stylesheet">
</head>
<body class="<?= $isAdmin ? 'admin-body' : 'public-body' ?>"
      data-locale="<?= e($locale) ?>"
      data-base-path="<?= e(app_base_path()) ?>"
      data-authenticated="<?= !$isAdmin && is_array($authUser) && in_array((string) $authUser['role_code'], ['user', 'owner', 'agent'], true) ? 'true' : 'false' ?>"
      data-collections-url="<?= e(base_url('collections.php')) ?>"
      data-login-url="<?= e(page_url('login')) ?>"
      data-collection-favorites="<?= e(json_encode(array_values($collectionFavoriteIds ?? []), JSON_UNESCAPED_SLASHES)) ?>"
      data-collection-comparisons="<?= e(json_encode(array_values($collectionComparisonIds ?? []), JSON_UNESCAPED_SLASHES)) ?>">
<?php if ($isAdmin): ?>
    <header class="admin-topbar">
        <a class="brand-mark" href="<?= e(page_url('dashboard')) ?>"><span class="brand-symbol"><?= icon('house-heart-fill') ?></span><span>WEVA <small><?= e(t('admin.workspace')) ?></small></span></a>
        <?php if ($page !== 'login'): ?>
            <nav class="admin-topnav" aria-label="<?= e(t('admin.navigation')) ?>">
                <?php foreach (['dashboard', 'users', 'listings', 'verifications', 'requests', 'transactions', 'audit', 'settings'] as $adminLink): ?>
                    <a class="<?= $page === $adminLink ? 'is-active' : '' ?>" href="<?= e(page_url($adminLink)) ?>"><?= e(t('admin.nav.' . $adminLink)) ?></a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
        <div class="language-switch language-switch--admin">
            <a class="<?= $locale === 'fr' ? 'is-current' : '' ?>" href="<?= e(switch_language_url('fr')) ?>">FR</a>
            <a class="<?= $locale === 'en' ? 'is-current' : '' ?>" href="<?= e(switch_language_url('en')) ?>">EN</a>
        </div>
        <?php if ($page !== 'login'): ?>
            <form method="post" action="<?= e(page_url($page)) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_auth_action" value="logout">
                <button class="button button--outline button--small" type="submit"><?= e(t('actions.logOut')) ?></button>
            </form>
        <?php endif; ?>
    </header>
    <main class="admin-shell">
<?php else: ?>
    <header class="site-header">
        <a class="brand-mark" href="<?= e(page_url('home')) ?>" aria-label="WEVA — <?= e(t('nav.home')) ?>">
            <span class="brand-symbol"><?= icon('house-heart-fill') ?></span><span>WEVA<small><?= e(t('brand.tagline')) ?></small></span>
        </a>
        <nav class="desktop-nav" aria-label="<?= e(t('nav.primary')) ?>">
            <?php foreach (['home', 'explore', 'agents', 'pricing'] as $navItem): ?>
                <a class="<?= $page === $navItem ? 'is-active' : '' ?>" href="<?= e(page_url($navItem)) ?>"><?= e(t('nav.' . $navItem)) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <div class="language-switch"><a class="<?= $locale === 'fr' ? 'is-current' : '' ?>" href="<?= e(switch_language_url('fr')) ?>">FR</a><span>·</span><a class="<?= $locale === 'en' ? 'is-current' : '' ?>" href="<?= e(switch_language_url('en')) ?>">EN</a></div>
            <a class="header-account" href="<?= e(page_url('profile')) ?>" aria-label="<?= e(t('nav.account')) ?>"><?= icon('person-circle') ?></a>
            <?php if ($authUser === null): ?>
                <a class="button button--small button--outline desktop-signin" href="<?= e(page_url('login')) ?>"><?= e(t('actions.signIn')) ?></a>
            <?php else: ?>
                <a class="button button--small button--outline desktop-signin" href="<?= e(page_url('profile')) ?>"><?= e(t('nav.account')) ?></a>
            <?php endif; ?>
            <button class="icon-button mobile-menu-toggle" type="button" data-menu-toggle aria-expanded="false" aria-label="<?= e(t('actions.openMenu')) ?>"><?= icon('list') ?></button>
        </div>
    </header>
    <div class="mobile-menu" data-mobile-menu hidden>
        <?php foreach (['home', 'explore', 'agents', 'pricing', 'login'] as $navItem): ?>
            <a href="<?= e(page_url($navItem)) ?>"><?= e(t('nav.' . $navItem)) ?></a>
        <?php endforeach; ?>
    </div>
    <main class="app-shell">
<?php endif; ?>

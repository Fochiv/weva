<?php if (!$isAdmin): ?>
    </main>
    <footer class="site-footer">
        <div class="footer-brand"><span class="brand-mark"><span class="brand-symbol"><?= icon('house-heart-fill') ?></span><span>WEVA<small><?= e(t('brand.tagline')) ?></small></span></span><p><?= e(t('brand.footer')) ?></p></div>
        <div class="footer-links">
            <div><strong><?= e(t('footer.explore')) ?></strong><a href="<?= e(page_url('explore')) ?>"><?= e(t('nav.explore')) ?></a><a href="<?= e(page_url('pricing')) ?>"><?= e(t('nav.pricing')) ?></a></div>
            <div><strong><?= e(t('footer.publish')) ?></strong><a href="<?= e(page_url('publish')) ?>"><?= e(t('actions.publishSpace')) ?></a><a href="<?= e(page_url('help')) ?>"><?= e(t('footer.help')) ?></a></div>
            <div><strong><?= e(t('footer.trust')) ?></strong><a href="<?= e(page_url('help')) ?>"><?= e(t('footer.safety')) ?></a><a href="<?= e(page_url('help')) ?>"><?= e(t('footer.about')) ?></a></div>
        </div>
        <small class="footer-legal">© <?= date('Y') ?> WEVA · <?= e(t('brand.tagline')) ?></small>
    </footer>
    <nav class="mobile-bottom-nav" aria-label="<?= e(t('nav.primary')) ?>">
        <?php foreach (['home', 'explore', 'favorites', 'requests', 'profile'] as $navItem): ?>
            <?php $navTarget = $navItem === 'requests' && $isProfessional ? 'owner-requests' : $navItem; ?>
            <a class="<?= $page === $navTarget || ($navItem === 'requests' && $page === 'requests') ? 'is-active' : '' ?>" href="<?= e(page_url($navTarget)) ?>">
                <span class="mobile-nav-icon"><?= icon(['home' => 'house', 'explore' => 'search', 'favorites' => 'heart', 'requests' => 'chat-square-text', 'profile' => 'person'][ $navItem ]) ?></span>
                <span><?= e(t('nav.' . $navItem)) ?></span>
                <?php if ($navItem === 'requests' && $notificationUnreadCount > 0): ?><b class="nav-count" aria-label="<?= e((string) $notificationUnreadCount) ?>"><?= min($notificationUnreadCount, 99) ?></b><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
<?php else: ?>
    </main>
<?php endif; ?>
<div class="toast-region" aria-live="polite" data-toast-region></div>
<script src="<?= e(asset('js/app.js')) ?>?v=6" defer></script>
</body>
</html>

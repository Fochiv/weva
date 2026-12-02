<?php if ($listingNotFound || $managedListing === null): ?>
    <section class="container page-section">
        <div class="empty-state">
            <h1><?= e(t('listingManagement.notFound')) ?></h1>
            <a class="button button--primary" href="<?= e(page_url('owner-listings')) ?>"><?= e(t('titles.owner-listings')) ?></a>
        </div>
    </section>
<?php else: ?>
    <section class="container page-section narrow-page">
        <a class="back-link" href="<?= e(listing_page_url('edit-listing', (int) $managedListing['id'], $locale)) ?>"><?= icon('arrow-left') ?> <?= e(t('titles.edit-listing')) ?></a>
        <div class="delete-dialog">
            <span class="delete-icon"><?= icon('trash3-fill') ?></span>
            <p class="eyebrow"><?= e($isEnglish ? 'THIS ACTION CANNOT BE UNDONE' : 'CETTE ACTION EST DÉFINITIVE') ?></p>
            <h1><?= e(t('titles.delete-listing')) ?></h1>
            <strong>« <?= e($managedListing['title'] !== '' ? $managedListing['title'] : t('listingManagement.draft')) ?> »</strong>
            <p><?= e(t('listingManagement.deleteConfirm')) ?></p>
            <div class="notice notice--peach"><?= icon('lightbulb-fill') ?> <?= e($isEnglish ? 'This removes the listing and deletes its uploaded photos and documents. If it is rented, mark it as rented instead.' : 'Cette action retire l’annonce et supprime ses photos et justificatifs téléversés. Si le bien est loué, marquez-le comme loué à la place.') ?></div>
            <form method="post" action="<?= e(listing_page_url('delete-listing', (int) $managedListing['id'], $locale)) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_listing_action" value="delete">
                <input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>">
                <button class="button button--danger button--full" type="submit"><?= e(t('actions.deleteForever')) ?></button>
            </form>
            <form method="post" action="<?= e(listing_page_url('delete-listing', (int) $managedListing['id'], $locale)) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_listing_action" value="set_state">
                <input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>">
                <input type="hidden" name="state" value="rented">
                <button class="button button--outline button--full" type="submit"><?= e(t('actions.markAsRented')) ?></button>
            </form>
            <a class="text-link centered-link" href="<?= e(page_url('owner-listings')) ?>"><?= e(t('actions.cancel')) ?></a>
        </div>
    </section>
<?php endif; ?>

<section class="admin-panel">
    <div class="admin-panel-heading">
        <div>
            <h2><?= e($page === 'listings' ? t('admin.listings') : t('admin.review')) ?></h2>
            <p><?= e($isEnglish ? 'Review uploaded property documents. The verified badge is enabled only after approval.' : 'Examinez les justificatifs transmis. Le badge vérifié est activé uniquement après validation.') ?></p>
        </div>
        <span class="admin-count"><?= count($adminReviewListings) ?></span>
    </div>
    <?php if ($adminReviewListings === []): ?>
        <div class="empty-state"><span><?= icon('file-earmark-check') ?></span><p><?= e(t('listingManagement.noReview')) ?></p></div>
    <?php else: ?>
        <div class="admin-review-list">
            <?php foreach ($adminReviewListings as $item): $documents = listing_documents((int) $item['id']); ?>
                <article class="admin-review-card">
                    <?php if ((int) ($item['cover_image_id'] ?? 0) > 0): ?><img src="<?= e(listing_media_url((int) $item['cover_image_id'])) ?>" alt="<?= e($item['title']) ?>"><?php endif; ?>
                    <div class="admin-review-copy">
                        <span class="status-pill status-pill--warning"><?= e($item['verification_status']) ?></span>
                        <h3><?= e($item['title']) ?></h3>
                        <p><?= e(listing_location_label($item)) ?> · <?= e(listing_format_amount((int) $item['price_amount'], $locale)) ?> FCFA</p>
                        <p><?= e($isEnglish ? 'Submitted by ' : 'Déposé par ') ?><?= e($item['owner_display_name'] ?: trim(($item['owner_first_name'] ?? '') . ' ' . ($item['owner_last_name'] ?? ''))) ?></p>
                        <div class="document-list">
                            <?php foreach ($documents as $document): ?>
                                <article><span class="document-icon"><?= icon('file-earmark-lock') ?></span><div><strong><?= e($document['original_name']) ?></strong><small><?= e($document['status']) ?></small></div><a class="button button--soft button--small" href="<?= e(listing_document_url((int) $document['id'])) ?>"><?= e(t('listingManagement.privateDocument')) ?></a></article>
                            <?php endforeach; ?>
                        </div>
                        <form method="post" action="<?= e(page_url($page)) ?>" class="admin-review-form">
                            <?= auth_csrf_field() ?>
                            <input type="hidden" name="_listing_action" value="review_verification">
                            <input type="hidden" name="listing_id" value="<?= (int) $item['id'] ?>">
                            <label class="form-label"><?= e(t('listingManagement.reviewNote')) ?><textarea class="form-control" name="review_note" rows="2" maxlength="1000"></textarea></label>
                            <div class="review-actions">
                                <button class="button button--primary button--small" type="submit" name="decision" value="approved"><?= icon('check-lg') ?> <?= e(t('listingManagement.approveVerification')) ?></button>
                                <button class="button button--outline button--small" type="submit" name="decision" value="rejected"><?= e(t('listingManagement.rejectVerification')) ?></button>
                            </div>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($listingNotFound || $managedListing === null): ?>
    <section class="container page-section">
        <div class="empty-state">
            <h1><?= e(t('listingManagement.notFound')) ?></h1>
            <a class="button button--primary" href="<?= e(page_url('owner-listings')) ?>"><?= e(t('titles.owner-listings')) ?></a>
        </div>
    </section>
<?php else: ?>
    <section class="container page-section narrow-page">
        <div class="page-heading page-heading--inline">
            <div>
                <p class="eyebrow"><?= e(listing_status_label($managedListing, $locale)) ?></p>
                <h1><?= e($managedListing['title'] !== '' ? $managedListing['title'] : t('titles.edit-listing')) ?></h1>
            </div>
            <a class="button button--soft" href="<?= e(page_url('owner-listings')) ?>"><?= e(t('actions.cancel')) ?></a>
        </div>
        <form method="post" action="<?= e(listing_page_url('edit-listing', (int) $managedListing['id'], $locale)) ?>">
            <?= auth_csrf_field() ?>
            <input type="hidden" name="_listing_action" value="update_listing">
            <input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>">
            <div class="form-grid-two">
                <label class="form-label"><?= e(t('publish.city')) ?><input class="form-control" name="city" required maxlength="120" value="<?= e($managedListing['city'] ?? '') ?>"></label>
                <label class="form-label"><?= e(t('publish.district')) ?><input class="form-control" name="district" required maxlength="120" value="<?= e($managedListing['district'] ?? '') ?>"></label>
            </div>
            <label class="form-label"><?= e(t('publish.street')) ?><input class="form-control" name="address_hint" maxlength="255" value="<?= e($managedListing['address_hint'] ?? '') ?>"></label>
            <label class="form-label"><?= e(t('listingManagement.type')) ?>
                <select class="form-select" name="type_code" required>
                    <?php foreach ($listingTypes as $type): ?>
                        <option value="<?= e($type['code']) ?>" <?= $managedListing['type_code'] === $type['code'] ? 'selected' : '' ?>><?= e($isEnglish ? $type['label_en'] : $type['label_fr']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="form-label"><?= e(t('publish.listingTitle')) ?><input class="form-control" name="title" required minlength="4" maxlength="200" value="<?= e($managedListing['title']) ?>"></label>
            <label class="form-label"><?= e($isEnglish ? 'Description' : 'Description') ?><textarea class="form-control" name="description" rows="5" required maxlength="5000"><?= e($managedListing['description']) ?></textarea></label>
            <div class="form-grid-two">
                <label class="form-label"><?= e(t('listingManagement.amount')) ?><input class="form-control" name="price_amount" type="number" min="1" required value="<?= (int) $managedListing['price_amount'] > 0 ? (int) $managedListing['price_amount'] : '' ?>"></label>
                <label class="form-label"><?= e(t('listingManagement.pricePeriod')) ?>
                    <select class="form-select" name="price_period">
                        <?php foreach (['month' => 'monthly', 'night' => 'nightly', 'day' => 'daily', 'total' => 'total'] as $period => $label): ?>
                            <option value="<?= e($period) ?>" <?= $managedListing['price_period'] === $period ? 'selected' : '' ?>><?= e(t('listingManagement.' . $label)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label class="form-label"><?= e(t('publish.advance')) ?><input class="form-control" name="advance_months" type="number" min="0" max="24" value="<?= (int) $managedListing['advance_months'] ?>"></label>
                <label class="form-label"><?= e(t('publish.deposit')) ?><input class="form-control" name="deposit_amount" type="number" min="0" value="<?= (int) $managedListing['deposit_amount'] ?>"></label>
                <label class="form-label"><?= e(t('publish.commission')) ?><input class="form-control" name="agency_fee_amount" type="number" min="0" value="<?= (int) $managedListing['agency_fee_amount'] ?>"></label>
                <label class="form-label"><?= e(t('publish.visitFee')) ?><input class="form-control" name="visit_fee_amount" type="number" min="0" value="<?= (int) $managedListing['visit_fee_amount'] ?>"></label>
                <label class="form-label"><?= e(t('publish.bedrooms')) ?><input class="form-control" name="bedrooms" type="number" min="0" max="50" value="<?= e((string) ($managedListing['bedrooms'] ?? '')) ?>"></label>
                <label class="form-label"><?= e(t('publish.showers')) ?><input class="form-control" name="bathrooms" type="number" min="0" max="50" value="<?= e((string) ($managedListing['bathrooms'] ?? '')) ?>"></label>
                <label class="form-label"><?= e(t('publish.area')) ?><input class="form-control" name="area_square_meters" type="number" min="0.01" step="0.01" max="100000" value="<?= e((string) ($managedListing['area_square_meters'] ?? '')) ?>"></label>
                <label class="form-label"><?= e(t('listingManagement.availableFrom')) ?><input class="form-control" name="available_from" type="date" value="<?= e((string) ($managedListing['available_from'] ?? '')) ?>"></label>
            </div>
            <label class="check-line"><input type="checkbox" name="furnished" value="1" <?= (int) $managedListing['furnished'] === 1 ? 'checked' : '' ?>> <?= e(t('publish.furnished')) ?></label>
            <h2><?= e(t('listingManagement.features')) ?></h2>
            <div class="tag-list">
                <?php foreach (listing_features() as $code => $feature): if ($code === 'furnished') continue; ?>
                    <label class="soft-tag"><input type="checkbox" name="features[]" value="<?= e($code) ?>" <?= in_array($code, $managedListingAmenities, true) ? 'checked' : '' ?>> <?= e($isEnglish ? $feature['en'] : $feature['fr']) ?></label>
                <?php endforeach; ?>
            </div>
            <button class="button button--primary button--full" type="submit"><?= e(t('actions.saveChanges')) ?></button>
        </form>

        <section class="detail-section">
            <h2><?= e(t('listingManagement.photos')) ?></h2>
            <p class="form-hint"><?= e(t('listingManagement.photosHelp')) ?></p>
            <form method="post" enctype="multipart/form-data" action="<?= e(listing_page_url('edit-listing', (int) $managedListing['id'], $locale)) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_listing_action" value="upload_photos">
                <input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>">
                <input class="form-control" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required data-upload-input data-max-files="4" data-max-bytes="1572864">
                <button class="button button--soft" type="submit"><?= e(t('listingManagement.uploadPhotos')) ?></button>
            </form>
            <?php if ($managedListingImages !== []): ?>
                <div class="photo-checklist">
                    <?php foreach ($managedListingImages as $image): ?>
                        <article class="photo-room is-complete">
                            <img src="<?= e(listing_media_url((int) $image['id'], true)) ?>" alt="<?= e($image['alt_text_fr']) ?>">
                            <span><?= e($image['alt_text_fr']) ?></span>
                            <form method="post" action="<?= e(listing_page_url('edit-listing', (int) $managedListing['id'], $locale)) ?>">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="_listing_action" value="remove_photo">
                                <input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>">
                                <input type="hidden" name="photo_id" value="<?= (int) $image['id'] ?>">
                                <button class="icon-button" type="submit" aria-label="<?= e(t('listingManagement.removePhoto')) ?>"><?= icon('trash3') ?></button>
                            </form>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p><?= e(t('listingManagement.noPhotos')) ?></p>
            <?php endif; ?>
        </section>
        <a class="button button--soft button--full" href="<?= e(listing_page_url('publish-documents', (int) $managedListing['id'], $locale)) ?>"><?= e(t('listingManagement.documents')) ?></a>
        <div class="notice notice--soft"><?= icon('lock-fill') ?> <?= e(t('listingManagement.verifiedPending')) ?></div>
        <?php if ($managedListing['status'] === 'draft'): ?>
            <form method="post" action="<?= e(listing_page_url('edit-listing', (int) $managedListing['id'], $locale)) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_listing_action" value="publish">
                <input type="hidden" name="listing_id" value="<?= (int) $managedListing['id'] ?>">
                <button class="button button--primary button--full" type="submit"><?= e(t('actions.publishNow')) ?></button>
            </form>
        <?php endif; ?>
        <a class="danger-link" href="<?= e(listing_page_url('delete-listing', (int) $managedListing['id'], $locale)) ?>"><?= e(t('actions.deleteListing')) ?></a>
    </section>
<?php endif; ?>

<section class="admin-panel">
    <div class="admin-panel-heading">
        <div>
            <h2><?= e(t('admin.allListings')) ?></h2>
            <p><?= e(t('admin.realListings')) ?> · <?= e(number_format($adminListingCounts['total'])) ?></p>
        </div>
    </div>
    <form class="admin-toolbar" method="get" action="<?= e(page_url('listings')) ?>">
        <input type="hidden" name="p" value="listings">
        <label class="admin-search">
            <?= icon('search') ?>
            <input type="search" name="q" value="<?= e($adminListingFilters['q']) ?>" maxlength="120" placeholder="<?= e(t('admin.searchListings')) ?>">
        </label>
        <label class="visually-hidden" for="admin-listing-status"><?= e(t('admin.listingStatus')) ?></label>
        <select class="form-select" id="admin-listing-status" name="status">
            <option value=""><?= e(t('admin.allStatuses')) ?></option>
            <?php foreach (['published', 'draft', 'hidden'] as $statusCode): ?>
                <option value="<?= e($statusCode) ?>" <?= $adminListingFilters['status'] === $statusCode ? 'selected' : '' ?>><?= e(t('admin.listingStatuses.' . $statusCode)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button button--soft button--small" type="submit"><?= e(t('actions.search')) ?></button>
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th><?= e(t('admin.listing')) ?></th><th><?= e(t('admin.owner')) ?></th>
                <th><?= e(t('admin.listingStatus')) ?></th><th><?= e(t('admin.verificationStatus')) ?></th>
                <th><?= e(t('admin.updated')) ?></th><th></th>
            </tr></thead>
            <tbody>
            <?php if ($adminListings === []): ?>
                <tr><td colspan="6"><?= e(t('admin.noListings')) ?></td></tr>
            <?php else: foreach ($adminListings as $listing):
                $ownerName = trim((string) ($listing['owner_display_name'] ?: ((string) ($listing['owner_first_name'] ?? '') . ' ' . (string) ($listing['owner_last_name'] ?? ''))));
                $verificationCode = (string) $listing['verification_status'];
                $verificationKey = match ($verificationCode) {
                    'verified' => 'verified',
                    'pending' => 'pending',
                    'rejected' => 'rejected',
                    default => 'unverified',
                };
            ?>
                <tr>
                    <td>
                        <strong><?= e($listing['title']) ?></strong>
                        <small><?= e(listing_location_label($listing)) ?></small>
                        <small><?= e($listing['category_label_' . $locale]) ?><?= !empty($listing['type_label_' . $locale]) ? ' · ' . e($listing['type_label_' . $locale]) : '' ?> · <?= e(listing_format_amount((int) $listing['price_amount'], $locale)) ?> FCFA</small>
                    </td>
                    <td><?= e($ownerName !== '' ? $ownerName : t('admin.unnamedMember')) ?></td>
                    <td><span class="status-pill"><?= e(t('admin.listingStatuses.' . $listing['status'])) ?></span></td>
                    <td><span class="status-pill <?= $verificationCode === 'verified' ? 'status-pill--accepted' : ($verificationCode === 'pending' ? 'status-pill--warning' : '') ?>"><?= e(t('admin.verificationStatuses.' . $verificationKey)) ?></span></td>
                    <td><?= e(date('Y-m-d', strtotime((string) $listing['updated_at']) ?: time())) ?></td>
                    <td>
                        <?php if (in_array($verificationCode, ['pending', 'rejected'], true)): ?>
                            <a class="button button--soft button--small" href="<?= e(page_url('verifications') . '&id=' . (int) $listing['id']) ?>"><?= e(t('admin.reviewDocuments')) ?></a>
                        <?php else: ?><span class="muted">—</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

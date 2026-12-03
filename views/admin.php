<?php
$isEnglish = $locale === 'en';
$adminAuthMessages = [
    'csrf_expired' => ['fr' => 'Le formulaire a expiré. Réessayez.', 'en' => 'The form expired. Please try again.'],
    'login_invalid' => ['fr' => 'Identifiants incorrects ou compte indisponible.', 'en' => 'The credentials are incorrect or the account is unavailable.'],
];
$adminAuthNotice = is_array($authFlash ?? null) && isset($adminAuthMessages[$authFlash['key'] ?? ''])
    ? $adminAuthMessages[$authFlash['key']][$locale]
    : null;
$adminListingNotice = is_array($authFlash ?? null)
    && isset($authFlash['key'])
    && isset($copy['listingManagement']['flash'][$authFlash['key']])
        ? t('listingManagement.flash.' . $authFlash['key'])
        : null;
$adminBillingMessages = [
    'billing_rules_saved' => 'billing.rulesSaved',
    'billing_rules_invalid' => 'billing.rulesInvalid',
    'billing_rules_error' => 'billing.rulesError',
    'billing_rules_forbidden' => 'billing.rulesForbidden',
];
$adminBillingNotice = is_array($authFlash ?? null) && isset($adminBillingMessages[$authFlash['key'] ?? ''])
    ? t($adminBillingMessages[$authFlash['key']])
    : null;
$adminOperationMessages = [
    'admin_user_suspended' => 'admin.userSuspendedNotice',
    'admin_user_reactivated' => 'admin.userReactivatedNotice',
    'admin_category_saved' => 'admin.categorySavedNotice',
    'admin_action_invalid' => 'admin.actionInvalid',
    'admin_action_failed' => 'admin.actionFailed',
    'admin_csrf' => 'admin.csrfExpired',
];
$adminOperationNotice = is_array($authFlash ?? null) && isset($adminOperationMessages[$authFlash['key'] ?? ''])
    ? t($adminOperationMessages[$authFlash['key']])
    : null;
if ($page === 'login'): ?>
    <section class="admin-login-wrap">
        <div class="admin-login-card">
            <span class="admin-login-mark"><?= icon('house-heart-fill') ?></span>
            <p class="eyebrow"><?= e(t('admin.workspace')) ?></p>
            <h1><?= e(t('admin.loginTitle')) ?></h1>
            <p><?= e(t('admin.loginHint')) ?></p>
            <form method="post" action="<?= e(page_url('login')) ?>">
                <?= auth_csrf_field() ?>
                <input type="hidden" name="_auth_action" value="login">
                <label class="form-label"><?= e(t('admin.email')) ?><input class="form-control" name="identifier" type="email" autocomplete="username" required></label>
                <label class="form-label"><?= e(t('admin.password')) ?><input class="form-control" name="password" type="password" autocomplete="current-password" maxlength="72" required></label>
                <button class="button button--primary button--full" type="submit"><?= e(t('nav.login')) ?> <?= icon('arrow-right') ?></button>
            </form>
            <?php if ($adminAuthNotice !== null): ?><div class="notice notice--peach" role="alert"><?= icon('info-circle') ?> <?= e($adminAuthNotice) ?></div><?php endif; ?>
            <div class="notice notice--soft"><?= icon('lock-fill') ?> <?= e($isEnglish ? 'Administrator accounts are created through a private server command, never through public sign-up.' : 'Les comptes administrateur sont créés par une commande privée sur le serveur, jamais par une inscription publique.') ?></div>
            <a class="text-link centered-link" href="<?= e(base_url($locale . '/')) ?>"><?= icon('arrow-left') ?> <?= e($isEnglish ? 'Return to public site' : 'Retour au site public') ?></a>
        </div>
    </section>
<?php else: ?>
    <div class="admin-heading"><div><p class="eyebrow"><?= e(t('admin.workspace')) ?></p><h1><?= e(t('admin.nav.' . $page)) ?></h1><p><?= e(t('admin.today')) ?> · <?= e(date($isEnglish ? 'M j, Y' : 'd/m/Y')) ?></p></div><span class="button button--outline"><?= icon('person-circle') ?> <?= e(t('admin.administrator')) ?></span></div>
    <?php if ($adminListingNotice !== null): ?><div class="notice notice--soft" role="status"><?= e($adminListingNotice) ?></div><?php endif; ?>
    <?php if ($adminBillingNotice !== null): ?><div class="notice notice--soft" role="status"><?= e($adminBillingNotice) ?></div><?php endif; ?>
    <?php if ($adminOperationNotice !== null): ?><div class="notice notice--soft" role="status"><?= e($adminOperationNotice) ?></div><?php endif; ?>
    <?php if ($page === 'dashboard'): ?>
        <div class="admin-metric-grid">
            <?php foreach ([
                ['people', number_format($adminMetrics['users_total']), 'users'],
                ['person-badge', number_format($adminMetrics['owners']), 'owners'],
                ['person-workspace', number_format($adminMetrics['agents']), 'agents'],
                ['houses', number_format($adminListingCounts['total']), 'listings'],
                ['hourglass-split', number_format($adminListingCounts['pending']), 'pendingListings'],
                ['patch-check-fill', number_format($adminListingCounts['verified']), 'verifiedListings'],
                ['pause-circle', number_format($adminMetrics['suspended_users']), 'suspendedUsers'],
                ['chat-square-text', number_format($adminMetrics['requests_total']), 'requests'],
                ['receipt', number_format($adminMetrics['transactions_total']), 'transactions'],
                ['coin', weva_billing_format_balance($adminMetrics['wallet_balance'], $locale), 'credits'],
            ] as [$iconName, $value, $label]): ?><article class="admin-metric"><span><?= icon($iconName) ?></span><small><?= e(t('admin.' . $label)) ?></small><strong><?= e($value) ?></strong><em><?= e(t('admin.liveDatabaseValue')) ?></em></article><?php endforeach; ?>
        </div>
        <div class="admin-two-col">
            <section class="admin-panel"><div class="admin-panel-heading"><div><h2><?= e(t('admin.review')) ?></h2><p><?= e(t('admin.pendingDocuments')) ?></p></div><span class="admin-count"><?= count($adminReviewListings) ?></span></div>
                <?php if ($adminReviewListings === []): ?><p class="muted"><?= e(t('listingManagement.noReview')) ?></p><?php else: foreach (array_slice($adminReviewListings, 0, 3) as $review): ?><div class="review-row"><span class="review-icon"><?= icon('file-earmark-check') ?></span><div><strong><?= e($review['title']) ?></strong><small><?= e(listing_location_label($review)) ?> · <?= e(t('admin.verificationStatuses.' . $review['verification_status'])) ?></small></div><a class="button button--soft button--small" href="<?= e(page_url('verifications') . '&id=' . (int) $review['id']) ?>"><?= e(t('admin.view')) ?></a></div><?php endforeach; endif; ?>
            </section>
            <?php require __DIR__ . '/admin-audit.php'; ?>
        </div>
        <section class="admin-panel"><div class="admin-panel-heading"><div><h2><?= e($isEnglish ? 'Listings to review' : 'Annonces à examiner') ?></h2><p><?= e($isEnglish ? 'Actual submissions waiting for a decision' : 'Annonces actuellement en attente d’une décision') ?></p></div><a class="button button--primary button--small" href="<?= e(page_url('verifications')) ?>"><?= e(t('actions.viewAll')) ?> <?= icon('arrow-right') ?></a></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th><?= e($isEnglish ? 'Listing' : 'Annonce') ?></th><th><?= e($isEnglish ? 'Owner' : 'Propriétaire') ?></th><th><?= e(t('admin.status')) ?></th><th><?= e($isEnglish ? 'Updated' : 'Mise à jour') ?></th><th></th></tr></thead><tbody><?php if ($adminReviewListings === []): ?><tr><td colspan="5"><?= e(t('listingManagement.noReview')) ?></td></tr><?php else: foreach (array_slice($adminReviewListings, 0, 5) as $row): ?><tr><td><strong><?= e($row['title']) ?></strong><small><?= e(listing_location_label($row)) ?></small></td><td><?= e($row['owner_display_name'] ?: trim(($row['owner_first_name'] ?? '') . ' ' . ($row['owner_last_name'] ?? ''))) ?></td><td><span class="status-pill status-pill--warning"><?= e($row['verification_status']) ?></span></td><td><?= e($row['updated_at']) ?></td><td><a class="text-link" href="<?= e(page_url('verifications')) ?>"><?= e(t('admin.view')) ?> <?= icon('arrow-right') ?></a></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
    <?php elseif ($page === 'users'): ?>
        <?php require __DIR__ . '/admin-users.php'; ?>
    <?php elseif ($page === 'listings'): ?>
        <?php require __DIR__ . '/admin-listings.php'; ?>
    <?php elseif ($page === 'verifications'): ?>
        <?php require __DIR__ . '/admin-verifications.php'; ?>
    <?php elseif ($page === 'audit'): ?>
        <?php require __DIR__ . '/admin-audit.php'; ?>
        <?php require __DIR__ . '/admin-verifications.php'; ?>
    <?php elseif ($page === 'requests'): ?>
        <section class="admin-panel">
            <div class="admin-panel-heading"><div><h2><?= e(t('admin.requests')) ?></h2><p><?= e($isEnglish ? 'Live request statuses and credited refunds' : 'Demandes réelles, statuts et crédits remboursés') ?></p></div><span class="admin-count"><?= count($adminRequestItems) ?></span></div>
            <div class="admin-table-wrap"><table class="admin-table"><thead><tr>
                <th><?= e($isEnglish ? 'Request' : 'Demande') ?></th><th><?= e($isEnglish ? 'Requester' : 'Demandeur') ?></th>
                <th><?= e($isEnglish ? 'Listing / owner' : 'Annonce / propriétaire') ?></th><th><?= e(t('admin.status')) ?></th>
                <th><?= e($isEnglish ? 'Accepted' : 'Acceptée') ?></th><th><?= e($isEnglish ? 'Number shared' : 'Numéro partagé') ?></th>
                <th><?= e($isEnglish ? 'Charged' : 'Débit') ?></th><th><?= e($isEnglish ? 'Refund' : 'Remboursement') ?></th>
            </tr></thead><tbody>
                <?php if ($adminRequestItems === []): ?><tr><td colspan="8"><?= e($isEnglish ? 'No contact requests have been created.' : 'Aucune demande de contact pour le moment.') ?></td></tr>
                <?php else: foreach ($adminRequestItems as $requestItem): ?>
                    <tr>
                        <td><strong>#<?= (int) $requestItem['id'] ?></strong><small><?= e($requestItem['created_at']) ?></small></td>
                        <td><?= e($requestItem['requester_name'] !== '' ? $requestItem['requester_name'] : ($isEnglish ? 'WEVA member' : 'Membre WEVA')) ?></td>
                        <td><?= e($requestItem['listing_title']) ?><small><?= e($requestItem['owner_name'] !== '' ? $requestItem['owner_name'] : ($isEnglish ? 'Listing owner' : 'Propriétaire')) ?></small></td>
                        <td><?= e(weva_request_status_label($requestItem['status'], $locale)) ?></td>
                        <td><?= e($requestItem['accepted_at'] ?: '—') ?></td>
                        <td><?= e($requestItem['phone_shared_at'] !== null ? ($isEnglish ? 'Yes' : 'Oui') : ($isEnglish ? 'No' : 'Non')) ?></td>
                        <td><?= e(weva_billing_format_balance((int) $requestItem['charged_amount'], $locale)) ?></td>
                        <td><?= e((int) $requestItem['refunded_amount'] > 0 ? weva_billing_format_balance((int) $requestItem['refunded_amount'], $locale) : '—') ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
    <?php elseif ($page === 'transactions'): ?>
        <div class="admin-metric-grid admin-metric-grid--small">
            <?php foreach ([
                [$isEnglish ? 'Contact debits' : 'Débits de contacts', weva_billing_format_balance($adminBillingMetrics['total_debits'], $locale)],
                [$isEnglish ? 'Refunded credits' : 'Crédits remboursés', weva_billing_format_balance($adminBillingMetrics['total_refunds'], $locale)],
                [$isEnglish ? 'Recorded transactions' : 'Transactions enregistrées', number_format($adminBillingMetrics['transaction_count'])],
            ] as [$metricLabel, $metricValue]): ?><article class="admin-metric"><small><?= e($metricLabel) ?></small><strong><?= e($metricValue) ?></strong><em><?= e($isEnglish ? 'All recorded time' : 'Depuis le démarrage') ?></em></article><?php endforeach; ?>
        </div>
        <section class="admin-panel">
            <div class="admin-panel-heading"><div><h2><?= e(t('admin.transactions')) ?></h2><p><?= e($isEnglish ? 'Real WEVA credit charges and refunds' : 'Débits et remboursements réels du crédit WEVA') ?></p></div></div>
            <div class="notice notice--soft"><?= icon('info-circle') ?> <span><?= e(t('billing.noProvider')) ?></span></div>
            <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th><?= e($isEnglish ? 'Reference' : 'Référence') ?></th><th><?= e($isEnglish ? 'Member' : 'Membre') ?></th><th><?= e($isEnglish ? 'Listing' : 'Annonce') ?></th><th><?= e($isEnglish ? 'Type' : 'Type') ?></th><th><?= e($isEnglish ? 'Method' : 'Moyen') ?></th><th><?= e(t('admin.status')) ?></th><th><?= e($isEnglish ? 'Amount' : 'Montant') ?></th><th><?= e($isEnglish ? 'Date' : 'Date') ?></th></tr></thead><tbody>
                <?php if ($adminBillingTransactions === []): ?><tr><td colspan="8"><?= e(t('billing.noAdminTransactions')) ?></td></tr>
                <?php else: foreach ($adminBillingTransactions as $transaction):
                    $transactionTypeLabel = match ($transaction['transaction_type']) {
                        'contact_free' => t('billing.transactionFree'),
                        'contact_charge' => t('billing.transactionCharge'),
                        'refund' => t('billing.transactionRefund'),
                        default => $isEnglish ? 'Wallet transaction' : 'Opération du portefeuille',
                    };
                    $memberName = trim((string) ($transaction['display_name'] ?: trim((string) $transaction['first_name'] . ' ' . (string) $transaction['last_name'])));
                ?>
                    <tr>
                        <td><strong>TX-<?= (int) $transaction['id'] ?></strong><?php if (!empty($transaction['request_id'])): ?><small>#<?= (int) $transaction['request_id'] ?></small><?php endif; ?></td>
                        <td><?= e($memberName !== '' ? $memberName : ($isEnglish ? 'WEVA member' : 'Membre WEVA')) ?></td>
                        <td><?= e($transaction['listing_title'] ?: '—') ?></td>
                        <td><?= e($transactionTypeLabel) ?></td>
                        <td><?= e($transaction['provider_code'] ?: t('billing.internalWallet')) ?></td>
                        <td><?= e($transaction['status'] === 'completed' ? t('billing.transactionStatusCompleted') : $transaction['status']) ?></td>
                        <td><strong><?= e(weva_billing_format_amount((int) $transaction['amount'], $locale)) ?></strong></td>
                        <td><?= e($transaction['created_at']) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody></table></div>
        </section>
    <?php elseif ($page === 'settings'): ?>
        <div class="admin-settings-layout">
            <nav class="admin-settings-nav">
                <a class="is-active" href="#categories"><?= e(t('admin.categoriesAndTypes')) ?></a>
                <a href="#pricing"><?= e(t('billing.pricingRules')) ?></a>
                <a href="#verification"><?= e(t('admin.verificationRules')) ?></a>
                <a href="#languages"><?= e(t('admin.languages')) ?></a>
                <a href="#content"><?= e(t('admin.platformContent')) ?></a>
            </nav>
            <section class="admin-panel">
                <div id="categories"><h2><?= e(t('admin.categoriesAndTypes')) ?></h2><p><?= e(t('admin.categorySettingsDescription')) ?></p>
                    <?php if ($adminCategories === []): ?><p class="muted"><?= e(t('admin.noCategories')) ?></p><?php else: foreach ($adminCategories as $category): $categoryActive = (int) $category['is_active'] === 1; ?>
                        <div class="settings-row">
                            <div><strong><?= e($category['label_' . $locale]) ?></strong><span><?= e((string) $category['code']) ?> · <?= e(number_format((int) $category['listing_count'])) ?> <?= e(t('admin.listingsInCategory')) ?></span></div>
                            <form method="post" action="<?= e(page_url('settings')) ?>">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="_admin_action" value="set_category_status">
                                <input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>">
                                <input type="hidden" name="active" value="<?= $categoryActive ? '0' : '1' ?>">
                                <button class="button button--small <?= $categoryActive ? 'button--outline' : 'button--soft' ?>" type="submit"><?= e(t($categoryActive ? 'admin.disableCategory' : 'admin.enableCategory')) ?></button>
                            </form>
                        </div>
                    <?php endforeach; endif; ?>
                    <h3 class="admin-settings-subtitle"><?= e(t('admin.propertyTypes')) ?></h3>
                    <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th><?= e(t('admin.propertyType')) ?></th><th><?= e(t('admin.category')) ?></th><th><?= e(t('admin.accountStatus')) ?></th><th><?= e(t('admin.listingsInCategory')) ?></th></tr></thead><tbody>
                        <?php if ($adminListingTypes === []): ?><tr><td colspan="4"><?= e(t('admin.noPropertyTypes')) ?></td></tr>
                        <?php else: foreach ($adminListingTypes as $type): ?>
                            <tr><td><?= e($type['label_' . $locale]) ?><small><?= e($type['code']) ?></small></td><td><?= e($type['category_label_' . $locale]) ?></td><td><?= e(t((int) $type['is_active'] === 1 ? 'admin.enabled' : 'admin.disabled')) ?></td><td><?= e(number_format((int) $type['listing_count'])) ?></td></tr>
                        <?php endforeach; endif; ?>
                    </tbody></table></div>
                </div>
                <hr>
                <form id="pricing" method="post" action="<?= e(page_url('settings')) ?>" class="admin-pricing-form">
                    <?= auth_csrf_field() ?><input type="hidden" name="_billing_action" value="save_rules">
                    <h2><?= e(t('billing.pricingRules')) ?></h2>
                    <p><?= e(t('billing.firstFree')) ?></p>
                    <div class="form-grid-two">
                        <label class="form-label"><?= e(t('billing.individualTier')) ?><span class="input-with-suffix"><input class="form-control" name="pricing[individual_amount]" type="number" min="0" max="10000000" step="1" required value="<?= (int) $billingAdminConfig['individual_amount'] ?>"><span>FCFA / <?= e(t('labels.perPerson')) ?></span></span></label>
                        <label class="form-label"><?= e(t('billing.groupFiveTier')) ?><span class="input-with-suffix"><input class="form-control" name="pricing[group_5_amount]" type="number" min="0" max="10000000" step="1" required value="<?= (int) $billingAdminConfig['group_5_amount'] ?>"><span>FCFA / <?= e(t('labels.perPerson')) ?></span></span></label>
                        <label class="form-label"><?= e(t('billing.groupFiveMin')) ?><input class="form-control" name="pricing[group_5_min]" type="number" min="2" max="100" step="1" required value="<?= (int) $billingAdminConfig['group_5_min'] ?>"></label>
                        <label class="form-label"><?= e(t('billing.groupTenTier')) ?><span class="input-with-suffix"><input class="form-control" name="pricing[group_10_amount]" type="number" min="0" max="10000000" step="1" required value="<?= (int) $billingAdminConfig['group_10_amount'] ?>"><span>FCFA / <?= e(t('labels.perPerson')) ?></span></span></label>
                        <label class="form-label"><?= e(t('billing.groupTenMin')) ?><input class="form-control" name="pricing[group_10_min]" type="number" min="3" max="1000" step="1" required value="<?= (int) $billingAdminConfig['group_10_min'] ?>"></label>
                        <label class="form-label"><?= e(t('billing.refundHours')) ?><input class="form-control" name="pricing[refund_hours]" type="number" min="1" max="720" step="1" required value="<?= (int) $billingAdminConfig['refund_hours'] ?>"></label>
                    </div>
                    <p class="muted"><?= e(t('billing.noProvider')) ?></p>
                    <button class="button button--primary" type="submit"><?= e(t('billing.saveRules')) ?></button>
                </form>
                <hr>
                <div id="verification"><h2><?= e(t('admin.verificationRules')) ?></h2><p><?= e(t('admin.verificationPolicy')) ?></p>
                    <div class="settings-row"><div><strong><?= e(t('admin.pendingDocuments')) ?></strong><span><?= e(number_format($adminListingCounts['pending'])) ?></span></div><span class="status-pill status-pill--warning"><?= e(t('admin.verificationStatuses.pending')) ?></span></div>
                    <div class="settings-row"><div><strong><?= e(t('admin.approvedListings')) ?></strong><span><?= e(number_format($adminListingCounts['verified'])) ?></span></div><span class="status-pill status-pill--success"><?= e(t('admin.verificationStatuses.verified')) ?></span></div>
                </div>
                <hr><div id="languages"><h2><?= e(t('admin.languages')) ?></h2><p><?= e(t('admin.languageSettingsDescription')) ?></p><div class="language-choices"><a href="<?= e(switch_language_url('fr')) ?>"><?= e(t('admin.french')) ?> · FR</a><a href="<?= e(switch_language_url('en')) ?>"><?= e(t('admin.english')) ?> · EN</a></div></div>
                <hr><div id="content"><h2><?= e(t('admin.platformContent')) ?></h2><p><?= e(t('admin.contentSettingsDescription')) ?></p><div class="settings-row"><strong><?= e(t('admin.defaultLanguage')) ?></strong><span><?= e(t('admin.french')) ?></span></div></div>
            </section>
        </div>
    <?php endif; ?>
<?php endif; ?>

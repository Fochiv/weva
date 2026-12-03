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
    <div class="admin-heading"><div><p class="eyebrow"><?= e(t('admin.workspace')) ?></p><h1><?= e(t('admin.nav.' . $page)) ?></h1><p><?= e(t('admin.today')) ?> · <?= e($isEnglish ? 'Friday, 27 November' : 'Vendredi 27 novembre') ?></p></div><button class="button button--outline" type="button" data-toast="<?= e($isEnglish ? 'Your admin profile is a demo.' : 'Votre profil admin est une démonstration.') ?>"><?= icon('person-circle') ?> <?= e($isEnglish ? 'Administrator' : 'Administrateur') ?></button></div>
    <?php if ($adminListingNotice !== null): ?><div class="notice notice--soft" role="status"><?= e($adminListingNotice) ?></div><?php endif; ?>
    <?php if ($adminBillingNotice !== null): ?><div class="notice notice--soft" role="status"><?= e($adminBillingNotice) ?></div><?php endif; ?>
    <?php if ($page === 'dashboard'): ?>
        <div class="admin-metric-grid">
            <?php foreach ([['people', '12 480', 'users'], ['person-badge', '2 140', 'owners'], ['person-workspace', '486', 'agents'], ['houses', number_format($adminListingCounts['published']), 'listings'], ['hourglass-split', number_format($adminListingCounts['pending']), 'pendingListings'], ['patch-check-fill', number_format($adminListingCounts['verified']), 'verifiedListings'], ['pause-circle', '18', 'suspendedListings'], ['chat-square-text', '1 204', 'requests'], ['receipt', '843', 'transactions'], ['coin', '8,4 M FCFA', 'credits']] as [$iconName, $value, $label]): ?><article class="admin-metric"><span><?= icon($iconName) ?></span><small><?= e(t('admin.' . $label)) ?></small><strong><?= e($value) ?></strong><?php if (in_array($label, ['listings', 'pendingListings', 'verifiedListings'], true)): ?><em><?= e($isEnglish ? 'Live database count' : 'Valeur de la base active') ?></em><?php else: ?><em><?= e($isEnglish ? 'Demo figure' : 'Valeur de démonstration') ?></em><?php endif; ?></article><?php endforeach; ?>
        </div>
        <div class="admin-two-col">
            <section class="admin-panel"><div class="admin-panel-heading"><div><h2><?= e(t('admin.review')) ?></h2><p><?= e($isEnglish ? 'Actual property documents waiting for review' : 'Justificatifs de biens en attente de contrôle') ?></p></div><span class="admin-count"><?= count($adminReviewListings) ?></span></div>
                <?php if ($adminReviewListings === []): ?><p class="muted"><?= e(t('listingManagement.noReview')) ?></p><?php else: foreach (array_slice($adminReviewListings, 0, 3) as $review): ?><div class="review-row"><span class="review-icon"><?= icon('file-earmark-check') ?></span><div><strong><?= e($review['title']) ?></strong><small><?= e(listing_location_label($review)) ?> · <?= e($review['verification_status']) ?></small></div><a class="button button--soft button--small" href="<?= e(page_url('verifications')) ?>"><?= e(t('admin.view')) ?></a></div><?php endforeach; endif; ?>
            </section>
            <section class="admin-panel"><div class="admin-panel-heading"><div><h2><?= e(t('admin.recent')) ?></h2><p><?= e($isEnglish ? 'Latest platform events' : 'Derniers événements de la plateforme') ?></p></div><a class="text-link" href="<?= e(page_url('requests')) ?>"><?= e(t('actions.viewAll')) ?></a></div>
                <?php foreach (($isEnglish ? [['person-plus', 'New owner account created', 'Mireille Eyenga · Douala', '09:42'], ['house-add', 'New listing submitted', 'Furnished studio · Bonapriso', '09:15'], ['bell', 'Request status updated', 'Contact request · Douala', '08:30'], ['patch-check', 'Property verified', 'Apartment · Bonamoussadi', 'Yesterday']] : [['person-plus', 'Nouveau compte propriétaire', 'Mireille Eyenga · Douala', '09:42'], ['house-add', 'Nouvelle annonce déposée', 'Studio meublé · Bonapriso', '09:15'], ['bell', 'Statut de demande mis à jour', 'Demande de contact · Douala', '08:30'], ['patch-check', 'Bien vérifié', 'Appartement · Bonamoussadi', 'Hier']]) as $activity): ?><div class="activity-row"><span><?= icon($activity[0]) ?></span><div><strong><?= e($activity[1]) ?></strong><small><?= e($activity[2]) ?></small></div><time><?= e($activity[3]) ?></time></div><?php endforeach; ?>
            </section>
        </div>
        <section class="admin-panel"><div class="admin-panel-heading"><div><h2><?= e($isEnglish ? 'Listings to review' : 'Annonces à examiner') ?></h2><p><?= e($isEnglish ? 'Actual submissions waiting for a decision' : 'Annonces actuellement en attente d’une décision') ?></p></div><a class="button button--primary button--small" href="<?= e(page_url('verifications')) ?>"><?= e(t('actions.viewAll')) ?> <?= icon('arrow-right') ?></a></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th><?= e($isEnglish ? 'Listing' : 'Annonce') ?></th><th><?= e($isEnglish ? 'Owner' : 'Propriétaire') ?></th><th><?= e(t('admin.status')) ?></th><th><?= e($isEnglish ? 'Updated' : 'Mise à jour') ?></th><th></th></tr></thead><tbody><?php if ($adminReviewListings === []): ?><tr><td colspan="5"><?= e(t('listingManagement.noReview')) ?></td></tr><?php else: foreach (array_slice($adminReviewListings, 0, 5) as $row): ?><tr><td><strong><?= e($row['title']) ?></strong><small><?= e(listing_location_label($row)) ?></small></td><td><?= e($row['owner_display_name'] ?: trim(($row['owner_first_name'] ?? '') . ' ' . ($row['owner_last_name'] ?? ''))) ?></td><td><span class="status-pill status-pill--warning"><?= e($row['verification_status']) ?></span></td><td><?= e($row['updated_at']) ?></td><td><a class="text-link" href="<?= e(page_url('verifications')) ?>"><?= e(t('admin.view')) ?> <?= icon('arrow-right') ?></a></td></tr><?php endforeach; endif; ?></tbody></table></div></section>
    <?php elseif ($page === 'users'): ?>
        <section class="admin-panel"><div class="admin-panel-heading"><div><h2><?= e(t('admin.users')) ?></h2><p><?= e($isEnglish ? '12,480 registered accounts' : '12 480 comptes inscrits') ?></p></div><button class="button button--outline button--small" type="button" data-toast="<?= e($isEnglish ? 'User export preview.' : 'Aperçu de l’export des utilisateurs.') ?>"><?= icon('download') ?> <?= e($isEnglish ? 'Export' : 'Exporter') ?></button></div><div class="admin-toolbar"><label class="admin-search"><?= icon('search') ?><input type="search" placeholder="<?= e(t('admin.search')) ?>..."></label><button class="filter-pill"><?= e(t('admin.filters')) ?> <?= icon('sliders') ?></button><select class="form-select"><option><?= e($isEnglish ? 'All roles' : 'Tous les rôles') ?></option><option><?= e(t('admin.owners')) ?></option><option><?= e(t('admin.agents')) ?></option></select></div><div class="admin-table-wrap"><table class="admin-table"><thead><tr><th><?= e($isEnglish ? 'Member' : 'Membre') ?></th><th><?= e($isEnglish ? 'Role' : 'Rôle') ?></th><th><?= e($isEnglish ? 'Verification' : 'Vérification') ?></th><th><?= e($isEnglish ? 'Joined' : 'Inscription') ?></th><th><?= e(t('admin.status')) ?></th><th></th></tr></thead><tbody><?php foreach (($isEnglish ? [['Mireille Eyenga', 'Owner', 'Identity verified', 'Oct 2025', 'Active'], ['Paul Nguema', 'Agent', 'Phone verified', 'Oct 2025', 'Active'], ['Hervé Kamga', 'Owner', 'Not verified', 'Nov 2025', 'Active'], ['Clarisse Mboa', 'Agent', 'Identity verified', 'Nov 2025', 'Suspended']] : [['Mireille Eyenga', 'Propriétaire', 'Identité vérifiée', 'Oct. 2025', 'Actif'], ['Paul Nguema', 'Agent', 'Téléphone vérifié', 'Oct. 2025', 'Actif'], ['Hervé Kamga', 'Propriétaire', 'Non vérifié', 'Nov. 2025', 'Actif'], ['Clarisse Mboa', 'Agent', 'Identité vérifiée', 'Nov. 2025', 'Suspendu']]) as $row): ?><tr><td><div class="admin-member"><span class="avatar"><?= e(substr($row[0], 0, 1) . substr(strrchr($row[0], ' ') ?: $row[0], 1, 1)) ?></span><div><strong><?= e($row[0]) ?></strong><small><?= e(strtolower(str_replace(' ', '.', $row[0]))) ?>@weva.cm</small></div></div></td><td><?= e($row[1]) ?></td><td><span class="verified-pill"><?= icon('patch-check-fill') ?> <?= e($row[2]) ?></span></td><td><?= e($row[3]) ?></td><td><span class="status-pill"><?= e($row[4]) ?></span></td><td><button class="icon-button" type="button" data-toast="<?= e($isEnglish ? 'Member profile preview.' : 'Aperçu du profil membre.') ?>" aria-label="<?= e(t('admin.view')) ?>"><?= icon('three-dots') ?></button></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php elseif ($page === 'listings' || $page === 'verifications'): ?>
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
                <a class="is-active" href="#categories"><?= e($isEnglish ? 'Categories and property types' : 'Catégories et types de biens') ?></a>
                <a href="#pricing"><?= e(t('billing.pricingRules')) ?></a>
                <a href="#verification"><?= e($isEnglish ? 'Verification rules' : 'Règles de vérification') ?></a>
                <a href="#languages"><?= e($isEnglish ? 'Languages' : 'Langues') ?></a>
                <a href="#content"><?= e($isEnglish ? 'Platform content' : 'Contenus de la plateforme') ?></a>
            </nav>
            <section class="admin-panel">
                <div id="categories"><h2><?= e($isEnglish ? 'Categories and property types' : 'Catégories et types de biens') ?></h2><p><?= e($isEnglish ? 'Manage the main discovery categories.' : 'Gérez les catégories principales de découverte.') ?></p>
                    <?php foreach (['habiter', 'sejourner', 'travailler', 'celebrer'] as $category): ?><div class="settings-row"><strong><?= e(t('categories.' . $category)) ?></strong><button class="switch-control is-on" type="button" role="switch" aria-checked="true" data-switch></button></div><?php endforeach; ?>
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
                <div id="verification"><h2><?= e($isEnglish ? 'Verification rules' : 'Règles de vérification') ?></h2><div class="settings-row"><div><strong><?= e($isEnglish ? 'Require documents for the verified badge' : 'Justificatif requis pour le badge « Bien vérifié »') ?></strong><span><?= e($isEnglish ? 'Listings may publish without documents.' : 'Une annonce peut être publiée sans justificatif.') ?></span></div><button class="switch-control is-on" type="button" role="switch" aria-checked="true" data-switch></button></div></div>
                <hr><div id="languages"><h2><?= e($isEnglish ? 'Languages' : 'Langues') ?></h2><div class="language-choices"><a href="<?= e(switch_language_url('fr')) ?>"><?= e($isEnglish ? 'French' : 'Français') ?> · FR</a><a href="<?= e(switch_language_url('en')) ?>"><?= e($isEnglish ? 'English' : 'Anglais') ?> · EN</a></div></div>
                <hr><div id="content"><h2><?= e($isEnglish ? 'Platform content' : 'Contenus de la plateforme') ?></h2><label class="form-label"><?= e($isEnglish ? 'Homepage headline' : 'Titre de l’accueil') ?><input class="form-control" value="<?= e(t('home.title')) ?>"></label></div>
            </section>
        </div>
    <?php endif; ?>
<?php endif; ?>

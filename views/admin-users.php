<?php
$userPageQuery = array_filter([
    'q' => $adminUserFilters['q'],
    'role' => $adminUserFilters['role'],
    'status' => $adminUserFilters['status'],
    'offset' => $adminUserFilters['offset'],
], static fn ($value): bool => $value !== '' && $value !== 0);
$userActionUrl = page_url('users') . ($userPageQuery === [] ? '' : '?' . http_build_query($userPageQuery));
?>
<section class="admin-panel">
    <div class="admin-panel-heading">
        <div>
            <h2><?= e(t('admin.users')) ?></h2>
            <p><?= e(t('admin.realAccounts')) ?> · <?= e(number_format($adminMetrics['users_total'])) ?></p>
        </div>
    </div>
    <form class="admin-toolbar" method="get" action="<?= e(page_url('users')) ?>">
        <input type="hidden" name="p" value="users">
        <label class="admin-search">
            <?= icon('search') ?>
            <input type="search" name="q" value="<?= e($adminUserFilters['q']) ?>" maxlength="120" placeholder="<?= e(t('admin.searchMembers')) ?>">
        </label>
        <label class="visually-hidden" for="admin-user-role"><?= e(t('admin.role')) ?></label>
        <select class="form-select" id="admin-user-role" name="role">
            <option value=""><?= e(t('admin.allRoles')) ?></option>
            <?php foreach (['user', 'owner', 'agent', 'admin'] as $roleCode): ?>
                <option value="<?= e($roleCode) ?>" <?= $adminUserFilters['role'] === $roleCode ? 'selected' : '' ?>><?= e(t('admin.roles.' . $roleCode)) ?></option>
            <?php endforeach; ?>
        </select>
        <label class="visually-hidden" for="admin-user-status"><?= e(t('admin.accountStatus')) ?></label>
        <select class="form-select" id="admin-user-status" name="status">
            <option value=""><?= e(t('admin.allStatuses')) ?></option>
            <?php foreach (['active', 'suspended'] as $statusCode): ?>
                <option value="<?= e($statusCode) ?>" <?= $adminUserFilters['status'] === $statusCode ? 'selected' : '' ?>><?= e(t('admin.statuses.' . $statusCode)) ?></option>
            <?php endforeach; ?>
        </select>
        <button class="button button--soft button--small" type="submit"><?= e(t('actions.search')) ?></button>
    </form>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th><?= e(t('admin.member')) ?></th><th><?= e(t('admin.role')) ?></th>
                <th><?= e(t('admin.verification')) ?></th><th><?= e(t('admin.joined')) ?></th>
                <th><?= e(t('admin.accountStatus')) ?></th><th><?= e(t('admin.actions')) ?></th>
            </tr></thead>
            <tbody>
            <?php if ($adminUsers === []): ?>
                <tr><td colspan="6"><?= e(t('admin.noUsers')) ?></td></tr>
            <?php else: foreach ($adminUsers as $member):
                $memberName = trim((string) ($member['display_name'] ?: ((string) $member['first_name'] . ' ' . (string) $member['last_name'])));
                $memberEmail = (string) ($member['email'] ?? '');
                $memberPhone = (string) ($member['phone_e164'] ?? '');
                $verifiedContact = !empty($member['phone_verified_at']) || !empty($member['email_verified_at']);
                $memberStatus = (string) $member['status'];
            ?>
                <tr>
                    <td>
                        <div class="admin-member">
                            <span class="avatar"><?= e(strtoupper(substr($memberName !== '' ? $memberName : $memberEmail, 0, 1))) ?></span>
                            <div>
                                <strong><?= e($memberName !== '' ? $memberName : t('admin.unnamedMember')) ?></strong>
                                <small><?= e($memberEmail !== '' ? $memberEmail : $memberPhone) ?></small>
                                <?php if ($memberEmail !== '' && $memberPhone !== ''): ?><small><?= e($memberPhone) ?></small><?php endif; ?>
                            </div>
                        </div>
                    </td>
                    <td><?= e(t('admin.roles.' . $member['role_code'])) ?></td>
                    <td><?= e($verifiedContact ? t('admin.contactVerified') : t('admin.notVerified')) ?></td>
                    <td><?= e(date('Y-m-d', strtotime((string) $member['created_at']) ?: time())) ?></td>
                    <td><span class="status-pill <?= $memberStatus === 'active' ? 'status-pill--accepted' : 'status-pill--warning' ?>"><?= e(t('admin.statuses.' . $memberStatus)) ?></span></td>
                    <td>
                        <?php if ($member['role_code'] !== 'admin'): ?>
                            <form method="post" action="<?= e($userActionUrl) ?>" class="admin-user-action">
                                <?= auth_csrf_field() ?>
                                <input type="hidden" name="_admin_action" value="set_user_status">
                                <input type="hidden" name="user_id" value="<?= (int) $member['id'] ?>">
                                <input type="hidden" name="status" value="<?= e($memberStatus === 'active' ? 'suspended' : 'active') ?>">
                                <label class="visually-hidden" for="admin-reason-<?= (int) $member['id'] ?>"><?= e(t('admin.reasonOptional')) ?></label>
                                <input class="form-control form-control-sm" id="admin-reason-<?= (int) $member['id'] ?>" name="reason" maxlength="500" placeholder="<?= e(t('admin.reasonOptional')) ?>">
                                <button class="button button--small <?= $memberStatus === 'active' ? 'button--outline' : 'button--soft' ?>" type="submit">
                                    <?= e(t($memberStatus === 'active' ? 'admin.suspend' : 'admin.reactivate')) ?>
                                </button>
                            </form>
                        <?php else: ?><span class="muted">—</span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <nav class="admin-pagination" aria-label="<?= e(t('admin.userPages')) ?>">
        <?php if ($adminUserFilters['offset'] > 0):
            $previousQuery = $userPageQuery;
            $previousQuery['offset'] = max(0, $adminUserFilters['offset'] - 50);
        ?>
            <a class="button button--outline button--small" href="<?= e(page_url('users') . '?' . http_build_query($previousQuery)) ?>"><?= e(t('admin.previous')) ?></a>
        <?php endif; ?>
        <?php if (count($adminUsers) === 50):
            $nextQuery = $userPageQuery;
            $nextQuery['offset'] = $adminUserFilters['offset'] + 50;
        ?>
            <a class="button button--outline button--small" href="<?= e(page_url('users') . '?' . http_build_query($nextQuery)) ?>"><?= e(t('admin.next')) ?></a>
        <?php endif; ?>
    </nav>
</section>

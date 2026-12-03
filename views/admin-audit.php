<section class="admin-panel">
    <div class="admin-panel-heading">
        <div>
            <h2><?= e(t($page === 'audit' ? 'admin.auditLog' : 'admin.recent')) ?></h2>
            <p><?= e(t('admin.auditDescription')) ?></p>
        </div>
        <?php if ($page === 'dashboard'): ?><a class="text-link" href="<?= e(page_url('audit')) ?>"><?= e(t('actions.viewAll')) ?></a><?php endif; ?>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th><?= e(t('admin.date')) ?></th><th><?= e(t('admin.administrator')) ?></th>
                <th><?= e(t('admin.action')) ?></th><th><?= e(t('admin.entity')) ?></th>
                <th><?= e(t('admin.details')) ?></th>
            </tr></thead>
            <tbody>
            <?php if ($adminAuditEvents === []): ?>
                <tr><td colspan="5"><?= e(t('admin.noAuditEvents')) ?></td></tr>
            <?php else: foreach ($adminAuditEvents as $event):
                $actorName = trim((string) ($event['display_name'] ?: ((string) ($event['first_name'] ?? '') . ' ' . (string) ($event['last_name'] ?? ''))));
                $metadata = json_decode((string) ($event['metadata_json'] ?? ''), true);
                $metadata = is_array($metadata) ? $metadata : [];
                $entityLabels = [
                    'user' => t('admin.entities.user'),
                    'listing' => t('admin.entities.listing'),
                    'listing_category' => t('admin.entities.category'),
                    'pricing_rules' => t('admin.entities.pricing'),
                ];
                $entityLabel = $entityLabels[$event['entity_type']] ?? t('admin.entities.other');
                $detail = '';
                if (isset($metadata['reason']) && is_string($metadata['reason'])) {
                    $detail = trim($metadata['reason']);
                } elseif (isset($metadata['note']) && is_string($metadata['note'])) {
                    $detail = trim($metadata['note']);
                } elseif (array_key_exists('active', $metadata)) {
                    $detail = t($metadata['active'] ? 'admin.categoryEnabled' : 'admin.categoryDisabled');
                }
                if ($detail === '') {
                    $detail = '—';
                }
            ?>
                <tr>
                    <td><?= e($event['created_at']) ?></td>
                    <td><?= e($actorName !== '' ? $actorName : t('admin.administrator')) ?></td>
                    <td><?= e(weva_admin_audit_action_label((string) $event['action_code'], $locale)) ?></td>
                    <td><?= e($entityLabel) ?><?= $event['entity_id'] !== null ? ' #' . (int) $event['entity_id'] : '' ?></td>
                    <td><?= e($detail) ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</section>

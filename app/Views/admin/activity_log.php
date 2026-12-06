<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <h1 class="h2 fw-bold mb-1">System Activity Log</h1>
        <p class="text-muted mb-0">Audit trail of recent authentication, ticket CRUD, and administrative events.</p>
    </div>
    <span class="badge text-bg-light border text-muted small" id="live-sync-badge">Live</span>
</div>

<div class="card-clean p-0 overflow-hidden" id="live-activity-log" data-live-log="<?= e(base_url('admin/activity-log/feed')) ?>">
    <?php if (empty($logs)): ?>
        <div class="empty-state">
            <p class="mb-0">No activity events have been recorded yet.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Details</th>
                        <th class="pe-4">IP Address</th>
                    </tr>
                </thead>
                <tbody id="live-activity-tbody">
                    <?php foreach ($logs as $entry): ?>
                        <tr>
                            <td class="ps-4 small text-muted text-nowrap"><?= e(format_date($entry['created_at'])) ?></td>
                            <td>
                                <?php if (!empty($entry['user_name'])): ?>
                                    <div class="fw-medium text-dark"><?= e($entry['user_name']) ?></div>
                                    <div class="small text-muted"><?= e($entry['user_email']) ?></div>
                                <?php else: ?>
                                    <span class="text-muted small">Guest / System</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge text-bg-dark"><?= e($entry['action']) ?></span>
                            </td>
                            <td class="small"><?= e($entry['details'] ?? '') ?></td>
                            <td class="pe-4 small text-muted text-nowrap"><?= e($entry['ip_address'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>


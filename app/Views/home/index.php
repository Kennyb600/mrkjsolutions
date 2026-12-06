<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">Developer Support Dashboard</h1>
    <p class="text-muted mb-0">
        Centralized portal for client companies to log software issues and for developers to track, prioritize, and resolve tickets.
    </p>
</div>

<!-- Dashboard Statistics Summary -->
<div class="row g-3 mb-4" id="live-stats-grid">
    <div class="col-6 col-lg-3">
        <div class="card-clean stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center text-muted small mb-2">
                <span>Total Tickets</span>
                <?= icon_svg('ticket', 18, 'text-primary') ?>
            </div>
            <div class="stat-value" data-stat="total"><?= e((string) ($stats['total'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-clean stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center text-muted small mb-2">
                <span>Open Queue</span>
                <?= icon_svg('clock', 18, 'text-info') ?>
            </div>
            <div class="stat-value text-primary" data-stat="open"><?= e((string) ($stats['open'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-clean stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center text-muted small mb-2">
                <span>In Progress</span>
                <?= icon_svg('dashboard', 18, 'text-warning') ?>
            </div>
            <div class="stat-value text-warning" data-stat="in_progress"><?= e((string) ($stats['in_progress'] ?? 0)) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card-clean stat-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center text-muted small mb-2">
                <span>Resolved / Closed</span>
                <?= icon_svg('check', 18, 'text-success') ?>
            </div>
            <div class="stat-value text-success" data-stat="resolved"><?= e((string) ($stats['resolved'] ?? 0)) ?></div>
        </div>
    </div>
</div>

<!-- Card-Based Recent Ticket Queue -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="d-flex align-items-center gap-2">
        <h2 class="h5 fw-semibold mb-0">Active Client Support Cards</h2>
        <span class="badge text-bg-light border text-muted small" id="live-sync-badge">Live</span>
    </div>
    <a href="<?= e(base_url('tickets')) ?>" class="btn btn-outline-secondary btn-sm">View All Tickets</a>
</div>

<div
    id="live-tickets-container"
    data-live-feed="<?= e(base_url('tickets/feed?limit=4')) ?>"
    data-ticket-base="<?= e(base_url('tickets/show?id=')) ?>"
    data-card-cols="col-md-6"
>

<?php if (empty($recentTickets)): ?>
    <div class="card-clean empty-state">
        <p class="h6 text-dark mb-1">Welcome to MRKJ Solutions Help Desk</p>
        <p class="small mb-3">No support tickets have been logged for your company yet. Submit your first issue to start collaborating with our developers.</p>
        <a href="<?= e(base_url('tickets/create')) ?>" class="btn btn-primary btn-sm">Log First Issue</a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($recentTickets as $ticket): ?>
            <div class="col-md-6">
                <div class="card-clean stat-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                            <span class="badge text-bg-dark"><?= e($ticket['reference']) ?></span>
                            <div class="d-flex gap-1">
                                <span class="badge <?= e(priority_badge_class($ticket['priority'])) ?>">
                                    <?= e($ticket['priority']) ?>
                                </span>
                                <span class="badge <?= e(status_badge_class($ticket['status'])) ?>">
                                    <?= e($ticket['status']) ?>
                                </span>
                            </div>
                        </div>
                        <h3 class="h6 fw-bold mb-2">
                            <a href="<?= e(base_url('tickets/show?id=' . $ticket['id'])) ?>" class="text-decoration-none text-dark">
                                <?= e($ticket['subject']) ?>
                            </a>
                        </h3>
                        <p class="small text-muted mb-3">
                            <?= e(mb_strimwidth($ticket['description'], 0, 120, '...')) ?>
                        </p>
                    </div>
                    <div class="pt-3 border-top small">
                        <div class="d-flex justify-content-between text-muted mb-2">
                            <span><strong class="text-dark"><?= e($ticket['company_name']) ?></strong> &middot; <?= e($ticket['category']) ?></span>
                            <span><?= e((string) ($ticket['comment_count'] ?? 0)) ?> replies</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted">Assigned: <strong class="text-dark"><?= e($ticket['assigned_name'] ?? 'Unassigned') ?></strong></span>
                            <a href="<?= e(base_url('tickets/show?id=' . $ticket['id'])) ?>" class="btn btn-sm btn-outline-primary">
                                Open Thread
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h1 class="h2 fw-bold mb-1">Client Support Queue</h1>
        <p class="text-muted mb-0">Search, filter, and prioritize incoming software support tickets.</p>
    </div>
    <?php if (Auth::isAdmin()): ?>
        <div class="d-flex gap-2 align-self-start align-self-md-center">
            <a href="<?= e(base_url('admin/import')) ?>" class="btn btn-outline-primary btn-sm">
                Import CSV
            </a>
            <a
                href="<?= e(base_url('tickets/export?' . http_build_query($filters))) ?>"
                class="btn btn-outline-dark btn-sm"
            >
                Export CSV (Excel)
            </a>
        </div>
    <?php endif; ?>
</div>

<!-- Search & Filter Toolbar -->
<div class="card-clean p-3 mb-4">
    <form method="GET" action="<?= e(base_url('tickets')) ?>" class="row g-2 align-items-end">
        <div class="col-12 col-md-5">
            <label for="filter-q" class="form-label small fw-semibold text-muted">Keyword Search</label>
            <div class="input-group">
                <span class="input-group-text bg-white text-muted"><?= icon_svg('search', 16) ?></span>
                <input
                    type="search"
                    id="filter-q"
                    name="q"
                    class="form-control"
                    placeholder="Reference, issue subject, company, or contact"
                    value="<?= e($filters['q'] ?? '') ?>"
                >
            </div>
        </div>
        <div class="col-6 col-md-3">
            <label for="filter-status" class="form-label small fw-semibold text-muted">Status</label>
            <select id="filter-status" name="status" class="form-select">
                <option value="">All Statuses</option>
                <?php foreach ($statuses as $statusOption): ?>
                    <option value="<?= e($statusOption) ?>" <?= ($filters['status'] ?? '') === $statusOption ? 'selected' : '' ?>>
                        <?= e($statusOption) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label for="filter-priority" class="form-label small fw-semibold text-muted">Priority</label>
            <select id="filter-priority" name="priority" class="form-select">
                <option value="">All Priorities</option>
                <?php foreach ($priorities as $priorityOption): ?>
                    <option value="<?= e($priorityOption) ?>" <?= ($filters['priority'] ?? '') === $priorityOption ? 'selected' : '' ?>>
                        <?= e($priorityOption) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-12 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark w-100 d-inline-flex align-items-center justify-content-center gap-1">
                <?= icon_svg('filter', 15) ?>
                <span>Apply</span>
            </button>
            <?php if (($filters['q'] ?? '') !== '' || ($filters['status'] ?? '') !== '' || ($filters['priority'] ?? '') !== ''): ?>
                <a href="<?= e(base_url('tickets')) ?>" class="btn btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Card-Based Ticket Grid -->
<div
    id="live-tickets-container"
    data-live-feed="<?= e(base_url('tickets/feed?' . http_build_query($filters))) ?>"
    data-ticket-base="<?= e(base_url('tickets/show?id=')) ?>"
    data-card-cols="col-md-6 col-xl-4"
>
<?php if (empty($tickets)): ?>
    <div class="card-clean empty-state">
        <p class="h6 text-dark mb-1">No matching support tickets found</p>
        <p class="small mb-3">Try clearing your search filters or log a new software issue.</p>
        <a href="<?= e(base_url('tickets')) ?>" class="btn btn-outline-secondary btn-sm me-2">Reset Filters</a>
        <a href="<?= e(base_url('tickets/create')) ?>" class="btn btn-primary btn-sm">Log Software Issue</a>
    </div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($tickets as $ticket): ?>
            <div class="col-md-6 col-xl-4">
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
                        <h2 class="h6 fw-bold mb-2">
                            <a href="<?= e(base_url('tickets/show?id=' . $ticket['id'])) ?>" class="text-decoration-none text-dark">
                                <?= e($ticket['subject']) ?>
                            </a>
                        </h2>
                        <p class="small text-muted mb-3">
                            <?= e(mb_strimwidth($ticket['description'], 0, 110, '...')) ?>
                        </p>
                    </div>
                    <div class="pt-3 border-top">
                        <div class="d-flex justify-content-between align-items-center small text-muted mb-1">
                            <span class="fw-semibold text-dark"><?= e($ticket['company_name']) ?></span>
                            <span><?= e($ticket['category']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                            <span>Owner: <?= e($ticket['assigned_name'] ?? 'Unassigned') ?></span>
                            <span><?= e((string) ($ticket['comment_count'] ?? 0)) ?> replies</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center small">
                            <span class="text-muted">Updated <?= e(format_date($ticket['updated_at'] ?? $ticket['created_at'])) ?></span>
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

<div class="mb-4">
    <a href="<?= e(base_url('tickets')) ?>" class="text-decoration-none small d-inline-flex align-items-center gap-1 text-muted mb-2">
        <?= icon_svg('arrow-left', 15) ?>
        <span>Back to Support Tickets</span>
    </a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="badge text-bg-dark"><?= e($ticket['reference']) ?></span>
                <span class="badge <?= e(status_badge_class($ticket['status'])) ?>"><?= e($ticket['status']) ?></span>
                <span class="badge <?= e(priority_badge_class($ticket['priority'])) ?>"><?= e($ticket['priority']) ?> Priority</span>
            </div>
            <h1 class="h3 fw-bold mb-0"><?= e($ticket['subject']) ?></h1>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= e(base_url('tickets/edit?id=' . $ticket['id'])) ?>" class="btn btn-outline-secondary btn-sm">
                Edit Details
            </a>
            <form method="POST" action="<?= e(base_url('tickets/delete')) ?>" onsubmit="return confirm('Are you sure you want to delete this support ticket?');">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= e((string) $ticket['id']) ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm">Delete Ticket</button>
            </form>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card-clean p-4 mb-4">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Issue Description</h2>
            <p class="mb-0" style="white-space: pre-line;"><?= e($ticket['description']) ?></p>
        </div>

        <?php if (!empty($ticket['screenshot'])): ?>
            <div class="card-clean p-4 mb-4">
                <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Attached Screenshot</h2>
                <a href="<?= e(base_url('uploads/' . $ticket['screenshot'])) ?>" target="_blank" rel="noopener noreferrer">
                    <img
                        src="<?= e(base_url('uploads/' . $ticket['screenshot'])) ?>"
                        alt="Uploaded issue screenshot for <?= e($ticket['reference']) ?>"
                        class="img-fluid rounded border"
                    >
                </a>
            </div>
        <?php endif; ?>

        <?php if (!empty($ticket['resolution_note'])): ?>
            <div class="card-clean p-4 border-success-subtle">
                <h2 class="h6 text-uppercase text-success fw-semibold mb-2">Developer Resolution Note</h2>
                <p class="mb-0" style="white-space: pre-line;"><?= e($ticket['resolution_note']) ?></p>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-5">
        <?php if (Auth::isAdmin()): ?>
            <!-- Developer Triage & Status Update Form (Admin Only) -->
            <div class="card-clean p-4 mb-4">
                <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Developer Triage &amp; Status</h2>
                <form method="POST" action="<?= e(base_url('tickets/update-status')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string) $ticket['id']) ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="ticket-status" class="form-label small fw-semibold">Status</label>
                            <select id="ticket-status" name="status" class="form-select">
                                <?php foreach ($statuses as $statusOption): ?>
                                    <option value="<?= e($statusOption) ?>" <?= $ticket['status'] === $statusOption ? 'selected' : '' ?>>
                                        <?= e($statusOption) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="ticket-priority" class="form-label small fw-semibold">Priority</label>
                            <select id="ticket-priority" name="priority" class="form-select">
                                <?php foreach ($priorities as $priorityOption): ?>
                                    <option value="<?= e($priorityOption) ?>" <?= $ticket['priority'] === $priorityOption ? 'selected' : '' ?>>
                                        <?= e($priorityOption) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="resolution_note" class="form-label small fw-semibold">Developer / Resolution Note</label>
                        <textarea
                            id="resolution_note"
                            name="resolution_note"
                            rows="3"
                            maxlength="1000"
                            class="form-control"
                            placeholder="Document root cause, fix applied, or next steps..."
                        ><?= e($ticket['resolution_note'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Update Ticket Status</button>
                </form>
            </div>
        <?php else: ?>
            <div class="card-clean p-4 mb-4">
                <h2 class="h6 text-uppercase text-muted fw-semibold mb-2">Ticket Status</h2>
                <p class="small text-muted mb-0">
                    Current status: <strong class="text-dark"><?= e($ticket['status']) ?></strong>.
                    Only assigned developers/administrators may change triage status or add resolution notes.
                </p>
            </div>
        <?php endif; ?>

        <!-- Client & Ticket Metadata -->
        <div class="card-clean p-4">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Client Metadata</h2>
            <dl class="row mb-0 small">
                <dt class="col-5 text-muted">Company</dt>
                <dd class="col-7 fw-medium"><?= e($ticket['company_name']) ?></dd>

                <dt class="col-5 text-muted">Contact</dt>
                <dd class="col-7"><?= e($ticket['requester_name']) ?></dd>

                <dt class="col-5 text-muted">Email</dt>
                <dd class="col-7 text-break"><?= e($ticket['requester_email']) ?></dd>

                <dt class="col-5 text-muted">Category</dt>
                <dd class="col-7"><?= e($ticket['category']) ?></dd>

                <dt class="col-5 text-muted mb-0">Submitted</dt>
                <dd class="col-7 mb-0"><?= e(format_date($ticket['created_at'])) ?></dd>
            </dl>
        </div>
    </div>
</div>

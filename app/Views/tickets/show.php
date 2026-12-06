<div class="mb-4" id="live-ticket-detail" data-live-detail="<?= e(base_url('tickets/detail-feed?id=' . $ticket['id'])) ?>">
    <a href="<?= e(base_url('tickets')) ?>" class="text-decoration-none small d-inline-flex align-items-center gap-1 text-muted mb-2">
        <?= icon_svg('arrow-left', 15) ?>
        <span>Back to Support Tickets</span>
    </a>
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <span class="badge text-bg-dark"><?= e($ticket['reference']) ?></span>
                <span class="badge <?= e(status_badge_class($ticket['status'])) ?>" id="detail-status-badge"><?= e($ticket['status']) ?></span>
                <span class="badge <?= e(priority_badge_class($ticket['priority'])) ?>" id="detail-priority-badge"><?= e($ticket['priority']) ?> Priority</span>
                <span class="badge text-bg-light border text-muted small" id="live-sync-badge">Live</span>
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

        <div class="card-clean p-4 mb-4 border-success-subtle <?= empty($ticket['resolution_note']) ? 'd-none' : '' ?>" id="detail-resolution-card">
            <h2 class="h6 text-uppercase text-success fw-semibold mb-2">Developer Resolution Summary</h2>
            <p class="mb-0" id="detail-resolution-text" style="white-space: pre-line;"><?= e($ticket['resolution_note'] ?? '') ?></p>
        </div>

        <!-- Two-Way Conversation Thread -->
        <div class="card-clean p-4">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">
                Conversation Thread (<span id="detail-comment-count"><?= e((string) count($comments)) ?></span>)
            </h2>

            <div id="detail-comments-list" class="mb-4">
                <?php if (empty($comments)): ?>
                    <p class="small text-muted mb-0">No replies yet. Start the conversation below to share updates or ask questions.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($comments as $comment): ?>
                            <?php
                            $isStaffReply = in_array($comment['author_role'], ['admin', 'technician'], true);
                            $roleBadge = $comment['author_role'] === 'admin'
                                ? 'Help Desk Admin'
                                : ($comment['author_role'] === 'technician' ? 'Technician' : $comment['author_company']);
                            ?>
                            <div class="p-3 rounded border <?= $isStaffReply ? 'bg-light border-primary-subtle' : 'bg-white' ?>">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                                    <div class="small fw-semibold">
                                        <?= e($comment['author_name']) ?>
                                        <span class="badge <?= $isStaffReply ? 'text-bg-primary' : 'text-bg-secondary' ?> ms-1">
                                            <?= e($roleBadge) ?>
                                        </span>
                                    </div>
                                    <span class="small text-muted"><?= e(format_date($comment['created_at'])) ?></span>
                                </div>
                                <p class="small mb-0" style="white-space: pre-line;"><?= e($comment['message']) ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <form method="POST" action="<?= e(base_url('tickets/comment')) ?>" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="id" value="<?= e((string) $ticket['id']) ?>">

                <div class="mb-3">
                    <label for="comment-message" class="form-label small fw-semibold">Add a Reply</label>
                    <textarea
                        id="comment-message"
                        name="message"
                        rows="3"
                        required
                        minlength="2"
                        maxlength="1500"
                        class="form-control"
                        placeholder="Write an update, question, or clarification..."
                    ></textarea>
                    <div class="invalid-feedback">Please enter a message (at least 2 characters).</div>
                </div>

                <button type="submit" class="btn btn-dark btn-sm px-3">Post Reply</button>
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <?php if (Auth::isStaff()): ?>
            <!-- Officer / Help Desk Triage & Assignment Form -->
            <div class="card-clean p-4 mb-4">
                <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Support Officer Triage &amp; Assignment</h2>
                <form method="POST" action="<?= e(base_url('tickets/update-status')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="id" value="<?= e((string) $ticket['id']) ?>">

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label for="ticket-category" class="form-label small fw-semibold">Category</label>
                            <select id="ticket-category" name="category_id" class="form-select">
                                <?php foreach ($categories as $categoryOption): ?>
                                    <option value="<?= e((string) $categoryOption['id']) ?>" <?= (int) $ticket['category_id'] === (int) $categoryOption['id'] ? 'selected' : '' ?>>
                                        <?= e($categoryOption['name']) ?>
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
                            <label for="assigned-to" class="form-label small fw-semibold">Assigned Officer</label>
                            <select id="assigned-to" name="assigned_to" class="form-select">
                                <option value="">Unassigned</option>
                                <?php if (Auth::isAdmin()): ?>
                                    <?php foreach ($staffMembers as $staffUser): ?>
                                        <option value="<?= e((string) $staffUser['id']) ?>" <?= (int) ($ticket['assigned_to'] ?? 0) === (int) $staffUser['id'] ? 'selected' : '' ?>>
                                            <?= e($staffUser['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <?php $currentUser = Auth::user(); ?>
                                    <option value="<?= e((string) Auth::id()) ?>" <?= (int) ($ticket['assigned_to'] ?? 0) === (int) Auth::id() ? 'selected' : '' ?>>
                                        <?= e($currentUser['name'] ?? 'Assign to Me') ?> (Self)
                                    </option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="resolution_note" class="form-label small fw-semibold">Resolution Summary</label>
                        <textarea
                            id="resolution_note"
                            name="resolution_note"
                            rows="3"
                            maxlength="1000"
                            class="form-control"
                            placeholder="Document root cause or final fix..."
                        ><?= e($ticket['resolution_note'] ?? '') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Update Ticket Status</button>
                </form>
            </div>
        <?php else: ?>
            <div class="card-clean p-4 mb-4">
                <h2 class="h6 text-uppercase text-muted fw-semibold mb-2">Support Progress</h2>
                <p class="small text-muted mb-2">
                    Current status: <strong class="text-dark" id="detail-progress-status"><?= e($ticket['status']) ?></strong>
                </p>
                <p class="small text-muted mb-0">
                    Assigned Officer: <strong class="text-dark" id="detail-progress-assigned"><?= e($ticket['assigned_name'] ?? 'Pending Assignment') ?></strong>
                </p>
            </div>
        <?php endif; ?>

        <!-- Client & Ticket Metadata -->
        <div class="card-clean p-4">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Ticket Metadata</h2>
            <dl class="row mb-0 small">
                <dt class="col-5 text-muted">Company</dt>
                <dd class="col-7 fw-medium"><?= e($ticket['company_name']) ?></dd>

                <dt class="col-5 text-muted">Contact</dt>
                <dd class="col-7"><?= e($ticket['requester_name']) ?></dd>

                <dt class="col-5 text-muted">Email</dt>
                <dd class="col-7 text-break"><?= e($ticket['requester_email']) ?></dd>

                <dt class="col-5 text-muted">Category</dt>
                <dd class="col-7" id="detail-meta-category"><?= e($ticket['category']) ?></dd>

                <dt class="col-5 text-muted">Assigned To</dt>
                <dd class="col-7" id="detail-meta-assigned"><?= e($ticket['assigned_name'] ?? 'Unassigned') ?></dd>

                <dt class="col-5 text-muted">Submitted</dt>
                <dd class="col-7"><?= e(format_date($ticket['created_at'])) ?></dd>

                <dt class="col-5 text-muted mb-0">Last Updated</dt>
                <dd class="col-7 mb-0" id="detail-meta-updated"><?= e(format_date($ticket['updated_at'] ?? $ticket['created_at'])) ?></dd>
            </dl>
        </div>
    </div>
</div>

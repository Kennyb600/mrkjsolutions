<div class="mb-4">
    <a href="<?= e(base_url('tickets')) ?>" class="text-decoration-none small d-inline-flex align-items-center gap-1 text-muted mb-2">
        <?= icon_svg('arrow-left', 15) ?>
        <span>Back to Support Tickets</span>
    </a>
    <h1 class="h2 fw-bold mb-1">Log Software Support Issue</h1>
    <p class="text-muted mb-0">Submit a bug report, API issue, or technical request for our engineering team to triage.</p>
</div>

<div class="card-clean p-4">
    <form method="POST" action="<?= e(base_url('tickets/store')) ?>" enctype="multipart/form-data" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="row g-3">
            <div class="col-md-4">
                <label for="requester_name" class="form-label fw-semibold">Contact Name <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="requester_name"
                    name="requester_name"
                    class="form-control <?= has_error('requester_name', $errors) ? 'is-invalid' : '' ?>"
                    value="<?= e(old('requester_name', $old)) ?>"
                    required
                    minlength="2"
                    maxlength="80"
                    placeholder="e.g. Jordan Blake"
                >
                <div class="invalid-feedback">
                    <?= e(has_error('requester_name', $errors) ? error_for('requester_name', $errors) : 'Please enter your contact name (at least 2 characters).') ?>
                </div>
            </div>

            <div class="col-md-4">
                <label for="requester_email" class="form-label fw-semibold">Work Email <span class="text-danger">*</span></label>
                <input
                    type="email"
                    id="requester_email"
                    name="requester_email"
                    class="form-control <?= has_error('requester_email', $errors) ? 'is-invalid' : '' ?>"
                    value="<?= e(old('requester_email', $old)) ?>"
                    required
                    maxlength="120"
                    placeholder="name@company.com"
                >
                <div class="invalid-feedback">
                    <?= e(has_error('requester_email', $errors) ? error_for('requester_email', $errors) : 'Please enter a valid work email address.') ?>
                </div>
            </div>

            <div class="col-md-4">
                <label for="company_name" class="form-label fw-semibold">Company Name <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="company_name"
                    name="company_name"
                    class="form-control <?= has_error('company_name', $errors) ? 'is-invalid' : '' ?>"
                    value="<?= e(old('company_name', $old)) ?>"
                    required
                    minlength="2"
                    maxlength="80"
                    placeholder="e.g. Acme Logistics"
                >
                <div class="invalid-feedback">
                    <?= e(has_error('company_name', $errors) ? error_for('company_name', $errors) : 'Please enter your company name.') ?>
                </div>
            </div>

            <?php if (Auth::isAdmin()): ?>
                <div class="col-md-6">
                    <label for="category_id" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                    <select
                        id="category_id"
                        name="category_id"
                        class="form-select <?= has_error('category_id', $errors) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select a category...</option>
                        <?php foreach ($categories as $categoryOption): ?>
                            <option value="<?= e((string) $categoryOption['id']) ?>" <?= old('category_id', $old) === (string) $categoryOption['id'] ? 'selected' : '' ?>>
                                <?= e($categoryOption['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">
                        <?= e(has_error('category_id', $errors) ? error_for('category_id', $errors) : 'Please select an issue category.') ?>
                    </div>
                </div>

                <div class="col-md-6">
                    <label for="priority" class="form-label fw-semibold">Priority <span class="text-danger">*</span></label>
                    <select
                        id="priority"
                        name="priority"
                        class="form-select <?= has_error('priority', $errors) ? 'is-invalid' : '' ?>"
                        required
                    >
                        <option value="">Select a priority...</option>
                        <?php foreach ($priorities as $priorityOption): ?>
                            <option value="<?= e($priorityOption) ?>" <?= old('priority', $old) === $priorityOption ? 'selected' : '' ?>>
                                <?= e($priorityOption) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">
                        <?= e(has_error('priority', $errors) ? error_for('priority', $errors) : 'Please select a priority level.') ?>
                    </div>
                </div>
            <?php else: ?>
                <div class="col-12">
                    <div class="alert alert-light border small text-muted mb-0">
                        Our support team will categorize and prioritize your request during triage.
                    </div>
                </div>
            <?php endif; ?>

            <div class="col-12">
                <label for="subject" class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="subject"
                    name="subject"
                    class="form-control <?= has_error('subject', $errors) ? 'is-invalid' : '' ?>"
                    value="<?= e(old('subject', $old)) ?>"
                    required
                    minlength="5"
                    maxlength="120"
                    placeholder="Concise summary of the issue"
                >
                <div class="invalid-feedback">
                    <?= e(has_error('subject', $errors) ? error_for('subject', $errors) : 'Please enter a subject (5 to 120 characters).') ?>
                </div>
            </div>

            <div class="col-12">
                <label for="description" class="form-label fw-semibold">Issue Description <span class="text-danger">*</span></label>
                <textarea
                    id="description"
                    name="description"
                    rows="5"
                    class="form-control <?= has_error('description', $errors) ? 'is-invalid' : '' ?>"
                    required
                    minlength="15"
                    maxlength="2000"
                    placeholder="Include error messages, affected device/system, and steps already tried..."
                ><?= e(old('description', $old)) ?></textarea>
                <div class="invalid-feedback">
                    <?= e(has_error('description', $errors) ? error_for('description', $errors) : 'Please provide a detailed description (at least 15 characters).') ?>
                </div>
            </div>

            <div class="col-12">
                <label for="screenshot" class="form-label fw-semibold">Error Screenshot (Optional)</label>
                <input
                    type="file"
                    id="screenshot"
                    name="screenshot"
                    accept="image/png,image/jpeg,image/webp"
                    class="form-control <?= has_error('screenshot', $errors) ? 'is-invalid' : '' ?>"
                >
                <div class="form-text">Accepted formats: PNG, JPG, or WEBP (maximum 2 MB).</div>
                <?php if (has_error('screenshot', $errors)): ?>
                    <div class="invalid-feedback d-block">
                        <?= e(error_for('screenshot', $errors)) ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
            <a href="<?= e(base_url('tickets')) ?>" class="btn btn-outline-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4">Submit Support Ticket</button>
        </div>
    </form>
</div>


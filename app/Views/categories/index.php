<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">Issue Categories</h1>
    <p class="text-muted mb-0">Add or manage software support categories available when clients log tickets.</p>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-clean p-4">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Add New Category</h2>
            <form method="POST" action="<?= e(base_url('categories/store')) ?>" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label for="cat-name" class="form-label fw-semibold">Category Name <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        id="cat-name"
                        name="name"
                        class="form-control <?= has_error('name', $errors) ? 'is-invalid' : '' ?>"
                        value="<?= e(old('name', $old)) ?>"
                        required
                        minlength="2"
                        maxlength="40"
                        placeholder="e.g. Database / Sync"
                    >
                    <div class="invalid-feedback">
                        <?= e(has_error('name', $errors) ? error_for('name', $errors) : 'Please enter a category name (2-40 characters).') ?>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="cat-desc" class="form-label fw-semibold">Description (Optional)</label>
                    <textarea
                        id="cat-desc"
                        name="description"
                        rows="3"
                        maxlength="160"
                        class="form-control <?= has_error('description', $errors) ? 'is-invalid' : '' ?>"
                        placeholder="Brief guidance on when clients should select this category..."
                    ><?= e(old('description', $old)) ?></textarea>
                    <?php if (has_error('description', $errors)): ?>
                        <div class="invalid-feedback d-block"><?= e(error_for('description', $errors)) ?></div>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                    <?= icon_svg('plus', 16) ?>
                    <span>Add Category</span>
                </button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-clean p-4">
            <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Active Categories</h2>

            <?php if (empty($categories)): ?>
                <div class="empty-state">
                    <p class="mb-0">No categories configured yet.</p>
                </div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($categories as $category): ?>
                        <div class="list-group-item px-0 py-3 d-flex justify-content-between align-items-center gap-3">
                            <div>
                                <div class="fw-semibold text-dark">
                                    <?= e($category['name']) ?>
                                    <span class="badge text-bg-light border text-muted ms-2">
                                        <?= e((string) $category['ticket_count']) ?> tickets
                                    </span>
                                </div>
                                <?php if (!empty($category['description'])): ?>
                                    <div class="small text-muted mt-1"><?= e($category['description']) ?></div>
                                <?php endif; ?>
                            </div>
                            <form method="POST" action="<?= e(base_url('categories/delete')) ?>" onsubmit="return confirm('Delete this category?');">
                                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                <input type="hidden" name="id" value="<?= e((string) $category['id']) ?>">
                                <button
                                    type="submit"
                                    class="btn btn-outline-danger btn-sm"
                                    <?= (int) $category['ticket_count'] > 0 ? 'disabled title="Cannot delete a category with existing tickets"' : '' ?>
                                >
                                    Delete
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>


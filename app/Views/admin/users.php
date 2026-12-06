<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">User &amp; Role Management</h1>
    <p class="text-muted mb-0">Add new users, promote developers to admin, deactivate access, or remove accounts.</p>
</div>

<!-- Add New User Card -->
<div class="card-clean p-4 mb-4">
    <h2 class="h6 text-uppercase text-muted fw-semibold mb-3">Add New User</h2>
    <form method="POST" action="<?= e(base_url('admin/users/store')) ?>" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

        <div class="row g-3">
            <div class="col-md-4">
                <label for="user-name" class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="user-name"
                    name="name"
                    class="form-control <?= has_error('name', $errors) ? 'is-invalid' : '' ?>"
                    value="<?= e(old('name', $old)) ?>"
                    required
                    minlength="2"
                    maxlength="80"
                    placeholder="e.g. Samira Patel"
                >
                <div class="invalid-feedback">
                    <?= e(has_error('name', $errors) ? error_for('name', $errors) : 'Please enter a full name.') ?>
                </div>
            </div>

            <div class="col-md-4">
                <label for="user-company" class="form-label small fw-semibold">Company Name <span class="text-danger">*</span></label>
                <input
                    type="text"
                    id="user-company"
                    name="company_name"
                    class="form-control <?= has_error('company_name', $errors) ? 'is-invalid' : '' ?>"
                    value="<?= e(old('company_name', $old)) ?>"
                    required
                    minlength="2"
                    maxlength="80"
                    placeholder="e.g. Keniel Ltd."
                >
                <div class="invalid-feedback">
                    <?= e(has_error('company_name', $errors) ? error_for('company_name', $errors) : 'Please enter a company name.') ?>
                </div>
            </div>

            <div class="col-md-4">
                <label for="user-email" class="form-label small fw-semibold">Work Email <span class="text-danger">*</span></label>
                <input
                    type="email"
                    id="user-email"
                    name="email"
                    class="form-control <?= has_error('email', $errors) ? 'is-invalid' : '' ?>"
                    value="<?= e(old('email', $old)) ?>"
                    required
                    maxlength="120"
                    placeholder="name@company.com"
                >
                <div class="invalid-feedback">
                    <?= e(has_error('email', $errors) ? error_for('email', $errors) : 'Please enter a valid email address.') ?>
                </div>
            </div>

            <div class="col-md-4">
                <label for="user-role" class="form-label small fw-semibold">Role <span class="text-danger">*</span></label>
                <select id="user-role" name="role" class="form-select <?= has_error('role', $errors) ? 'is-invalid' : '' ?>" required>
                    <option value="user" <?= old('role', $old, 'user') === 'user' ? 'selected' : '' ?>>Client (user)</option>
                    <option value="technician" <?= old('role', $old) === 'technician' ? 'selected' : '' ?>>Technician / Officer (technician)</option>
                    <option value="admin" <?= old('role', $old) === 'admin' ? 'selected' : '' ?>>Help Desk Administration (admin)</option>
                </select>
                <div class="invalid-feedback">
                    <?= e(has_error('role', $errors) ? error_for('role', $errors) : 'Please select a role.') ?>
                </div>
            </div>

            <div class="col-md-5">
                <label for="user-password" class="form-label small fw-semibold">Temporary Password <span class="text-danger">*</span></label>
                <input
                    type="password"
                    id="user-password"
                    name="password"
                    class="form-control <?= has_error('password', $errors) ? 'is-invalid' : '' ?>"
                    required
                    minlength="8"
                    maxlength="72"
                    placeholder="Minimum 8 characters"
                >
                <div class="invalid-feedback">
                    <?= e(has_error('password', $errors) ? error_for('password', $errors) : 'Password must be at least 8 characters.') ?>
                </div>
            </div>

            <div class="col-md-3 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100 d-inline-flex align-items-center justify-content-center gap-1">
                    <?= icon_svg('plus', 16) ?>
                    <span>Add User</span>
                </button>
            </div>
        </div>
    </form>
</div>

<!-- Existing Users Table -->
<div class="card-clean p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">User</th>
                    <th>Company</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Tickets</th>
                    <th class="text-end pe-4">Admin Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                    $isSelf = ((int) $user['id'] === (int) $currentUserId);
                    $isActive = ((int) $user['is_active'] === 1);
                    $userRole = $user['role'];
                    ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold text-dark"><?= e($user['name']) ?></div>
                            <div class="small text-muted"><?= e($user['email']) ?></div>
                        </td>
                        <td><?= e($user['company_name']) ?></td>
                        <td>
                            <?php if ($userRole === 'admin'): ?>
                                <span class="badge text-bg-warning">Help Desk Admin</span>
                            <?php elseif ($userRole === 'technician'): ?>
                                <span class="badge text-bg-info">Technician</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Client</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $isActive ? 'text-bg-success' : 'text-bg-danger' ?>">
                                <?= $isActive ? 'Active' : 'Deactivated' ?>
                            </span>
                        </td>
                        <td><?= e((string) $user['ticket_count']) ?></td>
                        <td class="text-end pe-4">
                            <?php if ($isSelf): ?>
                                <span class="small text-muted fst-italic">Current Session</span>
                            <?php else: ?>
                                <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                    <form method="POST" action="<?= e(base_url('admin/users/role')) ?>" class="d-inline-flex gap-1">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= e((string) $user['id']) ?>">
                                        <select name="role" class="form-select form-select-sm" aria-label="Role for <?= e($user['name']) ?>">
                                            <option value="user" <?= $userRole === 'user' ? 'selected' : '' ?>>Client</option>
                                            <option value="technician" <?= $userRole === 'technician' ? 'selected' : '' ?>>Technician</option>
                                            <option value="admin" <?= $userRole === 'admin' ? 'selected' : '' ?>>Help Desk Admin</option>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                    </form>

                                    <form method="POST" action="<?= e(base_url('admin/users/toggle-active')) ?>" onsubmit="return confirm('Are you sure you want to <?= $isActive ? 'deactivate' : 'reactivate' ?> this account?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= e((string) $user['id']) ?>">
                                        <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                                            <?= $isActive ? 'Deactivate' : 'Reactivate' ?>
                                        </button>
                                    </form>

                                    <form method="POST" action="<?= e(base_url('admin/users/delete')) ?>" onsubmit="return confirm('Permanently delete this user and their tickets? This cannot be undone.');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= e((string) $user['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="mb-4">
    <h1 class="h2 fw-bold mb-1">User &amp; Role Management</h1>
    <p class="text-muted mb-0">View registered accounts, promote developers to admin, or deactivate access.</p>
</div>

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
                    $isAdminRole = ($user['role'] === 'admin');
                    ?>
                    <tr>
                        <td class="ps-4">
                            <div class="fw-semibold text-dark"><?= e($user['name']) ?></div>
                            <div class="small text-muted"><?= e($user['email']) ?></div>
                        </td>
                        <td><?= e($user['company_name']) ?></td>
                        <td>
                            <span class="badge <?= $isAdminRole ? 'text-bg-warning' : 'text-bg-secondary' ?>">
                                <?= $isAdminRole ? 'Admin' : 'Client' ?>
                            </span>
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
                                <div class="d-inline-flex gap-2">
                                    <form method="POST" action="<?= e(base_url('admin/users/role')) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= e((string) $user['id']) ?>">
                                        <input type="hidden" name="role" value="<?= $isAdminRole ? 'user' : 'admin' ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-primary">
                                            <?= $isAdminRole ? 'Demote to Client' : 'Promote to Admin' ?>
                                        </button>
                                    </form>

                                    <form method="POST" action="<?= e(base_url('admin/users/toggle-active')) ?>" onsubmit="return confirm('Are you sure you want to <?= $isActive ? 'deactivate' : 'reactivate' ?> this account?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                        <input type="hidden" name="id" value="<?= e((string) $user['id']) ?>">
                                        <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                                            <?= $isActive ? 'Deactivate' : 'Reactivate' ?>
                                        </button>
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


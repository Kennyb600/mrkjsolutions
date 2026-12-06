<nav class="navbar navbar-expand-lg navbar-dark bg-dark border-bottom border-secondary-subtle">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= e(base_url('')) ?>">
            <?= icon_svg('shield', 20, 'text-primary') ?>
            <span>MRKJ Solutions</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link <?= ($activeNav ?? '') === 'home' ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('')) ?>">
                        Overview
                    </a>
                </li>
                <?php if (Auth::check()): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'tickets' ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('tickets')) ?>">
                            Support Tickets
                        </a>
                    </li>
                    <?php if (Auth::isAdmin()): ?>
                        <li class="nav-item">
                            <a class="nav-link <?= ($activeNav ?? '') === 'categories' ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('categories')) ?>">
                                Categories
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($activeNav ?? '') === 'users' ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('admin/users')) ?>">
                                Users
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($activeNav ?? '') === 'import' ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('admin/import')) ?>">
                                Import CSV
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= ($activeNav ?? '') === 'activity' ? 'active fw-semibold' : '' ?>" href="<?= e(base_url('admin/activity-log')) ?>">
                                Activity Log
                            </a>
                        </li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (Auth::check()): ?>
                    <?php $currentUser = Auth::user(); ?>
                    <a class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1 px-3" href="<?= e(base_url('tickets/create')) ?>">
                        <?= icon_svg('plus', 16) ?>
                        <span>New Ticket</span>
                    </a>
                    <span class="text-light small ms-2">
                        <?= e($currentUser['name'] ?? '') ?>
                        <?php if (Auth::isAdmin()): ?>
                            <span class="badge text-bg-warning ms-1">Help Desk Admin</span>
                        <?php elseif (Auth::isTechnician()): ?>
                            <span class="badge text-bg-info ms-1">Technician</span>
                        <?php else: ?>
                            <span class="badge text-bg-secondary ms-1">Client</span>
                        <?php endif; ?>
                    </span>
                    <form method="POST" action="<?= e(base_url('logout')) ?>" class="d-inline ms-1">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn btn-outline-light btn-sm">Sign Out</button>
                    </form>
                <?php else: ?>
                    <a class="btn btn-outline-light btn-sm px-3" href="<?= e(base_url('login')) ?>">Sign In</a>
                    <a class="btn btn-primary btn-sm px-3" href="<?= e(base_url('register')) ?>">Register</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

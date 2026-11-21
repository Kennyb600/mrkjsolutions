<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card-clean p-4 p-md-5">
            <h1 class="h3 fw-bold mb-1">Sign In</h1>
            <p class="text-muted small mb-4">Access the MRKJ Solutions support portal.</p>

            <form method="POST" action="<?= e(base_url('login')) ?>" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Work Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control <?= has_error('email', $errors) ? 'is-invalid' : '' ?>"
                        value="<?= e(old('email', $old)) ?>"
                        required
                        placeholder="name@company.com"
                    >
                    <div class="invalid-feedback">
                        <?= e(has_error('email', $errors) ? error_for('email', $errors) : 'Please enter your email address.') ?>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control <?= has_error('password', $errors) ? 'is-invalid' : '' ?>"
                        required
                        placeholder="Enter your password"
                    >
                    <div class="invalid-feedback">
                        <?= e(has_error('password', $errors) ? error_for('password', $errors) : 'Please enter your password.') ?>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mb-3">Sign In</button>
            </form>

            <div class="text-center small text-muted">
                Need a client account? <a href="<?= e(base_url('register')) ?>" class="text-decoration-none fw-semibold">Create an account</a>
            </div>
        </div>
    </div>
</div>


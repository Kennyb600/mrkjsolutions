<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">
        <div class="card-clean p-4 p-md-5">
            <h1 class="h3 fw-bold mb-1">Create Client Account</h1>
            <p class="text-muted small mb-4">Register to log software issues and track support requests for your company.</p>

            <form method="POST" action="<?= e(base_url('register')) ?>" class="needs-validation" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            class="form-control <?= has_error('name', $errors) ? 'is-invalid' : '' ?>"
                            value="<?= e(old('name', $old)) ?>"
                            required
                            minlength="2"
                            maxlength="80"
                        >
                        <div class="invalid-feedback">
                            <?= e(has_error('name', $errors) ? error_for('name', $errors) : 'Please enter your full name.') ?>
                        </div>
                    </div>

                    <div class="col-md-6">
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
                        >
                        <div class="invalid-feedback">
                            <?= e(has_error('company_name', $errors) ? error_for('company_name', $errors) : 'Please enter your company name.') ?>
                        </div>
                    </div>

                    <div class="col-12">
                        <label for="email" class="form-label fw-semibold">Work Email <span class="text-danger">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-control <?= has_error('email', $errors) ? 'is-invalid' : '' ?>"
                            value="<?= e(old('email', $old)) ?>"
                            required
                            maxlength="120"
                        >
                        <div class="invalid-feedback">
                            <?= e(has_error('email', $errors) ? error_for('email', $errors) : 'Please enter a valid work email.') ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="password" class="form-label fw-semibold">Password <span class="text-danger">*</span></label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control <?= has_error('password', $errors) ? 'is-invalid' : '' ?>"
                            required
                            minlength="8"
                            maxlength="72"
                        >
                        <div class="invalid-feedback">
                            <?= e(has_error('password', $errors) ? error_for('password', $errors) : 'Password must be at least 8 characters.') ?>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label for="password_confirm" class="form-label fw-semibold">Confirm Password <span class="text-danger">*</span></label>
                        <input
                            type="password"
                            id="password_confirm"
                            name="password_confirm"
                            class="form-control <?= has_error('password_confirm', $errors) ? 'is-invalid' : '' ?>"
                            required
                            minlength="8"
                            maxlength="72"
                        >
                        <div class="invalid-feedback">
                            <?= e(has_error('password_confirm', $errors) ? error_for('password_confirm', $errors) : 'Please confirm your password.') ?>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100 mt-4 mb-3">Create Account</button>
            </form>

            <div class="text-center small text-muted">
                Already have an account? <a href="<?= e(base_url('login')) ?>" class="text-decoration-none fw-semibold">Sign In</a>
            </div>
        </div>
    </div>
</div>


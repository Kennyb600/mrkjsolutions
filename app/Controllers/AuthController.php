<?php

declare(strict_types=1);

/**
 * Handles user registration, login, and logout.
 */
class AuthController
{
    /** @var UserModel */
    private $users;

    public function __construct()
    {
        $this->users = new UserModel();
    }

    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: ' . base_url(''));
            exit;
        }

        [$old, $errors] = Flash::pullFormState();

        View::render('auth/login', [
            'pageTitle' => 'Sign In',
            'activeNav' => 'login',
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function login(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('login'));
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed. Please try again.');
            header('Location: ' . base_url('login'));
            exit;
        }

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $validator = new Validator();
        $validator->validateField('email', 'Email', $email, ['required', 'email']);
        $validator->validateField('password', 'Password', $password, ['required']);

        if ($validator->fails()) {
            Flash::setFormState(['email' => $email], $validator->errors());
            Flash::set('danger', 'Please enter a valid email and password.');
            header('Location: ' . base_url('login'));
            exit;
        }

        $user = $this->users->findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            ActivityLogModel::record(null, 'USER_LOGIN_FAILED', 'Failed login attempt for ' . $email);
            Flash::setFormState(['email' => $email], []);
            Flash::set('danger', 'Invalid email or password.');
            header('Location: ' . base_url('login'));
            exit;
        }

        if ((int) ($user['is_active'] ?? 1) === 0) {
            ActivityLogModel::record((int) $user['id'], 'USER_LOGIN_BLOCKED', 'Deactivated account attempted login: ' . $email);
            Flash::setFormState(['email' => $email], []);
            Flash::set('danger', 'This account has been deactivated. Please contact an administrator.');
            header('Location: ' . base_url('login'));
            exit;
        }

        Auth::loginUser($user);
        ActivityLogModel::record((int) $user['id'], 'USER_LOGIN', 'Signed in as ' . $user['email']);
        Flash::set('success', 'Welcome back, ' . $user['name'] . '.');
        header('Location: ' . base_url(''));
        exit;
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            header('Location: ' . base_url(''));
            exit;
        }

        [$old, $errors] = Flash::pullFormState();

        View::render('auth/register', [
            'pageTitle' => 'Create Account',
            'activeNav' => 'register',
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function register(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('register'));
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed. Please try again.');
            header('Location: ' . base_url('register'));
            exit;
        }

        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'company_name' => trim((string) ($_POST['company_name'] ?? '')),
        ];
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['password_confirm'] ?? '');

        $validator = new Validator();
        $validator->validateField('name', 'Full Name', $input['name'], ['required', 'min:2', 'max:80']);
        $validator->validateField('email', 'Work Email', $input['email'], ['required', 'email', 'max:120']);
        $validator->validateField('company_name', 'Company Name', $input['company_name'], ['required', 'min:2', 'max:80']);
        $validator->validateField('password', 'Password', $password, ['required', 'min:8', 'max:72']);

        $errors = $validator->errors();

        if ($password !== $confirmPassword) {
            $errors['password_confirm'] = 'Password confirmation does not match.';
        }

        if (!isset($errors['email']) && $this->users->findByEmail($input['email']) !== null) {
            $errors['email'] = 'An account with this email address already exists.';
        }

        if (!empty($errors)) {
            Flash::setFormState($input, $errors);
            Flash::set('danger', 'Please review the highlighted fields and try again.');
            header('Location: ' . base_url('register'));
            exit;
        }

        $newUserId = $this->users->create($input['name'], $input['email'], $input['company_name'], $password);
        $createdUser = $this->users->findById($newUserId);

        if ($createdUser !== null) {
            Auth::loginUser($createdUser);
        }

        ActivityLogModel::record($newUserId, 'USER_REGISTERED', 'New client account registered: ' . $input['email']);

        // Mandatory Email #1: Welcome / registration confirmation
        $welcomeBody = sprintf(
            "Hello %s,\n\nWelcome to MRKJ Solutions!\nYour client support account for %s has been created.\n\nYou can now log software issues, attach screenshots, and track ticket progress in real time.\n\nRegards,\nMRKJ Solutions Support",
            $input['name'],
            $input['company_name']
        );
        $mailResult = Mailer::send(
            $input['email'],
            $input['name'],
            'Welcome to MRKJ Solutions Support Portal',
            $welcomeBody
        );

        $flashMessage = 'Account created successfully! You are now signed in.';
        if ($mailResult['sent']) {
            $flashMessage .= ' A welcome email has been sent to ' . $input['email'] . '.';
        }

        Flash::set('success', $flashMessage);
        header('Location: ' . base_url(''));
        exit;
    }

    public function logout(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Invalid logout request.');
            header('Location: ' . base_url(''));
            exit;
        }

        $userId = Auth::id();
        ActivityLogModel::record($userId, 'USER_LOGOUT', 'User signed out');

        Auth::logout();
        session_start();
        Flash::set('info', 'You have been signed out.');
        header('Location: ' . base_url('login'));
        exit;
    }
}


<?php

declare(strict_types=1);

/**
 * Handles administrator User & Role Management and System Activity Log review.
 */
class AdminController
{
    /** @var UserModel */
    private $users;

    /** @var ActivityLogModel */
    private $logs;

    public function __construct()
    {
        $this->users = new UserModel();
        $this->logs = new ActivityLogModel();
    }

    public function users(): void
    {
        Auth::requireAdmin();

        [$old, $errors] = Flash::pullFormState();

        View::render('admin/users', [
            'pageTitle' => 'User & Role Management',
            'activeNav' => 'users',
            'users' => $this->users->allWithTicketCounts(),
            'currentUserId' => Auth::id(),
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function storeUser(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Invalid security token or request method.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'email' => trim((string) ($_POST['email'] ?? '')),
            'company_name' => trim((string) ($_POST['company_name'] ?? '')),
            'role' => (string) ($_POST['role'] ?? 'user'),
        ];
        $password = (string) ($_POST['password'] ?? '');

        $validator = new Validator();
        $validator->validateField('name', 'Full Name', $input['name'], ['required', 'min:2', 'max:80']);
        $validator->validateField('email', 'Work Email', $input['email'], ['required', 'email', 'max:120']);
        $validator->validateField('company_name', 'Company Name', $input['company_name'], ['required', 'min:2', 'max:80']);
        $validator->validateField('role', 'Role', $input['role'], ['required', 'in:user,technician,admin']);
        $validator->validateField('password', 'Password', $password, ['required', 'min:8', 'max:72']);

        $errors = $validator->errors();
        if (!isset($errors['email']) && $this->users->findByEmail($input['email']) !== null) {
            $errors['email'] = 'An account with this email address already exists.';
        }

        if (!empty($errors)) {
            Flash::setFormState($input, $errors);
            Flash::set('danger', 'Please review the highlighted fields and try again.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $this->users->create($input['name'], $input['email'], $input['company_name'], $password, $input['role']);
        ActivityLogModel::record(
            Auth::id(),
            'USER_CREATED_BY_ADMIN',
            'Created ' . $input['role'] . ' account for ' . $input['email']
        );

        Mailer::send(
            $input['email'],
            $input['name'],
            'Your MRKJ Solutions Help Desk Account',
            "Hello {$input['name']},\n\nAn administrator has created your MRKJ Solutions Help Desk account for {$input['company_name']}.\n\nEmail: {$input['email']}\nRole: {$input['role']}\n\nYou can now sign in at the support portal.\n\nRegards,\nMRKJ Solutions Support"
        );

        Flash::set('success', 'User account for ' . $input['name'] . ' created.');
        header('Location: ' . base_url('admin/users'));
        exit;
    }

    public function deleteUser(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Invalid security token or request method.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $targetId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$targetId || $targetId <= 0) {
            Flash::set('danger', 'Invalid user identifier.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        // Guard: prevent an admin from deleting their own account
        if ($targetId === Auth::id()) {
            Flash::set('warning', 'You cannot delete your own account.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $targetUser = $this->users->findById($targetId);
        if ($targetUser === null) {
            Flash::set('warning', 'User account not found.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        if ($this->users->delete($targetId)) {
            ActivityLogModel::record(
                Auth::id(),
                'USER_DELETED_BY_ADMIN',
                'Deleted user account ' . $targetUser['email']
            );
            Flash::set('success', 'Removed user account for ' . $targetUser['name'] . '.');
        } else {
            Flash::set('warning', 'Unable to remove user account.');
        }

        header('Location: ' . base_url('admin/users'));
        exit;
    }

    public function updateUserRole(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Invalid security token or request method.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $targetId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $newRole = (string) ($_POST['role'] ?? '');

        if (!$targetId || $targetId <= 0 || !in_array($newRole, ['user', 'technician', 'admin'], true)) {
            Flash::set('danger', 'Invalid user or role selection.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        // Guard: prevent an admin from demoting their own account
        if ($targetId === Auth::id()) {
            Flash::set('warning', 'You cannot change your own role.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $targetUser = $this->users->findById($targetId);
        if ($targetUser === null) {
            Flash::set('warning', 'User account not found.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $this->users->updateRole($targetId, $newRole);
        ActivityLogModel::record(
            Auth::id(),
            'USER_ROLE_CHANGED',
            'Changed role for ' . $targetUser['email'] . ' to ' . $newRole
        );

        Flash::set('success', 'Updated role for ' . $targetUser['name'] . ' to ' . $newRole . '.');
        header('Location: ' . base_url('admin/users'));
        exit;
    }

    public function toggleUserActive(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Invalid security token or request method.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $targetId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$targetId || $targetId <= 0) {
            Flash::set('danger', 'Invalid user identifier.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        // Guard: prevent an admin from deactivating their own account
        if ($targetId === Auth::id()) {
            Flash::set('warning', 'You cannot deactivate your own account.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $targetUser = $this->users->findById($targetId);
        if ($targetUser === null) {
            Flash::set('warning', 'User account not found.');
            header('Location: ' . base_url('admin/users'));
            exit;
        }

        $newActive = ((int) $targetUser['is_active'] === 0);
        $this->users->setActive($targetId, $newActive);

        $actionLabel = $newActive ? 'activated' : 'deactivated';
        ActivityLogModel::record(
            Auth::id(),
            'USER_STATUS_CHANGED',
            ucfirst($actionLabel) . ' account ' . $targetUser['email']
        );

        Flash::set('success', 'Account for ' . $targetUser['name'] . ' has been ' . $actionLabel . '.');
        header('Location: ' . base_url('admin/users'));
        exit;
    }

    public function activityLog(): void
    {
        Auth::requireAdmin();

        View::render('admin/activity_log', [
            'pageTitle' => 'System Activity Log',
            'activeNav' => 'activity',
            'logs' => $this->logs->recent(100),
        ]);
    }

    public function activityLogFeed(): void
    {
        if (!Auth::isAdmin()) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }

        $logs = array_map(static function (array $entry): array {
            return [
                'id' => (int) $entry['id'],
                'created_at' => format_date($entry['created_at']),
                'user_name' => $entry['user_name'] ?? '',
                'user_email' => $entry['user_email'] ?? '',
                'action' => $entry['action'],
                'details' => $entry['details'] ?? '',
                'ip_address' => $entry['ip_address'] ?? '-',
            ];
        }, $this->logs->recent(100));

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode(['logs' => $logs]);
        exit;
    }

    public function showImport(): void
    {
        Auth::requireAdmin();

        View::render('admin/import', [
            'pageTitle' => 'Bulk CSV Import',
            'activeNav' => 'import',
        ]);
    }

    public function downloadSampleCsv(): void
    {
        Auth::requireAdmin();

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="mrkjsolutions-import-template.csv"');

        $output = fopen('php://output', 'w');
        if ($output === false) {
            return;
        }

        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, ['company_name', 'requester_name', 'requester_email', 'category', 'priority', 'subject', 'description']);
        fputcsv($output, [
            'Harbor Health',
            'Marcus Vance',
            'mvance@harborhealth.org',
            'Performance',
            'High',
            'Patient report export exceeds 30s timeout',
            'Running the quarterly PDF export for more than 5,000 rows returns a gateway timeout error.',
        ]);
        fclose($output);
        exit;
    }

    public function importCsv(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Invalid security token or request method.');
            header('Location: ' . base_url('admin/import'));
            exit;
        }

        $file = $_FILES['csv_file'] ?? null;
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            Flash::set('danger', 'Please select a valid CSV file to upload.');
            header('Location: ' . base_url('admin/import'));
            exit;
        }

        if ((int) ($file['size'] ?? 0) > 2097152) {
            Flash::set('danger', 'CSV file must not exceed 2 MB.');
            header('Location: ' . base_url('admin/import'));
            exit;
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            Flash::set('danger', 'Only .csv files are accepted. In Excel, choose Save As -> CSV (Comma delimited).');
            header('Location: ' . base_url('admin/import'));
            exit;
        }

        $handle = fopen($file['tmp_name'], 'r');
        if ($handle === false) {
            Flash::set('danger', 'Unable to read the uploaded CSV file.');
            header('Location: ' . base_url('admin/import'));
            exit;
        }

        $header = fgetcsv($handle);
        if ($header === false || count($header) < 7) {
            fclose($handle);
            Flash::set('danger', 'Invalid CSV header. Please use the provided sample template.');
            header('Location: ' . base_url('admin/import'));
            exit;
        }

        // Strip UTF-8 BOM from first header cell if present
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);

        $ticketRepo = new TicketRepository();
        $categoryModel = new CategoryModel();
        $imported = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < 7) {
                $skipped++;
                continue;
            }

            $companyName = trim((string) $row[0]);
            $requesterName = trim((string) $row[1]);
            $requesterEmail = trim((string) $row[2]);
            $categoryName = trim((string) $row[3]);
            $priority = trim((string) $row[4]);
            $subject = trim((string) $row[5]);
            $description = trim((string) $row[6]);

            $validator = new Validator();
            $validator->validateField('company_name', 'Company', $companyName, ['required', 'min:2', 'max:80']);
            $validator->validateField('requester_name', 'Contact', $requesterName, ['required', 'min:2', 'max:80']);
            $validator->validateField('requester_email', 'Email', $requesterEmail, ['required', 'email', 'max:120']);
            $validator->validateField('category', 'Category', $categoryName, ['required', 'min:2', 'max:40']);
            $validator->validateField('priority', 'Priority', $priority, ['required', 'in:' . implode(',', TicketRepository::PRIORITIES)]);
            $validator->validateField('subject', 'Subject', $subject, ['required', 'min:5', 'max:120']);
            $validator->validateField('description', 'Description', $description, ['required', 'min:15', 'max:2000']);

            if ($validator->fails()) {
                $skipped++;
                continue;
            }

            $existingCat = $categoryModel->findByName($categoryName);
            $categoryId = $existingCat !== null
                ? (int) $existingCat['id']
                : $categoryModel->create($categoryName);

            $matchedUser = $this->users->findByEmail($requesterEmail);
            $ownerUserId = $matchedUser !== null ? (int) $matchedUser['id'] : (int) Auth::id();

            $ticketRepo->create([
                'company_name' => $companyName,
                'requester_name' => $requesterName,
                'requester_email' => $requesterEmail,
                'category_id' => $categoryId,
                'priority' => $priority,
                'subject' => $subject,
                'description' => $description,
                'screenshot' => null,
            ], $ownerUserId);

            $imported++;
        }

        fclose($handle);

        ActivityLogModel::record(
            Auth::id(),
            'TICKETS_CSV_IMPORTED',
            "Imported {$imported} tickets from CSV (skipped {$skipped} invalid rows)"
        );

        if ($imported > 0) {
            Flash::set('success', "Successfully imported {$imported} ticket(s) into the database." . ($skipped > 0 ? " Skipped {$skipped} invalid row(s)." : ''));
        } else {
            Flash::set('warning', "No valid rows were imported ({$skipped} row(s) skipped). Check your CSV columns and values.");
        }

        header('Location: ' . base_url('admin/import'));
        exit;
    }
}


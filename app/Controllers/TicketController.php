<?php

declare(strict_types=1);

/**
 * Handles ticket listing, detail viewing, creation, editing, status triage, deletion, and CSV export.
 * Enforces authentication, ownership rules, and administrator privileges on the server.
 */
class TicketController
{
    /** @var TicketRepository */
    private $tickets;

    /** @var CategoryModel */
    private $categories;

    /** @var CommentModel */
    private $comments;

    /** @var UserModel */
    private $users;

    public function __construct()
    {
        $this->tickets = new TicketRepository();
        $this->categories = new CategoryModel();
        $this->comments = new CommentModel();
        $this->users = new UserModel();
    }

    public function index(): void
    {
        Auth::requireLogin();

        $keyword = (string) ($_GET['q'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $priority = (string) ($_GET['priority'] ?? '');

        $ownerScope = Auth::isStaff() ? null : Auth::clientId();
        $filteredTickets = $this->tickets->filter($keyword, $status, $priority, $ownerScope);

        View::render('tickets/index', [
            'pageTitle' => 'Client Support Queue',
            'activeNav' => 'tickets',
            'tickets' => $filteredTickets,
            'filters' => [
                'q' => $keyword,
                'status' => $status,
                'priority' => $priority,
            ],
            'statuses' => TicketRepository::STATUSES,
            'priorities' => TicketRepository::PRIORITIES,
        ]);
    }

    public function show(): void
    {
        Auth::requireLogin();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if ($id === false || $id === null || $id <= 0) {
            Flash::set('danger', 'Invalid ticket identifier requested.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $ticket = $this->tickets->findById($id);
        if ($ticket === null) {
            http_response_code(404);
            Flash::set('warning', 'The requested support ticket could not be found.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if (!Auth::canAccessTicket($ticket)) {
            http_response_code(403);
            Flash::set('danger', 'Access denied. You may only view support tickets that belong to your company.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        View::render('tickets/show', [
            'pageTitle' => $ticket['reference'] . ' — ' . $ticket['subject'],
            'activeNav' => 'tickets',
            'ticket' => $ticket,
            'statuses' => TicketRepository::STATUSES,
            'priorities' => TicketRepository::PRIORITIES,
            'categories' => Auth::isStaff() ? $this->categories->all() : [],
            'comments' => $this->comments->forTicket($id),
            'staffMembers' => Auth::isStaff() ? $this->users->staff() : [],
        ]);
    }

    public function create(): void
    {
        Auth::requireLogin();

        [$old, $errors] = Flash::pullFormState();
        $user = Auth::user();
        if (empty($old) && $user !== null) {
            $old = [
                'requester_name' => $user['name'],
                'requester_email' => $user['email'],
                'company_name' => $user['company_name'],
            ];
        }

        View::render('tickets/create', [
            'pageTitle' => 'Log Software Issue',
            'activeNav' => 'create',
            'categories' => $this->categories->all(),
            'priorities' => TicketRepository::PRIORITIES,
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('tickets/create'));
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed. Please refresh the form and try again.');
            header('Location: ' . base_url('tickets/create'));
            exit;
        }

        $isStaff = Auth::isStaff();
        $defaultCategoryId = $this->getDefaultCategoryId();

        $input = [
            'requester_name' => (string) ($_POST['requester_name'] ?? ''),
            'requester_email' => (string) ($_POST['requester_email'] ?? ''),
            'company_name' => (string) ($_POST['company_name'] ?? ''),
            'category_id' => $isStaff ? (string) ($_POST['category_id'] ?? '') : (string) $defaultCategoryId,
            'priority' => $isStaff ? (string) ($_POST['priority'] ?? '') : 'Medium',
            'subject' => (string) ($_POST['subject'] ?? ''),
            'description' => (string) ($_POST['description'] ?? ''),
        ];

        $validator = new Validator();
        $validator->validateField('requester_name', 'Contact Name', $input['requester_name'], ['required', 'min:2', 'max:80']);
        $validator->validateField('requester_email', 'Work Email', $input['requester_email'], ['required', 'email', 'max:120']);
        $validator->validateField('company_name', 'Company Name', $input['company_name'], ['required', 'min:2', 'max:80']);
        if ($isStaff) {
            $validator->validateField('category_id', 'Category', $input['category_id'], ['required']);
            $validator->validateField('priority', 'Priority', $input['priority'], [
                'required',
                'in:' . implode(',', TicketRepository::PRIORITIES),
            ]);
        }
        $validator->validateField('subject', 'Subject', $input['subject'], ['required', 'min:5', 'max:120']);
        $validator->validateField('description', 'Issue Description', $input['description'], ['required', 'min:15', 'max:2000']);

        $uploadDir = __DIR__ . '/../../public/uploads';
        $uploadResult = UploadHandler::handleScreenshot($_FILES['screenshot'] ?? [], $uploadDir);
        $errors = $validator->errors();

        $categoryId = (int) $input['category_id'];
        if ($isStaff && !isset($errors['category_id']) && ($categoryId <= 0 || $this->categories->findById($categoryId) === null)) {
            $errors['category_id'] = 'Please select a valid Category.';
        }

        if ($uploadResult['error'] !== null) {
            $errors['screenshot'] = $uploadResult['error'];
        }

        if (!empty($errors)) {
            if ($uploadResult['filename'] !== null) {
                UploadHandler::deleteFile($uploadResult['filename'], $uploadDir);
            }
            Flash::setFormState($input, $errors);
            Flash::set('danger', 'Please review the highlighted fields and correct the validation errors.');
            header('Location: ' . base_url('tickets/create'));
            exit;
        }

        $input['screenshot'] = $uploadResult['filename'];
        $created = $this->tickets->create($input, (int) Auth::id());
        ActivityLogModel::record(Auth::id(), 'TICKET_CREATED', 'Created ' . $created['reference'] . ': ' . $created['subject']);

        // Transactional notification on ticket creation
        $emailBody = sprintf(
            "Hello %s,\n\nYour software support request has been logged with MRKJ Solutions.\n\nReference: %s\nCompany: %s\nCategory: %s\nPriority: %s\nSubject: %s\n\nOur engineering team will review your ticket shortly.\n\nRegards,\nMRKJ Solutions Support",
            $created['requester_name'],
            $created['reference'],
            $created['company_name'],
            $created['category'],
            $created['priority'],
            $created['subject']
        );
        $mailResult = Mailer::send(
            $created['requester_email'],
            $created['requester_name'],
            '[' . $created['reference'] . '] Support Request Received',
            $emailBody
        );

        $flashMessage = 'Ticket ' . $created['reference'] . ' has been submitted and queued for triage.';
        if ($mailResult['sent']) {
            $flashMessage .= ' Confirmation email sent to ' . $created['requester_email'] . '.';
        }

        Flash::set('success', $flashMessage);
        header('Location: ' . base_url('tickets/show?id=' . $created['id']));
        exit;
    }

    public function updateStatus(): void
    {
        Auth::requireStaff();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Flash::set('danger', 'Invalid ticket identifier.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed. Please try again.');
            header('Location: ' . base_url('tickets/show?id=' . $id));
            exit;
        }

        $status = (string) ($_POST['status'] ?? '');
        $priority = (string) ($_POST['priority'] ?? '');
        $resolutionNote = (string) ($_POST['resolution_note'] ?? '');
        $categoryRaw = trim((string) ($_POST['category_id'] ?? ''));
        $categoryId = ($categoryRaw !== '' && ctype_digit($categoryRaw)) ? (int) $categoryRaw : null;
        $assignedRaw = trim((string) ($_POST['assigned_to'] ?? ''));
        $assignedTo = ($assignedRaw !== '' && ctype_digit($assignedRaw)) ? (int) $assignedRaw : null;

        $validator = new Validator();
        $validator->validateField('status', 'Status', $status, [
            'required',
            'in:' . implode(',', TicketRepository::STATUSES),
        ]);
        $validator->validateField('priority', 'Priority', $priority, [
            'required',
            'in:' . implode(',', TicketRepository::PRIORITIES),
        ]);
        $validator->validateField('resolution_note', 'Developer Note', $resolutionNote, ['max:1000']);

        if ($validator->fails()) {
            Flash::set('danger', 'Please select a valid status and priority.');
            header('Location: ' . base_url('tickets/show?id=' . $id));
            exit;
        }

        if ($categoryId !== null && $this->categories->findById($categoryId) === null) {
            $categoryId = null;
        }

        if ($assignedTo !== null) {
            if (Auth::isTechnician() && $assignedTo !== Auth::id()) {
                Flash::set('danger', 'Technicians may only assign tickets to themselves.');
                header('Location: ' . base_url('tickets/show?id=' . $id));
                exit;
            }

            $assignee = $this->users->findById($assignedTo);
            if ($assignee === null || !in_array($assignee['role'], ['technician', 'admin'], true)) {
                $assignedTo = null;
            }
        }

        if (!$this->tickets->updateStatus($id, $status, $priority, $resolutionNote, $assignedTo, $categoryId)) {
            Flash::set('warning', 'Ticket not found.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $updatedTicket = $this->tickets->findById($id);
        ActivityLogModel::record(
            Auth::id(),
            'TICKET_STATUS_UPDATED',
            'Updated ' . ($updatedTicket['reference'] ?? ('#' . $id)) . ' to ' . $status . ' (' . $priority . ')'
        );
        $flashMessage = 'Ticket status updated to "' . $status . '" (' . $priority . ' priority).';

        if ($updatedTicket !== null) {
            $noteSection = trim($resolutionNote) !== '' ? "\nDeveloper Note:\n" . trim($resolutionNote) . "\n" : '';
            $emailBody = sprintf(
                "Hello %s,\n\nThere is an update on your support ticket %s (%s).\n\nNew Status: %s\nPriority: %s\n%s\nRegards,\nMRKJ Solutions Support",
                $updatedTicket['requester_name'],
                $updatedTicket['reference'],
                $updatedTicket['subject'],
                $status,
                $priority,
                $noteSection
            );
            $mailResult = Mailer::send(
                $updatedTicket['requester_email'],
                $updatedTicket['requester_name'],
                '[' . $updatedTicket['reference'] . '] Status Updated to ' . $status,
                $emailBody
            );
            if ($mailResult['sent']) {
                $flashMessage .= ' Update email sent to ' . $updatedTicket['requester_email'] . '.';
            }
        }

        Flash::set('success', $flashMessage);
        header('Location: ' . base_url('tickets/show?id=' . $id));
        exit;
    }

    public function addComment(): void
    {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Flash::set('danger', 'Invalid ticket identifier.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed. Please try again.');
            header('Location: ' . base_url('tickets/show?id=' . $id));
            exit;
        }

        $ticket = $this->tickets->findById($id);
        if ($ticket === null || !Auth::canAccessTicket($ticket)) {
            http_response_code(403);
            Flash::set('danger', 'Access denied.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $message = (string) ($_POST['message'] ?? '');
        $validator = new Validator();
        $validator->validateField('message', 'Reply Message', $message, ['required', 'min:2', 'max:1500']);

        if ($validator->fails()) {
            Flash::set('danger', 'Reply message must be between 2 and 1,500 characters.');
            header('Location: ' . base_url('tickets/show?id=' . $id));
            exit;
        }

        $this->comments->create($id, (int) Auth::id(), $message);
        ActivityLogModel::record(Auth::id(), 'TICKET_COMMENT_ADDED', 'Posted reply on ' . $ticket['reference']);

        $currentUser = Auth::user();
        $senderName = $currentUser['name'] ?? 'User';
        $mailSent = false;

        if (Auth::isStaff()) {
            // Technician or Help Desk Admin replied -> notify client requester
            $body = "Hello {$ticket['requester_name']},\n\n{$senderName} posted a reply on your support ticket {$ticket['reference']} ({$ticket['subject']}):\n\n\"" . trim($message) . "\"\n\nSign in to reply in the portal.\n\nRegards,\nMRKJ Solutions Support";
            $res = Mailer::send($ticket['requester_email'], $ticket['requester_name'], "[{$ticket['reference']}] New Support Reply", $body);
            $mailSent = $res['sent'];
        } elseif (!empty($ticket['assigned_email'])) {
            // Client replied -> notify assigned technician/officer
            $body = "Hello {$ticket['assigned_name']},\n\n{$senderName} ({$ticket['company_name']}) replied on ticket {$ticket['reference']} ({$ticket['subject']}):\n\n\"" . trim($message) . "\"\n\nRegards,\nMRKJ Solutions Support";
            $res = Mailer::send($ticket['assigned_email'], $ticket['assigned_name'], "[{$ticket['reference']}] New Client Reply", $body);
            $mailSent = $res['sent'];
        }

        $flash = 'Reply posted to ' . $ticket['reference'] . '.';
        if ($mailSent) {
            $flash .= ' Email notification sent.';
        }

        Flash::set('success', $flash);
        header('Location: ' . base_url('tickets/show?id=' . $id));
        exit;
    }

    public function edit(): void
    {
        Auth::requireLogin();

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $ticket = ($id && $id > 0) ? $this->tickets->findById($id) : null;

        if ($ticket === null) {
            Flash::set('warning', 'The requested support ticket could not be found.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if (!Auth::canAccessTicket($ticket)) {
            http_response_code(403);
            Flash::set('danger', 'Access denied. You may only edit your own support tickets.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        [$old, $errors] = Flash::pullFormState();
        if (empty($old)) {
            $old = $ticket;
        }

        View::render('tickets/edit', [
            'pageTitle' => 'Edit ' . $ticket['reference'],
            'activeNav' => 'tickets',
            'ticket' => $ticket,
            'categories' => $this->categories->all(),
            'priorities' => TicketRepository::PRIORITIES,
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function update(): void
    {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0) {
            Flash::set('danger', 'Invalid ticket identifier.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed. Please try again.');
            header('Location: ' . base_url('tickets/edit?id=' . $id));
            exit;
        }

        $existing = $this->tickets->findById($id);
        if ($existing === null) {
            Flash::set('warning', 'Ticket not found.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if (!Auth::canAccessTicket($existing)) {
            http_response_code(403);
            Flash::set('danger', 'Access denied. You may only edit your own support tickets.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $isStaff = Auth::isStaff();

        $input = [
            'requester_name' => (string) ($_POST['requester_name'] ?? ''),
            'requester_email' => (string) ($_POST['requester_email'] ?? ''),
            'company_name' => (string) ($_POST['company_name'] ?? ''),
            'category_id' => $isStaff ? (string) ($_POST['category_id'] ?? '') : (string) $existing['category_id'],
            'priority' => $isStaff ? (string) ($_POST['priority'] ?? '') : (string) $existing['priority'],
            'subject' => (string) ($_POST['subject'] ?? ''),
            'description' => (string) ($_POST['description'] ?? ''),
        ];

        $validator = new Validator();
        $validator->validateField('requester_name', 'Contact Name', $input['requester_name'], ['required', 'min:2', 'max:80']);
        $validator->validateField('requester_email', 'Work Email', $input['requester_email'], ['required', 'email', 'max:120']);
        $validator->validateField('company_name', 'Company Name', $input['company_name'], ['required', 'min:2', 'max:80']);
        if ($isStaff) {
            $validator->validateField('category_id', 'Category', $input['category_id'], ['required']);
            $validator->validateField('priority', 'Priority', $input['priority'], [
                'required',
                'in:' . implode(',', TicketRepository::PRIORITIES),
            ]);
        }
        $validator->validateField('subject', 'Subject', $input['subject'], ['required', 'min:5', 'max:120']);
        $validator->validateField('description', 'Issue Description', $input['description'], ['required', 'min:15', 'max:2000']);

        $errors = $validator->errors();
        $categoryId = (int) $input['category_id'];
        if ($isStaff && !isset($errors['category_id']) && ($categoryId <= 0 || $this->categories->findById($categoryId) === null)) {
            $errors['category_id'] = 'Please select a valid Category.';
        }

        if (!empty($errors)) {
            Flash::setFormState($input, $errors);
            Flash::set('danger', 'Please review the highlighted fields and correct the validation errors.');
            header('Location: ' . base_url('tickets/edit?id=' . $id));
            exit;
        }

        $this->tickets->update($id, $input);
        ActivityLogModel::record(Auth::id(), 'TICKET_UPDATED', 'Edited details for ' . $existing['reference']);

        Flash::set('success', 'Ticket details updated successfully.');
        header('Location: ' . base_url('tickets/show?id=' . $id));
        exit;
    }

    public function delete(): void
    {
        Auth::requireLogin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            Flash::set('danger', 'Invalid request method.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0 || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed or invalid ticket.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        $ticket = $this->tickets->findById($id);
        if ($ticket === null) {
            Flash::set('warning', 'Ticket could not be found.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if (!Auth::canAccessTicket($ticket)) {
            http_response_code(403);
            Flash::set('danger', 'Access denied. You may only delete your own support tickets.');
            header('Location: ' . base_url('tickets'));
            exit;
        }

        if ($this->tickets->delete($id)) {
            if (!empty($ticket['screenshot'])) {
                UploadHandler::deleteFile($ticket['screenshot'], __DIR__ . '/../../public/uploads');
            }
            ActivityLogModel::record(Auth::id(), 'TICKET_DELETED', 'Deleted ' . $ticket['reference']);
            Flash::set('success', 'Support ticket deleted.');
        } else {
            Flash::set('warning', 'Ticket could not be found.');
        }

        header('Location: ' . base_url('tickets'));
        exit;
    }

    public function exportCsv(): void
    {
        Auth::requireAdmin();

        $keyword = (string) ($_GET['q'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $priority = (string) ($_GET['priority'] ?? '');

        $tickets = $this->tickets->filter($keyword, $status, $priority, null);
        ActivityLogModel::record(Auth::id(), 'TICKETS_CSV_EXPORTED', 'Exported ' . count($tickets) . ' tickets to CSV');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="mrkjsolutions-tickets-' . date('Y-m-d') . '.csv"');

        $output = fopen('php://output', 'w');
        if ($output === false) {
            return;
        }

        // UTF-8 BOM so Microsoft Excel opens the CSV cleanly
        fwrite($output, "\xEF\xBB\xBF");

        fputcsv($output, ['Reference', 'Company', 'Contact', 'Email', 'Category', 'Priority', 'Status', 'Subject', 'Created At']);

        foreach ($tickets as $ticket) {
            $row = [
                $ticket['reference'],
                $ticket['company_name'],
                $ticket['requester_name'],
                $ticket['requester_email'],
                $ticket['category'],
                $ticket['priority'],
                $ticket['status'],
                $ticket['subject'],
                $ticket['created_at'],
            ];

            $safeRow = array_map(static function (string $cell): string {
                if ($cell !== '' && in_array($cell[0], ['=', '+', '-', '@'], true)) {
                    return "'" . $cell;
                }
                return $cell;
            }, $row);

            fputcsv($output, $safeRow);
        }

        fclose($output);
        exit;
    }

    /**
     * JSON endpoint for live dashboard & queue auto-refresh via Fetch API.
     */
    public function feed(): void
    {
        if (!Auth::check()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $keyword = (string) ($_GET['q'] ?? '');
        $status = (string) ($_GET['status'] ?? '');
        $priority = (string) ($_GET['priority'] ?? '');
        $limit = filter_input(INPUT_GET, 'limit', FILTER_VALIDATE_INT);

        $ownerScope = Auth::isStaff() ? null : Auth::clientId();
        $tickets = $this->tickets->filter($keyword, $status, $priority, $ownerScope);

        if ($limit && $limit > 0) {
            $tickets = array_slice($tickets, 0, $limit);
        }

        $stats = $this->tickets->getStatistics($ownerScope);

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode([
            'stats' => $stats,
            'tickets' => $tickets,
        ]);
        exit;
    }

    /**
     * JSON endpoint for live ticket detail & conversation thread auto-refresh via Fetch API.
     */
    public function detailFeed(): void
    {
        if (!Auth::check()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => 'Unauthorized']);
            exit;
        }

        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        $ticket = ($id && $id > 0) ? $this->tickets->findById($id) : null;

        if ($ticket === null || !Auth::canAccessTicket($ticket)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['error' => 'Forbidden']);
            exit;
        }

        $comments = $this->comments->forTicket($id);

        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');
        echo json_encode([
            'ticket' => [
                'id' => (int) $ticket['id'],
                'status' => $ticket['status'],
                'priority' => $ticket['priority'],
                'category' => $ticket['category'],
                'assigned_name' => $ticket['assigned_name'] ?? 'Unassigned',
                'resolution_note' => $ticket['resolution_note'] ?? '',
                'updated_at' => format_date($ticket['updated_at'] ?? $ticket['created_at']),
            ],
            'comments' => array_map(static function (array $c): array {
                return [
                    'id' => (int) $c['id'],
                    'author_name' => $c['author_name'],
                    'author_role' => $c['author_role'],
                    'author_company' => $c['author_company'],
                    'message' => $c['message'],
                    'created_at' => format_date($c['created_at']),
                ];
            }, $comments),
        ]);
        exit;
    }

    /**
     * Resolve the default category ID assigned when a client logs a ticket before admin triage.
     */
    private function getDefaultCategoryId(): int
    {
        $pending = $this->categories->findByName('Pending Triage');
        if ($pending !== null) {
            return (int) $pending['id'];
        }

        $all = $this->categories->all();
        if (!empty($all)) {
            return (int) $all[0]['id'];
        }

        return $this->categories->create('Pending Triage', 'New requests awaiting developer review and categorization');
    }
}

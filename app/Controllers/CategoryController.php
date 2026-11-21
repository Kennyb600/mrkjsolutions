<?php

declare(strict_types=1);

/**
 * Handles administrator management of software issue categories.
 */
class CategoryController
{
    /** @var CategoryModel */
    private $categories;

    public function __construct()
    {
        $this->categories = new CategoryModel();
    }

    public function index(): void
    {
        Auth::requireAdmin();

        [$old, $errors] = Flash::pullFormState();

        View::render('categories/index', [
            'pageTitle' => 'Manage Categories',
            'activeNav' => 'categories',
            'categories' => $this->categories->allWithTicketCounts(),
            'old' => $old,
            'errors' => $errors,
        ]);
    }

    public function store(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('categories'));
            exit;
        }

        if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Security validation failed. Please try again.');
            header('Location: ' . base_url('categories'));
            exit;
        }

        $input = [
            'name' => trim((string) ($_POST['name'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
        ];

        $validator = new Validator();
        $validator->validateField('name', 'Category Name', $input['name'], ['required', 'min:2', 'max:40']);
        $validator->validateField('description', 'Description', $input['description'], ['max:160']);
        $errors = $validator->errors();

        if (!isset($errors['name']) && $this->categories->findByName($input['name']) !== null) {
            $errors['name'] = 'This category already exists.';
        }

        if (!empty($errors)) {
            Flash::setFormState($input, $errors);
            Flash::set('danger', 'Please correct the highlighted category fields.');
            header('Location: ' . base_url('categories'));
            exit;
        }

        $this->categories->create($input['name'], $input['description']);
        ActivityLogModel::record(Auth::id(), 'CATEGORY_CREATED', 'Added category: ' . $input['name']);
        Flash::set('success', 'Category "' . $input['name'] . '" added.');
        header('Location: ' . base_url('categories'));
        exit;
    }

    public function delete(): void
    {
        Auth::requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            header('Location: ' . base_url('categories'));
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if (!$id || $id <= 0 || !verify_csrf_token($_POST['csrf_token'] ?? null)) {
            Flash::set('danger', 'Invalid category delete request.');
            header('Location: ' . base_url('categories'));
            exit;
        }

        if ($this->categories->countTickets($id) > 0) {
            Flash::set('warning', 'Cannot delete a category that is currently assigned to existing tickets.');
            header('Location: ' . base_url('categories'));
            exit;
        }

        if ($this->categories->delete($id)) {
            ActivityLogModel::record(Auth::id(), 'CATEGORY_DELETED', 'Deleted category ID #' . $id);
            Flash::set('success', 'Category deleted.');
        } else {
            Flash::set('warning', 'Category not found.');
        }

        header('Location: ' . base_url('categories'));
        exit;
    }
}


<?php

declare(strict_types=1);

/**
 * Ticket Repository using PDO prepared statements with JOINs on clients and categories.
 */
class TicketRepository
{
    public const PRIORITIES = ['Low', 'Medium', 'High', 'Critical'];
    public const STATUSES = ['Open', 'In Progress', 'Waiting on Client', 'Resolved', 'Closed'];

    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Return tickets joined with client company, category, assignee, and reply count.
     */
    public function filter(string $keyword = '', string $status = '', string $priority = '', ?int $ownerClientId = null): array
    {
        $sql = 'SELECT t.*, c.name AS company_name, cat.name AS category,
                       assignee.name AS assigned_name,
                       (SELECT COUNT(*) FROM ticket_comments tc WHERE tc.ticket_id = t.id) AS comment_count
                FROM tickets t
                INNER JOIN clients c ON t.client_id = c.id
                INNER JOIN categories cat ON t.category_id = cat.id
                LEFT JOIN users assignee ON t.assigned_to = assignee.id
                WHERE 1=1';
        $params = [];

        if ($ownerClientId !== null) {
            $sql .= ' AND t.client_id = :client_id';
            $params[':client_id'] = $ownerClientId;
        }

        if ($status !== '') {
            $sql .= ' AND t.status = :status';
            $params[':status'] = $status;
        }

        if ($priority !== '') {
            $sql .= ' AND t.priority = :priority';
            $params[':priority'] = $priority;
        }

        $keyword = trim($keyword);
        if ($keyword !== '') {
            $sql .= ' AND (t.reference LIKE :kw1 OR t.subject LIKE :kw2 OR t.requester_name LIKE :kw3 OR c.name LIKE :kw4 OR cat.name LIKE :kw5)';
            $like = '%' . $keyword . '%';
            $params[':kw1'] = $like;
            $params[':kw2'] = $like;
            $params[':kw3'] = $like;
            $params[':kw4'] = $like;
            $params[':kw5'] = $like;
        }

        $sql .= ' ORDER BY t.id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    /**
     * Find a single ticket by numeric ID, including client, category, and assigned developer details.
     */
    public function findById(int $id): ?array
    {
        $sql = 'SELECT t.*, c.name AS company_name, cat.name AS category,
                       assignee.name AS assigned_name, assignee.email AS assigned_email
                FROM tickets t
                INNER JOIN clients c ON t.client_id = c.id
                INNER JOIN categories cat ON t.category_id = cat.id
                LEFT JOIN users assignee ON t.assigned_to = assignee.id
                WHERE t.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $ticket = $stmt->fetch();

        return $ticket !== false ? $ticket : null;
    }

    /**
     * Create a new ticket record owned by the given user ID.
     */
    public function create(array $data, int $userId): array
    {
        $clientModel = new ClientModel();
        $clientId = $clientModel->findOrCreateByName($data['company_name']);
        $tempRef = 'TMP-' . bin2hex(random_bytes(4));

        $stmt = $this->db->prepare(
            'INSERT INTO tickets (user_id, client_id, category_id, reference, subject, priority, status, requester_name, requester_email, description, screenshot)
             VALUES (:user_id, :client_id, :category_id, :reference, :subject, :priority, :status, :requester_name, :requester_email, :description, :screenshot)'
        );

        $stmt->execute([
            ':user_id' => $userId,
            ':client_id' => $clientId,
            ':category_id' => (int) $data['category_id'],
            ':reference' => $tempRef,
            ':subject' => trim($data['subject']),
            ':priority' => trim($data['priority']),
            ':status' => 'Open',
            ':requester_name' => trim($data['requester_name']),
            ':requester_email' => trim($data['requester_email']),
            ':description' => trim($data['description']),
            ':screenshot' => $data['screenshot'] ?? null,
        ]);

        $newId = (int) $this->db->lastInsertId();
        $reference = 'MRKJ-' . $newId;

        $updateRef = $this->db->prepare('UPDATE tickets SET reference = :reference WHERE id = :id');
        $updateRef->execute([':reference' => $reference, ':id' => $newId]);

        return $this->findById($newId) ?? [];
    }

    /**
     * Update a ticket's category, status, priority, assigned developer, and resolution note.
     */
    public function updateStatus(int $id, string $status, string $priority, string $resolutionNote = '', ?int $assignedTo = null, ?int $categoryId = null): bool
    {
        if ($categoryId !== null) {
            $stmt = $this->db->prepare(
                'UPDATE tickets
                 SET category_id = :category_id,
                     status = :status,
                     priority = :priority,
                     assigned_to = :assigned_to,
                     resolution_note = :resolution_note
                 WHERE id = :id'
            );

            $stmt->execute([
                ':category_id' => $categoryId,
                ':status' => $status,
                ':priority' => $priority,
                ':assigned_to' => $assignedTo,
                ':resolution_note' => trim($resolutionNote),
                ':id' => $id,
            ]);
        } else {
            $stmt = $this->db->prepare(
                'UPDATE tickets
                 SET status = :status,
                     priority = :priority,
                     assigned_to = :assigned_to,
                     resolution_note = :resolution_note
                 WHERE id = :id'
            );

            $stmt->execute([
                ':status' => $status,
                ':priority' => $priority,
                ':assigned_to' => $assignedTo,
                ':resolution_note' => trim($resolutionNote),
                ':id' => $id,
            ]);
        }

        return $stmt->rowCount() > 0 || $this->findById($id) !== null;
    }

    /**
     * Update an existing ticket's editable fields.
     */
    public function update(int $id, array $data): bool
    {
        $clientModel = new ClientModel();
        $clientId = $clientModel->findOrCreateByName($data['company_name']);

        $stmt = $this->db->prepare(
            'UPDATE tickets
             SET requester_name = :requester_name,
                 requester_email = :requester_email,
                 client_id = :client_id,
                 category_id = :category_id,
                 priority = :priority,
                 subject = :subject,
                 description = :description
             WHERE id = :id'
        );

        $stmt->execute([
            ':requester_name' => trim($data['requester_name']),
            ':requester_email' => trim($data['requester_email']),
            ':client_id' => $clientId,
            ':category_id' => (int) $data['category_id'],
            ':priority' => trim($data['priority']),
            ':subject' => trim($data['subject']),
            ':description' => trim($data['description']),
            ':id' => $id,
        ]);

        return $this->findById($id) !== null;
    }

    /**
     * Delete a ticket record by ID.
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM tickets WHERE id = :id');
        $stmt->execute([':id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Compute dashboard summary statistics scoped optionally to one client company.
     */
    public function getStatistics(?int $ownerClientId = null): array
    {
        $sql = 'SELECT
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = "Open" THEN 1 ELSE 0 END) AS open_count,
                    SUM(CASE WHEN status = "In Progress" THEN 1 ELSE 0 END) AS in_progress_count,
                    SUM(CASE WHEN status IN ("Resolved", "Closed") THEN 1 ELSE 0 END) AS resolved_count
                FROM tickets';

        $params = [];
        if ($ownerClientId !== null) {
            $sql .= ' WHERE client_id = :client_id';
            $params[':client_id'] = $ownerClientId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return [
            'total' => (int) ($row['total'] ?? 0),
            'open' => (int) ($row['open_count'] ?? 0),
            'in_progress' => (int) ($row['in_progress_count'] ?? 0),
            'resolved' => (int) ($row['resolved_count'] ?? 0),
        ];
    }
}

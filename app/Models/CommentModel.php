<?php

declare(strict_types=1);

/**
 * Ticket comment model for two-way communication between clients and developers.
 */
class CommentModel
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Fetch all comments for a ticket ordered oldest-to-newest like a conversation thread.
     */
    public function forTicket(int $ticketId): array
    {
        $sql = 'SELECT tc.id, tc.ticket_id, tc.user_id, tc.message, tc.created_at,
                       u.name AS author_name, u.role AS author_role, c.name AS author_company
                FROM ticket_comments tc
                INNER JOIN users u ON tc.user_id = u.id
                INNER JOIN clients c ON u.client_id = c.id
                WHERE tc.ticket_id = :ticket_id
                ORDER BY tc.created_at ASC, tc.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':ticket_id' => $ticketId]);

        return $stmt->fetchAll();
    }

    public function create(int $ticketId, int $userId, string $message): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO ticket_comments (ticket_id, user_id, message) VALUES (:ticket_id, :user_id, :message)'
        );
        $stmt->execute([
            ':ticket_id' => $ticketId,
            ':user_id' => $userId,
            ':message' => trim($message),
        ]);

        return (int) $this->db->lastInsertId();
    }
}

<?php

declare(strict_types=1);

/**
 * Activity Log model for recording and reviewing security, CRUD, and admin events.
 */
class ActivityLogModel
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Record an audit event safely (never crashes the main request if logging fails).
     */
    public static function record(?int $userId, string $action, string $details = ''): void
    {
        try {
            $db = Database::getConnection();
            $stmt = $db->prepare(
                'INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES (:user_id, :action, :details, :ip_address)'
            );
            $stmt->execute([
                ':user_id' => $userId,
                ':action' => substr(trim($action), 0, 50),
                ':details' => $details !== '' ? substr(trim($details), 0, 255) : null,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
        } catch (Throwable $e) {
            error_log('ActivityLog error: ' . $e->getMessage());
        }
    }

    /**
     * Fetch recent activity log entries joined with user details.
     */
    public function recent(int $limit = 100): array
    {
        $sql = 'SELECT a.id, a.user_id, a.action, a.details, a.ip_address, a.created_at,
                       u.name AS user_name, u.email AS user_email
                FROM activity_logs a
                LEFT JOIN users u ON a.user_id = u.id
                ORDER BY a.id DESC
                LIMIT :limit';

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}


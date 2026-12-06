<?php

declare(strict_types=1);

/**
 * User model handling registration, lookup, and admin role/status management via PDO.
 */
class UserModel
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT u.id, u.client_id, u.name, u.email, c.name AS company_name, u.password_hash, u.role, u.is_active, u.created_at
                FROM users u
                INNER JOIN clients c ON u.client_id = c.id
                WHERE u.email = :email
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':email' => trim(mb_strtolower($email))]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT u.id, u.client_id, u.name, u.email, c.name AS company_name, u.role, u.is_active, u.created_at
                FROM users u
                INNER JOIN clients c ON u.client_id = c.id
                WHERE u.id = :id
                LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch();

        return $user !== false ? $user : null;
    }

    /**
     * Return all active Technicians and Help Desk Administrators for ticket assignment.
     */
    public function staff(): array
    {
        $stmt = $this->db->query(
            'SELECT id, name, email, role FROM users WHERE role IN ("technician", "admin") AND is_active = 1 ORDER BY role DESC, name ASC'
        );
        return $stmt->fetchAll();
    }

    /**
     * List all registered users with their company name and ticket counts.
     */
    public function allWithTicketCounts(): array
    {
        $sql = 'SELECT u.id, u.name, u.email, c.name AS company_name, u.role, u.is_active, u.created_at,
                       COUNT(t.id) AS ticket_count
                FROM users u
                INNER JOIN clients c ON u.client_id = c.id
                LEFT JOIN tickets t ON t.user_id = u.id
                GROUP BY u.id, u.name, u.email, c.name, u.role, u.is_active, u.created_at
                ORDER BY u.id ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function updateRole(int $id, string $role): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET role = :role WHERE id = :id');
        $stmt->execute([':role' => $role, ':id' => $id]);
        return $stmt->rowCount() > 0 || $this->findById($id) !== null;
    }

    public function setActive(int $id, bool $isActive): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
        $stmt->execute([':is_active' => $isActive ? 1 : 0, ':id' => $id]);
        return $stmt->rowCount() > 0 || $this->findById($id) !== null;
    }

    /**
     * Create a new user account linked to a client company.
     */
    public function create(string $name, string $email, string $companyName, string $plainPassword, string $role = 'user'): int
    {
        $clientModel = new ClientModel();
        $clientId = $clientModel->findOrCreateByName($companyName);
        $safeRole = in_array($role, ['user', 'technician', 'admin'], true) ? $role : 'user';

        $stmt = $this->db->prepare(
            'INSERT INTO users (client_id, name, email, password_hash, role, is_active) VALUES (:client_id, :name, :email, :password_hash, :role, 1)'
        );

        $stmt->execute([
            ':client_id' => $clientId,
            ':name' => trim($name),
            ':email' => trim(mb_strtolower($email)),
            ':password_hash' => password_hash($plainPassword, PASSWORD_DEFAULT),
            ':role' => $safeRole,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}

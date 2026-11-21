<?php

declare(strict_types=1);

/**
 * Issue category model using PDO prepared statements.
 */
class CategoryModel
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Return all categories ordered alphabetically.
     */
    public function all(): array
    {
        $stmt = $this->db->query('SELECT id, name, description, created_at FROM categories ORDER BY name ASC');
        return $stmt->fetchAll();
    }

    /**
     * Return all categories along with how many tickets currently use each one.
     */
    public function allWithTicketCounts(): array
    {
        $sql = 'SELECT c.id, c.name, c.description, c.created_at, COUNT(t.id) AS ticket_count
                FROM categories c
                LEFT JOIN tickets t ON t.category_id = c.id
                GROUP BY c.id, c.name, c.description, c.created_at
                ORDER BY c.name ASC';

        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, description FROM categories WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function findByName(string $name): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name FROM categories WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => trim($name)]);
        $row = $stmt->fetch();

        return $row !== false ? $row : null;
    }

    public function create(string $name, string $description = ''): int
    {
        $stmt = $this->db->prepare('INSERT INTO categories (name, description) VALUES (:name, :description)');
        $stmt->execute([
            ':name' => trim($name),
            ':description' => trim($description) !== '' ? trim($description) : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function countTickets(int $categoryId): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM tickets WHERE category_id = :id');
        $stmt->execute([':id' => $categoryId]);
        return (int) $stmt->fetchColumn();
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() > 0;
    }
}


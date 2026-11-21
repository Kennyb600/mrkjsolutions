<?php

declare(strict_types=1);

/**
 * Client company model using PDO prepared statements.
 */
class ClientModel
{
    /** @var PDO */
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findOrCreateByName(string $name): int
    {
        $cleanName = trim($name);

        $stmt = $this->db->prepare('SELECT id FROM clients WHERE name = :name LIMIT 1');
        $stmt->execute([':name' => $cleanName]);
        $row = $stmt->fetch();

        if ($row !== false) {
            return (int) $row['id'];
        }

        $insert = $this->db->prepare('INSERT INTO clients (name) VALUES (:name)');
        $insert->execute([':name' => $cleanName]);

        return (int) $this->db->lastInsertId();
    }
}


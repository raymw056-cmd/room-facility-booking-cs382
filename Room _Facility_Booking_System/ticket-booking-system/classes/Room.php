<?php

class Room
{
    private $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getAll($activeOnly = false)
    {
        if ($activeOnly) {
            $stmt = $this->pdo->query('SELECT * FROM rooms WHERE is_available = 1 ORDER BY name ASC');
            return $stmt->fetchAll();
        }

        $stmt = $this->pdo->query('SELECT * FROM rooms ORDER BY name ASC');
        return $stmt->fetchAll();
    }
}

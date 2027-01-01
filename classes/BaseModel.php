<?php
/**
 * CampusCare - Abstract BaseModel
 * Menyediakan enkapsulasi koneksi PDO dan method query reusable untuk seluruh model OOP.
 */

declare(strict_types=1);

abstract class BaseModel
{
    protected PDO $db;
    protected string $table = '';

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    /**
     * Eksekusi SELECT multi-baris menggunakan prepared statement.
     */
    protected function fetchAll(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Eksekusi SELECT satu baris menggunakan prepared statement.
     */
    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    /**
     * Eksekusi SELECT nilai tunggal (COUNT, AVG, dll).
     */
    protected function fetchScalar(string $sql, array $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    /**
     * Eksekusi INSERT/UPDATE/DELETE menggunakan prepared statement.
     */
    protected function execute(string $sql, array $params = []): bool
    {
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Cari record berdasarkan primary key ID.
     */
    public function findById(int $id): ?array
    {
        if ($this->table === '') {
            return null;
        }
        return $this->fetchOne(
            "SELECT * FROM `{$this->table}` WHERE id = :id LIMIT 1",
            [':id' => $id]
        );
    }
}

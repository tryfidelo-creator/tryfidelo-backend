<?php

namespace App\Models;

use App\Config\Database;
use PDO;
use PDOStatement;

abstract class Model {
    protected string $table;
    protected PDO $db;
    protected array $fillable = [];

    public function __construct() {
        $this->db = Database::connect();
    }

    public function all(array $columns = ['*']): array {
        $select = implode(', ', $columns);
        $stmt = $this->db->query("SELECT $select FROM {$this->table}");
        return $stmt->fetchAll();
    }

    public function find(int|string $id): ?array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE id = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public function where(string $column, mixed $value, string $operator = '='): array {
        $stmt = $this->db->prepare("SELECT * FROM {$this->table} WHERE $column $operator :value");
        $stmt->execute(['value' => $value]);
        return $stmt->fetchAll();
    }

    public function create(array $data): ?int {
        $data = array_intersect_key($data, array_flip($this->fillable));

        $columns = implode(', ', array_keys($data));
        $placeholders = implode(', ', array_map(fn($k) => ":$k", array_keys($data)));

        $stmt = $this->db->prepare("INSERT INTO {$this->table} ($columns) VALUES ($placeholders)");
        $stmt->execute($data);

        return (int)$this->db->lastInsertId();
    }

    public function update(int|string $id, array $data): bool {
        $data = array_intersect_key($data, array_flip($this->fillable));

        $set = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($data)));
        $data['id'] = $id;

        $stmt = $this->db->prepare("UPDATE {$this->table} SET $set WHERE id = :id");
        return $stmt->execute($data);
    }

    public function delete(int|string $id): bool {
        $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = :id");
        return $stmt->execute(['id' => $id]);
    }

    public function exists(string $column, mixed $value): bool {
        $stmt = $this->db->prepare("SELECT 1 FROM {$this->table} WHERE $column = :value LIMIT 1");
        $stmt->execute(['value' => $value]);
        return $stmt->fetch() !== false;
    }

    public function count(): int {
        $stmt = $this->db->query("SELECT COUNT(*) as count FROM {$this->table}");
        $result = $stmt->fetch();
        return (int)$result['count'];
    }

    protected function query(string $sql, array $params = []): PDOStatement {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
}

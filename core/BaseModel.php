<?php

declare(strict_types=1);

namespace Core;

use InvalidArgumentException;

/**
 * BaseModel PDO reusable dengan prepared statements, whitelist kolom ($fillable),
 * dan dukungan soft delete (deleted_at).
 */
abstract class BaseModel
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected bool $softDelete = false;

    /** @var array<int, string> */
    protected array $fillable = [];

    /**
     * @return array<string, mixed>|null
     */
    public function find(int $id, bool $withTrashed = false): ?array
    {
        $table = $this->safeIdentifier($this->table);
        $pk = $this->safeIdentifier($this->primaryKey);
        $sql = "SELECT * FROM `{$table}` WHERE `{$pk}` = :id";

        if ($this->softDelete && !$withTrashed) {
            $sql .= ' AND `deleted_at` IS NULL';
        }

        $sql .= ' LIMIT 1';
        $row = Database::query($sql, ['id' => $id])->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOneBy(string $column, mixed $value, bool $withTrashed = false): ?array
    {
        $table = $this->safeIdentifier($this->table);
        $col = $this->safeIdentifier($column);
        $sql = "SELECT * FROM `{$table}` WHERE `{$col}` = :val";

        if ($this->softDelete && !$withTrashed) {
            $sql .= ' AND `deleted_at` IS NULL';
        }

        $sql .= ' LIMIT 1';
        $row = Database::query($sql, ['val' => $value])->fetch();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $conditions
     * @return array<int, array<string, mixed>>
     */
    public function findAll(
        array $conditions = [],
        string $orderBy = 'id DESC',
        int $limit = 100,
        int $offset = 0,
        bool $withTrashed = false
    ): array {
        $table = $this->safeIdentifier($this->table);
        $params = [];
        $where = [];

        if ($this->softDelete && !$withTrashed) {
            $where[] = '`deleted_at` IS NULL';
        }

        foreach ($conditions as $col => $val) {
            $safeCol = $this->safeIdentifier((string) $col);
            if ($val === null) {
                $where[] = "`{$safeCol}` IS NULL";
            } else {
                $paramName = 'c_' . $safeCol;
                $where[] = "`{$safeCol}` = :{$paramName}";
                $params[$paramName] = $val;
            }
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $orderSql = $this->safeOrderBy($orderBy);
        $limit = max(1, min(1000, $limit));
        $offset = max(0, $offset);

        $sql = "SELECT * FROM `{$table}`{$whereSql} ORDER BY {$orderSql} LIMIT {$limit} OFFSET {$offset}";
        return Database::query($sql, $params)->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $filtered = $this->filterFillable($data);
        if ($filtered === []) {
            throw new InvalidArgumentException("Tidak ada kolom valid untuk insert ke {$this->table}.");
        }

        $table = $this->safeIdentifier($this->table);
        $columns = array_map(fn (string $col): string => '`' . $this->safeIdentifier($col) . '`', array_keys($filtered));
        $placeholders = array_map(static fn (string $col): string => ':' . $col, array_keys($filtered));

        $sql = sprintf(
            'INSERT INTO `%s` (%s) VALUES (%s)',
            $table,
            implode(', ', $columns),
            implode(', ', $placeholders)
        );

        Database::query($sql, $filtered);
        return Database::lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, array $data): bool
    {
        $filtered = $this->filterFillable($data);
        if ($filtered === []) {
            return false;
        }

        $table = $this->safeIdentifier($this->table);
        $pk = $this->safeIdentifier($this->primaryKey);
        $sets = [];

        foreach ($filtered as $col => $_val) {
            $safeCol = $this->safeIdentifier($col);
            $sets[] = "`{$safeCol}` = :{$safeCol}";
        }

        $filtered['_pk_id'] = $id;
        $sql = "UPDATE `{$table}` SET " . implode(', ', $sets) . " WHERE `{$pk}` = :_pk_id";

        if ($this->softDelete) {
            $sql .= ' AND `deleted_at` IS NULL';
        }

        return Database::query($sql, $filtered)->rowCount() > 0;
    }

    public function softDelete(int $id): bool
    {
        if (!$this->softDelete) {
            return $this->delete($id);
        }

        $table = $this->safeIdentifier($this->table);
        $pk = $this->safeIdentifier($this->primaryKey);
        $sql = "UPDATE `{$table}` SET `deleted_at` = NOW() WHERE `{$pk}` = :id AND `deleted_at` IS NULL";

        return Database::query($sql, ['id' => $id])->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $table = $this->safeIdentifier($this->table);
        $pk = $this->safeIdentifier($this->primaryKey);
        $sql = "DELETE FROM `{$table}` WHERE `{$pk}` = :id";

        return Database::query($sql, ['id' => $id])->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $conditions
     */
    public function count(array $conditions = [], bool $withTrashed = false): int
    {
        $table = $this->safeIdentifier($this->table);
        $params = [];
        $where = [];

        if ($this->softDelete && !$withTrashed) {
            $where[] = '`deleted_at` IS NULL';
        }

        foreach ($conditions as $col => $val) {
            $safeCol = $this->safeIdentifier((string) $col);
            if ($val === null) {
                $where[] = "`{$safeCol}` IS NULL";
            } else {
                $paramName = 'c_' . $safeCol;
                $where[] = "`{$safeCol}` = :{$paramName}";
                $params[$paramName] = $val;
            }
        }

        $whereSql = $where !== [] ? ' WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT COUNT(*) AS total FROM `{$table}`{$whereSql}";
        $row = Database::query($sql, $params)->fetch();

        return isset($row['total']) ? (int) $row['total'] : 0;
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function filterFillable(array $data): array
    {
        if ($this->fillable === []) {
            return [];
        }

        $allowed = array_flip($this->fillable);
        return array_intersect_key($data, $allowed);
    }

    protected function safeIdentifier(string $identifier): string
    {
        if (preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $identifier) !== 1) {
            throw new InvalidArgumentException("Identifier SQL tidak valid: {$identifier}");
        }

        return $identifier;
    }

    protected function safeOrderBy(string $orderBy): string
    {
        $parts = preg_split('/\s+/', trim($orderBy));
        $col = $this->safeIdentifier($parts[0] ?? $this->primaryKey);
        $dir = strtoupper($parts[1] ?? 'DESC');
        if (!in_array($dir, ['ASC', 'DESC'], true)) {
            $dir = 'DESC';
        }

        return "`{$col}` {$dir}";
    }
}

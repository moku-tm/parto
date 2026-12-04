<?php
declare(strict_types=1);

namespace App\Core;

abstract class Model
{
    protected static string $table = '';
    protected static string $primaryKey = 'id';
    protected static array $fillable = [];

    public static function find(int|string $id): ?array
    {
        return static::first([static::$primaryKey => $id]);
    }

    public static function all(?string $orderBy = null): array
    {
        return static::where([], $orderBy);
    }

    public static function where(array $conditions, ?string $orderBy = null, ?int $limit = null, int $offset = 0): array
    {
        [$whereSql, $params] = self::buildWhere($conditions);
        $sql = 'SELECT * FROM ' . self::table() . $whereSql;
        if ($orderBy !== null) {
            $sql .= ' ORDER BY ' . self::orderBy($orderBy);
        }
        if ($limit !== null) {
            $sql .= ' LIMIT ' . max(0, $limit) . ' OFFSET ' . max(0, $offset);
        }
        return Database::query($sql, $params)->fetchAll();
    }

    public static function first(array $conditions, ?string $orderBy = null): ?array
    {
        return static::where($conditions, $orderBy, 1)[0] ?? null;
    }

    public static function count(array $conditions = []): int
    {
        [$whereSql, $params] = self::buildWhere($conditions);
        return (int) Database::query('SELECT COUNT(*) FROM ' . self::table() . $whereSql, $params)->fetchColumn();
    }

    public static function insert(array $data): string
    {
        $data = self::filter($data);
        $cols = array_map([self::class, 'ident'], array_keys($data));
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            self::table(),
            implode(', ', $cols),
            implode(', ', array_fill(0, count($data), '?'))
        );
        Database::query($sql, array_values($data));
        return Database::connection()->lastInsertId();
    }

    public static function update(int|string $id, array $data): int
    {
        $data = self::filter($data);
        if ($data === []) {
            return 0;
        }
        $sets = array_map(fn ($c) => self::ident($c) . ' = ?', array_keys($data));
        $sql = sprintf('UPDATE %s SET %s WHERE %s = ?', self::table(), implode(', ', $sets), self::ident(static::$primaryKey));
        return Database::query($sql, [...array_values($data), $id])->rowCount();
    }

    public static function delete(int|string $id): int
    {
        $sql = sprintf('DELETE FROM %s WHERE %s = ?', self::table(), self::ident(static::$primaryKey));
        return Database::query($sql, [$id])->rowCount();
    }

    private static function filter(array $data): array
    {
        return static::$fillable ? array_intersect_key($data, array_flip(static::$fillable)) : $data;
    }

    private static function buildWhere(array $conditions): array
    {
        if ($conditions === []) {
            return ['', []];
        }
        $parts = [];
        $params = [];
        foreach ($conditions as $col => $value) {
            if ($value === null) {
                $parts[] = self::ident($col) . ' IS NULL';
            } else {
                $parts[] = self::ident($col) . ' = ?';
                $params[] = $value;
            }
        }
        return [' WHERE ' . implode(' AND ', $parts), $params];
    }

    private static function orderBy(string $orderBy): string
    {
        $parts = [];
        foreach (explode(',', $orderBy) as $piece) {
            $bits = preg_split('/\s+/', trim($piece));
            $dir = strtoupper($bits[1] ?? 'ASC');
            $parts[] = self::ident($bits[0]) . ' ' . ($dir === 'DESC' ? 'DESC' : 'ASC');
        }
        return implode(', ', $parts);
    }

    private static function table(): string
    {
        return self::ident(static::$table);
    }

    private static function ident(string $name): string
    {
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
            throw new \InvalidArgumentException("Invalid SQL identifier: {$name}");
        }
        return '`' . $name . '`';
    }
}

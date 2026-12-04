<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class AssistantLog extends Model
{
    protected static string $table = 'assistant_logs';

    public static function record(array $row): void
    {
        Database::query(
            'INSERT INTO assistant_logs (visitor_hash, county_slug, question, intent, answer, verdict, mode, tools, latency_ms) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $row['visitor_hash'],
                $row['county_slug'],
                mb_substr((string) $row['question'], 0, 300),
                $row['intent'],
                $row['answer'],
                $row['verdict'],
                $row['mode'],
                json_encode($row['tools'], JSON_UNESCAPED_UNICODE),
                max(0, (int) $row['latency_ms']),
            ]
        );
    }

    public static function recent(int $limit = 100): array
    {
        return Database::query(
            'SELECT * FROM assistant_logs ORDER BY id DESC LIMIT ' . max(1, min(1000, $limit))
        )->fetchAll();
    }

    public static function between(string $from, string $to): array
    {
        return Database::query(
            'SELECT * FROM assistant_logs WHERE created_at >= ? AND created_at < ? ORDER BY id ASC',
            [$from, $to]
        )->fetchAll();
    }

    public static function stats(): array
    {
        $row = Database::query(
            "SELECT COUNT(*) AS total,
                    SUM(created_at >= CURDATE()) AS today,
                    SUM(mode = 'agent') AS agent,
                    AVG(latency_ms) AS latency,
                    COUNT(DISTINCT visitor_hash) AS people
             FROM assistant_logs"
        )->fetch() ?: [];
        return [
            'total'   => (int) ($row['total'] ?? 0),
            'today'   => (int) ($row['today'] ?? 0),
            'agent'   => (int) ($row['agent'] ?? 0),
            'latency' => (int) round((float) ($row['latency'] ?? 0)),
            'people'  => (int) ($row['people'] ?? 0),
        ];
    }

    public static function intents(): array
    {
        return Database::query(
            'SELECT intent, COUNT(*) AS n FROM assistant_logs GROUP BY intent ORDER BY n DESC'
        )->fetchAll(\PDO::FETCH_KEY_PAIR);
    }
}

<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Model;

final class LoadModel extends Model
{
    protected static string $table = 'load_models';

    public static function upsert(array $row, int $datasetId): int
    {
        $coef = json_encode($row['coefficients'] ?? [], JSON_UNESCAPED_UNICODE);
        $metrics = json_encode((object) ($row['metrics'] ?? []), JSON_UNESCAPED_UNICODE);
        return Database::query(
            'INSERT INTO load_models (scope, intercept, coef_temp, coef_cdd, coef_hdd, r2, n_obs, fit_from, fit_to, coefficients, metrics, base_temp, is_active, dataset_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?)
             ON DUPLICATE KEY UPDATE dataset_id = IF(JSON_EXTRACT(coefficients, \'$\') <=> JSON_EXTRACT(VALUES(coefficients), \'$\') AND JSON_EXTRACT(metrics, \'$\') <=> JSON_EXTRACT(VALUES(metrics), \'$\') AND base_temp <=> VALUES(base_temp) AND n_obs <=> VALUES(n_obs), dataset_id, VALUES(dataset_id)),
             intercept = VALUES(intercept), coef_temp = VALUES(coef_temp), coef_cdd = VALUES(coef_cdd), coef_hdd = VALUES(coef_hdd), r2 = VALUES(r2), n_obs = VALUES(n_obs),
             coefficients = VALUES(coefficients), metrics = VALUES(metrics), base_temp = VALUES(base_temp)',
            [$row['scope'], $row['intercept'], $row['coef_temp'], $row['coef_cdd'], $row['coef_hdd'], $row['r2'], $row['n_obs'], $row['fit_from'], $row['fit_to'], $coef, $metrics, $row['base_temp'] ?? null, $datasetId]
        )->rowCount();
    }

    public static function summary(): array
    {
        $row = Database::query('SELECT COUNT(*) AS n, COUNT(DISTINCT scope) AS scopes, MIN(fit_from) AS first, MAX(fit_to) AS last, SUM(is_active) AS active FROM load_models')->fetch();
        return $row ?: ['n' => 0, 'scopes' => 0, 'first' => null, 'last' => null, 'active' => 0];
    }

    public static function history(int $limit = 50): array
    {
        return Database::query('SELECT * FROM load_models ORDER BY scope, is_active DESC, fit_to DESC, id DESC LIMIT ' . max(1, min(500, $limit)))->fetchAll();
    }

    public static function activeFor(string $scope): ?array
    {
        $row = Database::query('SELECT * FROM load_models WHERE scope = ? AND is_active = 1 ORDER BY id DESC LIMIT 1', [$scope])->fetch();
        return $row ?: null;
    }

    public static function activate(int $id): ?array
    {
        return Database::transaction(function () use ($id) {
            $row = Database::query('SELECT id, scope FROM load_models WHERE id = ? FOR UPDATE', [$id])->fetch();
            if (!$row) {
                return null;
            }
            Database::query('UPDATE load_models SET is_active = 0 WHERE scope = ? AND id <> ?', [$row['scope'], $id]);
            Database::query('UPDATE load_models SET is_active = 1 WHERE id = ?', [$id]);
            return $row;
        });
    }
}

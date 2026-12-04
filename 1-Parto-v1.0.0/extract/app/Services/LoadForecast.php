<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\LoadModel;

final class LoadForecast
{
    public const KNOWN = ['intercept', 'temp', 'cdd', 'hdd', 'friday', 'holiday'];

    public static function active(string $scope): ?array
    {
        try {
            return LoadModel::activeFor($scope);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function predict(array $model, float $tempMean, string $day): ?float
    {
        $c = DatasetImport::coefficients($model);
        if (!isset($c['intercept'])) {
            return null;
        }
        $base = isset($model['base_temp']) && $model['base_temp'] !== null && $model['base_temp'] !== '' ? (float) $model['base_temp'] : null;
        if ((isset($c['cdd']) || isset($c['hdd'])) && $base === null) {
            return null;
        }
        $ts = strtotime($day . ' 12:00:00 Asia/Tehran');
        $friday = $ts !== false && (int) date('w', $ts) === 5 ? 1.0 : 0.0;
        $y = (float) $c['intercept'];
        $y += (float) ($c['temp'] ?? 0) * $tempMean;
        if ($base !== null) {
            $y += (float) ($c['cdd'] ?? 0) * max(0.0, $tempMean - $base);
            $y += (float) ($c['hdd'] ?? 0) * max(0.0, $base - $tempMean);
        }
        $y += (float) ($c['friday'] ?? 0) * $friday;
        $y += (float) ($c['holiday'] ?? 0) * 0.0;
        return $y;
    }

    public static function unknown(array $model): array
    {
        return array_values(array_diff(array_keys(DatasetImport::coefficients($model)), self::KNOWN));
    }
}

<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class Plan extends Model
{
    protected static string $table = 'plans';
    protected static array $fillable = ['title', 'tagline', 'days', 'price', 'features', 'is_active', 'is_featured', 'sort'];

    public static function active(): array
    {
        return self::where(['is_active' => 1], 'sort ASC, price ASC');
    }

    public static function features(array $plan): array
    {
        $lines = preg_split('/\R/u', (string) ($plan['features'] ?? '')) ?: [];
        return array_values(array_filter(array_map('trim', $lines), fn ($l) => $l !== ''));
    }
}

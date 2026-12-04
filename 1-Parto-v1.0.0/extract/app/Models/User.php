<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Model;

final class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = ['email', 'password_hash', 'name', 'role', 'job', 'county_id', 'trial_ends_at', 'sub_ends_at', 'doc_status', 'doc_type', 'doc_path', 'doc_deadline', 'doc_submitted_at', 'doc_note', 'created_at'];

    public static function findByEmail(string $email): ?array
    {
        return self::first(['email' => mb_strtolower(trim($email))]);
    }
}

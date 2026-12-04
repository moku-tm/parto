<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\User;

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            $id = Session::get('user_id');
            try {
                self::$user = $id ? User::find((int) $id) : null;
            } catch (\Throwable) {
                // پایگاه داده هنوز تنظیم نشده یا در دسترس نیست (مثلاً هنگام نصب)
                self::$user = null;
                return null;
            }
            if ($id && self::$user === null) {
                Session::forget('user_id');
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        return self::user() ? (int) self::user()['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function attempt(string $email, string $password): ?array
    {
        $user = User::findByEmail($email);
        $hash = $user['password_hash'] ?? '$2y$12$2LXv7nsqnOT7kWb3Q8ST6uF6yJ2I.DQjJ2Dsq/1CD7iWdboDlVdDu';
        if (!password_verify($password, $hash) || $user === null) {
            return null;
        }
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            User::update($user['id'], ['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
        }
        return $user;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::set('user_id', (int) $user['id']);
        Csrf::rotate();
        self::$user = $user;
        self::$loaded = true;
    }

    public static function logout(): void
    {
        Session::forget('user_id');
        Session::regenerate();
        Csrf::rotate();
        self::$user = null;
    }
}

<?php
declare(strict_types=1);

namespace App\Core;

final class Flash
{
    private const MESSAGES = '_flash_messages';
    private const OLD = '_flash_old';

    private static array $old = [];

    public static function boot(): void
    {
        $old = Session::pull(self::OLD, []);
        self::$old = is_array($old) ? $old : [];
    }

    public static function add(string $type, string $message): void
    {
        $all = Session::get(self::MESSAGES, []);
        $all[] = ['type' => $type, 'message' => $message];
        Session::set(self::MESSAGES, $all);
    }

    public static function success(string $message): void
    {
        self::add('success', $message);
    }

    public static function error(string $message): void
    {
        self::add('error', $message);
    }

    public static function messages(): array
    {
        return Session::pull(self::MESSAGES, []);
    }

    public static function withInput(array $input): void
    {
        unset($input['password'], $input['password_confirmation'], $input['_token']);
        Session::set(self::OLD, $input);
    }

    public static function old(string $key, string $default = ''): string
    {
        $value = self::$old[$key] ?? null;
        return is_scalar($value) ? (string) $value : $default;
    }
}

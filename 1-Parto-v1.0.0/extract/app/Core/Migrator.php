<?php
declare(strict_types=1);

namespace App\Core;

final class Migrator
{
    private const RETRY_AFTER = 300;

    public static function storage(string $file): string
    {
        return BASE_PATH . '/storage/' . $file;
    }

    public static function isInstalled(): bool
    {
        if (is_file(self::storage('install.lock'))) {
            return true;
        }
        try {
            if (self::tableExists('users') && (int) Database::query('SELECT COUNT(*) FROM `users`')->fetchColumn() > 0) {
                self::writeInstallLock();
                return true;
            }
        } catch (\Throwable $e) {
            Logger::warning('Install check failed: ' . $e->getMessage());
        }
        return false;
    }

    public static function writeInstallLock(): void
    {
        @file_put_contents(self::storage('install.lock'), 'installed ' . date('Y-m-d H:i:s') . ' v' . App::version() . "\n");
    }

    public static function tableExists(string $table): bool
    {
        $stmt = Database::query(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$table]
        );
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function files(): array
    {
        $files = [];
        foreach (glob(BASE_PATH . '/app/migrations/[0-9][0-9][0-9]_*.sql') ?: [] as $path) {
            $files[basename($path)] = $path;
        }
        ksort($files, SORT_STRING);

        $modules = [];
        foreach (glob(BASE_PATH . '/modules/*/migrations/[0-9][0-9][0-9]_*.sql') ?: [] as $path) {
            $module = basename(dirname($path, 2));
            if ($module[0] === '_' || $module[0] === '.') {
                continue;
            }
            $modules[$module . '/' . basename($path)] = $path;
        }
        ksort($modules, SORT_STRING);

        return $files + $modules;
    }

    public static function needsRun(): bool
    {
        $state = json_decode((string) @file_get_contents(self::storage('migrations.state')), true);
        if (!is_array($state) || ($state['fingerprint'] ?? '') !== self::fingerprint()) {
            return true;
        }
        if (!empty($state['ok'])) {
            return false;
        }
        return (time() - (int) ($state['at'] ?? 0)) > self::RETRY_AFTER;
    }

    public static function autoMigrate(): void
    {
        if (!self::needsRun()) {
            return;
        }
        $result = self::run();
        if ($result['error']) {
            Logger::error('Auto-migration failed: ' . $result['error']);
        }
    }

    public static function run(): array
    {
        $result = ['applied' => [], 'busy' => false, 'error' => null];

        $lock = @fopen(self::storage('migrate.lock'), 'c');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            $result['busy'] = true;
            return $result;
        }

        try {
            self::ensureTable();
            $done = array_flip(self::appliedNames());

            foreach (self::files() as $name => $path) {
                if (isset($done[$name])) {
                    continue;
                }
                foreach (self::statements((string) file_get_contents($path)) as $sql) {
                    self::guard($sql, $name);
                    self::exec($sql);
                }
                Database::query('INSERT IGNORE INTO `schema_migrations` (`migration`, `applied_at`) VALUES (?, NOW())', [$name]);
                $result['applied'][] = $name;
                Logger::info("Migration applied: {$name}");
            }
            self::writeState(true);
        } catch (\Throwable $e) {
            $result['error'] = $e->getMessage();
            self::writeState(false);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
        return $result;
    }

    public static function status(): array
    {
        self::ensureTable();
        $applied = [];
        foreach (Database::query('SELECT `migration`, `applied_at` FROM `schema_migrations`')->fetchAll() as $row) {
            $applied[$row['migration']] = $row['applied_at'];
        }
        $list = [];
        foreach (array_keys(self::files()) as $name) {
            $list[] = ['name' => $name, 'applied_at' => $applied[$name] ?? null];
        }
        return $list;
    }

    private static function ensureTable(): void
    {
        Database::connection()->exec(
            'CREATE TABLE IF NOT EXISTS `schema_migrations` (
                `migration` VARCHAR(190) NOT NULL PRIMARY KEY,
                `applied_at` DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    private static function appliedNames(): array
    {
        return Database::query('SELECT `migration` FROM `schema_migrations`')->fetchAll(\PDO::FETCH_COLUMN);
    }

    private static function fingerprint(): string
    {
        return md5(App::version() . '|' . implode(',', array_keys(self::files())));
    }

    private static function writeState(bool $ok): void
    {
        @file_put_contents(
            self::storage('migrations.state'),
            json_encode(['fingerprint' => self::fingerprint(), 'ok' => $ok, 'at' => time()])
        );
    }

    public static function statements(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? '';
        $sql = preg_replace('/\s--\s[^\n]*$/m', '', $sql) ?? '';
        $parts = preg_split('/;\s*$/m', $sql) ?: [];
        return array_values(array_filter(array_map('trim', $parts), fn ($s) => $s !== ''));
    }

    public static function guard(string $sql, string $name): void
    {
        $original = $sql;
        if (preg_match('/^\s*ALTER\s+TABLE\b/i', $sql)) {
            if (preg_match('/\bADD\s+PRIMARY\s+KEY\b/i', $sql)) {
                $sql = (string) preg_replace('/\bDROP\s+PRIMARY\s+KEY\b/i', '', $sql);
            }
            $sql = (string) preg_replace('/\bMODIFY\s+(?:COLUMN\s+)?`?\w+`?\s+[A-Z]+(?:\(\d+(?:,\s*\d+)?\))?(?:\s+UNSIGNED)?\s+NULL\b(?=\s*(?:,|$))/i', '', $sql);
        }
        $bad =preg_match('/\b(DROP|TRUNCATE|RENAME)\b/i', $sql)
            || preg_match('/\bDELETE\s+FROM\b/i', $sql)
            || preg_match('/^\s*REPLACE\b/i', $sql)
            || (preg_match('/^\s*ALTER\s+TABLE\b/i', $sql) && preg_match('/\b(MODIFY|CHANGE|ALTER\s+COLUMN)\b/i', $sql));
        if ($bad) {
            throw new \RuntimeException("Destructive SQL refused in {$name}: " . mb_substr($original, 0, 120));
        }
    }

    private static function exec(string $sql): void
    {
        try {
            Database::connection()->exec($sql);
        } catch (\PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if (in_array($code, [1060, 1061], true)) {
                return;
            }
            throw $e;
        }
    }
}

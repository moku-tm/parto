<?php

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Logger;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\User;

if (!function_exists('localConfig')) {
function localConfig(Request $request, array $old, string $dbPass): array
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $host = preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return [
        'app' => [
            'env'   => 'production',
            'debug' => false,
            'url'   => ($https ? 'https://' : 'http://') . $host . Request::basePath(),
            'key'   => bin2hex(random_bytes(32)),
        ],
        'db' => [
            'host' => $old['db_host'],
            'port' => (int) $old['db_port'],
            'name' => $old['db_name'],
            'user' => $old['db_user'],
            'pass' => $dbPass,
        ],
    ];
}
}

return static function (Request $request): Response {
    @set_time_limit(300);
    $needsDb = !Config::hasLocal();
    $dbNote = '';
    $render = static function (array $data, int $status = 200) use (&$needsDb, &$dbNote): Response {
        if ($dbNote !== '' && ($data['state'] ?? '') === 'form') {
            $data['errors'] = array_merge([$dbNote], $data['errors'] ?? []);
        }
        return Response::html(View::render('auth/install', $data + ['title' => 'نصب پرتو', 'needsDb' => $needsDb], 'auth'), $status);
    };

    if (is_file(Migrator::storage('install.lock'))) {
        return $render(['state' => 'locked'], 403);
    }

    if (!$needsDb) {
        try {
            Database::connection();
            if (Migrator::tableExists('users') && (int) Database::query('SELECT COUNT(*) FROM `users`')->fetchColumn() > 0) {
                Migrator::writeInstallLock();
                return $render(['state' => 'locked'], 403);
            }
        } catch (\Throwable $e) {
            // config.local.php هست ولی اطلاعات پایگاه داده‌اش درست نیست: فرم پایگاه داده دوباره نشان داده می‌شود
            Logger::warning('Installer: saved DB config failed, asking again: ' . $e->getMessage());
            $needsDb = true;
            $dbNote = 'اتصال با اطلاعات فعلی config/config.local.php برقرار نشد. اطلاعات پایگاه داده را دوباره وارد کنید.';
        }
    }

    $old = [
        'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => '', 'db_user' => '',
        'name' => '', 'email' => '',
    ];
    if (!$request->isPost()) {
        return $render(['state' => 'form', 'errors' => [], 'old' => $old]);
    }

    $in = static fn (string $k): string => trim((string) $request->input($k, ''));
    foreach (array_keys($old) as $k) {
        $old[$k] = $in($k) !== '' ? $in($k) : $old[$k];
    }
    $old['email'] = mb_strtolower($old['email']);
    $dbPass = (string) $request->input('db_pass', '');
    $password = (string) $request->input('password', '');
    $confirm = (string) $request->input('password_confirmation', '');
    $form = static fn (array $errors, int $status) => $render(['state' => 'form', 'errors' => $errors, 'old' => $old], $status);

    $tok = $request->input('_token');
    if (!Csrf::verify(is_string($tok) ? $tok : null)) {
        return $form(['نشست منقضی شد؛ دوباره تلاش کنید.'], 419);
    }

    $errors = [];
    if ($needsDb) {
        if ($old['db_name'] === '' || $old['db_user'] === '') {
            $errors[] = 'نام پایگاه داده و نام کاربری آن را وارد کنید.';
        }
        if (!ctype_digit($old['db_port'])) {
            $errors[] = 'پورت پایگاه داده باید عدد باشد.';
        }
    }
    if (mb_strlen($old['name']) < 2) {
        $errors[] = 'نام مدیر را وارد کنید.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'ایمیل مدیر معتبر نیست.';
    }
    if (mb_strlen($password) < 10) {
        $errors[] = 'رمز مدیر باید دست‌کم ۱۰ کاراکتر باشد.';
    } elseif ($password !== $confirm) {
        $errors[] = 'تکرار رمز یکسان نیست.';
    }
    if ($errors) {
        return $form($errors, 422);
    }

    if ($needsDb) {
        try {
            $pdo = Database::connect($old['db_host'], (int) $old['db_port'], $old['db_name'], $old['db_user'], $dbPass);
        } catch (\Throwable $e) {
            Logger::warning('Installer DB test failed: ' . $e->getMessage());
            return $form(['اتصال به پایگاه داده برقرار نشد. نام پایگاه داده، کاربر و رمز را بررسی کنید و مطمئن شوید کاربر به پایگاه داده اضافه شده است.'], 422);
        }
        Database::setConnection($pdo);
        if (Migrator::tableExists('users') && (int) $pdo->query('SELECT COUNT(*) FROM `users`')->fetchColumn() > 0) {
            Config::writeLocal(BASE_PATH, localConfig($request, $old, $dbPass));
            Migrator::writeInstallLock();
            return $render(['state' => 'locked'], 403);
        }
        if (!Config::writeLocal(BASE_PATH, localConfig($request, $old, $dbPass))) {
            return $form(['پوشهٔ config قابل نوشتن نیست. در File Manager دسترسی آن را ۷۵۵ کنید و دوباره تلاش کنید.'], 500);
        }
    }

    $result = Migrator::run();
    if ($result['error'] || $result['busy']) {
        Logger::error('Installer migration failed: ' . ($result['error'] ?? 'busy'));
        return $form([$result['busy']
            ? 'پوشهٔ storage قابل نوشتن نیست یا نصب دیگری در حال اجراست. دسترسی پوشهٔ storage را ۷۵۵ کنید و دوباره «نصب» را بزنید.'
            : 'ساخت جدول‌ها ناموفق بود: ' . mb_substr((string) $result['error'], 0, 300) . ' — دوباره «نصب» را بزنید؛ جدول‌های ساخته‌شده تکرار نمی‌شوند.'], 500);
    }

    try {
        User::insert([
        'email'         => $old['email'],
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'name'          => $old['name'],
        'role'          => 'admin',
        ]);
    } catch (\Throwable $e) {
        Logger::error('Installer admin insert failed: ' . $e->getMessage());
        return $form(['ساخت حساب مدیر ناموفق بود: ' . mb_substr($e->getMessage(), 0, 300)], 500);
    }
    Migrator::writeInstallLock();
    $removed = @unlink(__FILE__);

    return $render(['state' => 'done', 'email' => $old['email'], 'removed' => $removed]);
};

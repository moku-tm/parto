<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    private static string $basePath = '';
    private static array $shared = [];

    public static function setBasePath(string $basePath): void
    {
        self::$basePath = rtrim($basePath, '/');
    }

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $data = array_merge(self::$shared, $data);
        $content = self::renderFile(self::resolve($template), $data);

        if ($layout === null) {
            return $content;
        }
        return self::renderFile(
            self::$basePath . '/app/Views/layouts/' . self::clean($layout) . '.php',
            array_merge($data, ['content' => $content])
        );
    }

    public static function renderPartial(string $template, array $data, string $layout): string
    {
        $data = array_merge(self::$shared, $data);
        $content = self::renderFile(self::resolve($template), $data);
        if ($layout === 'admin') {
            $content = self::adminFrame($content, $data);
        }
        $title = (string) ($data['title'] ?? '');
        $fullTitle = $title !== '' ? $title . ' · پرتو' : 'پرتو';
        $nav = (string) ($layout === 'admin' ? ($data['active'] ?? '') : ($data['tab'] ?? ''));
        return '<div id="parto-partial" data-layout="' . e($layout) . '" data-title="' . e($fullTitle)
            . '" data-nav="' . e($nav) . '" data-sky="' . e((string) ($data['sky'] ?? '')) . '" data-user="' . e((string) (\App\Core\Auth::user()['id'] ?? 0)) . '">'
            . self::partial('toasts')
            . '<div data-partial-content>' . $content . '</div></div>';
    }

    /** قاب صفحه‌های پنل؛ هم در بارگذاری کامل و هم در ناوبری بدون بارگذاری یکسان است */
    public static function adminFrame(string $content, array $data): string
    {
        $full = !empty($data['fullBleed']);
        $bar = !empty($data['readOnly']) && !$full
            ? '<div class="viewer-bar" role="note">' . hi('info', 'sm') . '<span>حالت مشاهده؛ ویرایش داده‌ها و ارسال هشدار فقط با مدیر سامانه است.</span></div>'
            : '';
        return '<div class="page a-page' . ($full ? ' full' : '') . '" data-mod="' . e((string) ($data['active'] ?? '')) . '">' . $bar . $content . '</div>';
    }

    public static function partial(string $name, array $data = []): string
    {
        return self::renderFile(
            self::$basePath . '/app/Views/partials/' . self::clean($name) . '.php',
            array_merge(self::$shared, $data)
        );
    }

    public static function component(string $name, array $props = []): string
    {
        return self::renderFile(
            self::$basePath . '/app/Views/components/' . self::clean($name) . '.php',
            ['props' => $props] + $props
        );
    }

    private const RETIRED_ASSETS = ['css/components/assistant.css', 'js/components/dash.js'];

    public static function componentAssets(string $type): array
    {
        $extension = $type === 'js' ? 'js' : 'css';
        $files = glob(self::$basePath . '/assets/' . $extension . '/components/*.' . $extension) ?: [];
        sort($files, SORT_STRING);
        $paths = array_map(fn (string $file) => $extension . '/components/' . basename($file), $files);
        return array_values(array_diff($paths, self::RETIRED_ASSETS));
    }

    private static function resolve(string $template): string
    {
        if (str_starts_with($template, 'module:')) {
            [$module, $view] = explode('/', substr($template, 7), 2) + [1 => 'index'];
            return self::$basePath . '/modules/' . self::clean($module) . '/views/' . self::clean($view) . '.php';
        }
        return self::$basePath . '/app/Views/' . self::clean($template) . '.php';
    }

    private static function clean(string $name): string
    {
        $name = str_replace(['\\', '..'], ['/', ''], $name);
        return trim($name, '/');
    }

    private static function renderFile(string $__file, array $__data): string
    {
        if (!is_file($__file)) {
            throw new \RuntimeException('View not found: ' . $__file);
        }
        $render = static function (string $__file, array $__data): void {
            extract($__data, EXTR_SKIP);
            require $__file;
        };

        ob_start();
        try {
            $render($__file, $__data);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}

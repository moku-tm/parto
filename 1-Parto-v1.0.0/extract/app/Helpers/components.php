<?php

use App\Core\View;

if (!function_exists('ui')) {
    function ui(string $name, array $props = []): string
    {
        return View::component($name, $props);
    }
}

if (!function_exists('ui_attrs')) {
    function ui_attrs(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if ($value === null || $value === false) {
                continue;
            }
            $html .= ' ' . e((string) $name) . ($value === true ? '' : '="' . e((string) $value) . '"');
        }
        return $html;
    }
}

if (!function_exists('ui_class')) {
    function ui_class(string ...$classes): string
    {
        return trim(implode(' ', array_filter(array_map('trim', $classes))));
    }
}

if (!function_exists('component_styles')) {
    function component_styles(): string
    {
        return implode("\n", array_map(
            fn (string $path) => '<link rel="stylesheet" href="' . e(asset($path)) . '">',
            View::componentAssets('css')
        ));
    }
}

if (!function_exists('component_scripts')) {
    function component_scripts(): string
    {
        return implode("\n", array_map(
            fn (string $path) => '<script src="' . e(asset($path)) . '" defer></script>',
            View::componentAssets('js')
        ));
    }
}

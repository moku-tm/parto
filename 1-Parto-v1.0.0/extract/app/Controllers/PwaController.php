<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Controller;
use App\Core\Logger;
use App\Core\Response;
use App\Models\County;

final class PwaController extends Controller
{
    public function serviceWorker(): Response
    {
        $js = (string) file_get_contents(BASE_PATH . '/assets/js/sw.js');
        $stamp = '';
        foreach (['css', 'js', 'icons', 'css/components', 'js/components'] as $dir) {
            foreach (glob(BASE_PATH . '/assets/' . $dir . '/*') ?: [] as $f) {
                $stamp .= basename($f) . filemtime($f) . filesize($f);
            }
        }
        $rev = preg_replace('/[^0-9A-Za-z._-]/', '', App::version()) . '-' . substr(sha1($stamp), 0, 8);
        $components = array_map(
            fn (string $path) => \App\Core\Request::basePath() . '/assets/' . $path,
            array_merge(\App\Core\View::componentAssets('css'), \App\Core\View::componentAssets('js'))
        );
        $js = str_replace(
            ['__VERSION__', '__BASE__', '"__COMPONENTS__"'],
            [$rev, \App\Core\Request::basePath(), json_encode($components, JSON_UNESCAPED_SLASHES)],
            $js
        );
        return new Response($js, 200, [
            'Content-Type'           => 'application/javascript; charset=utf-8',
            'Cache-Control'          => 'no-cache',
            'Service-Worker-Allowed' => (\App\Core\Request::basePath() ?: '') . '/',
        ]);
    }

    public function favicon(): Response
    {
        return new Response((string) file_get_contents(BASE_PATH . '/assets/icons/favicon.svg'), 200, [
            'Content-Type'  => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }

    public function robots(): Response
    {
        $body = implode("\n", [
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /panel',
            'Disallow: /payment',
            'Disallow: /api/',
            'Disallow: /assistant',
            'Disallow: /install',
            'Disallow: /login',
            'Disallow: /register',
            'Disallow: /offline',
            '',
            'Sitemap: ' . absolute_url('sitemap.xml'),
            '',
        ]);
        return new Response($body, 200, [
            'Content-Type'  => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    public function sitemap(): Response
    {
        // [مسیر، تناوب تغییر، اولویت]؛ دستیار برای مهمان صفحهٔ ورود است و نمایه نمی‌شود
        $pages = [
            ['/', 'hourly', '1.0'],
            ['/alerts', 'hourly', '0.8'],
            ['/live', 'hourly', '0.6'],
            ['/support', 'daily', '0.6'],
            ['/bill', 'monthly', '0.5'],
            ['/survey', 'monthly', '0.4'],
        ];
        try {
            foreach (County::allCached() as $c) {
                $pages[] = ['/county/' . rawurlencode((string) $c['slug']), 'hourly', '0.8'];
            }
        } catch (\Throwable $e) {
            Logger::warning('Sitemap counties: ' . $e->getMessage());
        }
        $today = gmdate('Y-m-d');
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($pages as [$path, $freq, $prio]) {
            $xml .= '  <url><loc>' . htmlspecialchars(absolute_url($path), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>'
                . '<lastmod>' . $today . '</lastmod><changefreq>' . $freq . '</changefreq><priority>' . $prio . '</priority></url>' . "\n";
        }
        $xml .= '</urlset>' . "\n";
        return new Response($xml, 200, [
            'Content-Type'  => 'application/xml; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}

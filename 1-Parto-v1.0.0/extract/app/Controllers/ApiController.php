<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Services\AssistantQuota;
use App\Core\App;
use App\Core\Controller;
use App\Core\RateLimiter;
use App\Core\Response;
use App\Models\Alert;
use App\Models\AssistantLog;
use App\Models\County;
use App\Models\SupportClick;
use App\Services\Assistant;
use App\Services\Locator;
use App\Services\Forecast;
use App\Services\Impact;
use App\Services\LiveStats;
use App\Services\Snapshot;
use App\Services\Subregions;

final class ApiController extends Controller
{
    public function ping(): Response
    {
        return $this->json(['ok' => true, 'app' => 'parto', 'version' => App::version(), 'time' => date(DATE_ATOM)]);
    }

    public function status(): Response
    {
        try {
            $alerts = Alert::active();
        } catch (\Throwable) {
            $alerts = [];
        }
        $rows = array_map(function ($c) use ($alerts) {
            $a = Alert::pickFor($alerts, (int) $c['id']);
            return [
                'slug'        => $c['slug'],
                'name'        => $c['name'],
                'electricity' => ['level' => $c['elec_level'], 'load_mw' => $c['load'], 'capacity_mw' => $c['capacity']],
                'gas'         => ['level' => $c['gas_level'], 'pressure_index' => $c['gas']],
                'air'         => ['level' => $c['air_level'], 'us_aqi' => $c['aqi'], 'live' => !$c['aqi_demo']],
                'temperature' => ['c' => $c['temp'], 'live' => !$c['temp_demo']],
                'estimate'    => $c['estimate'],
                'alert'       => $a === null ? null : [
                    'id'        => (int) $a['id'],
                    'level'     => $a['level'],
                    'title'     => $a['title'],
                    'body'      => (string) ($a['body'] ?? ''),
                    'national'  => $a['county_id'] === null,
                    'starts_at' => date(DATE_ATOM, (int) strtotime((string) $a['starts_at'])),
                    'ends_at'   => $a['ends_at'] ? date(DATE_ATOM, (int) strtotime((string) $a['ends_at'])) : null,
                ],
            ];
        }, (new Snapshot())->counties());

        return $this->json(['ok' => true, 'counties' => $rows])->revalidate($this->request, 60);
    }

    public function live(): Response
    {
        return $this->json(LiveStats::cached())->withHeader('Cache-Control', 'no-cache');
    }

    public function forecast(string $slug): Response
    {
        $data = Forecast::forSlug($slug);
        if ($data === null) {
            return $this->json(['ok' => false, 'error' => 'استان پیدا نشد'], 404);
        }
        return $this->json($data)->withHeader('Cache-Control', 'public, max-age=300');
    }

    public function subregions(string $slug): Response
    {
        $key = 'subregions:' . $this->request->ip();
        if (RateLimiter::tooMany($key, 60, 60)) {
            return $this->json(['ok' => false, 'error' => 'کمی بعد دوباره امتحان کن'], 429);
        }
        RateLimiter::hit($key, 60);
        $data = Subregions::forSlug($slug);
        if ($data === null) {
            return $this->json(['ok' => false, 'error' => 'استان پیدا نشد'], 404);
        }
        return $this->json($data)->withHeader('Cache-Control', 'public, max-age=300');
    }

    public function locate(): Response
    {
        $key = 'locate:' . $this->request->ip();
        if (RateLimiter::tooMany($key, 12, 600)) {
            return $this->json(['ok' => false, 'error' => 'کمی بعد دوباره امتحان کن'], 429);
        }
        RateLimiter::hit($key, 600);
        $mode = (string) $this->request->input('mode', 'ip');
        $loc = null;
        if ($mode === 'gps') {
            $lat = $this->request->input('lat');
            $lng = $this->request->input('lng');
            if (is_numeric($lat) && is_numeric($lng)) {
                $loc = Locator::fromCoords((float) $lat, (float) $lng, 'gps');
            }
            $loc ??= Locator::fromIp($this->request->ip());
        } elseif ($mode === 'pick') {
            $loc = Locator::byPick(trim((string) $this->request->input('slug', '')));
        } else {
            $loc = Locator::fromIp($this->request->ip());
        }
        if ($loc === null) {
            $fallback = Locator::capital();
            if ($fallback === null) {
                return $this->json(['ok' => false, 'error' => 'موقعیت پیدا نشد'], 404);
            }
            Locator::remember($fallback);
            return $this->json(['ok' => true, 'location' => self::publicLoc($fallback)])->withHeader('Cache-Control', 'no-store');
        }
        Locator::remember($loc);
        return $this->json(['ok' => true, 'location' => self::publicLoc($loc)])->withHeader('Cache-Control', 'no-store');
    }

    private static function publicLoc(array $loc): array
    {
        return ['slug' => $loc['slug'], 'province' => $loc['province'], 'city' => $loc['city'], 'source' => $loc['source']];
    }

    public function impact(): Response
    {
        return $this->json(Impact::forVisitor(visitor_hash()))->withHeader('Cache-Control', 'no-store');
    }

    public function assistant(): Response
    {
        if (!Auth::check()) {
            return $this->json(['ok' => false, 'error' => 'برای پرسش از دستیار، ابتدا وارد حساب خود شوید.'], 401);
        }
        $question = Assistant::clean((string) $this->request->input('question', ''));
        if (mb_strlen($question) < 2) {
            return $this->json(['ok' => false, 'error' => 'پرسش خود را کامل‌تر بنویسید.'], 422);
        }
        $hash = visitor_hash();
        $key = 'assistant:' . $this->request->ip() . ':' . $hash;
        if (RateLimiter::tooMany($key, 15, 600)) {
            return $this->json(['ok' => false, 'error' => 'چند پرسش پشت سر هم فرستادید. چند دقیقه بعد دوباره بپرسید.'], 429);
        }
        RateLimiter::hit($key, 600);
        $uid = (int) Auth::id();
        $limit = AssistantQuota::limit();
        try {
            $took = AssistantQuota::take($uid);
        } catch (\Throwable $e) {
            \App\Core\Logger::warning('assistant quota: ' . $e->getMessage());
            $took = true;
        }
        if (!$took) {
            return $this->json(['ok' => false, 'error' => 'سقف ' . fa_number($limit) . ' پیام امروز شما پر شده است. فردا دوباره می‌توانید بپرسید.', 'quota' => ['left' => 0, 'limit' => $limit]], 429);
        }
        $home = Locator::current();
        $slug = trim((string) $this->request->input('slug', ''));
        if ($slug === '' || !preg_match('/^[\p{L}\p{N}-]{2,60}$/u', $slug)) {
            $slug = $home['slug'] ?? (Locator::capital()['slug'] ?? 'تهران');
        }
        $history = json_decode((string) $this->request->input('history', '[]'), true);
        $history = is_array($history) ? $history : [];
        $started = microtime(true);
        try {
            $result = (new Assistant())->answer($question, $slug, $home, $history);
        } catch (\Throwable $e) {
            \App\Core\Logger::warning('assistant failed: ' . $e->getMessage());
            try { AssistantQuota::giveBack($uid); } catch (\Throwable) {}
            return $this->json(['ok' => false, 'error' => 'الان پاسخ آماده نشد. چند لحظه بعد دوباره بپرسید.'], 503);
        }
        $ms = (int) round((microtime(true) - $started) * 1000);
        try {
            AssistantLog::record([
                'visitor_hash' => $hash,
                'county_slug'  => $result['county']['slug'] ?? $slug,
                'question'     => Assistant::maskIds($question),
                'intent'       => $result['intent'],
                'answer'       => $result['answer'],
                'verdict'      => $result['verdict'],
                'mode'         => $result['mode'],
                'tools'        => $result['tools'],
                'latency_ms'   => $ms,
            ]);
        } catch (\Throwable $e) {
            \App\Core\Logger::warning('assistant log failed: ' . $e->getMessage());
        }
        $result['tools'] = array_values(array_filter(array_map('strval', (array) ($result['tools'] ?? [])), fn ($t) => preg_match('/^[a-z_]{2,20}$/', $t) === 1));
        $result['quota'] = ['left' => AssistantQuota::remaining($uid), 'limit' => $limit];
        return $this->json($result + ['ms' => $ms])->withHeader('Cache-Control', 'no-store');
    }

    public function support(): Response
    {
        $slug = (string) $this->request->input('county', '');
        $county = $slug !== '' ? County::findBySlug($slug) : null;
        if ($county === null) {
            return $this->json(['ok' => false, 'error' => 'استان پیدا نشد'], 422);
        }
        $alertId = trim((string) $this->request->input('alert', ''));
        $alert = ctype_digit($alertId) ? Alert::findActive((int) $alertId) : null;
        if ($alert === null || ($alert['county_id'] !== null && (int) $alert['county_id'] !== (int) $county['id'])) {
            return $this->json(['ok' => true, 'inactive' => true, 'counted' => false, 'today' => SupportClick::todayFor($slug)]);
        }
        $key = 'support:' . $this->request->ip();
        if (RateLimiter::tooMany($key, 20, 600)) {
            return $this->json(['ok' => false, 'error' => 'کمی بعد دوباره امتحان کن'], 429);
        }
        RateLimiter::hit($key, 600);

        $hash = visitor_hash();
        $counted = SupportClick::recordAlert((int) $alert['id'], (int) $county['id'], $hash);
        if ($counted) {
            SupportClick::record($slug, $hash);
        }
        return $this->json([
            'ok'      => true,
            'alert'   => (int) $alert['id'],
            'counted' => $counted,
            'already' => !$counted,
            'clicks'  => SupportClick::forAlert((int) $alert['id']),
            'today'   => SupportClick::todayFor($slug),
            'total'   => SupportClick::totalAll(),
        ]);
    }
}

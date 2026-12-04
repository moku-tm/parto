<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\RateLimiter;
use App\Core\HttpException;
use App\Core\Response;
use App\Models\Alert;
use App\Models\County;
use App\Models\PageView;
use App\Models\Setting;
use App\Models\Subregion;
use App\Models\SupportClick;
use App\Models\SurveyResponse;
use App\Services\Dashboard;
use App\Services\LiveStats;
use App\Services\Locator;
use App\Services\Forecast;
use App\Services\MapData;
use App\Services\SurveyForm;
use App\Services\Snapshot;
use App\Services\Subregions;
use App\Services\Subscription;

final class PublicController extends Controller
{
    protected ?string $layout = 'public';

    public function home(): Response
    {
        if (Subscription::isStaff(Auth::user())) {
            return $this->redirect('/panel');
        }
        $this->track();
        $snap = new Snapshot();
        $counties = $snap->counties();
        $slug = (string) $this->request->query('c', '');
        if ($slug === '' && Auth::user() && Auth::user()['county_id']) {
            $slug = (string) (County::find((int) Auth::user()['county_id'])['slug'] ?? '');
        }
        if ($slug === '') {
            $slug = $this->rememberedCounty();
        }
        $selected = $this->pick($counties, $slug ?: 'تهران');
        $alerts = $this->safeAlerts();
        $board = $this->board($snap, $counties, $alerts);
        $forecast = $selected ? $this->forecast($snap, $selected['slug']) : null;

        return $this->view('public/home', [
            'title'    => 'خانه',
            'tab'      => 'home',
            'counties' => $counties,
            'selected' => $selected,
            'board'    => $board,
            'forecast' => $forecast,
            'now'      => $selected ? Dashboard::verdict($board[$selected['slug']], $forecast) : null,
            'charts'   => $selected ? $this->safeArr(fn () => Dashboard::charts($snap, $selected['slug'], $forecast)) : [],
            'loc'      => $this->safeLoc(),
            'sky'      => $selected['elec_level'] ?? 'green',
            'mapKey'   => $this->mapKey(),
            'features' => $selected ? MapData::features($counties, $selected['slug']) : null,
            'alerts'   => $alerts,
        ]);
    }

    public function county(string $slug): Response
    {
        $this->track();
        $snap = new Snapshot();
        $counties = $snap->counties();
        $selected = $this->pick($counties, $slug, false);
        if ($selected === null) {
            throw new HttpException(404, 'این استان پیدا نشد.');
        }
        $alerts = $this->safeAlerts();
        $board = $this->board($snap, [$selected], $alerts);
        $forecast = $this->forecast($snap, $selected['slug']);
        $local = array_values(array_filter($alerts, fn ($a) => $a['county_id'] === null || (int) $a['county_id'] === (int) $selected['id']));
        $towns = $this->towns($selected);
        $tabs = Dashboard::countyTabs($selected, $towns, $local);
        $tab = (string) $this->request->query('tab', '');
        if (!isset($tabs[$tab])) {
            $tab = (string) array_key_first($tabs);
        }
        $grid = $snap->sources()['grid'];
        return $this->view('public/county', [
            'title'    => $selected['name'],
            'tab'      => 'home',
            'c'        => $selected,
            'b'        => $board[$selected['slug']],
            'sky'      => $selected['elec_level'],
            'mapKey'   => $this->mapKey(),
            'features' => MapData::features($counties, $selected['slug']),
            'forecast' => $forecast,
            'now'      => Dashboard::verdict($board[$selected['slug']], $forecast),
            'charts'   => $this->safeArr(fn () => Dashboard::charts($snap, $selected['slug'], $forecast)),
            'gasChart' => $this->safeArr(fn () => Dashboard::gasNext($snap, $selected['slug']) ?? []),
            'towns'    => $towns,
            'alerts'   => $local,
            'tabs'     => $tabs,
            'pane'     => $tab,
            'grid'     => $grid,
        ]);
    }

    private function towns(array $county): ?array
    {
        try {
            if (Subregion::forProvince((int) $county['id']) === []) {
                return null;
            }
            $data = Subregions::forSlug($county['slug']);
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($data) || !empty($data['empty']) || empty($data['items'])) {
            return null;
        }
        $items = $data['items'];
        usort($items, fn ($x, $y) => $y['population'] <=> $x['population']);
        $data['items'] = $items;
        $data['summary'] = Dashboard::townSummary($items);
        return $data;
    }

    private function safeLoc(): ?array
    {
        try {
            return Locator::current();
        } catch (\Throwable) {
            return null;
        }
    }

    public function alerts(): Response
    {
        $this->track();
        return $this->view('public/alerts', ['title' => 'هشدارها', 'tab' => 'alerts', 'alerts' => $this->safeAlerts(), 'sky' => $this->rememberedSky()]);
    }

    public function support(): Response
    {
        $this->track();
        $snap = new Snapshot();
        $counties = $snap->counties();
        $selected = $this->pick($counties, (string) $this->request->query('c', '') ?: $this->rememberedCounty());
        $board = $selected ? $this->board($snap, [$selected], $this->safeAlerts()) : [];
        return $this->view('public/support', [
            'title' => 'من همراهم', 'tab' => 'support', 'c' => $selected,
            'b' => $selected ? $board[$selected['slug']] : null, 'counties' => $counties,
            'provinceToday' => $this->safeInt(fn () => SupportClick::totalToday()),
            'sky' => $selected['elec_level'] ?? 'green',
        ]);
    }

    public function survey(): Response
    {
        $this->track();
        return $this->view('public/survey', [
            'title'     => 'نظرسنجی',
            'tab'       => 'survey',
            'sky'       => $this->rememberedSky(),
            'questions' => SurveyForm::questions(),
            'county'    => $this->rememberedCounty(),
            'answered'  => (bool) $this->safeInt(fn () => SurveyResponse::answeredBy(visitor_hash())),
            'total'     => $this->safeInt(fn () => SurveyResponse::total()),
        ]);
    }

    public function submitSurvey(): Response
    {
        $key = 'survey:' . $this->request->ip();
        if (RateLimiter::tooMany($key, 10, 3600)) {
            Flash::error('کمی بعد دوباره امتحان کن');
            return $this->redirect('/survey');
        }
        RateLimiter::hit($key, 3600);
        $answers = SurveyForm::validate($this->request->all(), array_column(County::allCached(), 'slug'));
        if ($answers === null) {
            Flash::error('لطفاً به همهٔ پرسش‌ها جواب بده');
            return $this->redirect('/survey');
        }
        try {
            $saved = SurveyResponse::record(visitor_hash(), $answers);
            Flash::success($saved ? 'نظرت ثبت شد، ممنون' : 'قبلاً جواب داده بودی، ممنون');
        } catch (\Throwable $e) {
            \App\Core\Logger::error('survey save failed: ' . $e->getMessage());
            Flash::error('ثبت نشد، دوباره امتحان کن');
        }
        return $this->redirect('/survey');
    }

    public function assistant(): Response
    {
        $q = trim((string) $this->request->query('q', ''));
        $staff = Subscription::isStaff(Auth::user());
        $inPanel = str_starts_with($this->request->path, '/panel');
        if ($staff && !$inPanel) {
            return $this->redirect('/panel/assistant' . ($q !== '' ? '?q=' . rawurlencode(mb_substr($q, 0, 300)) : ''));
        }
        if (!$staff && $inPanel) {
            return $this->redirect(Auth::isAdmin() ? '/admin/assistant' : '/assistant');
        }
        $this->track();
        return $this->view('public/assistant', [
            'title'    => 'دستیار',
            'tab'      => 'assistant',
            'sky'      => $this->rememberedSky(),
            'counties' => $this->safeArr(fn () => County::allCached()),
            'county'   => $this->rememberedCounty(),
            'q'        => mb_substr($q, 0, 300),
            'samples'  => ['الان لباسشویی روشن کنم؟', 'امروز کی اتو کنم؟', 'هوای الان برای بیرون رفتن خوبه؟', 'وضع برق استانم چطوره؟'],
            'active'   => 'assistant',
            'fullBleed' => true,
        ], $staff ? 'admin' : null);
    }

    public function live(): Response
    {
        $user = Auth::user();
        $inAdmin = $user !== null && (($user['role'] ?? '') === 'admin' || Subscription::isStaff($user));
        return $this->view('public/live', [
            'title'    => 'آمار زنده',
            'tab'      => '',
            'active'   => 'live',
            'embedded' => $inAdmin,
            'live'     => LiveStats::cached(),
        ], $inAdmin ? 'admin' : 'live');
    }

    public function bill(): Response
    {
        $this->track();
        return $this->view('public/bill', ['title' => 'بررسی قبض', 'tab' => 'bill', 'sky' => $this->rememberedSky()]);
    }

    public function offline(): Response
    {
        return $this->view('public/offline', ['title' => 'آفلاین', 'tab' => '', 'sky' => 'green']);
    }

    private function track(): void
    {
        PageView::record($this->request->path, visitor_hash());
    }

    private function board(Snapshot $snap, array $counties, array $alerts = []): array
    {
        $today = $this->safeArr(fn () => SupportClick::todayByCounty());
        $clicked = $this->safeArr(fn () => SupportClick::alertsClickedBy(visitor_hash(), array_column($alerts, 'id')));
        $out = [];
        foreach ($counties as $c) {
            $green = $snap->greenWindow($c['slug']);
            $forecast = $snap->countyForecast($c['slug'], 24);
            $a = Alert::pickFor($alerts, (int) $c['id']);
            $alert = $a === null ? null : [
                'id'    => (int) $a['id'],
                'title' => $a['title'],
                'body'  => (string) ($a['body'] ?? ''),
                'level' => $a['level'],
                'where' => $a['county_name'] ?? 'کل کشور',
            ];
            $out[$c['slug']] = [
                'slug'      => $c['slug'],
                'name'      => $c['name'],
                'url'       => url('/county/' . $c['slug']),
                'ratio'     => (int) round($c['ratio']),
                'level'     => $c['elec_level'],
                'skyWord'   => sky_word($c['elec_level']),
                'line'      => sky_line($c['elec_level']),
                'act'       => act_line($c['elec_level']),
                'temp'      => (int) round($c['temp']),
                'tempDemo'  => $c['temp_demo'],
                'aqi'       => $c['aqi'],
                'aqiDemo'   => $c['aqi_demo'],
                'aqiLevel'  => $c['air_level'],
                'aqiWord'   => aqi_word($c['air_level']),
                'aqiLine'   => aqi_line($c['air_level']),
                'gas'       => (int) round($c['gas']),
                'gasLevel'  => $c['gas_level'],
                'gasWord'   => level_label($c['gas_level']),
                'load'      => $c['load'],
                'capacity'  => $c['capacity'],
                'population' => $c['population'],
                'green'     => $green,
                'hours'     => array_map(fn ($h) => [
                    'h' => $h['hour'], 'r' => $h['ratio'], 'l' => $h['level'], 'g' => $h['green'],
                    'i' => hour_icon($h['level'], $h['hour']),
                ], $forecast),
                'today'     => (int) ($today[$c['slug']] ?? 0),
                'mine'      => $alert !== null && in_array($alert['id'], $clicked, true),
                'alert'     => $alert,
            ];
        }
        return $out;
    }

    private function forecast(Snapshot $snap, string $slug): ?array
    {
        try {
            return Forecast::forSlug($slug, $snap);
        } catch (\Throwable) {
            return null;
        }
    }

    private function mapKey(): string
    {
        try {
            return (string) Setting::value('neshan_web_key', '');
        } catch (\Throwable) {
            return '';
        }
    }

    private function rememberedCounty(): string
    {
        $home = $this->safeLoc();
        if ($home !== null) {
            return $home['slug'];
        }
        $c = $_COOKIE['parto_c'] ?? '';
        return is_string($c) && preg_match('/^[\p{L}\p{N}-]{2,60}$/u', $c) ? $c : 'تهران';
    }

    private function rememberedSky(): string
    {
        foreach ((new Snapshot())->counties() as $c) {
            if ($c['slug'] === $this->rememberedCounty()) {
                return $c['elec_level'];
            }
        }
        return 'green';
    }

    private function safeArr(callable $fn): array
    {
        try {
            return $fn();
        } catch (\Throwable) {
            return [];
        }
    }

    private function safeInt(callable $fn): int
    {
        try {
            return (int) $fn();
        } catch (\Throwable) {
            return 0;
        }
    }

    private function pick(array $counties, string $slug, bool $fallback = true): ?array
    {
        foreach ($counties as $c) {
            if ($c['slug'] === $slug) {
                return $c;
            }
        }
        return $fallback ? ($counties[0] ?? null) : null;
    }

    private function safeAlerts(): array
    {
        try {
            return Alert::active();
        } catch (\Throwable) {
            return [];
        }
    }
}

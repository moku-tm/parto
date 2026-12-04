<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\App;
use App\Core\Cache;
use App\Core\Controller;
use App\Core\Flash;
use App\Core\Migrator;
use App\Core\Request;
use App\Core\Response;
use App\Models\Alert;
use App\Models\AssistantLog;
use App\Models\PageView;
use App\Models\County;
use App\Models\NationalPeak;
use App\Models\Setting;
use App\Models\SupportClick;
use App\Models\SurveyResponse;
use App\Services\Assistant;
use App\Services\DatasetImport;
use App\Services\DateRange;
use App\Services\FactoryReset;
use App\Services\Feed;
use App\Services\MapData;
use App\Services\Sources\NeshanRegion;
use App\Services\Sources\IgmcGrid;
use App\Services\Sources\OpenMeteoAir;
use App\Services\Sources\OpenMeteoWeather;
use App\Services\SurveyForm;
use App\Services\Levels;
use App\Services\LiveStats;
use App\Services\Report;
use App\Services\ReportWriter;
use App\Services\Scenario;
use App\Services\Snapshot;

final class AdminController extends Controller
{
    protected ?string $layout = 'admin';

    public function dashboard(): Response
    {
        $snap = new Snapshot();
        $counties = $snap->counties();
        $karaj = null;
        foreach ($counties as $c) {
            if ($c['slug'] === 'تهران') {
                $karaj = $c;
            }
        }
        $karaj ??= $counties[0] ?? null;

        $province = $snap->provinceLoad();
        $series = $snap->provinceSeries();
        $avg = fn (string $k) => $counties ? array_sum(array_column($counties, $k)) / count($counties) : 0;

        return $this->view('admin/dashboard', [
            'title'     => 'نمای کلی',
            'active'    => 'dashboard',
            'counties'  => $counties,
            'karaj'     => $karaj,
            'province'  => $province,
            'series'    => $series,
            'elecLevel' => \App\Services\Levels::electricity(array_sum(array_column($counties, 'load')), array_sum(array_column($counties, 'capacity'))),
            'gasAvg'    => round($avg('gas'), 1),
            'aqiAvg'    => (int) round($avg('aqi')),
            'tempTrend' => $karaj ? $snap->countyTrend($karaj['slug'], 'temp') : [],
            'aqiTrend'  => $karaj ? $snap->countyTrend($karaj['slug'], 'aqi') : [],
            'users24'   => PageView::uniqueSince('1 DAY'),
            'usersTrend' => PageView::dailyUniques(7),
            'supportToday' => SupportClick::totalToday(),
            'supportAll'   => SupportClick::totalAll(),
            'supportTrend' => SupportClick::hourly(24),
            'supportBy'    => SupportClick::todayByCounty(),
            'state'        => $snap->provinceState($counties),
            'sources'      => $snap->sources(),
            'activeAlerts' => Alert::active(),
            'draftAlerts'  => Alert::upcoming(),
            'alertClicksToday' => SupportClick::alertClicksToday(),
        ]);
    }

    public function map(): Response
    {
        $snap = new Snapshot();
        $counties = $snap->counties();
        return $this->view('admin/map', [
            'title'    => 'نقشه',
            'active'   => 'map',
            'counties' => $counties,
            'features' => MapData::features($counties),
            'mapKey'   => $this->safeSetting('neshan_web_key'),
            'sources'  => $snap->sources(),
        ]);
    }

    public function importShapes(): Response
    {
        if ((string) $this->safeSetting('neshan_service_key') === '') {
            Flash::add('warning', 'کلید سرویس نشان خالی است. یک کلید از نوع «سرویس» با دسترسی تقسیمات کشوری بسازید و در فیلد کلید سرویس وارد کنید؛ کلید وب برای این کار کار نمی‌کند.');
            return $this->redirect('/admin/settings');
        }
        try {
            $saved = NeshanRegion::sync();
            Flash::success(fa_digits((string) count($saved)) . ' استان با مرزشان از نشان دریافت و ذخیره شد.');
        } catch (\Throwable $e) {
            $reason = $e->getMessage();
            $text = match (true) {
                str_contains($reason, 'HTTP 480') => 'کلید سرویس نشان نامعتبر است.',
                str_contains($reason, 'HTTP 481'), str_contains($reason, 'HTTP 482') => 'سهمیه یا محدودیت درخواست کلید سرویس نشان پر شده است.',
                str_contains($reason, 'HTTP 483'), str_contains($reason, 'HTTP 485') => 'نوع کلید اشتباه است؛ اینجا کلید «سرویس» لازم است، نه کلید وب.',
                default => 'پاسخ نشان: ' . mb_substr($reason, 0, 120),
            };
            Flash::add('warning', 'دریافت استان‌ها از نشان ممکن نشد. ' . $text);
        }
        return $this->redirect('/admin/settings');
    }

    public function syncSubregions(): Response
    {
        if ((string) $this->safeSetting('neshan_service_key') === '') {
            Flash::add('warning', 'کلید سرویس نشان خالی است. یک کلید از نوع «سرویس» با دسترسی تقسیمات کشوری در فیلد کلید سرویس وارد کنید.');
            return $this->redirect('/admin/settings');
        }
        @set_time_limit(300);
        $provinces = 0;
        $total = 0;
        $failed = 0;
        foreach (County::allCached() as $province) {
            if (empty($province['neshan_id'])) {
                continue;
            }
            try {
                $total += count(NeshanRegion::syncSubregions($province));
                $provinces++;
            } catch (\Throwable $e) {
                $failed++;
            }
            Cache::forget('subregions:api:' . (int) $province['id']);
        }
        if ($provinces === 0) {
            Flash::add('warning', 'دریافت شهرستان‌ها از نشان ممکن نشد. اول استان‌ها را از نشان دریافت کنید و کلید سرویس را بررسی کنید.');
        } elseif ($failed > 0) {
            Flash::add('warning', fa_digits($total . ' شهرستان از ' . $provinces . ' استان دریافت شد؛ ' . $failed . ' استان پاسخ نداد.'));
        } else {
            Flash::success(fa_digits($total . ' شهرستان از ' . $provinces . ' استان از نشان دریافت شد.'));
        }
        return $this->redirect('/admin/settings');
    }

    public function simulator(): Response
    {
        $snap = new Snapshot();
        $counties = $snap->counties();
        $hour = (int) date('G');
        $initial = $counties ? $this->scenario($snap, '', 0.0, 10, $hour) : null;
        return $this->view('admin/simulator', [
            'title'    => 'شبیه‌ساز بحران',
            'active'   => 'simulator',
            'counties' => $counties,
            'hour'     => $hour,
            'initial'  => $initial,
        ]);
    }

    public function simulatorRun(): Response
    {
        $county = trim((string) $this->request->input('county', ''));
        $delta = trim(en_digits((string) $this->request->input('delta', '0')));
        $participation = trim(en_digits((string) $this->request->input('participation', '0')));
        $hour = trim(en_digits((string) $this->request->input('hour', '')));
        $errors = [];
        if ($county !== '' && County::findBySlug($county) === null) {
            $errors[] = 'استان انتخاب‌شده پیدا نشد.';
        }
        if (!preg_match('/^-?\d{1,2}(\.\d)?$/', $delta) || (float) $delta < Scenario::DELTA_MIN || (float) $delta > Scenario::DELTA_MAX) {
            $errors[] = 'تغییر دما باید بین منفی ۱۰ و مثبت ۱۰ درجه باشد.';
        }
        if (!preg_match('/^\d{1,2}$/', $participation) || (int) $participation > Scenario::PARTICIPATION_MAX) {
            $errors[] = 'درصد مشارکت باید بین ۰ و ۳۰ باشد.';
        }
        if (!preg_match('/^\d{1,2}$/', $hour) || (int) $hour > 23) {
            $errors[] = 'ساعت باید بین ۰ و ۲۳ باشد.';
        }
        if ($errors) {
            return $this->json(['ok' => false, 'error' => $errors[0]], 422);
        }
        $result = $this->scenario(new Snapshot(), $county, (float) $delta, (int) $participation, (int) $hour);
        if ($result === null) {
            return $this->json(['ok' => false, 'error' => 'استانی ثبت نشده است.'], 422);
        }
        return $this->json($result)->withHeader('Cache-Control', 'no-store');
    }

    public function alerts(): Response
    {
        $counties = County::allCached();
        $slugs = array_column($counties, 'slug');
        $county = (string) $this->request->query('county', '');
        $level = (string) $this->request->query('level', '');
        $prefill = [
            'county' => in_array($county, $slugs, true) ? $county : '',
            'level'  => isset(Levels::ORDER[$level]) ? $level : 'yellow',
            'title'  => mb_substr(trim((string) $this->request->query('title', '')), 0, 190),
            'body'   => mb_substr(trim((string) $this->request->query('body', '')), 0, 1000),
        ];
        return $this->view('admin/alerts', [
            'title'        => 'هشدارها',
            'active'       => 'alerts',
            'alerts'       => Alert::listing(),
            'activeAlerts' => Alert::active(),
            'counties'     => $counties,
            'prefill'      => $prefill,
            'fromSim'      => (string) $this->request->query('from', '') === 'sim',
        ]);
    }

    public function storeAlert(): Response
    {
        $input = [
            'county'   => trim((string) $this->request->input('county', '')),
            'level'    => trim((string) $this->request->input('level', '')),
            'title'    => trim((string) $this->request->input('title', '')),
            'body'     => trim(str_replace("\r\n", "\n", (string) $this->request->input('body', ''))),
            'day'      => trim((string) $this->request->input('day', '')),
            'time'     => trim((string) $this->request->input('time', '')),
            'duration' => trim(en_digits((string) $this->request->input('duration', ''))),
        ];
        $countyId = null;
        $error = null;
        if ($input['county'] !== '') {
            $row = County::findBySlug($input['county']);
            $countyId = $row ? (int) $row['id'] : null;
            $error = $row ? null : 'استان انتخاب‌شده پیدا نشد.';
        }
        $start = $this->parseStart($input['day'], $input['time']);
        $error ??= match (true) {
            !isset(Levels::ORDER[$input['level']]) => 'سطح هشدار را انتخاب کنید.',
            mb_strlen($input['title']) < 3 || mb_strlen($input['title']) > 190 => 'عنوان باید بین ۳ تا ۱۹۰ نویسه باشد.',
            mb_strlen($input['body']) < 3 || mb_strlen($input['body']) > 1000 => 'متن هشدار باید بین ۳ تا ۱۰۰۰ نویسه باشد.',
            !in_array($input['duration'], ['1', '2', '4', '8'], true) => 'مدت هشدار باید ۱، ۲، ۴ یا ۸ ساعت باشد.',
            $start === null => 'تاریخ شمسی و ساعت شروع را درست وارد کنید.',
            $start < time() - 600 => 'زمان شروع نمی‌تواند در گذشته باشد.',
            $start > time() + 30 * 86400 => 'زمان شروع حداکثر تا ۳۰ روز آینده ممکن است.',
            default => null,
        };
        if ($error !== null) {
            Flash::withInput($input);
            Flash::error($error);
            return $this->redirect('/admin/alerts');
        }
        $start = max($start, time());
        Alert::create([
            'county_id'  => $countyId,
            'level'      => $input['level'],
            'title'      => $input['title'],
            'body'       => $input['body'],
            'starts_at'  => date('Y-m-d H:i:s', $start),
            'ends_at'    => date('Y-m-d H:i:s', $start + (int) $input['duration'] * 3600),
            'created_by' => \App\Core\Auth::id(),
        ]);
        Flash::success($start <= time() + 60 ? 'هشدار ساخته و فعال شد.' : 'هشدار برای ' . jdate('datetime', $start) . ' زمان‌بندی شد.');
        return $this->redirect('/admin/alerts');
    }

    public function endAlert(string $id): Response
    {
        if (!ctype_digit($id) || Alert::find((int) $id) === null) {
            Flash::error('هشدار پیدا نشد.');
            return $this->redirect('/admin/alerts');
        }
        Alert::end((int) $id) > 0
            ? Flash::success('هشدار پایان یافت.')
            : Flash::add('warning', 'این هشدار پیش‌تر تمام شده بود.');
        return $this->redirect('/admin/alerts');
    }

    public function users(): Response
    {
        $range = DateRange::fromQuery($this->request->queries());
        $names = array_column(County::allCached(), 'name_fa', 'slug');
        $supportBy = SupportClick::byCountyBetween($range);
        arsort($supportBy);
        $breakdown = [];
        foreach (SurveyForm::questions() as $question) {
            if (!in_array($question['type'], ['choice', 'scale'], true)) {
                continue;
            }
            $counts = SurveyResponse::distribution($question['name'], $range->from, $range->to);
            $options = $question['type'] === 'choice'
                ? $question['options']
                : array_combine(range($question['min'], $question['max']), array_map('fa_digits', range($question['min'], $question['max'])));
            $breakdown[] = [
                'title' => $question['title'],
                'items' => array_map(fn ($value, $label) => ['label' => $label, 'value' => (int) ($counts[$value] ?? 0)], array_keys($options), $options),
            ];
        }
        $paths = PageView::topPathsBetween($range);

        return $this->view('admin/users', [
            'title'           => 'آمار کاربران',
            'active'          => 'users',
            'range'           => $range,
            'exportQuery'     => ['from' => jalali_input($range->from), 'to' => jalali_input($range->to)],
            'visitors'        => PageView::uniqueBetween($range),
            'views'           => PageView::viewsBetween($range),
            'visitorDaily'    => PageView::dailyUniquesBetween($range),
            'support'         => SupportClick::countBetween($range),
            'supportAll'      => SupportClick::totalAll(),
            'supportDaily'    => SupportClick::dailyBetween($range),
            'supportByCounty' => array_map(fn ($slug, $count) => ['label' => $names[$slug] ?? $slug, 'value' => (int) $count], array_keys($supportBy), $supportBy),
            'topPaths'        => array_map(fn ($path, $count) => ['label' => $path, 'value' => (int) $count], array_keys($paths), $paths),
            'surveys'         => SurveyResponse::total($range->from, $range->to),
            'surveysAll'      => SurveyResponse::total(),
            'recommend'       => round(SurveyResponse::averageRecommend($range->from, $range->to), 1),
            'breakdown'       => $breakdown,
            'ideas'           => SurveyResponse::ideas(12, $range->from, $range->to),
            'countyNames'     => $names,
        ]);
    }

    public function exportSurvey(): Response
    {
        $range = DateRange::fromQuery($this->request->queries());
        $names = array_column(County::allCached(), 'name_fa', 'slug');
        $handle = fopen('php://temp', 'w+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['تاریخ', 'استان', 'قطعی', 'جابه‌جایی مصرف', 'بخش مفید', 'معرفی (۱ تا ۵)', 'پیشنهاد']);
        foreach (SurveyResponse::export($range->from, $range->to) as $row) {
            fputcsv($handle, [
                jdate('datetime', $row['created_at']),
                $names[$row['county_slug']] ?? '',
                SurveyForm::label('outage', $row['outage']),
                SurveyForm::label('shift', $row['shift']),
                SurveyForm::label('feature', $row['feature']),
                $row['recommend'],
                $row['idea'] ?? '',
            ]);
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);
        return new Response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="parto-survey-' . date('Ymd') . '.csv"',
            'Cache-Control'       => 'no-store',
        ]);
    }

    public function reports(): Response
    {
        $range = DateRange::fromQuery($this->request->queries());
        $report = Report::build($range, new Snapshot());
        $query = $range->preset === 'custom'
            ? ['from' => jalali_input($range->from), 'to' => jalali_input($range->to)]
            : ['range' => $range->preset];
        return $this->view('admin/reports', [
            'title'       => 'گزارش‌ها',
            'active'      => 'reports',
            'range'       => $range,
            'report'      => $report,
            'level'       => ReportWriter::level($report),
            'notice'      => ReportWriter::notice($report, $this->siteUrl()),
            'official'    => ReportWriter::official($report),
            'exportQuery' => $query,
        ]);
    }

    public function exportReport(): Response
    {
        $range = DateRange::fromQuery($this->request->queries());
        $report = Report::build($range, new Snapshot());
        $rows = Report::countyRows($report['counties'], $report['people']['bySlug']);
        $handle = fopen('php://temp', 'w+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['بازه', $range->label(), 'تهیه', jdate('datetime', $report['generated']) . ' / ' . miladi_date($report['generated'])], ',', '"', '');
        fputcsv($handle, ['استان', 'بار برق (مگاوات، برآورد)', 'ظرفیت (مگاوات، برآورد)', 'درصد ظرفیت (برآورد)', 'سطح برق', 'شاخص فشار گاز (برآورد)', 'سطح گاز', 'دما (°C)', 'منبع دما', 'شاخص کیفیت هوا', 'منبع کیفیت هوا', 'همراهی در بازه'], ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($handle, [
                $row['name'],
                $row['load'],
                $row['capacity'],
                $row['ratio'],
                level_label($row['elec_level']),
                $row['gas'],
                level_label($row['gas_level']),
                $row['temp'],
                $row['temp_real'] ? 'Open-Meteo' : 'برآورد',
                $row['aqi'],
                $row['aqi_real'] ? 'Open-Meteo' : 'برآورد',
                $row['support'],
            ], ',', '"', '');
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);
        return new Response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="parto-report-' . date('Ymd', strtotime($range->from)) . '-' . date('Ymd', strtotime($range->to)) . '.csv"',
            'Cache-Control'       => 'no-store',
        ]);
    }

    private function siteUrl(): string
    {
        $configured = rtrim((string) config('app.url', ''), '/');
        if ($configured !== '') {
            return $configured;
        }
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        if (!preg_match('/^[a-z0-9.\-]+(:\d+)?$/i', $host)) {
            return rtrim(url('/'), '/') ?: '/';
        }
        return (Request::isHttps() ? 'https://' : 'http://') . $host . rtrim(url('/'), '/');
    }

    public function settings(): Response
    {
        $status = [];
        $error = null;
        try {
            $status = Migrator::status();
        } catch (\Throwable $e) {
            $error = $e->getMessage();
        }
        $snap = new Snapshot();
        return $this->view('admin/settings', [
            'title'      => 'تنظیمات',
            'active'     => 'settings',
            'version'    => App::version(),
            'migrations' => $status,
            'error'      => $error,
            'cronPath'   => BASE_PATH . '/cron/fetch_live.php',
            'sources'    => $snap->sources(),
            'peaks'      => $this->safeRows(fn () => NationalPeak::recent(7)),
            'webKey'     => $this->safeSetting('neshan_web_key'),
            'serviceKey' => $this->safeSetting('neshan_service_key'),
            'cacheDriver' => Cache::driver(),
            'liveGoals'  => LiveStats::goals(),
            'launch'     => $this->launchChecks($status),
            'llm'        => [
                'enabled' => $this->safeSetting('assistant_enabled') !== '0',
                'base'    => $this->safeSetting('llm_base_url'),
                'model'   => $this->safeSetting('llm_model'),
                'timeout' => $this->safeSetting('llm_timeout') ?: '20',
                'hasKey'  => $this->safeSetting('llm_api_key') !== '',
                'keyTail' => mb_substr($this->safeSetting('llm_api_key'), -4),
            ],
        ]);
    }

    public function migrate(): Response
    {
        $r = Migrator::run();
        if ($r['busy']) {
            Flash::add('warning', 'مهاجرت دیگری در حال اجراست. چند لحظه بعد دوباره امتحان کنید.');
        } elseif ($r['error']) {
            Flash::error('اجرای مهاجرت با خطا متوقف شد. جزئیات در لاگ ثبت شد.');
        } elseif ($r['applied']) {
            Flash::success(fa_digits(count($r['applied']) . ' مهاجرت اجرا شد.'));
        } else {
            Flash::success('پایگاه داده به‌روز است؛ مهاجرت تازه‌ای نبود.');
        }
        return $this->redirect('/admin/settings');
    }

    public function saveGrid(): Response
    {
        $day = parse_jalali_date((string) $this->request->input('day', ''));
        $peak = (int) en_digits((string) $this->request->input('peak_mw', ''));
        $dayPeak = (int) en_digits((string) $this->request->input('day_peak_mw', ''));
        if ($day === null || $peak < 10000 || $peak > 100000) {
            Flash::error('تاریخ شمسی و پیک شب (مگاوات) را درست وارد کنید.');
            return $this->redirect('/admin/settings');
        }
        NationalPeak::save([
            'day'           => $day,
            'peak_mw'       => $peak,
            'peak_time'     => $this->cleanTime((string) $this->request->input('peak_time', '')),
            'day_peak_mw'   => $dayPeak > 0 ? $dayPeak : null,
            'day_peak_time' => $this->cleanTime((string) $this->request->input('day_peak_time', '')),
            'source'        => 'igmc.ir',
        ]);
        Feed::forget('igmc-grid');
        Flash::success('پیک شبکهٔ سراسری ' . jdate('long', $day) . ' ثبت شد.');
        return $this->redirect('/admin/settings');
    }

    public function importGrid(): Response
    {
        $file = $_FILES['csv'] ?? null;
        if (!is_array($file) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > DatasetImport::MAX_BYTES) {
            Flash::error('فایل CSV انتخاب نشد یا بزرگ‌تر از ۸ مگابایت است.');
            return $this->redirect('/admin/data?kind=peaks');
        }
        try {
            $tmp = (string) $file['tmp_name'];
            $scan = DatasetImport::scan('peaks', $tmp);
            if ($scan['fatal'] !== null || $scan['valid'] === 0) {
                Flash::error($scan['fatal'] ?? 'هیچ ردیف معتبری در فایل نبود.');
                return $this->redirect('/admin/data?kind=peaks');
            }
            $r = DatasetImport::commit('peaks', $tmp, [], [
                'file_name'  => basename((string) ($file['name'] ?? 'peaks.csv')),
                'source'     => 'igmc.ir',
                'fetched_at' => date('Y-m-d'),
                'user_id'    => \App\Core\Auth::id(),
            ]);
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Grid import: ' . $e->getMessage());
            Flash::error('ثبت فایل با خطا متوقف شد. اگر مهاجرت تازه اجرا نشده، از تنظیمات اجرایش کنید.');
            return $this->redirect('/admin/settings');
        }
        Flash::success(fa_digits($r['added'] . ' روز تازه و ' . $r['updated'] . ' روز به‌روز ثبت شد.'));
        return $this->redirect('/admin/data/peaks');
    }

    public function saveKeys(): Response
    {
        $web = trim((string) $this->request->input('neshan_web_key', ''));
        $service = trim((string) $this->request->input('neshan_service_key', ''));
        foreach (['neshan_web_key' => $web, 'neshan_service_key' => $service] as $key => $value) {
            if ($value !== '' && !preg_match('/^[A-Za-z0-9._-]{8,200}$/', $value)) {
                Flash::error('کلید وارد شده معتبر نیست.');
                return $this->redirect('/admin/settings');
            }
        }
        Setting::put('neshan_web_key', $web);
        Setting::put('neshan_service_key', $service);
        Flash::success('کلیدهای نشان ذخیره شد.');
        if ($service !== '' && \App\Models\County::count() === 0) {
            return $this->importShapes();
        }
        return $this->redirect('/admin/settings');
    }

    public function saveAssistant(): Response
    {
        $base = rtrim(trim((string) $this->request->input('llm_base_url', '')), '/');
        $model = trim((string) $this->request->input('llm_model', ''));
        $key = trim((string) $this->request->input('llm_api_key', ''));
        $timeout = (int) $this->request->input('llm_timeout', 20);
        $enabled = (string) $this->request->input('assistant_enabled', '0') === '1' ? '1' : '0';
        if ($base !== '' && !preg_match('#^https://[A-Za-z0-9.\-]+(:\d+)?(/[A-Za-z0-9._~\-/]*)?$#', $base)) {
            Flash::error('آدرس سرویس باید با https:// شروع شود.');
            return $this->redirect('/admin/settings');
        }
        if ($model !== '' && !preg_match('#^[A-Za-z0-9._:/\-]{1,100}$#', $model)) {
            Flash::error('نام مدل معتبر نیست.');
            return $this->redirect('/admin/settings');
        }
        if ($key !== '' && !preg_match('/^[\x21-\x7E]{8,300}$/', $key)) {
            Flash::error('کلید وارد شده معتبر نیست.');
            return $this->redirect('/admin/settings');
        }
        Setting::put('assistant_enabled', $enabled);
        Setting::put('llm_base_url', $base);
        Setting::put('llm_model', $model);
        Setting::put('llm_timeout', (string) max(5, min(60, $timeout)));
        if ($key !== '') {
            Setting::put('llm_api_key', $key);
        }
        if ((string) $this->request->input('llm_forget', '') === '1') {
            Setting::put('llm_api_key', '');
        }
        Flash::success('تنظیمات دستیار ذخیره شد.');
        return $this->redirect('/admin/settings');
    }

    public function testAssistant(): Response
    {
        if (!Assistant::configured()) {
            Flash::add('warning', 'آدرس، مدل و کلید مدل زبانی کامل نیست؛ دستیار با حالت قاعده‌محور جواب می‌دهد.');
            return $this->redirect('/admin/settings');
        }
        $r = Assistant::test();
        $r['ok']
            ? Flash::success('اتصال برقرار است (' . fa_number($r['ms']) . ' میلی‌ثانیه).')
            : Flash::error('اتصال به مدل زبانی برقرار نشد. جزئیات در لاگ ثبت شد.');
        return $this->redirect('/admin/settings');
    }

    public function assistant(): Response
    {
        return $this->view('admin/assistant', [
            'title'      => 'دستیار',
            'active'     => 'assistant',
            'stats'      => $this->safeAssistantStats(),
            'intents'    => $this->safeRows(fn () => AssistantLog::intents()),
            'rows'       => $this->safeRows(fn () => AssistantLog::recent(100)),
            'names'      => array_column(County::allCached(), 'name_fa', 'slug'),
            'configured' => Assistant::configured(),
        ]);
    }

    public function exportAssistant(): Response
    {
        $names = array_column(County::allCached(), 'name_fa', 'slug');
        $handle = fopen('php://temp', 'w+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, ['تاریخ', 'میلادی', 'استان', 'پرسش', 'نیت', 'حکم', 'پاسخ', 'حالت', 'زمان پاسخ (ms)']);
        foreach ($this->safeRows(fn () => AssistantLog::recent(1000)) as $row) {
            fputcsv($handle, [
                jdate('datetime', $row['created_at']),
                miladi_date($row['created_at']),
                $names[$row['county_slug']] ?? (string) $row['county_slug'],
                $row['question'],
                $row['intent'],
                $row['verdict'],
                $row['answer'],
                $row['mode'],
                $row['latency_ms'],
            ]);
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);
        return new Response($csv, 200, [
            'Content-Type'        => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="parto-assistant-' . date('Ymd') . '.csv"',
            'Cache-Control'       => 'no-store',
        ]);
    }

    private function safeAssistantStats(): array
    {
        try {
            return AssistantLog::stats();
        } catch (\Throwable) {
            return ['total' => 0, 'today' => 0, 'agent' => 0, 'latency' => 0, 'people' => 0];
        }
    }

    public function refreshSources(): Response
    {
        $results = [];
        foreach ([new OpenMeteoWeather(), new OpenMeteoAir(), new IgmcGrid()] as $source) {
            $fresh = Feed::refresh($source);
            $results[] = !$fresh->missing && !$fresh->stale;
        }
        $ok = count(array_filter($results));
        $ok === count($results)
            ? Flash::success('همهٔ منابع داده به‌روز شدند.')
            : Flash::add('warning', fa_digits($ok . ' از ' . count($results) . ' منبع به‌روز شد. بقیه با آخرین دادهٔ موجود نمایش داده می‌شوند.'));
        return $this->redirect('/admin/settings');
    }

    public function saveLiveGoals(): Response
    {
        $values = [];
        foreach (array_keys(LiveStats::GOALS) as $key) {
            $raw = trim(en_digits((string) $this->request->input($key, '')));
            if (!preg_match('/^\d{1,6}$/', $raw) || (int) $raw < 1 || (int) $raw > 100000) {
                Flash::error('هر هدف باید عددی بین ۱ و ۱۰۰٬۰۰۰ باشد.');
                return $this->redirect('/admin/settings');
            }
            $values[$key] = (string) (int) $raw;
        }
        foreach ($values as $key => $value) {
            Setting::put($key, $value);
        }
        LiveStats::forget();
        Flash::success('هدف‌های نمایش زنده ذخیره شد.');
        return $this->redirect('/admin/settings');
    }

    public function resetData(): Response
    {
        $user = \App\Core\Auth::user();
        $fails = (array) \App\Core\Session::get('reset_fails', []);
        $fails = array_values(array_filter($fails, fn ($t) => (int) $t > time() - 900));
        if (count($fails) >= 5) {
            Flash::error('چند بار رمز اشتباه وارد شد. ۱۵ دقیقهٔ دیگر دوباره امتحان کنید.');
            return $this->redirect('/admin/settings#reset');
        }
        $row = $user ? \App\Models\User::find((int) $user['id']) : null;
        $password = (string) $this->request->input('password', '');
        if ($row === null || $password === '' || !password_verify($password, (string) $row['password_hash'])) {
            $fails[] = time();
            \App\Core\Session::set('reset_fails', $fails);
            \App\Core\Logger::warning('Factory reset refused: wrong password for user #' . (int) ($user['id'] ?? 0));
            Flash::error('رمز عبور درست نیست؛ چیزی پاک نشد.');
            return $this->redirect('/admin/settings#reset');
        }
        \App\Core\Session::set('reset_fails', []);
        try {
            $r = FactoryReset::run((int) $row['id'], $this->request->input('wipe_settings') !== '1');
        } catch (\Throwable $e) {
            \App\Core\Logger::error('Factory reset: ' . $e->getMessage());
            Flash::error('ازنوسازی با خطا متوقف شد. جزئیات در لاگ ثبت شد.');
            return $this->redirect('/admin/settings#reset');
        }
        Flash::success('پرتو از نو شد: ' . fa_number($r['rows']) . ' ردیف از ' . fa_number($r['tables']) . ' جدول پاک شد. حساب شما و جدول‌های مرجع استان‌ها ماند.');
        return $this->redirect('/admin/settings');
    }

    private function launchChecks(array $migrations): array
    {
        $pending = count(array_filter($migrations, fn ($m) => $m['applied_at'] === null));
        $url = (string) \App\Core\Config::get('app.url', '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $debug = (bool) \App\Core\Config::get('app.debug', false);
        $locked = is_file(Migrator::storage('install.lock'));
        $llm = $this->safeSetting('llm_api_key') !== '' && $this->safeSetting('llm_base_url') !== '' && $this->safeSetting('llm_model') !== '';
        $writable = is_writable(BASE_PATH . '/storage/cache') && is_writable(BASE_PATH . '/storage/logs');
        $neshan = $this->safeSetting('neshan_web_key') !== '';
        $peaks = $this->safeRows(fn () => NationalPeak::recent(1)) !== [];
        $https = Request::isHttps();
        return [
            ['HTTPS', $https, $https ? 'سایت با https باز می‌شود' : 'گواهی SSL را در cPanel فعال کنید تا لینک امن باشد', true],
            ['آدرس سایت', $url !== '' && ($host === '' || str_contains($url, $host)), $url !== '' ? $url : 'app.url در config.local.php خالی است', true],
            ['حالت توسعه خاموش', !$debug, $debug ? 'debug روشن است؛ در config.local.php خاموشش کنید' : 'خطاها به کاربر نشان داده نمی‌شوند', true],
            ['نصب‌کننده قفل است', $locked, $locked ? 'کسی نمی‌تواند دوباره نصب کند' : 'فایل قفل نصب نیست؛ یک بار صفحهٔ /install را باز کنید تا قفل شود', true],
            ['پایگاه داده به‌روز', $pending === 0, $pending === 0 ? 'همهٔ مهاجرت‌ها اجرا شده' : fa_number($pending) . ' مهاجرت اجرا نشده', true],
            ['پوشهٔ storage قابل نوشتن', $writable, $writable ? 'کش و لاگ نوشته می‌شوند' : 'دسترسی نوشتن storage/cache و storage/logs را بدهید', true],
            ['کلید نقشهٔ نشان', $neshan, $neshan ? 'نقشه نمایش داده می‌شود' : 'بدون کلید، نقشه‌ها خالی می‌مانند', true],
            ['مدل زبانی دستیار', $llm, $llm ? 'دستیار با مدل زبانی جواب می‌دهد' : 'اختیاری؛ بدون آن دستیار با قاعده‌ها جواب می‌دهد', false],
            ['پیک سراسری', $peaks, $peaks ? 'دادهٔ پیک ثبت شده' : 'اختیاری؛ از بخش داده‌ها فایل پیک را بارگذاری کنید', false],
        ];
    }

    public function clearCache(): Response
    {
        Cache::clear();
        Flash::success('کش پاک شد.');
        return $this->redirect('/admin/settings');
    }

    private function cleanTime(string $value): ?string
    {
        $value = trim(en_digits($value));
        return preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $value, $m) ? sprintf('%02d:%02d:00', $m[1], $m[2]) : null;
    }

    private function safeRows(callable $fn): array
    {
        try {
            return $fn();
        } catch (\Throwable) {
            return [];
        }
    }

    private function safeSetting(string $key): string
    {
        try {
            return (string) Setting::value($key, '');
        } catch (\Throwable) {
            return '';
        }
    }

    private function scenario(Snapshot $snap, string $slug, float $delta, int $participation, int $hour): ?array
    {
        $rows = County::allCached();
        if ($rows === []) {
            return null;
        }
        $name = 'کل کشور';
        if ($slug !== '') {
            $rows = array_values(array_filter($rows, fn ($c) => $c['slug'] === $slug));
            $name = (string) ($rows[0]['name_fa'] ?? $slug);
        }
        $result = (new Scenario($snap))->run($rows, $name, $slug !== '' ? $slug : null, $delta, $participation, $hour);
        $result['alertUrl'] = panel_url('/alerts') . '?' . http_build_query(array_filter([
            'county' => $slug,
            'level'  => $result['draft']['level'],
            'title'  => $result['draft']['title'],
            'body'   => $result['draft']['body'],
            'from'   => 'sim',
        ], fn ($v) => $v !== ''), '', '&', PHP_QUERY_RFC3986);
        return $result;
    }

    private function parseStart(string $day, string $time): ?int
    {
        if ($day === '' && $time === '') {
            return time();
        }
        $date = parse_jalali_date($day);
        $clock = $this->cleanTime($time);
        if ($date === null || $clock === null) {
            return null;
        }
        $ts = strtotime($date . ' ' . $clock);
        return $ts === false ? null : $ts;
    }

    private function emptyPage(string $active, string $title, string $emptyTitle, string $emptyText, string $icon): Response
    {
        return $this->view('admin/page', compact('active', 'title', 'emptyTitle', 'emptyText', 'icon'));
    }
}

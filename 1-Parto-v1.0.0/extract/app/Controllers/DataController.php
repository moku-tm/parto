<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Flash;
use App\Core\HttpException;
use App\Core\Logger;
use App\Core\Response;
use App\Core\Session;
use App\Models\ClimateNormal;
use App\Models\County;
use App\Models\Dataset;
use App\Models\LoadModel;
use App\Models\NationalPeak;
use App\Models\WeatherHourly;
use App\Services\DatasetImport;
use App\Services\LoadForecast;

final class DataController extends Controller
{
    protected ?string $layout = 'admin';

    private const TTL = 1800;
    private const TEMP_CITIES = ['تهران', 'کرج'];

    public function index(): Response
    {
        $ready = true;
        try {
            $summary = [
                'peaks'   => NationalPeak::summary(),
                'weather' => WeatherHourly::summary(),
                'normals' => ClimateNormal::summary(),
                'model'   => LoadModel::summary(),
            ];
            $latest = Dataset::latestByKind();
            $uploads = Dataset::recent(20);
        } catch (\Throwable $e) {
            Logger::warning('Data page: ' . $e->getMessage());
            $ready = false;
            $summary = [];
            $latest = [];
            $uploads = [];
        }
        return $this->view('admin/data', [
            'title'   => 'داده‌ها',
            'active'  => 'data',
            'tab'     => 'all',
            'ready'   => $ready,
            'summary' => $summary,
            'latest'  => $latest,
            'uploads' => $uploads,
            'kind'    => DatasetImport::isKind((string) $this->request->query('kind', '')) ? (string) $this->request->query('kind') : 'peaks',
        ]);
    }

    public function upload(): Response
    {
        $kind = (string) $this->request->input('kind', '');
        $source = trim((string) $this->request->input('source', ''));
        $tz = (string) $this->request->input('tz', 'tehran') === 'utc' ? 'utc' : 'tehran';
        $fetched = DatasetImport::fetchedAt((string) $this->request->input('fetched_at', ''));
        Flash::withInput(['kind' => $kind, 'source' => $source, 'tz' => $tz, 'fetched_at' => (string) $this->request->input('fetched_at', '')]);
        $back = '/admin/data?kind=' . rawurlencode(DatasetImport::isKind($kind) ? $kind : 'peaks');
        if (!DatasetImport::isKind($kind)) {
            Flash::error('نوع داده را انتخاب کنید.');
            return $this->redirect($back);
        }
        if ($source === '' || mb_strlen($source) > 190) {
            Flash::error('منبع داده را بنویسید؛ مثلاً igmc.ir یا نام ایستگاه.');
            return $this->redirect($back);
        }
        if ($fetched === null) {
            Flash::error('تاریخ دریافت از منبع را به شمسی وارد کنید؛ تاریخ آینده پذیرفته نیست.');
            return $this->redirect($back);
        }
        $file = $_FILES['file'] ?? $_FILES['csv'] ?? null;
        if (!is_array($file) || ($file['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
            $tooBig = is_array($file) && in_array($file['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            Flash::error($tooBig ? 'حجم فایل از سقف مجاز سرور بیشتر است.' : 'فایلی انتخاب نشد.');
            return $this->redirect($back);
        }
        if ((int) ($file['size'] ?? 0) > DatasetImport::MAX_BYTES) {
            Flash::error('حجم فایل بیشتر از ۸ مگابایت است.');
            return $this->redirect($back);
        }
        $name = basename((string) ($file['name'] ?? 'data.csv'));
        $isJson = (bool) preg_match('/\.json$/i', $name);
        $mime = function_exists('finfo_open') ? (string) (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']) : 'text/plain';
        $textMimes = ['text/plain', 'text/csv', 'application/csv', 'application/vnd.ms-excel', 'text/x-csv', 'application/json', 'text/json'];
        if ($isJson && $kind !== 'model') {
            Flash::error('فایل JSON فقط برای مدل پذیرفته می‌شود.');
            return $this->redirect($back);
        }
        if ((!$isJson && !preg_match('/\.(csv|txt)$/i', $name)) || !in_array($mime, $textMimes, true)) {
            Flash::error($kind === 'model' ? 'فقط فایل CSV یا JSON متنی پذیرفته می‌شود.' : 'فقط فایل CSV متنی پذیرفته می‌شود.');
            return $this->redirect($back);
        }
        $this->sweep();
        $dir = $this->dir();
        $token = bin2hex(random_bytes(16));
        $ext = $isJson ? 'json' : 'csv';
        $path = $dir . '/' . $token . '.' . $ext;
        if ((!is_dir($dir) && !@mkdir($dir, 0775, true)) || !@move_uploaded_file((string) $file['tmp_name'], $path)) {
            Flash::error('ذخیرهٔ موقت فایل ممکن نشد. دسترسی پوشهٔ storage را بررسی کنید.');
            return $this->redirect($back);
        }
        $opts = ['format' => $ext, 'tz' => $tz];
        try {
            $scan = DatasetImport::scan($kind, $path, $opts);
        } catch (\Throwable $e) {
            Logger::warning('Dataset scan: ' . $e->getMessage());
            $scan = ['fatal' => 'فایل خوانده نشد. قالب ستون‌ها را بررسی کنید.', 'valid' => 0, 'errors' => []];
        }
        if ($scan['fatal'] !== null || $scan['valid'] === 0) {
            @unlink($path);
            $first = $scan['errors'][0] ?? null;
            Flash::error($scan['fatal'] ?? ('هیچ ردیف معتبری در فایل نبود' . ($first ? '؛ خط ' . fa_digits($first[0]) . ': ' . $first[1] : '') . '.'));
            return $this->redirect($back);
        }
        $meta = [
            'kind'       => $kind,
            'file_name'  => $name,
            'source'     => $source,
            'fetched_at' => $fetched,
            'format'     => $ext,
            'tz'         => $tz,
            'created'    => time(),
        ];
        if (@file_put_contents($dir . '/' . $token . '.meta.json', json_encode($meta, JSON_UNESCAPED_UNICODE)) === false) {
            @unlink($path);
            Flash::error('ذخیرهٔ موقت فایل ممکن نشد. دسترسی پوشهٔ storage را بررسی کنید.');
            return $this->redirect($back);
        }
        $tokens = (array) Session::get('data_imports', []);
        $tokens[$token] = time();
        Session::set('data_imports', array_filter($tokens, fn ($t) => (int) $t > time() - self::TTL));
        return $this->redirect('/admin/data/preview/' . $token);
    }

    public function preview(string $token): Response
    {
        $meta = $this->load($token);
        if ($meta === null) {
            Flash::error('پیش‌نمایش منقضی شده است؛ فایل را دوباره بارگذاری کنید.');
            return $this->redirect('/admin/data');
        }
        try {
            $scan = DatasetImport::preview($meta['kind'], $meta['path'], $this->opts($meta));
        } catch (\Throwable $e) {
            Logger::warning('Dataset preview: ' . $e->getMessage());
            Flash::error('جدول‌های داده هنوز ساخته نشده‌اند. از تنظیمات مهاجرت را اجرا کنید.');
            return $this->redirect('/admin/data');
        }
        return $this->view('admin/data-preview', [
            'title'  => 'پیش‌نمایش ' . DatasetImport::LABELS[$meta['kind']],
            'active' => 'data',
            'tab'    => $meta['kind'],
            'token'  => $token,
            'meta'   => $meta,
            'scan'   => $scan,
        ]);
    }

    public function commit(string $token): Response
    {
        $meta = $this->load($token);
        if ($meta === null) {
            Flash::error('پیش‌نمایش منقضی شده است؛ فایل را دوباره بارگذاری کنید.');
            return $this->redirect('/admin/data');
        }
        try {
            $r = DatasetImport::commit($meta['kind'], $meta['path'], $this->opts($meta), [
                'file_name'  => $meta['file_name'],
                'source'     => $meta['source'],
                'fetched_at' => $meta['fetched_at'],
                'user_id'    => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            Logger::error('Dataset commit: ' . $e->getMessage());
            Flash::error('ثبت داده با خطا متوقف شد و هیچ ردیفی تغییر نکرد. جزئیات در لاگ ثبت شد.');
            return $this->redirect('/admin/data/preview/' . $token);
        }
        $this->drop($token);
        $msg = fa_number($r['added']) . ' ردیف تازه، ' . fa_number($r['updated']) . ' به‌روز و ' . fa_number($r['skipped']) . ' ردشده یا بی‌تغییر ثبت شد.';
        if ($meta['kind'] === 'model' && $r['added'] > 0) {
            $msg .= ' مدل تازه خودکار فعال نمی‌شود؛ از جدول مدل‌ها فعالش کنید.';
        }
        Flash::success($msg);
        return $this->redirect('/admin/data/' . $meta['kind']);
    }

    public function cancel(string $token): Response
    {
        if ($this->load($token) !== null) {
            $this->drop($token);
        }
        return $this->redirect('/admin/data');
    }

    public function activate(string $id): Response
    {
        if (!ctype_digit($id)) {
            throw new HttpException(404, 'این مدل پیدا نشد.');
        }
        try {
            $row = LoadModel::activate((int) $id);
        } catch (\Throwable $e) {
            Logger::error('Model activate: ' . $e->getMessage());
            Flash::error('فعال‌سازی مدل ممکن نشد. اگر مهاجرت تازه اجرا نشده، از تنظیمات اجرایش کنید.');
            return $this->redirect('/admin/data/model');
        }
        if ($row === null) {
            Flash::error('این مدل پیدا نشد.');
        } else {
            Flash::success('مدل ' . fa_digits((int) $row['id']) . ' برای ' . DatasetImport::scopeName((string) $row['scope']) . ' فعال شد و بقیهٔ مدل‌های این دامنه غیرفعال شدند.');
        }
        return $this->redirect('/admin/data/model');
    }

    public function tempPeak(): Response
    {
        $points = [];
        $cities = [];
        try {
            $daily = WeatherHourly::dailyMean(self::TEMP_CITIES);
            $cities = $daily['cities'];
            foreach ($this->peaks() as $day => $peak) {
                if (isset($daily['days'][$day])) {
                    $points[] = [$daily['days'][$day], $peak, $day];
                }
            }
            $uploads = array_merge(Dataset::recent(5, 'weather'), Dataset::recent(5, 'peaks'));
        } catch (\Throwable $e) {
            Logger::warning('Temp-peak page: ' . $e->getMessage());
            Flash::error(can_edit() ? 'جدول‌های داده هنوز ساخته نشده‌اند. از تنظیمات مهاجرت را اجرا کنید.' : 'این داده‌ها هنوز آماده نیست.');
            return $this->redirect(panel_path('/data'));
        }
        return $this->view('admin/data-temp-peak', [
            'title'  => 'دما و پیک',
            'active' => 'data',
            'tab'    => 'temp-peak',
            'points' => $points,
            'cities' => $cities,
            'r'      => $this->pearson(array_column($points, 0), array_column($points, 1)),
            'uploads' => $uploads,
        ]);
    }

    public function kind(string $kind): Response
    {
        if (!DatasetImport::isKind($kind)) {
            throw new HttpException(404, 'این بخش پیدا نشد.');
        }
        $data = [
            'provinces' => [],
            'selected'  => null,
            'cities'    => [],
            'city'      => '',
            'month'     => null,
            'months'    => [],
            'series'    => [],
            'compare'   => [],
            'hourly'    => [],
            'table'     => [],
            'model'     => null,
            'tempCities' => [],
            'unknown'   => [],
        ];
        try {
            $data['sources'] = Dataset::sourcesFor($kind);
            $data['uploads'] = Dataset::recent(20, $kind);
            match ($kind) {
                'peaks'   => $this->peaksData($data),
                'model'   => $this->modelData($data),
                default   => $this->placeData($kind, $data),
            };
        } catch (\Throwable $e) {
            Logger::warning('Data kind page: ' . $e->getMessage());
            Flash::error(can_edit() ? 'جدول‌های داده هنوز ساخته نشده‌اند. از تنظیمات مهاجرت را اجرا کنید.' : 'این داده‌ها هنوز آماده نیست.');
            return $this->redirect(panel_path('/data'));
        }
        return $this->view('admin/data-kind', $data + [
            'title'  => DatasetImport::LABELS[$kind],
            'active' => 'data',
            'tab'    => $kind,
            'kind'   => $kind,
        ]);
    }

    private function peaksData(array &$data): void
    {
        $table = NationalPeak::lastDays(90);
        $data['series'] = array_map(fn ($r) => [jdate('short', $r['day']), (float) $r['peak_mw'], jdate('long', $r['day'])], $table);
        $data['table'] = array_reverse($table);
    }

    private function modelData(array &$data): void
    {
        $data['table'] = LoadModel::history(100);
        $model = LoadForecast::active('national');
        $data['model'] = $model;
        if ($model === null) {
            return;
        }
        $data['unknown'] = LoadForecast::unknown($model);
        $daily = WeatherHourly::dailyMean(self::TEMP_CITIES);
        $data['tempCities'] = $daily['cities'];
        $rows = [];
        foreach ($this->peaks() as $day => $peak) {
            if (!isset($daily['days'][$day])) {
                continue;
            }
            $pred = LoadForecast::predict($model, (float) $daily['days'][$day], $day);
            if ($pred !== null) {
                $rows[] = [$day, $peak, $pred];
            }
        }
        $rows = array_slice($rows, -120);
        foreach ($rows as [$day, $peak, $pred]) {
            $data['series'][] = [jdate('short', $day), (float) $peak, jdate('long', $day)];
            $data['compare'][] = round($pred);
        }
    }

    private function placeData(string $kind, array &$data): void
    {
        $ids = $kind === 'weather' ? WeatherHourly::provinceIds() : ClimateNormal::provinceIds();
        foreach (County::allCached() as $c) {
            if (in_array((int) $c['id'], $ids, true)) {
                $data['provinces'][] = $c;
            }
        }
        $want = (string) $this->request->query('p', '');
        $selected = null;
        foreach ($data['provinces'] as $c) {
            if ($selected === null || $c['slug'] === $want) {
                $selected = $c;
            }
            if ($c['slug'] === $want) {
                break;
            }
        }
        $data['selected'] = $selected;
        if ($selected === null) {
            return;
        }
        $pid = (int) $selected['id'];
        $data['cities'] = $kind === 'weather' ? WeatherHourly::cities($pid) : ClimateNormal::cities($pid);
        $wantCity = (string) $this->request->query('city', '');
        $city = in_array($wantCity, $data['cities'], true) ? $wantCity : (string) ($data['cities'][0] ?? '');
        $data['city'] = $city;
        if ($kind === 'weather') {
            $table = WeatherHourly::lastDays($pid, 7, $city);
            $data['series'] = array_map(fn ($r) => [fa_digits(substr((string) $r['ts'], 11, 5)), (float) $r['temp_c'], jdate('long', $r['ts']) . '، ' . fa_digits(substr((string) $r['ts'], 11, 5))], $table);
            $data['table'] = array_reverse($table);
            return;
        }
        $table = ClimateNormal::forProvince($pid, $city);
        $data['table'] = $table;
        $monthly = array_values(array_filter($table, fn ($r) => $r['hour'] === null));
        if ($monthly === []) {
            $byMonth = [];
            foreach ($table as $r) {
                $byMonth[(int) $r['month']][] = (float) $r['temp_mean'];
            }
            foreach ($byMonth as $m => $vals) {
                $monthly[] = ['month' => $m, 'temp_mean' => array_sum($vals) / count($vals)];
            }
        }
        $data['series'] = array_map(fn ($r) => [DatasetImport::MONTHS[(int) $r['month']], (float) $r['temp_mean'], DatasetImport::MONTHS[(int) $r['month']]], $monthly);
        $months = array_values(array_unique(array_map(fn ($r) => (int) $r['month'], array_filter($table, fn ($r) => $r['hour'] !== null))));
        sort($months);
        $data['months'] = $months;
        if ($months !== []) {
            $wantMonth = (int) $this->request->query('m', 0);
            $month = in_array($wantMonth, $months, true) ? $wantMonth : $months[0];
            $data['month'] = $month;
            $hours = array_values(array_filter($table, fn ($r) => $r['hour'] !== null && (int) $r['month'] === $month));
            $data['hourly'] = array_map(fn ($r) => [fa_digits(sprintf('%02d', (int) $r['hour'])), (float) $r['temp_mean'], DatasetImport::MONTHS[$month] . '، ساعت ' . fa_digits(sprintf('%02d:00', (int) $r['hour']))], $hours);
        }
    }

    private function peaks(): array
    {
        $out = [];
        foreach (Database::query('SELECT day, peak_mw FROM national_peaks ORDER BY day')->fetchAll() as $r) {
            $out[(string) $r['day']] = (int) $r['peak_mw'];
        }
        return $out;
    }

    private function pearson(array $x, array $y): ?float
    {
        $n = count($x);
        if ($n < 3) {
            return null;
        }
        $mx = array_sum($x) / $n;
        $my = array_sum($y) / $n;
        $sxy = 0.0;
        $sxx = 0.0;
        $syy = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dx = $x[$i] - $mx;
            $dy = $y[$i] - $my;
            $sxy += $dx * $dy;
            $sxx += $dx * $dx;
            $syy += $dy * $dy;
        }
        return $sxx > 0 && $syy > 0 ? $sxy / sqrt($sxx * $syy) : null;
    }

    private function opts(array $meta): array
    {
        return ['format' => $meta['format'], 'tz' => $meta['tz']];
    }

    private function dir(): string
    {
        return BASE_PATH . '/storage/cache/imports';
    }

    private function load(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $tokens = (array) Session::get('data_imports', []);
        if (!isset($tokens[$token]) || (int) $tokens[$token] < time() - self::TTL) {
            return null;
        }
        $file = $this->dir() . '/' . $token . '.meta.json';
        $raw = is_file($file) ? @file_get_contents($file) : false;
        $meta = $raw === false ? null : json_decode($raw, true);
        if (!is_array($meta) || !DatasetImport::isKind((string) ($meta['kind'] ?? '')) || !in_array($meta['format'] ?? '', ['csv', 'json'], true)) {
            return null;
        }
        $meta['tz'] = ($meta['tz'] ?? '') === 'utc' ? 'utc' : 'tehran';
        $meta['path'] = $this->dir() . '/' . $token . '.' . $meta['format'];
        return is_file($meta['path']) ? $meta : null;
    }

    private function drop(string $token): void
    {
        foreach (['csv', 'json', 'meta.json'] as $ext) {
            @unlink($this->dir() . '/' . $token . '.' . $ext);
        }
        $tokens = (array) Session::get('data_imports', []);
        unset($tokens[$token]);
        Session::set('data_imports', $tokens);
    }

    private function sweep(): void
    {
        foreach (array_merge(glob($this->dir() . '/*.csv') ?: [], glob($this->dir() . '/*.json') ?: []) as $file) {
            if (filemtime($file) < time() - self::TTL) {
                @unlink($file);
            }
        }
    }
}

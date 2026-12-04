<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Logger;
use App\Models\Setting;

final class Assistant
{
    private const MAX_ROUNDS = 3;
    private const VERDICTS = ['go', 'wait', 'avoid', 'info'];

    private const ELEC_DEVICES = ['لباسشویی', 'لباس شویی', 'ماشین لباس', 'ظرفشویی', 'ظرف شویی', 'اتو', 'جاروبرقی', 'جارو برقی', 'کولر', 'بخاری برقی', 'شوفاژ برقی', 'هیتر', 'شارژ', 'ماکروویو', 'مایکروویو', 'سرخ کن', 'سرخ‌کن', 'آبگرمکن برقی', 'سشوار', 'کتری برقی', 'پلوپز', 'خشک کن', 'خشک‌کن', 'یخچال', 'تلویزیون', 'کامپیوتر', 'لامپ'];
    private const GAS = ['بخاری', 'پکیج', 'آبگرمکن', 'اجاق', 'گاز', 'شومینه', 'حموم', 'حمام', 'دوش', 'شوفاژ'];
    private const AIR = ['هوا', 'آلودگی', 'آلوده', 'ماسک', 'بیرون', 'ورزش', 'پیاده', 'دویدن', 'پنجره', 'تنفس'];
    private const TIME = ['چه ساعتی', 'چه وقت', 'بهترین ساعت', 'بهترین زمان', 'ساعت چند', 'کدوم ساعت', 'کدام ساعت'];
    private const ALERT = ['هشدار', 'خاموشی', 'قطعی', 'قطع', 'جدول'];
    private const TEMP = ['دما', 'سرد', 'گرم', 'درجه', 'یخبندان', 'برف', 'بارون', 'باران'];
    private const NATIONAL = ['کشور', 'سراسری', 'کل ایران', 'پیک شبکه', 'مگاوات'];
    private const BILL = ['قبض', 'شناسه پرداخت', 'شناسهٔ پرداخت', 'شناسه قبض', 'شناسهٔ قبض'];
    private const FACTS = ['خلاصه', 'آمار', 'جزئیات', 'عددها', 'ارقام', 'وضعیت کامل', 'همه چیز', 'همه‌چیز'];
    private const SAVING = ['صرفه', 'اگه همه', 'اگر همه', 'چقدر کم', 'چه قدر کم', 'همراهی', 'مشارکت'];

    private AssistantTools $tools;

    public function __construct(?AssistantTools $tools = null)
    {
        $this->tools = $tools ?? new AssistantTools();
    }

    public static function configured(): bool
    {
        return self::setting('assistant_enabled', '1') === '1'
            && self::setting('llm_base_url') !== ''
            && self::setting('llm_api_key') !== ''
            && self::setting('llm_model') !== '';
    }

    public function answer(string $question, string $slug, ?array $home = null, array $history = []): array
    {
        $ids = [];
        $history = array_map(fn ($it) => is_array($it) ? ['role' => $it['role'] ?? '', 'text' => self::maskIds(self::clean((string) ($it['text'] ?? '')), $ids)] : $it, $history);
        $question = self::maskIds(self::clean($question), $ids);
        $this->tools->setIds($ids);
        $mentioned = $this->tools->findInText($question);
        if (!$this->tools->county($slug)) {
            $slug = $home['slug'] ?? (Locator::capital()['slug'] ?? $slug);
        }
        $slug = $mentioned ?? $slug;
        $own = $home !== null && $home['slug'] === $slug;
        $rules = $this->rules($question, $slug, $own);
        if (!self::configured()) {
            return $rules;
        }
        try {
            $agent = $this->agent($question, $slug, $rules, $home, self::history($history));
            if ($agent !== null) {
                return $agent;
            }
        } catch (\Throwable $e) {
            Logger::warning('assistant agent failed: ' . $e->getMessage());
        }
        return $rules;
    }

    public static function test(): array
    {
        $started = microtime(true);
        try {
            $data = self::chat([
                ['role' => 'system', 'content' => 'فقط بنویس: سلام'],
                ['role' => 'user', 'content' => 'سلام'],
            ], null, 8);
            $text = (string) ($data['choices'][0]['message']['content'] ?? '');
            return ['ok' => $text !== '', 'ms' => (int) round((microtime(true) - $started) * 1000), 'text' => mb_substr($text, 0, 60)];
        } catch (\Throwable $e) {
            return ['ok' => false, 'ms' => (int) round((microtime(true) - $started) * 1000), 'error' => mb_substr($e->getMessage(), 0, 120)];
        }
    }

    private function agent(string $question, string $slug, array $rules, ?array $home, array $history): ?array
    {
        $this->tools->resetCalled();
        $province = $this->tools->county($slug)['name'] ?? $slug;
        $messages = array_merge(
            [['role' => 'system', 'content' => self::systemPrompt($province, $home)]],
            $history,
            [['role' => 'user', 'content' => $question]]
        );
        $results = [];
        for ($round = 0; $round <= self::MAX_ROUNDS; $round++) {
            $data = self::chat($messages, $round < self::MAX_ROUNDS ? AssistantTools::schema() : null);
            $message = $data['choices'][0]['message'] ?? null;
            if (!is_array($message)) {
                return null;
            }
            $calls = $message['tool_calls'] ?? [];
            if (is_array($calls) && $calls !== []) {
                $messages[] = ['role' => 'assistant', 'content' => $message['content'] ?? null, 'tool_calls' => $calls];
                foreach ($calls as $call) {
                    $name = (string) ($call['function']['name'] ?? '');
                    $args = json_decode((string) ($call['function']['arguments'] ?? '{}'), true);
                    $result = $this->tools->call($name, is_array($args) ? $args : []);
                    $results[$name] = $result;
                    $messages[] = [
                        'role'         => 'tool',
                        'tool_call_id' => (string) ($call['id'] ?? $name),
                        'content'      => json_encode($result, JSON_UNESCAPED_UNICODE),
                    ];
                }
                continue;
            }
            $text = trim((string) ($message['content'] ?? ''));
            if ($text === '') {
                return null;
            }
            $marked = preg_match('/\[facts\]/i', $text) === 1;
            $text = trim(preg_replace('/\s*\[facts\]\s*/i', ' ', $text) ?? $text);
            $text = preg_replace('/\bID\d{1,2}\b/', 'شناسه', $text) ?? $text;
            [$verdict, $text] = self::verdictOf($text, $rules['verdict']);
            $show = $marked || isset($results['bill']) || self::wantsFacts($question);
            $facts = $show ? ($results !== [] ? $this->factsFrom($results, $slug) : $this->factsFrom(['status' => $this->tools->status($slug)], $slug)) : [];
            return [
                'ok'      => true,
                'answer'  => self::tidy($text),
                'verdict' => $verdict,
                'intent'  => $rules['intent'],
                'facts'   => $facts,
                'mode'    => 'agent',
                'county'  => ['slug' => $slug, 'name' => $province],
                'tools'   => $this->tools->called(),
                'link'    => self::billLink($results),
            ];
        }
        return null;
    }

    private static function chat(array $messages, ?array $tools, int $maxTokens = 400): array
    {
        $payload = [
            'model'       => self::setting('llm_model'),
            'messages'    => $messages,
            'temperature' => 0.2,
            'max_tokens'  => $maxTokens,
        ];
        if ($tools !== null) {
            $payload['tools'] = $tools;
            $payload['tool_choice'] = 'auto';
        }
        $url = rtrim(self::setting('llm_base_url'), '/') . '/chat/completions';
        $timeout = max(5, min(60, (int) self::setting('llm_timeout', '20')));
        return HttpClient::postJson($url, $payload, $timeout, ['Authorization: Bearer ' . self::setting('llm_api_key')]);
    }

    private static function history(array $items): array
    {
        $out = [];
        foreach (array_slice($items, -6) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $role = ($it['role'] ?? '') === 'user' ? 'user' : 'assistant';
            $text = self::clean((string) ($it['text'] ?? ''));
            if ($text !== '') {
                $out[] = ['role' => $role, 'content' => $text];
            }
        }
        return $out;
    }

    private static function systemPrompt(string $province, ?array $home): string
    {
        $where = $home !== null
            ? 'موقعیت ثبت‌شدهٔ کاربر: ' . ($home['city'] !== '' && $home['city'] !== $home['province'] ? 'شهر ' . $home['city'] . '، ' : '') . 'استان ' . $home['province'] . ($home['source'] === 'gps' ? ' (از GPS).' : ($home['source'] === 'default' ? ' (پیش‌فرض، موقعیت دقیق نامعلوم).' : '.'))
            : 'موقعیت کاربر نامعلوم است.';
        return implode("\n", [
            'تو دستیار پرتو هستی؛ به مردم ایران کمک می‌کنی مصرف برق و گاز را با وضعیت شبکه هماهنگ کنند.',
            $where . ' این فقط زمینه است: اسم شهر یا استان کاربر را در جواب تکرار نکن، مگر خودش پرسیده باشد یا دربارهٔ جای دیگری حرف بزند.',
            'استانی که این سؤال دربارهٔ آن است: ' . $province . '. اگر کاربر از شهر یا استان دیگری گفت، همان را با ابزارها بررسی کن و اسمش را بیاور.',
            'همیشه قبل از جواب، ابزار لازم را صدا بزن (برای «الان»: status، برای «کی» و ساعت: forecast).',
            'جواب فارسی محاوره‌ای و مؤدب، حداکثر سه جملهٔ کوتاه، بدون فهرست، بدون علامت‌گذاری markdown.',
            'جملهٔ اول جواب مستقیم همان چیزی است که پرسیده شده. اگر پرسید «الان …؟» بگو الان مناسب است یا نه. اگر پرسید «کی …؟» یا ساعت خواست، یک بازهٔ ساعتی مشخص از forecast بگو، مثل «امروز از ۱۰ تا ۱۳». جوابِ «کی» هرگز فقط «آره» نیست. بعد دلیل را با یک عدد از ابزارها بگو.',
            'هیچ عددی که از ابزار نیامده نگو (مثل وات وسایل یا قیمت). عدد برآوردی را با کلمهٔ «برآورد» بگو.',
            'اگر داده‌ای نبود، صادقانه بگو در دسترس نیست. سؤال بی‌ربط به برق، گاز، هوا و مصرف را مؤدبانه به این موضوع‌ها برگردان.',
            'اگر پیام دربارهٔ قبض بود، ابزار bill را با برچسب شناسه‌ها (مثل ID1 و ID2) صدا بزن. شناسه‌ها و برچسب‌ها را هرگز در جواب ننویس. شناسهٔ پرداخت اختیاری است و فقط برای مبلغ و دوره لازم است. پرتو پولی نمی‌گیرد؛ پرداخت فقط در سامانهٔ رسمی است و برای قبض برق «برق من».',
            'زیر جواب به‌طور پیش‌فرض کارت عددی نشان داده نمی‌شود. فقط اگر کاربر خلاصه، آمار یا عددها را خواست، یا دیدن چند عدد کلیدی کنار جواب واقعاً کمک می‌کند، آخر جواب [facts] بنویس.',
            'اسم هیچ شخصی را نیاور. ارقام را فارسی بنویس.',
            'جواب را با یکی از این برچسب‌ها شروع کن و بعد یک فاصله: [go] یا [wait] یا [avoid] یا [info].',
        ]);
    }

    private static function verdictOf(string $text, string $fallback): array
    {
        if (preg_match('/^\s*\[(go|wait|avoid|info)\]\s*/i', $text, $m)) {
            return [strtolower($m[1]), substr($text, strlen($m[0]))];
        }
        $text = preg_replace('/\[(go|wait|avoid|info)\]/i', '', $text) ?? $text;
        return [in_array($fallback, self::VERDICTS, true) ? $fallback : 'info', $text];
    }

    private function rules(string $question, string $slug, bool $own = false): array
    {
        $intent = self::intent($question);
        if ($intent === 'bill') {
            return $this->billRules($question, $slug);
        }
        $status = $this->tools->call('status', ['slug' => $slug]);
        $province = $status['province'] ?? ($this->tools->county($slug)['name'] ?? $slug);
        $label = $own ? 'استانت' : $province;
        $results = ['status' => $status];
        $needsForecast = in_array($intent, ['elec', 'time', 'temp', 'status'], true);
        if ($needsForecast) {
            $results['forecast'] = $this->tools->call('forecast', ['slug' => $slug]);
        }
        if ($intent === 'national') {
            $results['national'] = $this->tools->call('national', []);
        }
        if ($intent === 'saving') {
            $results['scenario'] = $this->tools->call('scenario', ['slug' => $slug, 'participation' => self::percent($question)]);
        }

        if (!($status['ok'] ?? false)) {
            [$verdict, $text] = ['info', 'الان دادهٔ ' . $label . ' در دسترس نیست. چند دقیقه دیگه دوباره بپرس.'];
        } else {
            $status['province'] = $label;
            if (isset($results['scenario']['province'])) {
                $results['scenario']['province'] = $label;
            }
            [$verdict, $text] = match ($intent) {
                'elec'     => $this->elecAnswer($status, $results['forecast'] ?? null, $question),
                'gas'      => $this->gasAnswer($status),
                'air'      => $this->airAnswer($status),
                'time'     => $this->timeAnswer($status, $results['forecast'] ?? null),
                'alert'    => $this->alertAnswer($status),
                'temp'     => $this->tempAnswer($status, $results['forecast'] ?? null),
                'national' => $this->nationalAnswer($results['national'] ?? []),
                'saving'   => $this->savingAnswer($results['scenario'] ?? []),
                default    => $this->statusAnswer($status, $results['forecast'] ?? null),
            };
        }

        return [
            'ok'      => true,
            'answer'  => self::tidy($text),
            'verdict' => $verdict,
            'intent'  => $intent,
            'facts'   => self::wantsFacts($question) ? $this->factsFrom($results, $slug) : [],
            'mode'    => 'rules',
            'county'  => ['slug' => $slug, 'name' => $province],
            'tools'   => $this->tools->called(),
        ];
    }

    public static function intent(string $q): string
    {
        $has = fn (array $words) => array_filter($words, fn ($w) => mb_strpos($q, $w) !== false) !== [];
        $gasWord = preg_match('/(^|[\s،؟?.!])گاز($|[\s،؟?.!ی])/u', $q) === 1;
        return match (true) {
            $has(self::BILL) || preg_match('/\bID\d{1,2}\b/', $q) === 1 => 'bill',
            $has(self::SAVING)                                      => 'saving',
            $has(self::NATIONAL)                                    => 'national',
            $has(self::ALERT)                                       => 'alert',
            $has(['بخاری برقی', 'هیتر', 'آبگرمکن برقی', 'شوفاژ برقی']) => 'elec',
            $has(['برق']) && $gasWord                               => 'status',
            $gasWord || $has(self::GAS)                             => 'gas',
            $has(['آلودگی', 'آلوده', 'ماسک', 'کیفیت هوا'])           => 'air',
            $has(self::TIME) || preg_match('/(^|\s)کی($|[\s؟?])/u', $q) === 1 => 'time',
            $has(self::ELEC_DEVICES)                                => 'elec',
            $has(self::TEMP)                                        => 'temp',
            $has(self::AIR)                                         => 'air',
            default                                                 => 'status',
        };
    }

    private function billRules(string $question, string $slug): array
    {
        preg_match_all('/\bID\d{1,2}\b/', $question, $m);
        $refs = array_values(array_unique($m[0]));
        $results = [];
        if ($refs === []) {
            $text = 'شناسهٔ قبض رو بنویس تا بررسیش کنم. شناسهٔ پرداخت اختیاریه و فقط برای دیدن مبلغ و دوره لازمه.';
        } else {
            $r = $this->tools->call('bill', ['bill_id' => $refs[0], 'pay_id' => $refs[1] ?? '']);
            $results['bill'] = $r;
            if (!($r['ok'] ?? false)) {
                $text = $r['error'] . '. شناسه رو دوباره از روی قبض نگاه کن.';
            } else {
                $text = 'شناسهٔ قبض درسته و قبض ' . $r['type'] . ' است.';
                $text .= $r['amount'] !== null
                    ? ' مبلغش ' . number_format($r['amount']['toman']) . ' تومانه، دورهٔ ' . $r['amount']['period'] . ' سال ' . $r['amount']['year'] . '.'
                    : ' برای دیدن مبلغ، شناسهٔ پرداخت رو هم بفرست.';
                $text .= $r['is_power'] ? ' پرداختش در سامانهٔ رسمی «برق من» انجام می‌شه.' : ' پرداختش در سامانهٔ رسمی همان سازمان انجام می‌شه.';
            }
        }
        return [
            'ok'      => true,
            'answer'  => self::tidy($text),
            'verdict' => 'info',
            'intent'  => 'bill',
            'facts'   => $this->factsFrom($results, $slug),
            'mode'    => 'rules',
            'county'  => ['slug' => $slug, 'name' => $this->tools->county($slug)['name'] ?? $slug],
            'tools'   => $this->tools->called(),
            'link'    => self::billLink($results),
        ];
    }

    private function elecAnswer(array $s, ?array $f, string $q): array
    {
        $e = $s['electricity'];
        $p = $s['province'];
        $window = self::windowText($f);
        $inWindow = self::inWindow($f);
        $device = self::device($q);
        if ($s['alert'] !== null || in_array($e['level'], ['orange', 'red'], true)) {
            $tail = $window !== null ? ' بهترین زمان ساعت ' . $window . ' است.' : ' چند ساعت دیگه دوباره سر بزن.';
            return ['avoid', 'فعلاً نه. برق ' . $p . ' الان در وضعیت «' . $e['word'] . '» است و حدود ' . $e['ratio'] . '٪ ظرفیت درگیره (برآورد).' . $tail];
        }
        if ($e['level'] === 'green' && ($inWindow || $window === null)) {
            return ['go', 'آره، الان وقت خوبیه' . ($device ? ' برای ' . $device : '') . '. برق ' . $p . ' آرامه و حدود ' . $e['ratio'] . '٪ ظرفیت درگیره (برآورد).'];
        }
        if ($e['level'] === 'green') {
            return ['go', 'الان مشکلی نیست؛ برق ' . $p . ' حدود ' . $e['ratio'] . '٪ ظرفیت درگیره (برآورد). اگه عجله نداری، ساعت ' . $window . ' از همه بهتره.'];
        }
        return ['wait', 'اگه می‌تونی صبر کن. برق ' . $p . ' کمی شلوغه، حدود ' . $e['ratio'] . '٪ ظرفیت (برآورد).' . ($window !== null ? ' ساعت ' . $window . ' بهترین زمانه.' : '')];
    }

    private function gasAnswer(array $s): array
    {
        $g = $s['gas'];
        $p = $s['province'];
        $temp = $s['temperature'] !== null ? ' دمای بیرون الان ' . $s['temperature']['c'] . ' درجه است.' : '';
        return match ($g['level']) {
            'green'  => ['go', 'گاز ' . $p . ' الان وضعیت خوبی داره.' . $temp . ' با این حال اتاق‌های خالی رو گرم نکن.'],
            'yellow' => ['wait', 'گاز ' . $p . ' کمی تحت فشاره (برآورد).' . $temp . ' دمای خونه رو یه کم پایین‌تر از همیشه بذار و درز پنجره‌ها رو ببند.'],
            default  => ['avoid', 'گاز ' . $p . ' الان در وضعیت «' . $g['word'] . '» است (برآورد).' . $temp . ' فقط اتاقی که توش هستی رو گرم کن و آبگرمکن رو روی دمای کمتر بذار.'],
        };
    }

    private function airAnswer(array $s): array
    {
        $a = $s['air'];
        $p = $s['province'];
        if ($a === null) {
            return ['info', 'دادهٔ لحظه‌ای کیفیت هوای ' . $p . ' الان در دسترس نیست.'];
        }
        $head = 'شاخص کیفیت هوای ' . $p . ' الان ' . $a['us_aqi'] . ' است (Open-Meteo). ';
        return match ($a['level']) {
            'green'  => ['go', $head . 'هوا خوبه؛ بیرون رفتن و باز کردن پنجره مشکلی نداره.'],
            'yellow' => ['go', $head . 'برای بیشتر آدم‌ها مشکلی نیست، ولی افراد حساس فعالیت سنگین بیرون رو کم کنن.'],
            'orange' => ['wait', $head . 'برای سالمندها، بچه‌ها و بیماران قلبی و تنفسی ناسالمه؛ بیرون کمتر بمونن.'],
            default  => ['avoid', $head . 'هوا ناسالمه؛ بیرون رفتن رو کم کن و اگه لازمه ماسک بزن.'],
        };
    }

    private function timeAnswer(array $s, ?array $f): array
    {
        $window = self::windowText($f);
        $p = $s['province'];
        if ($window === null) {
            return ['info', 'پیش‌بینی ساعتی ' . $p . ' الان در دسترس نیست. وضعیت فعلی برق «' . $s['electricity']['word'] . '» است (برآورد).'];
        }
        $peak = $f['peak'] ?? null;
        $peakText = $peak !== null ? ' ساعت ' . $peak['text'] . ' شلوغ‌ترین زمانه؛ اون موقع وسایل پرمصرف رو روشن نکن.' : '';
        return [self::inWindow($f) ? 'go' : 'wait', 'بهترین زمان در ' . $p . ' ساعت ' . $window . ' است (برآورد).' . $peakText];
    }

    private function alertAnswer(array $s): array
    {
        $a = $s['alert'];
        if ($a === null) {
            return ['info', 'الان هشدار فعالی برای ' . $s['province'] . ' نیست. برق در وضعیت «' . $s['electricity']['word'] . '» است (برآورد).'];
        }
        $body = $a['body'] !== '' ? ' ' . mb_substr($a['body'], 0, 160) : '';
        return ['avoid', 'یه هشدار فعال برای ' . $a['where'] . ' هست: «' . $a['title'] . '».' . $body];
    }

    private function tempAnswer(array $s, ?array $f): array
    {
        $t = $s['temperature'];
        if ($t === null) {
            return ['info', 'دادهٔ لحظه‌ای دمای ' . $s['province'] . ' الان در دسترس نیست.'];
        }
        $range = ($f['ok'] ?? false) && $f['temp_min'] !== null ? ' در ۲۴ ساعت آینده بین ' . $f['temp_min'] . ' تا ' . $f['temp_max'] . ' درجه پیش‌بینی شده.' : '';
        return ['info', 'دمای ' . $s['province'] . ' الان ' . $t['c'] . ' درجه است (Open-Meteo).' . $range];
    }

    private function nationalAnswer(array $n): array
    {
        $peak = $n['peak'] ?? null;
        if ($peak === null) {
            return ['info', 'دادهٔ پیک شبکهٔ سراسری الان در دسترس نیست.'];
        }
        $support = (int) ($n['support_today'] ?? 0) > 0 ? ' امروز ' . $n['support_today'] . ' نفر در پرتو همراه شدن.' : '';
        return ['info', 'آخرین پیک شبکهٔ سراسری ' . $peak['day'] . ' حدود ' . number_format($peak['mw']) . ' مگاوات' . ($peak['time'] ? ' در ساعت ' . $peak['time'] : '') . ' بود (' . $peak['source'] . ').' . $support];
    }

    private function savingAnswer(array $r): array
    {
        if (!($r['ok'] ?? false)) {
            return ['info', 'الان برآورد صرفه‌جویی ممکن نیست.'];
        }
        return ['info', 'اگه ' . $r['participation'] . '٪ خانه‌های ' . $r['province'] . ' همراهی کنن، حدود ' . number_format($r['saving_mw']) . ' مگاوات از بار شبکه کم می‌شه (برآورد).'];
    }

    private function statusAnswer(array $s, ?array $f): array
    {
        $e = $s['electricity'];
        $parts = ['برق ' . $s['province'] . ' الان «' . $e['word'] . '» است، حدود ' . $e['ratio'] . '٪ ظرفیت (برآورد).'];
        if ($s['temperature'] !== null) {
            $parts[] = 'دما ' . $s['temperature']['c'] . ' درجه' . ($s['air'] !== null ? ' و هوا «' . $s['air']['word'] . '»' : '') . '.';
        }
        $window = self::windowText($f);
        if ($window !== null) {
            $parts[] = 'بهترین زمان مصرف ساعت ' . $window . '.';
        }
        $verdict = match ($e['level']) {
            'green'  => 'go',
            'yellow' => 'wait',
            default  => 'avoid',
        };
        return [$s['alert'] !== null ? 'avoid' : $verdict, implode(' ', $parts)];
    }

    private function factsFrom(array $results, string $slug): array
    {
        $facts = [];
        if (array_key_exists('bill', $results)) {
            $b = $results['bill'];
            if (!($b['ok'] ?? false)) {
                return [];
            }
            $facts[] = ['key' => 'bill', 'label' => 'نوع قبض', 'value' => (string) $b['type'], 'level' => null, 'source' => 'شناسهٔ قبض', 'estimate' => false];
            if ($b['amount'] !== null) {
                $facts[] = ['key' => 'amount', 'label' => 'مبلغ', 'value' => fa_number($b['amount']['toman']) . ' تومان', 'level' => null, 'source' => 'شناسهٔ پرداخت', 'estimate' => false];
                $facts[] = ['key' => 'period', 'label' => 'دوره', 'value' => fa_digits($b['amount']['period']) . ' / سال ' . fa_digits($b['amount']['year']), 'level' => null, 'source' => 'شناسهٔ پرداخت', 'estimate' => false];
            }
            return $facts;
        }
        $s = $results['status'] ?? null;
        if (!($s['ok'] ?? false) && isset($results['forecast'])) {
            $s = $this->tools->status($slug);
        }
        if ($s['ok'] ?? false) {
            $facts[] = ['key' => 'elec', 'label' => 'برق، ' . $s['electricity']['word'], 'value' => fa_digits($s['electricity']['ratio']) . '٪ ظرفیت', 'level' => $s['electricity']['level'], 'source' => 'برآورد', 'estimate' => true];
        }
        $f = $results['forecast'] ?? null;
        if (($f['ok'] ?? false) && $f['green'] !== null) {
            $facts[] = ['key' => 'green', 'label' => 'بازهٔ سبز', 'value' => $f['green']['text'], 'level' => $f['green']['level'], 'source' => 'برآورد', 'estimate' => true];
        }
        if (($s['ok'] ?? false) && $s['temperature'] !== null) {
            $facts[] = ['key' => 'temp', 'label' => 'دما', 'value' => fa_digits($s['temperature']['c']) . '°', 'level' => null, 'source' => 'Open-Meteo', 'estimate' => false];
        }
        if (($s['ok'] ?? false) && $s['air'] !== null) {
            $facts[] = ['key' => 'air', 'label' => 'هوا، ' . $s['air']['word'], 'value' => 'AQI ' . fa_digits($s['air']['us_aqi']), 'level' => $s['air']['level'], 'source' => 'Open-Meteo', 'estimate' => false];
        }
        $r = $results['scenario'] ?? null;
        if ($r['ok'] ?? false) {
            array_unshift($facts, ['key' => 'saving', 'label' => 'صرفه‌جویی', 'value' => fa_number($r['saving_mw']) . ' مگاوات', 'level' => null, 'source' => 'برآورد', 'estimate' => true]);
        }
        return array_slice($facts, 0, 4);
    }

    private static function windowText(?array $f): ?string
    {
        if (!($f['ok'] ?? false) || $f['green'] === null) {
            return null;
        }
        $from = (int) $f['green']['from'];
        $tomorrow = !self::inWindow($f) && $from < (int) $f['now_hour'];
        return $f['green']['text'] . ($tomorrow ? ' فردا' : '');
    }

    private static function inWindow(?array $f): bool
    {
        if (!($f['ok'] ?? false) || $f['green'] === null) {
            return false;
        }
        $h = (int) $f['now_hour'];
        $from = (int) $f['green']['from'];
        $to = (int) $f['green']['to'];
        return $from <= $to ? ($h >= $from && $h < $to) : ($h >= $from || $h < $to);
    }

    private static function device(string $q): ?string
    {
        $q = str_replace('‌', ' ', $q);
        foreach (['لباسشویی' => 'لباسشویی', 'لباس شویی' => 'لباسشویی', 'ظرفشویی' => 'ظرفشویی', 'ظرف شویی' => 'ظرفشویی', 'اتو' => 'اتو کردن', 'جاروبرقی' => 'جاروبرقی', 'جارو برقی' => 'جاروبرقی', 'کولر' => 'کولر', 'بخاری برقی' => 'بخاری برقی', 'سشوار' => 'سشوار', 'پلوپز' => 'پلوپز', 'ماکروویو' => 'ماکروویو', 'شارژ' => 'شارژ'] as $word => $label) {
            if (mb_strpos($q, $word) !== false) {
                return $label;
            }
        }
        return null;
    }

    private static function percent(string $q): int
    {
        $q = strtr($q, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        return preg_match('/(\d{1,3})\s*(%|٪|درصد)/u', $q, $m) ? max(1, min(100, (int) $m[1])) : 10;
    }

    private static function billLink(array $results): ?array
    {
        $b = $results['bill'] ?? null;
        return ($b['ok'] ?? false) && ($b['pay_url'] ?? null) !== null ? ['href' => $b['pay_url'], 'label' => 'پرداخت در برق من'] : null;
    }

    public static function wantsFacts(string $q): bool
    {
        foreach (self::FACTS as $w) {
            if (mb_strpos($q, $w) !== false) {
                return true;
            }
        }
        return false;
    }

    public static function maskIds(string $text, ?array &$map = null): string
    {
        $map ??= [];
        $out = preg_replace_callback('/[0-9۰-۹٠-٩](?:[0-9۰-۹٠-٩\-]|\s(?=[0-9۰-۹٠-٩])){4,24}[0-9۰-۹٠-٩]/u', function (array $m) use (&$map) {
            $d = BillCheck::digits($m[0]);
            if (!ctype_digit($d) || strlen($d) < 6 || strlen($d) > 13) {
                return $m[0];
            }
            $key = array_search($d, $map, true);
            if ($key === false) {
                $key = 'ID' . (count($map) + 1);
                $map[$key] = $d;
            }
            return $key;
        }, $text);
        return $out ?? $text;
    }

    public static function clean(string $q): string
    {
        $q = str_replace(['ي', 'ك', "\r"], ['ی', 'ک', ''], $q);
        $q = preg_replace('/\s+/u', ' ', $q) ?? $q;
        return trim(mb_substr($q, 0, 300));
    }

    private static function tidy(string $text): string
    {
        $text = preg_replace('/[*_#`>]+/u', '', $text) ?? $text;
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        return str_replace([',', '%'], ['٬', '٪'], fa_digits(trim(mb_substr($text, 0, 700))));
    }

    private static function setting(string $key, string $default = ''): string
    {
        try {
            return (string) Setting::value($key, $default);
        } catch (\Throwable) {
            return $default;
        }
    }
}

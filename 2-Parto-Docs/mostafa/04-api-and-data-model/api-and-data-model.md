# مرجع API و مدل داده

> مسیرهای عمومی، API، اتاق فرمان و قرارداد ماژول‌ها برای توسعه‌دهنده‌ها
>
> **نویسنده:** مصطفی شریعت (سرپرست فنی و توسعهٔ هسته) · **بخش:** گزارش فنی · مرجع توسعه · **تاریخ:** ۱۲ آذر ۱۴۰۵ · **نسخه:** ۱٫۰٫۰
>
> سایت: https://parto.moku.ir · سورس: https://github.com/moku-tm/parto

## قواعد کلی

- همهٔ پاسخ‌های API JSON هستند و کلید `ok` دارند.
- درخواست‌های POST به توکن CSRF نیاز دارند: سرآیند `X-CSRF-Token` با مقدار `<meta name="csrf-token">`.
- slug استان فارسی است و فاصله‌ها با خط تیره جایگزین می‌شوند: `تهران`، `آذربایجان-شرقی`، `چهارمحال-و-بختیاری`.
- عدد برآوردی با `estimate: true` یا منبع `برآورد` و عدد واقعی با نام منبع می‌آید. کلیدها هرگز در پاسخ نیستند.
- مرورگر فقط با سرور پرتو و نقشهٔ نشان حرف می‌زند.

## API عمومی

| روش | مسیر | کاربرد |
|---|---|---|
| GET | `/api/ping` | سلامت سرویس و نسخه |
| GET | `/api/status` | وضعیت لحظه‌ای ۳۱ استان |
| GET | `/api/live` | کارت‌ها و نمودار آمار زنده |
| GET | `/api/impact` | دادهٔ کارت «اثر من» برای همین بازدیدکننده |
| GET | `/api/forecast/{slug}` | پیش‌بینی ۲۴ ساعتهٔ استان |
| GET | `/api/subregions/{slug}` | شهرستان‌های استان (پین) |
| POST | `/api/support` | ثبت «من همراهم» (CSRF) |
| POST | `/api/assistant` | پرسش از دستیار (CSRF، فقط کاربر واردشده) |
| POST | `/api/locate` | ثبت موقعیت GPS کاربر و تعیین استان |

### نمونه: `GET /api/ping`

```json
{"ok":true,"app":"parto","version":"1.0.0","time":"Thu 2026-12-03 5:37 PM (UTC+03:30)"}
```

### نمونه: `GET /api/status`

```json
{"ok":true,"counties":[{"slug":"البرز","name":"البرز",
  "electricity":{"level":"yellow","load_mw":1435.7,"capacity_mw":1633.6},
  "gas":{"level":"yellow","pressure_index":78.4},
  "air":{"level":"yellow","us_aqi":64,"live":true},
  "temperature":{"c":4.7,"live":true},
  "estimate":true,"alert":null}]}
```

### نمونه: `GET /api/forecast/تهران`

```json
{"ok":true,"slug":"تهران","name":"تهران","capacity":8116,
 "from":{"jalali":"۱۲ آذر ۱۴۰۵","miladi":"۳ دسامبر ۲۰۲۶","hour":"۱۷:۰۰"},
 "hours":[{"hour":17,"label":"اکنون","temp":7.2,"sky":"ابری","aqi":154,
           "aqi_level":"red","load":7232,"ratio":89,"level":"yellow"}],
 "green":{"from":11,"to":15,"hours":4,"level":"green","from_text":"۱۱:۰۰","to_text":"۱۵:۰۰"},
 "peak":{"hour":19,"ratio":90,"level":"yellow","text":"۱۹:۰۰"},
 "sources":{"temp":{"name":"Open-Meteo"},"aqi":{"name":"Open-Meteo"},"load":{"name":"برآورد","estimate":true}}}
```

### `POST /api/assistant`

ورودی (form-data): `question` (۲ تا ۳۰۰ نویسه)، `slug` (اختیاری؛ پیش‌فرض استان کاربر)، `history` (JSON آرایهٔ پیام‌های قبلی).

خروجی: `answer`، `verdict` (`go`، `wait`، `avoid`، `info`)، `facts` (حداکثر ۴ چیپ با `label`، `value`، `source`، `estimate`)، `mode` (`agent` یا `rules`)، `county`.

| کد | معنی |
|---|---|
| 401 | مهمان؛ دستیار فقط برای کاربر واردشده |
| 422 | سؤال کوتاه |
| 429 | بیش از ۱۵ پرسش در ۱۰ دقیقه |
| 503 | جواب ساخته نشد |

## صفحه‌های عمومی

| مسیر | صفحه |
|---|---|
| `/` | خانه (استان کاربر) |
| `/county/{slug}?tab=` | استان؛ تب‌ها: `elec`، `gas`، `air`، `towns`، `alerts` |
| `/alerts` | هشدارها |
| `/support` | «من همراهم» و کارت اثر |
| `/survey` | نظرسنجی |
| `/assistant` | دستیار |
| `/bill` | بررسی قبض (فقط در مرورگر) |
| `/live` | آمار زنده |
| `/offline`، `/login`، `/register` | آفلاین، ورود، ثبت نام |
| `/robots.txt`، `/sitemap.xml`، `/sw.js`، `/manifest.webmanifest` | انتشار و PWA |

## مسیرهای اتاق فرمان (`/admin`، نیاز به نقش مدیر)

| گروه | مسیرها |
|---|---|
| نمای کلی و نقشه | `/admin`، `/admin/map` |
| شبیه‌ساز | `GET /admin/simulator`، `POST /admin/simulator/run` |
| هشدار | `GET/POST /admin/alerts`، `POST /admin/alerts/{id}/end` |
| کاربران | `/admin/users`، `/admin/users/export` |
| گزارش | `/admin/reports`، `/admin/reports/export` |
| دستیار | `/admin/assistant`، `/admin/assistant/export` |
| داده‌ها | `/admin/data`، `/admin/data/{kind}`، `/admin/data/temp-peak`، `POST /admin/data/upload`، پیش‌نمایش، ثبت، لغو، `POST /admin/data/model/{id}/activate` |
| تنظیمات | `/admin/settings` و POST برای `keys`، `assistant`، `assistant/test`، `grid`، `grid/import`، `shapes`، `refresh`، `subregions`، `cache`، `live`، `migrate`، `reset` |

## مدل داده (خلاصه)

| جدول | ستون‌های مهم |
|---|---|
| `counties` | `slug`، `neshan_id`، `name_fa`، `lat`، `lng`، `population`، `synced_at` |
| `subregions` | `province_id`، `neshan_id`، `slug`، `name_fa`، `lat`، `lng`، `population` |
| `national_peaks` | `day`، `peak_mw`، `peak_time`، `day_peak_mw`، `day_peak_time`، `source`، `dataset_id` |
| `alerts` | `county_id` (خالی یعنی کشوری)، `level`، `title`، `body`، `starts_at`، `ends_at`، `created_by` |
| `support_clicks` / `support_taps` | هشدار، استان، `visitor_hash`، زمان |
| `assistant_logs` | `visitor_hash`، `county_slug`، `question` (شناسه‌ها ماسک‌شده)، `intent`، `answer`، `verdict`، `mode`، `tools` (JSON)، `latency_ms` |
| `user_locations` | `user_id`، `province_id`، `city`، `source` (gps یا ip)، `lat`، `lng`، `located_at` |
| `weather_hourly` / `climate_normals` | شهر، زمان یا ماه و ساعت، دما |
| `load_models` | دامنه، `coefficients`، `metrics`، `base_temp`، `is_active` |
| `settings` | کلید و مقدار (کلیدهای حساس ماسک‌شده در رابط) |

## قرارداد ماژول

هر ماژول پوشه‌ای در `modules/<name>/` است و `module.php` آن آرایه‌ای با `name`، `table_prefix`، `menu` و `routes` برمی‌گرداند. ماژول‌ها خودکار بارگذاری می‌شوند، آیتم‌های منو در سایدبار اتاق فرمان ظاهر می‌شوند و مهاجرت‌های ماژول در `modules/<name>/migrations/` با همان قواعد افزایشی اجرا می‌شوند. فرم‌های POST باید `csrf_field()` و میان‌افزار `csrf` داشته باشند.

## توکن‌ها و کلاس‌های رابط

- رنگ‌ها: `assets/css/tokens.css` (پالت برند و سطح‌ها) و `assets/css/ui.css` (پوستهٔ رابط، روشن و تیره).
- فاصله‌ها `--u1` تا `--u16` روی شبکهٔ ۴ پیکسلی؛ گردی‌ها `--ur-xs` تا `--ur-full`.
- آیکون: `icon('ti-bolt')` یا `hi('bolt')` از `assets/icons/icons.svg`.
- لوگوتایپ: `partial('wordmark')`.

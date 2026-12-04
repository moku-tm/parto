# گزارش فنی پرتو

> معماری، جریان داده، امنیت، کارایی و تصمیم‌های فنی نسخهٔ ۱٫۰٫۰
>
> **نویسنده:** مصطفی شریعت (سرپرست فنی و توسعهٔ هسته) · **بخش:** گزارش فنی · **تاریخ:** ۱۲ آذر ۱۴۰۵ · **نسخه:** ۱٫۰٫۰
>
> سایت: https://parto.moku.ir · سورس: https://github.com/moku-tm/parto

## خلاصهٔ اجرایی

پرتو یک وب‌اپ PHP 8 بدون فریمورک است که روی هاست اشتراکی cPanel اجرا می‌شود. داده‌ها فقط سمت سرور از منبع‌های بیرونی (نشان، Open-Meteo، igmc.ir، Wikidata) گرفته و کش می‌شوند و مرورگر جز نقشهٔ نشان به هیچ سرویس بیرونی درخواست نمی‌زند. رابط کاربر یک PWA فارسی و راست‌به‌چپ با ناوبری SPA است و اتاق فرمان با همان پوسته ساخته شده.

<div class="kpis">
<div class="kpi"><b>~۲۰٬۵۰۰</b><span>خط کد PHP، JS و CSS خود پروژه</span></div>
<div class="kpi"><b>۶۲</b><span>مسیر HTTP (صفحه، API، اتاق فرمان)</span></div>
<div class="kpi"><b>۱۲</b><span>مهاجرت افزایشی پایگاه داده</span></div>
<div class="kpi"><b>۲۳</b><span>جدول</span></div>
</div>

## پشتهٔ فناوری

| لایه | انتخاب | چرا |
|---|---|---|
| زبان سرور | PHP 8.0+ (`declare(strict_types=1)`) | روی هر هاست cPanel ایرانی هست؛ بدون Composer |
| پایگاه داده | MySQL / MariaDB با PDO | فقط prepared statement |
| معماری | MVC اختصاصی + سیستم ماژول | سبک، قابل فهم، بدون وابستگی |
| کش | FileStore یا APCu، با برچسب (Tagged) و `Fresh` برای stale-while-revalidate | هاست اشتراکی، بدون Redis |
| رابط | HTML سمت سرور + JS خالص، ناوبری SPA | سریع روی گوشی ضعیف، بدون build |
| نقشه | MapLibre (SDK نشان)، محلی | سبک پیش‌فرض نشان، پین DOM |
| فونت | دستخط (Dastkhat Round) ۱٫۲۲۰، محلی | فارسی خوانا، ارقام فارسی با `ss01` |
| آیکون | Tabler، Remix، Hugeicons در یک اسپرایت SVG | یک درخواست، بدون فونت آیکون |
| PWA | Manifest + Service Worker با کش نسخه‌دار | نصب روی گوشی، صفحهٔ آفلاین |

## معماری

```
index.php ──► App::boot ──► Router ──► Middleware (auth, admin, guest, csrf)
                                  │
              ┌───────────────────┼─────────────────────────┐
         PublicController   ApiController   AdminController / DataController
              │                   │                   │
              └──────────► Services ◄─────────────────┘
                 Snapshot · Dashboard · Forecast · Levels · Scenario
                 Assistant · AssistantTools · LiveStats · Report · ReportWriter
                 Impact · Locator · Subregions · DatasetImport · LoadForecast
                              │
                 Sources/ (server-side, cached)
                 NeshanRegion · OpenMeteoWeather · OpenMeteoAir · IgmcGrid
                              │
                      Models (PDO, prepared) ──► MySQL
```

### پوشه‌ها

| مسیر | کاربرد |
|---|---|
| `app/Core` | روتر، ویو، پایگاه داده، مدل، سشن، CSRF، کش، ماژول، Migrator، RateLimiter، Logger |
| `app/Controllers` | Public، Api، Admin، Data، Auth، Pwa |
| `app/Services` | منطق دامنه و منبع‌های داده |
| `app/Models` | ۱۸ مدل جدول |
| `app/Views` | layouts، public، admin، auth، partials، components |
| `app/migrations` | `001_init` تا `012_data_shape` |
| `assets` | CSS، JS، فونت، آیکون، تصویر، vendor (نشان) |
| `cron/fetch_live.php` | تازه‌سازی منبع‌ها هر ۱۵ دقیقه (فقط CLI) |
| `_tools/install.php` | نصب‌کنندهٔ پایگاه داده (`/install`) |
| `modules/` | ماژول‌های افزودنی با `module.php` |

## جریان داده

<div class="cards">
<div class="card"><h4>۱. استان‌ها</h4><p>NeshanRegion با کلید سرویس، استان‌ها و geometry را از API تقسیمات نشان می‌گیرد؛ جمعیت از Wikidata. شهرستان‌ها تنبل و فقط با نام و نقطهٔ مرکز در جدول جدای <code>subregions</code>.</p></div>
<div class="card"><h4>۲. دما و هوا</h4><p>OpenMeteoWeather (۲۴ ساعت گذشته و ۴۸ ساعت آینده) و OpenMeteoAir (us_aqi) با یک درخواست چندمختصاتی سمت سرور، کش ۳۰ دقیقه.</p></div>
<div class="card"><h4>۳. پیک کشور</h4><p>IgmcGrid از جدول <code>national_peaks</code> که با CSV رسمی igmc.ir (منبع و تاریخ دریافت اجباری) یا فرم دستی پر می‌شود.</p></div>
<div class="card"><h4>۴. Snapshot</h4><p>برای هر استان: بار و ظرفیت برآوردی، سطح برق، شاخص گاز، دما، AQI و هشدار فعال؛ با Levels به سبز، زرد، نارنجی و قرمز.</p></div>
</div>

### برآورد بار استان

بار هر استان = پیک کشور × منحنی ساعتی (۲۴ ضریب، اوج ساعت ۱۸) × سهم جمعیت × ضریب دما × نوسان کوچک قطعی.
ضریب دما = `1 + 0.018 × max(0, T − 22) + 0.006 × max(0, 12 − T)` با دمای واقعی Open-Meteo.

### آستانه‌های سطح

| شاخص | سبز | زرد | نارنجی | قرمز |
|---|---|---|---|---|
| برق (بار ÷ ظرفیت) | کمتر از ۸۰٪ | ۸۰ تا ۹۰٪ | ۹۰ تا ۹۷٪ | ۹۷٪ و بیشتر |
| گاز (شاخص فشار) | ۸۵ و بیشتر | ۷۲ تا ۸۵ | ۵۸ تا ۷۲ | کمتر از ۵۸ |
| هوا (US AQI) | تا ۵۰ | ۵۱ تا ۱۰۰ | ۱۰۱ تا ۱۵۰ | بیشتر از ۱۵۰ |

### پیش‌بینی ۲۴ ساعته و سبزترین بازه

Forecast برای هر ساعت از دمای پیش‌بینی Open-Meteo بار برآوردی و سطح را می‌سازد. «سبزترین بازه» بلندترین رشتهٔ ساعت‌ها در بهترین سطح است؛ از نسخهٔ ۱٫۰٫۰ اگر این رشته بیش از ۶ ساعت باشد، `Forecast::focus` چهار ساعتِ کم‌بارتر آن را، ترجیحاً بین ۷ صبح و ۱۱ شب، انتخاب می‌کند تا جواب کاربردی باشد («۱۱:۰۰ تا ۱۵:۰۰» به‌جای «۲۱:۰۰ تا ۱۷:۰۰»).

### مدل بار

اگر در بخش «داده‌ها» مدلی فعال باشد، `LoadForecast::predict` پیک را از ضریب‌های `intercept`، `temp`، `cdd`، `hdd`، `friday` و `holiday` می‌سازد. جزئیات در گزارش هوش مصنوعی (پرهام).

## رابط کاربر

<div class="shots">
<figure><img src="../../assets/img/home-d-light.jpg" alt=""><figcaption>خانه، روشن</figcaption></figure>
<figure><img src="../../assets/img/home-d-dark.jpg" alt=""><figcaption>خانه، تیره</figcaption></figure>
</div>

- **ناوبری SPA:** پیوندهای داخلی با fetch عوض می‌شوند، تاریخچه و دکمهٔ Back کار می‌کنند و سرور همان صفحه را مستقل هم می‌سازد (`?tab=` در صفحهٔ استان).
- **ریسپانسیو:** نقطه‌شکست‌های بالای ۱۳۲۰، ۸۶۰ و ۶۴۰ پیکسل؛ نوار پایین با `safe-area` در گوشی، سایدبار کشویی در دسکتاپ.
- **دسترس‌پذیری:** `focus-visible`، aria برای تب‌ها و گفتگو، اهداف لمسی ۴۴ پیکسل، `prefers-reduced-motion`.
- **فونت و لوگوتایپ:** دستخط با `font-display: swap` و preload؛ لوگوتایپ برداری با `currentColor` در سایدبار.

<div class="shots three">
<figure><img src="../../assets/img/home-m-light.jpg" alt=""><figcaption>گوشی، خانه</figcaption></figure>
<figure><img src="../../assets/img/county-m-dark.jpg" alt=""><figcaption>گوشی، استان، تیره</figcaption></figure>
<figure><img src="../../assets/img/assistant-m-light.jpg" alt=""><figcaption>گوشی، دستیار</figcaption></figure>
</div>

## اتاق فرمان

| صفحه | کار |
|---|---|
| `/admin` | نمای کلی کشور: بار و ظرفیت، پیک واقعی، همراهی امروز، ۳۱ استان |
| `/admin/map` | نقشهٔ اپراتور با نوار خلاصهٔ سطح‌ها و فهرست استان‌ها |
| `/admin/simulator` | سناریو: تغییر دما (۱۰− تا ۱۰+)، مشارکت (۰ تا ۳۰٪)، ساعت و محدوده؛ پیشنهاد هشدار |
| `/admin/alerts` | ساخت و پایان هشدار استانی یا کشوری با سطح، زمان شمسی و مدت |
| `/admin/users` | کاربران با خروجی CSV |
| `/admin/reports` | گزارش بازه، اطلاعیهٔ عمومی و گزارش مدیریتی خودکار، نسخهٔ چاپی و CSV |
| `/admin/assistant` | ۱۰۰ پرسش آخر دستیار، نیت، حکم، حالت و زمان پاسخ، خروجی CSV |
| `/admin/data` | بارگذاری CSV پیک IGMC، هواشناسی ساعتی، نرمال اقلیمی، مدل بار؛ نمودار دما و پیک |
| `/admin/settings` | کلیدها، دستیار، شبکه، شکل‌ها، تازه‌سازی، کش، اهداف آمار زنده، مهاجرت، ازنوسازی |
| `/live` | آمار زنده برای ارائه |

<div class="shots">
<figure><img src="../../assets/img/simulator-d-light.jpg" alt=""><figcaption>شبیه‌ساز بحران</figcaption></figure>
<figure><img src="../../assets/img/reports-d-light.jpg" alt=""><figcaption>گزارش‌ها</figcaption></figure>
</div>

## پایگاه داده

| جدول | محتوا |
|---|---|
| `counties`، `county_shapes`، `subregions` | ۳۱ استان، شکل ساده‌شده، شهرستان‌ها (فقط نقطه) |
| `grid_readings`، `gas_readings`، `national_peaks` | خوانش‌ها و پیک روزانهٔ کشور |
| `weather_cache`، `air_cache`، `weather_hourly`، `climate_normals` | کش و دادهٔ بارگذاری‌شده |
| `datasets`، `load_models` | سابقهٔ بارگذاری و مدل‌های بار |
| `alerts`، `support_clicks`، `support_taps` | هشدار و همراهی |
| `surveys`، `survey_responses` | نظرسنجی |
| `assistant_logs` | لاگ دستیار بدون اطلاعات شخصی |
| `users`، `user_locations`، `page_views`، `settings`، `schema_migrations` | کاربر، موقعیت، بازدید، تنظیمات، مهاجرت |

قوانین مهاجرت: فقط `CREATE TABLE IF NOT EXISTS` و `ALTER TABLE … ADD`؛ Migrator دستورهای `DROP`، `TRUNCATE`، `RENAME`، `DELETE FROM`، `REPLACE` و `MODIFY/CHANGE` را رد می‌کند (با دو استثنای باریک برای ۰۱۲). اجرا خودکار در اولین درخواست پس از به‌روزرسانی، با قفل فایل.

## امنیت و حریم خصوصی

- **CSRF** روی همهٔ فرم‌ها و POSTهای API (`X-CSRF-Token`).
- **محدودیت نرخ:** دستیار ۱۵ درخواست در ۱۰ دقیقه برای هر IP و بازدیدکننده؛ ازنوسازی ۵ تلاش در ۱۵ دقیقه.
- **کلیدها** (نشان، مدل زبانی) فقط در جدول `settings`، ماسک‌شده در فرم، هرگز در کد، config یا پاسخ API.
- **بدون اطلاعات شخصی در همراهی:** شناسهٔ بازدیدکننده هش کوکی `parto_vid` است؛ نام، شماره و ایمیل ذخیره نمی‌شود.
- **شناسهٔ قبض** پیش از رفتن به مدل زبانی و پیش از لاگ با برچسب (`ID1`) جایگزین می‌شود؛ بررسی قبض در صفحهٔ `/bill` فقط در مرورگر است.
- **سرآیندها:** `X-Content-Type-Options`، `Referrer-Policy`، `X-Frame-Options`، `Permissions-Policy`؛ پوشه‌های `app`، `config`، `storage`، `cron`، `docs` و `_tools` از وب بسته‌اند.
- **نصب:** نصب‌کننده پس از نصب خودش را حذف می‌کند و `storage/install.lock` جلوی اجرای دوباره را می‌گیرد.

## کارایی

- کش برچسب‌دار با تازه‌سازی پس‌زمینه؛ صفحه هیچ‌وقت منتظر API بیرونی نمی‌ماند.
- نقشه‌ای که داخل تب پنهان است تا دیده نشود ساخته نمی‌شود.
- فایل‌های ایستا با `Cache-Control: immutable` و نسخهٔ `?v=` بر پایهٔ زمان تغییر.
- فونت متغیر یک‌فایلی (~۲۱۰ کیلوبایت) با preload؛ وزن‌های ثابت فقط برای مرورگرهای قدیمی.

## کیفیت و بازبینی

- هر نسخه: `php -l` روی همهٔ PHPها، `node --check` روی همهٔ JSهای غیر vendor، diff با نسخهٔ قبل، grep برای کامنت، رنگ قدیمی و آدرس بیرونی.
- قانون پروژه: بدون کامنت در کد (جز سربرگ مجوز کتابخانه‌ها)، بدون دادهٔ ساختگی، هیچ قابلیتی به اسم اعضای تیم.
- نسخهٔ ۱٫۰٫۰ روی PHP 8.4 و MariaDB با نصب از صفر (نصب‌کنندهٔ تک‌فایلی + `/install`) و به‌روزرسانی روی نصب موجود آزمایش شد.

## محدودیت‌های شناخته‌شده

<div class="warn"><p><b>بار استانی برآوردی است.</b> تا وقتی دادهٔ رسمی ساعتی استانی در دسترس نیست، بار و ظرفیت هر استان برآورد است و همه‌جا برچسب دارد.</p><p><b>جایگزین دما و هوا:</b> اگر Open-Meteo برای استانی جواب ندهد، Snapshot برای محاسبهٔ برآورد بار از دمای فصلی شبیه‌ساز استفاده می‌کند؛ این مقدار در رابط و دستیار «زنده» نمایش داده نمی‌شود (پرچم <code>temp_demo</code>/<code>aqi_demo</code>) و API آن را با <code>live: false</code> علامت می‌زند.</p><p><b>نقشه</b> بدون کلید وب نشان نمایش داده نمی‌شود.</p></div>

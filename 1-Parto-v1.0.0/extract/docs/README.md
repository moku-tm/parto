# پرتو (Parto)

وب‌اپ سراسری «آب‌وهوای انرژی»: وضعیت لحظه‌ای برق، گاز، دما و هوای ۳۱ استان ایران برای مردم (PWA)، با «اتاق فرمان» برای اپراتورها.

- سایت: https://parto.moku.ir
- سورس: https://github.com/moku-tm/parto
- نسخه: ۱.۰.۰ (نسخهٔ عمومی)

- PHP 8 خالص با MVC اختصاصی؛ بدون Composer، npm یا مرحلهٔ build
- MySQL با PDO و فقط prepared statement
- بدون هیچ درخواست بیرونی در مرورگر به‌جز نقشهٔ نشان (فونت، آیکن، CSS و JS همه محلی)
- رابط کاملاً فارسی و راست‌به‌چپ با ارقام فارسی و فونت دستخط

---

## نصب روی هاست خالی (روش پیشنهادی، تک‌فایلی)

1. در cPanel، از **MySQL Databases** یک پایگاه داده و یک کاربر بسازید و کاربر را با **ALL PRIVILEGES** به آن اضافه کنید.
2. فقط فایل `parto-installer.php` را در ریشهٔ دامنه یا ساب‌دامین (پوشهٔ خالی) آپلود کنید.
3. در مرورگر `https://your-domain/parto-installer.php` را باز کنید. نصب‌کننده نسخهٔ PHP، افزونه‌ها و دسترسی نوشتن را بررسی می‌کند.
4. «نصب پرتو» را بزنید. فایل‌ها باز می‌شوند، نصب‌کننده خودش را حذف می‌کند و به `/install` می‌رود.
5. اطلاعات پایگاه داده و حساب مدیر را وارد کنید. تنظیمات، جدول‌ها و حساب مدیر خودکار ساخته می‌شوند.
6. در اتاق فرمان، بخش تنظیمات: کلید سرویس و کلید وب نشان را وارد کنید و «دریافت استان‌ها از نشان» را بزنید. کلید مدل زبانی (اختیاری) هم همین‌جاست.
7. کران زیر را هر ۱۵ دقیقه اضافه کنید.

نسخهٔ PHP باید ۸٫۰ یا بالاتر باشد و افزونه‌های `pdo_mysql`، `mbstring`، `json` و `zip` (یا `phar`) فعال باشند؛ `curl` ترجیحاً.

## اجرا روی XAMPP (محلی)

1. فایل `parto-installer.php` را در یک پوشهٔ خالی مثل `C:\xampp\htdocs\parto` بگذارید (یا زیپ سورس را همان‌جا باز کنید).
2. در phpMyAdmin پایگاه دادهٔ `parto` با Collation `utf8mb4_unicode_ci` بسازید.
3. `http://localhost/parto/parto-installer.php` (یا با زیپ سورس، `http://localhost/parto/`) را باز کنید و مراحل را بروید. روی XAMPP معمولاً کاربر `root` و رمز خالی است.

> `mod_rewrite` باید در Apache روشن باشد.

## استقرار دستی با زیپ سورس

1. فایل `parto-v1.0.0.zip` را در File Manager داخل ریشهٔ ساب‌دامین آپلود و Extract کنید.
2. نشانی را باز کنید؛ خودکار به نصب‌کننده می‌روید. نصب‌کننده اتصال را آزمایش می‌کند، `config/config.local.php` را با کلید تصادفی می‌نویسد، جدول‌ها و حساب مدیر را می‌سازد و پس از نصب خودش را حذف می‌کند (`storage/install.lock` جلوی اجرای دوباره را می‌گیرد).

## کران

```
*/15 * * * * php /home/USER/sub.domain.ir/cron/fetch_live.php >/dev/null 2>&1
```

در بعضی هاست‌ها به‌جای `php` باید مسیر کامل مثل `/usr/local/bin/php` بنویسید. مسیر دقیق در «تنظیمات» اتاق فرمان هم نمایش داده می‌شود.

## فونت، آیکون و پالت

- **فونت:** دستخط (Dastkhat Round) نسخهٔ ۱.۲۲۰ در `assets/fonts/dastkhat/` همراه پروژه است: فایل متغیر ۱۰۰ تا ۹۰۰ و وزن‌های ثابت ۳۰۰، ۴۰۰، ۵۰۰، ۶۰۰، ۷۰۰ و ۸۰۰ برای مرورگرهای بدون پشتیبانی متغیر. تعریف‌ها در `assets/css/fonts.css`. ویژگی `ss01` ارقام لاتین را فارسی نشان می‌دهد و `.ltr` آن را برای ایمیل و شناسه خاموش می‌کند. دستخط بر پایهٔ وزیرمتن است و مجوز SIL OFL 1.1 دارد.
- **لوگوتایپ:** `app/Views/partials/wordmark.php` لوگوتایپ برداری پرتو را با `currentColor` می‌سازد و در سایدبار، منوی گوشی و آمار زنده استفاده می‌شود.
- **آیکون:** همهٔ آیکون‌ها در `assets/icons/icons.svg` هستند (Tabler با `ti-...`، Remix با `ri-...` و Hugeicons). در PHP از `icon('ti-bolt')` یا `hi('bolt')` استفاده کنید.
- **پالت:** همهٔ رنگ‌ها در `assets/css/tokens.css` و پوستهٔ رابط در `assets/css/ui.css`. رنگ چهار سطح در `--lv-green` تا `--lv-red`. JSها رنگ را با getComputedStyle از توکن‌ها می‌خوانند.
- **مجوزها:** در `docs/licenses/`: Dastkhat با OFL 1.1، Tabler Icons و Hugeicons با MIT و Remix Icon با Apache-2.0.

## به‌روزرسانی امن

هر نسخه یک zip کامل است (نه diff). کافی است روی همان پوشه Extract کنید و صفحه را تازه کنید.

این مسیرها **هرگز** داخل zip نیستند و دست نمی‌خورند:

- `config/config.local.php`
- محتوای `storage/` (لاگ، کش، فایل‌های قفل)
- محتوای `uploads/` و `public/uploads/`

پایگاه داده هرگز پاک نمی‌شود:

- هر تغییر جدول یک فایل شماره‌دار تازه در `app/migrations/` است (`003_xxx.sql`، `004_xxx.sql`، ...).
- فقط `CREATE TABLE IF NOT EXISTS` و `ALTER TABLE ... ADD COLUMN` مجاز است.
- دستورهای `DROP`، `TRUNCATE`، `RENAME`، `DELETE FROM`، `REPLACE` و `MODIFY/CHANGE COLUMN` را اجراکننده رد می‌کند.
- داده‌های اولیه با `INSERT IGNORE` ثبت می‌شوند و تکرار اجرا چیزی را دوباره نمی‌سازد یا بازنویسی نمی‌کند.
- جدول `schema_migrations` ثبت می‌کند کدام فایل اجرا شده است.
- مهاجرت‌ها در اولین درخواست بعد از به‌روزرسانی خودکار اجرا می‌شوند (با قفل فایل تا فقط یک‌بار اجرا شوند) و از دکمهٔ «اجرای مهاجرت‌ها» در «تنظیمات» هم قابل اجرا هستند.
- فایل مهاجرتی که یک‌بار اجرا شده را هرگز ویرایش نکنید؛ فایل تازه بسازید.

---

## ساختار پوشه‌ها

| مسیر | کاربرد |
|---|---|
| `index.php` | کنترلر جلویی؛ همهٔ درخواست‌ها از اینجا می‌گذرند |
| `app/Core` | هسته: روتر، ویو، دیتابیس، مدل، سشن، CSRF، کش، ماژول‌ها، مهاجرت، احراز هویت |
| `app/Controllers` | کنترلرهای عمومی، احراز هویت، اتاق فرمان، API و PWA |
| `app/Middleware` | `auth`، `admin`، `guest`، `csrf` |
| `app/Models` | مدل‌های جدول‌ها |
| `app/Services` | منبع داده، شبیه‌ساز شبکه، آب‌وهوا، کیفیت هوا |
| `app/Views` | قالب‌ها: `layouts`، `public`، `admin`، `auth`، `partials` |
| `app/migrations` | فایل‌های شماره‌دار SQL |
| `assets` | CSS، JS، فونت، آیکن، تصویر |
| `cron` | اسکریپت‌های کران (فقط CLI) |
| `modules` | ماژول‌های هم‌تیمی‌ها |
| `storage` | لاگ و کش (قابل نوشتن) |
| `_tools` | نصب‌کنندهٔ پایگاه داده (`/install`) |

پوشه‌های `app`، `config`، `storage`، `cron`، `docs`، `_tools` و `modules` مستقیم از وب در دسترس نیستند.

---

## قرارداد ماژول (برای هم‌تیمی‌ها)

هر ماژول یک پوشه در `modules/<name>/` است و فایل `module.php` آن یک آرایه برمی‌گرداند:

```php
<?php
use App\Core\Router;
use App\Core\View;

return [
    'name'         => 'energy',          // دقیقاً برابر نام پوشه؛ فقط a-z، 0-9 و _
    'table_prefix' => 'energy_',         // نام همهٔ جدول‌های ماژول با این شروع می‌شود
    'menu'         => [
        ['title' => 'انرژی', 'url' => '/admin/energy', 'icon' => 'bolt'],
    ],
    'routes'       => function (Router $router) {
        $router->group(['prefix' => '/admin/energy', 'middleware' => ['auth', 'admin']], function ($r) {
            $r->get('/', fn () => \App\Core\Response::html(
                View::render('module:energy/index', ['title' => 'انرژی', 'active' => 'module:energy'], 'admin')
            ));
        });
    },
];
```

- ماژول‌ها خودکار بارگذاری می‌شوند و آیتم‌های `menu` در نوار کناری اتاق فرمان ظاهر می‌شوند.
- `icon` نام یکی از نمادهای `assets/icons/icons.svg` است (مثلاً `ti-puzzle`).
- ویوها در `modules/<name>/views/*.php` و با `View::render('module:<name>/<view>')` رندر می‌شوند.
- جدول‌ها با مهاجرت در `modules/<name>/migrations/001_xxx.sql` ساخته می‌شوند (همان قواعد افزایشی؛ در `schema_migrations` با نام `<name>/001_xxx.sql` ثبت می‌شوند).
- از متغیرهای CSS هسته (`var(--primary)`، `var(--glass)`، `var(--grad-card-rtl)`، ...) و کامپوننت‌ها (`.card`، `.hero`، `.btn`، `.chip`، `.tile`، `.empty`، `.light`) استفاده کنید؛ CSS یا فونت بیرونی ممنوع است.
- فرم‌های POST باید `<?= csrf_field() ?>` و میان‌افزار `csrf` داشته باشند.
- برای غیرفعال کردن موقت یک ماژول، نام پوشه را با `_` شروع کنید.
- ماژولی که خطا داشته باشد نادیده گرفته و در `storage/logs` ثبت می‌شود؛ سایت از کار نمی‌افتد.

---

## API

| مسیر | خروجی |
|---|---|
| `GET /api/ping` | سلامت سرویس و نسخه |
| `GET /api/status` | وضعیت برق، گاز، هوا و دمای همهٔ استان‌ها |
| `GET /api/forecast/{slug}` | پیش‌بینی ۲۴ ساعتهٔ یک استان |
| `GET /api/subregions/{slug}` | شهرستان‌های یک استان برای پین‌های نقشه |
| `POST /api/assistant` | دستیار: ورودی `question` و `slug`؛ خروجی `answer`، `verdict` (go، wait، avoid، info)، `facts`، `mode` (agent یا rules) |

## دستیار هوش مصنوعی

- صفحهٔ `/assistant`؛ گزارش پرسش‌ها در `/admin/assistant` با خروجی CSV.
- حالت agent: هر سرویس سازگار با OpenAI Chat Completions با function calling. آدرس، مدل و کلید در «تنظیمات › دستیار هوش مصنوعی» ذخیره می‌شوند و فقط سمت سرور استفاده می‌شوند. ابزارها در `app/Services/AssistantTools.php`: status، forecast، subregions، national و scenario.
- حالت rules: اگر مدل تنظیم نشده باشد یا خطا بدهد، `app/Services/Assistant.php` با تشخیص نیت و همان ابزارها جواب می‌سازد.
- پرسش‌ها بدون هیچ اطلاعات هویتی در جدول `assistant_logs` ثبت می‌شوند (مهاجرت 009).

## داده‌ها

- برق و گاز فعلاً از `GridSimulator` می‌آیند و همه‌جا با برچسب «نمایشی» مشخص شده‌اند.
- فرمول بار: منحنی ملی × سهم جمعیت × ضریب دما.
- دما و AQI از Open-Meteo و فقط سمت سرور خوانده و در جدول‌های `weather_cache` و `air_cache` نگه داشته می‌شوند. اگر دادهٔ تازه (کمتر از ۳ ساعت) نباشد، مقدار شبیه‌سازی‌شده نمایش داده می‌شود.

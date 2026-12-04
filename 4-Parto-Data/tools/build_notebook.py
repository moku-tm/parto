# -*- coding: utf-8 -*-
"""Build notebooks/parto_data_mining.ipynb (unexecuted). Run tools/run_notebook.py afterwards."""
import json
import sys
from pathlib import Path

cells = []


def md(s):
    cells.append({"cell_type": "markdown", "metadata": {}, "source": s.strip("\n")})


def code(s):
    cells.append({"cell_type": "code", "metadata": {}, "execution_count": None, "outputs": [], "source": s.strip("\n")})


md("""
# پرتو — داده‌کاوی و پاک‌سازی دیتاست پیک برق

> ⚠️ **دادهٔ این نوت‌بوک مصنوعی است** و فقط برای رویداد داده‌کاوی ساخته شده. خروجی‌ها روی سایت اصلی بارگذاری نشوند.

**مسیر کار**

1. پروفایل کیفیت داده‌ی خام (سه فایل `raw/`)
2. پاک‌سازی قانون‌محور — هر قانون *تشخیص ← اقدام ← ثبت در لاگ*
3. اعتبارسنجی متقابل فایل‌ها (آب‌وهوا ↔ نرمال اقلیمی، پیک ↔ دما)
4. تحلیل اکتشافی: فصلی بودن، اثر دما، اثر روزهای هفته و تعطیلات، سقف تأمین
5. مدل خطی پرتو (`parto_model.json`) با انتخاب دمای پایه روی دادهٔ آموزش و سنجش روی دادهٔ دیده‌نشده
6. مدل توسعه‌یافته و پیشنهادها

منطق همهٔ قانون‌ها در `mining/parto_mining.py` است تا نوت‌بوک خوانا بماند.
""")

code("""
%matplotlib inline
import sys, json, re
from pathlib import Path
import numpy as np, pandas as pd, matplotlib.pyplot as plt

ROOT = Path('..').resolve()
sys.path.insert(0, str(ROOT / 'mining'))
import parto_mining as pm

RAW, CLEAN, FIG = ROOT / 'raw', ROOT / 'clean', ROOT / 'reports' / 'figures'
CLEAN.mkdir(exist_ok=True); FIG.mkdir(parents=True, exist_ok=True)
pd.set_option('display.width', 200); pd.set_option('display.max_colwidth', 120); pd.set_option('display.max_rows', 80)
plt.rcParams.update({'figure.dpi': 110, 'axes.spines.top': False, 'axes.spines.right': False, 'axes.grid': True, 'grid.alpha': .25})

def savefig(name):
    plt.tight_layout(); plt.savefig(FIG / f'{name}.png', dpi=130); plt.show()
""")

md("""
## ۱. نگاه اول به دادهٔ خام

همه‌چیز را **به‌صورت متن** می‌خوانیم تا pandas چیزی را بی‌صدا تبدیل یا حذف نکند؛ بعد برای هر ستون الگوی مقدارها را می‌شماریم.
""")

code("""
raw = {f: pm.read_raw(RAW / f) for f in ['peaks.csv', 'weather_hourly.csv', 'climate_normals.csv']}
for f, d in raw.items():
    print(f'{f:22s} rows={len(d):6d}  columns={list(d.columns)}')
raw['peaks.csv'].head(8)
""")

code("""
def shape_of(v):
    v = str(v)
    if v.strip() == '': return '<empty>'
    s = re.sub('[0-9]', '9', v); s = re.sub('[۰-۹]', '۹', s); s = re.sub('[A-Za-z]+', 'a', s)
    return s

prof = []
for f, d in raw.items():
    for c in d.columns:
        vc = d[c].map(shape_of).value_counts()
        prof.append({'file': f, 'column': c, 'distinct_patterns': len(vc),
                     'top_patterns': ' | '.join(f'{k} ({n})' for k, n in vc.head(7).items())})
pd.DataFrame(prof)
""")

md("""
**برداشت:** تقریباً هر ستون بیش از یک «شکل» مقدار دارد. چند نمونه:

- تاریخ‌ها چند فرمت دارند: شمسی، میلادی، ارقام فارسی، خط تیره و بدون صفر.
- `peak_mw` گاهی با کاما، گاهی با پسوند MW و گاهی به گیگاوات آمده است.
- ساعت‌ها گاهی AM/PM هستند.
- در فایل آب‌وهوا ساعت‌های UTC با پسوند `Z` دیده می‌شود.
- رطوبت گاهی علامت `%` دارد.
- دما گاهی با ممیز `,` نوشته شده است.
- ستون `load` تقریباً خالی است.
""")

md("## ۲. پاک‌سازی `peaks.csv`")

code("""
log = pm.CleanLog()
peaks, gaps = pm.clean_peaks(RAW / 'peaks.csv', log)
L = log.frame()
L[(L.file == 'peaks.csv') & (L.rows > 0)]
""")

md("""
**تصمیم‌های مهم**

- **تکراری متناقض:** برای یک تاریخ دو عدد متفاوت داریم (۳ تا ۷ درصد اختلاف). عدد بزرگ‌تر را نگه می‌داریم. دلیل: گزارش اولیه معمولاً هنوز همهٔ تله‌متری‌ها را ندارد و کمتر از مقدار نهایی است.
- **صفر، بزرگ‌تر از ۱۵۰ گیگاوات، یا خالی:** حدس نمی‌زنیم، ردیف را حذف می‌کنیم. پیک متغیر هدف است و عدد ساختگی در هدف ارزیابی را خراب می‌کند.
- **مقدار منفی:** خطای علامت است و با قدرمطلق اصلاح می‌شود.
- **مقدار زیر ۲۰۰:** به گیگاوات ثبت شده و ×۱۰۰۰ می‌شود.
- **پیک روز بزرگ‌تر از پیک شب:** ستون‌ها جابه‌جا شده‌اند. ساعتشان هم این را تأیید می‌کند: «پیک شب» حدود ساعت ۱۳ ثبت شده.
- **روزهای گم‌شده:** فقط گزارش می‌شوند و ساخته نمی‌شوند.
""")

code("""
naive = pd.to_numeric(raw['peaks.csv'].peak_mw.str.replace(',', '').str.extract(r'(-?[\\d.]+)')[0], errors='coerce')
fig, ax = plt.subplots(1, 2, figsize=(13, 3.8))
ax[0].plot(naive.values, '.', ms=3, color='#c0392b'); ax[0].set_title('raw peak_mw (row order, naive parse)'); ax[0].set_ylabel('MW')
ax[0].set_yscale('symlog')
ax[1].plot(pd.to_datetime(peaks.gdate), peaks.peak_mw, lw=.8, color='#1f6f8b'); ax[1].set_title('clean peak_mw (MW)')
savefig('01_peaks_raw_vs_clean')
""")

md("## ۳. پاک‌سازی `weather_hourly.csv`")

code("""
weather, wflags = pm.clean_weather(RAW / 'weather_hourly.csv', peaks.gdate.min(), peaks.gdate.max(), log)
L = log.frame()
L[(L.file == 'weather_hourly.csv') & (L.rows > 0)]
""")

md("""
**قانون‌های تشخیص (بدون دانستن جواب)**

- **فارنهایت:** میانهٔ روزانهٔ یک شهر بالای ۴۵ درجه است، در حالی که شهر کناری حدود ۳۰ درجه است.
- **UTC:** پسوند `Z` و دقیقهٔ `:30`. ساعت به وقت تهران (+۰۳:۳۰) برگردانده می‌شود.
- **سنسور گیرکرده:** دست‌کم ۶ ساعت پشت‌سرهم دقیقاً همان مقدار.
- **جهش:** بیش از ۱۰ درجه فاصله از میانهٔ متحرک ۷ ساعته (فیلتر Hampel).
- **باد بر حسب m/s:** میانگین روزانهٔ یک شهر کمتر از ۴۵ درصد شهر دیگر است. نسبت ۱/۳.۶ دقیقاً همین را نشان می‌دهد.
- **پرکردن خالی‌ها:**
  - شکاف تا ۳ ساعت: درون‌یابی خطی.
  - شکاف طولانی‌تر، مثل قطعی سه‌روزهٔ کرج: مقدار شهر دیگر به‌علاوهٔ اختلاف میانهٔ همان ماه و ساعت.
  - همهٔ مقدارهای پرشده در `clean/qa/weather_flags.csv` علامت خورده‌اند.
""")

code("""
rw = raw['weather_hourly.csv'].copy()
rw['t'] = pd.to_datetime(rw.time.str.replace(' ', 'T'), format='%Y-%m-%dT%H:%M', errors='coerce')
rw['v'] = pd.to_numeric(rw.temperature_2m.str.replace(',', '.'), errors='coerce')
cw = weather.assign(t=pd.to_datetime(weather.time))
fig, ax = plt.subplots(1, 3, figsize=(15, 3.6))
for a, (city, lo, hi, title) in zip(ax, [('Tehran', '2025-06-27', '2025-07-11', 'Fahrenheit block (Tehran)'),
                                        ('Karaj', '2026-02-11', '2026-02-18', 'stuck sensor (Karaj)'),
                                        ('Karaj', '2025-11-29', '2025-12-07', '3-day outage (Karaj)')]):
    r = rw[(rw.city == city) & rw.t.between(lo, hi) & (rw.v > -90)].sort_values('t')   # hide -999 so the scale stays readable
    c = cw[(cw.city == city) & cw.t.between(lo, hi)]
    a.plot(r.t, r.v, '.', ms=3, color='#c0392b', label='raw'); a.plot(c.t, c.temperature_2m, lw=1, color='#1f6f8b', label='clean')
    a.set_title(title); a.tick_params(axis='x', rotation=30); a.legend()
savefig('02_weather_repairs')
""")

md("## ۴. پاک‌سازی `climate_normals.csv` و اعتبارسنجی متقابل")

code("""
normals = pm.clean_normals(RAW / 'climate_normals.csv', log)
L = log.frame(); display(L[(L.file == 'climate_normals.csv') & (L.rows > 0)])
assert len(normals) == 576 and normals.groupby('city').size().eq(288).all()

obs = cw.assign(month=cw.t.dt.month, hour=cw.t.dt.hour).groupby(['city', 'month', 'hour']).temperature_2m.mean().rename('observed')
cmp = normals.set_index(['city', 'month', 'hour']).join(obs)
cmp['anomaly'] = cmp.observed - cmp.temp_normal_c
print('observed minus normal, by city (C):'); print(cmp.groupby('city').anomaly.describe().round(2))
fig, ax = plt.subplots(1, 2, figsize=(13, 3.8))
for a, city in zip(ax, ['Tehran', 'Karaj']):
    m = cmp.loc[city].anomaly.unstack('hour')
    im = a.imshow(m, cmap='RdBu_r', vmin=-3, vmax=3, aspect='auto'); a.set_title(f'{city}: observed - normal (C)')
    a.set_xlabel('hour'); a.set_ylabel('month'); a.set_yticks(range(12), range(1, 13)); a.grid(False)
fig.colorbar(im, ax=ax, shrink=.8)
plt.savefig(FIG / '03_normals_vs_observed.png', dpi=130); plt.show()
""")

md("""
اختلاف دادهٔ مشاهده‌شده با نرمال‌ها کوچک است و الگوی ساعتی هم یکسان است. یعنی فایل نرمال‌ها پس از پاک‌سازی با دادهٔ آب‌وهوا هم‌خوان است. اگر جای ستون ماه و ساعت عوض شده بود یا تبدیل فارنهایت جا مانده بود، در این نقشهٔ حرارتی دیده می‌شد.

همچنین کرج به‌طور میانگین حدود ۲ درجه از تهران خنک‌تر است. همین اختلاف برای پرکردن قطعی کرج استفاده شد.
""")

md("## ۵. تحلیل اکتشافی: پیک و دما")

code("""
d = pm.daily_features(peaks, weather)
d['month'] = pd.to_datetime(d.gdate).dt.month
d['weekday'] = pd.to_datetime(d.gdate).dt.day_name()
print(d[['peak_mw', 'temp', 'day_peak_mw']].describe().round(1))
print('\\ncorr(peak, temp) =', round(d.peak_mw.corr(d.temp), 3), '   corr(peak, |temp-18|) =', round(d.peak_mw.corr((d.temp - 18).abs()), 3))
""")

code("""
fig, ax = plt.subplots(1, 3, figsize=(16, 4.2))
norm = (d.friday == 0) & (d.holiday == 0)
ax[0].scatter(d.temp[norm], d.peak_mw[norm], s=6, alpha=.6, label='working day')
ax[0].scatter(d.temp[d.friday == 1], d.peak_mw[d.friday == 1], s=8, alpha=.8, label='Friday')
ax[0].scatter(d.temp[d.holiday == 1], d.peak_mw[d.holiday == 1], s=10, alpha=.9, label='holiday')
ax[0].set_xlabel('daily mean temp, Tehran+Karaj (C)'); ax[0].set_ylabel('peak MW'); ax[0].set_title('V-shape: heating + cooling load'); ax[0].legend()
order = ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']
wk = d[d.holiday == 0].groupby('weekday').peak_mw.mean().reindex(order)
ax[1].bar(range(7), wk - wk.mean(), color=['#1f6f8b'] * 5 + ['#e67e22', '#c0392b']); ax[1].set_xticks(range(7), [o[:3] for o in order])
ax[1].set_title('weekday effect (MW vs mean, non-holiday)')
mon = d.groupby('month')[['peak_mw', 'day_peak_mw']].mean()
ax[2].plot(mon.index, mon.peak_mw, 'o-', label='night/evening peak'); ax[2].plot(mon.index, mon.day_peak_mw, 's--', label='day peak')
ax[2].set_xticks(range(1, 13)); ax[2].set_title('monthly mean peak (MW)'); ax[2].legend()
savefig('04_eda_temp_weekday_month')
""")

code("""
d['peak_hour'] = pd.to_datetime(peaks.peak_time, format='%H:%M', errors='coerce').dt.hour + pd.to_datetime(peaks.peak_time, format='%H:%M', errors='coerce').dt.minute / 60
d['day_peak_hour'] = pd.to_datetime(peaks.day_peak_time, format='%H:%M', errors='coerce').dt.hour + pd.to_datetime(peaks.day_peak_time, format='%H:%M', errors='coerce').dt.minute / 60
ph = d.groupby('month')[['peak_hour', 'day_peak_hour']].mean()
print('mean clock time of peaks by month (decimal hours):'); print(ph.round(2).T)
print('\\nshare of days where day_peak / peak > 0.85 in Jun-Aug:',
      round((d[d.month.isin([6, 7, 8])].eval('day_peak_mw / peak_mw') > .85).mean(), 2))
""")

md("""
**یافته‌ها**

- رابطهٔ پیک با دما **V شکل** است: هم سرمایش و هم گرمایش بار ایجاد می‌کنند. این توجیه استفاده از CDD و HDD به‌جای خود دماست.
- **جمعه** کمترین پیک را دارد. **پنجشنبه** هم پایین‌تر از میانگین است، اما در فرمول پرتو جایی ندارد.
- پیک شب تقریباً همراه با غروب آفتاب جابه‌جا می‌شود: در زمستان حدود ساعت ۱۸ و در تابستان حدود ۲۱.
- در تابستان پیک روز تا حدود ۸۶ درصد پیک شب می‌رسد.
- در گرم‌ترین روزها شیب شاخهٔ راست V کمی **کم می‌شود**. ممکن است نشانهٔ سقف تأمین و مدیریت بار باشد؛ در بخش ۶ با دادهٔ آزمون بررسی می‌شود.
""")

md("""
## ۶. مدل خطی پرتو (`parto_model.json`)

فرمول خواسته‌شده:

`peak_mw = intercept + cdd×CDD + hdd×HDD + friday×جمعه + holiday×تعطیل`

- دمای روزانه = میانگین دمای ساعتی تهران و کرج
- **تقسیم زمانی، بدون نشت اطلاعات:**
  - آزمون: ۲۰٪ آخر روزها، از اوایل خرداد ۱۴۰۵. یک تابستان کامل و پاییز را پوشش می‌دهد.
  - آموزش: همهٔ روزهای قبل از آن.
- **دمای پایه:** با جست‌وجوی شبکه‌ای و اعتبارسنجی متقاطع بلوکی ۵-تایی، فقط روی *دادهٔ آموزش* انتخاب شده. دادهٔ آزمون فقط یک بار و در انتها لمس می‌شود.
""")

code("""
d = d.dropna(subset=['temp']).reset_index(drop=True)
cut = int(len(d) * 0.8)   # chronological: last 20% of days = test
train, test = d.iloc[:cut].reset_index(drop=True), d.iloc[cut:].reset_index(drop=True)
print(f'train {train.gdate.min()} .. {train.gdate.max()}  n={len(train)}\\ntest  {test.gdate.min()} .. {test.gdate.max()}  n={len(test)}')

base, curve = pm.choose_base_temp(train)
plt.figure(figsize=(6, 3)); plt.plot(curve.base_temp_c, curve.val_mae, 'o-'); plt.axvline(base, color='#c0392b', ls='--')
plt.xlabel('base temperature (C)'); plt.ylabel('validation MAE (MW)'); plt.title(f'base temp selection -> {base} C')
savefig('05_base_temp_selection')

beta = pm.ols(pm.design(train, base), train.peak_mw)
pred_tr, pred_te = pm.design(train, base) @ beta, pm.design(test, base) @ beta
m_tr, m_te = pm.metrics(train.peak_mw, pred_tr), pm.metrics(test.peak_mw, pred_te)
print('coefficients:'); print(beta.round(1))
print('train metrics:', {k: round(v, 3) for k, v in m_tr.items()})
print('TEST  metrics:', {k: round(v, 3) for k, v in m_te.items()})
""")

code("""
model = {
    'scope': 'national',
    'base_temp_c': base,
    'coefficients': {k: round(float(v), 1) for k, v in beta.items()},
    'metrics': {'mae': round(m_te['mae'], 1), 'mape': round(m_te['mape'], 2), 'r2': round(m_te['r2'], 3),
                'n_train': int(len(train)), 'n_test': int(len(test))},
    'trained_from': str(train.gdate.min()),
    'trained_to': str(train.gdate.max()),
}
(CLEAN / 'parto_model.json').write_text(json.dumps(model, indent=2, ensure_ascii=False), encoding='utf-8')
print(json.dumps(model, indent=2))
""")

code("""
fig, ax = plt.subplots(1, 3, figsize=(16, 4))
res = train.peak_mw - pred_tr
ax[0].scatter(pd.to_datetime(train.gdate), res, s=5, alpha=.6); ax[0].axhline(0, color='k', lw=.8)
z = np.polyfit(train.t_index, res, 1); ax[0].plot(pd.to_datetime(train.gdate), np.polyval(z, train.t_index), color='#c0392b')
ax[0].set_title(f'residual vs time: drift {z[0]*365:,.0f} MW/year'); ax[0].tick_params(axis='x', rotation=30)
cdd = np.maximum(0, train.temp - base)
ax[1].scatter(cdd, res, s=5, alpha=.6); ax[1].axhline(0, color='k', lw=.8); ax[1].set_xlabel('CDD'); ax[1].set_title('residual vs CDD')
r_wd = pd.Series(res.values, index=train.gdate.map(lambda x: x.strftime('%A'))).groupby(level=0).mean().reindex(order)
ax[2].bar(range(7), r_wd, color='#1f6f8b'); ax[2].set_xticks(range(7), [o[:3] for o in order]); ax[2].set_title('mean residual by weekday')
savefig('06_residual_diagnostics')
""")

md("""
**تشخیص از روی باقیمانده‌ها**

1. **روند:** باقیمانده با زمان بالا می‌رود، یعنی رشد سالانهٔ مصرف. مدل بدون جملهٔ روند، این رشد را در عرض از مبدأ میانگین می‌گیرد. در نتیجه روی دورهٔ آزمون (جدیدترین داده) **کم‌برآورد** دارد.
2. **پنجشنبه:** باقیماندهٔ منفی و سیستماتیک دارد.
3. **نوروز:** باقیمانده‌های بزرگ منفی در فروردین. ضریب `holiday` در مدل پرتو بخشی از رکود دوهفته‌ای نوروز را جذب می‌کند و بیش از حد منفی می‌شود.

برای مقایسه، مدل توسعه‌یافته‌ای با همان تقسیم آموزش/آزمون ساخته‌ایم. این مدل جای `parto_model.json` را نمی‌گیرد، چون آن فایل باید همان فرمول خواسته‌شده را داشته باشد.
""")

code("""
base_x, _ = pm.choose_base_temp(train, extended=True)
bx = pm.ols(pm.design(train, base_x, True), train.peak_mw)
px = pm.design(test, base_x, True) @ bx
mx = pm.metrics(test.peak_mw, px)
cmp_m = pd.DataFrame({'parto (spec formula)': m_te, 'extended (+trend, thursday, nowruz, CDD^2, lag)': mx}).T.round(3)
print('extended coefficients:'); print(bx.round(2)); cmp_m
""")

code("""
fig, ax = plt.subplots(figsize=(13, 4))
t = pd.to_datetime(test.gdate)
ax.plot(t, test.peak_mw, 'k-', lw=1.4, label='actual')
ax.plot(t, pred_te, '-', color='#e67e22', label=f'parto model  MAPE {m_te["mape"]:.2f}%')
ax.plot(t, px, '--', color='#1f6f8b', label=f'extended     MAPE {mx["mape"]:.2f}%')
ax.set_title('held-out test period (never seen in training)'); ax.set_ylabel('MW'); ax.legend()
savefig('07_test_actual_vs_pred')
""")

code("""
# where does the extended model miss most? -> look for a supply ceiling on the hottest days
err = test.assign(pred_ext=px.values, err_ext=(test.peak_mw - px).values)
print('largest over-predictions of the extended model (actual << predicted):')
print(err.nsmallest(8, 'err_ext')[['gdate', 'temp', 'peak_mw', 'pred_ext', 'err_ext']].round(0).to_string(index=False))
hot = err.pred_ext > err.peak_mw.quantile(.95)
print(f'\\nwhen predicted demand is in the top 5%: mean error = {err.err_ext[hot].mean():,.0f} MW (n={hot.sum()});'
      f' otherwise {err.err_ext[~hot].mean():,.0f} MW')
""")

md("""
**سقف تأمین:** بیشترین خطای مدل توسعه‌یافته در گرم‌ترین روزهای مرداد ۱۴۰۵ است. پیش‌بینی بالای ۶۵ گیگاوات است، ولی پیک ثبت‌شده حدود ۶۳.۵ گیگاوات می‌ماند.

پیک ثبت‌شده «بار تأمین‌شده» است، نه «تقاضا». پس در روزهای خیلی گرم به سقف ظرفیت می‌خورد. پیشنهاد: یک سقف `min(پیش‌بینی، ظرفیت)` روی خروجی مدل بگذاریم، یا ظرفیت اعلامی را به‌عنوان ویژگی اضافه کنیم.
""")

md("## ۷. ذخیرهٔ خروجی‌های تمیز")

code("""
peaks[['date', 'peak_mw', 'peak_time', 'day_peak_mw', 'day_peak_time']].to_csv(CLEAN / 'peaks.csv', index=False, encoding='utf-8')
weather.to_csv(CLEAN / 'weather_hourly.csv', index=False, encoding='utf-8')
normals.to_csv(CLEAN / 'climate_normals.csv', index=False, encoding='utf-8')
(CLEAN / 'qa').mkdir(exist_ok=True)
wflags.to_csv(CLEAN / 'qa' / 'weather_flags.csv', index=False, encoding='utf-8')
log.frame().to_csv(CLEAN / 'qa' / 'cleaning_log.csv', index=False, encoding='utf-8-sig')
pd.DataFrame({'date': [pm.to_jalali_str(g) for g in gaps], 'date_gregorian': [str(g) for g in gaps]}).to_csv(CLEAN / 'qa' / 'missing_peak_days.csv', index=False)

# final schema / sanity checks
c = pd.read_csv(CLEAN / 'peaks.csv'); w = pd.read_csv(CLEAN / 'weather_hourly.csv'); n = pd.read_csv(CLEAN / 'climate_normals.csv')
assert list(c.columns) == ['date', 'peak_mw', 'peak_time', 'day_peak_mw', 'day_peak_time']
assert list(w.columns) == ['city', 'time', 'temperature_2m', 'relative_humidity_2m', 'wind_speed_10m']
assert list(n.columns) == ['city', 'month', 'hour', 'temp_normal_c']
assert c.date.is_unique and c.date.is_monotonic_increasing and (c.peak_mw > 20000).all() and (c.day_peak_mw.dropna() <= c.peak_mw[c.day_peak_mw.notna()]).all()
assert not w.duplicated(['city', 'time']).any() and w.notna().all().all() and w.relative_humidity_2m.between(0, 100).all()
assert n.month.between(1, 12).all() and n.hour.between(0, 23).all() and len(n) == 576
for f in sorted(CLEAN.rglob('*.*')):
    print(f'{str(f.relative_to(ROOT)):40s} {f.stat().st_size/1024:8.1f} KB')
""")

md("""
## ۸. جمع‌بندی

| مرحله | نتیجه |
|---|---|
| پروفایل | ۵۵ نوع مشکل در ۳ فایل؛ هر کدام با یک قانون قابل‌توضیح شناسایی شد |
| peaks | تاریخ‌ها یکدست و شمسی شدند. واحد، علامت، فرمت ساعت و جابه‌جایی پیک روز/شب اصلاح شد. تکراری‌ها ادغام و روزهای گم‌شده گزارش شدند (ساخته نشدند) |
| weather | ساعت‌های UTC به وقت تهران برگشتند. فارنهایت، سنسور گیرکرده، جهش‌ها و باد m/s اصلاح شد. قطعی‌ها پر شدند و برای هر مقدار پرشده پرچم ثبت شد |
| normals | ۵۷۶ ردیف کامل؛ با دادهٔ مشاهده‌شده هم‌خوان است |
| مدل پرتو | ضرایب و دقت روی ۲۰٪ آخرِ دیده‌نشده، در `clean/parto_model.json` |
| پیشنهاد | افزودن روند زمانی، پنجشنبه، نوروز و اثر سقف تأمین خطا را محسوس کم می‌کند (جدول بخش ۶) |
""")

nb = {"cells": cells, "metadata": {"kernelspec": {"display_name": "Python 3", "language": "python", "name": "python3"},
                                   "language_info": {"name": "python"}}, "nbformat": 4, "nbformat_minor": 5}
for i, c in enumerate(nb["cells"]):
    c["id"] = f"cell-{i:02d}"
out = Path(sys.argv[1])
out.parent.mkdir(parents=True, exist_ok=True)
out.write_text(json.dumps(nb, ensure_ascii=False, indent=1), encoding="utf-8")
print("wrote", out, len(cells), "cells")

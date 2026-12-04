# -*- coding: utf-8 -*-
"""
Parto — SYNTHETIC dataset generator (for the data-mining event only).

!!! Every number produced by this script is SYNTHETIC. Do NOT upload these
!!! files to the production Parto site. They imitate the real schemas
!!! (igmc.ir peaks, Open-Meteo hourly weather, climate normals) only.

Outputs
  raw/peaks.csv              dirty, as-if scraped (schema: date,peak_mw,peak_time,day_peak_mw,day_peak_time)
  raw/weather_hourly.csv     dirty (schema: city,time,temperature_2m,relative_humidity_2m,wind_speed_10m + junk 'load')
  raw/climate_normals.csv    lightly dirty (schema: city,month,hour,temp_normal_c)
  internal/ground_truth/*    the clean truth the dirt was injected into (answer key — keep private)
  internal/dirt_log.json     list of every injected problem (answer key — keep private)

Usage:  python -I generate_raw_dataset.py <output_root>
"""
import json
import math
import sys
from datetime import date, datetime, timedelta
from pathlib import Path

import numpy as np
import pandas as pd

SEED = 1405
rng = np.random.default_rng(SEED)

START = date(2024, 3, 20)   # 1403/01/01
END = date(2026, 11, 30)    # 1405/09/09
DAYS = [START + timedelta(d) for d in range((END - START).days + 1)]
CITIES = ["Tehran", "Karaj"]

FA_DIGITS = str.maketrans("0123456789", "۰۱۲۳۴۵۶۷۸۹")
dirt_log = []


def log(file, kind, count, note=""):
    dirt_log.append({"file": file, "issue": kind, "rows_affected": int(count), "note": note})


# ---------------------------------------------------------------- calendar
def g2j(gy, gm, gd):
    g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334]
    gy2 = gy + 1 if gm > 2 else gy
    days = 355666 + 365 * gy + (gy2 + 3) // 4 - (gy2 + 99) // 100 + (gy2 + 399) // 400 + gd + g_d_m[gm - 1]
    jy = -1595 + 33 * (days // 12053)
    days %= 12053
    jy += 4 * (days // 1461)
    days %= 1461
    if days > 365:
        jy += (days - 1) // 365
        days = (days - 1) % 365
    if days < 186:
        jm, jd = 1 + days // 31, 1 + days % 31
    else:
        jm, jd = 7 + (days - 186) // 30, 1 + (days - 186) % 30
    return jy, jm, jd


# fixed solar holidays (Jalali month, day)
SOLAR_HOLIDAYS = {(1, 1), (1, 2), (1, 3), (1, 4), (1, 12), (1, 13), (3, 14), (3, 15), (11, 22), (12, 29)}
# lunar holidays — approximate Gregorian dates (synthetic calendar, +-1 day is fine)
LUNAR_HOLIDAYS = {
    "2024-04-10", "2024-04-11", "2024-05-04", "2024-06-17", "2024-06-25", "2024-07-15", "2024-07-16",
    "2024-08-25", "2024-09-02", "2024-09-04", "2024-09-12", "2024-09-20", "2024-12-05",
    "2025-01-14", "2025-01-28", "2025-02-14", "2025-03-22", "2025-03-31", "2025-04-01", "2025-04-24",
    "2025-06-07", "2025-06-15", "2025-07-05", "2025-07-06", "2025-08-14", "2025-08-23", "2025-08-24",
    "2025-09-01", "2025-09-10", "2025-11-24",
    "2026-01-03", "2026-01-17", "2026-02-03", "2026-03-11", "2026-03-20", "2026-03-21", "2026-04-14",
    "2026-05-27", "2026-06-04", "2026-06-24", "2026-06-25", "2026-08-04", "2026-08-12", "2026-08-13",
    "2026-08-21", "2026-08-30", "2026-11-13",
}


def is_holiday(d):
    _, jm, jd = g2j(d.year, d.month, d.day)
    if (jm, jd) in SOLAR_HOLIDAYS:
        return True
    if jm == 12 and jd == 30:  # leap Esfand
        return False
    return d.isoformat() in LUNAR_HOLIDAYS


def jstr(d, pad=True, sep="/"):
    jy, jm, jd = g2j(d.year, d.month, d.day)
    return f"{jy}{sep}{jm:02d}{sep}{jd:02d}" if pad else f"{jy}{sep}{jm}{sep}{jd}"


# ---------------------------------------------------------------- weather truth
def doy(d):
    return d.timetuple().tm_yday


def clim_mean(dy):          # Tehran daily-mean climatology  (Jan ~5C, Jul ~32C)
    return 18.5 - 13.5 * math.cos(2 * math.pi * (dy - 20) / 365.25)


def clim_amp(dy):           # half diurnal range
    return 5.0 + 1.6 * -math.cos(2 * math.pi * (dy - 20) / 365.25)


def diurnal(h):             # min ~05:30, max ~15:00, in [-1, 1]
    if 5.5 <= h <= 15:
        return -math.cos(math.pi * (h - 5.5) / 9.5)
    hh = h - 15 if h > 15 else h + 9
    return math.cos(math.pi * hh / 14.5)


CITY_OFFSET = {"Tehran": 0.0, "Karaj": -1.8}
CITY_RH = {"Tehran": 0.0, "Karaj": 4.0}

n_days = len(DAYS)
anom = np.zeros(n_days)
for i in range(1, n_days):
    anom[i] = 0.8 * anom[i - 1] + rng.normal(0, 1.9)

rows = []
for i, d in enumerate(DAYS):
    dy = doy(d)
    for city in CITIES:
        city_anom = anom[i] + rng.normal(0, 0.6)
        for h in range(24):
            t = clim_mean(dy) + CITY_OFFSET[city] + city_anom + clim_amp(dy) * diurnal(h) + rng.normal(0, 0.45)
            rh_base = 42 + 22 * math.cos(2 * math.pi * (dy - 20) / 365.25) + CITY_RH[city]
            rh = rh_base - 2.0 * clim_amp(dy) * diurnal(h) - 1.2 * city_anom + rng.normal(0, 4)
            wind = max(0.0, rng.gamma(2.2, 3.2) * (0.7 + 0.5 * max(0, diurnal(h))))
            rows.append((city, f"{d.isoformat()}T{h:02d}:00", round(t, 1), int(np.clip(round(rh), 4, 100)), round(wind, 1)))
weather = pd.DataFrame(rows, columns=["city", "time", "temperature_2m", "relative_humidity_2m", "wind_speed_10m"])

# ---------------------------------------------------------------- peaks truth
wt = weather.assign(day=weather.time.str[:10]).groupby("day").temperature_2m.mean()
peaks = []
for i, d in enumerate(DAYS):
    T = wt[d.isoformat()]
    Tprev = wt[DAYS[i - 1].isoformat()] if i else T
    Teff = 0.7 * T + 0.3 * Tprev                     # heat persistence
    cdd, hdd = max(0, Teff - 18), max(0, 18 - Teff)
    trend = 5.2 * i                                  # ~1.9 GW / year growth
    wd = d.weekday()                                 # Mon=0 .. Fri=4
    _, jm, jd = g2j(d.year, d.month, d.day)
    demand = 42500 + trend + 960 * cdd + 1.8 * cdd ** 2 + 370 * hdd
    if wd == 4:
        demand -= 4100
    elif wd == 3:
        demand -= 1400
    if is_holiday(d):
        demand -= 4600
    if jm == 1 and jd <= 14:
        demand -= 5200                               # Nowruz slump
    demand += rng.normal(0, 1100)
    cap = 61500 + 2.4 * i                            # supply ceiling (load management)
    peak = min(demand, cap - abs(rng.normal(0, 350))) if demand > cap else demand
    # timing
    sunset = 18.7 - 1.7 * math.cos(2 * math.pi * (doy(d) + 10) / 365.25)
    pt = sunset + rng.uniform(0.35, 1.25)
    summer = cdd > 6
    dfac = rng.normal(0.865, 0.025) if summer else rng.normal(0.80, 0.025)
    dpt = rng.uniform(12.5, 14.6) if summer else rng.uniform(11.9, 13.5)

    def hm(x):
        m = int(round(x * 60 / 5) * 5)
        return f"{m // 60:02d}:{m % 60:02d}"

    has_day = rng.random() > 0.09
    peaks.append({
        "date": jstr(d), "peak_mw": int(round(peak)), "peak_time": hm(pt),
        "day_peak_mw": int(round(peak * dfac)) if has_day else None,
        "day_peak_time": hm(dpt) if has_day else None,
        "_greg": d.isoformat(),
    })
peaks = pd.DataFrame(peaks)

# ---------------------------------------------------------------- climate normals truth
cn = []
for city in CITIES:
    for m in range(1, 13):
        days_m = [date(2021, m, k) for k in range(1, 29)]
        for h in range(24):
            v = np.mean([clim_mean(doy(x)) + CITY_OFFSET[city] + clim_amp(doy(x)) * diurnal(h) for x in days_m])
            cn.append((city, m, h, round(v + rng.normal(0, 0.25), 1)))
normals = pd.DataFrame(cn, columns=["city", "month", "hour", "temp_normal_c"])


# ================================================================ DIRT
def pick(n_total, k):
    return rng.choice(n_total, size=k, replace=False)


# ---------- peaks.csv
P = peaks.drop(columns="_greg").astype(object).copy()
greg = peaks["_greg"].tolist()
N = len(P)

idx = pick(N, int(N * 0.08)); P.loc[idx, "date"] = [greg[i] for i in idx]; log("peaks.csv", "date in Gregorian ISO format instead of Jalali", len(idx))
rest = [i for i in range(N) if i not in set(idx)]
i2 = rng.choice(rest, int(N * 0.06), replace=False); P.loc[i2, "date"] = [str(P.at[i, "date"]).translate(FA_DIGITS) for i in i2]; log("peaks.csv", "Persian (Farsi) digits in date", len(i2))
rest = [i for i in rest if i not in set(i2)]
i3 = rng.choice(rest, int(N * 0.05), replace=False)
for i in i3:
    jy, jm, jd = map(int, str(P.at[i, "date"]).split("/")); P.at[i, "date"] = f"{jy}/{jm}/{jd}"
log("peaks.csv", "unpadded Jalali date e.g. 1404/3/7", len(i3))
rest = [i for i in rest if i not in set(i3)]
i4 = rng.choice(rest, int(N * 0.04), replace=False); P.loc[i4, "date"] = [str(P.at[i, "date"]).replace("/", "-") for i in i4]; log("peaks.csv", "dash-separated Jalali date e.g. 1404-03-07", len(i4))

def setv(col, k, fn, kind, note=""):
    ids = pick(N, k)
    for i in ids:
        P.at[i, col] = fn(P.at[i, col])
    log("peaks.csv", kind, k, note)

setv("peak_mw", 7, lambda v: None, "missing peak_mw")
setv("peak_mw", 6, lambda v: f"{v/1000:.3f}", "peak_mw reported in GW instead of MW")
setv("peak_mw", 10, lambda v: f"{v:,}", "thousands separator in peak_mw e.g. 59,375")
setv("peak_mw", 4, lambda v: f"{v} MW", "unit suffix inside value")
setv("peak_mw", 3, lambda v: 0, "zero peak (scraper failure)")
setv("peak_mw", 2, lambda v: int(str(v) + str(v)[-1]), "typo: extra digit (x10 outlier)")
setv("peak_mw", 2, lambda v: -v, "negative peak")
setv("peak_mw", 5, lambda v: str(v).translate(FA_DIGITS) if v is not None else v, "Persian digits in peak_mw")

def to_ampm(v):
    h, m = map(int, v.split(":")); return f"{(h - 1) % 12 + 1}:{m:02d} {'PM' if h >= 12 else 'AM'}"

setv("peak_time", 8, lambda v: to_ampm(v), "12-hour AM/PM time format")
setv("peak_time", 5, lambda v: v.replace(":", ""), "time without separator e.g. 2015")
setv("peak_time", 5, lambda v: v.replace(":", "."), "time with dot separator e.g. 20.15")
setv("peak_time", 3, lambda v: v + ":00", "time with seconds")
setv("peak_time", 4, lambda v: None, "missing peak_time")
setv("peak_time", 2, lambda v: "24:" + v.split(":")[1], "invalid hour 24")

sw = [i for i in pick(N, 12) if P.at[i, "day_peak_mw"] is not None and isinstance(P.at[i, "peak_mw"], int) and P.at[i, "peak_mw"] > 0][:5]
for i in sw:
    P.at[i, "peak_mw"], P.at[i, "day_peak_mw"] = P.at[i, "day_peak_mw"], P.at[i, "peak_mw"]
    P.at[i, "peak_time"], P.at[i, "day_peak_time"] = P.at[i, "day_peak_time"], P.at[i, "peak_time"]
log("peaks.csv", "night peak and day peak swapped (day_peak_mw > peak_mw)", len(sw))
setv("day_peak_mw", 3, lambda v: "-", "placeholder '-' in day_peak_mw")
setv("day_peak_time", 3, lambda v: "--:--" if v else v, "placeholder '--:--' in day_peak_time")
setv("date", 10, lambda v: f"  {v} ", "leading/trailing whitespace in date")

# conflicting duplicates (same date, different numbers — e.g. preliminary vs final report)
conf = [i for i in pick(N, 10) if isinstance(P.at[i, "peak_mw"], int) and P.at[i, "peak_mw"] > 1000][:6]
conf_rows = []
for i in conf:
    r = P.loc[i].copy(); r["peak_mw"] = int(r["peak_mw"] * rng.uniform(0.93, 0.97)); conf_rows.append(r)
log("peaks.csv", "conflicting duplicate date (preliminary vs final value)", len(conf_rows))
dup = P.loc[pick(N, 12)].copy(); log("peaks.csv", "exact duplicate rows", 12)
drop = pick(N, 9); log("peaks.csv", "missing days (gaps in the series)", 9, ", ".join(sorted(greg[i] for i in drop)))
P = pd.concat([P.drop(index=drop), dup, pd.DataFrame(conf_rows)], ignore_index=True)
order = np.arange(len(P)).astype(float); order[pick(len(P), int(len(P) * 0.04))] = rng.uniform(0, len(P), int(len(P) * 0.04))
P = P.iloc[np.argsort(order, kind="stable")].reset_index(drop=True); log("peaks.csv", "rows out of chronological order", int(len(P) * 0.04))

# ---------- weather_hourly.csv
W = weather.astype(object).copy()
M = len(W)

def wpick(frac=None, k=None):
    return pick(M, k if k is not None else int(M * frac))

ids = wpick(0.05)
alias = {"Tehran": ["tehran", "TEHRAN", " Tehran", "تهران", "Tehran "], "Karaj": ["karaj", "KARAJ", "Karaj ", "کرج", " karaj"]}
W.loc[ids, "city"] = [rng.choice(alias[W.at[i, "city"]]) for i in ids]; log("weather_hourly.csv", "city name variants (case / whitespace / Persian)", len(ids))
ids = wpick(0.03); W.loc[ids, "time"] = [W.at[i, "time"].replace("T", " ") for i in ids]; log("weather_hourly.csv", "time with space instead of T", len(ids))
ids = wpick(0.01)
W.loc[ids, "time"] = [datetime.fromisoformat(W.at[i, "time"].replace(" ", "T")).strftime("%d/%m/%Y %H:%M") for i in ids]; log("weather_hourly.csv", "time in DD/MM/YYYY HH:MM format", len(ids))

# UTC block: Karaj, 10 days, timestamps written in UTC with Z
blk = W[(W.city == "Karaj") & (W.time.astype(str).str.startswith("2025-10-1"))].index
W.loc[blk, "time"] = [(datetime.fromisoformat(str(W.at[i, "time"]).replace(" ", "T")) - timedelta(hours=3, minutes=30)).strftime("%Y-%m-%dT%H:%MZ") for i in blk]
log("weather_hourly.csv", "block in UTC (Z suffix, :30 minutes) instead of Asia/Tehran", len(blk), "Karaj 2025-10-10..19")

# temperature
ids = wpick(0.002); W.loc[ids, "temperature_2m"] = -999; log("weather_hourly.csv", "sentinel -999 temperature", len(ids))
ids = wpick(0.003); W.loc[ids, "temperature_2m"] = None; log("weather_hourly.csv", "missing temperature", len(ids))
blk = W[(W.city == "Tehran") & (W.time.astype(str).str[:10].between("2025-07-01", "2025-07-07"))].index
W.loc[blk, "temperature_2m"] = [round(float(W.at[i, "temperature_2m"]) * 9 / 5 + 32, 1) for i in blk]
log("weather_hourly.csv", "Fahrenheit block", len(blk), "Tehran 2025-07-01..07")
ids = wpick(k=25); W.loc[ids, "temperature_2m"] = [round(float(W.at[i, "temperature_2m"]) + rng.choice([-1, 1]) * rng.uniform(18, 30), 1) if W.at[i, "temperature_2m"] not in (None, -999) else W.at[i, "temperature_2m"] for i in ids]
log("weather_hourly.csv", "single-hour temperature spikes", 25)
blk = W[(W.city == "Karaj") & (W.time.astype(str).str[:10].between("2026-02-14", "2026-02-15"))].index
W.loc[blk, "temperature_2m"] = 7.3; log("weather_hourly.csv", "stuck sensor (constant value)", len(blk), "Karaj 2026-02-14..15 = 7.3")
ids = wpick(0.003); W.loc[ids, "temperature_2m"] = [str(W.at[i, "temperature_2m"]).replace(".", ",") if W.at[i, "temperature_2m"] is not None else None for i in ids]
log("weather_hourly.csv", "decimal comma in temperature", len(ids))

# humidity
ids = wpick(0.002); W.loc[ids, "relative_humidity_2m"] = rng.integers(101, 135, len(ids)); log("weather_hourly.csv", "humidity > 100", len(ids))
ids = wpick(0.001); W.loc[ids, "relative_humidity_2m"] = -rng.integers(1, 30, len(ids)); log("weather_hourly.csv", "negative humidity", len(ids))
ids = wpick(0.003); W.loc[ids, "relative_humidity_2m"] = None; log("weather_hourly.csv", "missing humidity", len(ids))
ids = wpick(0.005); W.loc[ids, "relative_humidity_2m"] = [f"{W.at[i, 'relative_humidity_2m']}%" for i in ids]; log("weather_hourly.csv", "percent sign in humidity", len(ids))

# wind
ids = wpick(0.001); W.loc[ids, "wind_speed_10m"] = [-abs(float(W.at[i, "wind_speed_10m"])) - 0.1 for i in ids]; log("weather_hourly.csv", "negative wind speed", len(ids))
ids = wpick(k=20); W.loc[ids, "wind_speed_10m"] = rng.uniform(180, 400, 20).round(1); log("weather_hourly.csv", "impossible wind spikes", 20)
blk = W[(W.city == "Tehran") & (W.time.astype(str).str[:10].between("2026-04-01", "2026-04-05"))].index
W.loc[blk, "wind_speed_10m"] = [round(float(W.at[i, "wind_speed_10m"]) / 3.6, 1) for i in blk]; log("weather_hourly.csv", "wind in m/s instead of km/h", len(blk), "Tehran 2026-04-01..05")

# junk 'load' column
W["load"] = None
ids = wpick(k=40); W.loc[ids, "load"] = 0; log("weather_hourly.csv", "junk 'load' column (almost all empty)", M)

# gaps / duplicates / out of range
gap = W[(W.city.astype(str).str.strip().str.lower().isin(["karaj", "کرج"])) & (W.time.astype(str).str[:10].between("2025-12-02", "2025-12-04"))].index
log("weather_hourly.csv", "outage: missing 3 days", len(gap), "Karaj 2025-12-02..04")
rnd_drop = wpick(0.015); log("weather_hourly.csv", "random missing hours", len(rnd_drop))
dups = W.loc[wpick(0.005)].copy(); log("weather_hourly.csv", "duplicate hours", len(dups))
extra = []
for d in [START - timedelta(2), START - timedelta(1)]:
    for city in CITIES:
        for h in range(24):
            extra.append({"city": city, "time": f"{d.isoformat()}T{h:02d}:00", "temperature_2m": round(5 + rng.normal(0, 3), 1),
                          "relative_humidity_2m": int(rng.integers(40, 80)), "wind_speed_10m": round(float(rng.gamma(2, 3)), 1), "load": None})
log("weather_hourly.csv", "rows outside the peaks date range", len(extra), "2024-03-18..19")
W = pd.concat([pd.DataFrame(extra), W.drop(index=set(gap) | set(rnd_drop)), dups], ignore_index=True)
order = np.arange(len(W)).astype(float); k = int(len(W) * 0.01); order[pick(len(W), k)] = rng.uniform(0, len(W), k)
W = W.iloc[np.argsort(order, kind="stable")].reset_index(drop=True); log("weather_hourly.csv", "rows out of order", k)

# ---------- climate_normals.csv
C = normals.astype(object).copy()
drop = pick(len(C), 3); log("climate_normals.csv", "missing (city,month,hour) combos", 3, "; ".join(f"{C.at[i,'city']},{C.at[i,'month']},{C.at[i,'hour']}" for i in drop))
dup = C.loc[pick(len(C), 2)].copy(); log("climate_normals.csv", "duplicate rows", 2)
ids = pick(len(C), 2); C.loc[ids, "temp_normal_c"] = [round(float(C.at[i, "temp_normal_c"]) * 9 / 5 + 32, 1) for i in ids]; log("climate_normals.csv", "value in Fahrenheit", 2)
ids = pick(len(C), 1); C.loc[ids, "hour"] = 24; log("climate_normals.csv", "hour = 24 (should be 0..23)", 1)
ids = pick(len(C), 6); C.loc[ids, "city"] = [{"Tehran": "tehran", "Karaj": "کرج"}[C.at[i, "city"]] for i in ids]; log("climate_normals.csv", "city name variants", 6)
C = pd.concat([C.drop(index=drop), dup], ignore_index=True)

# ================================================================ WRITE
root = Path(sys.argv[1] if len(sys.argv) > 1 else ".")
raw, gt = root / "raw", root / "internal" / "ground_truth"
raw.mkdir(parents=True, exist_ok=True); gt.mkdir(parents=True, exist_ok=True)

P.to_csv(raw / "peaks.csv", index=False, encoding="utf-8")
with open(raw / "peaks.csv", "a", encoding="utf-8") as f:  # trailing blank / broken lines
    f.write(",,,,\n\n")
log("peaks.csv", "empty trailing rows", 2)
W[["city", "time", "temperature_2m", "relative_humidity_2m", "wind_speed_10m", "load"]].to_csv(raw / "weather_hourly.csv", index=False, encoding="utf-8")
C.to_csv(raw / "climate_normals.csv", index=False, encoding="utf-8")

peaks.rename(columns={"_greg": "date_gregorian"}).assign(
    holiday=[int(is_holiday(date.fromisoformat(g))) for g in peaks["_greg"]],
    friday=[int(date.fromisoformat(g).weekday() == 4) for g in peaks["_greg"]],
).to_csv(gt / "peaks_truth.csv", index=False, encoding="utf-8")
weather.to_csv(gt / "weather_hourly_truth.csv", index=False, encoding="utf-8")
normals.to_csv(gt / "climate_normals_truth.csv", index=False, encoding="utf-8")
(root / "internal" / "dirt_log.json").write_text(json.dumps({"seed": SEED, "generated_at": datetime.now().isoformat(timespec="seconds"),
                                                             "issues": dirt_log}, ensure_ascii=False, indent=2), encoding="utf-8")
print(f"peaks rows={len(P)}  weather rows={len(W)}  normals rows={len(C)}  issues={len(dirt_log)}")

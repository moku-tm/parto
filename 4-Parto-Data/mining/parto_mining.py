# -*- coding: utf-8 -*-
"""
Parto — cleaning + modeling pipeline for the (synthetic) data-mining dataset.

Every cleaning rule is detect-and-log: each function returns the cleaned frame
plus log entries (file, step, rows, detail) so the notebook can show exactly
what was changed and why.  No ground truth is used here.
"""
import re
from datetime import date, timedelta

import numpy as np
import pandas as pd

FA_DIGITS = str.maketrans("۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩", "01234567890123456789")
CITY_MAP = {"tehran": "Tehran", "تهران": "Tehran", "karaj": "Karaj", "کرج": "Karaj"}


class CleanLog:
    def __init__(self):
        self.rows = []

    def add(self, file, step, n, action, detail=""):
        self.rows.append({"file": file, "step": step, "rows": int(n), "action": action, "detail": detail})

    def frame(self):
        return pd.DataFrame(self.rows, columns=["file", "step", "rows", "action", "detail"])


# ------------------------------------------------------------------ calendar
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
        return jy, 1 + days // 31, 1 + days % 31
    return jy, 7 + (days - 186) // 30, 1 + (days - 186) % 30


_J2G = {}
for _i in range(9000):
    _d = date(2015, 1, 1) + timedelta(_i)
    _J2G[g2j(_d.year, _d.month, _d.day)] = _d


def j2g(jy, jm, jd):
    return _J2G.get((jy, jm, jd))


def to_jalali_str(d):
    jy, jm, jd = g2j(d.year, d.month, d.day)
    return f"{jy}/{jm:02d}/{jd:02d}"


def parse_any_date(s):
    """Jalali (yyyy/mm/dd, yyyy-m-d, Persian digits) or Gregorian ISO -> datetime.date."""
    if s is None:
        return None
    s = str(s).translate(FA_DIGITS).strip()
    m = re.fullmatch(r"(\d{4})[-/](\d{1,2})[-/](\d{1,2})", s)
    if not m:
        return None
    y, mo, d = map(int, m.groups())
    if y > 1900:
        try:
            return date(y, mo, d)
        except ValueError:
            return None
    return j2g(y, mo, d)


def parse_clock(s):
    """'20:15' '20:15:00' '8:15 PM' '2015' '20.15' -> 'HH:MM' or None (invalid / empty)."""
    if s is None:
        return None
    s = str(s).translate(FA_DIGITS).strip().upper()
    m = (re.fullmatch(r"(\d{1,2}):(\d{2})(?::\d{2})?\s*(AM|PM)?", s)
         or re.fullmatch(r"(\d{1,2})\.(\d{2})()", s)
         or re.fullmatch(r"(\d{2})(\d{2})()", s))
    if not m:
        return None
    h, mi, ap = int(m.group(1)), int(m.group(2)), m.group(3)
    if ap:
        h = h % 12 + (12 if ap == "PM" else 0)
    if not (0 <= h < 24 and 0 <= mi < 60):
        return None
    return f"{h:02d}:{mi:02d}"


def classify_clock(s):
    s = str(s).strip().upper()
    if s == "" or s in ("--:--",):
        return "empty/placeholder"
    if re.fullmatch(r"\d{2}:\d{2}", s):
        return "ok"
    if "AM" in s or "PM" in s:
        return "12h AM/PM"
    if re.fullmatch(r"\d{2}:\d{2}:\d{2}", s):
        return "with seconds"
    if "." in s:
        return "dot separator"
    if re.fullmatch(r"\d{4}", s):
        return "no separator"
    return "other"


# Iranian public holidays for the study period (solar fixed + lunar approx.)
SOLAR_HOLIDAYS = {(1, 1), (1, 2), (1, 3), (1, 4), (1, 12), (1, 13), (3, 14), (3, 15), (11, 22), (12, 29)}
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
    return (jm, jd) in SOLAR_HOLIDAYS or d.isoformat() in LUNAR_HOLIDAYS


def is_nowruz(d):
    _, jm, jd = g2j(d.year, d.month, d.day)
    return jm == 1 and jd <= 14


def read_raw(path):
    df = pd.read_csv(path, dtype=str, keep_default_na=False, skip_blank_lines=True)
    return df


# ------------------------------------------------------------------ peaks
def clean_peaks(path, log):
    F = "peaks.csv"
    df = read_raw(path)
    log.add(F, "load", len(df), "read", "all columns read as text")

    empty = df.apply(lambda r: all(str(v).strip() == "" for v in r), axis=1)
    log.add(F, "empty rows", empty.sum(), "dropped")
    df = df[~empty].copy()

    raw_date = df["date"]
    log.add(F, "date: whitespace", (raw_date != raw_date.str.strip()).sum(), "stripped")
    s = raw_date.str.strip()
    log.add(F, "date: Persian digits", s.str.contains("[۰-۹]").sum(), "converted to Latin digits")
    s = s.str.translate(FA_DIGITS)
    log.add(F, "date: Gregorian ISO", s.str.match(r"^(19|20)\d\d-\d\d-\d\d$").sum(), "converted to Jalali")
    log.add(F, "date: dash-separated Jalali", s.str.match(r"^1[34]\d\d-").sum(), "normalised")
    log.add(F, "date: unpadded Jalali", s.str.match(r"^1[34]\d\d/(\d/|\d\d/\d$)").sum(), "zero-padded")
    df["gdate"] = s.map(parse_any_date)
    bad = df["gdate"].isna()
    log.add(F, "date: unparseable", bad.sum(), "dropped")
    df = df[~bad].copy()

    # ---- numbers
    def to_num(col, name):
        v = df[col].str.strip().str.translate(FA_DIGITS)
        log.add(F, f"{name}: Persian digits", df[col].str.contains("[۰-۹]").sum(), "converted")
        log.add(F, f"{name}: thousands separator", v.str.contains(",").sum(), "removed")
        log.add(F, f"{name}: unit suffix 'MW'", v.str.upper().str.contains("MW").sum(), "removed")
        ph = v.isin(["-", "--", "N/A", "NA"])
        log.add(F, f"{name}: placeholder '-'", ph.sum(), "set to empty")
        v = v.str.replace(",", "", regex=False).str.replace("MW", "", case=False, regex=False).str.strip()
        return pd.to_numeric(v.where(~ph, ""), errors="coerce")

    df["peak_mw_n"] = to_num("peak_mw", "peak_mw")
    df["day_peak_mw_n"] = to_num("day_peak_mw", "day_peak_mw")
    for c, name in (("peak_mw_n", "peak_mw"), ("day_peak_mw_n", "day_peak_mw")):
        v = df[c]
        gw = (v > 0) & (v < 200)
        log.add(F, f"{name}: value in GW", gw.sum(), "x1000", ", ".join(df.loc[gw, "peak_mw" if c == "peak_mw_n" else "day_peak_mw"].head(6)))
        v = v.where(~gw, v * 1000)
        neg = v < 0
        log.add(F, f"{name}: negative", neg.sum(), "sign flipped (abs)")
        v = v.abs()
        zero = v == 0
        log.add(F, f"{name}: zero", zero.sum(), "set to missing")
        v = v.where(~zero)
        huge = v > 150000
        log.add(F, f"{name}: > 150 GW (typo)", huge.sum(), "set to missing", ", ".join(str(int(x)) for x in v[huge]))
        df[c] = v.where(~huge)

    # ---- times
    for col in ("peak_time", "day_peak_time"):
        kinds = df[col].map(classify_clock).value_counts()
        for k, n in kinds.items():
            if k != "ok":
                log.add(F, f"{col}: {k}", n, "normalised to HH:MM (invalid -> empty)")
        df[col + "_n"] = df[col].map(parse_clock)
        inv = df[col].str.strip().ne("") & df[col].str.strip().ne("--:--") & df[col + "_n"].isna()
        log.add(F, f"{col}: invalid clock (e.g. 24:xx)", inv.sum(), "set to empty")

    # ---- night/day swapped
    sw = df["day_peak_mw_n"] > df["peak_mw_n"]
    log.add(F, "day_peak_mw > peak_mw (columns swapped)", sw.sum(), "swapped back (values + times)")
    df.loc[sw, ["peak_mw_n", "day_peak_mw_n"]] = df.loc[sw, ["day_peak_mw_n", "peak_mw_n"]].values
    df.loc[sw, ["peak_time_n", "day_peak_time_n"]] = df.loc[sw, ["day_peak_time_n", "peak_time_n"]].values

    out = df[["gdate", "peak_mw_n", "peak_time_n", "day_peak_mw_n", "day_peak_time_n"]].copy()
    out.columns = ["gdate", "peak_mw", "peak_time", "day_peak_mw", "day_peak_time"]

    # ---- duplicates
    d1 = out.duplicated()
    log.add(F, "exact duplicates (after normalisation)", d1.sum(), "dropped")
    out = out[~d1]
    multi = out["gdate"].duplicated(keep=False)
    conflicts = out[multi].sort_values("gdate")
    if len(conflicts):
        detail = "; ".join(f"{to_jalali_str(g)}: {sorted(int(x) for x in grp.peak_mw.dropna())}" for g, grp in conflicts.groupby("gdate"))
        log.add(F, "conflicting values for same date", conflicts["gdate"].nunique(), "kept the larger (final) value", detail)
    out = out.sort_values(["gdate", "peak_mw"], ascending=[True, False]).drop_duplicates("gdate", keep="first")

    # ---- robust outlier check against a 15-day rolling median
    med = out.set_index("gdate")["peak_mw"].rolling(15, center=True, min_periods=5).median().values
    rel = (out["peak_mw"].values - med) / med
    out_flag = np.abs(rel) > 0.30
    log.add(F, "peak_mw deviates > 30% from 15-day median", out_flag.sum(), "set to missing",
            ", ".join(f"{to_jalali_str(g)}={int(v)}" for g, v in zip(out.gdate[out_flag], out.peak_mw[out_flag])))
    out.loc[out_flag, "peak_mw"] = np.nan

    miss_peak = out["peak_mw"].isna()
    log.add(F, "no valid peak_mw", miss_peak.sum(), "row dropped (not imputed: peaks are the target)",
            ", ".join(to_jalali_str(g) for g in out.gdate[miss_peak]))
    out = out[~miss_peak].copy()

    full = pd.date_range(out.gdate.min(), out.gdate.max()).date
    gaps = sorted(set(full) - set(out.gdate))
    log.add(F, "days missing from the series", len(gaps), "reported, not invented", ", ".join(to_jalali_str(g) for g in gaps))

    out = out.sort_values("gdate").reset_index(drop=True)
    out["peak_mw"] = out["peak_mw"].round().astype(int)
    out["day_peak_mw"] = out["day_peak_mw"].round().astype("Int64")
    out.insert(0, "date", out.gdate.map(to_jalali_str))
    return out, gaps


# ------------------------------------------------------------------ weather
def _runs(values):
    """length of the run of identical consecutive values each element belongs to"""
    v = pd.Series(values)
    grp = (v != v.shift()).cumsum()
    return v.groupby(grp).transform("size").where(v.notna(), 0).values


def clean_weather(path, start, end, log):
    F = "weather_hourly.csv"
    df = read_raw(path)
    log.add(F, "load", len(df), "read")
    extra = [c for c in df.columns if c not in ("city", "time", "temperature_2m", "relative_humidity_2m", "wind_speed_10m")]
    for c in extra:
        log.add(F, f"junk column '{c}'", (df[c].str.strip() != "").sum(), "column dropped", "non-empty cells shown in rows")
    df = df.drop(columns=extra)

    c = df.city.str.strip()
    log.add(F, "city: non-canonical spelling", (~df.city.isin(["Tehran", "Karaj"])).sum(), "mapped to Tehran/Karaj")
    df["city"] = c.str.lower().map(CITY_MAP)
    log.add(F, "city: unknown", df.city.isna().sum(), "dropped")
    df = df[df.city.notna()]

    t = df.time.str.strip()
    is_z = t.str.endswith("Z")
    is_sp = t.str.match(r"^\d{4}-\d\d-\d\d \d\d:\d\d$")
    is_dmy = t.str.match(r"^\d\d/\d\d/\d{4}")
    log.add(F, "time: space instead of T", is_sp.sum(), "normalised")
    log.add(F, "time: DD/MM/YYYY", is_dmy.sum(), "normalised")
    log.add(F, "time: UTC 'Z' stamps (:30 minutes)", is_z.sum(), "+03:30 -> Asia/Tehran",
            f"{df.loc[is_z, 'city'].unique().tolist()} {t[is_z].min()} .. {t[is_z].max()}")
    dt = pd.to_datetime(t.str.replace("Z", "", regex=False).str.replace(" ", "T", regex=False), format="%Y-%m-%dT%H:%M", errors="coerce")
    dt = dt.fillna(pd.to_datetime(t, format="%d/%m/%Y %H:%M", errors="coerce"))
    dt[is_z] = dt[is_z] + pd.Timedelta(hours=3, minutes=30)
    df["dt"] = dt
    log.add(F, "time: unparseable", dt.isna().sum(), "dropped")
    df = df[df.dt.notna()]

    temp = pd.to_numeric(df.temperature_2m.str.replace(",", ".", regex=False), errors="coerce")
    log.add(F, "temperature: decimal comma", df.temperature_2m.str.contains(",").sum(), "fixed")
    sent = temp <= -90
    log.add(F, "temperature: sentinel -999", sent.sum(), "set to missing")
    df["temp"] = temp.where(~sent)
    rh = pd.to_numeric(df.relative_humidity_2m.str.replace("%", "", regex=False), errors="coerce")
    log.add(F, "humidity: '%' sign", df.relative_humidity_2m.str.contains("%").sum(), "removed")
    bad = (rh < 0) | (rh > 100)
    log.add(F, "humidity: outside 0..100", bad.sum(), "set to missing")
    df["rh"] = rh.where(~bad)
    ws = pd.to_numeric(df.wind_speed_10m, errors="coerce")
    bad = (ws < 0) | (ws > 150)
    log.add(F, "wind: negative or > 150 km/h", bad.sum(), "set to missing")
    df["ws"] = ws.where(~bad)

    n0 = len(df)
    df = df.groupby(["city", "dt"], as_index=False)[["temp", "rh", "ws"]].mean()
    log.add(F, "duplicate (city, time)", n0 - len(df), "merged (mean of non-missing)")
    lo, hi = pd.Timestamp(start), pd.Timestamp(end) + pd.Timedelta(hours=23)
    out_r = (df.dt < lo) | (df.dt > hi)
    log.add(F, "outside peaks date range", out_r.sum(), "dropped", f"{df.dt[out_r].min()} .. {df.dt[out_r].max()}")
    df = df[~out_r]

    # full hourly grid
    grid = pd.MultiIndex.from_product([["Tehran", "Karaj"], pd.date_range(lo, hi, freq="h")], names=["city", "dt"])
    df = df.set_index(["city", "dt"]).reindex(grid)
    W = {k: df[k].unstack(0) for k in ("temp", "rh", "ws")}   # columns = city
    flags = pd.DataFrame("", index=W["temp"].index, columns=["Tehran", "Karaj"])
    log.add(F, "missing hours (after grid)", int(df.temp.isna().sum()), "see imputation below")

    T = W["temp"]
    day = T.index.normalize()
    # Fahrenheit days: a city's daily median above 45C is physically implausible here
    dmed = T.groupby(day).median()
    for city in T.columns:
        fdays = dmed.index[dmed[city] > 45]
        if len(fdays):
            m = day.isin(fdays)
            T.loc[m, city] = (T.loc[m, city] - 32) * 5 / 9
            flags.loc[m, city] += "F->C;"
            log.add(F, f"temperature: Fahrenheit days ({city})", m.sum(), "converted (x-32)*5/9",
                    ", ".join(str(d.date()) for d in fdays))
    # stuck sensor: >= 6 identical consecutive values
    for city in T.columns:
        r = _runs(T[city].values)
        m = r >= 6
        if m.any():
            log.add(F, f"temperature: stuck sensor ({city})", m.sum(), "set to missing",
                    f"{T.index[m].min()} .. {T.index[m].max()} value={T[city][m].iloc[0]}")
            T.loc[m, city] = np.nan
            flags.loc[m, city] += "stuck;"
    # spikes: Hampel-style vs 7-hour centred median
    for city in T.columns:
        med = T[city].rolling(7, center=True, min_periods=3).median()
        m = (T[city] - med).abs() > 10
        log.add(F, f"temperature: spike > 10C from 7h median ({city})", m.sum(), "set to missing")
        T.loc[m, city] = np.nan
        flags.loc[m, city] += "spike;"
    # wind in m/s: one city's daily mean < 45% of the other's
    WS = W["ws"]
    wd = WS.groupby(day).mean()
    for city, other in (("Tehran", "Karaj"), ("Karaj", "Tehran")):
        ms_days = wd.index[(wd[city] / wd[other]) < 0.45]
        if len(ms_days):
            m = day.isin(ms_days)
            WS.loc[m, city] = WS.loc[m, city] * 3.6
            flags.loc[m, city] += "m/s->km/h;"
            log.add(F, f"wind: m/s instead of km/h ({city})", m.sum(), "x3.6", ", ".join(str(d.date()) for d in ms_days))

    # imputation: short gaps -> linear, long gaps -> other city + hour-of-day offset
    for key, X in W.items():
        for city, other in (("Tehran", "Karaj"), ("Karaj", "Tehran")):
            s = X[city]
            na = s.isna()
            if not na.any():
                continue
            runlen = na.groupby((~na).cumsum()).transform("sum").where(na, 0)
            short = na & (runlen <= 3)
            s_lin = s.interpolate(limit_area="inside")
            X.loc[short, city] = s_lin[short]
            flags.loc[short, city] += f"{key}:interp;"
            rest = X[city].isna()
            if rest.any():
                off = (X[city] - X[other]).groupby([X.index.month, X.index.hour]).median()
                fill = X[other] + pd.Series([off.get((m, h), 0) for m, h in zip(X.index.month, X.index.hour)], index=X.index)
                X.loc[rest, city] = fill[rest]
                flags.loc[rest, city] += f"{key}:from_{other};"
            X[city] = X[city].ffill().bfill()
            log.add(F, f"{key}: imputed ({city})", na.sum(), f"{short.sum()} linear (<=3h), {int(rest.sum())} from {other} + offset")

    out = pd.concat({k: v.stack() for k, v in W.items()}, axis=1).reset_index()
    out.columns = ["dt", "city", "temp", "rh", "ws"]
    out = out.sort_values(["dt", "city"])  # same order as the sample: Karaj then Tehran for each hour
    clean = pd.DataFrame({
        "city": out.city.values,
        "time": out.dt.dt.strftime("%Y-%m-%dT%H:%M").values,
        "temperature_2m": out.temp.round(1).values,
        "relative_humidity_2m": out.rh.clip(0, 100).round().astype(int).values,
        "wind_speed_10m": out.ws.round(1).values,
    })
    fl = flags.stack().rename("flags").reset_index()
    fl.columns = ["time", "city", "flags"]
    fl = fl[fl["flags"] != ""].copy()
    fl["time"] = fl["time"].dt.strftime("%Y-%m-%dT%H:%M")
    return clean, fl[["city", "time", "flags"]]


# ------------------------------------------------------------------ climate normals
def clean_normals(path, log):
    F = "climate_normals.csv"
    df = read_raw(path)
    log.add(F, "load", len(df), "read")
    log.add(F, "city: non-canonical spelling", (~df.city.isin(["Tehran", "Karaj"])).sum(), "mapped")
    df["city"] = df.city.str.strip().str.lower().map(CITY_MAP)
    for c in ("month", "hour", "temp_normal_c"):
        df[c] = pd.to_numeric(df[c], errors="coerce")
    h24 = df.hour == 24
    log.add(F, "hour = 24", h24.sum(), "interpreted as hour 0 (dropped if hour 0 exists)")
    df.loc[h24, "hour"] = 0
    n0 = len(df)
    df = df.drop_duplicates()
    log.add(F, "exact duplicates", n0 - len(df), "dropped")
    df = df.groupby(["city", "month", "hour"], as_index=False)["temp_normal_c"].first()

    grid = pd.MultiIndex.from_product([["Karaj", "Tehran"], range(1, 13), range(24)], names=["city", "month", "hour"])
    s = df.set_index(["city", "month", "hour"])["temp_normal_c"].reindex(grid)
    # Fahrenheit check vs neighbouring hours (circular)
    fixed = []
    for (city, m, h), v in s.items():
        if pd.isna(v):
            continue
        nb = np.nanmean([s.get((city, m, (h - 1) % 24)), s.get((city, m, (h + 1) % 24))])
        if v - nb > 12 and abs((v - 32) * 5 / 9 - nb) < 3:
            s[(city, m, h)] = round((v - 32) * 5 / 9, 1)
            fixed.append(f"{city},{m},{h}: {v}->{s[(city, m, h)]}")
    log.add(F, "value in Fahrenheit (vs neighbouring hours)", len(fixed), "converted", "; ".join(fixed))
    miss = s[s.isna()].index.tolist()
    for city, m, h in miss:
        s[(city, m, h)] = round(np.nanmean([s.get((city, m, (h - 1) % 24)), s.get((city, m, (h + 1) % 24))]), 1)
    log.add(F, "missing (city, month, hour)", len(miss), "filled with mean of neighbouring hours",
            "; ".join(f"{c},{m},{h}" for c, m, h in miss))
    out = s.rename("temp_normal_c").reset_index()
    return out


# ------------------------------------------------------------------ model
def daily_features(peaks, weather):
    w = weather.assign(day=pd.to_datetime(weather.time).dt.date)
    T = w.groupby("day").temperature_2m.mean().rename("temp")
    d = peaks.merge(T, left_on="gdate", right_index=True, how="left")
    d["friday"] = d.gdate.map(lambda x: int(x.weekday() == 4))
    d["thursday"] = d.gdate.map(lambda x: int(x.weekday() == 3))
    d["holiday"] = d.gdate.map(lambda x: int(is_holiday(x)))
    d["nowruz"] = d.gdate.map(lambda x: int(is_nowruz(x)))
    d["t_index"] = (pd.to_datetime(d.gdate) - pd.Timestamp(d.gdate.min())).dt.days
    d["temp_lag1"] = d.temp.shift(1).fillna(d.temp)
    return d


def design(d, base, extended=False):
    cdd = np.maximum(0, d.temp - base)
    hdd = np.maximum(0, base - d.temp)
    cols = {"intercept": np.ones(len(d)), "cdd": cdd, "hdd": hdd, "friday": d.friday, "holiday": d.holiday}
    if extended:
        teff = 0.7 * d.temp + 0.3 * d.temp_lag1
        cols.update({"cdd": np.maximum(0, teff - base), "hdd": np.maximum(0, base - teff),
                     "cdd2": np.maximum(0, teff - base) ** 2, "thursday": d.thursday,
                     "nowruz": d.nowruz, "trend_per_day": d.t_index})
    return pd.DataFrame(cols)


def ols(X, y):
    beta, *_ = np.linalg.lstsq(X.values.astype(float), y.values.astype(float), rcond=None)
    return pd.Series(beta, index=X.columns)


def metrics(y, p):
    y, p = np.asarray(y, float), np.asarray(p, float)
    return {"mae": float(np.mean(np.abs(y - p))), "mape": float(np.mean(np.abs(y - p) / y) * 100),
            "r2": float(1 - np.sum((y - p) ** 2) / np.sum((y - y.mean()) ** 2))}


def choose_base_temp(train, extended=False, grid=np.arange(12, 24.01, 0.5)):
    """pick base temperature with blocked 5-fold CV on the TRAIN data only
    (contiguous blocks, so every season is validated and the test set is never touched)"""
    folds = np.array_split(np.arange(len(train)), 5)
    res = []
    for b in grid:
        maes = []
        for f in folds:
            tr, va = train.drop(index=train.index[f]), train.iloc[f]
            beta = ols(design(tr, b, extended), tr.peak_mw)
            maes.append(metrics(va.peak_mw, design(va, b, extended) @ beta)["mae"])
        res.append((b, float(np.mean(maes))))
    res = pd.DataFrame(res, columns=["base_temp_c", "val_mae"])
    return float(res.loc[res.val_mae.idxmin(), "base_temp_c"]), res

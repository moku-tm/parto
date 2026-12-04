# Parto design (v0.5): Energy Weather

**Palette (0.14.0, owner-defined, exact):** navy #26425A (primary), blue #86A8CF (accent), amber #F2B84B (highlight), dark #0B1422, light #F2F3F6. Levels: green #86A8CF, yellow #F2B84B, orange #E8893A, red #D9534F. All colours live in assets/css/tokens.css; JS reads them with getComputedStyle.

**Concept.** Parto is a weather app whose weather is energy: the sky over your county shows the grid's mood, the big number is today's load, and every module reads like a forecast. «پرتو، هواشناسی انرژی محله‌ی تو».

The sky is the brand: navy #26425A to blue #86A8CF on calm days, warming toward amber, orange and red as the grid tightens. The load of the selected county picks the sky.

## Bright element per screen

| Screen | The one rich moment | Everything else |
| --- | --- | --- |
| Public home | The living sky behind the header (gradient follows the county's load, sun/moon at Tehran's hour) | Translucent modules, white type |
| County detail | Same sky; county name and big number morph in from home | Modules |
| من همراهم | The round button whose ring fills and whose counter rolls | Calm copy |
| Alerts / survey / هوش مصنوعی | The sky (province state) | Modules, empty states |
| Login | A calm sky | Solid card, plain form |
| Control room | The hero «بار فعلی استان» on the same living sky; the 24h load chart is the second moment | Flat neutral chrome |

## Sky states (load = electricity load ÷ capacity, same thresholds as `Levels::electricity`)

| Level | Word | Mood | Stops (top → bottom, neighbouring palette colours) |
| --- | --- | --- | --- |
| green (< 80%) | عادی | clear, calm | navy2 #26425A → p2 #86A8CF |
| yellow (< 90%) | مراقب | late afternoon | #26425A → #6F8FB3 → #D9B46A |
| orange (< 97%) | پیک | dusk | #1F3A52 → #8A6A55 → #E8893A |
| red | بحران | night falling, warm danger tint | #0B1422 → #3A2633 → #B4463F |

- Each state is its own fixed layer; changing state crossfades `opacity` over 600ms.
- An ink veil (midnight, 50% at the top to 0 at 60% height) keeps the header AA with white type on every state. Modules carry their own midnight tint so small text stays AA where the sky is light. The brief asked for 18–24%; I solved for what AA needs at the lightest point of each sky (`--module-a`: light 36% calm, 50% مراقب, 50% پیک, 32% بحران; dark 30–40%). `--on-sky-2` is 88% white and `--on-sky-3` 80%.
- Sun or moon: one large soft radial circle. Its position (`transform`) follows the hour in Asia/Tehran. Night (19:00–06:00) is a smaller, cooler moon.
- Dark theme deepens the veil one step (night). Light theme shows the sky as is.

## Type (Dastkhat Round 1.220, variable only; Vazirmatn before 1.0.0)

| Role | Size / weight |
| --- | --- |
| Display number (load %) | 96px / 200, tabular |
| County name | 32px / 500 |
| Module value | 32–40px / 300 |
| Heading (page title, sheet title) | 24px / 700 |
| Body | 15px / 400, line-height 1.75 |
| Label (module label, small meta) | 13px / 500 |
| Caption | 12px / 400 |

Letter-spacing is 0 everywhere (Persian script). There are no uppercase labels. Numbers that change use `font-variant-numeric: tabular-nums` (Persian digits via `ss01`).

## Spacing (8px grid)

The scale is 4 · 8 · 12 · 16 · 20 · 24 · 32 · 40 · 48 · 64. Screen padding is 20 on mobile. A module's inner padding is 16, the gap between modules is 12, and nothing touches an edge.

## Colour roles

- **On sky:** `--on-sky` #FFFFFF (primary), `--on-sky-2` rgba(255,255,255,.78) (secondary), `--on-sky-3` rgba(255,255,255,.64) (labels). All are checked for AA against the sampled backgrounds.
- **Modules:** `rgba(15,31,48,var(--module-a))` with `backdrop-filter: blur(24px)`, a 1px `rgba(255,255,255,.14)` hairline, radius 22, and no shadow.
- **Chrome (admin, sheets):** page `--body`, app `--bg`, cards `--card`, inner boxes `--soft`, hairlines `--line`, text `--ink`. The primary action, active tab and active rail icon use `--deep`; the active menu and selected row use `--p`. The detail card uses `--grad-det` and the avatar and logo use `--grad-av`. Muted text uses `--mute` for 15px+ and icons; small muted text uses `--muted` #5F6878, a darker `--mute`, because #7D8597 is 3.4:1 on --bg.
- **Status (meaning only):** ok #22A06B, warn #E8A84A, hot #E58A5C, bad #E5484D. The AQI bar uses these as flat segments.
- **Green hour:** a leaf icon plus a soft green underline (#3FB68B at 70%).

## Motion tokens

- `--ease-out` cubic-bezier(.32,.72,0,1)
- `--spring` cubic-bezier(.34,1.3,.64,1)
- `--dur-micro` 180ms (press), `--dur-ui` 280ms (UI), `--dur-page` 420ms (page, sheet), `--dur-sky` 600ms (sky crossfade)

| Moment | Motion |
| --- | --- |
| Theme | View Transition, circular reveal from the toggle |
| Page | View Transition, 8px RTL slide; `county-name` and `county-num` morph between home and detail |
| County swipe | Header text crossfades; sky crossfades 600ms; big number counts to the new value |
| First load | Modules rise 8px and fade, 40ms stagger |
| Rings / chart | Draw in once (stroke-dashoffset, which is transform-free but compositor-cheap; the only non transform/opacity animation, approved in the brief) |
| Support tap | Spring press (.94 → 1); ring fills; digits roll (per-digit translateY) |
| Sheets | Slide up with a dim backdrop; drag down to close |

There are no loops, pulses or shimmer. `prefers-reduced-motion` turns everything off.

## Public home, mobile (390)

```
┌──────────────────────────────┐  sky (fixed, full window)
│ پرتو                 ☾   ≡   │  top bar on sky (theme, county list)
│                              │
│            کرج               │  county name 32/500
│            ۷۸٪               │  96/200 tabular
│        شبکه آرامه             │  status word
│      ۱۲° · هوا: متوسط         │  temp + AQI word
│          ● ○ ○ ○ ○ ○          │  pager dots (swipe ←→ between counties)
│                              │
│ ┌ هشدار فعال: ... ──────────┐ │  calm alert banner (only if any)
│ ┌ ۲۴ ساعت آینده ────────────┐ │
│ │ اکنون ۱۴ ۱۵ ۱۶ ۱۷ ...      │ │  hourly strip, scroll-snap
│ │  ◔   ◔  🍃  ◔  ◔            │ │  state icon, leaf on green hours
│ │ ۷۸٪ ۷۴٪ ۶۹٪ ...            │ │
│ └───────────────────────────┘ │
│ ┌ برق و گاز ────────────────┐ │
│ │   ◯ ۷۸٪        ◯ ۸۷        │ │  two thin rings
│ │   عادی         پایدار       │ │
│ └───────────────────────────┘ │
│ ┌ کیفیت هوا ──┐ ┌ ساعت سبز ──┐ │  two half-width modules
│ │ ۹۲ متوسط    │ │ ۱۳ تا ۱۶    │ │
│ │ ▬▬▬●▬▬▬▬    │ │ لباسشویی…   │ │
│ └────────────┘ └────────────┘ │
│ ┌ من همراهم ────────────────┐ │
│ │        (  ♥  )             │ │  round button, ring, rolling counter
│ │  ۱۲۴ نفر امروز همراه شدن    │ │
│ │  یک لامپ اضافه رو خاموش کن  │ │
│ └───────────────────────────┘ │
│ ╭ خانه هشدارها همراهم نظر هوش‌مصنوعی╮│  glass tab bar
└──────────────────────────────┘
```

On desktop the sky fills the window and the column is 448px, centred.

## Control room, desktop (1440)

```
┌───────────────────────────────────────────────────────────────────┐
│ پرتو        ( نمای کلی | نقشه | شبیه‌ساز | هشدارها | ... )   ⌕ 🔔 ☺ │
├──┬────────────────────────────────────────────────────────────────┤
│▣ │ نمای کلی استان                       ۱۱ آذر ۱۴۰۵               │
│◫ │ ┌ sky hero ───────────────┐ ┌ tiles 2×2 ──┐ ┌ chart ──────────┐ │
│◩ │ │ بار فعلی استان   نمایشی │ │ ۱۸   کاربر  │ │ ۲۴ ساعت بار      │ │
│⚠ │ │ ۱٬۸۵۹ مگاوات   ۸۹٪      │ │ ~~~~        │ │  ░░ area ░░  ─ ─ │ │
│▤ │ │ ◯◯◯◯◯◯ six mini rings   │ │ ۱۲۴ همراهم  │ │  green band      │ │
│⚙ │ │ [ارسال هشدار][شبیه‌سازی] │ │ ~~~~        │ │  crosshair+tip   │ │
│  │ └─────────────────────────┘ └─────────────┘ └──────────────────┘ │
│  │ filters ──────────────────────────────────────────────────────── │
│  │ ┌ dark ops ─────────────────────────────────────────────────────┐ │
│  │ │ list: ● کرج  ۱٬۳۴۰ …        │ detail (crossfade) → sheet      │ │
│  │ └──────────────────────────────────────────────────────────────┘ │
└──┴────────────────────────────────────────────────────────────────┘
```

The rail never scrolls; it shrinks to fit any height (v0.3.1 rule).


## 0.16.0: glass, squared, responsive

- Every surface on the sky (cards, banner, chips, tab bar, map controls) is one glass recipe: `--glass-tint` (dark tint at `--module-a`), a 1px `--module-line` edge, `blur(18px) saturate(140%)`, one soft shadow. Without backdrop-filter the tint goes nearly opaque.
- Corners are square with a small radius: cards 12px (`--r-lg`), inner tiles, buttons and chips 8px (`--r-sm`), dots 2 to 3px. Nothing is a pill or a circle except radio inputs and the sun/moon.
- Amber `#F2B84B` is the one accent: the active tab, the ask button, the support button, the green-hour icon. Level colours come only from `--lv-*`.
- Home order: hero (province carousel, big load %, one status sentence and one action) → four tiles (electricity, gas, temperature, air, each with its source) → ask the assistant → 24-hour forecast → map → green hour → «من همراهم».
- Mobile first from 360px with a bottom tab bar (44px+ targets, safe-area aware). From 768px cards sit on a two-column grid. From 1200px the tab bar becomes a vertical rail on the right, home is 5fr | 7fr with the map beside the hero, other pages stay in a 760px column.


## 0.17.0: پوستهٔ تازهٔ پنل کاربر

The public panel now follows the reference shell: mint frame, rounded paper window, circular icon rail, pastel cards (pink, peach, lavender, mint, rose), black active state, and a chat page with a conversation list. Tokens and shell live in `assets/css/ui.css` (light = pastel, dark = navy ink); Parto-specific pieces in `assets/css/public.css`. Levels show as small dots (`--lv-*`) on pastel cards. The control room uses the same shell (admin.css maps the old navy tokens to the pastel set); only the live screen keeps the 0.16 look.

## 0.18.0: home dashboard and tabbed province page

**Home (`/`).** Built like LOS `dashboard.js`: `.home-wrap` holds `.home-main` and `aside.home-panel` (315px above 1320, below the content at 860 and under). Intro: greeting, Jalali date and Tehran time, a change-province pill, and an active-alerts pill. `.bento` is a 12-column grid with dense flow. The now-card (`s-8`) gives the verdict from `Dashboard::verdict`: yes is mint, wait is peach, no is pink or rose. Next to it are the green-hour tile (`s-4`) and the gas, temperature and air tiles. Tiles span 12, 6 or 4 by how many there are; temperature and air appear only when the data is real. Below these come the curve card, the province filter grid, the map and the ask-assistant card. The panel holds the province, the Locator pill, up to four alerts (or a calm state) and «من همراهم».

**Curve card (`partials/curve-card.php`).** It has up to three tabs: today, next 24 hours, last 7 days. A tab exists only when it has at least two values. Estimated series say «برآورد»; the IGMC week says «دادهٔ واقعی». Bars are heights relative to the max. The current hour and the green window are marked, and on dense series only every other label shows (every fourth under 640).

**Province page (`/county/{slug}`).** It has a head, summary stat cards, a compact now-card, then `nav.tabs[data-ptabs]` with panes `[data-pane]`. The tabs are elec and gas (always), air (only if temperature or air is real), towns (only if the province has districts), and alerts (only if there are active alerts). Each tab is a real link `?tab=key`. The server renders the chosen pane, or the first one if the key is unknown. `tabs.js` switches panes without a fetch and updates the URL with `history.replaceState`, so Back and a reload return to the same tab.

**Breakpoints.** They match LOS: above 1320 (wide panel), 1320 (s-8/s-4 become full and half), 860 (single column, panel below, 2-column bento), 640 (single column cards, stat cards in pairs). Tab bars scroll horizontally with the scrollbar hidden.

**Data rules.** Only API and database values are shown. Load, gas and district shares carry «برآورد». A card or tab whose data is missing is not rendered.

## 0.18.1: cleanup (unslop rules)

No gradients, glows or split-colour cards: pastel cards are one flat colour, and the frame is solid `#bdebdc`. Each action appears once on a page: alerts and province search live only in the header. Status shows as one dot per card (`.lv-dot`). Chart time axes are LTR.

## 0.18.2: skills pass

Chart bars are a neutral step (`--text` at 14%). The current bar takes `--accent` and the green window takes `--mint`; level colors stay on the dots, not on the bars. Stat cards carry a label, a number and a note, with no icon. The headline names the state; the greeting sits in the subline. Spacing follows the 4px grid (bento gap 12, panel padding 16).

## 0.19.0: control room «داده‌ها»

`/admin/data` has four flat pastel cards, one per dataset (peaks, hourly weather, climate normals, load model), with row count, range and the latest source. Below them, the upload form and the column formats sit next to the recent uploads. At 860 and under these stack into one column; the cards go 4, then 2 at 1320, then 1 at 640. The preview shows four number cards (valid, new, existing, rejected), the first 20 valid rows and the rejected lines, then «ثبت» or «انصراف». Each dataset page has a single line chart: a neutral ink line, a faint area and the latest point in `--accent`, with an LTR axis. Below the chart are the table and that dataset's uploads.

## 0.19.1: data tabs, logo, drawer rail, control-room map

- **Logo.** A flat navy hexagon (`#0f1f5c`) with rounded corners and a white P drawn with a round stroke. It is used as `assets/icons/logo.svg` in both rails, as the favicon and as the PNG app icons. Single colour, no gradient.
- **Drawer rail (desktop only, above 860).** Closed by default at 77px. The toggle opens it to 232px, with the labels beside the icons. The state is kept per shell in `localStorage` and applied as `html[data-rail="open"]` before render. Only the grid columns and the label opacity animate, and motion is off under reduced motion. Under 860 the bottom bar stays as it was.
- **`/admin/data` tabs.** A `.tabs` strip under the header: همه، پیک، هواشناسی، نرمال اقلیمی، مدل، دما و پیک.
- **Uploads.** The file input is a Persian picker: a ghost «انتخاب فایل» button with the file name beside it.
- **Preview.** Shows the column mapping as chips. An ignored column is an outline chip labelled «نادیده».
- **Filters.** Province, city and month selects navigate on change, with no «نمایش» button.
- **Comparison charts.** `data-chart` takes an optional second series, drawn as a dashed accent line with a small legend. The model tab uses it for actual versus predicted peak.
- **«دما و پیک».** Four number cards and an SVG scatter (`PartoCharts.scatter`): neutral dots, a dashed accent fit line, muted tick labels and a hover tooltip. Units sit in `bdi`.
- **Control-room map.** A level summary strip on top and the map as a full-width card. The province list sits beside the map above 1320, and below the map in two columns under 1320. Under 860 the list folds into `details`. Under 640 the layer tools sit under the map and the map is 60vh tall. Pin labels are hidden at the country zoom on narrow screens, and overlapping pins are thinned.

## 0.19.2: centred search, hover rail, mobile drawer and sheets

- **Header.** A three-column grid: title at the start, search centred (240 to 440px, no keycap), round icon buttons at the end. Under 860 it becomes a flex row, with 44px round buttons and the search shown as an icon.
- **Desktop rail.** Closed by default. On hover, or keyboard focus, it widens to 232px over the content after a 120ms delay, with a soft shadow; the page does not shift. The top button pins it open.
- **Mobile popups.** The menu drawer is the only one that slides in from the right: full height, 320px or 86vw, rounded on the inner edge. Every other popup is a bottom sheet with a grip: search, account, dialogs, chat history, the FAB menu and message menus.
- **Assistant.** No verdict chip and no province picker. The answer text carries the verdict.

## 0.19.3: thinking steps, rail account row, launch and reset

- **Thinking steps.** While the assistant works, steps appear live one under another, each rising in with a spinner that turns into a check. After the answer they fold into one quiet row: check icon, «تفکر انجام شد», the step count in muted text and a chevron that turns 180° when open.
- **Rail account row.** The avatar sits at the bottom of the rail. When the rail widens it becomes a full-width row with the name in 500 and the email in muted LTR text.
- **Launch card.** The first card on settings spans the full width: a count chip and a three-column checklist (2 at 1320, 1 at 640), with a check or cross for each item and a muted style for optional ones.
- **Reset card.** The last card on settings has an inset danger border, a password field, a checkbox for settings and one danger button. It is the only red surface on the page.
- **Share image.** 1200×630, the light page background with the logo centred.

## 0.19.4: bill check

`/bill` is a narrow page with one form card: the bill ID and payment ID fields side by side, then the check button. Under 640 they stack and the button is full width. Errors sit in danger colour under their own field, and the field gets a danger border. The result is a plain card: the bill type as the title, four facts (toman, rial, year, period; two columns on phones) and one primary action. Under it is a centred muted line saying the payment is made in the official system.

## 0.19.5: support orb, quieter chat, location ask

`/support` is a centred column with no cards.
- A level-dot chip names the province.
- Under it is a 280px orb (236px under 640) made of two hairline circles, one of them dashed.
- Inside the orb is a 148px round button (128px under 640) with a thin progress ring.
- The button has three states:
  - Ready: accent fill, with three soft ripples spreading out of it. The ripples are hidden under reduced motion.
  - Done: success fill, and the ring fills.
  - Calm: `--bg-2` and muted.
- Below the orb are the state line, the count, a two-column stats strip between hairlines, and a `details` row explaining how it works.

The chat page drops nested panels.
- On desktop the conversation list is a column with an end hairline.
- Thinking steps sit behind a start hairline.
- Facts are an inline row above a top hairline, and only appear on request.
- Suggestion chips are outlined.

The location ask is a standard sheet with an accent pin mark, three checked notes and «نه، ممنون» / «ادامه».

## 0.19.6: rail fits, FAB inside frame

The desktop rail never scrolls. Below 780px of height, rail buttons are 38px with 6px gaps; below 640px they are 34px with 2px gaps. The desktop FAB sits 24px inside the frame's bottom-start corner. Icon buttons always centre their glyph.

## 1.0.1: engineered card tints

- Brand palette and UI shell unchanged. The six pastel card colours are now fixed tints of a brand or level colour over white: calm `--mint` 35% of #86A8CF = #D5E1EE, watch `--peach` 35% of #F2B84B = #FAE6C0, peak `--pink` 30% of #E8893A = #F8DCC4, crisis `--rose` 40% of #D9534F = #F0BAB9, neutral `--lavender` 14% of #0F1F5C = #DDE0E8, secondary `--sand` 22% of #F2B84B = #FCEFD7. Ink #19151D on every tint is AAA.
- Light chart colours and `--marker` (now pale amber) follow the same tints.


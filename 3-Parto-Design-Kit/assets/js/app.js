/* پرتو · رفتار داشبورد */
(() => {
  const fa = n => String(n).replace(/\d/g, d => '۰۱۲۳۴۵۶۷۸۹'[d]);
  const $ = s => document.querySelector(s);

  /* ---------- Theme ---------- */
  const root = document.documentElement;
  const setTheme = t => {
    root.dataset.theme = t;
    document.querySelectorAll('[data-theme-set]').forEach(b => b.classList.toggle('on', b.dataset.themeSet === t));
    try { localStorage.setItem('parto-theme', t); } catch (e) {}
  };
  try { const saved = localStorage.getItem('parto-theme'); if (saved) setTheme(saved); } catch (e) {}
  document.querySelectorAll('[data-theme-set]').forEach(b => b.addEventListener('click', () => setTheme(b.dataset.themeSet)));

  /* ---------- Greeting & clock (Tehran time) ---------- */
  const tick = () => {
    const now = new Date();
    const h = +new Intl.DateTimeFormat('en-US', { hour: 'numeric', hour12: false, timeZone: 'Asia/Tehran' }).format(now);
    const part = h < 5 ? 'شب بخیر' : h < 12 ? 'صبح بخیر' : h < 17 ? 'عصر بخیر' : 'شب بخیر';
    $('#greeting').textContent = `${part}، پل`;
    const d = new Intl.DateTimeFormat('fa-IR-u-ca-persian', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Tehran' }).format(now);
    const t = new Intl.DateTimeFormat('fa-IR', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Tehran' }).format(now);
    $('#clock').textContent = `${d}، ساعت ${t}`;
  };
  tick(); setInterval(tick, 30000);

  /* ---------- Meter ---------- */
  requestAnimationFrame(() => setTimeout(() => { $('#meter').style.width = '78%'; }, 200));

  /* ---------- Chart (sample hourly load, % of capacity) ---------- */
  const today = [66,63,61,60,60,62,66,70,73,75,76,77,74,72,72,74,78,85,89,90,88,84,78,71];
  const next  = [78,85,89,90,88,84,78,71,66,63,61,60,60,62,66,70,73,75,76,77,74,72,72,74];
  const NORMAL = 75, MIN = 50;
  const bars = $('#bars'), hours = $('#hours');
  const draw = (data, startHour) => {
    bars.innerHTML = ''; hours.innerHTML = '';
    data.forEach((v, i) => {
      const hr = (startHour + i) % 24;
      const extra = v - NORMAL >= 3 ? v - NORMAL : 0, base = extra ? NORMAL : v;
      const scale = x => ((x - (x === base ? MIN : 0)) / (100 - MIN)) * 100;
      const b = document.createElement('div');
      b.className = 'bar' + (startHour !== 0 && i === 0 ? ' now' : '');
      b.innerHTML = `<span class="tip">ساعت ${fa(String(hr).padStart(2,'0'))}:۰۰ · ${fa(v)}٪</span>
        <div class="top" style="height:0"></div><div class="base" style="height:0"></div>`;
      bars.appendChild(b);
      setTimeout(() => {
        b.querySelector('.base').style.height = scale(base) + '%';
        b.querySelector('.top').style.height = extra ? (extra / (100 - MIN)) * 100 + '%' : '0';
        if (!extra) b.querySelector('.top').style.display = 'none';
      }, 60 + i * 25);
      const s = document.createElement('span');
      s.textContent = (startHour !== 0 && i === 0) ? 'الان' : (i % 2 === 0 ? fa(hr) : '');
      hours.appendChild(s);
    });
  };
  draw(today, 0);
  document.querySelectorAll('.seg button').forEach(btn => btn.addEventListener('click', () => {
    document.querySelectorAll('.seg button').forEach(x => x.classList.remove('on'));
    btn.classList.add('on');
    btn.dataset.range === 'today' ? draw(today, 0) : draw(next, 16);
  }));

  /* ---------- Provinces (from parto.moku.ir, 12 Azar 1405) ---------- */
  const P = [
    ['تهران',78,7,'ok'],['هرمزگان',90,28,'watch'],['آذربایجان غربی',88,-2,'watch'],['کردستان',87,6,'watch'],
    ['زنجان',85,1,'watch'],['آذربایجان شرقی',84,1,'watch'],['فارس',84,15,'watch'],['گیلان',83,9,'watch'],
    ['قزوین',82,2,'watch'],['قم',82,11,'watch'],['همدان',81,9,'watch'],['سمنان',81,1,'watch'],['اصفهان',80,9,'watch'],
    ['لرستان',80,12,'ok'],['گلستان',79,10,'ok'],['البرز',79,5,'ok'],['کرمانشاه',79,13,'ok'],['چهارمحال و بختیاری',79,12,'ok'],
    ['کرمان',78,9,'ok'],['خراسان رضوی',77,8,'ok'],['خراسان جنوبی',77,13,'ok'],['خراسان شمالی',77,0,'ok'],
    ['خوزستان',77,21,'ok'],['اردبیل',76,0,'ok'],['یزد',76,10,'ok'],['سیستان و بلوچستان',75,17,'ok'],['بوشهر',75,22,'ok'],
    ['ایلام',75,11,'ok'],['کهگیلویه و بویر احمد',75,12,'ok'],['مرکزی',74,7,'ok'],['مازندران',73,10,'ok']
  ];
  const ST = { ok: 'عادی', watch: 'مراقب', peak: 'پیک', crisis: 'بحران' };
  let filter = 'watch', selected = 'هرمزگان', q = '';
  const list = $('#list'), detail = $('#detail');

  const renderList = () => {
    const rows = P.filter(p => (filter === 'all' || p[3] === filter) && p[0].includes(q));
    if (!rows.find(r => r[0] === selected) && rows[0]) selected = rows[0][0];
    list.innerHTML = rows.length ? rows.map(([n, l, t, s]) => `
      <button class="row ${n === selected ? 'on' : ''}" data-n="${n}">
        <span class="dot">${n[0]}\u200d</span>
        <span class="nm"><b>${n}</b><small>دما ${fa(t)}° · ${n === 'تهران' ? 'استان تو' : 'برآورد'}</small></span>
        <span class="st">${ST[s]}</span>
        <span class="pc">${fa(l)}٪</span>
      </button>`).join('') : '<p style="color:#8F96BC;padding:12px">استانی با این نام پیدا نشد</p>';
    list.querySelectorAll('.row').forEach(r => r.addEventListener('click', () => { selected = r.dataset.n; renderList(); }));
    renderDetail();
  };

  const renderDetail = () => {
    const p = P.find(x => x[0] === selected); if (!p) return;
    const [n, l, t, s] = p;
    const real = n === 'تهران';
    const gas = real ? 94 : 90 + (n.length % 8), aqi = real ? 96 : 60 + (n.charCodeAt(0) % 50), hum = real ? 76 : 40 + (n.length * 3) % 45;
    detail.innerHTML = `
      <div class="d-head">
        <div><div class="l">جزئیات استان</div><div class="name">${n}</div></div>
        <div class="c"><div class="l">وضعیت</div><b>${ST[s]}</b></div>
        <div class="e"><div class="l">اوج احتمالی</div><b>۱۹:۰۰</b></div>
      </div>
      <div class="tiles">
        <div class="tile"><div class="v">${fa(l)}٪</div><div class="k">بار برق</div></div>
        <div class="tile"><div class="v">${fa(gas)}</div><div class="k">فشار گاز از ۱۰۰</div></div>
        <div class="tile"><div class="v">${fa(aqi)}</div><div class="k">کیفیت هوا AQI</div></div>
        <div class="tile add" role="button" tabindex="0"><div><span>+</span>افزودن هشدار</div></div>
      </div>
      <div class="d-foot">
        <div><div class="l">دما</div><b>${fa(t)}°</b></div>
        <div><div class="l">رطوبت</div><b>${fa(hum)}٪</b></div>
        <div><div class="l">ساعت سبز</div><b>۱۲ تا ۱۵</b></div>
        <span class="grow"></span>
        <button class="btn btn-orchid">من همراهم</button>
      </div>`;
  };

  document.querySelectorAll('.tabs button').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('.tabs button').forEach(x => x.classList.remove('on'));
    b.classList.add('on'); filter = b.dataset.f; renderList();
  }));
  $('#q').addEventListener('input', e => { q = e.target.value.trim(); renderList(); });
  renderList();

  /* ---------- Palette ---------- */
  const groups = [
    ['رنگ‌های برند', [
      ['سرمه‌ای پرتو', '#0F1F5C', '--brand', 'رنگ لوگو، دکمهٔ اصلی'],
      ['سرمه‌ای عمیق', '#0B163F', '--navy-900', 'ناوبری، پنل تیره'],
      ['شب', '#070F2E', '--navy-950', 'پس‌زمینهٔ پنل استان‌ها'],
      ['سرمه‌ای روشن', '#1B2F7A', '--navy-700', 'هاور دکمه، گرادیان'],
      ['نیلی', '#3A4FB8', '--indigo-500', 'نمودار در حالت تیره'],
      ['ارکیده', '#C68BB5', '--orchid', 'تأکید، گزینهٔ فعال'],
      ['ارکیده تیره', '#A9659A', '--orchid-600', 'متن تأکیدی'],
      ['ارکیده کم‌رنگ', '#F3E4EE', '--orchid-100', 'پس‌زمینهٔ نشان‌ها'],
      ['آبی پرتو', '#8EC5FF', '--sky', 'نور، ابتدای گرادیان']
    ]],
    ['خنثی‌ها', [
      ['مه', '#EEE8F0', '--mist', 'پس‌زمینهٔ صفحه'],
      ['سطح', '#FFFFFF', '--surface', 'کارت‌ها'],
      ['سطح دوم', '#F7F3F8', '--surface-2', 'کاشی‌ها و فیلدها'],
      ['خط', '#E6DEE8', '--line', 'جداکننده'],
      ['جوهر', '#0E1530', '--ink', 'متن اصلی'],
      ['کم‌رنگ', '#6B6F86', '--muted', 'متن فرعی'],
      ['کم‌رنگ ۲', '#A9AECB', '--muted-2', 'متن روی تیره']
    ]],
    ['وضعیت شبکه', [
      ['عادی', '#22B07D', '--ok', 'نقطه و نوار'],
      ['متن عادی', '#167A57', '--ok-text', 'متن روی روشن'],
      ['مراقب', '#F2B544', '--watch', 'نقطه و نوار'],
      ['متن مراقب', '#8A5A00', '--watch-text', 'متن روی روشن'],
      ['پیک', '#F47C3C', '--peak', 'اوج مصرف'],
      ['بحران', '#E5484D', '--crisis', 'نقطه و نوار'],
      ['متن بحران', '#B42318', '--crisis-text', 'متن روی روشن']
    ]]
  ];
  const grads = [
    ['گرادیان پرتو', 'linear-gradient(270deg,#8EC5FF,#C68BB5 55%,#E7A9CF)', '--grad-ray', '#8EC5FF → #C68BB5 → #E7A9CF'],
    ['گرادیان برند', 'linear-gradient(160deg,#C68BB5,#7E6AA6 45%,#1B2F7A)', '--grad-brand', '#C68BB5 → #7E6AA6 → #1B2F7A'],
    ['گرادیان عمق', 'linear-gradient(135deg,#1B2F7A,#0F1F5C 55%,#0B163F)', '--grad-deep', '#1B2F7A → #0F1F5C → #0B163F']
  ];
  const sw = (name, bg, tok, code, use) => `
    <button class="sw" data-copy="${code}">
      <div class="c" style="background:${bg}"></div>
      <div class="meta"><b>${name}</b><code>${code}</code><span class="tok">var(${tok})</span>${use ? `<small style="color:var(--muted);font-size:12px">${use}</small>` : ''}</div>
      <span class="copied">کپی شد</span>
    </button>`;
  const [brandName, brandList] = groups[0];
  $('#pal-brand-wrap').innerHTML = `<div class="pal-group" style="margin-top:0"><h4>${brandName}</h4><div class="swatches" style="grid-template-columns:repeat(3,1fr)">${brandList.map(([n,h,t,u]) => sw(n,h,t,h,u)).join('')}</div></div>`;
  $('#palette-groups').innerHTML = groups.slice(1).map(([g, items]) => `
    <div class="pal-group"><h4>${g}</h4><div class="swatches">${items.map(([n,h,t,u]) => sw(n,h,t,h,u)).join('')}</div></div>`).join('') +
    `<div class="pal-group"><h4>گرادیان‌ها</h4><div class="grad-row">${grads.map(([n,g,t,c]) => sw(n,g,t,c,'')).join('')}</div></div>`;
  document.querySelectorAll('.sw').forEach(el => el.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(el.dataset.copy); } catch (e) {}
    el.classList.add('done'); setTimeout(() => el.classList.remove('done'), 1200);
  }));

  /* ---------- Reveal on scroll ---------- */
  const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } }), { threshold: .08 });
  document.querySelectorAll('.reveal').forEach(el => io.observe(el));
})();

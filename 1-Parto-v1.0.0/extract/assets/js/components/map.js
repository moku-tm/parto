(function () {
  'use strict';

  const P = window.Parto;
  if (!P) return;

  const STYLE_BASE = 'https://static.neshan.org/sdk/maplibre/styles/';
  const METRICS = [['elec', 'برق'], ['gas', 'گاز'], ['temp', 'دما'], ['air', 'هوا']];
  let sdkPromise = null;

  const isDark = () => document.documentElement.getAttribute('data-theme') === 'dark';
  const styleUrl = () => STYLE_BASE + (isDark() ? 'dark' : 'light') + '.json';
  const tempLevel = (t) => (t < 0 ? 'red' : t < 6 ? 'orange' : t < 12 ? 'yellow' : 'green');
  const SUB_IN = 7;
  const SUB_OUT = 6.5;
  const FAR_ZOOM = 5.6;
  const LEVEL_RANK = { red: 4, orange: 3, yellow: 2, green: 1 };
  const numOf = (s) => Number(String(s).replace(/[۰-۹]/g, (d) => '۰۱۲۳۴۵۶۷۸۹'.indexOf(d)).replace(/[^0-9.-]/g, '')) || 0;
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const fa = (n) => (window.Parto && window.Parto.faDigits ? window.Parto.faDigits(String(n)) : String(n));

  function loadSdk(js, css) {
    if (window.maplibregl) return Promise.resolve(window.maplibregl.default || window.maplibregl);
    if (sdkPromise) return sdkPromise;
    sdkPromise = new Promise((resolve, reject) => {
      if (!document.querySelector('link[data-neshan-css]')) {
        const link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = css;
        link.setAttribute('data-neshan-css', '');
        document.head.appendChild(link);
      }
      const script = document.createElement('script');
      script.src = js;
      script.async = true;
      script.onload = () => (window.maplibregl ? resolve(window.maplibregl.default || window.maplibregl) : reject(new Error('sdk')));
      script.onerror = () => { sdkPromise = null; reject(new Error('sdk')); };
      document.head.appendChild(script);
    });
    return sdkPromise;
  }

  function ringsOf(geometry) {
    if (!geometry) return [];
    if (geometry.type === 'Polygon') return [geometry.coordinates[0]];
    if (geometry.type === 'MultiPolygon') return geometry.coordinates.map((polygon) => polygon[0]);
    if (geometry.type === 'Point') return [[geometry.coordinates]];
    return [];
  }

  function boundsOf(features) {
    let minX = Infinity; let minY = Infinity; let maxX = -Infinity; let maxY = -Infinity;
    features.forEach((feature) => ringsOf(feature.geometry).forEach((ring) => ring.forEach(([x, y]) => {
      minX = Math.min(minX, x); minY = Math.min(minY, y); maxX = Math.max(maxX, x); maxY = Math.max(maxY, y);
    })));
    if (!Number.isFinite(minX)) return null;
    const pad = 0.02;
    return [[minX - pad, minY - pad], [maxX + pad, maxY + pad]];
  }

  function centerOf(feature) {
    const ring = ringsOf(feature.geometry).sort((a, b) => b.length - a.length)[0] || [];
    if (!ring.length) return null;
    const sum = ring.reduce((acc, [x, y]) => [acc[0] + x, acc[1] + y], [0, 0]);
    return [sum[0] / ring.length, sum[1] / ring.length];
  }

  function tipHtml(p) {
    const head = `<b>${esc(p.name)}</b>`;
    return `${head}<span class="map-tip-big num">${esc(p.ratio)}٪</span><span>برق ${esc(p.word)}، گاز ${esc(p.gasWord)}</span><span>دما ${esc(p.temp)}°، هوا ${esc(p.aqiWord)}</span>`;
  }

  function subProps(item, province) {
    const num = (v) => (v === null || v === undefined ? null : fa(Math.round(Number(v))));
    return {
      sub: true,
      name: item.name,
      slug: item.slug,
      province: province ? province.name : '',
      ratio: num(item.ratio),
      level: item.elec_level || '',
      gas: num(item.gas),
      gasLevel: item.gas_level || '',
      temp: num(item.temp),
      tempValue: item.temp,
      tempLevel: item.temp_level || '',
      aqi: num(item.aqi),
      airLevel: item.air_level || '',
      estimate: !!item.estimate,
    };
  }

  function subTipHtml(p, sources) {
    const tag = (src) => (src ? `<span class="map-tip-src">${esc(src)}</span>` : '');
    const rows = [];
    if (p.ratio !== null) rows.push(`<span>برق ${esc(p.ratio)}٪ ${tag(p.estimate ? 'برآورد' : sources.load)}</span>`);
    if (p.gas !== null) rows.push(`<span>گاز ${esc(p.gas)} ${tag(p.estimate ? 'برآورد' : sources.gas)}</span>`);
    if (p.temp !== null) rows.push(`<span>دما ${esc(p.temp)}° ${tag(sources.temp)}</span>`);
    if (p.aqi !== null) rows.push(`<span>هوا ${esc(p.aqi)} ${tag(sources.air)}</span>`);
    return `<b>${esc(p.name)}</b><span class="map-tip-sub">${esc(p.province)}</span>${rows.join('')}`;
  }

  function addLayers(map, data) {
    if (map.getSource('counties')) return;
    const polygon = ['match', ['geometry-type'], ['Polygon', 'MultiPolygon'], true, false];
    map.addSource('counties', { type: 'geojson', data, promoteId: 'slug' });
    map.addLayer({ id: 'counties-fill', type: 'fill', source: 'counties', filter: polygon, paint: { 'fill-opacity': 0 } });
  }

  function buildTools(el, state, onChange) {
    const tools = document.createElement('div');
    tools.className = 'map-tools';
    const group = (label, items, key, multi) => {
      const box = document.createElement('div');
      box.className = 'map-tool';
      box.setAttribute('role', multi ? 'group' : 'radiogroup');
      box.setAttribute('aria-label', label);
      items.forEach(([value, text]) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'map-chip';
        b.textContent = text;
        const sync = () => {
          const on = multi ? !!state[value] : state[key] === value;
          b.classList.toggle('is-on', on);
          b.setAttribute(multi ? 'aria-pressed' : 'aria-checked', on ? 'true' : 'false');
        };
        if (!multi) b.setAttribute('role', 'radio');
        b.addEventListener('click', () => {
          if (multi) state[value] = !state[value]; else state[key] = value;
          box.querySelectorAll('.map-chip').forEach((c) => c._sync());
          onChange(multi ? value : key);
        });
        b._sync = sync;
        sync();
        box.appendChild(b);
      });
      tools.appendChild(box);
    };
    group('لایهٔ داده', METRICS, 'metric', false);
    el.appendChild(tools);
  }

  P.component('map', (el) => {
    const canvas = el.querySelector('[data-map-canvas]');
    const status = el.querySelector('[data-map-status]');
    const tip = el.querySelector('[data-map-tip]');
    const mode = el.dataset.mode || 'province';
    const parse = (sel) => {
      try { return JSON.parse(el.querySelector(sel).textContent || '{}'); } catch (e) { return { type: 'FeatureCollection', features: [] }; }
    };
    const data = parse('[data-map-data]');
    if (!Array.isArray(data.features)) data.features = [];
    const focusFeatures = data.features.filter((f) => f.properties.focus);
    const bounds = boundsOf(mode === 'county' && focusFeatures.length ? focusFeatures : data.features);
    const all = boundsOf(data.features);
    const state = { metric: 'elec' };
    const pinned = mode === 'province' || mode === 'county';
    const focusSlug = el.dataset.focus || '';
    let map = null;
    let lib = null;
    let hovered = null;
    let markers = [];
    let subMarkers = [];
    let subSlug = null;
    let subFloor = SUB_OUT;
    let subTip = false;
    let subToken = 0;
    const subCache = new Map();
    let disposed = false;
    const admin = el.classList.contains('map-admin');
    let homeZoom = null;
    let declutterFrame = 0;
    let unbindList = null;

    const farZoom = () => {
      if (!admin) return FAR_ZOOM;
      if (homeZoom === null && map && all) {
        const cam = map.cameraForBounds(all, { padding: 40 });
        if (cam && Number.isFinite(cam.zoom)) homeZoom = cam.zoom;
      }
      const w = el.clientWidth;
      const lift = w < 640 ? 1.6 : w < 1000 ? 1.1 : 0.7;
      return Math.max(FAR_ZOOM, (homeZoom === null ? 5 : homeZoom) + lift);
    };

    const declutter = () => {
      declutterFrame = 0;
      if (!admin || !map || disposed) return;
      const live = [];
      markers.forEach(({ pin, feature }) => {
        if (subMarkers.length && feature.properties.slug === subSlug) { pin.classList.add('is-hidden'); return; }
        pin.classList.remove('is-hidden');
        live.push({ pin, bonus: 5 });
      });
      subMarkers.forEach(({ pin }) => { pin.classList.remove('is-hidden'); live.push({ pin, bonus: 0 }); });
      const ranked = live
        .map(({ pin, bonus }) => ({
          pin,
          rect: pin.getBoundingClientRect(),
          score: (LEVEL_RANK[pin.dataset.level] || 0) * 10 + bonus,
          value: numOf(pin.querySelector('.map-pin-val').textContent),
        }))
        .filter((r) => r.rect.width > 0 && r.rect.height > 0)
        .sort((a, b) => b.score - a.score || b.value - a.value);
      const kept = [];
      const gap = 2;
      ranked.forEach((r) => {
        const hit = kept.some((k) => r.rect.left < k.right + gap && r.rect.right > k.left - gap && r.rect.top < k.bottom + gap && r.rect.bottom > k.top - gap);
        if (hit) r.pin.classList.add('is-hidden'); else kept.push(r.rect);
      });
    };

    const queueDeclutter = () => {
      if (!admin || declutterFrame || disposed) return;
      declutterFrame = requestAnimationFrame(declutter);
    };

    if (admin && window.matchMedia) {
      const page = el.closest('[data-ui="map-page"]');
      const list = page ? page.querySelector('[data-map-list]') : null;
      if (list) {
        const narrow = window.matchMedia('(max-width: 860px)');
        const keepOpen = () => { if (!narrow.matches && !list.open) list.open = true; };
        if (narrow.matches) list.open = false;
        list.addEventListener('toggle', keepOpen);
        if (narrow.addEventListener) narrow.addEventListener('change', keepOpen);
        unbindList = () => {
          list.removeEventListener('toggle', keepOpen);
          if (narrow.removeEventListener) narrow.removeEventListener('change', keepOpen);
        };
      }
    }

    const fail = () => {
      el.classList.add('is-failed');
      status.textContent = 'نقشه بارگذاری نشد. کلید نقشه یا اتصال اینترنت را بررسی کنید';
    };

    const pinValue = (p) => {
      if (state.metric === 'gas') return p.gas === null ? ['', ''] : [p.gas, p.gasLevel];
      if (state.metric === 'temp') return p.temp === null ? ['', ''] : [p.temp + '°', p.tempLevel || tempLevel(Number(p.tempValue))];
      if (state.metric === 'air') return p.aqi === null ? ['', ''] : [p.aqi, p.airLevel];
      return p.ratio === null ? ['', ''] : [p.ratio + '٪', p.level];
    };

    const syncPins = () => {
      markers.concat(subMarkers).forEach(({ pin, feature }) => {
        const [value, level] = pinValue(feature.properties);
        if (level) pin.dataset.level = level; else delete pin.dataset.level;
        pin.querySelector('.map-pin-val').textContent = value;
      });
      queueDeclutter();
    };

    const hideSubTip = () => {
      if (!subTip) return;
      subTip = false;
      tip.hidden = true;
    };

    const clearSubs = () => {
      subToken++;
      hideSubTip();
      subMarkers.forEach((m) => m.marker.remove());
      subMarkers = [];
      markers.forEach(({ pin }) => pin.classList.remove('is-hidden'));
      subSlug = null;
      queueDeclutter();
    };

    const loadSubs = (slug) => {
      if (subCache.has(slug)) return subCache.get(slug);
      const request = fetch(P.base + '/api/subregions/' + encodeURIComponent(slug), { credentials: 'same-origin', headers: { Accept: 'application/json' } })
        .then((res) => (res.ok ? res.json() : null))
        .catch(() => null)
        .then((body) => {
          if (!body || !body.ok || body.empty || !Array.isArray(body.items) || !body.items.length) subCache.delete(slug);
          return body;
        });
      subCache.set(slug, request);
      return request;
    };

    const showSubs = (slug) => {
      if (!map || !lib || !pinned || slug === subSlug) return;
      clearSubs();
      subSlug = slug;
      const token = subToken;
      loadSubs(slug).then((body) => {
        if (disposed || !map || token !== subToken) return;
        if (!body || !body.ok || body.empty || !Array.isArray(body.items) || !body.items.length) return;
        const sources = body.sources || {};
        body.items.forEach((item) => {
          if (!Number.isFinite(Number(item.lat)) || !Number.isFinite(Number(item.lng))) return;
          const feature = { properties: subProps(item, body.province) };
          const pin = document.createElement('button');
          pin.type = 'button';
          pin.className = 'map-pin is-sub';
          pin.innerHTML = '<span class="map-pin-name"></span><span class="map-pin-val num"></span>';
          pin.querySelector('.map-pin-name').textContent = item.name;
          pin.setAttribute('aria-label', item.name);
          const lngLat = [Number(item.lng), Number(item.lat)];
          pin.addEventListener('click', (e) => {
            e.stopPropagation();
            const point = map.project(lngLat);
            const rect = el.getBoundingClientRect();
            const x = Math.min(Math.max(point.x, 90), rect.width - 90);
            tip.innerHTML = subTipHtml(feature.properties, sources);
            tip.hidden = false;
            tip.style.transform = `translate(${x}px, ${Math.max(point.y - 20, 8)}px) translate(-50%, -100%)`;
            subTip = true;
          });
          subMarkers.push({ pin, feature, marker: new lib.Marker({ element: pin, anchor: 'center' }).setLngLat(lngLat).addTo(map) });
        });
        if (!subMarkers.length) return;
        markers.forEach(({ pin, feature }) => pin.classList.toggle('is-hidden', feature.properties.slug === slug));
        syncPins();
      });
    };

    const provinceAtCenter = () => {
      const c = map.getCanvas();
      const w = c.clientWidth;
      const h = c.clientHeight;
      if (!w || !h || !map.getLayer('counties-fill')) return null;
      const hit = map.queryRenderedFeatures([w / 2, h / 2], { layers: ['counties-fill'] })[0];
      return hit ? hit.properties.slug : null;
    };

    const checkSubs = () => {
      if (!map || !pinned) return;
      const z = map.getZoom();
      if (z < subFloor) {
        subFloor = SUB_OUT;
        if (subSlug !== null) clearSubs();
        return;
      }
      if (z < SUB_IN) return;
      const slug = mode === 'county' ? focusSlug : provinceAtCenter();
      if (slug && slug !== subSlug) showSubs(slug);
    };

    const placeMarkers = () => {
      markers.forEach((m) => m.marker.remove());
      markers = [];
      if (!pinned) return;
      data.features.forEach((feature) => {
        if (mode === 'county' && feature.properties.slug !== focusSlug) return;
        const center = centerOf(feature);
        if (!center) return;
        const pin = document.createElement('button');
        pin.type = 'button';
        pin.className = 'map-pin';
        pin.innerHTML = '<span class="map-pin-name"></span><span class="map-pin-val num"></span>';
        pin.querySelector('.map-pin-name').textContent = feature.properties.name;
        pin.setAttribute('aria-label', feature.properties.name);
        pin.addEventListener('click', (e) => { e.stopPropagation(); select(feature.properties); });
        markers.push({ pin, feature, marker: new lib.Marker({ element: pin, anchor: 'center' }).setLngLat(center).addTo(map) });
      });
      syncPins();
    };

    const select = (props) => {
      const feature = data.features.find((f) => f.properties.slug === props.slug);
      const b = feature ? boundsOf([feature]) : null;
      if (map && b && pinned) {
        subFloor = 0;
        map.fitBounds(b, { padding: mode === 'county' ? 24 : 48, maxZoom: 8.5, duration: 700 });
        map.once('moveend', () => { if (map) subFloor = Math.min(SUB_OUT, map.getZoom() - 0.5); });
        showSubs(props.slug);
      }
      el.dispatchEvent(new CustomEvent('parto:county', { detail: props, bubbles: true }));
    };

    const applyMetric = () => {
      syncPins();
    };

    const onStyle = () => {
      addLayers(map, data);
      applyMetric();
      el.classList.add('is-ready');
      status.textContent = '';
    };

    const onToolChange = () => {
      if (map) applyMetric();
    };

    const onMove = (e) => {
      if (subTip) return;
      const feature = e.features && e.features[0];
      if (!feature) return;
      if (hovered !== null && hovered !== feature.id) map.setFeatureState({ source: 'counties', id: hovered }, { hover: false });
      hovered = feature.id;
      map.setFeatureState({ source: 'counties', id: hovered }, { hover: true });
      map.getCanvas().style.cursor = 'pointer';
      tip.innerHTML = tipHtml(feature.properties);
      tip.hidden = false;
      const rect = el.getBoundingClientRect();
      const x = Math.min(Math.max(e.point.x, 90), rect.width - 90);
      tip.style.transform = `translate(${x}px, ${Math.max(e.point.y - 16, 8)}px) translate(-50%, -100%)`;
    };

    const onLeave = () => {
      if (subTip) return;
      if (hovered !== null) map.setFeatureState({ source: 'counties', id: hovered }, { hover: false });
      hovered = null;
      tip.hidden = true;
      map.getCanvas().style.cursor = '';
    };

    const onClick = (e) => {
      const feature = e.features && e.features[0];
      if (feature) select(feature.properties);
    };

    const onTheme = () => {
      if (!map) return;
      const next = styleUrl();
      if (next !== map.__partoStyle) { map.__partoStyle = next; map.setStyle(next, { diff: false }); }
    };

    if (mode === 'province') buildTools(el, state, onToolChange);

    let waiter = null;
    const start = () => loadSdk(el.dataset.sdkJs, el.dataset.sdkCss).then((maplibregl) => {
      if (disposed) return;
      lib = maplibregl;
      const pad = 2;
      map = new maplibregl.Map({
        container: canvas,
        style: styleUrl(),
        apiKey: el.dataset.key,
        bounds: bounds || undefined,
        fitBoundsOptions: { padding: mode === 'county' ? 24 : 40 },
        center: bounds ? undefined : [50.8, 35.9],
        zoom: bounds ? undefined : 8,
        minZoom: 4,
        maxZoom: 17,
        maxBounds: all ? [[all[0][0] - pad, all[0][1] - pad], [all[1][0] + pad, all[1][1] + pad]] : undefined,
        attributionControl: false,
        cooperativeGestures: mode === 'county',
        dragRotate: false,
        pitchWithRotate: false,
        trackResize: true,
        rtl: { lazy: false },
      });
      map.__partoStyle = styleUrl();
      if (mode === 'province') map.addControl(new maplibregl.NavigationControl({ showCompass: false }), 'top-left');
      map.on('error', (e) => { if (e && e.error && /api key/i.test(String(e.error.message || ''))) fail(); });
      map.on('style.load', onStyle);
      map.once('load', () => { placeMarkers(); checkSubs(); });
      const far = () => el.classList.toggle('is-far', map.getZoom() < farZoom());
      map.on('zoom', far);
      map.once('load', far);
      if (admin) {
        map.on('resize', () => { homeZoom = null; far(); });
        map.on('moveend', queueDeclutter);
      }
      map.on('mousemove', 'counties-fill', onMove);
      map.on('mouseleave', 'counties-fill', onLeave);
      map.on('click', 'counties-fill', onClick);
      if (pinned) {
        map.on('moveend', checkSubs);
        map.on('movestart', hideSubTip);
        map.on('click', hideSubTip);
      }
      document.addEventListener('parto:theme', onTheme);
    }).catch(fail);

    if (el.clientWidth > 0 || !window.ResizeObserver) {
      start();
    } else {
      waiter = new ResizeObserver(() => {
        if (el.clientWidth <= 0 || disposed) return;
        waiter.disconnect();
        waiter = null;
        start();
      });
      waiter.observe(el);
    }

    return () => {
      disposed = true;
      if (waiter) waiter.disconnect();
      if (declutterFrame) cancelAnimationFrame(declutterFrame);
      if (unbindList) unbindList();
      document.removeEventListener('parto:theme', onTheme);
      markers.forEach((m) => m.marker.remove());
      subMarkers.forEach((m) => m.marker.remove());
      if (map) map.remove();
      map = null;
    };
  });
})();

/* =========================================================
   Weather Forecast  -  assets/js/app.js
   One script for every page.
   - PHP prints window.APP (user, current city, favorites ...) in each page
   - <body data-page="..."> tells this file which page code to run
   - Live weather: Open-Meteo (free, no API key needed)
   - Saved data (searches, favorites, settings): PHP + MySQL through api.php
   ========================================================= */
'use strict';

const APP  = window.APP || {};
const PAGE = document.body.dataset.page || '';

/* ---------------------------------------------------------
   1. CONFIG
   --------------------------------------------------------- */
const API = {
  geo: 'https://geocoding-api.open-meteo.com/v1/search',
  wx:  'https://api.open-meteo.com/v1/forecast',
  aq:  'https://air-quality-api.open-meteo.com/v1/air-quality',
  rev: 'https://api.bigdatacloud.net/data/reverse-geocode-client',
  radar: 'https://api.rainviewer.com/public/weather-maps.json',
};
const CACHE_MS = 10 * 60 * 1000;           // reuse API responses for 10 min

const POPULAR = [
  { name: 'New York', admin: 'New York',        country: 'United States',        lat: 40.7128, lon: -74.0060, emoji: '🗽' },
  { name: 'London',   admin: 'England',         country: 'United Kingdom',       lat: 51.5072, lon: -0.1276,  emoji: '🎡' },
  { name: 'Tokyo',    admin: 'Tokyo',           country: 'Japan',                lat: 35.6762, lon: 139.6503, emoji: '🗼' },
  { name: 'Sydney',   admin: 'New South Wales', country: 'Australia',            lat: -33.8688, lon: 151.2093, emoji: '🎭' },
  { name: 'Dubai',    admin: 'Dubai',           country: 'United Arab Emirates', lat: 25.2048, lon: 55.2708,  emoji: '🏙️' },
];

/* ---------------------------------------------------------
   2. SMALL HELPERS
   --------------------------------------------------------- */
const el = (id) => document.getElementById(id);
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const txt = (id, v) => { const n = el(id); if (n) n.textContent = v; };
const html = (id, v) => { const n = el(id); if (n) n.innerHTML = v; };
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const clamp = (n, a, b) => Math.min(b, Math.max(a, n));
const sameCity = (a, b) => a && b && a.name === b.name && Math.abs(a.lat - b.lat) < 0.5 && Math.abs(a.lon - b.lon) < 0.5;

let toastTimer;
function toast(msg, type = 'info') {
  const t = el('toast');
  t.textContent = msg;
  t.className = 'toast show ' + type;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { t.className = 'toast'; }, 3400);
}

/* ---------------------------------------------------------
   3. STATE (comes from MySQL through PHP)
   --------------------------------------------------------- */
const state = {
  city: APP.city,
  units: APP.units || { temp: 'C', wind: 'kmh' },
  favorites: APP.favorites || [],
  recents: APP.recents || [],
  notif: APP.notif || {},
};

/* unit formatting */
const T  = (c) => Math.round(state.units.temp === 'F' ? c * 9 / 5 + 32 : c);
const tu = () => '°' + state.units.temp;
const W  = (k) => Math.round(state.units.wind === 'mph' ? k * 0.621371 : k);
const wu = () => (state.units.wind === 'mph' ? 'mph' : 'km/h');
const fmtVis = (m) => {
  const km = (m ?? 10000) / 1000;
  if (state.units.wind === 'mph') return (km * 0.621371).toFixed(km >= 16 ? 0 : 1) + ' mi';
  return (km >= 10 ? Math.round(km) : km.toFixed(1)) + ' km';
};

/* ---------------------------------------------------------
   4. WEATHER API LAYER (Open-Meteo)
   --------------------------------------------------------- */
async function getJSON(url) {
  const ctrl = new AbortController();
  const timer = setTimeout(() => ctrl.abort(), 15000);
  try {
    const r = await fetch(url, { signal: ctrl.signal });
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return await r.json();
  } finally { clearTimeout(timer); }
}

const cache = new Map();
async function cached(key, loader) {
  const hit = cache.get(key);
  if (hit && Date.now() - hit.t < CACHE_MS) return hit.v;
  const v = await loader();
  cache.set(key, { t: Date.now(), v });
  return v;
}
const ck = (c) => `${(+c.lat).toFixed(2)},${(+c.lon).toFixed(2)}`;

function loadWeather(c) {
  return cached('w' + ck(c), () => {
    const p = new URLSearchParams({
      latitude: c.lat, longitude: c.lon, timezone: 'auto', forecast_days: 7,
      current: 'temperature_2m,relative_humidity_2m,apparent_temperature,is_day,precipitation,weather_code,cloud_cover,pressure_msl,wind_speed_10m,wind_direction_10m,wind_gusts_10m',
      hourly: 'temperature_2m,relative_humidity_2m,dew_point_2m,precipitation_probability,precipitation,weather_code,wind_speed_10m,uv_index,visibility,is_day',
      daily: 'weather_code,temperature_2m_max,temperature_2m_min,sunrise,sunset,uv_index_max,precipitation_sum,precipitation_probability_max,wind_speed_10m_max,wind_gusts_10m_max',
    });
    return getJSON(`${API.wx}?${p}`);
  });
}
function loadAQ(c) {
  return cached('a' + ck(c), () => {
    const p = new URLSearchParams({
      latitude: c.lat, longitude: c.lon, timezone: 'auto',
      current: 'us_aqi,pm10,pm2_5,carbon_monoxide,nitrogen_dioxide,sulphur_dioxide',
    });
    return getJSON(`${API.aq}?${p}`);
  });
}
async function geocode(q, count = 6) {
  const p = new URLSearchParams({ name: q, count, language: 'en', format: 'json' });
  const d = await getJSON(`${API.geo}?${p}`);
  return (d.results || []).map((r) => ({
    name: r.name, admin: r.admin1 || '', country: r.country || '', lat: r.latitude, lon: r.longitude,
  }));
}
async function reverseGeocode(lat, lon) {
  try {
    const d = await getJSON(`${API.rev}?latitude=${lat}&longitude=${lon}&localityLanguage=en`);
    return { name: d.city || d.locality || 'My location', admin: d.principalSubdivision || '', country: d.countryName || '', lat, lon };
  } catch { return { name: 'My location', admin: '', country: '', lat, lon }; }
}

/* WMO weather codes -> label + emoji */
function wmo(code, isDay = 1) {
  if (code === 0) return isDay ? { label: 'Sunny', icon: '☀️' } : { label: 'Clear', icon: '🌙' };
  if (code <= 2)  return isDay ? { label: 'Partly Cloudy', icon: '⛅' } : { label: 'Partly Cloudy', icon: '☁️' };
  if (code === 3) return { label: 'Cloudy', icon: '☁️' };
  if (code === 45 || code === 48) return { label: 'Foggy', icon: '🌫️' };
  if (code >= 51 && code <= 57) return { label: 'Drizzle', icon: '🌦️' };
  if (code >= 61 && code <= 67) return { label: 'Rainy', icon: '🌧️' };
  if (code >= 71 && code <= 77) return { label: 'Snow', icon: '❄️' };
  if (code >= 80 && code <= 82) return { label: 'Showers', icon: '🌧️' };
  if (code === 85 || code === 86) return { label: 'Snow showers', icon: '🌨️' };
  if (code >= 95) return { label: 'Thunderstorm', icon: '⛈️' };
  return { label: 'Unknown', icon: '🌡️' };
}

/* pull the pieces every page needs out of the API response */
function derive(w) {
  const cur = w.current;
  const key = cur.time.slice(0, 13);
  let i = w.hourly.time.findIndex((t) => t.startsWith(key));
  if (i < 0) i = 0;
  return { cur, i, h: w.hourly, d: w.daily, wm: wmo(cur.weather_code, cur.is_day) };
}

const DIRS = ['N', 'NE', 'E', 'SE', 'S', 'SW', 'W', 'NW'];
const DIRS_LONG = ['North', 'North East', 'East', 'South East', 'South', 'South West', 'West', 'North West'];
const dirIdx = (deg) => Math.round(deg / 45) % 8;
const uvLabel = (v) => (v < 3 ? 'Low' : v < 6 ? 'Moderate' : v < 8 ? 'High' : v < 11 ? 'Very High' : 'Extreme');
const dayName = (iso) => new Date(iso + 'T00:00:00').toLocaleDateString('en-US', { weekday: 'short' });
const fmtDate = (iso) => new Date(iso + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
const hourLabel = (iso) => { const h = +iso.slice(11, 13); return `${h % 12 || 12} ${h < 12 ? 'AM' : 'PM'}`; };
const timeLabel = (iso) => { const h = +iso.slice(11, 13); return `${String(h % 12 || 12).padStart(2, '0')}:${iso.slice(14, 16)} ${h < 12 ? 'AM' : 'PM'}`; };
const regionOf = (c) => [c.admin, c.country].filter(Boolean).filter((v, i, a) => a.indexOf(v) === i && v !== c.name).join(', ');

/* ---------------------------------------------------------
   5. SVG / CHART HELPERS
   --------------------------------------------------------- */
let gradId = 0;
function lineChart(vals, labels, o = {}) {
  const w = 1100, h = o.h || 280, pl = 50, pr = 24, pt = 28, pb = 40, id = 'g' + (++gradId);
  const lo = o.min ?? Math.floor(Math.min(...vals)) - 1;
  const hi = o.max ?? Math.ceil(Math.max(...vals)) + 1;
  const x = (i) => pl + (vals.length > 1 ? (i * (w - pl - pr)) / (vals.length - 1) : (w - pl - pr) / 2);
  const y = (v) => pt + ((hi - v) / ((hi - lo) || 1)) * (h - pt - pb);
  let d = '';
  vals.forEach((v, i) => {
    if (!i) d += `M${x(0)},${y(v)}`;
    else { const mx = (x(i - 1) + x(i)) / 2; d += ` C${mx},${y(vals[i - 1])} ${mx},${y(v)} ${x(i)},${y(v)}`; }
  });
  const area = `${d} L${x(vals.length - 1)},${h - pb} L${x(0)},${h - pb} Z`;
  const grid = [lo, (lo + hi) / 2, hi].map((t) =>
    `<line class="gl" x1="${pl}" x2="${w - pr}" y1="${y(t)}" y2="${y(t)}"/><text x="${pl - 10}" y="${y(t) + 4}" text-anchor="end">${Math.round(t)}${o.unit || ''}</text>`).join('');
  const every = o.every || 1;
  const xl = labels.map((l, i) => (i % every ? '' : `<text x="${x(i)}" y="${h - 12}" text-anchor="middle">${esc(l)}</text>`)).join('');
  const dots = vals.map((v, i) =>
    `<circle class="dt" cx="${x(i)}" cy="${y(v)}" r="${o.dotR || 5}"/>` +
    (o.values && !(i % (o.valEvery || 1)) ? `<text class="vl" x="${x(i)}" y="${y(v) - 12}" text-anchor="middle">${Math.round(v)}${o.unit || ''}</text>` : '')).join('');
  return `<svg viewBox="0 0 ${w} ${h}" role="img" aria-label="${esc(o.label || 'chart')}">
    <defs><linearGradient id="${id}" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#38b6ff" stop-opacity=".45"/><stop offset="1" stop-color="#38b6ff" stop-opacity="0"/></linearGradient></defs>
    ${grid}<path d="${area}" fill="url(#${id})"/><path class="ln" d="${d}"/>${dots}${xl}</svg>`;
}

const AQI_BANDS = [
  { min: 0,   max: 50,  name: 'Good',      color: '#2ecc71', range: '0-50',    desc: 'Air quality is satisfactory' },
  { min: 51,  max: 100, name: 'Moderate',  color: '#f1c40f', range: '51-100',  desc: 'Acceptable; sensitive people should take care' },
  { min: 101, max: 150, name: 'Unhealthy', color: '#ff9f1c', range: '101-150', desc: 'Sensitive groups may feel effects' },
  { min: 151, max: 200, name: 'Poor',      color: '#ff5a4d', range: '151-200', desc: 'Everyone may begin to feel health effects' },
  { min: 201, max: 500, name: 'Very Poor', color: '#b5179e', range: '201+',    desc: 'Health warning: avoid outdoor activity' },
];
const aqiBand = (v) => AQI_BANDS.find((b) => v <= b.max) || AQI_BANDS[4];
const aqiPos = (v) => {            // 0..1 position across the 5 equal-width bands
  const i = AQI_BANDS.findIndex((b) => v <= b.max);
  const idx = i < 0 ? 4 : i, b = AQI_BANDS[idx];
  return clamp((idx + clamp((v - b.min) / ((b.max - b.min) || 1), 0, 1)) / 5, 0, 1);
};

function gaugeSVG(aqi) {
  const cx = 200, cy = 200, r = 150;
  const pt = (deg) => [cx + r * Math.cos((deg * Math.PI) / 180), cy + r * Math.sin((deg * Math.PI) / 180)];
  const arcs = AQI_BANDS.map((b, i) => {
    const a0 = 180 + i * 36 + 1.5, a1 = 180 + (i + 1) * 36 - 1.5;
    const [x0, y0] = pt(a0), [x1, y1] = pt(a1);
    return `<path d="M${x0},${y0} A${r},${r} 0 0 1 ${x1},${y1}" stroke="${b.color}" stroke-width="30" fill="none" stroke-linecap="butt"/>`;
  }).join('');
  const ang = 180 + aqiPos(aqi) * 180, [nx, ny] = [cx + (r - 38) * Math.cos((ang * Math.PI) / 180), cy + (r - 38) * Math.sin((ang * Math.PI) / 180)];
  return `<svg viewBox="0 0 400 230" role="img" aria-label="AQI gauge">${arcs}
    <line x1="${cx}" y1="${cy}" x2="${nx}" y2="${ny}" stroke="#fff" stroke-width="5" stroke-linecap="round"/>
    <circle cx="${cx}" cy="${cy}" r="11" fill="#fff"/></svg>`;
}

function compassSVG(deg) {
  const ticks = Array.from({ length: 24 }, (_, i) => {
    const a = (i * 15 * Math.PI) / 180, r1 = i % 6 ? 92 : 86, r2 = 100;
    return `<line x1="${110 + r1 * Math.sin(a)}" y1="${110 - r1 * Math.cos(a)}" x2="${110 + r2 * Math.sin(a)}" y2="${110 - r2 * Math.cos(a)}" stroke="rgba(255,255,255,.45)" stroke-width="${i % 6 ? 1 : 2}"/>`;
  }).join('');
  return `<svg viewBox="0 0 220 220" role="img" aria-label="Wind compass"><circle class="ring" cx="110" cy="110" r="100"/>${ticks}
    <text x="110" y="32" text-anchor="middle">N</text><text x="196" y="115" text-anchor="middle">E</text>
    <text x="110" y="200" text-anchor="middle">S</text><text x="24" y="115" text-anchor="middle">W</text>
    <g id="needle" class="needle-g" style="transform-origin:110px 110px;transform:rotate(${(deg + 180) % 360}deg);transition:transform .8s">
      <polygon class="needle" points="110,48 122,112 110,102 98,112" style="transform:none"/>
      <polygon class="tail" points="110,172 118,112 102,112" style="transform:none"/></g>
    <circle cx="110" cy="110" r="6" fill="#fff"/></svg>`;
}

/* ---------------------------------------------------------
   6. OUR SERVER API (api.php -> MySQL)
   --------------------------------------------------------- */
async function api(action, data = {}) {
  let r, j;
  try {
    r = await fetch(APP.api || 'api.php', {
      method: 'POST', credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': APP.csrf || '' },
      body: JSON.stringify({ action, ...data }),
    });
    j = await r.json();
  } catch { throw new Error('Could not reach the server. Is Apache / MySQL running?'); }
  if (r.status === 401) { location.href = 'login.php'; throw new Error('Please log in again.'); }
  if (!r.ok || !j.ok) throw new Error(j.error || 'Request failed');
  return j;
}

let pendingSnap = !!APP.pendingSnapshot;           // save live weather for the city that was just searched
const cleanCity = (c) => ({ name: c.name, admin: c.admin || '', country: c.country || '', lat: +c.lat, lon: +c.lon });

/** Make `c` the current city and save the search in MySQL. */
async function setCity(c, query = '') {
  const city = cleanCity(c);
  await api('select_city', { ...city, query });
  state.city = city;
  pendingSnap = true;
  state.recents = [city, ...state.recents.filter((r) => !sameCity(r, city))].slice(0, 5);
}
async function pickCity(c, query = '') {
  try { await setCity(c, query); location.href = 'dashboard.php'; }
  catch (e) { toast(e.message, 'error'); }
}
async function snapshot(D) {
  if (!pendingSnap) return;
  pendingSnap = false;
  try { await api('snapshot', { temp: D.cur.temperature_2m, weather: D.wm.label }); } catch { /* not critical */ }
}

const isFav = (c) => state.favorites.some((f) => sameCity(f, c));
async function toggleFav(c) {
  const r = await api('toggle_favorite', cleanCity(c));
  state.favorites = r.favorites;
  toast(r.fav ? `${c.name} added to favorites` : `${c.name} removed from favorites`, r.fav ? 'ok' : 'info');
  return r.fav;
}

function locateMe() {
  return new Promise((resolve, reject) => {
    if (!navigator.geolocation) { reject(new Error('Geolocation is not supported')); return; }
    navigator.geolocation.getCurrentPosition(
      async (p) => resolve(await reverseGeocode(p.coords.latitude, p.coords.longitude)),
      () => reject(new Error('Location permission denied')),
      { timeout: 10000 });
  });
}

/* ---------------------------------------------------------
   7. PAGE CODE
   --------------------------------------------------------- */

/* ---- Dashboard ---- */
async function renderDashboard() {
  const c = state.city, w = await loadWeather(c), D = derive(w), { cur, wm, d } = D;
  txt('dCity', c.name); txt('dRegion', regionOf(c) || ' ');
  txt('dIcon', wm.icon);
  txt('dTemp', T(cur.temperature_2m) + tu());
  txt('dCond', wm.label); txt('dCond2', wm.label);
  txt('dFeels', `Feels like ${T(cur.apparent_temperature)}${tu()}`);
  txt('dHum', Math.round(cur.relative_humidity_2m) + '%');
  txt('dWind', `${W(cur.wind_speed_10m)} ${wu()}`);
  txt('dPres', Math.round(cur.pressure_msl) + ' hPa');
  txt('dVis', fmtVis(D.h.visibility[D.i]));
  html('dWeek', d.time.map((t, k) => {
    const p = d.precipitation_probability_max[k];
    return `<div class="wcol ${k === 0 ? 'today' : ''}">
      <span class="d">${k === 0 ? 'Today' : dayName(t)}</span>
      <span class="ic">${wmo(d.weather_code[k], 1).icon}</span>
      <span class="rainp">${p >= 20 ? '💧 ' + p + '%' : ''}</span>
      <span class="hi">${T(d.temperature_2m_max[k])}°</span>
      <span class="lo">${T(d.temperature_2m_min[k])}°</span></div>`;
  }).join(''));
  paintFavBtn();
  maybeDailyNotify(D, c);
  snapshot(D);
}
function paintFavBtn() {
  const b = el('dFav'), on = isFav(state.city);
  b.textContent = on ? '♥ Saved' : '♡ Save city';
  b.classList.toggle('on', on);
}
function maybeDailyNotify(D, c) {
  if (!state.notif.daily || !('Notification' in window) || Notification.permission !== 'granted') return;
  const today = new Date().toDateString();
  try {
    if (localStorage.getItem('wf_last_daily') === today) return;
    localStorage.setItem('wf_last_daily', today);
  } catch { return; }
  new Notification(`Today in ${c.name}`, {
    body: `${D.wm.label}, ${T(D.d.temperature_2m_max[0])}${tu()} / ${T(D.d.temperature_2m_min[0])}${tu()}. Rain chance ${D.d.precipitation_probability_max[0]}%.`,
  });
}
function bindDashboard() {
  el('dFav').addEventListener('click', async () => {
    try { await toggleFav(state.city); paintFavBtn(); } catch (e) { toast(e.message, 'error'); }
  });
  el('dSearch').addEventListener('submit', async (e) => {
    e.preventDefault();
    const q = el('dSearchInput').value.trim(); if (!q) return;
    try {
      const r = await geocode(q, 1);
      if (!r.length) { toast(`No place found for "${q}"`, 'error'); return; }
      await setCity(r[0], q);
      el('dSearchInput').value = '';
      await renderDashboard();
    } catch (err) { toast(err.message || 'Search failed. Check your connection.', 'error'); }
  });
}

/* ---- Search ---- */
let searchToken = 0;
async function runSearch(q, box = el('sResults')) {
  const token = ++searchToken;
  box.hidden = false;
  box.innerHTML = '<div class="empty">Searching…</div>';
  try {
    const res = await geocode(q, 6);
    if (token !== searchToken) return;
    if (!res.length) { box.innerHTML = '<div class="empty">No matching places found. Try another spelling.</div>'; return; }
    box.innerHTML = res.map((r, i) => `<button type="button" data-i="${i}"><span><b>${esc(r.name)}</b></span><small>${esc([r.admin, r.country].filter(Boolean).join(', '))}</small></button>`).join('');
    box.onclick = (e) => {
      const b = e.target.closest('button[data-i]'); if (!b) return;
      pickCity(res[+b.dataset.i], q);
    };
  } catch { box.innerHTML = '<div class="empty">Search failed. Check your connection.</div>'; }
}

async function renderSearch() {
  html('sRecents', state.recents.map((r, i) => `<button class="pill" data-i="${i}">${esc(r.name)}</button>`).join('') || '<span class="muted">No searches yet.</span>');
  el('sRecents').onclick = (e) => { const b = e.target.closest('.pill'); if (b) pickCity(state.recents[+b.dataset.i]); };
  html('sPopular', POPULAR.map((p, i) => `<button class="city-card" data-i="${i}"><div class="pic">${p.emoji}</div><div class="meta"><b>${esc(p.name)}</b><span id="pop${i}">--°</span></div></button>`).join(''));
  el('sPopular').onclick = (e) => { const b = e.target.closest('.city-card'); if (b) pickCity(POPULAR[+b.dataset.i]); };
  const res = await Promise.allSettled(POPULAR.map(loadWeather));
  res.forEach((r, i) => { if (r.status === 'fulfilled') txt('pop' + i, T(r.value.current.temperature_2m) + tu()); });
}
function bindSearch() {
  el('sForm').addEventListener('submit', (e) => { e.preventDefault(); const q = el('sInput').value.trim(); if (q) runSearch(q); });
  let t;
  el('sInput').addEventListener('input', () => {
    clearTimeout(t);
    const q = el('sInput').value.trim();
    if (q.length < 2) { el('sResults').hidden = true; return; }
    t = setTimeout(() => runSearch(q), 380);
  });
  el('sLocate').addEventListener('click', async () => {
    try { toast('Finding your location…'); await pickCity(await locateMe(), 'My location'); }
    catch (err) { toast(err.message, 'error'); }
  });
}

/* ---- 8.3 Weather detail ---- */
async function renderDetail() {
  const c = state.city, w = await loadWeather(c), D = derive(w), { cur, wm, d, h, i } = D;
  txt('xCity', c.name); txt('xRegion', regionOf(c) || ' ');
  txt('xIcon', wm.icon); txt('xTemp', T(cur.temperature_2m) + tu());
  txt('xCond', wm.label); txt('xFeels', `Feels like ${T(cur.apparent_temperature)}${tu()}`);
  const uv = d.uv_index_max[0];
  const rows = [
    ['i-drop', 'Humidity', Math.round(cur.relative_humidity_2m) + '%'],
    ['i-gauge', 'Pressure', Math.round(cur.pressure_msl) + ' hPa'],
    ['i-eye', 'Visibility', fmtVis(h.visibility[i])],
    ['i-thermo', 'UV Index', `${Math.round(uv)} (${uvLabel(uv)})`],
    ['i-forecast', 'Sunrise', timeLabel(d.sunrise[0])],
    ['i-forecast', 'Sunset', timeLabel(d.sunset[0])],
  ];
  html('xList', rows.map((r) => `<li><span class="ico"><svg class="i"><use href="#${r[0]}"/></svg></span>${r[1]}<b>${esc(r[2])}</b></li>`).join(''));
  const di = dirIdx(cur.wind_direction_10m);
  const mini = [
    ['i-wind', 'Wind', `${W(cur.wind_speed_10m)} ${wu()}`, DIRS[di]],
    ['i-thermo', 'Feels Like', T(cur.apparent_temperature) + tu(), ''],
    ['i-drop', 'Dew Point', T(h.dew_point_2m[i]) + tu(), ''],
    ['i-forecast', 'Cloud Cover', Math.round(cur.cloud_cover) + '%', ''],
  ];
  html('xGrid', mini.map((m) => `<div class="mini"><div class="ttl"><span class="ico"><svg class="i"><use href="#${m[0]}"/></svg></span>${m[1]}</div><div class="val">${esc(m[2])}</div><div class="sub">${esc(m[3])}</div></div>`).join(''));
}

/* ---- 8.4 Hourly ---- */
async function renderHourly() {
  const c = state.city, w = await loadWeather(c), D = derive(w), { h, i } = D;
  txt('hTitle', `Hourly Forecast - ${c.name}`);
  const end = Math.min(i + 24, h.time.length);
  const idx = Array.from({ length: end - i }, (_, k) => i + k);
  html('hCards', idx.map((n, k) => `<div class="hcard ${k === 0 ? 'now' : ''}">
    <div class="t">${k === 0 ? 'Now' : hourLabel(h.time[n])}</div>
    <div class="ic">${wmo(h.weather_code[n], h.is_day[n]).icon}</div>
    <div class="v">${T(h.temperature_2m[n])}°</div>
    <div class="p">💧 ${h.precipitation_probability[n] ?? 0}%</div></div>`).join(''));
  const m = [
    ['i-drop', 'Humidity', Math.round(h.relative_humidity_2m[i]) + '%'],
    ['i-wind', 'Wind', `${W(h.wind_speed_10m[i])} ${wu()}`],
    ['i-drop', 'Precipitation', (h.precipitation_probability[i] ?? 0) + '%'],
    ['i-thermo', 'UV Index', Math.round(h.uv_index[i])],
  ];
  html('hMetrics', m.map((x) => `<div class="metric"><span class="ico"><svg class="i"><use href="#${x[0]}"/></svg></span><div><small>${x[1]}</small><b>${esc(x[2])}</b></div></div>`).join(''));
  html('hChart', lineChart(idx.map((n) => T(h.temperature_2m[n])), idx.map((n) => hourLabel(h.time[n])), { unit: '°', every: 3, values: true, valEvery: 3, label: 'Hourly temperature' }));
}

/* ---- 8.5 7-day ---- */
async function renderWeek() {
  const c = state.city, w = await loadWeather(c), { d } = derive(w);
  txt('wTitle', `7 Day Forecast - ${c.name}`);
  html('wCards', d.time.map((t, k) => `<div class="dcard ${k === 0 ? 'today' : ''}">
    <div class="d">${k === 0 ? 'Today' : dayName(t)}</div>
    <div class="ic">${wmo(d.weather_code[k], 1).icon}</div>
    <div class="hi">${T(d.temperature_2m_max[k])}°</div>
    <div class="lo">${T(d.temperature_2m_min[k])}°</div>
    <div class="rn">💧 ${d.precipitation_probability_max[k] ?? 0}% · ${(d.precipitation_sum[k] ?? 0).toFixed(1)} mm</div></div>`).join(''));
  html('wChart', lineChart(d.precipitation_probability_max.map((v) => v ?? 0), d.time.map((t) => dayName(t)), { unit: '%', min: 0, max: 100, values: true, label: 'Precipitation chance' }));
}

/* ---- 8.6 Rain ---- */
async function renderRain() {
  const c = state.city, w = await loadWeather(c), D = derive(w), { cur, h, d, i } = D;
  txt('rTitle', `Rain Forecast - ${c.name}`);
  const chance = d.precipitation_probability_max[0] ?? 0;
  txt('rChance', chance + '%'); txt('rTotal', (d.precipitation_sum[0] ?? 0).toFixed(1) + ' mm');
  txt('rIcon', chance >= 60 ? '🌧️' : chance >= 30 ? '🌦️' : '⛅');
  const idx = Array.from({ length: Math.min(8, h.time.length - i) }, (_, k) => i + k);
  html('rBars', idx.map((n) => {
    const p = h.precipitation_probability[n] ?? 0;
    return `<div class="bar"><span class="pct">${p}%</span><div class="col" style="height:${Math.max(p, 3) * 2.3}px"></div></div>`;
  }).join(''));
  const old = el('rBars').parentElement.querySelector('.bar-labels');
  if (old) old.remove();
  el('rBars').insertAdjacentHTML('afterend', `<div class="bar-labels">${idx.map((n) => `<span>${hourLabel(h.time[n])}</span>`).join('')}</div>`);
  html('rSide', [
    ['i-wind', 'Wind', `${W(cur.wind_speed_10m)} ${wu()}`],
    ['i-drop', 'Humidity', Math.round(cur.relative_humidity_2m) + '%'],
    ['i-forecast', 'Cloud Cover', Math.round(cur.cloud_cover) + '%'],
  ].map((x) => `<div class="side-card"><div class="ttl"><svg class="i"><use href="#${x[0]}"/></svg>${x[1]}</div><b>${esc(x[2])}</b></div>`).join(''));
}

/* ---- 8.7 Wind ---- */
async function renderWind() {
  const c = state.city, w = await loadWeather(c), D = derive(w), { cur, h, i } = D;
  txt('nTitle', `Wind Details - ${c.name}`);
  const deg = cur.wind_direction_10m ?? 0;
  html('nCompass', compassSVG(deg));
  txt('nSpeed', `${W(cur.wind_speed_10m)} ${wu()}`);
  txt('nFrom', `From ${DIRS_LONG[dirIdx(deg)]}`);
  txt('nGust', `${W(cur.wind_gusts_10m)} ${wu()}`);
  const t = cur.temperature_2m, v = cur.wind_speed_10m;
  const chill = t <= 10 && v > 4.8 ? 13.12 + 0.6215 * t - 11.37 * Math.pow(v, 0.16) + 0.3965 * t * Math.pow(v, 0.16) : cur.apparent_temperature;
  txt('nChill', T(chill) + tu());
  txt('nChartTitle', `Wind Speed (${wu()})`);
  const idx = Array.from({ length: Math.min(13, h.time.length - i) }, (_, k) => i + k);
  html('nChart', lineChart(idx.map((n) => W(h.wind_speed_10m[n])), idx.map((n) => hourLabel(h.time[n])), { min: 0, every: 2, values: true, valEvery: 2, label: 'Wind speed' }));
}

/* ---- 8.8 Air quality ---- */
async function renderAQI() {
  const c = state.city;
  txt('aTitle', `Air Quality Index (AQI) - ${c.name}`);
  const a = await loadAQ(c), cur = a.current;
  const v = Math.round(cur.us_aqi ?? 0), band = aqiBand(v);
  html('aGauge', gaugeSVG(v));
  txt('aValue', v); txt('aCat', band.name); txt('aDesc', band.desc);
  el('aCat').style.color = band.color;
  const rows = [
    ['PM2.5', `${Math.round(cur.pm2_5)} µg/m³`], ['PM10', `${Math.round(cur.pm10)} µg/m³`],
    ['NO2', `${Math.round(cur.nitrogen_dioxide)} µg/m³`], ['SO2', `${Math.round(cur.sulphur_dioxide)} µg/m³`],
    ['CO', `${(cur.carbon_monoxide / 1000).toFixed(1)} mg/m³`],
  ];
  html('aList', rows.map((r) => `<li><span>${r[0]}</span><b>${r[1]}</b></li>`).join(''));
  html('aScale', `<div class="scale-wrap"><div class="scale-seg">${AQI_BANDS.map((b) => `<span style="background:${b.color}"></span>`).join('')}</div>
    <div class="scale-marker" style="left:${aqiPos(v) * 100}%"></div></div>
    <div class="scale-labels">${AQI_BANDS.map((b) => `<div><small>${b.range}</small><b>${b.name}</b></div>`).join('')}</div>`);
}

/* ---- 8.9 Sunrise & sunset ---- */
async function renderSun() {
  const c = state.city, w = await loadWeather(c), { cur, d } = derive(w);
  txt('sunTitle', `Sunrise & Sunset - ${c.name}`);
  txt('sunRise', timeLabel(d.sunrise[0])); txt('sunSet', timeLabel(d.sunset[0]));
  const sr = Date.parse(d.sunrise[0]), ss = Date.parse(d.sunset[0]), now = Date.parse(cur.time);
  const mins = Math.round((ss - sr) / 60000);
  txt('sunDur', `${Math.floor(mins / 60)}h ${String(mins % 60).padStart(2, '0')}m`);
  const night = now < sr || now > ss, p = clamp((now - sr) / (ss - sr), 0, 1);
  const sx = 300 - 260 * Math.cos(Math.PI * p), sy = 200 - 150 * Math.sin(Math.PI * p);
  html('sunArc', `<svg viewBox="0 0 600 240" role="img" aria-label="Sun position">
    <path d="M40,200 A260,150 0 0 1 560,200" fill="none" stroke="rgba(255,255,255,.35)" stroke-width="3" stroke-dasharray="6 8"/>
    <line x1="10" y1="200" x2="590" y2="200" stroke="rgba(255,255,255,.4)" stroke-width="2"/>
    <text x="40" y="226" fill="#b4cdea" font-size="14" text-anchor="middle">${timeLabel(d.sunrise[0])}</text>
    <text x="560" y="226" fill="#b4cdea" font-size="14" text-anchor="middle">${timeLabel(d.sunset[0])}</text>
    <text x="${sx}" y="${sy + 11}" font-size="34" text-anchor="middle" opacity="${night ? .55 : 1}">${night ? '🌙' : '☀️'}</text></svg>`);
}

/* ---- 8.10 Map (Leaflet) ---- */
let map, markerLayer, radarLayer, mapLayerKey = 'temp', mapCities = [];
async function renderMap() {
  const note = el('mapNote');
  if (typeof L === 'undefined') { note.hidden = false; note.textContent = 'The map library could not load. Check your internet connection and reload.'; return; }
  note.hidden = true;
  if (!map) {
    map = L.map('leafletMap', { minZoom: 2 }).setView([state.city.lat, state.city.lon], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 18, attribution: '© OpenStreetMap contributors' }).addTo(map);
    map.zoomControl.setPosition('bottomright');
    map.createPane('radar').style.zIndex = 250;
    markerLayer = L.layerGroup().addTo(map);
  }
  setTimeout(() => map.invalidateSize(), 80);
  map.setView([state.city.lat, state.city.lon], Math.max(map.getZoom(), 5));
  await drawMarkers();
}
async function drawMarkers() {
  const list = [state.city, ...state.favorites, ...state.recents, ...POPULAR];
  mapCities = list.filter((c, i) => list.findIndex((x) => sameCity(x, c)) === i).slice(0, 14);
  const res = await Promise.allSettled(mapCities.map(loadWeather));
  markerLayer.clearLayers();
  mapCities.forEach((c, i) => {
    if (res[i].status !== 'fulfilled') return;
    const D = derive(res[i].value), { cur, h } = D;
    const val = { temp: T(cur.temperature_2m) + '°', rain: (h.precipitation_probability[D.i] ?? 0) + '%', wind: W(cur.wind_speed_10m), pressure: Math.round(cur.pressure_msl) }[mapLayerKey];
    const icon = L.divIcon({ className: '', html: `<div class="wx-pin ${i === 0 ? 'cur' : ''}"><span>${val}</span></div>`, iconSize: [56, 56], iconAnchor: [28, 68], popupAnchor: [0, -70] });
    L.marker([c.lat, c.lon], { icon }).addTo(markerLayer).bindPopup(
      `<div class="pop"><h3>${esc(c.name)}</h3><div><span class="big">${D.wm.icon}</span><b class="big">${T(cur.temperature_2m)}${tu()}</b><span>${esc(D.wm.label)}</span></div>
       <a href="detail.php" class="pop-go" data-i="${i}">View details →</a></div>`);
  });
}
async function setRadar(on) {
  if (radarLayer) { map.removeLayer(radarLayer); radarLayer = null; }
  if (!on) return;
  try {
    const d = await getJSON(API.radar), f = d.radar && d.radar.past && d.radar.past[d.radar.past.length - 1];
    if (f) radarLayer = L.tileLayer(`${d.host}${f.path}/256/{z}/{x}/{y}/2/1_1.png`, { opacity: 0.7, pane: 'radar' }).addTo(map);
  } catch { /* radar overlay is optional */ }
}
function bindMap() {
  el('layerPanel').addEventListener('click', async (e) => {
    const b = e.target.closest('button[data-layer]'); if (!b || !map) return;
    $$('#layerPanel button').forEach((x) => x.classList.toggle('active', x === b));
    mapLayerKey = b.dataset.layer;
    await drawMarkers();
    setRadar(mapLayerKey === 'rain');
  });
  document.addEventListener('click', async (e) => {
    const a = e.target.closest('.pop-go'); if (!a) return;
    e.preventDefault();
    try { await setCity(mapCities[+a.dataset.i]); location.href = 'detail.php'; }
    catch (err) { toast(err.message, 'error'); }
  });
}

/* ---- Favorites ---- */
async function renderFavorites() {
  const box = el('fList');
  if (!state.favorites.length) {
    box.innerHTML = '<div class="empty-state">No favorite cities yet.<br>Open a city on the dashboard and tap <b>♡ Save city</b>, or use <b>+ Add City</b> below.</div>';
    return;
  }
  box.innerHTML = state.favorites.map((f, i) => `<div class="fav-row" data-i="${i}">
    <span class="ic" id="fi${i}">…</span><button class="nm" data-act="open">${esc(f.name)}</button>
    <span class="tp" id="ft${i}">--</span><span class="cd" id="fc${i}">Loading…</span>
    <button class="rm" data-act="rm" aria-label="Remove ${esc(f.name)}">♥</button></div>`).join('');
  box.onclick = async (e) => {
    const b = e.target.closest('button[data-act]'); if (!b) return;
    const f = state.favorites[+b.closest('.fav-row').dataset.i];
    if (b.dataset.act === 'open') { pickCity(f); return; }
    try { await toggleFav(f); renderFavorites(); } catch (err) { toast(err.message, 'error'); }
  };
  const res = await Promise.allSettled(state.favorites.map(loadWeather));
  res.forEach((r, i) => {
    if (r.status !== 'fulfilled') { txt('fc' + i, 'Unavailable'); txt('fi' + i, '—'); return; }
    const D = derive(r.value);
    txt('fi' + i, D.wm.icon); txt('ft' + i, T(D.cur.temperature_2m) + tu()); txt('fc' + i, D.wm.label);
  });
}

/* ---- 8.12 Compare ---- */
async function resolveCity(name) {
  const n = name.trim().toLowerCase();
  const known = [state.city, ...state.favorites, ...state.recents, ...POPULAR].find((c) => c.name.toLowerCase() === n);
  if (known) return known;
  const r = await geocode(name, 1);
  if (!r.length) throw new Error(`Could not find "${name}"`);
  return r[0];
}
async function renderCompare() {
  const a = el('cA'), b = el('cB');
  if (!a.value) a.value = state.city.name;
  if (!b.value) {
    const alt = [...state.favorites, ...state.recents].find((c) => !sameCity(c, state.city));
    b.value = alt ? alt.name : 'Delhi';
  }
  if (!el('cOut').dataset.done) await doCompare();
}
async function doCompare() {
  const out = el('cOut');
  out.innerHTML = '<p class="muted">Comparing…</p>';
  try {
    const [A, B] = await Promise.all([resolveCity(el('cA').value), resolveCity(el('cB').value)]);
    const [wa, wb, qa, qb] = await Promise.all([loadWeather(A), loadWeather(B), loadAQ(A).catch(() => null), loadAQ(B).catch(() => null)]);
    const da = derive(wa), db = derive(wb);
    const head = (c, D) => `<div class="cmp-head"><div><h3>${esc(c.name)}</h3><div class="t">${T(D.cur.temperature_2m)}${tu()}</div><div class="c">${esc(D.wm.label)}</div></div><span class="ic">${D.wm.icon}</span></div>`;
    const aq = (q) => (q && q.current.us_aqi != null ? Math.round(q.current.us_aqi) : 'N/A');
    const rows = [
      ['Feels like', T(da.cur.apparent_temperature) + tu(), T(db.cur.apparent_temperature) + tu()],
      ['Humidity', Math.round(da.cur.relative_humidity_2m) + '%', Math.round(db.cur.relative_humidity_2m) + '%'],
      ['Wind', `${W(da.cur.wind_speed_10m)} ${wu()}`, `${W(db.cur.wind_speed_10m)} ${wu()}`],
      ['Rain chance', (da.d.precipitation_probability_max[0] ?? 0) + '%', (db.d.precipitation_probability_max[0] ?? 0) + '%'],
      ['UV Index', Math.round(da.d.uv_index_max[0]), Math.round(db.d.uv_index_max[0])],
      ['AQI', aq(qa), aq(qb)],
    ];
    out.dataset.done = '1';
    out.innerHTML = `<div class="cmp-grid"><div></div>${head(A, da)}${head(B, db)}
      ${rows.map((r) => `<div class="cmp-cell lbl">${r[0]}</div><div class="cmp-cell">${esc(r[1])}</div><div class="cmp-cell">${esc(r[2])}</div>`).join('')}</div>`;
  } catch (err) {
    out.innerHTML = `<p class="muted">${esc(err.message || 'Comparison failed.')}</p>`;
  }
}
function bindCompare() {
  el('cForm').addEventListener('submit', (e) => { e.preventDefault(); doCompare(); });
}

/* ---- 8.13 Alerts (generated from the forecast) ---- */
let alertsData = [], alertsAll = false;
function buildAlerts(city, w, aq) {
  const { d } = derive(w), out = [], seen = new Set();
  const add = (key, sev, icon, title, msg) => { if (seen.has(title) || !state.notif[key]) return; seen.add(title); out.push({ city, sev, icon, title, msg, date: fmtDate(d.time[0]) }); };
  for (let k = 0; k < Math.min(3, d.time.length); k++) {
    const day = k === 0 ? 'today' : k === 1 ? 'tomorrow' : 'on ' + dayName(d.time[k]);
    const p = d.precipitation_probability_max[k] ?? 0, s = d.precipitation_sum[k] ?? 0;
    if (k < 2 && (p >= 70 || s >= 15)) add('rain', 'rain', '🌧️', 'Heavy Rain Alert', `High chance of heavy rain ${day}.`);
    else if (k < 2 && p >= 50) add('rain', 'rain', '🌦️', 'Rain Alert', `Rain likely ${day} (${p}% chance).`);
    if (d.temperature_2m_max[k] >= 40) add('temp', 'heat', '🔥', 'Heat Wave Alert', `Temperature may rise to ${T(d.temperature_2m_max[k])}${tu()} ${day}.`);
    if (d.temperature_2m_min[k] <= 3) add('temp', 'cold', '🥶', 'Cold Wave Alert', `Temperature may fall to ${T(d.temperature_2m_min[k])}${tu()} ${day}.`);
    if (d.weather_code[k] >= 95) add('severe', 'storm', '⛈️', 'Thunderstorm Alert', `Thunderstorms expected ${day}.`);
    if (d.wind_gusts_10m_max[k] >= 55) add('severe', 'wind', '💨', 'High Wind Alert', `Gusts up to ${W(d.wind_gusts_10m_max[k])} ${wu()} ${day}.`);
  }
  if (aq && aq.current.us_aqi >= 151) add('severe', 'air', '😷', 'Poor Air Quality Alert', `AQI is ${Math.round(aq.current.us_aqi)} right now. Limit outdoor activity.`);
  return out;
}
async function renderAlerts() {
  const box = el('alList');
  box.innerHTML = '<p class="muted">Checking forecasts…</p>';
  const cities = [state.city, ...state.favorites.filter((f) => !sameCity(f, state.city)).slice(0, 4)];
  const res = await Promise.allSettled(cities.map(async (c, i) => [await loadWeather(c), i === 0 ? await loadAQ(c).catch(() => null) : null]));
  alertsData = [];
  res.forEach((r, i) => { if (r.status === 'fulfilled') alertsData.push(...buildAlerts(cities[i], r.value[0], r.value[1])); });
  paintAlerts();
}
function paintAlerts() {
  const box = el('alList'), shown = alertsAll ? alertsData : alertsData.slice(0, 3);
  if (!alertsData.length) box.innerHTML = '<div class="empty-state">🎉 No active weather alerts for your cities.<br>Adjust what you get notified about in notification settings.</div>';
  else box.innerHTML = shown.map((a, i) => `<div class="alert-card sev-${a.sev}" data-i="${i}" tabindex="0" role="button">
    <div class="alert-ico">${a.icon}</div><div><h3>${esc(a.title)}</h3><div class="when">${esc(a.city.name)} - ${esc(a.date)}</div><div>${esc(a.msg)}</div></div>
    <span class="ch"><svg class="i"><use href="#i-chevron"/></svg></span></div>`).join('');
  const more = el('alMore');
  more.hidden = alertsData.length <= 3;
  more.textContent = alertsAll ? 'Show fewer' : 'View All Alerts';
  box.onclick = async (e) => {
    const c = e.target.closest('.alert-card'); if (!c) return;
    const a = shown[+c.dataset.i];
    try { await setCity(a.city); location.href = { rain: 'rain.php', wind: 'wind.php', air: 'aqi.php' }[a.sev] || 'detail.php'; }
    catch (err) { toast(err.message, 'error'); }
  };
}
function bindAlerts() {
  el('alMore').addEventListener('click', () => { alertsAll = !alertsAll; paintAlerts(); });
}

/* ---- Notifications ---- */
const NF_ITEMS = [
  { k: 'rain',   cat: 'weather', icon: '🌧️', title: 'Rain Alert',            desc: 'Get notified about rain chances' },
  { k: 'temp',   cat: 'weather', icon: '🌡️', title: 'Temperature Alerts',    desc: 'High/Low temperature alerts' },
  { k: 'severe', cat: 'weather', icon: '⛈️', title: 'Severe Weather Alerts', desc: 'Storm, high wind, poor air quality' },
  { k: 'daily',  cat: 'system',  icon: '📰', title: 'Daily Weather Summary', desc: 'Get a daily weather summary' },
];
let nfFilter = 'all';
function renderNotifications() {
  html('nfList', NF_ITEMS.filter((n) => nfFilter === 'all' || n.cat === nfFilter).map((n) => `<div class="nf-item">
    <span class="ico">${n.icon}</span><div><h3>${n.title}</h3><p>${n.desc}</p></div>
    <label class="switch"><input type="checkbox" data-k="${n.k}" ${state.notif[n.k] ? 'checked' : ''} aria-label="${n.title}"><span></span></label></div>`).join(''));
}
function bindNotifications() {
  el('nfTabs').addEventListener('click', (e) => {
    const b = e.target.closest('button[data-filter]'); if (!b) return;
    nfFilter = b.dataset.filter;
    $$('#nfTabs button').forEach((x) => x.classList.toggle('active', x === b));
    renderNotifications();
  });
  el('nfList').addEventListener('change', async (e) => {
    const k = e.target.dataset.k; if (!k) return;
    const on = e.target.checked;
    try {
      const r = await api('set_notif', { key: k, value: on });
      state.notif = r.notif;
      if (on && 'Notification' in window && Notification.permission === 'default') Notification.requestPermission();
      toast(`${NF_ITEMS.find((n) => n.k === k).title} ${on ? 'enabled' : 'disabled'}`, 'ok');
    } catch (err) { e.target.checked = !on; toast(err.message, 'error'); }
  });
}

/* ---- Profile (units, default city, history) ---- */
function paintUnits() {
  $$('#uTemp button').forEach((b) => b.classList.toggle('active', b.dataset.v === state.units.temp));
  $$('#uWind button').forEach((b) => b.classList.toggle('active', b.dataset.v === state.units.wind));
}
function renderProfile() { paintUnits(); }
function bindProfile() {
  el('pNav').addEventListener('click', (e) => {
    const b = e.target.closest('button[data-panel]'); if (!b) return;
    $$('#pNav button').forEach((x) => x.classList.toggle('active', x === b));
    $$('.panel-block').forEach((p) => p.classList.toggle('active', p.id === b.dataset.panel));
  });
  const unitClick = (key) => async (e) => {
    const b = e.target.closest('button[data-v]'); if (!b) return;
    const prev = state.units[key];
    state.units[key] = b.dataset.v; paintUnits();
    try { await api('set_units', state.units); toast('Units updated', 'ok'); }
    catch (err) { state.units[key] = prev; paintUnits(); toast(err.message, 'error'); }
  };
  el('uTemp').addEventListener('click', unitClick('temp'));
  el('uWind').addEventListener('click', unitClick('wind'));

  const showCity = () => txt('pCurrentCity', 'Current default city: ' + [state.city.name, state.city.admin].filter(Boolean).join(', '));
  el('pCitySet').addEventListener('click', async () => {
    const q = el('pCityInput').value.trim(); if (!q) return;
    try {
      const r = await geocode(q, 1);
      if (!r.length) { toast('City not found', 'error'); return; }
      await setCity(r[0], q); el('pCityInput').value = ''; showCity();
      toast(`Default city set to ${r[0].name}`, 'ok');
    } catch (err) { toast(err.message || 'Search failed. Check your connection.', 'error'); }
  });
  el('pCityInput').addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); el('pCitySet').click(); } });
  el('pLocate').addEventListener('click', async () => {
    try { const c = await locateMe(); await setCity(c, 'My location'); showCity(); toast(`Location set to ${c.name}`, 'ok'); }
    catch (err) { toast(err.message, 'error'); }
  });
  el('pClearHist').addEventListener('click', async () => {
    if (!confirm('Delete all your saved searches?')) return;
    try { await api('clear_history'); location.href = 'profile.php?panel=pp-history'; }
    catch (err) { toast(err.message, 'error'); }
  });
}

/* ---------------------------------------------------------
   8. START
   --------------------------------------------------------- */
const renderers = {
  dashboard: renderDashboard, search: renderSearch, detail: renderDetail, hourly: renderHourly, week: renderWeek,
  rain: renderRain, wind: renderWind, aqi: renderAQI, sun: renderSun, map: renderMap, favorites: renderFavorites,
  compare: renderCompare, alerts: renderAlerts, notifications: renderNotifications, profile: renderProfile,
};
const binders = {
  dashboard: bindDashboard, search: bindSearch, map: bindMap, compare: bindCompare,
  alerts: bindAlerts, notifications: bindNotifications, profile: bindProfile,
};
const AUTO_REFRESH = ['dashboard', 'detail', 'hourly', 'week', 'rain', 'wind', 'aqi', 'sun', 'alerts'];

async function runPage() {
  const fn = renderers[PAGE]; if (!fn) return;
  const bar = el('progress'); if (bar) bar.classList.add('on');
  try { await fn(); }
  catch (err) { console.error(err); toast('Could not load data. Check your internet connection and try again.', 'error'); }
  finally { if (bar) bar.classList.remove('on'); }
}

function bindGlobal() {
  const tg = el('navToggle');
  if (tg) tg.addEventListener('click', () => el('navLinks').classList.toggle('open'));

  document.addEventListener('click', (e) => {            // show / hide password
    const b = e.target.closest('.pw-toggle'); if (!b) return;
    const inp = el(b.dataset.target); if (!inp) return;
    const show = inp.type === 'password';
    inp.type = show ? 'text' : 'password';
    b.textContent = show ? 'Hide' : 'Show';
  });

  (APP.flash || []).forEach((f, i) =>                      // messages set by PHP (login, saved, ...)
    setTimeout(() => toast(f.m, f.t === 'ok' ? 'ok' : f.t === 'err' ? 'error' : 'info'), i * 3600));
}

bindGlobal();
if (binders[PAGE]) binders[PAGE]();
runPage();
if (AUTO_REFRESH.includes(PAGE)) setInterval(() => { cache.clear(); runPage(); }, CACHE_MS);

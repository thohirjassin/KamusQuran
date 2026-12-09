// ============================================================
// assets/js/app.js — Kamus Al-Quran (v2)
// Navigasi AJAX · drawer tafsir · analisis per kata · tajwid interaktif
// murottal · mode gelap · terakhir dibaca/bookmark · saran pencarian
// ============================================================
'use strict';

/* ── Dasar ───────────────────────────────────────────────── */
const BASE = (() => {
  const p = location.pathname;
  const dir = p.substring(0, p.lastIndexOf('/') + 1);
  return dir.replace(/\/admin\/$/, '/');
})();
const NAV_PAGES = ['index.php', 'surah.php', 'juz.php', 'search.php', 'root.php', 'tema.php', 'tajwid_guide.php'];
const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const curLang = () => document.getElementById('current-lang')?.value || 'id';
const T = (id, en) => curLang() === 'id' ? id : en;

function esc(s) {
  if (s == null) return '';
  return String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}
function showToast(msg, ms = 2500) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg; t.classList.add('show');
  clearTimeout(showToast._t);
  showToast._t = setTimeout(() => t.classList.remove('show'), ms);
}
function lsGet(k, d) { try { const v = localStorage.getItem(k); return v == null ? d : JSON.parse(v); } catch (e) { return d; } }
function lsSet(k, v) { try { localStorage.setItem(k, JSON.stringify(v)); } catch (e) {} }
const hasArabic = s => /[ء-يٱ-ە]/.test(s);

/* ════════════════════════════════════════════════════════════
   1. PREFERENSI BACA (ukuran, rasm, terjemah, tajwid, dark)
   ════════════════════════════════════════════════════════════ */
const PREF_DEFAULT = { dark: false, size: 2, rasm: 'utsmani', hideTrans: false, hideTranslit: false, tajwid: true };
let PREFS = Object.assign({}, PREF_DEFAULT, lsGet('quran_prefs', {}));

function savePrefs() { lsSet('quran_prefs', PREFS); }
function applyPrefs() {
  const c = document.documentElement.classList;
  c.toggle('dark', !!PREFS.dark);
  c.toggle('hide-trans', !!PREFS.hideTrans);
  c.toggle('hide-translit', !!PREFS.hideTranslit);
  c.toggle('no-tajwid', PREFS.tajwid === false);
  c.toggle('rasm-indopak', PREFS.rasm === 'indopak');
  document.documentElement.style.setProperty('--arabic-size', PREFS.size + 'rem');
  const db = $('#dark-toggle'); if (db) db.textContent = PREFS.dark ? '☀️' : '🌙';
  // sinkronkan kontrol toolbar
  const set = (id, fn) => { const el = document.getElementById(id); if (el) fn(el); };
  set('rb-size',    el => el.value = PREFS.size);
  set('rb-rasm',    el => el.value = PREFS.rasm);
  set('rb-trans',   el => el.checked = !PREFS.hideTrans);
  set('rb-translit',el => el.checked = !PREFS.hideTranslit);
  set('rb-tajwid',  el => el.checked = PREFS.tajwid !== false);
}
function setPref(k, v) { PREFS[k] = v; savePrefs(); applyPrefs(); }
function setFontSize(v) { PREFS.size = Math.min(3.6, Math.max(1.3, parseFloat(v))); savePrefs(); applyPrefs(); }
function adjustFont(d) { setFontSize(Math.round((PREFS.size + d) * 10) / 10); }
function setRasm(v) { setPref('rasm', v); }
function toggleDark() { setPref('dark', !PREFS.dark); }

/* ════════════════════════════════════════════════════════════
   2. SIDEBAR (hamburger) & filter surah
   ════════════════════════════════════════════════════════════ */
function toggleSidebar(force) {
  const open = typeof force === 'boolean' ? force : !document.body.classList.contains('sidebar-open');
  document.body.classList.toggle('sidebar-open', open);
  $('#menu-toggle')?.setAttribute('aria-expanded', open ? 'true' : 'false');
}
function filterSurahs(q) {
  q = (q || '').toLowerCase().trim().replace(/[-'’]/g, ' ');
  $$('.sidebar-link[data-surah]').forEach(el => {
    const name = (el.dataset.surah || '').toLowerCase().replace(/[-'’]/g, ' ');
    el.style.display = (!q || name.includes(q)) ? '' : 'none';
  });
}
function setSidebarActive() {
  const u = new URL(location.href);
  const file = u.pathname.split('/').pop();
  const sn = file === 'surah.php' ? u.searchParams.get('s') : null;
  $$('.sidebar-link[data-sn]').forEach(el => el.classList.toggle('active', el.dataset.sn === sn));
  if (sn) $(`.sidebar-link[data-sn="${sn}"]`)?.scrollIntoView({ block: 'nearest' });
}
function setNavActive(key) {
  $$('[data-nav]').forEach(a => a.classList.toggle('active', a.dataset.nav === key));
}

/* ════════════════════════════════════════════════════════════
   3. NAVIGASI TANPA RELOAD (fetch)
   ════════════════════════════════════════════════════════════ */
function internalUrl(a) {
  if (!a || !a.href) return null;
  if ((a.target && a.target !== '_self') || a.hasAttribute('data-noajax') || a.hasAttribute('download')) return null;
  let u; try { u = new URL(a.href, location.href); } catch (e) { return null; }
  if (u.origin !== location.origin) return null;
  const dir = u.pathname.substring(0, u.pathname.lastIndexOf('/') + 1);
  const file = u.pathname.split('/').pop();
  if (dir !== BASE) return null;
  if (file !== '' && !NAV_PAGES.includes(file)) return null;
  if (u.searchParams.has('lang')) return null;
  // hanya hash di halaman yang sama → biarkan browser
  if (u.pathname === location.pathname && u.search === location.search && u.hash) return null;
  return u;
}

let _navSeq = 0;
async function loadPage(href, push = true) {
  const seq = ++_navSeq;
  const main = document.getElementById('main');
  if (!main) { location.href = href; return; }
  document.body.classList.add('nav-loading');
  try {
    const res = await fetch(href, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
    const html = await res.text();
    if (seq !== _navSeq) return;
    const goto = html.match(/^<!--GOTO:(.*?)-->/s);
    if (goto) { const t = goto[1].replace(/&amp;/g, '&'); return loadPage(new URL(t, new URL(href, location.href)).href, push); }
    const m = html.match(/^<!--NAV:(.*?)-->/s);
    if (!res.ok || !m) { location.href = href; return; }
    const meta = JSON.parse(m[1]);
    if (meta.lang !== curLang()) { location.href = href; return; }
    main.innerHTML = html.slice(m[0].length);
    document.title = meta.title;
    if (push) history.pushState({ nav: 1 }, '', href);
    _lastLoc = location.pathname + location.search;
    setNavActive(meta.active);
    closeDrawer(); hidePops(); toggleSidebar(false);
    initPage();
    const hash = new URL(href, location.href).hash;
    const target = hash ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
    if (target) setTimeout(() => { target.scrollIntoView({ block: 'start' }); flash(target); }, 40);
    else window.scrollTo(0, 0);
  } catch (err) {
    console.error('[nav]', err); location.href = href;
  } finally {
    if (seq === _navSeq) document.body.classList.remove('nav-loading');
  }
}
function flash(el) { el.classList.add('flash'); setTimeout(() => el.classList.remove('flash'), 1800); }

document.addEventListener('click', e => {
  if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
  const a = e.target.closest('a');
  const u = internalUrl(a);
  if (!u) return;
  e.preventDefault();
  loadPage(u.pathname + u.search + u.hash);
});
document.addEventListener('submit', e => {
  const f = e.target;
  if (!f.matches || !f.matches('form[data-ajax-form]')) return;
  e.preventDefault();
  const qs = new URLSearchParams(new FormData(f)).toString();
  const action = new URL(f.getAttribute('action') || location.pathname, location.href);
  loadPage(action.pathname + (qs ? '?' + qs : ''));
});
let _lastLoc = location.pathname + location.search;
window.addEventListener('popstate', () => {
  const now = location.pathname + location.search;
  if (now === _lastLoc) return;            // hanya pindah #hash → biarkan browser
  loadPage(now + location.hash, false);
});

function jumpToAyah(s, a) {
  s = parseInt(s, 10); a = parseInt(a, 10);
  if (!s || s < 1 || s > 114) { showToast(T('Nomor surah 1–114', 'Surah number 1–114')); return; }
  loadPage(`${BASE}surah.php?s=${s}${a ? '#ayah-' + a : ''}`);
}

/* ════════════════════════════════════════════════════════════
   4. DRAWER: Tafsir · Asbabun Nuzul · Tajwid
   ════════════════════════════════════════════════════════════ */
const _dr = { id: null, tab: 'tafsir', lang: null, source: '', cache: {} };

async function openDrawer(ayahId, tab) {
  const drawer = $('#drawer');
  if (!drawer) { showToast('Panel tidak ditemukan: perbarui includes/layout.php & assets/css/features.css ke versi terbaru.', 6000); return; }
  const card = document.querySelector(`.ayah-card[data-ayah="${ayahId}"]`);
  _dr.id = ayahId; _dr.tab = tab || 'tafsir';
  if (!_dr.lang) _dr.lang = curLang();
  // buka panel lebih dulu agar pengguna selalu melihat respons, lalu isi
  drawer.classList.add('open'); drawer.setAttribute('aria-hidden', 'false');
  $('#drawer-overlay')?.classList.add('open');
  document.body.classList.add('drawer-open');
  const setTxt = (sel, t) => { const el = $(sel); if (el) el.textContent = t; };
  const name = card?.dataset.name || '', a = card?.dataset.a || '', s = card?.dataset.s || '';
  setTxt('#drawer-title', `${name} : ${a}`);
  setTxt('#drawer-sub', `Q.S. ${s}:${a}`);
  setTxt('#drawer-arabic', (card?.querySelector('.ayah-arabic')?.textContent || '').trim());
  $$('.drawer-tab').forEach(b => b.classList.toggle('active', b.dataset.tab === _dr.tab));
  const body = $('#drawer-body'); if (body) body.innerHTML = '<div class="spinner"></div>';
  try { await drawerLoad(); }
  catch (err) { if (body) body.innerHTML = `<div class="drawer-empty" style="color:#c62828">❌ ${esc(err.message || err)}</div>`; }
}
// Kompatibilitas dengan versi lama ayah_card.php
function togglePanel(ayahId, tab) { return openDrawer(ayahId, tab); }
function closeDrawer() {
  $('#drawer')?.classList.remove('open'); $('#drawer')?.setAttribute('aria-hidden', 'true');
  $('#drawer-overlay')?.classList.remove('open');
  document.body.classList.remove('drawer-open');
}
function drawerTab(tab) { _dr.tab = tab; drawerRender(); }
function drawerLang(l) { _dr.lang = l; _dr.source = ''; drawerLoad(); }
function drawerSource(v) { _dr.source = v; drawerRender(); }

async function drawerLoad() {
  const key = _dr.id + ':' + _dr.lang;
  if (_dr.cache[key]) return drawerRender();
  $('#drawer-body').innerHTML = '<div class="spinner"></div>';
  try {
    const res = await fetch(`${BASE}api/get_panel.php?ayah_id=${_dr.id}&lang=${_dr.lang}`, { cache: 'no-store' });
    const txt = await res.text(); let data;
    try { data = JSON.parse(txt.replace(/^\uFEFF/, '').trim()); }
    catch (e) { throw new Error('api/get_panel.php (HTTP ' + res.status + ') tidak mengembalikan JSON: ' + txt.replace(/<[^>]+>/g, ' ').trim().slice(0, 240)); }
    if (data.error) throw new Error(data.error);
    _dr.cache[key] = data;
    drawerRender();
  } catch (err) {
    $('#drawer-body').innerHTML = `<div class="drawer-empty" style="color:#c62828">❌ ${esc(err.message)}</div>`;
  }
}

function drawerRender() {
  const data = _dr.cache[_dr.id + ':' + _dr.lang];
  if (!data) return;
  const id = _dr.lang === 'id';
  $$('.drawer-tab').forEach(b => b.classList.toggle('active', b.dataset.tab === _dr.tab));
  const body = $('#drawer-body');
  let h = '';

  if (_dr.tab === 'tafsir') {
    const sources = [...new Set((data.tafsir || []).map(t => t.source_name))];
    h += `<div class="drawer-toolbar">
      <button class="tl-btn ${id ? 'active' : ''}" onclick="drawerLang('id')">🇮🇩 Indonesia</button>
      <button class="tl-btn ${!id ? 'active' : ''}" onclick="drawerLang('en')">🇬🇧 English</button>
      ${sources.length > 1 ? `<select onchange="drawerSource(this.value)" aria-label="Sumber tafsir">
        <option value="">${T('Semua tafsir', 'All tafsir')} (${sources.length})</option>
        ${sources.map(s => `<option value="${esc(s)}" ${_dr.source === s ? 'selected' : ''}>${esc(s)}</option>`).join('')}
      </select>` : ''}
    </div>`;
    const list = (data.tafsir || []).filter(t => !_dr.source || t.source_name === _dr.source);
    if (list.length) {
      list.forEach(t => {
        h += `<div class="tafsir-item">
          <div><span class="tafsir-src">${esc(t.source_name)}</span>${t.author ? ` <span class="tafsir-author">— ${esc(t.author)}</span>` : ''}</div>
          <div class="tafsir-text">${esc(t.content)}</div></div>`;
      });
    } else {
      h += `<div class="drawer-empty">📖\n${esc(id ? 'Tafsir bahasa Indonesia belum tersedia untuk ayat ini. Coba bahasa Inggris.' : 'English tafsir not available for this verse. Try Indonesian.')}</div>`;
    }
  } else if (_dr.tab === 'asbab') {
    if (data.asbab && (data.asbab.content_id || data.asbab.content_en)) {
      const txt = id ? (data.asbab.content_id || data.asbab.content_en) : (data.asbab.content_en || data.asbab.content_id);
      h += `<div class="drawer-toolbar">
        <button class="tl-btn ${id ? 'active' : ''}" onclick="drawerLang('id')">🇮🇩 Indonesia</button>
        <button class="tl-btn ${!id ? 'active' : ''}" onclick="drawerLang('en')">🇬🇧 English</button></div>
        <div class="tafsir-item"><div class="tafsir-src">📜 ${id ? 'Sebab Turunnya Ayat' : 'Occasion of Revelation'}</div>
        <div class="tafsir-text">${esc(txt)}</div>
        ${data.asbab.source ? `<div class="tafsir-author" style="margin-top:.7rem">${id ? 'Sumber' : 'Source'}: ${esc(data.asbab.source)}</div>` : ''}</div>`;
    } else {
      h += `<div class="drawer-empty">📜\n${esc(id ? 'Asbabun nuzul belum tersedia untuk ayat ini.\n(Tidak semua ayat memiliki sebab turun yang tercatat.)' : 'No recorded occasion of revelation for this verse.\n(Not every verse has one.)')}</div>`;
    }
  } else {
    if (data.tajwid && data.tajwid.length) {
      data.tajwid.forEach(r => {
        const d = id ? (r.desc_id || '') : (r.desc_en || '');
        h += `<div class="rule-row" style="border-left-color:${esc(r.color_hex)}"><div class="rule-dot" style="background:${esc(r.color_hex)}"></div>
          <div><div style="font-weight:700">${esc(id ? r.rule_name_id : r.rule_name_en)}</div>
          ${d ? `<div style="font-size:.83rem;color:var(--ink-light)">${esc(d)}</div>` : ''}</div></div>`;
      });
      h += `<p style="margin-top:1rem"><a href="${BASE}tajwid_guide.php" onclick="closeDrawer()">${T('Buka panduan tajwid lengkap →', 'Open the full tajwid guide →')}</a></p>`;
    } else {
      h += `<div class="drawer-empty">🎨\n${esc(id ? 'Data tajwid belum tersedia untuk ayat ini.' : 'No tajwid data for this verse.')}</div>`;
    }
  }
  body.innerHTML = h;
  body.scrollTop = 0;
}

/* ════════════════════════════════════════════════════════════
   5. ANALISIS PER KATA & HUKUM TAJWID (popover)
   ════════════════════════════════════════════════════════════ */
const _wordCache = {};
let _wordTimer = null, _wordPinned = false, _wordEl = null;

function placePop(pop, anchor) {
  pop.hidden = false;
  const r = anchor.getBoundingClientRect();
  const pw = pop.offsetWidth, ph = pop.offsetHeight;
  let left = r.left + window.scrollX + r.width / 2 - pw / 2;
  left = Math.max(8 + window.scrollX, Math.min(left, window.scrollX + document.documentElement.clientWidth - pw - 8));
  let top = r.bottom + window.scrollY + 8;
  if (r.bottom + ph + 16 > window.innerHeight && r.top > ph + 16) top = r.top + window.scrollY - ph - 8;
  pop.style.left = left + 'px'; pop.style.top = top + 'px';
}
function hidePops() {
  clearTimeout(_wordTimer);
  const w = $('#word-pop'), t = $('#tajwid-pop');
  if (w) w.hidden = true; if (t) t.hidden = true;
  _wordPinned = false;
  $$('.w-active').forEach(x => x.classList.remove('w-active'));
}
async function getWords(ayahId) {
  const key = ayahId + ':' + curLang();
  if (_wordCache[key]) return _wordCache[key];
  const res = await fetch(`${BASE}api/words.php?ayah_id=${ayahId}&lang=${curLang()}`);
  const j = await res.json();
  return (_wordCache[key] = j.words || []);
}
async function showWord(el, pin) {
  if (!pin && _wordPinned) return;           // popover yang disematkan tidak ditimpa hover
  clearTimeout(_wordTimer);
  const card = el.closest('.ayah-card'); if (!card) return;
  const pop = $('#word-pop');
  $$('.w-active').forEach(x => x.classList.remove('w-active'));
  el.classList.add('w-active'); _wordEl = el; _wordPinned = !!pin;
  $('#tajwid-pop').hidden = true;
  pop.innerHTML = '<div class="spinner" style="margin:.8rem auto"></div>'; placePop(pop, el);
  let words = [];
  try { words = await getWords(card.dataset.ayah); } catch (e) {}
  if (_wordEl !== el) return;
  const w = words.find(x => x.p === parseInt(el.dataset.p, 10));
  if (!w) { pop.innerHTML = `<div class="drawer-empty" style="padding:.6rem">${T('Data kata belum tersedia.', 'Word data not available.')}</div>`; placePop(pop, el); return; }
  const row = (k, v) => v ? `<div class="wp-row"><b>${k}</b><span>${v}</span></div>` : '';
  pop.innerHTML = `<button class="wp-close" onclick="hidePops()" aria-label="Tutup">✕</button>
    <div class="wp-ar" dir="rtl">${esc(w.arabic)}</div>
    ${w.translit ? `<div class="wp-tr">${esc(w.translit)}</div>` : ''}
    <div class="wp-mean">${esc(w.meaning || '—')}</div>
    ${w.root ? row(T('Akar kata', 'Root'), `<a class="wp-root-link" href="${BASE}root.php?r=${encodeURIComponent(w.root)}" onclick="hidePops()">${esc(w.root_spaced)}</a> <small>(${T('lihat semua turunan', 'see all derivatives')})</small>`) : ''}
    ${row(T('Kata dasar', 'Lemma'), w.lemma ? `<span class="ar">${esc(w.lemma)}</span>` : '')}
    ${row(T('Bentuk kata', 'Form'), esc(w.form))}
    ${row('Wazan', w.wazan ? `<span class="ar" style="font-size:1.05rem">${esc(w.wazan)}</span>` : '')}
    ${row(T('Keterangan', 'Notes'), esc(w.extra))}`;
  placePop(pop, el);
}
function showTajwid(el) {
  const pop = $('#tajwid-pop'); $('#word-pop').hidden = true;
  const id = curLang() === 'id';
  const name = id ? el.dataset.ruleIdText : (el.dataset.ruleEn || el.dataset.ruleIdText);
  const desc = id ? el.dataset.descId : (el.dataset.descEn || el.dataset.descId);
  pop.innerHTML = `<button class="wp-close" onclick="hidePops()" aria-label="Tutup">✕</button>
    <div class="tp-head"><span class="tp-dot" style="background:${esc(el.dataset.color || '#999')}"></span>${esc(name || '—')}</div>
    <div class="tp-desc">${desc ? esc(desc) : esc(T('Cara membaca: lihat penjelasan di Panduan Tajwid.', 'How to read: see the Tajwid Guide.'))}</div>
    <p style="margin-top:.6rem;font-size:.8rem"><a href="${BASE}tajwid_guide.php" onclick="hidePops()">${T('Panduan Tajwid →', 'Tajwid Guide →')}</a></p>`;
  placePop(pop, el); _wordPinned = true;
}

document.addEventListener('click', e => {
  const tm = e.target.closest('.tajwid-mark');
  if (tm && tm.closest('.ayah-arabic')) { e.preventDefault(); showTajwid(tm); return; }
  const w = e.target.closest('.ayah-arabic .w');
  if (w) { _wordPinned = false; showWord(w, true); return; }
  if (!e.target.closest('#word-pop, #tajwid-pop')) hidePops();
});
const _canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;
if (_canHover) {
  document.addEventListener('mouseover', e => {
    const w = e.target.closest('.ayah-arabic .w');
    if (w && !_wordPinned && !e.target.closest('.tajwid-mark')) {
      clearTimeout(_wordTimer); _wordTimer = setTimeout(() => showWord(w, false), 220);
    } else if (!w) clearTimeout(_wordTimer);
  });
  document.addEventListener('mouseout', e => {
    const w = e.target.closest('.ayah-arabic .w');
    if (w && !_wordPinned) { clearTimeout(_wordTimer); _wordTimer = setTimeout(() => { if (!_wordPinned && !$('#word-pop').matches(':hover')) hidePops(); }, 300); }
  });
}
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { hidePops(); closeDrawer(); toggleSidebar(false); }
});

/* ════════════════════════════════════════════════════════════
   6. MUROTTAL
   ════════════════════════════════════════════════════════════ */
const AUD = Object.assign({ qari: 'Alafasy_128kbps', repeat: 1, autoNext: true, autoScroll: true }, lsGet('quran_audio', {}));
const _audio = new Audio(); _audio.preload = 'auto';
let _cur = null, _playCount = 0;
const pad3 = n => String(n).padStart(3, '0');
// Beberapa sumber audio dicoba berurutan; sumber yang berhasil diingat untuk ayat berikutnya.
const QARI_MAP = {
  'Alafasy_128kbps':                { isl: 'ar.alafasy',            qc: 'Alafasy/mp3' },
  'Abdul_Basit_Murattal_192kbps':   { isl: 'ar.abdulbasitmurattal' },
  'Husary_128kbps':                 { isl: 'ar.husary' },
  'Abdurrahmaan_As-Sudais_192kbps': { isl: 'ar.abdurrahmaansudais' },
  'Minshawy_Murattal_128kbps':      { isl: 'ar.minshawi' },
  'MaherAlMuaiqly128kbps':          { isl: 'ar.mahermuaiqly' },
};
function globalAyah(s, a) { let n = a; for (let i = 0; i < s - 1; i++) n += SURAH_AYAHS[i]; return n; }
function audioSources(s, a) {
  const q = QARI_MAP[AUD.qari] || {}, g = globalAyah(s, a), list = [];
  list.push(['everyayah', `https://everyayah.com/data/${AUD.qari}/${pad3(s)}${pad3(a)}.mp3`]);
  if (q.isl) {
    list.push(['islamic.network', `https://cdn.islamic.network/quran/audio/128/${q.isl}/${g}.mp3`]);
    list.push(['islamic.network-64', `https://cdn.islamic.network/quran/audio/64/${q.isl}/${g}.mp3`]);
  }
  if (q.qc) {
    list.push(['quran.com', `https://verses.quran.com/${q.qc}/${pad3(s)}${pad3(a)}.mp3`]);
    list.push(['qurancdn', `https://audio.qurancdn.com/${q.qc}/${pad3(s)}${pad3(a)}.mp3`]);
  }
  const pref = lsGet('quran_audio_src', '');
  list.sort((x, y) => (y[0] === pref) - (x[0] === pref));   // sumber yang terakhir berhasil didahulukan
  return list;
}
function saveAud() { lsSet('quran_audio', AUD); }

let _srcList = [], _srcIdx = 0, _failHandled = false;
function loadSource() {
  _failHandled = false;
  const [name, url] = _srcList[_srcIdx];
  _audio.src = url;
  const pr = _audio.play();
  if (pr && pr.catch) pr.catch(err => {
    if (err.name === 'AbortError') return;                    // diganti oleh pemutaran lain
    if (err.name === 'NotAllowedError') { showToast(T('Tekan tombol ▶ sekali lagi untuk memutar.', 'Press ▶ once more to play.')); return; }
    audioFail(name, err);
  });
}
function audioFail(name, err) {
  if (_failHandled || !_cur) return;
  _failHandled = true;
  console.warn('[audio] gagal dari', name, err && err.name || '');
  if (_srcIdx + 1 < _srcList.length) { _srcIdx++; loadSource(); return; }
  audioUI(false);
  showToast(T('Audio tidak dapat dimuat dari semua sumber. Periksa koneksi internet / matikan VPN atau pemblokir iklan.',
              'Audio could not be loaded from any source. Check your connection / disable VPN or ad-blocker.'), 6000);
}

function audioPlay(s, a, resetCount = true) {
  s = +s; a = +a; if (!s || !a) return;
  if (_cur && _cur.s === s && _cur.a === a && !_audio.paused && resetCount) { _audio.pause(); return; }
  _cur = { s, a }; if (resetCount) _playCount = 1;
  _srcList = audioSources(s, a); _srcIdx = 0;
  loadSource();
  $('#audio-bar').hidden = false; document.body.classList.add('has-audio');
  audioUI(true);
}
function audioToggle() {
  if (!_cur) return audioPlayAll();
  if (_audio.paused) _audio.play().catch(() => {}); else _audio.pause();
}
function audioPlayAll() {
  const c = $('.ayah-card'); if (!c) return;
  audioPlay(c.dataset.s, c.dataset.a);
}
function refOffset(dir) {
  const cards = $$('.ayah-card');
  const i = cards.findIndex(c => +c.dataset.s === _cur.s && +c.dataset.a === _cur.a);
  if (i >= 0) { const n = cards[i + dir]; return n ? { s: +n.dataset.s, a: +n.dataset.a } : null; }
  // di luar halaman: urutan numerik
  let { s, a } = _cur; a += dir;
  if (a < 1) { s--; if (s < 1) return null; a = SURAH_AYAHS[s - 1]; }
  else if (a > SURAH_AYAHS[s - 1]) { s++; if (s > 114) return null; a = 1; }
  return { s, a };
}
function audioStep(dir) {
  if (!_cur) return;
  const n = refOffset(dir);
  if (n) audioPlay(n.s, n.a); else showToast(T('Tidak ada ayat lagi di halaman ini', 'No more verses on this page'));
}
function audioStop(hide) {
  _audio.pause(); _audio.removeAttribute('src');
  if (hide) { $('#audio-bar').hidden = true; document.body.classList.remove('has-audio'); }
  _cur = null; audioUI(false);
}
function audioSetQari(v) { AUD.qari = v; saveAud(); if (_cur) { const c = _cur; audioPlay(c.s, c.a, false); } }
function audioSetRepeat(v) { AUD.repeat = parseInt(v, 10); saveAud(); }
function audioSetFlag(k, v) { AUD[k] = v; saveAud(); }

_audio.addEventListener('play',  () => audioUI(true));
_audio.addEventListener('pause', () => audioUI(false));
_audio.addEventListener('error', () => { if (_cur && _srcList[_srcIdx]) audioFail(_srcList[_srcIdx][0], null); });
_audio.addEventListener('playing', () => { if (_srcList[_srcIdx]) lsSet('quran_audio_src', _srcList[_srcIdx][0]); });
_audio.addEventListener('ended', () => {
  if (!_cur) return;
  if (AUD.repeat === 0 || _playCount < AUD.repeat) { _playCount++; _audio.currentTime = 0; _audio.play(); updateNow(); return; }
  if (AUD.autoNext) { const n = refOffset(1); if (n) { audioPlay(n.s, n.a); return; } }
  audioUI(false);
});
function updateNow() {
  const el = $('#audio-now'); if (!el || !_cur) return;
  const rep = AUD.repeat === 0 ? ` • ∞` : (AUD.repeat > 1 ? ` • ${_playCount}/${AUD.repeat}` : '');
  el.textContent = `${surahNameOf(_cur.s)} : ${_cur.a}${rep}`;
}
function surahNameOf(s) { return $(`.sidebar-link[data-sn="${s}"] span:nth-child(2)`)?.textContent || ('Surah ' + s); }
function audioUI(playing) {
  const pb = $('#audio-play'); if (pb) pb.textContent = (playing && !_audio.paused) ? '⏸' : '▶';
  updateNow();
  $$('.ayah-card.playing').forEach(c => c.classList.remove('playing'));
  $$('.play-btn').forEach(b => b.textContent = '▶');
  if (!_cur) return;
  const card = $$('.ayah-card').find(c => +c.dataset.s === _cur.s && +c.dataset.a === _cur.a);
  if (card) {
    card.classList.add('playing');
    const pbn = card.querySelector('.play-btn'); if (pbn && !_audio.paused) pbn.textContent = '⏸';
    if (AUD.autoScroll && playing) card.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
}
function initAudioControls() {
  const set = (id, fn) => { const el = document.getElementById(id); if (el) fn(el); };
  set('audio-qari',   el => el.value = AUD.qari);
  set('audio-repeat', el => el.value = String(AUD.repeat));
  set('audio-auto',   el => el.checked = !!AUD.autoNext);
  set('audio-scroll', el => el.checked = !!AUD.autoScroll);
}

/* ════════════════════════════════════════════════════════════
   7. BOOKMARK & TERAKHIR DIBACA (localStorage)
   ════════════════════════════════════════════════════════════ */
const getBm = () => lsGet('quran_bm2', []);
function toggleBookmark(ayahId) {
  const card = document.querySelector(`.ayah-card[data-ayah="${ayahId}"]`);
  let list = getBm();
  const legacy = lsGet('quran_bm', []).map(String);
  const exists = list.some(b => +b.id === +ayahId) || legacy.includes(String(ayahId));
  if (exists) {
    list = list.filter(b => +b.id !== +ayahId);
    lsSet('quran_bm', legacy.filter(x => x !== String(ayahId)));
    showToast(T('Penanda dihapus', 'Bookmark removed'));
  } else {
    list.push({ id: +ayahId, s: +card?.dataset.s, a: +card?.dataset.a, name: card?.dataset.name || '' });
    showToast(T('🔖 Ayat ditandai', '🔖 Verse bookmarked'));
  }
  lsSet('quran_bm2', list);
  initBookmarks(); renderHomeBoxes();
}
function initBookmarks() {
  const ids = new Set([...getBm().map(b => String(b.id)), ...lsGet('quran_bm', []).map(String)]);
  $$('.ayah-card').forEach(c => {
    const btn = document.getElementById('bm-' + c.dataset.ayah);
    if (btn) btn.classList.toggle('active', ids.has(String(c.dataset.ayah)));
  });
}
function removeBookmark(id) { toggleBookmark(id); }

function saveLastRead() {
  if (!/(surah|juz)\.php$/.test(location.pathname)) return;
  const cards = $$('.ayah-card'); if (!cards.length) return;
  const line = 150; let pick = null;
  for (const c of cards) { if (c.getBoundingClientRect().bottom > line) { pick = c; break; } }
  if (!pick) return;
  lsSet('quran_last', { s: +pick.dataset.s, a: +pick.dataset.a, name: pick.dataset.name, t: Date.now() });
}
let _lrTimer = null;
window.addEventListener('scroll', () => { clearTimeout(_lrTimer); _lrTimer = setTimeout(() => { if (window.scrollY > 120) saveLastRead(); }, 500); }, { passive: true });

function renderHomeBoxes() {
  const rb = $('#resume-box'), bb = $('#bookmark-box');
  if (rb) {
    const l = lsGet('quran_last', null);
    if (l && l.s) {
      rb.hidden = false;
      rb.innerHTML = `<div class="rb-info"><div class="rb-title">${T('Terakhir dibaca', 'Continue reading')}</div>
        <div class="rb-ref">${esc(l.name || 'Surah ' + l.s)} : ${l.a}</div></div>
        <a class="btn-go" href="${BASE}surah.php?s=${l.s}#ayah-${l.a}">${T('Lanjutkan membaca →', 'Continue →')}</a>`;
    } else rb.hidden = true;
  }
  if (bb) {
    const list = getBm().filter(b => b.s && b.a);
    if (list.length) {
      bb.hidden = false;
      bb.innerHTML = `<div class="bm-title">🔖 ${T('Penanda Saya', 'My Bookmarks')} (${list.length})</div><div class="bm-list">` +
        list.map(b => `<span class="bm-chip"><a href="${BASE}surah.php?s=${b.s}#ayah-${b.a}">${esc(b.name || 'Surah ' + b.s)} : ${b.a}</a>
          <button onclick="removeBookmark(${b.id})" aria-label="Hapus">✕</button></span>`).join('') + '</div>';
    } else bb.hidden = true;
  }
}

/* ════════════════════════════════════════════════════════════
   8. SARAN OTOMATIS PENCARIAN
   ════════════════════════════════════════════════════════════ */
function bindSuggest(input) {
  if (input.dataset.bound) return; input.dataset.bound = '1';
  const box = input.parentElement.querySelector('.suggest-box');
  const mode = input.dataset.suggest === 'root' ? 'root' : '';
  let items = [], sel = -1, timer = null, seq = 0;
  const hide = () => { box.hidden = true; sel = -1; };
  const render = () => {
    if (!items.length) return hide();
    box.innerHTML = items.map((it, i) => {
      const ar = hasArabic(it.label);
      return `<a class="sg-item" href="${BASE}${esc(it.url)}" data-i="${i}"><span class="sg-icon">${it.icon}</span>
        <span><div class="sg-main ${ar ? 'ar' : ''}">${esc(it.label)}</div><div class="sg-sub">${esc(it.sub || '')}</div></span></a>`;
    }).join('');
    box.hidden = false; sel = -1;
  };
  input.addEventListener('input', () => {
    clearTimeout(timer);
    const q = input.value.trim();
    if (q.length < 2) return hide();
    timer = setTimeout(async () => {
      const my = ++seq;
      try {
        const r = await fetch(`${BASE}api/suggest.php?q=${encodeURIComponent(q)}&lang=${curLang()}&mode=${mode}`);
        const j = await r.json(); if (my !== seq) return;
        items = j.items || []; render();
      } catch (e) { hide(); }
    }, 180);
  });
  input.addEventListener('keydown', e => {
    if (box.hidden) return;
    const els = $$('.sg-item', box);
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault(); sel = (sel + (e.key === 'ArrowDown' ? 1 : -1) + els.length) % els.length;
      els.forEach((x, i) => x.classList.toggle('sel', i === sel));
    } else if (e.key === 'Enter' && sel >= 0) {
      e.preventDefault(); const u = new URL(els[sel].href); hide(); loadPage(u.pathname + u.search + u.hash);
    } else if (e.key === 'Escape') hide();
  });
  input.addEventListener('blur', () => setTimeout(hide, 160));
  input.addEventListener('focus', () => { if (items.length && input.value.trim().length >= 2) box.hidden = false; });
  box.addEventListener('mousedown', e => e.preventDefault());
}

/* ════════════════════════════════════════════════════════════
   9. LAIN-LAIN
   ════════════════════════════════════════════════════════════ */
function copyAyah(ayahId) {
  const card = document.querySelector(`.ayah-card[data-ayah="${ayahId}"]`);
  const arabic = card?.querySelector('.ayah-arabic')?.innerText || '';
  const trans  = card?.querySelector(curLang() === 'en' ? '.trans-en' : '.trans-id')?.innerText || '';
  const ref = card ? `(Q.S. ${card.dataset.name} ${card.dataset.s}:${card.dataset.a})` : '';
  navigator.clipboard.writeText(`${arabic}\n${trans}\n${ref}`)
    .then(() => showToast(T('✓ Ayat disalin!', '✓ Verse copied!')))
    .catch(() => showToast(T('Gagal menyalin', 'Copy failed')));
}

window.addEventListener('error', e => { try { console.error(e.error || e.message); showToast('Kesalahan JavaScript: ' + (e.message || ''), 5000); } catch (_) {} });
window.addEventListener('unhandledrejection', e => { try { console.error(e.reason); showToast('Kesalahan: ' + (e.reason && e.reason.message || e.reason), 5000); } catch (_) {} });

/* ── Init ────────────────────────────────────────────────── */
function initPage() {
  applyPrefs();
  initBookmarks();
  renderHomeBoxes();
  $$('input[data-suggest]').forEach(bindSuggest);
  setSidebarActive();
  audioUI(_cur && !_audio.paused);
}
document.addEventListener('DOMContentLoaded', () => {
  initAudioControls();
  initPage();
  // lompat ke #ayah-N saat halaman dibuka langsung
  if (location.hash) {
    const t = document.getElementById(decodeURIComponent(location.hash.slice(1)));
    if (t) setTimeout(() => { t.scrollIntoView({ block: 'start' }); flash(t); }, 120);
  }
});

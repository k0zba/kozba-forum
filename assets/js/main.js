/*!
 * Forumly – header / topbar interactions (vanilla JS, no dependencies)
 * Modules: auth demo, theme toggle, dropdowns, mobile drawer, accordion,
 *          search modal (Ctrl/Cmd+K), sticky header shadow, dismissible bar.
 */
(function () {
  'use strict';

  var doc = document;
  var root = doc.documentElement;
  var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

  function $(sel, ctx) { return (ctx || doc).querySelector(sel); }
  function $$(sel, ctx) { return Array.prototype.slice.call((ctx || doc).querySelectorAll(sel)); }
  function store(key, val) {
    try { if (val === undefined) return localStorage.getItem(key); localStorage.setItem(key, val); } catch (e) {}
    return null;
  }

  /* ---------- Theme toggle ---------- */
  function syncThemeButtons() {
    var dark = root.getAttribute('data-theme') === 'dark';
    $$('[data-theme-toggle]').forEach(function (b) { b.removeAttribute('aria-pressed'); b.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode'); });
  }
  $$('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      store('forumly-theme', next);
      syncThemeButtons();
    });
  });
  syncThemeButtons();

  /* ---------- Dismissible announcement ---------- */
  $$('[data-dismissible]').forEach(function (el) {
    if (store(el.getAttribute('data-dismissible')) === '1') el.hidden = true;
  });
  doc.addEventListener('click', function (e) {
    var b = e.target.closest('[data-dismiss]');
    if (!b) return;
    var target = $(b.getAttribute('data-dismiss'));
    if (!target) return;
    target.hidden = true;
    var key = target.getAttribute('data-dismissible');
    if (key) store(key, '1');
  });

  /* ---------- Dropdowns ---------- */
  var openDropdown = null;
  function setDropdown(wrap, open, returnFocus) {
    var btn = $('[data-dropdown-toggle]', wrap);
    var panel = $('#' + btn.getAttribute('aria-controls'));
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    panel.hidden = !open;
    if (open) openDropdown = wrap;
    else if (openDropdown === wrap) openDropdown = null;
    if (!open && returnFocus) btn.focus();
  }
  $$('[data-dropdown]').forEach(function (wrap) {
    var btn = $('[data-dropdown-toggle]', wrap);
    var hoverMode = wrap.hasAttribute('data-hover') && matchMedia('(hover: hover) and (pointer: fine)').matches;
    btn.addEventListener('click', function () {
      // hover ile açılan menüde tıklama kapatmasın (fare ile gelen kullanıcı zaten hover ile açmış olur)
      var willOpen = hoverMode ? true : btn.getAttribute('aria-expanded') !== 'true';
      if (openDropdown && openDropdown !== wrap) setDropdown(openDropdown, false);
      setDropdown(wrap, willOpen);
    });
    // Hover aç/kapa sadece fare olan cihazlarda (data-hover)
    if (hoverMode) {
      var t;
      wrap.addEventListener('mouseenter', function () { clearTimeout(t); if (openDropdown && openDropdown !== wrap) setDropdown(openDropdown, false); setDropdown(wrap, true); });
      wrap.addEventListener('mouseleave', function () { t = setTimeout(function () { setDropdown(wrap, false); }, 160); });
    }
    wrap.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && btn.getAttribute('aria-expanded') === 'true') { e.stopPropagation(); setDropdown(wrap, false, true); }
    });
    // Panel dışına tab ile çıkınca kapat
    wrap.addEventListener('focusout', function (e) {
      if (e.relatedTarget && !wrap.contains(e.relatedTarget)) setDropdown(wrap, false);
    });
  });
  doc.addEventListener('click', function (e) {
    if (openDropdown && !openDropdown.contains(e.target)) setDropdown(openDropdown, false);
  });

  /* ---------- Modal helper (drawer + search) with focus trap ---------- */
  function createModal(el, opts) {
    var lastFocus = null;
    function onKey(e) {
      if (e.key === 'Escape') { e.preventDefault(); close(); return; }
      if (e.key !== 'Tab') return;
      var items = $$(FOCUSABLE, el).filter(function (n) { return n.offsetParent !== null; });
      if (!items.length) return;
      var first = items[0], last = items[items.length - 1];
      if (e.shiftKey && doc.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && doc.activeElement === last) { e.preventDefault(); first.focus(); }
    }
    function open() {
      lastFocus = doc.activeElement;
      el.hidden = false;
      doc.body.style.overflow = 'hidden';
      // bir sonraki frame: geçiş animasyonu için
      requestAnimationFrame(function () {
        if (opts.panel) $(opts.panel, el).setAttribute('data-open', 'true');
        var f = opts.focus ? $(opts.focus, el) : $(FOCUSABLE, el);
        if (f) f.focus();
      });
      doc.addEventListener('keydown', onKey);
      opts.onOpen && opts.onOpen();
    }
    function close() {
      if (el.hidden) return;
      var p = opts.panel && $(opts.panel, el);
      if (p) p.removeAttribute('data-open');
      var done = function () { el.hidden = true; };
      if (p && !matchMedia('(prefers-reduced-motion: reduce)').matches) setTimeout(done, 200); else done();
      doc.body.style.overflow = '';
      doc.removeEventListener('keydown', onKey);
      if (lastFocus && lastFocus.focus) lastFocus.focus();
      opts.onClose && opts.onClose();
    }
    return { open: open, close: close, isOpen: function () { return !el.hidden; } };
  }

  /* ---------- Mobile drawer ---------- */
  var drawerEl = $('#drawer');
  if (drawerEl) {
    var openers = $$('[data-drawer-open]');
    var drawer = createModal(drawerEl, {
      panel: '[data-drawer-panel]',
      onOpen: function () { openers.forEach(function (b) { b.setAttribute('aria-expanded', 'true'); }); },
      onClose: function () { openers.forEach(function (b) { b.setAttribute('aria-expanded', 'false'); }); }
    });
    openers.forEach(function (b) { b.addEventListener('click', drawer.open); });
    $$('[data-drawer-close]', drawerEl).forEach(function (b) { b.addEventListener('click', drawer.close); });
    // Masaüstü genişliğine geçilirse drawer kapansın
    matchMedia('(min-width: 1024px)').addEventListener('change', function (e) { if (e.matches && drawer.isOpen()) drawer.close(); });
  }

  /* ---------- Accordion (mobile forums list) ---------- */
  $$('[data-accordion-toggle]').forEach(function (btn) {
    var panel = $('#' + btn.getAttribute('aria-controls'));
    btn.addEventListener('click', function () {
      var open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      panel.hidden = !open;
      var icon = $('i, svg', btn);
      if (icon) icon.style.transform = open ? 'rotate(180deg)' : '';
    });
  });

  /* ---------- Topic tabs (filter) ---------- */
  var tabs = $$('[data-filter]');
  if (tabs.length) {
    var rows = $$('.topic-row'), empty = $('#topic-empty');
    tabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        tabs.forEach(function (t) { t.setAttribute('aria-pressed', t === tab ? 'true' : 'false'); });
        var f = tab.getAttribute('data-filter'), shown = 0;
        rows.forEach(function (r) {
          var ok = r.getAttribute('data-tags').split(' ').indexOf(f) > -1;
          r.hidden = !ok; if (ok) shown++;
        });
        if (empty) empty.hidden = shown > 0;
      });
    });
  }

  /* ---------- Tabs with panels ([data-tabs]) ---------- */
  $$('[data-tabs]').forEach(function (wrap) {
    var tabsEl = $$('[data-tab]', wrap), panels = $$('[data-panel]', wrap);
    function show(id) {
      tabsEl.forEach(function (t) { var on = t.getAttribute('data-tab') === id; t.setAttribute('aria-selected', on ? 'true' : 'false'); t.tabIndex = on ? 0 : -1; });
      panels.forEach(function (p) { p.hidden = p.getAttribute('data-panel') !== id; });
    }
    tabsEl.forEach(function (t, i) {
      t.addEventListener('click', function () { show(t.getAttribute('data-tab')); });
      t.addEventListener('keydown', function (e) {
        var n = e.key === 'ArrowRight' ? i + 1 : e.key === 'ArrowLeft' ? i - 1 : null;
        if (n === null) return; e.preventDefault();
        var tgt = tabsEl[(n + tabsEl.length) % tabsEl.length]; tgt.focus(); show(tgt.getAttribute('data-tab'));
      });
    });
  });

  /* ---------- Shoutbox (demo) ---------- */
  $$('[data-shout]').forEach(function (box) {
    var form = $('form', box), list = $('[data-shout-list]', box), input = $('input', form);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = input.value.trim(); if (!v) return;
      var li = doc.createElement('li'); li.className = 'flex flex-row-reverse gap-2.5';
      var b = doc.createElement('div'); b.className = 'min-w-0 rounded-2xl rounded-tr-sm bg-brand-600 px-3 py-2 text-sm text-white dark:text-page';
      b.textContent = v; li.appendChild(b); list.appendChild(li); list.scrollTop = list.scrollHeight; input.value = '';
    });
  });

  /* ---------- Poll (demo) ---------- */
  $$('[data-poll]').forEach(function (poll) {
    var opts = $$('[data-poll-option]', poll);
    opts.forEach(function (o) {
      o.addEventListener('click', function () {
        if (poll.hasAttribute('data-voted')) return;
        poll.setAttribute('data-voted', '');
        opts.forEach(function (x) {
          var bar = $('.poll-bar', x); bar.style.width = bar.style.getPropertyValue('--w');
          $('.poll-pct', x).classList.remove('hidden');
        });
        o.classList.add('border-brand-500');
        var note = $('[data-poll-note]', poll); if (note) note.textContent = 'Thanks for voting';
      });
    });
  });

  /* ---------- Vote arrows (demo) ---------- */
  $$('[data-vote]').forEach(function (box) {
    var up = $('[data-vote-up]', box), down = $('[data-vote-down]', box), out = $('[data-vote-count]', box);
    var base = parseInt(out.getAttribute('data-base'), 10), state = 0;
    function render() {
      out.textContent = (base + state).toLocaleString('en-US');
      up.setAttribute('aria-pressed', state === 1); down.setAttribute('aria-pressed', state === -1);
      up.classList.toggle('text-brand-600', state === 1); down.classList.toggle('text-sky-500', state === -1);
    }
    up.addEventListener('click', function () { state = state === 1 ? 0 : 1; render(); });
    down.addEventListener('click', function () { state = state === -1 ? 0 : -1; render(); });
  });

  /* ---------- Like / favorite / subscribe toggles (demo) ---------- */
  $$('[data-like]').forEach(function (b) {
    var out = $('[data-like-count]', b), base = parseInt(out.getAttribute('data-base'), 10), on = false;
    b.addEventListener('click', function () {
      on = !on; out.textContent = base + (on ? 1 : 0);
      b.classList.toggle('text-brand-600', on); b.classList.toggle('bg-brand-50', on); b.setAttribute('aria-pressed', on);
    });
  });
  $$('[data-toggle-btn]').forEach(function (b) {
    var label = $('[data-label]', b), on = b.getAttribute('data-on') || 'Done', off = label ? label.textContent : '';
    b.addEventListener('click', function () {
      var p = b.getAttribute('aria-pressed') !== 'true';
      b.setAttribute('aria-pressed', p ? 'true' : 'false');
      b.classList.toggle('bg-brand-50', p); b.classList.toggle('text-brand-600', p); b.classList.toggle('border-brand-500', p);
      if (label) label.textContent = p ? on : off;
    });
  });
  $$('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
      var l = $('[data-label]', b), t = l ? l.textContent : '';
      try { navigator.clipboard.writeText(location.href); } catch (e) {}
      if (l) { l.textContent = 'Link copied'; setTimeout(function () { l.textContent = t; }, 1600); }
    });
  });

  /* ---------- Countdown ([data-countdown="2026-12-31T00:00:00"]) ---------- */
  $$('[data-countdown]').forEach(function (el) {
    var target = new Date(el.getAttribute('data-countdown')).getTime();
    function pad(n) { return n < 10 ? '0' + n : '' + n; }
    function tick() {
      var diff = Math.max(0, target - Date.now()), s = Math.floor(diff / 1000);
      var v = { d: Math.floor(s / 86400), h: Math.floor(s % 86400 / 3600), m: Math.floor(s % 3600 / 60), s: s % 60 };
      Object.keys(v).forEach(function (k) { var n = $('[data-cd="' + k + '"]', el); if (n) n.textContent = k === 'd' ? v[k] : pad(v[k]); });
    }
    tick(); setInterval(tick, 1000);
  });

  /* ---------- Back to top ---------- */
  var topBtn = $('#back-top');
  if (topBtn) {
    window.addEventListener('scroll', function () {
      var show = window.scrollY > 600;
      topBtn.classList.toggle('hidden', !show); topBtn.classList.toggle('flex', show);
    }, { passive: true });
    topBtn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    });
  }

  /* ---------- Search modal (Ctrl/Cmd + K, "/" ) ---------- */
  var searchEl = $('#search-modal');
  if (searchEl) {
    var search = createModal(searchEl, { focus: '#search-input' });
    var inlineWrap = $('[data-search-inline]');
    var inlineInput = inlineWrap && $('#search-inline-input');
    var panel = inlineWrap && $('#search-panel');
    var isDesktop = function () { return matchMedia('(min-width: 1024px)').matches; };
    function setPanel(open) { if (!panel) return; panel.hidden = !open; }
    if (inlineWrap) {
      inlineInput.addEventListener('focus', function () { setPanel(true); });
      inlineInput.addEventListener('input', function () { setPanel(true); });
      doc.addEventListener('click', function (e) { if (!inlineWrap.contains(e.target)) setPanel(false); });
      inlineWrap.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setPanel(false); inlineInput.blur(); } });
      inlineWrap.addEventListener('focusout', function (e) { if (e.relatedTarget && !inlineWrap.contains(e.relatedTarget)) setPanel(false); });
    }
    function openSearch() { if (inlineInput && isDesktop()) inlineInput.focus(); else search.open(); }
    $$('[data-search-open]').forEach(function (b) { b.addEventListener('click', openSearch); });
    $$('[data-search-close]', searchEl).forEach(function (b) { b.addEventListener('click', search.close); });
    doc.addEventListener('keydown', function (e) {
      var typing = /^(INPUT|TEXTAREA|SELECT)$/.test(doc.activeElement.tagName) || doc.activeElement.isContentEditable;
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); search.isOpen() ? search.close() : openSearch(); }
      else if (e.key === '/' && !typing && !search.isOpen()) { e.preventDefault(); openSearch(); }
    });
    // Kısayol ipucu: macOS'ta Ctrl yerine ⌘
    if (/Mac|iPhone|iPad/.test(navigator.platform)) $$('kbd', doc).forEach(function (k) { if (k.textContent.trim() === 'Ctrl K') k.textContent = '⌘ K'; });
  }

  /* ---------- Sticky header shadow ---------- */
  var header = $('#site-header');
  if (header && 'IntersectionObserver' in window) {
    // Sayfanın en üstündeki görünmez işaret ekrandan çıkınca gölge: açılışta ve kaydırmada yerleşim okuması (zorunlu yeniden düzenleme) yok
    var isaret = doc.createElement('div');
    isaret.setAttribute('aria-hidden', 'true');
    isaret.style.cssText = 'position:absolute;top:0;left:0;width:1px;height:5px;pointer-events:none';
    doc.body.insertBefore(isaret, doc.body.firstChild);
    new IntersectionObserver(function (g) { header.classList.toggle('is-stuck', !g[0].isIntersecting); }).observe(isaret);
  }
})();

// Duyuru bandı: kapatılınca bu metin için bir daha gösterme
document.addEventListener('click', function (e) {
  var b = e.target.closest && e.target.closest('[data-duyuru-kapat]');
  if (!b) { return; }
  var d = b.closest('[data-duyuru]');
  d.hidden = true;
  try { localStorage.setItem('forumly-duyuru', d.getAttribute('data-duyuru')); } catch (err) { /* özel pencere */ }
});

// Mobil kaydırıcı (anasayfa blog): her seferinde tek kart, alttaki noktalar hangi kartta olunduğunu gösterir ve o karta götürür
document.querySelectorAll('[data-kaydirici]').forEach(function (kay) {
  var kutu = kay.parentElement.querySelector('[data-kaydirici-noktalar]');
  if (!kutu) { return; }
  var noktalar = Array.prototype.slice.call(kutu.querySelectorAll('[data-kaydirici-nokta]'));
  var kartlar = Array.prototype.slice.call(kay.children);
  var isaretle = function (i) {
    noktalar.forEach(function (n, j) { if (j === i) { n.setAttribute('aria-current', 'true'); } else { n.removeAttribute('aria-current'); } });
  };
  noktalar.forEach(function (n, i) {
    n.addEventListener('click', function () {
      var k = kartlar[i];
      if (k) { kay.scrollTo({ left: k.offsetLeft, behavior: 'smooth' }); isaretle(i); }
    });
  });
  var bekle = null;
  kay.addEventListener('scroll', function () {
    clearTimeout(bekle);
    bekle = setTimeout(function () {
      var en = 0, fark = Infinity;
      kartlar.forEach(function (k, i) { var d = Math.abs(k.offsetLeft - kay.scrollLeft); if (d < fark) { fark = d; en = i; } });
      isaretle(en);
    }, 60);
  }, { passive: true });
});

/*! Forum etkileşimleri (bağımlılıksız): beğeni, Markdown editörü (araç çubuğu, önizleme, görsel yükleme / sürükle-bırak),
   alıntı, paylaş, kopyala, şifre göster, onay soruları, gönderi türü alanları. Tema, açılır menü, çekmece ve arama main.js'te. */
(function () {
  'use strict';
  var d = document;
  var $$ = function (s, k) { return Array.prototype.slice.call((k || d).querySelectorAll(s)); };
  var jeton = function () { var i = d.querySelector('input[name="_jeton"]'); return i ? i.value : ''; };
  var gonder = function (adres, veri) {
    var fd = veri instanceof FormData ? veri : new FormData();
    if (!(veri instanceof FormData)) { Object.keys(veri || {}).forEach(function (k) { fd.append(k, veri[k]); }); }
    fd.append('_jeton', jeton());
    return fetch(adres, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-CSRF-Token': jeton() }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { j._durum = r.status; return j; }); });
  };

  /* Beğeni */
  d.addEventListener('click', function (e) {
    var b = e.target.closest('[data-begen]');
    if (!b) { return; }
    e.preventDefault();
    if (b.disabled) { return; }
    b.disabled = true;
    gonder('/begen', { tur: b.getAttribute('data-begen'), id: b.getAttribute('data-id') }).then(function (j) {
      b.disabled = false;
      if (j._durum === 401) { location.href = '/giris/'; return; }
      if (j.hata) { return; }
      b.setAttribute('aria-pressed', j.begendi ? 'true' : 'false');
      b.classList.toggle('text-brand-600', j.begendi);
      var s = b.querySelector('[data-begen-sayi]'); if (s) { s.textContent = j.sayi; }
      if (b.getAttribute('data-begen') === 'gonderi') { var o = d.querySelector('[data-begen-ozet]'); if (o) { o.textContent = j.sayi; } }
    }).catch(function () { b.disabled = false; });
  });

  /* Onay soruları (silme vb.) */
  d.addEventListener('submit', function (e) {
    var f = e.target.closest('form[data-onay]');
    if (f && !window.confirm(f.getAttribute('data-onay'))) { e.preventDefault(); }
  });

  /* Şifre göster / gizle */
  $$('[data-sifre-goster]').forEach(function (b) {
    b.addEventListener('click', function () {
      var i = d.getElementById(b.getAttribute('data-sifre-goster'));
      var goster = i.type === 'password';
      i.type = goster ? 'text' : 'password';
      b.setAttribute('aria-pressed', goster ? 'true' : 'false');
      b.setAttribute('aria-label', goster ? 'Şifreyi gizle' : 'Şifreyi göster');
      var ik = b.querySelector('i'); if (ik) { ik.className = 'ph ph-' + (goster ? 'eye-slash' : 'eye') + ' text-lg'; }
    });
  });

  /* Kopyala (uygulama parolası) */
  $$('[data-kopyala]').forEach(function (b) {
    b.addEventListener('click', function () {
      var k = d.querySelector(b.getAttribute('data-kopyala'));
      var y = b.querySelector('[data-kopyala-yazi]');
      navigator.clipboard.writeText(k.textContent.trim()).then(function () { if (y) { y.textContent = 'Kopyalandı'; setTimeout(function () { y.textContent = 'Kopyala'; }, 2000); } });
    });
  });

  /* Paylaş: destekleyen cihazlarda paylaşım menüsü, değilse bağlantıyı kopyala */
  $$('[data-paylas]').forEach(function (b) {
    b.addEventListener('click', function () {
      var adres = b.getAttribute('data-paylas'), baslik = b.getAttribute('data-paylas-baslik');
      var y = b.querySelector('[data-paylas-yazi]');
      if (navigator.share) { navigator.share({ title: baslik, url: adres }).catch(function () {}); return; }
      navigator.clipboard.writeText(adres).then(function () { if (y) { y.textContent = 'Bağlantı kopyalandı'; setTimeout(function () { y.textContent = 'Paylaş'; }, 2000); } });
    });
  });

  /* Bildirimleri okundu say (menüden, sayfa yenilemeden) */
  $$('form[data-bildirim-okundu]').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      e.preventDefault();
      gonder('/bildirimler/okundu', {}).then(function () {
        $$('[data-bildirim-sayac]').forEach(function (s) { s.remove(); });
        $$('#dd-bildirim .bg-brand-50\\/60').forEach(function (l) { l.classList.remove('bg-brand-50/60'); });
        f.remove();
      });
    });
  });

  /* Gönderi türü: makale alanlarını aç / kapa */
  $$('[data-tur-secim]').forEach(function (r) {
    r.addEventListener('change', function () {
      var a = d.querySelector('[data-makale-alanlari]');
      if (a) { a.classList.toggle('hidden', r.value !== 'makale' || !r.checked); }
    });
  });

  /* ---------- Markdown editörü ---------- */
  function sar(t, once, sonra, varsayilan) {
    var b = t.selectionStart, s = t.selectionEnd, secili = t.value.slice(b, s) || varsayilan || '';
    t.setRangeText(once + secili + sonra, b, s, 'end');
    if (!t.value.slice(b, s)) { t.selectionStart = b + once.length; t.selectionEnd = b + once.length + secili.length; }
    t.focus();
    t.dispatchEvent(new Event('input'));
  }
  function satirOnek(t, onek) {
    var b = t.value.lastIndexOf('\n', t.selectionStart - 1) + 1, s = t.selectionEnd;
    var satirlar = t.value.slice(b, s).split('\n').map(function (l, i) { return (typeof onek === 'function' ? onek(i) : onek) + l; });
    t.setRangeText(satirlar.join('\n'), b, s, 'end');
    t.focus();
  }
  function ekle(t, metin) {
    var onceki = t.value.slice(0, t.selectionStart);
    var ayir = onceki && !/\n\n$/.test(onceki) ? (/\n$/.test(onceki) ? '\n' : '\n\n') : '';
    t.setRangeText(ayir + metin + '\n', t.selectionStart, t.selectionEnd, 'end');
    t.focus();
  }
  function yukle(editor, t, dosya) {
    var durum = editor.querySelector('[data-editor-durum]');
    var eski = durum ? durum.textContent : '';
    var yer = '![Yükleniyor: ' + dosya.name + ']()';
    ekle(t, yer);
    if (durum) { durum.textContent = 'Görsel yükleniyor…'; }
    var fd = new FormData(); fd.append('dosya', dosya);
    gonder('/medya', fd).then(function (j) {
      if (durum) { durum.textContent = j.hata ? (j.mesaj || 'Görsel yüklenemedi.') : eski; }
      t.value = t.value.replace(yer, j.hata ? '' : j.markdown);
    }).catch(function () { if (durum) { durum.textContent = 'Görsel yüklenemedi.'; } t.value = t.value.replace(yer, ''); });
  }
  $$('[data-editor]').forEach(function (ed) {
    var t = ed.querySelector('textarea');
    var onizleme = ed.querySelector('[data-editor-onizleme]');
    var islemler = {
      kalin: function () { sar(t, '**', '**', 'kalın metin'); },
      italik: function () { sar(t, '*', '*', 'italik metin'); },
      baslik: function () { satirOnek(t, '## '); },
      baglanti: function () { sar(t, '[', '](https://)', 'bağlantı metni'); },
      alinti: function () { satirOnek(t, '> '); },
      kod: function () { var s = t.value.slice(t.selectionStart, t.selectionEnd); if (s.indexOf('\n') > -1) { sar(t, '```\n', '\n```', ''); } else { sar(t, '`', '`', 'kod'); } },
      liste: function () { satirOnek(t, '- '); },
      sirali: function () { satirOnek(t, function (i) { return (i + 1) + '. '; }); }
    };
    $$('[data-md]', ed).forEach(function (b) { b.addEventListener('click', function () { islemler[b.getAttribute('data-md')](); }); });
    t.addEventListener('keydown', function (e) {
      if (!(e.ctrlKey || e.metaKey)) { return; }
      var k = e.key.toLowerCase();
      if (k === 'b') { e.preventDefault(); islemler.kalin(); } else if (k === 'i') { e.preventDefault(); islemler.italik(); } else if (k === 'k') { e.preventDefault(); islemler.baglanti(); }
      else if (k === 'enter') { var f = t.closest('form'); if (f) { e.preventDefault(); f.requestSubmit(); } }
    });
    var dosyaGirdi = ed.querySelector('[data-md-gorsel]');
    if (dosyaGirdi) { dosyaGirdi.addEventListener('change', function () { Array.prototype.forEach.call(dosyaGirdi.files, function (f) { yukle(ed, t, f); }); dosyaGirdi.value = ''; }); }
    t.addEventListener('dragover', function (e) { e.preventDefault(); });
    t.addEventListener('drop', function (e) {
      var fs = Array.prototype.filter.call(e.dataTransfer.files || [], function (f) { return /^image\//.test(f.type); });
      if (fs.length) { e.preventDefault(); fs.forEach(function (f) { yukle(ed, t, f); }); }
    });
    t.addEventListener('paste', function (e) {
      var fs = Array.prototype.filter.call((e.clipboardData && e.clipboardData.files) || [], function (f) { return /^image\//.test(f.type); });
      if (fs.length) { e.preventDefault(); fs.forEach(function (f) { yukle(ed, t, f); }); }
    });
    $$('[data-editor-sekme]', ed).forEach(function (s) {
      s.addEventListener('click', function () {
        var onizle = s.getAttribute('data-editor-sekme') === 'onizle';
        $$('[data-editor-sekme]', ed).forEach(function (x) { x.setAttribute('aria-selected', x === s ? 'true' : 'false'); });
        t.hidden = onizle; onizleme.hidden = !onizle;
        if (onizle) {
          onizleme.innerHTML = '<p class="text-muted">Önizleme hazırlanıyor…</p>';
          gonder('/onizle', { icerik: t.value }).then(function (j) { onizleme.innerHTML = j.html || '<p class="text-muted">Önizlenecek bir şey yok.</p>'; });
        }
      });
    });
    // Taslağı tarayıcıda sakla (yanlışlıkla kapanan sekmeye karşı)
    var anahtar = 'taslak:' + location.pathname + ':' + (t.name || 'icerik');
    try { if (!t.value && localStorage.getItem(anahtar)) { t.value = localStorage.getItem(anahtar); } } catch (e) {}
    var zaman;
    t.addEventListener('input', function () { clearTimeout(zaman); zaman = setTimeout(function () { try { localStorage.setItem(anahtar, t.value); } catch (e) {} }, 600); });
    var form = t.closest('form');
    if (form) { form.addEventListener('submit', function () { try { localStorage.removeItem(anahtar); } catch (e) {} }); }
  });

  /* Alıntıla: yanıt metnini editöre "> " ile ekler */
  $$('[data-alinti]').forEach(function (b) {
    b.addEventListener('click', function () {
      var t = d.getElementById('yanit-icerik');
      var kaynak = d.querySelector(b.getAttribute('data-alinti-kaynak'));
      if (!t || !kaynak) { return; }
      var metin = kaynak.value.trim().split('\n').slice(0, 12).map(function (l) { return '> ' + l; }).join('\n');
      ekle(t, b.getAttribute('data-alinti') + ' yazdı:\n' + metin + '\n');
      t.scrollIntoView({ block: 'center' });
    });
  });

  /* Anasayfa konu sekmeleri ve "daha fazla göster": adres çubuğu değişmez, liste parçası /parca/anasayfa/{sekme}/{sayfa} adresinden gelir */
  $$('[data-akis]').forEach(function (kutu) {
    var taban = kutu.getAttribute('data-akis');
    var sekmeler = $$('[data-akis-sekme]');
    var aktif = 'etkinlik';
    var istek = 0;
    var yukle = function (sekme, sayfa) {
      var no = ++istek;
      kutu.setAttribute('aria-busy', 'true');
      return fetch(taban + '/' + sekme + '/' + sayfa, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' })
        .then(function (r) { if (!r.ok) { throw new Error(String(r.status)); } return r.text(); })
        .then(function (html) {
          if (no !== istek) { return null; }
          var t = d.createElement('template'); t.innerHTML = html; return t.content;
        })
        .finally(function () { if (no === istek) { kutu.setAttribute('aria-busy', 'false'); } });
    };
    sekmeler.forEach(function (b) {
      b.addEventListener('click', function () {
        var s = b.getAttribute('data-akis-sekme');
        if (s === aktif && !kutu.hasAttribute('data-hata')) { return; }
        aktif = s;
        sekmeler.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        yukle(s, 1).then(function (parca) {
          if (!parca) { return; }
          kutu.removeAttribute('data-hata');
          kutu.replaceChildren(parca);
        }).catch(function () {
          kutu.setAttribute('data-hata', '');
          kutu.innerHTML = '<p class="p-6 text-center text-sm text-muted">Liste yüklenemedi. Bağlantınızı kontrol edip sekmeye yeniden tıklayın.</p>';
        });
      });
    });
    kutu.addEventListener('click', function (e) {
      var b = e.target.closest('[data-akis-daha]');
      if (!b) { return; }
      b.disabled = true;
      yukle(aktif, b.getAttribute('data-akis-daha')).then(function (parca) {
        if (!parca) { return; }
        var liste = kutu.querySelector('[data-akis-ogeler]');
        var yeniler = parca.querySelector('[data-akis-ogeler]');
        var ilkYeni = yeniler ? yeniler.firstElementChild : null;
        if (liste && yeniler) { while (yeniler.firstChild) { liste.appendChild(yeniler.firstChild); } }
        var eski = kutu.querySelector('[data-akis-daha-kutu]');
        if (eski) { eski.parentNode.removeChild(eski); }
        var yeniDaha = parca.querySelector('[data-akis-daha-kutu]');
        if (yeniDaha) { kutu.appendChild(yeniDaha); }
        var odak = ilkYeni && ilkYeni.querySelector('a');
        if (odak) { odak.focus({ preventScroll: true }); }
      }).catch(function () { b.disabled = false; b.textContent = 'Yüklenemedi, yeniden deneyin'; });
    });
  });
})();

// Önbellekten sunulan gönderi sayfası: görüntülenme sayacı tarayıcıdan (sekme başına bir kez)
(function () {
  var m = document.querySelector('meta[name="forum-goruntule"]');
  if (!m || !/^\d+$/.test(m.content)) { return; }
  var adres = '/goruntule/' + m.content, k = 'forum-gor-' + m.content;
  try { if (sessionStorage.getItem(k)) { return; } sessionStorage.setItem(k, '1'); } catch (e) { /* özel pencere */ }
  if (navigator.sendBeacon) { navigator.sendBeacon(adres); } else { fetch(adres, { method: 'POST', keepalive: true, credentials: 'same-origin' }); }
})();

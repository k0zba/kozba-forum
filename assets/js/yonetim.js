/*! Yönetim paneli: tümünü seç, seçim sayacı / toplu işlem çubuğu, toplu işlemde onay, "taşı" seçilince forum listesi, kategori formu önizlemesi, site ayarlarında duyuru önizlemesi ve varsayılan kural metni, menü düzenleyici. */
(function () {
  'use strict';
  var d = document;
  var $$ = function (s, k) { return Array.prototype.slice.call((k || d).querySelectorAll(s)); };
  $$('form[data-toplu]').forEach(function (form) {
    var kutular = $$('input[name="ids[]"]', form);
    var tumu = $$('[data-tumunu-sec]', form);
    var sayac = form.querySelector('[data-secim-sayisi]');
    var cubuk = form.querySelector('[data-toplu-cubuk]');
    var eylem = form.querySelector('select[name="eylem"]');
    var forum = form.querySelector('[data-tasi-forum]');
    var guncelle = function () {
      var n = kutular.filter(function (k) { return k.checked; }).length;
      if (sayac) { sayac.textContent = n; }
      if (cubuk) { cubuk.classList.toggle('opacity-50', n === 0); $$('button, select', cubuk).forEach(function (x) { x.disabled = n === 0; }); }
      tumu.forEach(function (t) { t.checked = n > 0 && n === kutular.length; t.indeterminate = n > 0 && n < kutular.length; });
    };
    kutular.forEach(function (k) { k.addEventListener('change', guncelle); });
    tumu.forEach(function (t) { t.addEventListener('change', function () { kutular.forEach(function (k) { k.checked = t.checked; }); guncelle(); }); });
    if (eylem && forum) { var f = function () { forum.hidden = eylem.value !== 'tasi'; }; eylem.addEventListener('change', f); f(); }
    form.addEventListener('submit', function (e) {
      var tek = e.submitter && e.submitter.name === 'tek';
      var secili = tek ? 1 : kutular.filter(function (k) { return k.checked; }).length;
      var ey = tek ? e.submitter.value.split(':')[0] : (eylem && eylem.value);
      var mesajlar = { sil: 'Seçilen %n öğe silinsin mi? (Geri alınabilir)', kalici_sil: 'Seçilen %n gönderi ve tüm yanıtları KALICI olarak silinsin mi? Bu işlem geri alınamaz.' };
      if (mesajlar[ey] && !window.confirm(mesajlar[ey].replace('%n', secili))) { e.preventDefault(); }
    });
    guncelle();
  });

  // Kategori formu: canlı önizleme (ikon, renk, ad, açıklama) ve "yalnız ekip" yalnızca forumlarda etkin
  $$('form[data-kategori-form]').forEach(function (form) {
    var kutu = form.querySelector('[data-onizleme-kutu]');
    var ikon = form.querySelector('[data-onizleme-ikon]');
    var ad = form.querySelector('[data-onizleme-ad]');
    var acik = form.querySelector('[data-onizleme-aciklama]');
    var yer = form.querySelector('[data-kategori-yer]');
    var ekip = form.querySelector('[data-kategori-ekip]');
    var temelSinif = kutu ? kutu.className.replace(/\S*(bg|text)-\S+/g, '').replace(/\s+/g, ' ').trim() : '';
    var ciz = function () {
      var i = form.querySelector('input[name="ikon"]:checked');
      var r = form.querySelector('input[name="renk"]:checked');
      if (ikon && i) { ikon.className = 'ph ph-' + i.value + ' text-2xl'; }
      if (kutu && r) { kutu.className = temelSinif + ' ' + r.getAttribute('data-sinif'); }
      if (ad) { ad.textContent = form.querySelector('[data-kategori-ad]').value.trim() || 'Kategori adı'; }
      if (acik) { acik.textContent = form.querySelector('[data-kategori-aciklama]').value.trim() || 'Açıklama'; }
      if (yer && ekip) {
        var bolum = yer.value === '0';
        ekip.classList.toggle('opacity-50', bolum);
        ekip.querySelector('input').disabled = bolum;
      }
    };
    form.addEventListener('input', ciz);
    form.addEventListener('change', ciz);
  });

  // Site ayarları: duyuru bandı önizlemesi ve "varsayılan kuralları ekle"
  $$('form[data-ayar-form]').forEach(function (form) {
    var kutu = form.querySelector('[data-duyuru-onizleme]');
    var bos = form.querySelector('[data-duyuru-bos]');
    var metin = form.querySelector('[data-duyuru-girdi]');
    var adres = form.querySelector('[data-duyuru-adres-girdi]');
    var ciz = function () {
      if (!kutu) { return; }
      var bant = kutu.firstElementChild;
      var t = form.querySelector('input[name="duyuru_tur"]:checked');
      var m = metin.value.trim();
      kutu.hidden = m === '';
      if (bos) { bos.hidden = m !== ''; }
      bant.querySelector('[data-duyuru-metin]').textContent = m;
      bant.querySelector('[data-duyuru-adres]').hidden = adres.value.trim() === '';
      if (t) {
        bant.className = t.getAttribute('data-sinif');
        var ik = bant.querySelector('i.ph');
        if (ik) { ik.className = 'ph ph-' + t.getAttribute('data-ikon') + ' shrink-0 text-lg'; }
      }
    };
    form.addEventListener('input', ciz);
    form.addEventListener('change', ciz);
    var doldur = form.querySelector('[data-kurallar-doldur]');
    var alan = form.querySelector('textarea[name="kurallar_metin"]');
    if (doldur && alan) {
      doldur.addEventListener('click', function () {
        if (alan.value.trim() !== '' && !window.confirm('Mevcut kural metninin yerine varsayılan metin yazılsın mı?')) { return; }
        alan.value = doldur.getAttribute('data-metin');
        alan.focus();
      });
    }
  });

  // Menüler: satır / sütun ekleme, silme, sıralama; ikon önizlemesi, sayaçlar ve sınırlar
  $$('form[data-menu-form]').forEach(function (form) {
    var kok = form.parentNode;
    var no = Date.now();
    var sablon = function (ad) { var t = kok.querySelector('template[data-sablon="' + ad + '"]'); return t ? t.innerHTML : ''; };
    var yap = function (html) { var k = d.createElement('div'); k.innerHTML = html.trim(); return k.firstElementChild; };
    var ustListe = form.querySelector('[data-menu-liste="ust"]');
    var altListe = form.querySelector('[data-menu-liste="alt"]');
    var guncelle = function () {
      var ustN = ustListe.children.length, altN = altListe.children.length;
      $$('[data-menu-ekle^="ust-"]', form).forEach(function (b) { b.disabled = ustN >= +ustListe.getAttribute('data-en-cok'); });
      var forumDugme = form.querySelector('[data-menu-ekle="ust-forumlar"]');
      if (forumDugme) { forumDugme.hidden = !!ustListe.querySelector('[data-tur="forumlar"]'); }
      var sutunDugme = form.querySelector('[data-menu-ekle="alt-sutun"]');
      if (sutunDugme) { sutunDugme.disabled = altN >= +altListe.getAttribute('data-en-cok'); }
      $$('[data-menu-sutun]', form).forEach(function (s) {
        var l = s.querySelector('[data-menu-liste]'), b = s.querySelector('[data-menu-ekle="alt-baglanti"]');
        if (l && b) { b.disabled = l.children.length >= +l.getAttribute('data-en-cok'); }
      });
      var su = form.querySelector('[data-menu-sayac="ust"]'), sa = form.querySelector('[data-menu-sayac="alt"]');
      if (su) { su.textContent = ustN; }
      if (sa) { sa.textContent = altN; }
      $$('[data-menu-tasi]', form).forEach(function (b) {
        var o = b.closest('[data-menu-satir], [data-menu-sutun]');
        b.disabled = b.getAttribute('data-menu-tasi') === '-1' ? !o.previousElementSibling : !o.nextElementSibling;
        b.classList.toggle('opacity-30', b.disabled);
      });
    };
    form.addEventListener('click', function (e) {
      var b = e.target.closest('button');
      if (!b || !form.contains(b)) { return; }
      var tur = b.getAttribute('data-menu-ekle');
      if (tur) {
        var yeni, hedef;
        no += 1;
        if (tur === 'alt-baglanti') {
          var sutun = b.closest('[data-menu-sutun]');
          hedef = sutun.querySelector('[data-menu-liste]');
          yeni = yap(sablon(tur).replace(/__c__/g, sutun.getAttribute('data-sutun')).replace(/__i__/g, no));
        } else {
          hedef = tur === 'alt-sutun' ? altListe : ustListe;
          yeni = yap(sablon(tur).replace(/__c__/g, no).replace(/__i__/g, no));
        }
        if (!yeni) { return; }
        hedef.appendChild(yeni);
        guncelle();
        var ilk = yeni.querySelector('input:not([type=hidden])');
        if (ilk) { ilk.focus(); }
        return;
      }
      var oge = b.closest('[data-menu-satir], [data-menu-sutun]');
      if (!oge) { return; }
      if (b.hasAttribute('data-menu-tasi')) {
        var yon = b.getAttribute('data-menu-tasi');
        if (yon === '-1' && oge.previousElementSibling) { oge.parentNode.insertBefore(oge, oge.previousElementSibling); }
        if (yon === '1' && oge.nextElementSibling) { oge.parentNode.insertBefore(oge.nextElementSibling, oge); }
        guncelle();
        if (!b.disabled) { b.focus(); }
      } else if (b.hasAttribute('data-menu-sil')) {
        var dolu = $$('input:not([type=hidden])', oge).some(function (i) { return i.type !== 'checkbox' && i.value.trim() !== ''; });
        var onay = b.getAttribute('data-onay-metni');
        if (onay && dolu && !window.confirm(onay)) { return; }
        oge.parentNode.removeChild(oge);
        guncelle();
      }
    });
    form.addEventListener('input', function (e) {
      if (e.target.hasAttribute('data-satir-ad')) {
        var bas = e.target.closest('[data-menu-satir]').querySelector('[data-satir-baslik]');
        if (bas) { bas.textContent = e.target.value.trim() || 'Yeni bağlantı'; }
      }
    });
    form.addEventListener('change', function (e) {
      if (e.target.hasAttribute('data-ikon-sec')) {
        var ik = e.target.closest('[data-menu-satir]').querySelector('[data-ikon-onizleme] i');
        if (ik) { ik.className = 'ph ph-' + e.target.value + ' text-lg'; }
      }
    });
    guncelle();
  });

  /* Özet grafikleri: fareyle / dokunarak gün gün değer gösterir */
  Array.prototype.forEach.call(document.querySelectorAll('[data-grafik]'), function (kutu) {
    var v; try { v = JSON.parse(kutu.getAttribute('data-grafik')); } catch (e) { return; }
    var svg = kutu.querySelector('svg'), cizgi = svg.querySelector('[data-grafik-cizgi]'), ipucu = kutu.querySelector('[data-grafik-ipucu]');
    var noktalar = svg.querySelectorAll('[data-grafik-nokta]');
    var gizle = function () { cizgi.setAttribute('visibility', 'hidden'); Array.prototype.forEach.call(noktalar, function (n) { n.setAttribute('visibility', 'hidden'); }); ipucu.classList.add('hidden'); };
    var goster = function (istemciX) {
      var r = svg.getBoundingClientRect(); if (!r.width) { return; }
      var gx = (istemciX - r.left) * v.g / r.width, i = 0, en = Infinity;
      v.x.forEach(function (x, j) { var f = Math.abs(x - gx); if (f < en) { en = f; i = j; } });
      cizgi.setAttribute('x1', v.x[i]); cizgi.setAttribute('x2', v.x[i]); cizgi.setAttribute('visibility', 'visible');
      var satir = '<p class="mb-1 font-bold">' + v.gunler[i] + '</p>';
      v.seriler.forEach(function (s, k) {
        var n = noktalar[k]; n.setAttribute('cx', v.x[i]); n.setAttribute('cy', s.y[i]); n.setAttribute('visibility', 'visible');
        satir += '<p class="flex items-center justify-between gap-4"><span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 rounded-full" style="background:' + s.renk + '"></span>' + s.ad + '</span><b>' + s.v[i].toLocaleString('tr-TR') + '</b></p>';
      });
      ipucu.innerHTML = satir; ipucu.classList.remove('hidden');
      var px = v.x[i] * r.width / v.g, w = ipucu.offsetWidth;
      ipucu.style.left = Math.max(0, Math.min(r.width - w, px + (px > r.width / 2 ? -w - 12 : 12))) + 'px';
      ipucu.style.top = '8px';
    };
    svg.addEventListener('pointermove', function (e) { goster(e.clientX); });
    svg.addEventListener('pointerdown', function (e) { goster(e.clientX); });
    svg.addEventListener('pointerleave', gizle);
  });

  // Rol izin düzenleyici: sayaçlar, grup başına tümünü seç, şablonlar, panel bağımlılığı, rozet önizlemesi
  $$('form[data-rol-form]').forEach(function (form) {
    var kutular = $$('input[name="yetkiler[]"]', form);
    var sayac = form.querySelector('[data-izin-sayac]');
    var panel = form.querySelector('[data-izin-panel]');
    var yonetimKutulari = $$('[data-izin-grup="yonetim"] input[name="yetkiler[]"]', form).filter(function (k) { return k !== panel; });
    var guncelle = function () {
      if (sayac) { sayac.textContent = kutular.filter(function (k) { return k.checked; }).length; }
      $$('[data-izin-grup]', form).forEach(function (g) {
        var ks = $$('input[name="yetkiler[]"]', g);
        var sec = ks.filter(function (k) { return k.checked; }).length;
        var gs = g.querySelector('[data-izin-grup-sayac]');
        if (gs) { gs.textContent = sec + '/' + ks.length; }
        var b = g.querySelector('[data-izin-grup-dugme]');
        if (b) { b.textContent = sec === ks.length ? 'Tümünü kaldır' : 'Tümünü seç'; }
      });
    };
    form.addEventListener('change', function (e) {
      var k = e.target;
      if (panel && yonetimKutulari.indexOf(k) > -1 && k.checked) { panel.checked = true; }
      if (panel && k === panel && !panel.checked) { yonetimKutulari.forEach(function (x) { x.checked = false; }); }
      guncelle();
    });
    $$('[data-izin-grup-dugme]', form).forEach(function (b) {
      b.addEventListener('click', function () {
        var ks = $$('input[name="yetkiler[]"]:not(:disabled)', b.closest('[data-izin-grup]'));
        var hepsi = ks.every(function (k) { return k.checked; });
        ks.forEach(function (k) { k.checked = !hepsi; });
        guncelle();
      });
    });
    $$('[data-izin-sablon]', form).forEach(function (b) {
      b.addEventListener('click', function () {
        var liste = [];
        try { liste = JSON.parse(b.getAttribute('data-izin-sablon')) || []; } catch (e) { liste = []; }
        kutular.forEach(function (k) { if (!k.disabled) { k.checked = liste.indexOf(k.value) > -1; } });
        guncelle();
      });
    });
    var rozet = form.querySelector('[data-rol-rozet]');
    var ad = form.querySelector('[data-rol-ad]');
    if (rozet) {
      $$('input[name="renk"]', form).forEach(function (r) {
        r.addEventListener('change', function () { if (r.checked) { rozet.className = rozet.getAttribute('data-taban') + ' ' + r.getAttribute('data-sinif'); } });
      });
      if (ad) { ad.addEventListener('input', function () { rozet.textContent = ad.value.trim() || 'Rol adı'; }); }
    }
    guncelle();
  });

  // Katlanır bölümler (<details data-katlanir="ad">): açık / kapalı durumu tarayıcıda hatırlanır; hatalı alan içeren bölüm hep açılır
  $$('details[data-katlanir]').forEach(function (k) {
    var anahtar = 'yonetim-katlanir:' + k.getAttribute('data-katlanir');
    if (k.querySelector('[aria-invalid="true"]')) {
      k.open = true;
    } else {
      try { var v = localStorage.getItem(anahtar); if (v !== null) { k.open = v === '1'; } } catch (e) {}
    }
    k.addEventListener('toggle', function () { try { localStorage.setItem(anahtar, k.open ? '1' : '0'); } catch (e) {} });
  });

  // Onay isteyen tek düğmeler (formun diğer düğmeleri sormadan gönderir)
  d.addEventListener('click', function (e) {
    var b = e.target.closest('button[data-onay]');
    if (b && !window.confirm(b.getAttribute('data-onay'))) { e.preventDefault(); }
  });

  // Adet seçici (− sayı +)
  $$('[data-adet]').forEach(function (kutu) {
    var g = kutu.querySelector('input');
    $$('[data-adim]', kutu).forEach(function (b) {
      b.addEventListener('click', function () {
        var min = +(g.min || 1), max = +(g.max || 50), v = (parseInt(g.value, 10) || 0) + (+b.getAttribute('data-adim'));
        g.value = Math.max(min, Math.min(max, v));
      });
    });
  });

  // Bot görev işleyici: zamanı gelmiş görevleri tek tek çalıştırır (sayfa kapanırsa cron devam eder)
  $$('[data-bot-isleyici]').forEach(function (kutu) {
    var adres = kutu.getAttribute('data-adres');
    var sayac = kutu.querySelector('[data-bot-sayac]');
    var gunluk = kutu.querySelector('[data-bot-gunluk]');
    var durum = kutu.querySelector('[data-bot-durum]');
    var dur = kutu.querySelector('[data-bot-dur]');
    var jeton = function () { var i = d.querySelector('input[name="_jeton"]'); return i ? i.value : ''; };
    var durdu = false, hata = 0, islenen = 0;
    if (dur) { dur.addEventListener('click', function () { durdu = true; dur.disabled = true; durum.textContent = 'Durduruldu. Kalan görevleri arka plan cron çalıştıracak.'; }); }
    var satir = function (metin, iyi) {
      var li = d.createElement('li');
      li.className = 'flex items-start gap-2 ' + (iyi ? 'text-ink' : 'text-rose-600 dark:text-rose-400');
      li.textContent = (iyi ? '✓ ' : '✕ ') + metin;
      gunluk.insertBefore(li, gunluk.firstChild);
    };
    var adim = function () {
      if (durdu) { return; }
      var fd = new FormData(); fd.append('_jeton', jeton());
      fetch(adres, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-CSRF-Token': jeton() }, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (j.islenen) { islenen++; satir(j.islenen.metin, j.islenen.durum === 'tamam'); }
          if (sayac) { sayac.textContent = j.bekleyen; }
          if (j.bekleyen > 0 && !durdu) { durum.textContent = 'Çalışıyor… (' + islenen + ' görev bitti)'; setTimeout(adim, 400); return; }
          durum.textContent = islenen + ' görev işlendi. Sayfa yenileniyor…';
          if (dur) { dur.hidden = true; }
          setTimeout(function () { location.reload(); }, 1500);
        })
        .catch(function () {
          hata++;
          if (hata < 3) { setTimeout(adim, 3000); return; }
          durum.textContent = 'Bağlantı hatası. Kalan görevleri arka plan cron çalıştıracak.';
        });
    };
    adim();
  });
  // Konu şablonu: değişken düğmesi, imlecin bulunduğu (ya da en son odaklanan) isteme eklenir
  var sablon = d.querySelector('[data-sablon-formu]');
  if (sablon) {
    var sonAlan = sablon.querySelector('textarea');
    sablon.addEventListener('focusin', function (e) { if (e.target.tagName === 'TEXTAREA') { sonAlan = e.target; } });
    sablon.querySelectorAll('[data-degisken]').forEach(function (b) {
      b.addEventListener('mousedown', function (e) { e.preventDefault(); }); // odak istemde kalsın
      b.addEventListener('click', function () {
        if (!sonAlan) { return; }
        var deger = b.getAttribute('data-degisken');
        var bas = sonAlan.selectionStart, son = sonAlan.selectionEnd;
        sonAlan.focus();
        sonAlan.setRangeText(deger, bas, son, 'end');
        sonAlan.dispatchEvent(new Event('input', { bubbles: true }));
      });
    });
  }

  // AI Bot ayarları: sağlayıcı seçilince yalnız onun alanları AJAX ile yüklenir (diğer sağlayıcıların anahtar kutusu sayfada olmaz)
  var panel = d.querySelector('[data-saglayici-panel]');
  if (panel && window.fetch) {
    var istekNo = 0;
    d.querySelectorAll('input[name="saglayici"]').forEach(function (r) {
      r.addEventListener('change', function () {
        if (!r.checked) { return; }
        var no = ++istekNo;
        panel.setAttribute('aria-busy', 'true');
        panel.style.opacity = '.5';
        fetch(panel.getAttribute('data-saglayici-panel') + encodeURIComponent(r.value) + '/', { credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
          .then(function (y) { if (!y.ok) { throw new Error(y.status); } return y.text(); })
          .then(function (html) { if (no === istekNo) { panel.innerHTML = html; } })
          .catch(function () { if (no === istekNo) { panel.innerHTML = '<p class="rounded-xl bg-rose-500/10 px-4 py-3 text-sm font-medium text-rose-700 dark:text-rose-300" role="alert">Sağlayıcı alanları yüklenemedi. Sayfayı yenileyin.</p>'; } })
          .then(function () { if (no === istekNo) { panel.removeAttribute('aria-busy'); panel.style.opacity = ''; } });
      });
    });
  }
})();

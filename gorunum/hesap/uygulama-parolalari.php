<?php
/**
 * Uygulama parolaları: ad + hesap şifresiyle yeni parola oluşturma (yalnızca bir kez gösterilir), mevcut parolalar
 * (ön ek, oluşturma, son kullanım, son IP), iptal; API kullanım örneği.
 */
bant('Hesap ayarları', [['Hesap', '/hesap'], ['Uygulama parolaları', null]], 'Profilinizi, şifrenizi ve uygulama erişimlerinizi yönetin.');
$apiKok = tam_url('/api/v1');
?>
<div class="container-site relative z-10 -mt-8 grid grid-cols-1 gap-6 lg:grid-cols-[260px_minmax(0,1fr)]">
  <div><?php parca('hesap-menu', ['sekme' => $sekme]); ?></div>
  <div class="min-w-0 space-y-6">
    <?php if ($yeni) { ?>
    <section class="rounded-2xl border-2 border-emerald-500/60 bg-emerald-500/5 p-5 sm:p-7" aria-labelledby="yeni-parola" role="status">
      <h2 id="yeni-parola" class="flex items-center gap-2 text-lg font-extrabold text-emerald-800 dark:text-emerald-300"><?= ikon('check-circle', 'text-xl') ?>"<?= h($yeni['ad']) ?>" için yeni parolanız</h2>
      <p class="mt-1 text-sm text-muted">Bu parolayı şimdi kopyalayın; <b class="text-ink">bir daha gösterilmeyecek</b>. Kaybederseniz silip yenisini oluşturun.</p>
      <div class="mt-4 flex flex-col gap-2 sm:flex-row">
        <code class="flex min-h-12 flex-1 select-all items-center break-all rounded-xl border border-line bg-surface px-4 py-2 font-mono text-base tracking-wider sm:text-lg" id="yeni-parola-deger"><?= h($yeni['parola']) ?></code>
        <button type="button" class="btn btn-primary !h-12" data-kopyala="#yeni-parola-deger"><?= ikon('copy') ?><span data-kopyala-yazi>Kopyala</span></button>
      </div>
      <p class="mt-3 text-xs text-muted">Kullanıcı adınız: <b class="font-mono text-ink"><?= h($u['kadi']) ?></b> — boşluklar isteğe bağlıdır.</p>
    </section>
    <?php } ?>

    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7" aria-labelledby="yeni-olustur">
      <h2 id="yeni-olustur" class="text-lg font-extrabold">Uygulama parolaları</h2>
      <p class="mt-1 text-sm text-muted">Uygulama parolaları; betiklerin, mobil uygulamaların ya da otomasyon araçlarının hesabınız adına <a href="/api/v1" class="font-semibold text-brand-600 hover:underline">REST API</a> üzerinden içerik girmesini sağlar. Hesap şifrenizi paylaşmanız gerekmez ve her parolayı ayrı ayrı iptal edebilirsiniz. Uygulama parolasıyla siteye giriş yapılamaz.</p>
      <form method="post" class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
        <?= csrf_alani() ?>
        <?php parca('alan', ['ad' => 'ad', 'etiket' => 'Parola adı', 'zorunlu' => true, 'hata' => $hatalar['ad'] ?? null, 'ek' => 'maxlength="80" placeholder="Örn. İçerik aktarma betiği"']); ?>
        <?php parca('alan', ['ad' => 'sifre', 'id' => 'up-sifre', 'etiket' => 'Hesap şifreniz', 'tur' => 'password', 'zorunlu' => true, 'oto' => 'current-password', 'hata' => $hatalar['sifre'] ?? null]); ?>
        <button type="submit" class="btn btn-primary !h-12"><?= ikon('plus') ?>Oluştur</button>
      </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-line bg-surface shadow-sm" aria-labelledby="mevcut">
      <h2 id="mevcut" class="border-b border-line px-5 py-4 font-bold">Etkin parolalar (<?= count($liste) ?>)</h2>
      <?php if ($liste) { ?>
      <ul class="divide-y divide-line">
        <?php foreach ($liste as $p) { ?>
        <li class="flex flex-col gap-3 px-5 py-4 sm:flex-row sm:items-center">
          <div class="min-w-0 flex-1"><p class="font-semibold"><?= h($p['ad']) ?> <span class="ml-1 font-mono text-xs text-muted"><?= h($p['on_ek']) ?>••••</span></p><p class="mt-0.5 text-xs text-muted">Oluşturma: <?= h(tarih_tr($p['olusturma'])) ?> · Son kullanım: <?= $p['son_kullanim'] ? h(zaman_once($p['son_kullanim'])) . ($p['son_ip'] ? ' (' . h($p['son_ip']) . ')' : '') : 'hiç kullanılmadı' ?></p></div>
          <form method="post" action="/hesap/uygulama-parolalari/<?= (int) $p['id'] ?>/sil" data-onay="&quot;<?= h($p['ad']) ?>&quot; parolası iptal edilsin mi? Onu kullanan uygulamalar erişimini kaybeder."><?= csrf_alani() ?><button type="submit" class="btn btn-outline !h-9 text-rose-700 dark:text-rose-400"><?= ikon('trash') ?>İptal et</button></form>
        </li>
        <?php } ?>
      </ul>
      <?php } else { ?><p class="px-5 py-8 text-center text-sm text-muted">Henüz uygulama parolası oluşturmadınız.</p><?php } ?>
    </section>

    <section class="rounded-2xl border border-line bg-surface p-5 shadow-sm sm:p-7" aria-labelledby="ornek">
      <h2 id="ornek" class="font-bold">Örnek: API ile tartışma açmak</h2>
      <pre class="mt-3 overflow-x-auto rounded-xl bg-slate-950 p-4 text-xs leading-relaxed text-slate-100"><code>curl -u "<?= h($u['kadi']) ?>:xxxx xxxx xxxx xxxx xxxx xxxx" \
  -H "Content-Type: application/json" \
  -d '{"tur":"tartisma","kategori":"genel-sohbet","baslik":"API ile açılan ilk konu","icerik":"Merhaba **dünya**!","etiketler":["api"]}' \
  <?= h($apiKok) ?>/gonderiler</code></pre>
      <p class="mt-3 text-sm text-muted">Tüm uç noktalar: <a href="/api/v1" class="font-mono font-semibold text-brand-600 hover:underline"><?= h($apiKok) ?></a></p>
    </section>
  </div>
</div>

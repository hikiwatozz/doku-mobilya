<?php
require_once __DIR__.'/parcalar/yardimci.php';
$aktifSayfa = 'urun.php';
$u = $vm['urun'];
$gorsel = urunGorselBilgisi($u);
require __DIR__.'/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
<a class="text-link" href="index.php">← Koleksiyona dön</a>
<section class="detail section-block">
  <?php if ($gorsel['fotograf']): ?>
  <button type="button" class="photo-trigger" id="photo-trigger" aria-haspopup="dialog" aria-label="<?= dokuTasarimH($u['ad'] . ' fotoğrafını büyüt') ?>">
    <img src="<?= dokuTasarimH($gorsel['src']) ?>" alt="<?= dokuTasarimH($u['ad'] . ' ürün fotoğrafı') ?>" width="<?= (int)$gorsel['width'] ?>" height="<?= (int)$gorsel['height'] ?>" fetchpriority="high">
    <span class="photo-zoom" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5 5M7.5 10.5h6M10.5 7.5v6"/></svg></span>
  </button>
  <dialog class="photo-dialog" id="photo-dialog" aria-label="<?= dokuTasarimH($u['ad'] . ' büyütülmüş fotoğrafı') ?>">
    <div class="photo-view">
      <button type="button" class="photo-close" aria-label="Fotoğrafı kapat" autofocus><span aria-hidden="true">×</span></button>
      <img src="<?= dokuTasarimH($gorsel['src']) ?>" alt="<?= dokuTasarimH($u['ad'] . ' ürün fotoğrafı') ?>" width="<?= (int)$gorsel['width'] ?>" height="<?= (int)$gorsel['height'] ?>">
    </div>
  </dialog>
  <?php else: ?>
  <img class="detail-fallback" src="<?= dokuTasarimH($gorsel['src']) ?>" alt="<?= dokuTasarimH($u['ad'] . ' kategori çizimi') ?>" width="660" height="400">
  <?php endif; ?>
  <div>
    <p class="eyebrow"><?= dokuTasarimH($u['kategori']) ?></p>
    <h1><?= dokuTasarimH($u['ad']) ?></h1>
    <p><?= dokuTasarimH($u['aciklama']) ?></p>
    <p class="price"><?= number_format($u['fiyat'],0,',','.') ?> TL</p>
    <p><?= $vm['toplam'] ? '★ '.number_format($vm['ortalama'],1,',','.').' / 5 · '.$vm['toplam'].' yorum' : 'Henüz yorum yok' ?></p>
    <a href="#yorum-formu" class="button" data-open-review>Yorum yaz</a>
  </div>
</section>
<?php require __DIR__.'/parcalar/form.php'; ?>
<section class="section-block" id="deneyimler">
<h2>Ürün yorumları</h2>
<div class="review-grid">
<?php foreach ($vm['yorumlar'] as $r) dokuTasarimYorum($r); ?>
</div>
<?php if ($vm['toplam_sayfa'] > 1): ?>
<nav class="pager-detail" aria-label="Ürün yorumları">
<?php foreach ([-1=>'← Önceki',1=>'Sonraki →'] as $d=>$etiket):
    $n=$vm['sayfa']+$d;
    if ($n>=1 && $n<=$vm['toplam_sayfa']): ?>
<a class="text-link" href="urun.php?id=<?= $u['id'] ?>&amp;sayfa=<?= $n ?>#deneyimler"><?= $etiket ?></a>
<?php endif; endforeach; ?>
<span><?= $vm['sayfa'] ?> / <?= $vm['toplam_sayfa'] ?></span>
</nav>
<?php endif; ?>
</section></main>
<script src="assets/js/urun-fotograf.js" defer></script>
<?php require __DIR__.'/parcalar/alt.php'; ?>

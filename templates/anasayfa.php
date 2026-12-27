<?php
declare(strict_types=1);
require_once __DIR__ . '/parcalar/yardimci.php';
$firma = $vm['firma'] ?? [];
$markaAdi = $firma['ad'] ?? '';
$aktifSayfa = 'index.php';
require __DIR__ . '/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
  <section class="hero">
    <div class="hero-copy">
      <p class="eyebrow"><?= dokuTasarimH($markaAdi) ?></p>
      <h1><?= dokuTasarimH($firma['slogan'] ?? '') ?></h1>
      <p class="hero-description"><?= dokuTasarimH($firma['tanitim'] ?? '') ?></p>
      <div class="hero-actions"><a class="button" href="#urun-baslik">Ürünleri keşfet</a><a class="button button-secondary" href="yorumlar.php">Müşteri yorumları</a></div>
    </div>
    <?php $kapak = urunGorselBilgisi(['id'=>2, 'kategori'=>'Oturma Odası']); ?>
    <div class="hero-photo"><img src="<?= dokuTasarimH($kapak['src']) ?>" width="<?= (int)$kapak['width'] ?>" height="<?= (int)$kapak['height'] ?>" alt="Yeşil üçlü kanepe" fetchpriority="high"></div>
  </section>
  <section class="section-block" aria-labelledby="urun-baslik">
    <div class="section-heading"><div><p class="eyebrow">Koleksiyon</p><h2 id="urun-baslik">Ürünler</h2></div></div>
    <div class="product-grid">
      <?php foreach (($vm['urunler'] ?? []) as $urun): ?>
        <?php $gorsel = urunGorselBilgisi($urun, true); ?>
        <a class="product-card" data-product="<?= (int)$urun['id'] ?>" href="urun.php?id=<?= (int)$urun['id'] ?>">
          <img class="product-image" src="<?= dokuTasarimH($gorsel['src']) ?>" alt="<?= dokuTasarimH($urun['ad'] . ($gorsel['fotograf'] ? ' ürün fotoğrafı' : ' kategori çizimi')) ?>" loading="lazy" decoding="async" width="<?= (int)$gorsel['width'] ?>" height="<?= (int)$gorsel['height'] ?>">
          <div class="product-body">
            <span class="badge"><?= dokuTasarimH($urun['kategori'] ?? '') ?></span>
            <h3><?= dokuTasarimH($urun['ad'] ?? '') ?></h3>
            <p class="product-rating"><?php $p = $urun['puan_ozeti'] ?? ['adet'=>0,'ortalama'=>0]; ?>
              <?php if ($p['adet']): ?><span aria-hidden="true">★</span> <?= number_format($p['ortalama'],1,',','.') ?> / 5 · <?= dokuSayi($p['adet']) ?> yorum<?php else: ?>Henüz yorum yok<?php endif; ?>
            </p>
            <p class="price"><?= number_format((int) ($urun['fiyat'] ?? 0), 0, ',', '.') ?> TL</p>
          </div>
          <span class="text-link">Ürünü incele →</span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="section-block" aria-labelledby="son-baslik">
    <div class="section-heading"><div><p class="eyebrow">Deneyimler</p><h2 id="son-baslik">Son yorumlar</h2></div><a class="text-link" href="yorumlar.php">Tüm yorumları gör →</a></div>
    <div class="review-grid">
      <?php foreach (($vm['yorumlar'] ?? []) as $yorum) { dokuTasarimYorum($yorum); } ?>
      <?php if (empty($vm['yorumlar'])): ?><p class="empty-state">Henüz yorum yok.</p><?php endif; ?>
    </div>
  </section>
  <?php require __DIR__.'/parcalar/form.php'; ?>
</main>
<?php require __DIR__ . '/parcalar/alt.php'; ?>

<?php
declare(strict_types=1);
require_once __DIR__ . '/parcalar/yardimci.php';
$firma = $vm['firma'] ?? [];
$markaAdi = $firma['ad'] ?? '';
$sayfaBasligi = $markaAdi;
$aktifSayfa = 'index.php';
require __DIR__ . '/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
  <section class="hero">
    <p class="eyebrow"><?= dokuTasarimH($markaAdi) ?></p>
    <h1><?= dokuTasarimH($firma['slogan'] ?? '') ?></h1>
    <p class="hero-description"><?= dokuTasarimH($firma['tanitim'] ?? '') ?></p>
  </section>
  <section class="section-block" aria-labelledby="urun-baslik">
    <div class="section-heading"><div><p class="eyebrow">Koleksiyon</p><h2 id="urun-baslik">Ürünler</h2></div></div>
    <div class="product-grid">
      <?php foreach (($vm['urunler'] ?? []) as $urun): ?>
        <article class="product-card">
          <img class="product-image" src="assets/images/<?= dokuTasarimH(dokuTasarimGorsel((string) ($urun['kategori'] ?? ''))) ?>" alt="" loading="lazy" width="660" height="400">
          <div class="product-body">
            <span class="badge"><?= dokuTasarimH($urun['kategori'] ?? '') ?></span>
            <h3><?= dokuTasarimH($urun['ad'] ?? '') ?></h3>
            <p class="muted"><?= dokuTasarimH($urun['aciklama'] ?? '') ?></p>
            <p class="price"><?= number_format((int) ($urun['fiyat'] ?? 0), 0, ',', '.') ?> TL</p>
          </div>
        </article>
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
  <section class="section-block form-panel" aria-labelledby="form-baslik">
    <p class="eyebrow">Geri bildirim</p><h2 id="form-baslik">Yorum ekle</h2>
    <p class="form-note">Bu bir okul demosudur. Gerçek müşteri bilgileri girmeyin.</p>
    <?php if (($vm['mesaj'] ?? '') !== ''): ?><p class="notice" role="status"><?= dokuTasarimH($vm['mesaj']) ?></p><?php endif; ?>
    <form class="form-grid" method="post" action="yorum_ekle.php">
      <input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf'] ?? '') ?>">
      <div class="field"><label for="urun-id">Ürün</label><select id="urun-id" name="urun_id" required>
        <option value="">Ürün seçin</option>
        <?php foreach (($vm['urunler'] ?? []) as $urun): ?><option value="<?= dokuTasarimH($urun['id'] ?? '') ?>"><?= dokuTasarimH($urun['ad'] ?? '') ?></option><?php endforeach; ?>
      </select></div>
      <div class="field"><label for="isim">Görünen ad</label><input id="isim" name="isim" minlength="2" maxlength="50" required autocomplete="off"></div>
      <div class="field"><label for="puan">Yıldız puanı</label><select id="puan" name="puan" required>
        <option value="">Puan seçin</option>
        <?php for ($puan = 1; $puan <= 5; $puan++): ?><option value="<?= $puan ?>"><?= $puan ?> / 5 ★</option><?php endfor; ?>
      </select></div>
      <div class="field full-width"><label for="yorum">Yorum</label><textarea id="yorum" name="yorum" rows="5" minlength="3" maxlength="500" required aria-describedby="yorum-yardim"></textarea><small id="yorum-yardim">3–500 karakter.</small></div>
      <div class="full-width"><button class="button" type="submit">Yorumu gönder</button></div>
    </form>
  </section>
</main>
<?php require __DIR__ . '/parcalar/alt.php'; ?>

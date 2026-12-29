<?php
declare(strict_types=1);
require_once __DIR__ . '/parcalar/yardimci.php';
$aktifSayfa = 'yorumlar.php';
$filtre = $vm['filtre'] ?? [];
$analizDonus = $vm['analiz_donus'] ?? [];
$donusGet = $analizDonus !== [] ? ['analiz' => $analizDonus] : [];
$sayfa = max(1, (int) ($vm['sayfa'] ?? 1));
$toplamSayfa = max(1, (int) ($vm['toplam_sayfa'] ?? 1));
require __DIR__ . '/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
  <div class="page-heading"><p class="eyebrow">Deneyimler</p><h1>Yorumlar</h1><p class="muted">Ürün yorumlarını duygu ve konuya göre inceleyin.</p></div>
  <?php if ($analizDonus !== []): ?>
  <p><a class="text-link" href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', array_diff_key($analizDonus, ['donus' => true]))) ?>">← Analize dön</a></p>
  <?php endif; ?>
  <details class="filter-disclosure" open>
  <summary>Yorum filtreleri</summary>
  <form class="filter-panel" method="get" action="yorumlar.php" aria-label="Yorum filtreleri">
    <?php dokuGizliGetAlanlari($donusGet); ?>
    <div class="field"><label for="q">Arama</label><input type="search" id="q" name="q" value="<?= dokuTasarimH($filtre['q'] ?? '') ?>" placeholder="Yorumlarda ara"></div>
    <div class="field"><label for="duygu">Duygu</label><select id="duygu" name="duygu"><option value="">Tümü</option>
      <?php foreach (dokuTasarimDuygular() as $deger => $etiket): ?><option value="<?= dokuTasarimH($deger) ?>"<?= ($filtre['duygu'] ?? '') === $deger ? ' selected' : '' ?>><?= dokuTasarimH($etiket) ?></option><?php endforeach; ?>
    </select></div>
    <div class="field"><label for="urun">Ürün</label><select id="urun" name="urun"><option value="">Tüm ürünler</option>
      <?php foreach (($vm['urunler'] ?? []) as $u): ?><option value="<?= (int)$u['id'] ?>"<?= ($filtre['urun'] ?? '') === (string)$u['id'] ? ' selected' : '' ?>><?= dokuTasarimH($u['ad']) ?></option><?php endforeach; ?>
    </select></div>
    <div class="field"><label for="urun-kategori">Ürün kategorisi</label><select id="urun-kategori" name="urun_kategori"><option value="">Tümü</option>
      <?php foreach (array_unique(DOKU_URUN_KATEGORI_GRUPLARI) as $kategori): ?>
      <option value="<?= dokuTasarimH($kategori) ?>"<?= ($filtre['urun_kategori'] ?? '') === $kategori ? ' selected' : '' ?>><?= dokuTasarimH($kategori) ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="field"><label for="yildiz">Yıldız puanı</label><select id="yildiz" name="puan"><option value="">Tümü</option>
      <?php for ($n=1;$n<=5;$n++): ?><option value="<?= $n ?>"<?= ($filtre['puan'] ?? '') === (string)$n ? ' selected' : '' ?>><?= $n ?> yıldız</option><?php endfor; ?>
    </select></div>
    <div class="field"><label for="konu">Konu</label><select id="konu" name="konu"><option value="">Tümü</option>
      <?php foreach (dokuTasarimKonular() as $deger => $etiket): ?><option value="<?= dokuTasarimH($deger) ?>"<?= ($filtre['konu'] ?? '') === $deger ? ' selected' : '' ?>><?= dokuTasarimH($etiket) ?></option><?php endforeach; ?>
    </select></div>
    <div class="field"><label for="sikayet">Şikâyet konusu</label><select id="sikayet" name="sikayet"><option value="">Tümü</option>
      <?php foreach (dokuTasarimKonular() as $deger => $etiket): ?>
      <option value="<?= dokuTasarimH($deger) ?>"<?= ($filtre['sikayet'] ?? '') === $deger ? ' selected' : '' ?>><?= dokuTasarimH($etiket) ?></option>
      <?php endforeach; ?>
    </select></div>
    <div class="field"><label for="sirala">Sıralama</label><select id="sirala" name="sirala">
      <?php foreach (['' => 'En yeni', 'eski' => 'En eski', 'puan_yuksek' => 'En yüksek puan', 'puan_dusuk' => 'En düşük puan'] as $kod => $etiket): ?>
      <option value="<?= dokuTasarimH($kod) ?>"<?= ($filtre['sirala'] ?? '') === $kod ? ' selected' : '' ?>><?= dokuTasarimH($etiket) ?></option>
      <?php endforeach; ?>
    </select></div>
    <label class="yorum-sikayet-secimi"><input type="checkbox" name="sikayetli" value="1"<?= ($filtre['sikayetli'] ?? '') === '1' ? ' checked' : '' ?>> Yalnızca şikâyet içeren yorumlar</label>
    <div class="filter-actions"><button class="button" type="submit">Filtrele</button><a class="text-link" href="<?= dokuTasarimH(dokuFiltreUrl('yorumlar.php', $donusGet)) ?>">Sıfırla</a></div>
  </form>
  </details>
  <section class="section-block" aria-labelledby="liste-baslik">
    <div class="section-heading"><h2 id="liste-baslik">Yorum listesi</h2><p class="muted"><?= number_format((int) ($vm['toplam'] ?? 0), 0, ',', '.') ?> sonuç</p></div>
    <?php if (empty($vm['yorumlar'])): ?>
      <p class="empty-state">Filtrelere uygun yorum bulunamadı.</p>
    <?php else: ?>
      <div class="review-grid"><?php foreach ($vm['yorumlar'] as $yorum) { dokuTasarimYorum($yorum); } ?></div>
    <?php endif; ?>
    <nav class="pagination" aria-label="Yorum sayfaları">
      <?php if ($sayfa > 1): ?><a href="<?= dokuTasarimH(dokuTasarimSayfaUrl($filtre, $sayfa - 1, $analizDonus)) ?>" rel="prev">← Önceki</a><?php endif; ?>
      <span aria-current="page">Sayfa <?= $sayfa ?> / <?= $toplamSayfa ?></span>
      <?php if ($sayfa < $toplamSayfa): ?><a href="<?= dokuTasarimH(dokuTasarimSayfaUrl($filtre, $sayfa + 1, $analizDonus)) ?>" rel="next">Sonraki →</a><?php endif; ?>
    </nav>
  </section>
</main>
<?php require __DIR__ . '/parcalar/alt.php'; ?>

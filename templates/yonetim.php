<?php
require_once __DIR__ . '/parcalar/yardimci.php';
$aktifSayfa = 'yonetim.php';
require __DIR__ . '/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
<h1>Yorum yönetimi</h1>
<form method="post" class="pager-detail">
  <input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf']) ?>">
  <?php if ($vm['admin']): ?>
  <button class="button" name="islem" value="cikis">Çıkış</button>
  <?php else: ?>
  <label>Yönetici parolası <input required type="password" name="parola" autocomplete="current-password"></label>
  <button class="button" name="islem" value="giris">Giriş</button>
  <?php endif; ?>
</form>
<?php if ($vm['admin']): ?>
<?php
$durum = $vm['analiz_durumu'];
$bilinen = (int) $durum['bert'] + (int) $durum['php'];
$sonHata = $durum['son_hata'];
$duygular = dokuTasarimDuygular();
$konular = dokuTasarimKonular();
?>
<?php if ($vm['mesaj'] !== ''): ?><p class="notice" role="status"><?= dokuTasarimH($vm['mesaj']) ?></p><?php endif; ?>
<section class="chart-panel section-block" aria-labelledby="ai-durum">
  <h2 id="ai-durum">Yapay Zekâ Durumu</h2>
  <p>Kayıtlı ilk analizlere göre. Tarihler UTC olarak gösterilir.</p>
  <dl class="admin-analiz-grid">
    <div><dt>Ana model</dt><dd>BERTurk 8B INT8</dd></div>
    <div><dt>Yedek motor</dt><dd>PHP 7B.2</dd></div>
    <div><dt>Son başarılı BERT analizi</dt><dd><?= dokuTasarimH($durum['son_bert'] ? substr($durum['son_bert'], 0, 19) : 'Kayıt yok') ?></dd></div>
    <div><dt>Son analiz süresi</dt><dd><?= $durum['son_ms'] === false ? 'Kayıt yok' : dokuSayi((int) $durum['son_ms']) . ' ms' ?></dd></div>
    <div><dt>Ortalama analiz süresi</dt><dd><?= $durum['ortalama_ms'] === null ? 'Kayıt yok' : number_format((float) $durum['ortalama_ms'], 1, ',', '.') . ' ms' ?></dd></div>
    <div><dt>BERT ile analiz edilen</dt><dd><?= dokuSayi((int) $durum['bert']) ?></dd></div>
    <div><dt>PHP yedeği ile analiz edilen</dt><dd><?= dokuSayi((int) $durum['php']) ?></dd></div>
    <div><dt>Motor bilgisi bilinmeyen</dt><dd><?= dokuSayi($durum['bilinmeyen']) ?></dd></div>
    <div><dt>Yedek kullanım oranı</dt><dd><?= $bilinen > 0 ? '%' . dokuOran((int) $durum['php'], $bilinen) : 'Kayıt yok' ?></dd></div>
    <div><dt>Son teknik hata</dt><dd><?= $sonHata ? dokuTasarimH(substr($sonHata['tarih'], 0, 19) . ' · ' . $sonHata['hata_kodu']) : 'Kayıt yok' ?></dd></div>
    <div><dt>Etkin manuel düzeltme</dt><dd><?= dokuSayi((int) $durum['duzeltilen']) ?></dd></div>
  </dl>
</section>

<section class="form-panel section-block" aria-labelledby="egitim-aktarim">
  <h2 id="egitim-aktarim">Düzeltilen yorumları dışa aktar</h2>
  <p>Dosya, görünür yorumlardaki etkin düzeltmeleri içerir. Yorum metninde kişisel bilgi bulunabilir. Dosyayı paylaşmadan veya eğitimde kullanmadan önce metinleri inceleyin.</p>
  <form method="post" class="admin-analiz-form">
    <input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf']) ?>">
    <label><input type="checkbox" name="onay" value="1" required> Kişisel bilgi uyarısını okudum.</label>
    <button class="button" name="islem" value="analiz_indir">Düzeltilen yorumları JSON olarak indir</button>
  </form>
</section>

<section class="section-block" aria-labelledby="yorum-yonetimi">
  <?php $inceleme = $vm['inceleme']; ?>
  <h2 id="yorum-yonetimi"><?= $inceleme ? 'İncelenecek analizler' : 'Yorumlar' ?></h2>
  <nav class="report-actions" aria-label="Yorum yönetimi görünümü">
    <a class="button<?= $inceleme ? ' button-secondary' : '' ?>" href="yonetim.php#yorum-yonetimi"<?= $inceleme ? '' : ' aria-current="page"' ?>>Tüm yorumlar</a>
    <a class="button<?= $inceleme ? '' : ' button-secondary' ?>" href="yonetim.php?inceleme=1#yorum-yonetimi"<?= $inceleme ? ' aria-current="page"' : '' ?>>İncelenecek analizler</a>
  </nav>
  <?php if ($inceleme): ?>
  <p class="muted">Yıldız puanı, duygu ve şikâyetler arasındaki olası tutarsızlıklar gösteriliyor. Kararı yorum metnini okuyarak verin.</p>
  <?php else: ?>
  <p>İlk 3.000 yorum silmeye karşı korunur. Gizlenen yorumlar görünür listelerden ve analiz panelinden çıkar.</p>
  <form method="get" class="admin-analiz-form">
    <label for="yorum-id">Yorum numarası</label>
    <input type="number" id="yorum-id" name="yorum_id" min="1" value="<?= dokuTasarimH($vm['yorum_id']) ?>" required>
    <button class="button" type="submit">Yorumu bul</button>
    <?php if ($vm['yorum_id'] !== null): ?><a href="yonetim.php#yorum-yonetimi">Tüm yorumlar</a><?php endif; ?>
  </form>
  <?php endif; ?>
  <?php if (!$vm['liste']): ?><p class="empty-state"><?= $inceleme ? 'İnceleme ölçütlerine uyan yorum bulunamadı.' : 'Yorum bulunamadı.' ?></p><?php endif; ?>
  <?php foreach ($vm['liste'] as $r): ?>
  <?php
  $yorumId = (int) $r['id'];
  $analiz = yorumAnalizAlanlariniCoz($r);
  $imza = yorumAnalizImzasi($analiz, (int) ($r['revizyon'] ?? 0));
  ?>
  <article class="form-panel section-block" id="yorum-<?= $yorumId ?>">
    <strong>#<?= $yorumId ?> · <?= dokuTasarimH($r['ad'] . ' · ' . $r['isim'] . ' · ' . $r['tarih']) ?></strong>
    <?php if ($inceleme): ?>
    <p class="admin-review-reason"><strong><?= (int) $r['puan'] ?> / 5 · <?= dokuTasarimH($duygular[$r['duygu']]) ?></strong><br>
      <?= dokuTasarimH(implode(' · ', $r['inceleme_nedenleri'])) ?></p>
    <?php endif; ?>
    <p class="admin-yorum-metni"><?= dokuTasarimH($r['yorum']) ?></p>
    <?php if ($r['manuel']): ?>
    <p><strong>Manuel düzeltildi</strong> · <?= dokuTasarimH(substr($r['duzeltme_tarihi'], 0, 19)) ?> UTC</p>
    <?php endif; ?>
    <details>
      <summary>Analizi düzenle</summary>
      <form method="post" class="admin-analiz-form" data-analysis-edit>
        <input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf']) ?>">
        <input type="hidden" name="id" value="<?= $yorumId ?>">
        <?php if ($inceleme): ?><input type="hidden" name="inceleme_sayfa" value="<?= $vm['sayfa'] ?>"><?php endif; ?>
        <input type="hidden" name="analiz_imza" value="<?= $imza ?>">
        <label>Duygu
          <select name="duygu" required>
          <?php foreach ($duygular as $kod => $ad): ?>
            <option value="<?= dokuTasarimH($kod) ?>"<?= $analiz['duygu'] === $kod ? ' selected' : '' ?>><?= dokuTasarimH($ad) ?></option>
          <?php endforeach; ?>
          </select>
        </label>
        <div class="admin-analiz-grid">
          <?php foreach (['kategoriler' => 'Konular', 'sikayetler' => 'Şikâyetler'] as $alan => $baslik): ?>
          <fieldset><legend><?= dokuTasarimH($baslik) ?></legend>
            <?php foreach ($konular as $kod => $ad): ?>
            <label><input type="checkbox" name="<?= $alan ?>[]" value="<?= dokuTasarimH($kod) ?>"<?= in_array($kod, $analiz[$alan], true) ? ' checked' : '' ?>> <?= dokuTasarimH($ad) ?></label>
            <?php endforeach; ?>
          </fieldset>
          <?php endforeach; ?>
        </div>
        <small>Şikâyetler, seçilen konular içinde yer almalı.</small>
        <label>Düzeltme gerekçesi (isteğe bağlı)
          <input type="text" name="gerekce" maxlength="240" value="<?= dokuTasarimH($r['gerekce']) ?>">
        </label>
        <div class="review-form-actions">
          <button class="button" name="islem" value="analiz_duzelt">Düzeltmeyi kaydet</button>
          <?php if ($r['manuel']): ?>
          <button class="button button-secondary" name="islem" value="analiz_geri" formnovalidate>Orijinal analize geri dön</button>
          <?php endif; ?>
        </div>
      </form>
    </details>
    <?php if ($yorumId > 3000): ?>
    <form method="post" class="admin-analiz-form">
      <input type="hidden" name="csrf" value="<?= dokuTasarimH($vm['csrf']) ?>">
      <input type="hidden" name="id" value="<?= $yorumId ?>">
      <?php if ($inceleme): ?><input type="hidden" name="inceleme_sayfa" value="<?= $vm['sayfa'] ?>"><?php endif; ?>
      <?php if ($r['aktif']): ?>
      <label><input type="checkbox" name="onay" value="1" required> Bu yorumu kaldırmayı onaylıyorum</label>
      <button class="button button-secondary" name="islem" value="sil">Sil</button>
      <?php else: ?>
      <span>Gizli</span><button class="button button-secondary" name="islem" value="geri">Geri al</button>
      <?php endif; ?>
    </form>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php if ($vm['sayfalar'] > 1): ?>
  <nav class="pager-detail" aria-label="Yorum yönetimi sayfaları">
    <?php if ($vm['sayfa'] > 1): ?><a href="?<?= $inceleme ? 'inceleme=1&amp;' : '' ?>sayfa=<?= $vm['sayfa'] - 1 ?>#yorum-yonetimi">Önceki</a><?php endif; ?>
    <span><?= $vm['sayfa'] ?> / <?= $vm['sayfalar'] ?></span>
    <?php if ($vm['sayfa'] < $vm['sayfalar']): ?><a href="?<?= $inceleme ? 'inceleme=1&amp;' : '' ?>sayfa=<?= $vm['sayfa'] + 1 ?>#yorum-yonetimi">Sonraki</a><?php endif; ?>
  </nav>
  <?php endif; ?>
</section>
<?php endif; ?>
</main>
<?php require __DIR__ . '/parcalar/alt.php'; ?>

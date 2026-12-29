<?php if ($yazdirma): ?>
<section class="chart-panel section-block panel-karsilastirma" id="karsilastirma">
  <h2>Ürün karşılaştırması</h2>
<?php else: ?>
<details class="chart-panel section-block panel-karsilastirma" id="karsilastirma"<?= $secimler !== [] ? ' open' : '' ?>>
  <summary>Ürün karşılaştır</summary>
<?php endif; ?>
  <p class="chart-note comparison-note">Yıldız, duygu, ürün kategorisi ve şikâyet filtreleri karşılaştırmada da geçerli. Tekil ürün filtresinin yerine burada seçtiğiniz ürünler kullanılır. Yüzdeler her ürünün kendi görünür yorumlarına göre hesaplanır.</p>
  <?php if (!$yazdirma): ?>
  <form class="comparison-filters filter-panel" method="get" action="analiz.php#karsilastirma" aria-label="Karşılaştırılacak ürünler">
    <?php dokuGizliGetAlanlari($filtreler); ?>
    <?php for ($i = 0; $i < 3; $i++): ?>
    <div class="field">
      <label for="karsilastir-<?= $i ?>"><?= $i + 1 ?>. ürün<?= $i === 2 ? ' (isteğe bağlı)' : '' ?></label>
      <select id="karsilastir-<?= $i ?>" name="karsilastir[]"<?= $i < 2 ? ' required' : '' ?>>
        <option value="">Ürün seçin</option>
        <?php foreach ($vm['urunler'] as $urun): ?>
        <option value="<?= $urun['id'] ?>"<?= ($secimler[$i] ?? null) === $urun['id'] ? ' selected' : '' ?>><?= dokuTasarimH($urun['ad']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endfor; ?>
    <div class="filter-actions">
      <button class="button" type="submit">Karşılaştır</button>
      <?php if ($secimler !== []): ?><a class="text-link" href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', $filtreler)) ?>#karsilastirma">Seçimi kaldır</a><?php endif; ?>
    </div>
  </form>
  <?php endif; ?>
  <?php if ($vm['karsilastirma'] !== []): ?>
  <?php $karsilastirma = $vm['karsilastirma']; ?>
  <p class="muted"><?php if (min(array_column($karsilastirma, 'adet')) < DOKU_PANEL_MIN_ORNEKLEM): ?>
    En az bir ürünün bu kapsamdaki yorum sayısı <?= DOKU_PANEL_MIN_ORNEKLEM ?>’un altında. Değerler gösteriliyor ve üstünlük vurgusu yapılmıyor.
    <?php else: ?>
    Vurgular, olumlu oran ve puanda yüksek, olumsuz oran ve şikâyetlerde düşük değerleri gösterir.
    <?php endif; ?></p>
  <div class="comparison-scroll" role="region" tabindex="0" aria-label="Ürün karşılaştırma tablosu">
    <table class="comparison-table">
      <caption class="comparison-caption">Seçilen ürünlerin görünür yorumları</caption>
      <thead><tr><th scope="col">Ölçüm</th>
        <?php foreach ($karsilastirma as $u): $gorsel = urunGorselBilgisi($u, true); ?>
        <th scope="col"><img src="<?= dokuTasarimH($gorsel['src']) ?>" width="<?= (int) $gorsel['width'] ?>" height="<?= (int) $gorsel['height'] ?>" alt="">
          <?= dokuTasarimH($u['ad']) ?>
          <?php if ($u['adet'] === 0): ?><small>Filtreye uygun yorum yok</small><?php endif; ?>
        </th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
      <?php foreach (dokuKarsilastirmaSatirlari($karsilastirma) as $satir): ?>
      <tr>
        <th scope="row"><?= dokuTasarimH($satir['baslik']) ?><?php if ($satir['esit']): ?><small>Eşit</small><?php endif; ?></th>
        <?php foreach ($satir['hucreler'] as $hucre): ?>
        <td<?= $hucre['vurgu'] ? ' class="comparison-highlight"' : '' ?>><?= dokuTasarimH($hucre['deger']) ?>
          <?php if ($hucre['etiket'] !== null): ?><small><?= dokuTasarimH($hucre['etiket']) ?></small><?php endif; ?>
        </td>
        <?php endforeach; ?>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?><p class="empty-state">Karşılaştırmak için iki veya üç farklı ürün seçin.</p><?php endif; ?>
<?php if ($yazdirma): ?></section><?php else: ?></details><?php endif; ?>

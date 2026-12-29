<?php
declare(strict_types=1);
require_once __DIR__ . '/parcalar/yardimci.php';
require_once __DIR__ . '/parcalar/analiz_yardimci.php';

$aktifSayfa = 'analiz.php';
$yazdirma = $vm['yazdirma'] ?? false;
$toplam = $vm['toplam'];
$duygular = $vm['duygular'];
$sikayetler = $vm['sikayetler'];
$secili = $vm['secili_urun'];
$konular = dokuTasarimKonular();
$duyguAdlari = dokuTasarimDuygular();
$ilk = dokuPanelIlkSikayetler($sikayetler);
$ilkAdlar = array_map(static fn(string $kod): string => $konular[$kod], $ilk);
$filtreler = array_filter($vm['filtre'], static fn(string $v): bool => $v !== '');
$secimler = $vm['karsilastirma_secimi'];
$karsilastirmaGet = $secimler === [] ? [] : ['karsilastir' => $secimler];
$panelGet = $filtreler + $karsilastirmaGet;
$donus = ['analiz' => ['donus' => '1'] + $panelGet];
$yorumaGit = static fn(string $alan, string $kod): string =>
    dokuFiltreUrl('yorumlar.php', array_replace($filtreler, [$alan => $kod]) + $donus);

$urunAdlari = array_column($vm['urunler'], 'ad', 'id');
$kategoriler = array_values(array_unique(DOKU_URUN_KATEGORI_GRUPLARI));
$filtreAlanlari = [
    'urun' => ['Ürün', $urunAdlari],
    'urun_kategori' => ['Ürün kategorisi', array_combine($kategoriler, $kategoriler)],
    'duygu' => ['Duygu', $duyguAdlari],
    'puan' => ['Yıldız puanı', [1 => '1 yıldız', 2 => '2 yıldız', 3 => '3 yıldız', 4 => '4 yıldız', 5 => '5 yıldız']],
    'sikayet' => ['Şikâyet konusu', $konular],
];
$urunKategorileri = array_column($vm['urunler'], 'kategori', 'id');
$cakisma = $secili !== null && isset($filtreler['urun_kategori'], $urunKategorileri[$secili])
    && $urunKategorileri[$secili] !== $filtreler['urun_kategori'];
$renkler = ['olumlu' => '#2e8b57', 'olumsuz' => '#b53a48', 'notr' => '#858b91', 'karisik' => '#e47716'];
$oran = static fn(int $adet): string => $toplam > 0 ? '%' . dokuOran($adet, $toplam) : '—';
require __DIR__ . '/parcalar/baslik.php';
?>
<main class="wrap page-main<?= $yazdirma ? ' print-report' : '' ?>" id="icerik">
  <?php if ($yazdirma): ?>
  <div class="report-actions print-report-toolbar">
    <a class="button button-secondary" href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', $panelGet)) ?>">Analize dön</a>
    <button class="button" type="button" data-print-report>Yazdır veya PDF olarak kaydet</button>
  </div>
  <header class="page-heading report-heading">
    <p class="eyebrow">İnegöl Mobilya</p>
    <h1>Müşteri Yorumları Analiz Raporu</h1>
    <p class="muted">Oluşturulma tarihi · <?= dokuTasarimH($vm['rapor_tarihi']) ?> (Türkiye saati)</p>
    <p class="report-selected"><?= $filtreler ? 'Seçilen filtreler' : 'Tüm görünür yorumlar' ?></p>
    <?php if ($filtreler): ?>
    <ul class="report-filter-list">
      <?php foreach ($filtreler as $alan => $kod): [$etiket, $secenekler] = $filtreAlanlari[$alan]; ?>
      <li><?= dokuTasarimH($etiket . ' · ' . ($secenekler[$kod] ?? $kod)) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </header>
  <?php else: ?>
  <div class="report-header">
    <div class="page-heading"><h1>Yorum analizi</h1><p class="muted">Görünür müşteri yorumlarından güncel değerlendirmeler.</p></div>
    <div class="report-actions">
      <a class="button button-secondary" href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', ['rapor' => 'csv'] + $filtreler)) ?>">Excel için indir</a>
      <a class="button button-secondary" href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', ['rapor' => 'yazdir'] + $panelGet)) ?>">PDF raporu</a>
    </div>
  </div>
  <form class="filter-panel panel-filtreler" method="get" action="analiz.php" aria-label="Analiz filtreleri">
    <?php dokuGizliGetAlanlari($karsilastirmaGet); ?>
    <?php foreach ($filtreAlanlari as $alan => [$etiket, $secenekler]): ?>
    <div class="field">
      <label for="panel-<?= $alan ?>"><?= $etiket ?></label>
      <select id="panel-<?= $alan ?>" name="<?= $alan ?>">
        <option value="">Tümü</option>
        <?php foreach ($secenekler as $kod => $ad): ?>
        <option value="<?= dokuTasarimH($kod) ?>"<?= ($filtreler[$alan] ?? '') === (string) $kod ? ' selected' : '' ?>><?= dokuTasarimH($ad) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <?php endforeach; ?>
    <div class="filter-actions">
      <button class="button" type="submit">Filtrele</button>
      <?php if ($filtreler !== []): ?><a class="text-link" href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', $karsilastirmaGet)) ?>">Tüm filtreleri temizle</a><?php endif; ?>
    </div>
  </form>
  <?php if ($filtreler !== []): ?>
  <ul class="panel-filtre-etiketleri" aria-label="Aktif filtreler">
    <?php foreach ($filtreler as $alan => $kod):
        [$etiket, $secenekler] = $filtreAlanlari[$alan];
        $ad = $secenekler[$kod] ?? $kod;
    ?>
    <li><a href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', array_diff_key($panelGet, [$alan => true]))) ?>"
        aria-label="<?= dokuTasarimH($etiket . ' filtresini kaldır, ' . $ad) ?>">
      <?= dokuTasarimH($etiket . ' · ' . $ad) ?> <span aria-hidden="true">×</span></a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
  <?php endif; ?>
  <?php if ($toplam === 0): ?>
  <p class="empty-state"><?= $cakisma ? 'Seçilen ürün bu kategoriye ait değil. Ürün veya kategori filtresini kaldırarak devam edin.' : 'Bu filtrelere uygun görünür yorum bulunamadı.' ?></p>
  <?php endif; ?>

  <section class="stat-grid panel-istatistikler" aria-label="Özet istatistikler">
    <?php foreach ([
      ['yorum', 'Toplam görünür yorum', dokuSayi($toplam), 'Geçerli kapsam'],
      ['yildiz', 'Ortalama puan', $toplam ? number_format($vm['ortalama'], 2, ',', '.') . ' / 5' : '—', 'Yıldız ortalaması'],
      ['arti', 'Olumlu oranı', $oran($duygular['olumlu']), 'Görünür yorumlar içinde'],
      ['eksi', 'Olumsuz oranı', $oran($duygular['olumsuz']), 'Görünür yorumlar içinde'],
      ['konu', 'En sık şikâyet', $ilkAdlar ? implode(', ', $ilkAdlar) : '—',
          $ilk ? (dokuSayi($sikayetler[$ilk[0]]) . (count($ilk) > 1 ? ' yorum / konu' : ' yorum')) : 'Şikâyet yok'],
      ['konu', 'Şikâyet içeren yorum oranı', $oran($vm['sikayetli']), dokuSayi($vm['sikayetli']) . ' benzersiz yorum'],
    ] as [$ikon, $baslik, $deger, $aciklama]): ?>
    <div class="stat-card"><span class="stat-icon"><?= dokuPanelIkonu($ikon) ?></span><span><?= dokuTasarimH($baslik) ?></span>
      <strong><?= dokuTasarimH($deger) ?></strong><small><?= dokuTasarimH($aciklama) ?></small></div>
    <?php endforeach; ?>
  </section>

  <div class="analysis-grid">
    <section class="chart-panel"><h2>Duygu dağılımı</h2>
      <div class="donut-layout">
        <div class="donut">
          <svg viewBox="0 0 100 100" role="group" aria-label="Duygu grafiği">
            <circle cx="50" cy="50" r="42.5" fill="none" stroke="#e5dfd4" stroke-width="15" aria-hidden="true"/>
            <?php $basi = 0; foreach ($duyguAdlari as $kod => $etiket):
                if ($duygular[$kod] === 0) continue;
                $sonu = $basi + $duygular[$kod];
                $bilgi = $etiket . ' · ' . dokuSayi($duygular[$kod]) . ' yorum · ' . $oran($duygular[$kod]); ?>
              <a class="donut-dilim" href="<?= dokuTasarimH($yorumaGit('duygu', $kod)) ?>" aria-label="<?= dokuTasarimH($bilgi) ?>">
                <title><?= dokuTasarimH($bilgi) ?></title>
                <path d="<?= dokuPanelDilimYolu($basi / $toplam, $sonu / $toplam) ?>" fill="<?= $renkler[$kod] ?>"/>
              </a>
              <?php $basi = $sonu; endforeach; ?>
          </svg>
          <div aria-hidden="true"><strong><?= dokuSayi($toplam) ?></strong><small>yorum</small></div>
        </div>
        <ul class="chart-legend">
          <?php foreach ($duyguAdlari as $kod => $etiket): ?>
          <li><a href="<?= dokuTasarimH($yorumaGit('duygu', $kod)) ?>">
            <span class="legend-dot" style="background:<?= $renkler[$kod] ?>" aria-hidden="true"></span>
            <span><?= $etiket ?></span><strong><?= dokuSayi($duygular[$kod]) ?></strong><span><?= $oran($duygular[$kod]) ?></span>
          </a></li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>
    <section class="chart-panel"><h2>Şikâyet konuları</h2>
      <p class="chart-note">Oranlar, bu kapsamdaki görünür yorumlar üzerinden hesaplanır. Bir yorum birden fazla şikâyet konusu içerebilir.</p>
      <?php if ($ilk === []): ?><p class="empty-state">Bu kapsamda kayıtlı şikâyet yok.</p><?php endif; ?>
      <?php foreach ($sikayetler as $kod => $adet): $enCok = in_array($kod, $ilk, true); ?>
      <div class="chart-row<?= $enCok ? ' top-complaint' : '' ?>">
        <a class="complaint-link" href="<?= dokuTasarimH($yorumaGit('sikayet', $kod)) ?>">
          <div class="chart-label"><span><?= dokuTasarimH($konular[$kod]) ?><?= $enCok ? ' · En sık' : '' ?></span>
            <strong><?= dokuSayi($adet) ?> · <?= $oran($adet) ?></strong></div>
          <div class="bar-track" aria-hidden="true"><div class="bar-fill complaint-fill" style="width:<?= sprintf('%.4F', $toplam ? 100 * $adet / $toplam : 0) ?>%"></div></div>
        </a>
      </div>
      <?php endforeach; ?>
    </section>
  </div>

  <?php if ($secili === null || $yazdirma): ?>
  <div class="analysis-grid">
    <?php foreach (['sikayet_sirasi' => 'En çok şikâyet alan ürünler', 'puan_sirasi' => 'En yüksek ortalama puan'] as $alan => $baslik): ?>
    <section class="chart-panel"><h2><?= $baslik ?></h2>
      <?php if (!$vm[$alan]): ?><p class="empty-state">Gösterilecek ürün yok.</p><?php endif; ?>
      <ol class="ranking-list">
      <?php foreach ($vm[$alan] as $u): $gorsel = urunGorselBilgisi($u, true); ?>
        <li><a href="<?= dokuTasarimH(dokuFiltreUrl('analiz.php', array_replace($panelGet, ['urun' => $u['id']]))) ?>">
          <img src="<?= dokuTasarimH($gorsel['src']) ?>" width="<?= (int) $gorsel['width'] ?>" height="<?= (int) $gorsel['height'] ?>" alt=""<?= $yazdirma ? '' : ' loading="lazy"' ?>>
          <span><?= dokuTasarimH($u['ad']) ?></span>
          <strong><?= $alan === 'sikayet_sirasi' ? dokuSayi($u['sikayetli']) . ' şikâyetli yorum' : number_format($u['ortalama'], 2, ',', '.') . ' / 5' ?></strong>
        </a></li>
      <?php endforeach; ?></ol>
    </section>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!$yazdirma) require __DIR__ . '/parcalar/analiz_karsilastirma.php'; ?>

  <section class="insight-panel"><h2>Analiz Özeti</h2>
    <?php foreach (dokuPazarlamaOzeti($vm) as $baslik => $icerik): ?>
    <section class="panel-ozet-bolumu">
      <h3><?= dokuTasarimH($baslik) ?></h3>
      <?php if (is_array($icerik)): ?>
      <ul><?php foreach ($icerik as $madde): ?><li><?= dokuTasarimH($madde) ?></li><?php endforeach; ?></ul>
      <?php else: ?><p><?= dokuTasarimH($icerik) ?></p><?php endif; ?>
    </section>
    <?php endforeach; ?>
  </section>
  <?php if ($yazdirma && $vm['karsilastirma'] !== []) require __DIR__ . '/parcalar/analiz_karsilastirma.php'; ?>
</main>
<?php require __DIR__ . '/parcalar/alt.php'; ?>

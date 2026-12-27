<?php
declare(strict_types=1);
require_once __DIR__ . '/parcalar/yardimci.php';
$aktifSayfa = 'analiz.php';
$toplam = (int)($vm['toplam'] ?? 0);
$duygular = $vm['duygular'];
$sikayetler = $vm['sikayetler'];
$secili = $vm['secili_urun'];
$konular = dokuTasarimKonular();
$ilk = $toplam && max($sikayetler) > 0 ? array_key_first($sikayetler) : null;
$renkler = ['olumlu'=>'#2e8b57','olumsuz'=>'#b53a48','notr'=>'#858b91','karisik'=>'#e47716'];
$dilimler = []; $baslangic = 0;
foreach ($renkler as $kod => $renk) {
    $bitis = $baslangic + ($toplam ? 100 * $duygular[$kod] / $toplam : 0);
    $dilimler[] = "$renk $baslangic% $bitis%";
    $baslangic = $bitis;
}
require __DIR__ . '/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
  <div class="page-heading"><p class="eyebrow">Genel görünüm</p><h1>Yorum analizi</h1><p class="muted">Görünür müşteri yorumlarından güncel değerlendirmeler.</p></div>
  <form class="panel-filter" method="get" action="analiz.php">
    <label for="panel-urun">Ürün kapsamı</label>
    <select id="panel-urun" name="urun"><option value="">Tüm ürünler</option>
      <?php foreach ($vm['urunler'] as $u): ?><option value="<?= (int)$u['id'] ?>"<?= $secili === (int)$u['id'] ? ' selected' : '' ?>><?= dokuTasarimH($u['ad']) ?></option><?php endforeach; ?>
    </select>
    <button class="button" type="submit">Güncelle</button>
    <?php if ($secili !== null): ?><a href="analiz.php">Tümünü göster</a><?php endif; ?>
  </form>
  <section class="stat-grid" aria-label="Özet istatistikler">
    <?php foreach ([
      ['yorum','Toplam yorum',dokuSayi($toplam),'Görünür yorumlar'],
      ['yildiz','Ortalama puan',$toplam ? number_format($vm['ortalama'],1,',','.') . ' / 5' : '—','Yıldız ortalaması'],
      ['arti','Olumlu oranı','%' . dokuOran($duygular['olumlu'],$toplam),'Tüm yorumlar içinde'],
      ['eksi','Olumsuz oranı','%' . dokuOran($duygular['olumsuz'],$toplam),'Tüm yorumlar içinde'],
      ['konu','En çok şikâyet',$ilk !== null ? $konular[$ilk] : '—',$ilk !== null ? dokuSayi($sikayetler[$ilk]) . ' yorum' : 'Şikâyet yok'],
    ] as [$ikon,$baslik,$deger,$aciklama]): ?>
    <div class="stat-card"><span class="stat-icon"><?= dokuPanelIkonu($ikon) ?></span><span><?= dokuTasarimH($baslik) ?></span><strong><?= dokuTasarimH($deger) ?></strong><small><?= dokuTasarimH($aciklama) ?></small></div>
    <?php endforeach; ?>
  </section>
  <div class="analysis-grid">
    <section class="chart-panel"><h2>Duygu dağılımı</h2>
      <div class="donut-layout">
        <div class="donut" aria-hidden="true" style="background:<?= $toplam ? 'conic-gradient(' . implode(',', $dilimler) . ')' : '#e5dfd4' ?>">
          <div><strong><?= dokuSayi($toplam) ?></strong><small>yorum</small></div>
        </div>
        <ul class="chart-legend">
          <?php foreach (dokuTasarimDuygular() as $kod=>$etiket): ?><li><span class="legend-dot" style="background:<?= $renkler[$kod] ?>"></span><span><?= $etiket ?></span><strong><?= dokuSayi($duygular[$kod]) ?></strong><span>%<?= dokuOran($duygular[$kod],$toplam) ?></span></li><?php endforeach; ?>
        </ul>
      </div>
    </section>
    <section class="chart-panel"><h2>Şikâyet konuları</h2>
      <p class="chart-note">Oran, ilgili konudan şikâyet eden benzersiz yorumların tüm görünür yorumlara oranıdır. Bir yorum birden fazla konu içerebilir.</p>
      <?php if ($ilk === null): ?><p class="empty-state">Henüz şikâyet yok.</p><?php endif; ?>
      <?php foreach ($sikayetler as $kod=>$adet): $oran = $toplam ? 100*$adet/$toplam : 0; ?>
      <div class="chart-row<?= $kod === $ilk ? ' top-complaint' : '' ?>">
        <div class="chart-label"><span><?= dokuTasarimH($konular[$kod]) ?><?= $kod === $ilk ? ' · En yüksek' : '' ?></span><strong><?= dokuSayi($adet) ?> · %<?= dokuOran($adet,$toplam) ?></strong></div>
        <div class="bar-track" aria-hidden="true"><div class="bar-fill complaint-fill" style="width:<?= number_format($oran, 2, '.', '') ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </section>
  </div>
  <?php if ($secili === null): ?>
  <div class="analysis-grid">
    <?php foreach (['sikayet_sirasi'=>'En çok şikâyet alan ürünler','puan_sirasi'=>'En yüksek ortalama puan'] as $alan=>$baslik): ?>
    <section class="chart-panel"><h2><?= $baslik ?></h2>
      <?php if (!$vm[$alan]): ?><p class="empty-state">Gösterilecek ürün yok.</p><?php endif; ?>
      <ol class="ranking-list">
      <?php foreach ($vm[$alan] as $u): $g = urunGorselBilgisi($u,true); ?>
        <li><a href="urun.php?id=<?= (int)$u['id'] ?>"><img src="<?= dokuTasarimH($g['src']) ?>" width="<?= (int)$g['width'] ?>" height="<?= (int)$g['height'] ?>" alt="" loading="lazy"><span><?= dokuTasarimH($u['ad']) ?></span>
        <strong><?= $alan === 'sikayet_sirasi' ? dokuSayi($u['sikayetli']) . ' şikâyetli yorum' : number_format($u['ortalama'],2,',','.') . ' / 5' ?></strong></a></li>
      <?php endforeach; ?></ol>
    </section>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
  <section class="insight-panel"><p class="eyebrow">Değerlendirme</p><h2>Analiz Özeti</h2><p><?= dokuTasarimH(dokuPanelOzetiMetni($vm)) ?></p></section>
</main>
<?php require __DIR__ . '/parcalar/alt.php'; ?>

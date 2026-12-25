<?php
declare(strict_types=1);
require_once __DIR__ . '/parcalar/yardimci.php';
$sayfaBasligi = 'Analiz · Mobilya yorumları';
$aktifSayfa = 'analiz.php';
$toplam = (int) ($vm['toplam'] ?? 0);
$duyguAdetleri = $vm['duygular'] ?? [];
$sikayetAdetleri = $vm['sikayetler'] ?? [];
$konular = dokuTasarimKonular();
$siraliSikayetler = [];
foreach ($konular as $kod => $etiket) {
    $siraliSikayetler[$kod] = (int) ($sikayetAdetleri[$kod] ?? 0);
}
arsort($siraliSikayetler, SORT_NUMERIC);
$enYuksek = $siraliSikayetler ? max($siraliSikayetler) : 0;
require __DIR__ . '/parcalar/baslik.php';
?>
<main class="wrap page-main" id="icerik">
  <div class="page-heading"><p class="eyebrow">Genel görünüm</p><h1>Yorum analizi</h1><p class="muted">Duygu dağılımı ve şikâyet konularının özeti.</p></div>
  <section class="total-panel" aria-label="Toplam yorum"><span>Toplam yorum</span><strong><?= number_format($toplam, 0, ',', '.') ?></strong></section>
  <div class="analysis-grid">
    <section class="chart-panel" aria-labelledby="duygu-baslik">
      <h2 id="duygu-baslik">Duygu dağılımı</h2>
      <?php foreach (dokuTasarimDuygular() as $kod => $etiket): $adet = (int) ($duyguAdetleri[$kod] ?? 0); $oran = $toplam > 0 ? min(100, max(0, 100 * $adet / $toplam)) : 0; ?>
        <div class="chart-row"><div class="chart-label"><span><?= dokuTasarimH($etiket) ?></span><strong><?= number_format($adet, 0, ',', '.') ?></strong></div>
          <div class="bar-track" aria-hidden="true"><div class="bar-fill mood-<?= dokuTasarimH($kod) ?>" style="width:<?= number_format($oran, 2, '.', '') ?>%"></div></div>
        </div>
      <?php endforeach; ?>
    </section>
    <section class="chart-panel" aria-labelledby="sikayet-baslik">
      <h2 id="sikayet-baslik">Şikâyet konuları</h2>
      <?php if ($enYuksek === 0): ?><p class="empty-state">Henüz şikâyet yok.</p><?php endif; ?>
      <?php foreach ($siraliSikayetler as $kod => $adet): $oran = $enYuksek > 0 ? 100 * $adet / $enYuksek : 0; ?>
        <div class="chart-row"><div class="chart-label"><span><?= dokuTasarimH($konular[$kod]) ?><?= $enYuksek > 0 && $adet === $enYuksek ? ' · En yüksek' : '' ?></span><strong><?= number_format($adet, 0, ',', '.') ?></strong></div>
          <div class="bar-track" aria-hidden="true"><div class="bar-fill complaint-fill" style="width:<?= number_format($oran, 2, '.', '') ?>%"></div></div>
        </div>
      <?php endforeach; ?>
    </section>
  </div>
</main>
<?php require __DIR__ . '/parcalar/alt.php'; ?>

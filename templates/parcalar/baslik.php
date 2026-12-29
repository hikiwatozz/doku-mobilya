<?php
$markaAdi = $vm['firma']['ad'] ?? '';
$sayfaBasligi = match ($aktifSayfa) {
    'yorumlar.php' => 'Yorumlar | ' . $markaAdi,
    'analiz.php' => (!empty($vm['yazdirma']) ? 'Müşteri Yorumları Analiz Raporu | ' : 'Analiz | ') . $markaAdi,
    'urun.php' => $vm['urun']['ad'].' | '.$markaAdi,
    'yonetim.php' => 'Test yorumları | '.$markaAdi,
    default => $markaAdi,
};
?>
<!doctype html>
<html lang="tr"<?= !empty($vm['yazdirma']) ? ' class="report-view"' : '' ?>>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= dokuTasarimH($sayfaBasligi) ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="assets/js/arayuz.js" defer></script>
</head>
<body>
  <a class="skip-link" href="#icerik">İçeriğe geç</a>
  <header class="site-header"><div class="wrap header-inner">
    <a class="brand" href="index.php" aria-label="<?= dokuTasarimH(($markaAdi ?? 'Mobilya yorumları') . ' · Ana sayfa') ?>">
      <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 8h22M3 14h22M3 20h22M8 3v22M14 3v22M20 3v22"/></svg></span>
      <span><?= dokuTasarimH($markaAdi ?? 'Mobilya yorumları') ?></span>
    </a>
    <nav class="site-nav" aria-label="Ana menü">
      <?php foreach (['index.php' => 'Ana sayfa', 'yorumlar.php' => 'Yorumlar', 'analiz.php' => 'Analiz'] as $yol => $etiket): ?>
        <a href="<?= dokuTasarimH($yol) ?>"<?= $aktifSayfa === $yol ? ' aria-current="page"' : '' ?>><?= dokuTasarimH($etiket) ?></a>
      <?php endforeach; ?>
    </nav>
  </div></header>

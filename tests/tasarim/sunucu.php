<?php
declare(strict_types=1);

// php -S 127.0.0.1:8088 -t . tests/tasarim/sunucu.php
require_once __DIR__ . '/ornek.php';
require_once dirname(__DIR__, 2) . '/lib/yorum_depo.php';
$kok = dirname(__DIR__, 2);
$firma = json_decode(file_get_contents($kok . '/data/firma.json'), true, 512, JSON_THROW_ON_ERROR);
$yol = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($yol === '/assets/js/arayuz.js' && is_file($kok . $yol)) return false;
if (preg_match('~^/assets/(css/style\.css|js/urun-fotograf\.js|images/urunler/[1-9][0-9]*(?:-card)?\.webp|images/(koltuk|yatak|yemek-masasi|calisma-masasi)\.svg)$~D', $yol) && is_file($kok . $yol)) {
    return false;
}
if (!in_array($yol, ['/', '/index.php', '/yorumlar.php', '/analiz.php', '/yorum_ekle.php'], true)) {
    http_response_code(404);
    exit('Sayfa bulunamadı.');
}
$yorumlar = dokuOrnekYorumlar(($_GET['ornek'] ?? '') === 'bos');
if (($_GET['ornek'] ?? '') === 'uc') {
    $yorumlar[0]['yorum'] = '<b> & ' . str_repeat('ÇokUzunYorum ', 35);
    $yorumlar[0]['duygu'] = 'karisik';
    $yorumlar[0]['kategoriler'] = ['kalite', 'kargo', 'montaj', 'fiyat', 'musteri_hizmetleri', 'konfor'];
    $yorumlar[0]['sikayetler'] = ['kargo', 'montaj'];
}
if ($yol === '/yorum_ekle.php') {
    // Önizleme veri kaydetmez. Formun hedefini ve alanlarını gösterir.
    http_response_code(303);
    header('Location: index.php?gonderim=ornek');
    exit;
}
if ($yol === '/' || $yol === '/index.php') {
    $urunler = dokuOrnekUrunler();
    foreach ($urunler as &$u) {
        $satirlar = array_filter($yorumlar, static fn($y) => $y['urun_id'] === $u['id']);
        $u['puan_ozeti'] = ['adet'=>count($satirlar), 'ortalama'=>$satirlar ? array_sum(array_column($satirlar,'puan'))/count($satirlar) : 0];
    }
    unset($u);
    $vm = ['firma' => $firma,
        'urunler' => $urunler, 'yorumlar' => array_slice($yorumlar, 0, 5), 'csrf' => 'yalniz-onizleme',
        'mesaj' => isset($_GET['gonderim']) ? 'Önizlemede yorum kaydedilmez.' : ''];
    require $kok . '/templates/anasayfa.php';
} elseif ($yol === '/yorumlar.php') {
    $filtre = [];
    foreach (['q', 'duygu', 'konu', 'urun', 'puan'] as $anahtar) { $filtre[$anahtar] = is_string($_GET[$anahtar] ?? null) ? $_GET[$anahtar] : ''; }
    $sonuc = array_values(array_filter($yorumlar, static function (array $satir) use ($filtre): bool {
        return ($filtre['q'] === '' || mb_stripos($satir['yorum'], $filtre['q'], 0, 'UTF-8') !== false)
            && ($filtre['duygu'] === '' || $satir['duygu'] === $filtre['duygu'])
            && ($filtre['konu'] === '' || in_array($filtre['konu'], $satir['kategoriler'], true))
            && ($filtre['urun'] === '' || (int)$filtre['urun'] === $satir['urun_id'])
            && ($filtre['puan'] === '' || (int)$filtre['puan'] === $satir['puan']);
    }));
    $toplam = count($sonuc);
    $toplamSayfa = max(1, (int) ceil($toplam / 20));
    $sayfa = max(1, min($toplamSayfa, (int) ($_GET['sayfa'] ?? 1)));
    $vm = ['yorumlar' => array_slice($sonuc, ($sayfa - 1) * 20, 20), 'filtre' => $filtre, 'sayfa' => $sayfa, 'toplam_sayfa' => $toplamSayfa, 'toplam' => $toplam, 'urunler'=>dokuOrnekUrunler()];
    $vm['firma'] = $firma;
    require $kok . '/templates/yorumlar.php';
} else {
    $duygular = array_fill_keys(['olumlu', 'olumsuz', 'notr', 'karisik'], 0);
    $sikayetler = array_fill_keys(['kargo', 'kalite', 'montaj', 'fiyat', 'musteri_hizmetleri', 'konfor'], 0);
    foreach ($yorumlar as $satir) {
        $duygular[$satir['duygu']]++;
        foreach ($satir['sikayetler'] as $konu) { $sikayetler[$konu]++; }
    }
    $id = urunPuanFiltresiNormalizeEt($_GET)['urun'];
    $vm = panelOzetiniHesapla($yorumlar, dokuOrnekUrunler(), $id === '' ? null : (int)$id);
    $vm['firma'] = $firma;
    require $kok . '/templates/analiz.php';
}

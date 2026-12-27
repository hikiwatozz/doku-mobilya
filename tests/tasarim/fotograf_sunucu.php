<?php
declare(strict_types=1);
// Veritabanına bağlanmadan gerçek şablonları alt dizinde önizler.
$kok = dirname(__DIR__, 2);
$yol = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if ($yol === '/favicon.ico') { http_response_code(204); exit; }
$onEk = '/projeler/inegol-mobilya/';
if (!str_starts_with($yol, $onEk)) { http_response_code(404); exit; }
$yol = substr($yol, strlen($onEk));
if ($yol === 'favicon.ico') { http_response_code(204); exit; }
if ($yol === 'assets/js/arayuz.js') {
    header('Content-Type: text/javascript; charset=utf-8');
    readfile($kok . '/' . $yol); exit;
}
if (preg_match('~^assets/(css/style\\.css|js/urun-fotograf\\.js|images/urunler/[1-9][0-9]*(?:-card)?\\.webp|images/(?:koltuk|yatak|yemek-masasi|calisma-masasi)\\.svg)$~D', $yol)) {
    $dosya = $kok . '/' . $yol;
    if (!is_file($dosya)) { http_response_code(404); exit; }
    $tip = match (pathinfo($dosya, PATHINFO_EXTENSION)) {
        'css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8',
        'webp' => 'image/webp', 'svg' => 'image/svg+xml', default => 'application/octet-stream'
    };
    header('Content-Type: ' . $tip);
    readfile($dosya);
    exit;
}
if (!in_array($yol, ['', 'index.php', 'urun.php'], true)) { http_response_code(404); exit; }
$oku = static fn(string $dosya): array => json_decode(file_get_contents($kok . '/data/' . $dosya), true, 512, JSON_THROW_ON_ERROR);
$urunler = $oku('urunler.json');
$urunAdlari = array_column($urunler, 'ad', 'id');
$yorumlar = array_reverse($oku('yorumlar.json'));
foreach ($yorumlar as &$yorum) $yorum['urun_adi'] = $urunAdlari[$yorum['urun_id']] ?? '';
unset($yorum);
foreach ($urunler as &$u) {
    $satirlar = array_filter($yorumlar, static fn($y) => $y['urun_id'] === $u['id']);
    $u['puan_ozeti'] = ['adet'=>count($satirlar), 'ortalama'=>$satirlar ? array_sum(array_column($satirlar,'puan'))/count($satirlar) : 0];
}
unset($u);
$vm = ['firma' => $oku('firma.json'), 'urunler' => $urunler, 'csrf' => 'yerel-onizleme',
    'mesaj' => '', 'yorumlar' => array_slice($yorumlar, 0, 5)];
if ($yol === 'urun.php') {
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
    $urun = array_column($urunler, null, 'id')[$id ?: 0] ?? null;
    if (!$urun) { http_response_code(404); exit; }
    if (isset($_GET['eksik'])) $urun['id'] = 999;
    $vm['urun'] = $urun;
    $urunYorumlari = array_values(array_filter($yorumlar, static fn(array $y): bool => $y['urun_id'] === $id));
    $vm['yorumlar'] = array_slice($urunYorumlari, 0, 12);
    $vm['toplam'] = count($urunYorumlari);
    $vm['ortalama'] = $urunYorumlari ? array_sum(array_column($urunYorumlari, 'puan')) / count($urunYorumlari) : 0;
    $vm['sayfa'] = 1; $vm['toplam_sayfa'] = max(1, (int)ceil(count($urunYorumlari) / 12));
    require $kok . '/templates/urun.php';
} else {
    require $kok . '/templates/anasayfa.php';
}

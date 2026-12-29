<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
$motor = $argv[1] ?? (__DIR__.'/../../motor');
require_once $motor.'/duygu_analizi.php';
$metinler = json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR);
$sonuclar = [];
$baslangic = hrtime(true);
foreach ($metinler as $metin) $sonuclar[] = yorumAnalizEt((string)$metin);
$sure = (hrtime(true)-$baslangic)/1e9;
$tek = hrtime(true);
for ($i=0; $i<100; $i++) yorumAnalizEt((string)($metinler[$i % max(1,count($metinler))] ?? ''));
echo json_encode(['sonuclar'=>$sonuclar,'sure'=>$sure,'tek_ortalama'=>(hrtime(true)-$tek)/1e11,
    'bellek_tepe_bayt'=>memory_get_peak_usage(true),'php'=>PHP_VERSION],JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);

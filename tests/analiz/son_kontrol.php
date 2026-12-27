<?php
declare(strict_types=1);
require_once __DIR__ . '/../../motor/duygu_analizi.php';
$vakalar = [
    ['Dikiş açıldı', 'olumsuz', 'kalite', 'kalite'],
    ['Raflar yeterli', 'olumlu', null, null],
    ["Bilgisayar masama yaklaştırınca oturuşum düzeldi.\nSırt desteği de tam belime geliyor.", 'olumlu', 'konfor', null],
    ["Koltuk mağazadakinden daha tok geldi bana.\nKısa oturuşta sorun yok, uzanınca sertliğini hissediyorum.\nBelki zamanla biraz yumuşar.", 'karisik', 'konfor', 'konfor'],
    ['Raflar yeterli değil', 'olumsuz', null, null],
    ['Minderin dikişleri açıldı', 'olumsuz', 'kalite', 'kalite'],
    ['Kapağı açtım', 'notr', null, null],
    ['Dikiş açılmadı', null, null, null],
    ['Oturumu çok sert değil', null, null, null],
    ['Sırt desteği belime gelmiyor', 'olumsuz', 'konfor', 'konfor'],
];
$hata = 0;
foreach ($vakalar as [$s,$duygu,$konu,$sikayet]) {
    $a = yorumAnalizEt($s);
    $ok = ($duygu === null || $a['duygu'] === $duygu)
        && ($konu === null || in_array($konu,$a['kategoriler'],true))
        && ($sikayet === null || in_array($sikayet,$a['sikayetler'],true));
    if ($duygu === null) $ok = $ok && $a['duygu'] !== 'olumsuz' && $a['sikayetler'] === [];
    if (!$ok) { $hata++; echo "HATA $s " . json_encode($a,JSON_UNESCAPED_UNICODE) . "\n"; }
}
echo (count($vakalar)-$hata) . '/' . count($vakalar) . " son kontrol geçti.\n";
exit($hata ? 1 : 0);

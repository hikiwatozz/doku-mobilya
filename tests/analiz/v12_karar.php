<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../../motor/duygu_analizi.php';
$metin = implode(' ', array_slice($argv, 1));
if ($metin === '') $metin = trim(stream_get_contents(STDIN));
$hazir = dokuYargiMetniHazirla($metin);
$parcalar = [];
$onceki = '';
foreach (dokuYargiParcala($hazir) as $p) {
    $p = trim($p);
    if ($p === '') continue;
    $kanit = dokuAnlamKaniti($p, $onceki);
    $parcalar[] = ['yargi'=>$p, 'yol'=>$kanit ? 'baglamsal_kural' : 'onceki_cozumleyici',
        'kanit'=>$kanit, 'onceki_cozumleyici'=>$kanit ? null : dokuOncekiYorumAnalizEt($p)];
    $onceki = $p;
}
echo json_encode(['metin'=>$metin,'hazir'=>$hazir,'yargilar'=>$parcalar,'sonuc'=>yorumAnalizEt($metin)],
    JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR).PHP_EOL;

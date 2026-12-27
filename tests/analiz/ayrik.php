<?php
require dirname(__DIR__,2).'/motor/duygu_analizi.php';
$k=0;$d=0;
foreach(json_decode(file_get_contents(dirname(__DIR__,2).'/data/test_yorumlari.json'),true) as $t){
    $a=yorumAnalizEt($t['yorum']); $b=$t['beklenen'];
    foreach(['sikayetler','kategoriler'] as $i){sort($a[$i]);sort($b[$i]);}
    if ($a['duygu']===$b['duygu']) $d++;
    if ($a==$b) $k++;
    else echo $t['yorum']." ".json_encode([$a,$b],256)."\n";
}
echo "Duygu $d/24, tüm alanlar $k/24\n";

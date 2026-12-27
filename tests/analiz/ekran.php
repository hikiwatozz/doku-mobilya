<?php
require dirname(__DIR__,2).'/motor/duygu_analizi.php';
$metinler=['book gibiydi!','boooo000k gibiydi!','Fiyat iyi ama oturması KAZIK GİBİ!!!!!','Sandalye oturdukça aşağı iniyo ya, sürekli yükseltiyorum. Sandalyenin yüksekliği masama uydu.','sandalye aşağı doğru inip duruyor. Kolçaklar masaya denk geldi.','Kolçaklar masaya denk geldi. Tekerleklerden biri dönmekte zorlanıyo.','Sandalye aşağı doğru inip duruyor. Bel desteği bana biraz yukarıda kaldı.','Kolçaklar masaya çarptı, ölçüyü iyi düşünmemişim. Tekerlekler rahat dönüyor.','Müşteri hizmetlerinden ses çıkmadı.','Eksik parça çıkmadı, sevindim.','Ölçüleri uymadı, kargo hızlıydı, fiyat iyiydi.','Eksik parçayı istedim ama hâlâ gelmedi.', 'Kargo hızlı ama montaj kötü','Fiyat kazık','book club için aldım'];
$beklenen=[
'olumsuz','olumsuz','karisik:konfor','olumsuz:kalite','olumsuz:kalite','olumsuz:kalite',
'olumsuz:kalite:konfor','karisik:konfor','olumsuz:musteri_hizmetleri','olumlu','karisik:kalite',
'olumsuz:montaj','karisik:montaj','olumsuz:fiyat','notr'];
foreach ($metinler as $i=>$q) {
    $a=yorumAnalizEt($q);
    sort($a['sikayetler']);
    if (implode(':',[$a['duygu'],...$a['sikayetler']]) !== $beklenen[$i]) {
        echo "Hata $q ".json_encode($a,256);
        exit(1);
    }
}
echo "15/15 ekran ve karşı örnek kontrolü geçti.\n";

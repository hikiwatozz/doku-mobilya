<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__.'/../../motor/duygu_analizi.php';

// [metin, duygu, gereken konular, gereken şikâyetler, yasak şikâyetler]
// Her çift, aynı sözcüğün farklı bağlamını ya da olumsuzlamasını sınar.
$vakalar = [
 ['Sıcaktan bayıldım.', 'notr', [], [], []],
 ['Koltuklara bayıldık.', 'olumlu', [], [], []],
 ['Salon dar olduğu için buraya koydum.', 'notr', [], [], []],
 ['Köşe kısmı dar.', 'olumsuz', ['konfor'], ['konfor'], []],
 ['Koltuk biraz sert, tam sevdiğim gibi.', 'olumlu', ['konfor'], [], ['konfor']],
 ['Koltuk çok sert, oturamıyorum.', 'olumsuz', ['konfor'], ['konfor'], []],
 ['Koltuk sert değil.', 'olumlu', [], [], ['konfor']],
 ['Kötü değil.', 'olumlu', [], [], []],
 ['Hiç rahat değil.', 'olumsuz', ['konfor'], ['konfor'], []],
 ['Sorunsuz diyemem.', 'olumsuz', [], [], []],
 ['Hasar yoktu.', 'olumlu', [], [], ['kalite']],
 ['Eksik parça çıkmadı.', 'olumlu', [], [], ['montaj']],
 ['Dün teslim aldım.', 'notr', ['kargo'], [], ['kargo']],
 ['Kurulum cumartesi günü yapıldı.', 'notr', ['montaj'], [], ['montaj']],
 ['İki adet sipariş verdim.', 'notr', [], [], []],
 ['Masa dört ayaklı.', 'notr', [], [], []],
 ['Kargo hızlıydı ama koltuk kırık geldi.', 'karisik', ['kargo','kalite'], ['kalite'], ['kargo']],
 ['Fiyatı uygun ama montaj gecikti.', 'karisik', ['fiyat','montaj'], ['montaj'], ['fiyat']],
 ['Koltuk rahat ama kargo berbattı.', 'karisik', ['konfor','kargo'], ['kargo'], ['konfor']],
 ['Eski sandalye belimi ağrıtıyordu, bu modelde rahatım.', 'olumlu', [], [], ['konfor']],
 ['Harika gerçekten, ikinci gün kırıldı.', 'olumsuz', ['kalite'], ['kalite'], []],
 ['Harika gerçekten, ikinci günde bile sağlam.', 'olumlu', [], [], ['kalite']],
 ['Koltuk salona sığmadı.', 'olumsuz', [], [], []],
 ['Koltuk salona sığdı.', 'olumlu', [], [], []],
 ['Dar salon için ideal.', 'olumlu', [], [], []],
 ['Dikiş açıldı.', 'olumsuz', ['kalite'], ['kalite'], []],
 ['Raflar yeterli.', 'olumlu', [], [], []],
 ['Vida paketi yok.', 'olumsuz', ['montaj'], ['montaj'], []],
 ['Kenar kaplamasi kalkmis.', 'olumsuz', ['kalite'], ['kalite'], []],
 ['Kapak ustten surtuyor.', 'olumsuz', ['kalite'], ['kalite'], []],
 ['Minder dikişi söküldü.', 'olumsuz', ['kalite'], ['kalite'], []],
 ['Fiyatı iyiymiş.', 'olumlu', ['fiyat'], [], ['fiyat']],
 ['Çekmeceyi açarken tutamaç çıktı.', 'olumsuz', ['kalite'], ['kalite'], []],
 ['Sırtı kayıyor.', 'olumsuz', [], [], []],
 ['Koltuk salona tam oturdu.', 'olumlu', [], [], []],
 ['Koltuğa bayıldık.', 'olumlu', [], [], []],
 ['Salona uydu.', 'olumlu', [], [], []],
 ['Tam bize göre.', 'olumlu', [], [], []],
 ['Tam köşeye sığdı.', 'olumlu', [], [], []],
 ['Yastıklar sürekli öne kayıyor.', 'olumsuz', [], [], []],
 ['Kargoda bir hafta bekledi.', 'olumsuz', ['kargo'], ['kargo'], []],
];
$hata = 0;
foreach ($vakalar as [$metin,$duygu,$konular,$sikayetler,$yasak]) {
    $r = yorumAnalizEt($metin);
    if ($r['duygu'] !== $duygu || array_diff($konular,$r['kategoriler'])
        || array_diff($sikayetler,$r['sikayetler']) || array_intersect($yasak,$r['sikayetler'])) {
        $hata++;
        echo "HATA: $metin ".json_encode($r, JSON_UNESCAPED_UNICODE).PHP_EOL;
    }
}
echo (count($vakalar)-$hata).'/'.count($vakalar)." 6B karşıt kontrolü geçti.".PHP_EOL;
exit($hata ? 1 : 0);

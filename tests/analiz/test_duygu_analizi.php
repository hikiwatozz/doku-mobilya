<?php
declare(strict_types=1);

/**
 * İnegöl Mobilya - Duygu analizi otomatik test paketi (A5).
 * Çalıştırma: php tests/analiz/test_duygu_analizi.php
 */

$izinliDuygular = ['olumlu', 'olumsuz', 'notr', 'karisik'];
$izinliKategoriler = ['kargo', 'kalite', 'montaj', 'fiyat', 'musteri_hizmetleri', 'konfor'];

// 1) Yükleme sırasında çıktı üretmediğini doğrula.
ob_start();
require __DIR__ . '/../../motor/duygu_analizi.php';
$yuklemeCiktisi = ob_get_clean();

$gecen = 0;
$kalan = 0;
$hatalar = [];

$kontrolEt = static function (string $ad, bool $kosul, string $detay = '') use (&$gecen, &$kalan, &$hatalar): void {
    if ($kosul) {
        $gecen++;
        return;
    }
    $kalan++;
    $hatalar[] = $ad . ($detay !== '' ? ' -> ' . $detay : '');
};

$kontrolEt('yukleme_cikti_vermez', $yuklemeCiktisi === '', 'Beklenen boş çıktı, alınan: ' . json_encode($yuklemeCiktisi, JSON_UNESCAPED_UNICODE));

// 2) Zorunlu test vakaları (docs/analiz.md - 12 vaka) + ortak sözleşme örneği.
$zorunluVakalar = [
    ['Koltuk süper ama kargo 3 hafta sürdü', 'karisik', ['kargo'], ['kargo']],
    ['Montajcı gelmedi rezalet', 'olumsuz', ['montaj'], ['montaj']],
    ['Fiyatına göre çok kaliteli', 'olumlu', ['fiyat', 'kalite'], []],
    ['Kargo ve montaj berbattı', 'olumsuz', ['kargo', 'montaj'], ['kargo', 'montaj']],
    ['Kargo hızlı ama montaj kötü', 'karisik', ['kargo', 'montaj'], ['montaj']],
    ['Urun cok guzel ama montaj rezlt', 'karisik', ['montaj'], ['montaj']],
    ['Kargo bugün teslim edildi', 'notr', ['kargo'], []],
    ['Hiç kötü değil', 'olumlu', [], []],
    ['Koltuk rahat ama pahalı', 'karisik', ['konfor', 'fiyat'], ['fiyat']],
    ['Kargo geç geldi, kargo berbat', 'olumsuz', ['kargo'], ['kargo']],
    ['Montajcı gelmio', 'olumsuz', ['montaj'], ['montaj']],
    ['Müşteri hizmetleri ilgisiz', 'olumsuz', ['musteri_hizmetleri'], ['musteri_hizmetleri']],
    ['Koltuk kaliteli ama kargo geç geldi', 'karisik', ['kalite', 'kargo'], ['kargo']],
];

// 3) Özgün vakalar (en az 8; burada 14 vaka).
$ozgunVakalar = [
    // Ekip üyesi 2. karar durağı onaylı belirsiz yorumlar
    ['Kargo efsane, sadece bir ay bekledik', 'karisik', ['kargo'], ['kargo']],
    ['Montaj fena değil ama fiyat tuzlu', 'karisik', ['montaj', 'fiyat'], ['fiyat']],
    // Pekiştireç + argo + kısaltma + uzatılmış harf
    ['Aşırı iyi', 'olumlu', [], []],
    ['Kalitesiz', 'olumsuz', ['kalite'], ['kalite']],
    ['F/P ürünü, cillop gibi', 'olumlu', ['fiyat', 'kalite'], []],
    ['Koltuk müqq ama kargo berbaaat', 'karisik', ['kargo'], ['kargo']],
    ['Koltuk taş gibi ama satıcı sallapati', 'karisik', ['kalite', 'musteri_hizmetleri'], ['musteri_hizmetleri']],
    ['F/P ürünü ama müşteri hizmetlerine ulaşamıyorum', 'karisik', ['fiyat', 'kalite', 'musteri_hizmetleri'], ['musteri_hizmetleri']],
    // Yöresel / internet argosu
    ['Kurulumu tıkır tıkır bitti, 10/10', 'olumlu', ['montaj'], []],
    ['Koltuk cortladı, param çöp oldu', 'olumsuz', ['fiyat'], ['fiyat']],
    // Türkçe İ/I büyük-küçük harf dönüşümü
    ['MÜŞTERİ HİZMETLERİ İLGİSİZ', 'olumsuz', ['musteri_hizmetleri'], ['musteri_hizmetleri']],
    // Konu uydurmama / boş / olumsuz belirsiz konu
    ['Hiç beğenmedim, gerçekten berbat', 'olumsuz', [], []],
    ['   ', 'notr', [], []],
    ['Yemek masası dün geldi', 'notr', [], []],
    // İnceleme ve stres testi sonrası eklenen kalıcı regresyon vakaları
    ['Ne kırık ne çizik vardı, tertemiz ulaştı', 'olumlu', [], []],
    ['Ne kargo hızlı ne montaj kaliteli', 'olumsuz', ['kargo', 'montaj'], ['kargo', 'montaj']],
    ['Koltuk güzel ama pek rahat sayılmaz', 'karisik', ['konfor'], ['konfor']],
    ['Koltuk süper, teslimat da sorunsuzdu sadece biraz pahalı', 'karisik', ['kargo', 'fiyat'], ['fiyat']],
    ['Fiyatı uçmuş, kesinlikle değmez', 'olumsuz', ['fiyat'], ['fiyat']],
    ['Tasarımı şık ama oturumu kazık gibi sert', 'olumsuz', ['konfor'], ['konfor']],
    ['Hiçbir sorun yaşamadım, kargo jet gibi geldi', 'olumlu', ['kargo'], []],
    ['Beklentimin çok altında kaldı', 'olumsuz', ['kalite'], ['kalite']],
    ['Söylendiği gibi çıkmadı, param boşa gitti', 'olumsuz', ['fiyat'], ['fiyat']],
    ['Kargocu kapıya kadar çıkarmadı, aşağıda bıraktı', 'olumsuz', ['kargo'], ['kargo']],
    ['Müşteri temsilcisi telefonda tersledi, çözüm yok', 'olumsuz', ['musteri_hizmetleri'], ['musteri_hizmetleri']],
    ['Ürün fena değil ama daha iyi olabilirdi', 'karisik', [], []],
    ['Taksitle aldık, henüz elimize ulaşmadı', 'olumsuz', ['kargo'], ['kargo']],
    ['Kargo hızlı geldi ama kutu parçalanmış, içi hasarlı', 'karisik', ['kargo'], ['kargo']],
    ['Renk güzel, kargolama hızlıydı fakat ayaklar yamuk geldi', 'karisik', ['kargo', 'kalite'], ['kalite']],
    ['Montaj ücretsiz diye aldık, ekstra ücret istediler', 'olumsuz', ['montaj', 'fiyat'], ['fiyat']],
    // 2. stres testi ve dar şiddetli olumsuzluk istisnası regresyon vakaları
    ['Montaj kalitesizdi', 'olumsuz', ['montaj'], ['montaj']],
    ['Kargo beklentimin altında kaldı', 'olumsuz', ['kargo'], ['kargo']],
    ['Renk güzel ama iskeleti tamamen kırık', 'olumsuz', ['kalite'], ['kalite']],
    ['Dolap kapakları tam kapanmıyor, menteşeler yamuk', 'olumsuz', ['kalite', 'montaj'], ['kalite', 'montaj']],
    ['Yatağın yayları batıyor, hiç uyuyamadım', 'olumsuz', ['konfor'], ['konfor']],
    ['Sandalye sallanıyor ve gıcırdıyor', 'olumsuz', ['kalite', 'konfor'], ['kalite', 'konfor']],
    ['Müşteri hizmetleri hemen dönüş yaptı, sorun çözüldü', 'olumlu', ['musteri_hizmetleri'], []],
    ['Koltuk rengi fotoğraftaki gibi değil', 'olumsuz', ['kalite'], ['kalite']],
    // 3. derin QA turu regresyon vakaları
    ['Kumaşı kötü değil ama rengi soluk', 'karisik', ['kalite'], ['kalite']],
    ['Çizik yok, kırık yok, kusur yok', 'olumlu', [], []],
    ['Montaj şeması anlaşılır, hiç eksik vida yok', 'olumlu', ['montaj'], []],
    ['Sandalye hiç gıcırdamıyor', 'olumlu', [], []],
    ['Yorumları okuyup aldım, pişman değilim', 'olumlu', [], []],
    ['Ucuz duruyor ama fiyatı pahalı', 'olumsuz', ['kalite', 'fiyat'], ['kalite', 'fiyat']],
    ['Fiyat performans ürünü değil', 'olumsuz', ['fiyat', 'kalite'], ['fiyat', 'kalite']],
    ['Koltuk rahat ama kumaşı terletiyor', 'karisik', ['konfor', 'kalite'], ['kalite']],
    ['Masa ayağı kırık çıktı, iade ettim, müşteri hizmetleri hemen yardımcı oldu', 'karisik', ['kalite', 'musteri_hizmetleri'], ['kalite']],
    ['Geçen hafta sipariş verdim, bugün teslim edildi', 'notr', ['kargo'], []],
    ['Kargocu çok ilgili ve kibar', 'olumlu', ['kargo'], []],
    // 4. fuzz QA turu (sistemik morfoloji, aldatıcı olumlu, zaman ve mobilya alan kuralları)
    ['Hiç kalite yok', 'olumsuz', ['kalite'], ['kalite']],
    ['Konfor yok, ilgi yok', 'olumsuz', ['konfor', 'musteri_hizmetleri'], ['konfor', 'musteri_hizmetleri']],
    ['Hiç rahat etmedim', 'olumsuz', ['konfor'], ['konfor']],
    ['Memnun kaldım diyemem', 'olumsuz', [], []],
    ['Beğendim dersem yalan olur', 'olumsuz', [], []],
    ['Kargoya bile verilmedi', 'olumsuz', ['kargo'], ['kargo']],
    ['Kumaşı kaliteliymiş ama dikişi kötüymüş', 'karisik', ['kalite'], ['kalite']],
    ['İki aydır bekliyorum', 'olumsuz', [], []],
    ['Koltuk süper, 2 hafta oldu hala kargoda', 'karisik', ['kargo'], ['kargo']],
    ['10 günde ancak geldi', 'olumsuz', [], []],
    ['Kargocu kaba değil ama çok geç geldi', 'karisik', ['kargo'], ['kargo']],
    ['Dikişleri atmış, kumaşı tüyleniyor', 'olumsuz', ['kalite'], ['kalite']],
    ['Koltuk kokuyor, ağır kimyasal kokusu var', 'olumsuz', ['kalite'], ['kalite']],
    ['Ürün iade edildi, param hala yatmadı', 'olumsuz', ['musteri_hizmetleri', 'fiyat'], ['fiyat']],
    ['Müşteri hizmetlerine ulaşmak imkansız', 'olumsuz', ['musteri_hizmetleri'], ['musteri_hizmetleri']],
    // 5. yanlış pozitif, biçim ve uzun yorum regresyon vakaları
    ['Sıfır sorun, kargo süper', 'olumlu', ['kargo'], []],
    ['Bu fiyata yüksek kalite', 'olumlu', ['fiyat', 'kalite'], []],
    ['İnce düşünceli montaj ekibi, teşekkürler', 'olumlu', ['montaj'], []],
    ['Paket 3 günde elime ulaştı', 'notr', ['kargo'], []],
    ['Güzel', 'olumlu', [], []],
    ['!!! ??? ...', 'notr', [], []],
    ["Koltuk\nkaliteli\tama  kargo\r\ngeç geldi", 'karisik', ['kalite', 'kargo'], ['kargo']],
    ['kargo ucretsizdi ama cok yavasti', 'karisik', ['kargo'], ['kargo']],
    ['fiyat yuksek ama urun kaliteli', 'karisik', ['fiyat', 'kalite'], ['fiyat']],
    ['pisman degilim, cok begendim', 'olumlu', [], []],
    [
        'Ada Koltuk siparişim 2 günde elime ulaştı, kargo ekibi çok kibardı. Paketleme özenliydi ve hiçbir çizik yoktu. Montaj ekibi tam zamanında geldi, kurulumu tıkır tıkır tamamladılar. Kumaşı kaliteli ve oturumu oldukça rahat. Fiyatı biraz tuzlu olsa da fiyatına göre başarılı buldum. Tek sorun müşteri hizmetlerine ilk gün ulaşamamak oldu ama sonrasında hemen dönüş yaptılar.',
        'karisik',
        ['kargo', 'montaj', 'kalite', 'konfor', 'fiyat', 'musteri_hizmetleri'],
        ['fiyat', 'musteri_hizmetleri'],
    ],
];

$vakaCalistir = static function (string $grup, array $vakalar) use (
    $izinliDuygular,
    $izinliKategoriler,
    $kontrolEt
): void {
    foreach ($vakalar as $idx => [$yorum, $beklenenDuygu, $beklenenKat, $beklenenSik]) {
        $sonuc = yorumAnalizEt($yorum);
        $etiket = sprintf('%s[%d] "%s"', $grup, $idx + 1, $yorum);

        $anahtarlar = array_keys($sonuc);
        sort($anahtarlar);
        $beklenenAnahtarlar = ['duygu', 'kategoriler', 'sikayetler'];

        $katGecerli = is_array($sonuc['kategoriler'] ?? null)
            && array_values($sonuc['kategoriler']) === $sonuc['kategoriler']
            && count($sonuc['kategoriler']) === count(array_unique($sonuc['kategoriler']))
            && array_diff($sonuc['kategoriler'], $izinliKategoriler) === [];

        $sikGecerli = is_array($sonuc['sikayetler'] ?? null)
            && array_values($sonuc['sikayetler']) === $sonuc['sikayetler']
            && count($sonuc['sikayetler']) === count(array_unique($sonuc['sikayetler']))
            && array_diff($sonuc['sikayetler'], $sonuc['kategoriler'] ?? []) === [];

        $alKat = $sonuc['kategoriler'] ?? [];
        $alSik = $sonuc['sikayetler'] ?? [];
        $bkKat = $beklenenKat;
        $bkSik = $beklenenSik;
        sort($alKat);
        sort($alSik);
        sort($bkKat);
        sort($bkSik);

        $tamEslesme = $anahtarlar === $beklenenAnahtarlar
            && in_array($sonuc['duygu'] ?? '', $izinliDuygular, true)
            && $katGecerli
            && $sikGecerli
            && ($sonuc['duygu'] ?? '') === $beklenenDuygu
            && $alKat === $bkKat
            && $alSik === $bkSik;

        $kontrolEt(
            $etiket,
            $tamEslesme,
            sprintf(
                'beklenen=%s, alinan=%s',
                json_encode(['duygu' => $beklenenDuygu, 'kategoriler' => $beklenenKat, 'sikayetler' => $beklenenSik], JSON_UNESCAPED_UNICODE),
                json_encode($sonuc, JSON_UNESCAPED_UNICODE)
            )
        );
    }
};

$vakaCalistir('zorunlu', $zorunluVakalar);
$vakaCalistir('ozgun', $ozgunVakalar);

// 4) Bozuk sözlük durumunun gizlenmediğini doğrula (geçici dosya, repo dışına yazılır).
$geciciDosya = tempnam(sys_get_temp_dir(), 'doku_bozuk_');
if ($geciciDosya !== false) {
    file_put_contents($geciciDosya, '{bozuk json');
    $hataFirlatildi = false;
    try {
        dokuAnalizJsonOku($geciciDosya);
    } catch (Throwable $e) {
        $hataFirlatildi = true;
    } finally {
        @unlink($geciciDosya);
    }
    $kontrolEt('bozuk_sozluk_hata_firlatir', $hataFirlatildi, 'Bozuk JSON okunurken istisna fırlatılmadı.');
} else {
    $kontrolEt('bozuk_sozluk_hata_firlatir', false, 'Geçici test dosyası oluşturulamadı.');
}

// 5) 3.000 fonksiyon çağrılık süre ölçümü.
$ornekYorumlar = [
    'Koltuk süper ama kargo 3 hafta sürdü',
    'Fiyatına göre çok kaliteli, aşırı iyi',
    'Montajcı gelmio, müşteri hizmetleri ilgisiz',
    'Koltuk rahat ama pahalı',
    'Kargo bugün teslim edildi',
    'Kargo efsane, sadece bir ay bekledik',
];
$toplamCagri = 3000;
$baslangic = microtime(true);
for ($i = 0; $i < $toplamCagri; $i++) {
    yorumAnalizEt($ornekYorumlar[$i % count($ornekYorumlar)]);
}
$sureMs = (microtime(true) - $baslangic) * 1000;

echo sprintf("Toplam kontrol: %d | Geçen: %d | Kalan: %d\n", $gecen + $kalan, $gecen, $kalan);
echo sprintf("3.000 çağrı süresi: %.2f ms (çağrı başı %.4f ms)\n", $sureMs, $sureMs / $toplamCagri);
echo "Örnek çıktı (Koltuk kaliteli ama kargo geç geldi): "
    . json_encode(yorumAnalizEt('Koltuk kaliteli ama kargo geç geldi'), JSON_UNESCAPED_UNICODE) . "\n";

if ($hatalar !== []) {
    echo "HATALAR:\n";
    foreach ($hatalar as $hata) {
        echo " - $hata\n";
    }
    exit(1);
}

echo "SONUÇ: GEÇTİ\n";
exit(0);

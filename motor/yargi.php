<?php
declare(strict_types=1);
require_once __DIR__ . '/anlam.php';

/**
 * Yargı içindeki örtük değerlendirmeleri açık dil işaretlerine dönüştürür.
 * Dönüşümler yalnız analiz kopyasına uygulanır. Kategori bağlamı olmayan
 * sözcükler için konu üretilmez.
 */
function dokuYargiDuzenle(string $yorum): string
{
    $s = dokuAnalizTrKucukHarf($yorum);
    // Yargı kuralları da ASCII yazımları görmeli. Noktalama ve satır sınırları korunur.
    $s = dokuAnalizKelimeEsle($s, dokuAnalizSozlukleriYukle()['ascii_eslemeler']);
    // Kapasitenin yeterli olması değerlendirmedir. Olumsuz ve koşullu biçimleri ayır.
    if (preg_match('~(*UCP)\b(?:raf|çekmece|dolap|kapasite|alan|oturma|yükseklik)\p{L}*\b~u', $s)) {
        $s = preg_replace('~(*UCP)\byeterli\s+değil(?:di|miş|dir)?\b~u', 'yetersiz', $s) ?? $s;
        $s = preg_replace('~(*UCP)\byeterli(?:ydi|ymiş)?(?=\s*(?:[.!?,;]|$))~u', 'iyi', $s) ?? $s;
    }
    // Oturuşun düzelmesi ve desteğin bele denk gelmesi konfor göstergesidir.
    $s = preg_replace('~(*UCP)\b(oturuş|oturum|duruş)\p{L}*\s+düzeldi\b~u', '$1um rahat', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(sırt|bel)\s+desteği\s+(?:de\s+)?(?:tam\s+)?belime\s+(?:geliyor|denk\s+geliyor|oturuyor)\b~u', '$1 desteği rahat', $s) ?? $s;
    // Uzun kullanımda hissedilen sertlik, yumuşama beklentisiyle birlikte kusur bildirir.
    if (preg_match('~(*UCP)\byumuşa\p{L}*\b~u', $s) &&
        preg_match('~(*UCP)\b(?:otur|uzan|yat)\p{L}*\b~u', $s)) {
        $s = preg_replace('~(*UCP)\b(?:sertliğini|sertliğini\s+fazla)\s+hissediyorum\b~u', 'oturumu çok sert', $s) ?? $s;
    }
    // İstek bildiren koşul biçimini gerçekleşmiş bir övgü olarak sayma.
    $s = preg_replace('~(*UCP)\bolsa\s+(?:iyi|güzel)(?:ymiş|ydi)?\b~u', 'olsa', $s) ?? $s;
    // Yaygın ek-fiil biçimleri kısa sıfatlarda da değerlendirilir.
    $s = preg_replace('~(*UCP)\b(iyi|güzel|rahat|sağlam|uygun|kaliteli|pahalı)(?:ymiş|ydi|ymış|miş|dı|di)\b~u', '$1', $s) ?? $s;
    $s = preg_replace('~(*UCP)\bkalkasım\s+gel(?:miyor|medi)\b~u', 'çok rahat', $s) ?? $s;
    $kurallar = [
        // Yaygın konuşma biçimleri ve kısaltmalar.
        '~(*UCP)(?<![\p{L}\p{N}])b[o0]{2,}k(?=\s+gibi)~u' => 'bok',
        '~(*UCP)(?<![\p{L}\p{N}])(?:gelmio|gelmiyo|gelmiyorr+)(?![\p{L}\p{N}])~u' => 'gelmedi',
        '~(*UCP)(?<![\p{L}\p{N}])(?:krgo|kgr)(?=[\p{L}]*\b)~u' => 'kargo',
        '~(*UCP)(?<![\p{L}\p{N}])(?:fyt)(?=[\p{L}]*\b)~u' => 'fiyat',
        '~(*UCP)(?<![\p{L}\p{N}])(?:msuteri\s+hizm|müşteri\s+hiz|musteri\s+hiz)(?![\p{L}\p{N}])~u' => 'müşteri hizmetleri',
        '~(*UCP)(?<![\p{L}\p{N}])(?:dnmuyo|donmuyo|dönmüyo)(?![\p{L}\p{N}])~u' => 'dönmüyor',
        '~(*UCP)(?<![\p{L}\p{N}])(?:acilmyo|açılmıyo|acilmiyo)(?![\p{L}\p{N}])~u' => 'açılmıyor',
        '~(*UCP)(?<![\p{L}\p{N}])(?:takilyo|takılıyo)(?![\p{L}\p{N}])~u' => 'takılıyor',
        '~(*UCP)(?<![\p{L}\p{N}])(?:sallnmiyo|sallanmıyo)(?![\p{L}\p{N}])~u' => 'sallanmıyor',
        '~(*UCP)(?<![\p{L}\p{N}])(?:ayklari)(?![\p{L}\p{N}])~u' => 'ayakları',
        '~(*UCP)(?<![\p{L}\p{N}])(?:saglm)(?![\p{L}\p{N}])~u' => 'sağlam',
        '~(*UCP)(?<![\p{L}\p{N}])(?:kapagnin)(?![\p{L}\p{N}])~u' => 'kapağın',
        '~(*UCP)(?<![\p{L}\p{N}])(?:rahatsz)(?![\p{L}\p{N}])~u' => 'rahatsız',
        '~(*UCP)(?<![\p{L}\p{N}])(?:srt)(?![\p{L}\p{N}])~u' => 'sırt',
        '~(*UCP)(?<![\p{L}\p{N}])(?:olms)(?![\p{L}\p{N}])~u' => 'olmuş',
        '~(*UCP)\b(?:kapagnin|kapagin|kapagi)\b~u' => 'kapağı',
        '~(*UCP)\b(?:oturusu|oturumu)\b~u' => 'oturumu',
        '~(*UCP)\b(?:saglam|saglm)\b~u' => 'sağlam',
        '~(*UCP)\b(?:koptu|kopmuş|çizik\s+çıktı)\b~u' => 'hasarlı',
        '~(*UCP)\b(?:sallanıp\s+dur\w*|oynayıp\s+dur\w*|oynuyor)\b~u' => 'sallanıyor',
        '~(*UCP)\b(?:belim|sırtım|kalçam|boynum)\s+pert\s+oluyor\b~u' => 'belim ağrıdı',
        '~(*UCP)\b(?:ilgisiz|kaba|kötü)\s+değil(?:di|di\w*)?\b~u' => 'iyi',
        '~(*UCP)\b(?:cevap\s+vermedi\w*|telefona\s+çıkmadı\w*|destek\s+de\s+açmadı)\b~u' => 'ilgisiz',
        '~(*UCP)\b(?:işi\s+yarım\s+bıraktı|yarım\s+bıraktılar|eksikti|eksik\s+çıktı)\b~u' => 'eksik parça',
        '~(*UCP)\b(?:beklentimin\s+(?:çok\s+)?altında\s+kaldı|beklentimi\s+karşılamadı)\b~u' => 'kalitesiz',
        '~(*UCP)\b(?:malzeme\w*\s+istenen\s+para|para\w*\s+\w+\s+vermek)\b~u' => 'fiyat',
        // Deyimler ve bağlamlı örtük yargılar.
        '~(*UCP)\bkalkasım\s+gelmedi\b~u' => 'çok rahat',
        '~(*UCP)\b(?:yağ\s+gibi\s+çalış\w*|taş\s+gibi\s+(?:çıktı|duruyor))\b~u' => 'sağlam',
        '~(*UCP)\b(?:hak\s+getire|tık\s+yok)\b~u' => 'cevap yok',
        '~(*UCP)\b(?:saçım\s+ağardı|belim\s+çürüdü)\b~u' => 'çok bekledim',
        '~(*UCP)\b(?:belim|sırtım|kalçam|kalçamı|boynum|sırtımı|belimi)\s+(?:acıtıyor|ağrıyor|ağrıdı|pert\s+oluyor)\b~u' => 'belim ağrıdı',
        '~(*UCP)\b(?:yaslanamıyorum|oturamıyorum|oturamadım|yaslanamadım)\b~u' => 'rahat edemedim',
        '~(*UCP)\b(?:bütçemi\s+(?:epey\s+)?aştı|bütçemi\s+aşıyor)\b~u' => 'pahalı',
        '~(*UCP)\b(?:parasına|fiyatına)\s+değmez\b~u' => 'pahalı',
        '~(*UCP)\b(?:yardımcı\s+olmadı|yardımcı\s+olmadılar|kimse\s+dönmedi|geri\s+dönmediler|tersledi)\b~u' => 'ilgisiz',
        '~(*UCP)\b(?:sorularıma|soruma|yazdıklarıma|mesajıma)\s+cevap\s+vermedi\w*\b~u' => 'ilgisiz',
        '~(*UCP)\b(?:yerinden\s+çıktı|elimde\s+kaldı|kopup\s+çıktı|soyulmuş|soyuldu)\b~u' => 'hasarlı',

        '~(*UCP)\b(?:ters\s+tak\w*|yamuk\s+tak\w*|gevşek\s+bırak\w*|vidaları\s+sıyır\w*|işi\s+yarım\s+bırak\w*)\b~u' => 'hatalı montaj',
        '~(*UCP)\b(?:ertelendi|ertelenmiş|iptal\s+edildi|kayboldu)\b~u' => 'gecikti',
        '~(*UCP)\b(?:geç\s+kalmadı|geç\s+kalınmadı)\b~u' => 'zamanında geldi',
        '~(*UCP)\b(?:söz\s+verdiği\s+saatte|vaktinde|tam\s+gününde)\s+geldi\b~u' => 'zamanında geldi',
        '~(*UCP)\b(?:teslimat|kargo)\s+erkendi\b~u' => 'kargo hızlıydı',
        '~(*UCP)\b(?:hiçbir\s+yeri|hiçbir\s+parçası)\s+kırılmadı\b~u' => 'hiç sorun yaşamadım',
    ];
    foreach ($kurallar as $desen => $karsilik) $s = preg_replace($desen, $karsilik, $s) ?? $s;

    // Aynı sözcük farklı bağlamlarda farklı anlam taşıyabilir.
    foreach (preg_split('~(*UCP)(?<=[.!?;,])|\b(?:ama|fakat|yalnız|ancak|yine\s+de)\b~u', $s, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$s] as $parca) {
        $yeni = $parca;
        if (preg_match('~(*UCP)\b(?:fiyat\w*|para\w*|ücret\w*|bütçe\w*)\b~u', $parca)) {
            $yeni = preg_replace('~(*UCP)\b(?:çok\s+fazla|epey\s+yüksek|çok\s+yüksek|yüksek\s+geldi|uçmuş|çok\s+yüksekti|yuksek)\b~u', 'pahalı', $yeni) ?? $yeni;
            $yeni = preg_replace('~(*UCP)\b(?:hiç\s+olmadı|değmez|değmiyor)\b~u', 'pahalı', $yeni) ?? $yeni;
        }
        if (preg_match('~(*UCP)\b(?:kargo\w*|teslimat\w*|gönderi\w*|nakliye\w*)\b~u', $parca)) {
            $yeni = preg_replace('~(*UCP)\b(?:uzadı|uzamış|bekletti|dağıtımda\s+göründü)\b~u', 'gecikti', $yeni) ?? $yeni;
        }
        if ($yeni !== $parca) $s = str_replace($parca, $yeni, $s);
    }
    // Konuşma dilinde adların yaygın çekimleri.
    $s = preg_replace('~(*UCP)\bkargom\w*\b~u', 'kargo', $s) ?? $s;
    $s = preg_replace('~(*UCP)\bdestekteki\b~u', 'destek ekibi', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:ustalar|usta)\s+(?=.*\b(?:kurup|kurdu|kurmuş))~u', 'montajcı ', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:kurup|kurunca)\b~u', 'kurulumda', $s) ?? $s;
    $s = preg_replace('~(*UCP)\bödediğim\s+tutar\w*\b~u', 'fiyat', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:kalçamı|belimi|sırtımı|boynumu)\s+acıt\w*\b~u', 'belim ağrıdı', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:hiçbir\s+yeri|hiçbir\s+parçası)\s+kırılmadı\b~u', 'kalitesi sağlam', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:rahat|kolay)\s+(açılıyor|kapanıyor|dönüyor)\b~u', 'sorunsuz $1', $s) ?? $s;
    if (preg_match('~(*UCP)\b(?:destek|hizmet|temsilci|satıcı|müşteri)\w*\b~u', $s)) {
        $s = preg_replace('~(*UCP)\b(?:dönmediler|dönmedi|dönmüyor)\b~u', 'ilgisiz', $s) ?? $s;
    }
    if (preg_match('~(*UCP)\b(?:kargo|teslimat|gönderi)\w*\b~u', $s)) {
        $s = preg_replace('~(*UCP)\bçok\s+bekledim\b~u', 'gecikti', $s) ?? $s;
    }
    // Yüzeysel övgü, açık çelişki bulunan aynı hizmet yargısında bastırılır.
    if (preg_match('~(*UCP)\b(?:ilgisiz|hatalı|hasarlı|gecikti|çarpıyor)\b~u', $s) &&
        preg_match('~(*UCP)\b(?:şahane|harika|mükemmel|çok\s+ilgiliydi)\b~u', $s)) {
        $s = preg_replace('~(*UCP)\b(?:şahane|harika|mükemmel|çok\s+ilgiliydi)\b~u', '', $s) ?? $s;
    }
    // Süre ve bağlam açıkça belirtilen gecikme yargıları.
    $s = preg_replace('~(*UCP)\b(?:\d+|bir|iki|üç|dört|on)\s+(?:gün|hafta|ay)(?:dır|da|de|lık)?\s+(?:boyunca\s+)?(?:bekli\w*|beklet\w*|bekled\w*|sürdü|anca\s+geldi)~u', 'gecikti', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:gecikmişti|gecikmiş|ertelendi|ertelenmiş|iptal\s+edildi|sarktı|sarkmış|kayboldu)\b~u', 'gecikti', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:fiyatı|fiyat|ücreti)\s+(?:yüksek|yuksek|uçmuş|çok\s+fazla|bütçemi\s+(?:epey\s+)?aştı)\b~u', 'fiyatı pahalı', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:hiç\s+içime\s+sinmedi|içime\s+sinmedi)\b~u', 'kalitesiz', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:derdim[iı]?\s+hemen\s+çözdü|hemen\s+açıkladı|hemen\s+çözdü)\b~u', 'hemen yardımcı oldu', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:ellerine\s+sağlık|şıp\s+diye)\b~u', 'çok iyi', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:ustalar|usta)\s+(?=şahane\s+iş|harika\s+iş)~u', 'montajcı ', $s) ?? $s;
    $s = preg_replace('~(*UCP)\bkapaklar\w*\s+birbirine\s+çarp\w*\b~u', 'montaj hatalı', $s) ?? $s;
    $s = preg_replace('~(*UCP)\b(?:ayakları|ayaklar)\s+.*?\bdans\s+ediyor\b~u', 'ayakları sallanıyor', $s) ?? $s;
    if (preg_match('~(*UCP)\b(?:ne\s+hızlı|harika\s+gerçekten|mükemmel\s+kalite|çok\s+hızlılar|şahane\s+iş\s+çıkardı|çok\s+ilgiliydi\s+doğrusu|kalite\s+dedikleri)\b~u', $s)
        && preg_match('~(*UCP)\b(?:kırıldı|dağıldı|koptu|çarpıyor|cevap\s+vermediler|gecikti|anca\s+geldi|bekliyorum|elimde\s+kaldı|parça\s+kırık)\b~u', $s)) {
        $s = preg_replace('~(*UCP)\b(?:ne\s+hızlı|harika\s+gerçekten|mükemmel\s+kalite|çok\s+hızlılar|şahane\s+iş\s+çıkardı|çok\s+ilgiliydi\s+doğrusu|kalite\s+dedikleri\s+bu\s+olsa\s+gerek)\b~u', '', $s) ?? $s;
    }
    // İsim listesi ile ayrı yargıları bağlayan "ve" ayrılır.
    $cumleler = preg_split('~(*UCP)([.!?;,\r\n]+|\b(?:ama|fakat|yalnız|ancak|yine\s+de)\b)~u', $s, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$s];
    foreach ($cumleler as &$cumle) {
        if (preg_match('~(*UCP)\b(?:geldi|gecikti|sürdü|sağlam|güzel|rahat|kötü|pahalı|koptu|kırık|yamuk|ilgisiz|sorunsuz)\b~u', $cumle)) {
            $cumle = preg_replace('~(*UCP)\s+ve\s+(?=(?:montaj\w*|kurulum\w*|kargo\w*|teslimat\w*|destek\w*|müşteri\s+hizmet\w*))~u', ', ', $cumle) ?? $cumle;
        }
    }
    unset($cumle);
    return implode('', $cumleler);
}

function dokuYargiMetniHazirla(string $yorum): string
{
    $s = dokuIroniDuzenle(dokuYargiDuzenle(dokuIroniDuzenle(dokuAnalizTrKucukHarf($yorum))));
    // Ortak yüklemli konu listelerini koruyarak ayrı yüklemleri ayır.
    $s = preg_replace('~(*UCP)\b(gecikti|uygun|sağlam|rahat|kırık|hızlı|pahalı|geldi)\s+ve\s+(?=(?:ayak|kargo|montaj|kapak|minder|fiyat|destek)\p{L}*)~u', '$1 | ', $s) ?? $s;
    return $s;
}

function dokuYargiParcala(string $s): array
{
    return preg_split('~(*UCP)[.!?;|,\r\n]+|(?<!günde\s)(?<!haftada\s)(?<!ayda\s)\b(?:ama|fakat|ancak|yalnız|lakin|buna\s+rağmen|yine\s+de|ne\s+var\s+ki)\b~u', $s) ?: [$s];
}

/**
 * Bağımsız yargıların kategori ve şikâyetlerini ayrı birleştirir.
 * Tek yargıdaki ortak özne korunur. İkili olumsuzlama önceki çözümleyiciye bırakılır.
 */
function dokuYargiAnalizEt(string $yorum): array
{
    $s = dokuYargiMetniHazirla($yorum);
    if (preg_match('~(*UCP)\bne\b.*\bne\b~u', $s)) {
        return dokuOncekiYorumAnalizEt($s);
    }
    $parcalar = dokuYargiParcala($s);
    $sonuc = ['duygu'=>'notr', 'kategoriler'=>[], 'sikayetler'=>[]];
    $poz = false; $neg = false; $oncekiKonu = []; $oncekiParca = '';
    foreach ($parcalar as $parca) {
        if (trim($parca) === '') continue;
        $r = dokuAnlamKaniti(trim($parca), $oncekiParca) ?? dokuOncekiYorumAnalizEt(trim($parca));
        $oncekiParca = $parca;
        // Talep oluşturulduğunu bildirmek tek başına müşteri hizmetleri değerlendirmesi değildir.
        if ($r['duygu'] === 'notr' && preg_match('~(*UCP)\\b(?:değişim|iade)\\s+taleb\\p{L}*\\s+(?:oluştur|aç|ilett|yap|gönder)\\p{L}*\\b~u', $parca)) {
            $r['kategoriler'] = array_values(array_diff($r['kategoriler'], ['musteri_hizmetleri']));
            $r['sikayetler'] = array_values(array_diff($r['sikayetler'], ['musteri_hizmetleri']));
        }
        // Özne düşen devam yargılarında yalnız açık hizmet göstergelerini taşı.
        if ($r['kategoriler'] === [] && count($oncekiKonu) === 1) {
            $konu = $oncekiKonu[0];
            $devam = [
                'kargo' => '~(*UCP)\b(?:geç\s+geldi|gecikti|(?:çok|cok)\s+ya(?:vaş|vas)\w*|sadece\s+.*?bekle\w*|ancak\s+geldi)\b~u',
                'montaj' => '~(*UCP)\b(?:yarım\s+kal\w*|ters\s+tak\w*|yamuk\s+tak\w*|(?:ekip|usta)\s+gelme\w*)\b~u',
                'musteri_hizmetleri' => '~(*UCP)\b(?:cevap\s+(?:verme\w*|yok)|geri\s+dönme\w*|yanıtsız\s+bırak\w*)\b~u',
            ];
            if (isset($devam[$konu]) && preg_match($devam[$konu], $parca)) {
                $bagli = dokuOncekiYorumAnalizEt($konu . ' ' . $parca);
                $r['kategoriler'] = [$konu];
                $r['sikayetler'] = [$konu];
                $r['duygu'] = $bagli['duygu'] === 'karisik' ? 'karisik' : 'olumsuz';
            }
        }
        if ($r['kategoriler'] !== []) $oncekiKonu = $r['kategoriler'];
        $montajHatasi = preg_match('~(*UCP)\b(?:hatalı\s+montaj|ters\s+tak\w*|yamuk\s+tak\w*|gevşek\s+bırak\w*|vidaları\s+sıyır\w*)\b~u', $parca);
        $konforHatasi = preg_match('~(*UCP)\b(?:belim\s+ağrı\w*|sırtım\s+ağrı\w*|kalçam\w*\s+acıt\w*|rahat\s+edeme\w*|oturumu?\s+(?:çok\s+)?sert\w*)\b~u', $parca);
        if ($konforHatasi && preg_match('~(*UCP)\b(?:sert|ağrılı|rahatsız)\p{L}*\s+(?:değil|sayılmaz)\b~u', $parca)) {
            $konforHatasi = false;
        }
        if ($montajHatasi) {
            $r['kategoriler'] = array_values(array_unique(array_merge(array_diff($r['kategoriler'], ['kalite']), ['montaj'])));
            $r['sikayetler'] = ['montaj'];
            $r['duygu'] = 'olumsuz';
        } elseif ($konforHatasi) {
            $r['kategoriler'] = array_values(array_unique(array_merge($r['kategoriler'], ['konfor'])));
            $r['sikayetler'] = ['konfor'];
            $r['duygu'] = 'olumsuz';
        }
        $parcaArizasi = baglamParcaArizasi($parca);
        if ($parcaArizasi !== null) {
            $cikar = [];
            if ($parcaArizasi === 'montaj' && !preg_match('~(*UCP)\b(?:kargo|teslimat|nakliye|gönderi)\p{L}*\b~u', $parca)) $cikar[] = 'kargo';
            if (!preg_match('~(*UCP)\b(?:rahat|konfor|sert|yumuşak|ergonomik|baskı)\p{L}*\b~u', $parca)) $cikar[] = 'konfor';
            $r['kategoriler'] = array_values(array_unique(array_merge(array_diff($r['kategoriler'], $cikar), [$parcaArizasi])));
            $r['sikayetler'] = array_values(array_unique(array_merge(array_diff($r['sikayetler'], $cikar), [$parcaArizasi])));
            $r['duygu'] = $r['duygu'] === 'karisik' ? 'karisik' : 'olumsuz';
        }
        if ($r['duygu'] === 'olumlu' || $r['duygu'] === 'karisik') $poz = true;
        if ($r['duygu'] === 'olumsuz' || $r['duygu'] === 'karisik') $neg = true;
        foreach (['kategoriler','sikayetler'] as $alan) {
            $sonuc[$alan] = array_values(array_unique(array_merge($sonuc[$alan], $r[$alan])));
        }
    }
    $agir = preg_match('~(*UCP)\b(?:kazık\s+gibi\s+sert|taş\s+gibi\s+sert|tamamen\s+kırık|paramparça|hiç\s+uyuyamad\w*|kullanılmaz\s+halde)\b~u', $s);
    $sonuc['duygu'] = $agir && $neg ? 'olumsuz' : ($poz && $neg ? 'karisik' : ($poz ? 'olumlu' : ($neg ? 'olumsuz' : 'notr')));
    $sonuc['sikayetler'] = array_values(array_intersect($sonuc['kategoriler'], $sonuc['sikayetler']));
    return $sonuc;
}

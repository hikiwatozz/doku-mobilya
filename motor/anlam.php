<?php
declare(strict_types=1);

/**
 * Açık sıfat gerektirmeyen yargılar için kanıtlar. Konu ve şikâyet ayrıdır.
 * Belirsiz bir yapıda null dönülür ve mevcut çözümleyici çalışır.
 */
function dokuAnlamKaniti(string $parca, string $onceki = ''): ?array
{
    $kanit = '';
    $eslesir = static function (string $desen) use ($parca, &$kanit): bool {
        $ok = preg_match('~(*UCP)\b(?:' . $desen . ')\b~u', $parca, $eslesme) === 1;
        if ($ok) $kanit = $eslesme[0];
        return $ok;
    };
    $sonuc = static function (string $duygu, array $konu = [], array $sikayet = []) use (&$kanit): array {
        return ['duygu'=>$duygu, 'kategoriler'=>$konu, 'sikayetler'=>$sikayet, 'kanit'=>$kanit];
    };
    // Tek başına ölçü veya sertlik sıfatı değer yargısı sayılmaz.
    if ($eslesir('^(?:bu\s+)?(?:koltuk|kanepe|sandalye|berjer|yatak)\p{L}*\s+(?:biraz\s+)?(?:sert|yumuşak|hafif|ağır)\p{L}*$')) {
        return $sonuc('notr', ['konfor']);
    }
    if ($eslesir('^(?:bu\s+)?(?:çekmece|raf|dolap|masa)\p{L}*\s+(?:biraz\s+)?(?:küçük|büyük|dar|geniş|yüksek|alçak)\p{L}*$')) {
        return $sonuc('notr');
    }
    if ($eslesir('(?:kargo|teslimat)\p{L}*\s+geç\s+gelmedi\p{L}*')) return $sonuc('olumlu', ['kargo']);
    if ($eslesir('(?:minder|koltuk|kaplama|ayak|dikiş)\p{L}*\s+(?:hiç\s+)?(?:çökmedi|çatlamadı|kırılmadı|sökülmedi|gevşemedi)\p{L}*')) {
        return $sonuc('olumlu', ['kalite']);
    }
    if ($eslesir('fiyat(?:ına|ıma|ımıza|a)\s+değ(?:medi|miyor)\p{L}*')) return $sonuc('olumsuz', ['fiyat'], ['fiyat']);
    if ($eslesir('fiyat(?:ına|ıma|ımıza|a)\s+değ(?:di|er|iyor)\p{L}*')) return $sonuc('olumlu', ['fiyat']);
    if ($eslesir('(?:sorunsuz|kusursuz|iyi|sağlam)\s+diye(?:mem|medim|memiştim)\p{L}*|(?:sorunsuz|kusursuz|iyi|sağlam)\s+diyem\p{L}*|(?:beklediğim(?:e|i)?|beklediğimize)\s+değme\p{L}*')) return $sonuc('olumsuz');
    if ($eslesir('(?:misafir|arkadaş|komşu)\p{L}*\s+nereden\s+aldı\p{L}*\s+sor\p{L}*|(?:nereden|nerden)\s+aldığımı\s+sor\p{L}*')) return $sonuc('olumlu');
    if ($eslesir('(?:oda|salon|ev)\p{L}*\s+için\s+(?:çok\s+)?ideal|ideal\s+(?:bir\s+)?(?:ölçü|boyut)\p{L}*')) return $sonuc('olumlu');

    if ($eslesir('(?:müthiş|harika|mükemmel)\s+kalite')) return $sonuc('olumlu', ['kalite']);
    if ($eslesir('(?:sıkışma|takılma|sürtme|sallanma|gevşeme|çökme)\s+(?:yok(?:tu)?|olmadı|olmadık|görmedim|görmedik)\p{L}*')) {
        return $sonuc('olumlu', ['kalite']);
    }
    if ($eslesir('(?:dizlerim|perde|kapak)\p{L}*\s+.*(?:değmiyor|çarpmıyor)\p{L}*')) return $sonuc('olumlu');
    // İş görmek ve parasına değmek gibi ifadelerde olumsuz fiil eki önce gelir.
    if ($eslesir('(?:iş(?:ime|imize|imi|imizi|i)?\s+(?:gör|yara|yarı)|işe\s+(?:yara|yarı)|para(?:ma|mıza|sına|ya)?\s+değ)\p{L}*')) {
        if ($eslesir('(?:görme|yarama|değme)\p{L}*|(?:gör|yara|değ)(?:medi|madı|miyor|mıyor|mediği)\p{L}*')) {
            $konu = $eslesir('para\p{L}*|fiyat\p{L}*') ? ['fiyat'] : [];
            return $sonuc('olumsuz', $konu, $konu);
        }
        if ($eslesir('(?:gördü|gördü[km]|görür|görecek|yaradı|yaradı[km]|yarar|yarıyor|değdi|değdi[km]|değer|değiyor)\p{L}*')) {
            $konu = $eslesir('para\p{L}*|fiyat\p{L}*') ? ['fiyat'] : [];
            return $sonuc('olumlu', $konu);
        }
    }
    if ($eslesir('(?:keşke\s+)?(?:daha\s+önce\s+)?al(?:saydım|saymışım|saymışız|saydı[mn])\p{L}*')
        && $eslesir('keşke|daha\s+önce')) return $sonuc('olumlu');
    if ($eslesir('almasaydım|almasaydık|almamalıydım|almamalıydık|bir\s+daha\s+al(?:mam|mayacağım|mayız|mayacağım)\p{L}*|pişman\s+oldum|param\s+boşa\s+gitti|elimde\s+kaldı')) {
        if ($eslesir('param\s+boşa\s+gitti')) return $sonuc('olumsuz', ['fiyat'], ['fiyat']);
        return $sonuc('olumsuz');
    }
    if ($eslesir('içime\s+sin(?:di|iyor)\p{L}*|aratmadı\p{L}*|tam\s+aradığım\p{L}*')) {
        if (!$eslesir('sinmedi|sindirmedi|aratıyor|aratmadı\s+değil')) return $sonuc('olumlu');
    }
    // Tekrarlanan tercih veya kullanım isteği, ürünle ilişki kurulunca memnuniyet taşır.
    if ($eslesir('(?:yer|köşe|taraf|koltuk|koltukta|koltuğa|sandalyeye|sandalyede|berjere)\p{L}*')
        && $eslesir('(?:kapmak|oturmak|oturmay[ıi]|oturabilmek)\s+.*(?:yarış|ist[ei]|bekle)\p{L}*|(?:yarış|sıraya\s+gir)\p{L}*')) {
        return $sonuc('olumlu', ['konfor']);
    }
    if ($eslesir('işe\s+yar(?:adı|ar|ıyor|amış)\p{L}*') && !$eslesir('işe\s+yaram\p{L}*')) {
        return $sonuc('olumlu');
    }
    if ($eslesir('(?:kalkmak\s+istemiyorum|kalkasım\s+gelmiyor|kalkmak\s+istemiyor)\p{L}*')
        && $eslesir('koltuk\p{L}*|sandalye\p{L}*|berjer\p{L}*|otur\p{L}*|minder\p{L}*')) return $sonuc('olumlu', ['konfor']);
    if ($eslesir('(?:bir\s+tane\s+daha|bir\s+adet\s+daha|aynısından\s+bir\s+tane\s+daha)\s+(?:sipariş\s+)?(?:ettim|ettik|aldım|aldık|istedi[mkn])\p{L}*|kendisine\s+de\s+istedi\p{L}*')) {
        return $sonuc('olumlu');
    }
    if ($eslesir('(?:köşe\s+(?:kısmı|uzantısı|tarafı)|oturma\s+(?:yeri|alanı)|oturak)\p{L}*\s+(?:çok\s+|biraz\s+|fazla\s+)?dar\p{L}*')
        && !$eslesir('dar\p{L}*\s+(?:değil|olmadı)\p{L}*|dar\p{L}*\s+(?:salon|oda)\p{L}*')) return $sonuc('olumsuz', ['konfor'], ['konfor']);
    if ($eslesir('(?:çekmece|raf|bölüm)\p{L}*\s+(?:çok\s+|biraz\s+)?küçük\s+gel(?:di|iyor|miş)\p{L}*')) {
        return $sonuc('olumsuz', ['kalite'], ['kalite']);
    }
    if ($eslesir('(?:minder|aya(?:k|ğ)|kul(p|b)|kaplama|dikiş|ray|bağlantı)\p{L}*\s+(?:da\s+|de\s+)?(?:çöktü|çöküyor|çökmüş|kırık|kırıldı|kırılıyor|çıktı|kop(?:tu|muş|uyor)|ayrıl(?:dı|mış|ıyor))\p{L}*'
        .'|(?:kırık|çatlak|hasarlı|ezik)\s+(?:geldi|gelmiş|çıktı|ulaştı)\p{L}*'
        .'|(?:hafta|gün|ay)\p{L}*\s+.*şekli\s+değiş\p{L}*')) return $sonuc('olumsuz', ['kalite'], ['kalite']);
    if ($eslesir('(?:taraf|ayak|köşe)\p{L}*\s+(?:da\s+|de\s+)?(?:havada|boşta)\s+kal\p{L}*|(?:altına|altına da)\s+karton\s+(?:koy|sıkıştır)\p{L}*')) {
        return $sonuc('olumsuz', ['kalite'], ['kalite']);
    }
    // Kumaş/minder tutunmaması ve kullanım sırasında tekrarlayan kayma fiziksel kusurdur.
    if ($eslesir('(?:kumaş|kılıf|minder|yastık)\p{L}*\s+(?:birbirine\s+|yerinde\s+)?(?:tutunmuyor|tutmuyor|kayıyor|kayıyor|kaydı|kayıyor)\p{L}*')
        || ($eslesir('(?:yastık|minder)\p{L}*') && $eslesir('(?:tekrar|sürekli|hep)\s+(?:öne|yana|aşağı)\s+(?:gel|kay|düş)\p{L}*'))) {
        $konu = $eslesir('sırt\s+yastık\p{L}*|otur\p{L}*') || preg_match('~(*UCP)\bsırt\s+yastık\p{L}*\b~u', $onceki)
            ? ['kalite','konfor'] : ['kalite'];
        return $sonuc('olumsuz', $konu, ['kalite']);
    }
    if ($eslesir('(?:her\s+(?:sabah|akşam|gün)|sürekli|durmadan|devamlı|yeniden|tekrar)\s+.*(?:minder|yastık|vida|ayak)\p{L}*\s+.*(?:düzelti|sık|ayarla)\p{L}*')
        || $eslesir('(?:minder|yastık|vida|ayak)\p{L}*\s+.*(?:sürekli|durmadan|tekrar)\s+(?:düzelti|sık|ayarla)\p{L}*')) {
        return $sonuc('olumsuz', ['kalite'], ['kalite']);
    }
    if ($eslesir('(?:iki|çift)\s+elle\s+(?:çek|aç|zorla)\p{L}*|(?:çekmece|kapak|sürgü|ray)\p{L}*\s+.*(?:sürt|takıl|sıkış|zorlan)\p{L}*')
        && !$eslesir('(?:sürt|takıl|sıkış|zorlan)(?:madı|medi|mıyor|muyor)\p{L}*')) return $sonuc('olumsuz', ['kalite'], ['kalite']);
    if ($eslesir('(?:yay|iskelet)\p{L}*\s+(?:çok\s+)?(?:hisset|hissed)\p{L}*|(?:belime|sırtıma|bacağıma)\s+bat\p{L}*')) {
        return $sonuc('olumsuz', ['konfor'], ['konfor']);
    }
    if ($eslesir('(?:pürüzlü|pütürlü|eğri|yamuk)\s+(?:duruyor|geldi|çıktı)\p{L}*|(?:kapak|çekmece|ray|ayak|ayağ|kenar|yüzey)\p{L}*\s+(?:çok\s+)?(?:sürtüyor|sürtüyordu|takılıyor|sallanıyor|oynuyor|tutmuyor)\p{L}*'
        .'|(?:sağ|sol|üst|alt)\s+(?:kapağ|çekmece|ray|ayağ)\p{L}*\s+.*(?:zorlanıyorum|sürtüyor|takılıyor)\p{L}*')) {
        return $sonuc('olumsuz', ['kalite'], ['kalite']);
    }
    if ($eslesir('randevu\s+(?:kaçtı|aksadı|sarktı)\p{L}*')) return $sonuc('olumsuz');
    if ($eslesir('teslimat\s+(?:kaçtı|aksadı|sarktı)\p{L}*')) {
        return $sonuc('olumsuz', ['kargo'], ['kargo']);
    }
    if ($eslesir('(?:çökme|gevşeme|sallanma|gıcırtı|yıpranma|sürtme|çatlak|hasar)\s+(?:yok(?:tu)?|olmadı|görmedim|görmedik)\p{L}*')) {
        return $sonuc('olumlu', ['kalite']);
    }
    if ($eslesir('memnun(?:um|uz|umdur|uzdur|kaldım|kaldık)\p{L}*|(?:sevdim|sevdik|seviyorum|seviyoruz)\p{L}*')) return $sonuc('olumlu');
    if ($eslesir('tam\s+(?:sığdı|sığıyor|uydu|uyuyor|geldi|yetiyor|yetti|tuttu)\p{L}*'
        .'|(?:sığdı|sığıyor)\s+(?:tam|rahatça)\p{L}*'
        .'|(?:nihayet|böylece)\s+.*(?:yer|alan)\s+(?:açıldı|kaldı)\p{L}*'
        .'|(?:işimi|işimizi|işleri|hazırlanmayı)\s+kolaylaştır\p{L}*'
        .'|aradığımı\s+(?:hemen\s+)?bul(?:uyorum|duk|dum|abiliyorum)\p{L}*')) {
        return $sonuc('olumlu');
    }
    return null;
}

/** Açık övgü ile hemen ardından gelen arıza veya aşırı bekleme çelişkisi. */
function dokuIroniDuzenle(string $s): string
{
    // Günler süren teslimatla yan yana kullanılan alaycı hayranlık.
    if (preg_match('~(*UCP)\b(?:[7-9]|[1-9][0-9]+)\s+gün\s+(?:sürdü|bekledim|bekledik)\b~u', $s)) {
        $s = preg_replace('~(*UCP)\b(?:kargoya|teslimata|nakliyeye)\s+hayran\s+kaldım\b~u', 'kargo gecikti', $s) ?? $s;
    }
    // Tercih edilen sertlik, tek başına konfor şikâyeti değildir.
    $s = preg_replace('~(*UCP)\b(?:biraz\s+)?sert\s*,\s*tam\s+(?:sevdiğim|istediğim)\s+gibi\b~u', 'sevdiğim gibi rahat', $s) ?? $s;
    if (!preg_match('~(*UCP)\b(?:harika\s+gerçekten|müthiş\s+kalite|mükemmel\s+kalite|ne\s+hızlı|çok\s+hızlılar|sağ\s+olsunlar|çok\s+teşekkürler|kargoya\s+hayran\s+kaldım)\b~u', $s)) return $s;
    if (preg_match('~(*UCP)\b(?:ama|fakat|ancak|yine\s+de)\b~u', $s)) return $s;
    if (!preg_match('~(*UCP)\b(?:kırıldı|kırılmış|dağıldı|koptu|kopmuş|çatladı|çatlamış|söküldü|bozuldu|eksik\s+geldi|gecikti|bekledim|bekledik|çıktı|çıkmış)\b|\b(?:[0-9]+|bir|iki|üç|dört)\s+(?:gün|hafta|ay)\b~u', $s)) return $s;
    return preg_replace('~(*UCP)\b(?:harika\s+gerçekten|müthiş\s+kalite|mükemmel\s+kalite|ne\s+hızlı(?:ymış)?|çok\s+hızlılar|sağ\s+olsunlar|çok\s+teşekkürler|kargoya\s+hayran\s+kaldım)\b~u', '', $s) ?? $s;
}

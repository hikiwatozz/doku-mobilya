<?php
declare(strict_types=1);

// Yalnız ilgili yargıyı normalleştir. Alıntı ve ürün isimlerini değiştirmemek için
// çift harf ve sıfır dönüşümü yalnız bilinen argo kalıplarında kullanılır.
function baglamMetni(string $s): string {
    $s = preg_replace('~(*UCP)(?<![\pL\pN])b[o0ö]{1,}k+(?=\s+g[iı]b[iı]|tan\b|$|\s*[!,?.|])~u','bok',$s);
    $s = preg_replace('~(*UCP)\bbok\s+g[iı]b[iı](?:yd[iı]|ym[iı]ş|ler)?\b~u','berbat',$s);
    $s = preg_replace('~(*UCP)\bboktan\b~u','berbat',$s);
    $s = preg_replace('~(*UCP)\bbok$~u','berbat',$s);
    // “Kazık” tek başına fiyat anlamına gelebilir. Fiziksel niteleme varsa konfor.
    if (preg_match('~(*UCP)otur|minder|koltuk|sırt|sandalye|kanepe|berjer|yatak|sert~u',$s) && !preg_match('~(*UCP)fiyat|ücret|para~u',$s))
        $s = preg_replace('~(*UCP)\bkaz[ıi]k\s+g[iı]b[iı](?:yd[iı])?(?:\s+sert)?\b~u','çok sert',$s);
    if (preg_match('~(*UCP)hizmet|destek|servis|satıcı|dönüş|temsilci~u',$s)) {
        $s = preg_replace('~(*UCP)\bses\s+(?:çıkmadı|çıkmıyor|gelmedi|yok)\b~u','cevap yok',$s);
    }
    $s = preg_replace('~(*UCP)\b(?:sorun çıkarmadı|hiç bozulmadı|hiç sorun yaşatmadı|sıkıntı çıkarmadı|sorun yaşamadım|sallanmadan duruyor)\b~u','sorunsuz',$s);
    $s = preg_replace('~(*UCP)\b(?:sapasağlam|ilk günkü gibi duruyor|yeni gibi duruyor)\b~u','sağlam',$s);
    $s = preg_replace('~(*UCP)\b(?:tam istediğim gibi|hoşuma gitti|işime yaradı|düzgün yapılmış|temiz işlenmiş|çok özenli yapılmış|zamanında geldi|tam saatinde geldi|sorunumu çözdü|hemen döndü|çok nazikti|çok yardımcı oldu|kolayca anlaştık|güzelce anlattı)\b~u','iyi',$s);
    $s = preg_replace('~(*UCP)\b(?:pek sağlam görünmüyor|hiç içime sinmedi|hatalı yapılmış|çok özensiz yapılmış)\b~u','kalitesiz',$s);
    $s = preg_replace('~(*UCP)\b(?:çok )?çabuk yıprandı\b~u','yıprandı',$s);
    $s = preg_replace('~(*UCP)\bfiyat performans beklentim daha yüksekti\b~u','fiyat yüksek',$s);
    $s = preg_replace('~(*UCP)\biyi düşünmemişim\b~u','hesaplamamışım',$s);
    if (!preg_match('~(*UCP)telefon|hizmet|satıcı|kargo|destek|servis|ekip~u',$s)) {
        $s = preg_replace('~(*UCP)\bses gelmiyor\b~u','sorunsuz',$s);
    }
    $s = preg_replace('~(*UCP)\b(?:hiç rahatsız olmadım|hiç zorlanmıyorum|hiç sallanmıyor|yerinden oynamıyor|hiç ses yapmıyor|titreşim olmuyor|gıcırtı duymadım|hiç ses çıkmıyor|sorun çıkarmıyor|sıkışma olmadı|belim hiç ağrımadı|elim takılmıyor)\b~u','sorunsuz',$s);
    $s = preg_replace('~(*UCP)\b(?:sırtım rahat etmedi|rahat edemedim|rahat yaslanamadım|rahatsız oluyorum)\b~u','rahatsız',$s);
    return $s;
}

// Yalnız açıkça belirtilmiş arızaları ekle. Nötr bir ürün özelliği tek başına
// puanı değiştirmez. İlgisiz konulardan şikâyet türetme.
function baglamSikayeti(string $s): ?string {
    if (preg_match('~(*UCP)\b(?:değil|düzeldi|çözüldü|giderildi|kalmadı|sanmıştım)\b~u',$s)) return null;
    if (preg_match('~(*UCP)\b(?:belim ağrıdı|belime baskı yapıyor|sırt desteği yetersiz|oturduğum yer çöküyor|rahat edemedim)\b~u',$s)) return 'konfor';
    if (preg_match('~(*UCP)\b(?:gıcırdıyor|çatırdıyor|tutukluk yapıyor|sürtünme sesi geliyor|bir noktada takılıyor|elim sıkışıyor|birden sıkışıyor|kenarı elimi çizdi|tarafı oynuyor|bağlantı noktası esniyor|titreşim oluyor|tarafından ses geliyor)\b~u',$s)) return 'kalite';
    if (preg_match('~(*UCP)(?:sırt|minder|otur|bel desteği).*(?:fazla dik|yana kayıyor|öne kayıyor|biraz ince|fazla sert|baskı yapıyor)~u',$s)) return 'konfor';
    if (preg_match('~(*UCP)(?:ayak|kapak|vida|raf|çekmece).*(?:zeminde oynuyor|açıklık kalıyor|yuvası kaymış|ses geldi|tam basmıyor|sığmıyo[r]?)~u',$s)) return 'kalite';
    if (preg_match('~(*UCP)(?:kargo|teslimat).*(?:ertelendi|yanlış adrese|iptal (?:oldu|edildi)|haber vermedi|saatlerce bekletti)~u',$s)) return 'kargo';
    if (preg_match('~(*UCP)(?:montaj|kurulum).*(?:iptal oldu|yarım kaldı|uzun sürdü|geç kaldı)~u',$s)) return 'montaj';
    if (preg_match('~(*UCP)(?:hizmet|destek|servis|satıcı|temsilci).*?(?:telefonu açmadı|ulaşamadı|ilgisiz)~u',$s)) return 'musteri_hizmetleri';
    if (preg_match('~(*UCP)\b(?:gevşedi|yamuldu|sorun çıkardı|sıkıntı çıkarıyor|yerinden (?:oynuyor|çıktı)|bozuldu|dağıldı|yıprandı|dayanmadı|deforme oldu|eğri duruyo[r]?|yamuk|defolu|kusurlu görünüyor)\b~u',$s)) return 'kalite';
    if (preg_match('~(*UCP)(?:hizmet|destek|servis|satıcı|temsilci).*?(?:cevap yok|cevap vermedi|geri dönmedi|dönüş yok)~u',$s)) return 'musteri_hizmetleri';
    if (preg_match('~(*UCP)eksik parça\pL*.*(?:bekliyorum|bekliyoz|istedi[mkn]|yollamadılar|göndermediler)~u',$s)) return 'montaj';
    if (preg_match('~(*UCP)(?:otur|sırt|minder|koltuk|sandalye|kanepe|berjer|yatak).*çok sert|(?:bel|sırt) desteği.*(?:yukarıda|aşağıda|denk gelmedi)|(?:kolçak|kolcak)\pL*.*(?:çarptı|çarpıyo[r]?|sığmadı)\b~u',$s)) return 'konfor';
    if (preg_match('~(*UCP)(?:aşağı|asagi|aşşağı|amortisör|oturdukça|oturunca|kendiliğinden).*?\b(?:inip duruyor|inip duruyo|iniyo[r]?|iniyorlar|düşüyo[r]?|çöküyo[r]?|kayıyo[r]?)\b|(?:teker|çekmece|kapak|sürgü|menteşe|ray)\pL*.*?(?:zorlan[ıi]yo[r]?|dönmüyo[r]?|takılıyo[r]?|sıkışıyo[r]?|açılmıyo[r]?|kapanmıyo[r]?|bozuldu)\b~u',$s)) return 'kalite';
    return null;
}

/** Açık parça eksikliği ve fiziksel kusurları, geçerli olumsuz ekleri dışarıda tutarak tanır. */
function baglamParcaArizasi(string $s): ?string
{
    if (preg_match('~(*UCP)\\b(?:eksik\\s+(?:vida|somun|cıvata)\\p{L}*\\s+(?:yok|değil)|(?:vida|somun|cıvata)\\p{L}*\\s+eksik\\s+değil)\\b~u', $s)) return null;
    $bitis = '(?:dı|di|du|dü|tı|ti|tu|tü|mış|miş|muş|müş|ıyor|iyor|uyor|üyor)(?:dı|di|du|dü|tı|ti|tu|tü)?';
    // Dikişin açılması kusurdur. Kapak veya çekmecenin açılması tek başına kusur değildir.
    if (preg_match('~(*UCP)\bdikiş\p{L}*(?:\s+\p{L}+){0,2}\s+açıl'.$bitis.'\b~u', $s)) return 'kalite';
    if (preg_match('~(*UCP)\b(?:vida|somun|cıvata|bağlantı\s+parça)\p{L}*(?:\s+(?:paket|poşet|torba)\p{L}*)?\s+(?:yok|eksik|gelmedi|çıkmadı)\p{L}*\b~u', $s)
        || preg_match('~(*UCP)\beksik\s+(?:vida|somun|cıvata)\p{L}*\b~u', $s)) return 'montaj';
    $parca = '(?:kaplama|kapak|dikiş|tutamaç|kulp|kenar|köşe|minder|ray|menteşe|ayak)\p{L}*';
    $kusur = '(?:sökül|ezil|kalk|sürt|çatla|yırtıl|deforme\s+ol)' . $bitis;
    if (preg_match('~(*UCP)\b'.$parca.'(?:\s+\p{L}+){0,3}\s+'.$kusur.'\b~u', $s)
        || preg_match('~(*UCP)\b(?:tutamaç|kulp|menteşe|ray)\p{L}*\s+(?:yerinden\s+)?çık'.$bitis.'\b~u', $s)) return 'kalite';
    return null;
}

<?php
declare(strict_types=1);

/**
 * Türkçe duygu analizi ve çoklu şikâyet kategorisi tespiti.
 * Sözleşme: tek giriş noktası yorumAnalizEt(string $yorum): array
 * Dönüş anahtarları: duygu, kategoriler, sikayetler
 */

/**
 * Sözlük dosyalarını __DIR__ üzerinden yükler, doğrular ve aynı istekte önbelleğe alır.
 * Bozuk veya eksik sözlük durumunu gizlemez.
 *
 * @return array{
 *   kisaltmalar: array<string, string>,
 *   ascii_eslemeler: array<string, string>,
 *   kategoriler: array<string, list<string>>,
 *   olumlu_ifadeler: list<string>,
 *   olumsuz_ifadeler: list<string>,
 *   notr_ifadeler: list<string>,
 *   olumlu_kelimeler: list<string>,
 *   olumsuz_kelimeler: list<string>,
 *   notr_kelimeler: list<string>,
 *   agir_olumsuz_ifadeler: list<string>,
 *   zaman_gecikme_kalibi: string,
 *   baglac_deseni: string,
 *   izinli_kategoriler: list<string>
 * }
 */
function dokuAnalizSozlukleriYukle(): array
{
    static $onbellek = null;
    if ($onbellek !== null) {
        return $onbellek;
    }

    if (!extension_loaded('mbstring')) {
        throw new RuntimeException('mbstring eklentisi etkin değil.');
    }

    $argo = dokuAnalizJsonOku(__DIR__ . '/argo.json');
    $kelimeler = dokuAnalizJsonOku(__DIR__ . '/kelimeler.json');
    $kategorilerHam = dokuAnalizJsonOku(__DIR__ . '/kategoriler.json');

    $zorunluKategoriler = [
        'kargo',
        'kalite',
        'montaj',
        'fiyat',
        'musteri_hizmetleri',
        'konfor',
    ];

    foreach ($zorunluKategoriler as $kat) {
        if (!isset($kategorilerHam[$kat]) || !is_array($kategorilerHam[$kat])) {
            throw new RuntimeException('kategoriler.json eksik veya geçersiz anahtar içeriyor: ' . $kat);
        }
    }

    if (!isset($argo['kisaltmalar']) || !is_array($argo['kisaltmalar'])) {
        throw new RuntimeException('argo.json içinde kisaltmalar dizisi bulunamadı.');
    }
    if (!isset($argo['ascii_eslemeler']) || !is_array($argo['ascii_eslemeler'])) {
        throw new RuntimeException('argo.json içinde ascii_eslemeler dizisi bulunamadı.');
    }

    $gerekliKelimeAnahtarlari = [
        'olumlu_ifadeler',
        'olumsuz_ifadeler',
        'notr_ifadeler',
        'olumlu_kelimeler',
        'olumsuz_kelimeler',
        'notr_kelimeler',
        'baglaclar',
    ];
    foreach ($gerekliKelimeAnahtarlari as $anahtar) {
        if (!isset($kelimeler[$anahtar]) || !is_array($kelimeler[$anahtar])) {
            throw new RuntimeException('kelimeler.json eksik veya geçersiz anahtar içeriyor: ' . $anahtar);
        }
    }
    if (!isset($kelimeler['zaman_gecikme_kalibi']) || !is_string($kelimeler['zaman_gecikme_kalibi']) || $kelimeler['zaman_gecikme_kalibi'] === '') {
        throw new RuntimeException('kelimeler.json içinde zaman_gecikme_kalibi geçersiz.');
    }

    // Uzun ifadeler önce değerlendirilsin.
    $uzunlukSirala = static function (array $liste): array {
        $temiz = [];
        foreach ($liste as $oge) {
            if (!is_string($oge)) {
                throw new RuntimeException('Sözlük öğeleri metin olmalıdır.');
            }
            $deger = dokuAnalizTrKucukHarf(trim($oge));
            if ($deger !== '') {
                $temiz[] = $deger;
            }
        }
        $temiz = array_values(array_unique($temiz));
        usort($temiz, static fn (string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));
        return $temiz;
    };

    $kisaltmalar = [];
    foreach ($argo['kisaltmalar'] as $k => $v) {
        if (!is_string($k) || !is_string($v)) {
            throw new RuntimeException('argo.json kisaltmalar yalnızca metin çiftleri içermelidir.');
        }
        $kisaltmalar[dokuAnalizTrKucukHarf(trim($k))] = dokuAnalizTrKucukHarf(trim($v));
    }
    uksort($kisaltmalar, static fn (string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));

    $asciiEslemeler = [];
    foreach ($argo['ascii_eslemeler'] as $k => $v) {
        if (!is_string($k) || !is_string($v)) {
            throw new RuntimeException('argo.json ascii_eslemeler yalnızca metin çiftleri içermelidir.');
        }
        $asciiEslemeler[dokuAnalizTrKucukHarf(trim($k))] = dokuAnalizTrKucukHarf(trim($v));
    }
    uksort($asciiEslemeler, static fn (string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));

    $kategoriler = [];
    foreach ($zorunluKategoriler as $kat) {
        $kategoriler[$kat] = $uzunlukSirala($kategorilerHam[$kat]);
    }

    $baglaclar = $uzunlukSirala($kelimeler['baglaclar']);
    $baglacParcalari = array_map(static fn (string $b): string => preg_quote($b, '/'), $baglaclar);
    // "10 günde ancak geldi" gibi zaman ifadelerindeki "ancak" zarfını bağlaç olarak bölme.
    $baglacDeseni = '/(?<![\p{L}\p{N}])(?<!günde\s)(?<!haftada\s)(?<!ayda\s)(?:' . implode('|', $baglacParcalari) . ')(?![\p{L}\p{N}])/u';

    $onbellek = [
        'kisaltmalar' => $kisaltmalar,
        'ascii_eslemeler' => $asciiEslemeler,
        'kategoriler' => $kategoriler,
        'olumlu_ifadeler' => $uzunlukSirala($kelimeler['olumlu_ifadeler']),
        'olumsuz_ifadeler' => $uzunlukSirala($kelimeler['olumsuz_ifadeler']),
        'notr_ifadeler' => $uzunlukSirala($kelimeler['notr_ifadeler']),
        'olumlu_kelimeler' => $uzunlukSirala($kelimeler['olumlu_kelimeler']),
        'olumsuz_kelimeler' => $uzunlukSirala($kelimeler['olumsuz_kelimeler']),
        'notr_kelimeler' => $uzunlukSirala($kelimeler['notr_kelimeler']),
        'agir_olumsuz_ifadeler' => isset($kelimeler['agir_olumsuz_ifadeler']) && is_array($kelimeler['agir_olumsuz_ifadeler'])
            ? $uzunlukSirala($kelimeler['agir_olumsuz_ifadeler'])
            : [],
        'zaman_gecikme_kalibi' => '/' . $kelimeler['zaman_gecikme_kalibi'] . '/u',
        'baglac_deseni' => $baglacDeseni,
        'izinli_kategoriler' => $zorunluKategoriler,
    ];

    return $onbellek;
}

/**
 * JSON sözlük dosyasını güvenli şekilde okur ve çözer.
 *
 * @return array<mixed>
 */
function dokuAnalizJsonOku(string $yol): array
{
    if (!is_file($yol) || !is_readable($yol)) {
        throw new RuntimeException('Sözlük dosyası bulunamadı veya okunamadı: ' . basename($yol));
    }
    $icerik = file_get_contents($yol);
    if ($icerik === false) {
        throw new RuntimeException('Sözlük dosyası okunamadı: ' . basename($yol));
    }
    $veri = json_decode($icerik, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($veri)) {
        throw new RuntimeException('Sözlük dosyası geçerli bir JSON nesnesi değil: ' . basename($yol));
    }
    return $veri;
}

/**
 * Türkçe İ/I kurallarına uygun küçük harf dönüşümü.
 */
function dokuAnalizTrKucukHarf(string $metin): string
{
    $metin = str_replace(['İ', 'I'], ['i', 'ı'], $metin);
    return mb_strtolower($metin, 'UTF-8');
}

/**
 * Orijinal yorumu bozmadan analiz için normalize edilmiş kopya üretir.
 *
 * @param array<string, mixed> $sozluk
 */
function dokuAnalizNormalizeEt(string $yorum, array $sozluk): string
{
    $metin = dokuAnalizTrKucukHarf(trim($yorum));
    if ($metin === '') {
        return '';
    }

    // Birleştirici noktalama/aksan kalıntılarını ve fazla boşlukları sadeleştir.
    $metin = preg_replace('/\s+/u', ' ', $metin) ?? $metin;

    // 1) Noktalama temizliğinden ÖNCE eğik çizgi/nokta içeren kısaltmaları (f/p, 10/10, müşteri hiz.) koru.
    $metin = preg_replace('/(?<![\p{L}\p{N}])müşteri\s+hiz\.(?![\p{L}\p{N}])/u', 'müşteri hizmetleri', $metin) ?? $metin;
    foreach ($sozluk['kisaltmalar'] as $kisaltma => $karsilik) {
        if (str_contains($kisaltma, '/')) {
            $desen = '/(?<![\p{L}\p{N}])' . preg_quote($kisaltma, '/') . '(?![\p{L}\p{N}])/u';
            $metin = preg_replace($desen, $karsilik, $metin) ?? $metin;
        }
    }

    // 2) Cümle ayraçlarını "|" ve virgülleri "," olarak koru (sayı içi virgül hariç).
    $metin = preg_replace('/[.!?;:\n\r]+/u', ' | ', $metin) ?? $metin;
    $metin = preg_replace('/(?<!\d),(?!\d)/u', ' , ', $metin) ?? $metin;

    // 3) Kalan gereksiz noktalama işaretlerini boşluğa çevir (kesme/harf/rakam/|/, koru).
    $metin = preg_replace("/[^\p{L}\p{N}|,' ]+/u", ' ', $metin) ?? $metin;
    $metin = str_replace("'", '', $metin);
    $metin = preg_replace('/\s+/u', ' ', $metin) ?? $metin;

    // 4) Önce ham kısaltmaları dönüştür (müqq, gelmio, rezlt vb.).
    $metin = dokuAnalizKelimeEsle($metin, $sozluk['kisaltmalar']);

    // 5) Uzatılmış harfleri daralt (berbaaat -> berbat, süüüper -> süper).
    $metin = preg_replace('/(\p{L})\1{2,}/u', '$1', $metin) ?? $metin;

    // 6) Daraltma sonrası tekrar kısaltma ve ASCII Türkçe karakter eşlemelerini uygula.
    $metin = dokuAnalizKelimeEsle($metin, $sozluk['kisaltmalar']);
    $metin = dokuAnalizKelimeEsle($metin, $sozluk['ascii_eslemeler']);

    return trim(preg_replace('/\s+/u', ' ', $metin) ?? $metin);
}

/**
 * Verilen haritayı sözcük sınırlarıyla metin üzerinde uygular.
 *
 * @param array<string, string> $harita
 */
function dokuAnalizKelimeEsle(string $metin, array $harita): string
{
    if ($metin === '' || $harita === []) {
        return $metin;
    }
    return preg_replace_callback(
        '/(?<![\p{L}\p{N}])([\p{L}\p{N}]+)(?![\p{L}\p{N}])/u',
        static fn (array $eslesme): string => $harita[$eslesme[1]] ?? $eslesme[1],
        $metin
    ) ?? $metin;
}

/**
 * Bir ifade veya kökün Türkçe sık ek biçimleriyle eşleşen düzenli ifadesini üretir.
 */
function dokuAnalizDesen(string $ifade, bool $ekIzinli): string
{
    static $onbellek = [];
    $anahtar = ($ekIzinli ? '1:' : '0:') . $ifade;
    return $onbellek[$anahtar] ??= dokuAnalizDesenUret($ifade, $ekIzinli);
}

/** Ön eleme deseni yalnız olası kökleri arar, kesin eşleşmeyi değiştirmez. */
function dokuAnalizOnDeseni(array $terimler): string
{
    if ($terimler === []) return '~(?!)~u';
    return '~(?<![\p{L}\p{N}])(?:' . implode('|', array_map(
        static fn(string $t): string => preg_quote($t, '~'), $terimler
    )) . ')~u';
}

function dokuAnalizDesenUret(string $ifade, bool $ekIzinli): string
{
    $kacisli = preg_quote($ifade, '/');
    if (!$ekIzinli || str_contains($ifade, ' ')) {
        return '/(?<![\p{L}\p{N}])' . $kacisli . '(?![\p{L}\p{N}])/u';
    }
    $uzunluk = mb_strlen($ifade, 'UTF-8');
    if ($uzunluk < 5) {
        return '/(?<![\p{L}\p{N}])' . $kacisli . '(?![\p{L}\p{N}])/u';
    }
    // Sık Türkçe isim/sıfat/fiil çekim ve hal ekleri (kısa köklerde yanlış eşleşmeyi önlemek için ≥5 karakter).
    $ek = '(?:ym[ıiuü][sş]|y[dt][ıiuü]|[dt][ıiuü]|m[ıiuü]|s[ıiuü]|y[ıiuü]|l[ae]r(?:[ıiuü]?(?:n[dt]?[ae]n?|n[ıiuü]n)?)?|l[ıiuü]|l[ıi]k|l[uü]k|[dt][ıiuü]r|m[ıiuü][sş]|[ıiuü]m|n?[dt][ae]n?|n?[ıiuü]n|y?[ae]|[aeıiuü])?';
    return '/(?<![\p{L}\p{N}])' . $kacisli . $ek . '(?![\p{L}\p{N}])/u';
}

/**
 * Eşleşen aralığı maskeler ki alt kelimeler (örn. kalitesiz içindeki kalite) yeniden sayılmasın.
 */
function dokuAnalizMaskele(string $metin, string $desen, int &$sayac): string
{
    return preg_replace_callback(
        $desen,
        static function (array $eslesme) use (&$sayac): string {
            $sayac++;
            return str_repeat(' ', mb_strlen($eslesme[0], 'UTF-8'));
        },
        $metin
    ) ?? $metin;
}

/**
 * Hizmet konularını (montaj, kurulum, kargo, teslimat, paketleme, müşteri hizmetleri)
 * niteleyen "kalite/kaliteli/kalitesiz" kullanımlarını yalnız kategori taramasında maskeler.
 * Böylece "montaj kaliteli" ürün kalitesi ("kalite") şikâyetine dönüşmez; duygu puanlaması korunur.
 */
function dokuAnalizHizmetKalitesiMaskele(string $metin): string
{
    return preg_replace_callback(
        '/(?<![\p{L}\p{N}])(montaj(?:[ıiuü]|c[ıi])?|kurulum(?:[ıiuü])?|kargo(?:su)?|teslimat(?:[ıi])?|paketleme(?:si)?|müşteri\s+hizmetleri(?:ni|ne)?)\s+(?:(?:çok|hiç|pek|gayet|baya|bayağı|aşırı|oldukça|fazla)\s+)?(kalite(?:li|siz|si)?(?:[dt][ıiuü]|y[dt][ıiuü])?)(?![\p{L}\p{N}])/u',
        static fn (array $eslesme): string => str_replace(
            $eslesme[2],
            str_repeat(' ', mb_strlen($eslesme[2], 'UTF-8')),
            $eslesme[0]
        ),
        $metin
    ) ?? $metin;
}

/**
 * Yorum metnini duygu ve şikâyet kategorileri açısından analiz eder.
 *
 * @return array{duygu: string, kategoriler: list<string>, sikayetler: list<string>}
 */
require_once __DIR__ . '/baglam.php';

function dokuOncekiYorumAnalizEt(string $yorum): array
{
    $sozluk = dokuAnalizSozlukleriYukle();
    static $onDesenler = null;
    if ($onDesenler === null) {
        $onDesenler = [];
        foreach ($sozluk['kategoriler'] as $kat => $terimler) $onDesenler['kat'][$kat] = dokuAnalizOnDeseni($terimler);
        foreach (['agir_olumsuz_ifadeler','olumsuz_ifadeler','olumlu_ifadeler','notr_ifadeler',
            'olumsuz_kelimeler','olumlu_kelimeler'] as $alan) $onDesenler[$alan] = dokuAnalizOnDeseni($sozluk[$alan]);
    }
    $normalize = dokuAnalizNormalizeEt($yorum, $sozluk);

    if ($normalize === '') {
        return [
            'duygu' => 'notr',
            'kategoriler' => [],
            'sikayetler' => [],
        ];
    }

    // Önce cümlelere (|), her cümleyi de ayraç türünü koruyarak parçalara böl.
    $kategoriler = [];
    $sikayetler = [];
    $toplamOlumlu = 0;
    $toplamOlumsuz = 0;
    $agirOlumsuzVar = false;
    $devamTeslimatDeseni = '/(?<![\p{L}\p{N}])(?:geç\s+geldi|gelmedi|gelmediler|gelmiyor|getirmediler|gecikti|gecikiyor|yavaş(?:tı)?|eksik\s+geldi|yanlış\s+geldi|kırık\s+geldi|hasarlı\s+geldi|defolu\s+geldi|içi\s+hasarlı|içi\s+kırık|parçalanmış|ulaşmadı|elimize\s+ulaşmadı|elime\s+ulaşmadı|henüz\s+ulaşmadı|boşa\s+gitti)(?![\p{L}\p{N}])/u';
    $devamMusteriDeseni = '/(?<![\p{L}\p{N}])(?:cevap\s+yok|dönüş\s+yok|tık\s+yok|bilgi\s+alamadım|geri\s+dönmediler|açmıyorlar|cevap\s+vermiyor(?:lar)?|ilgilenmiyor(?:lar)?|ilgilenmediler)(?![\p{L}\p{N}])/u';
    $devamFiyatDeseni = '/(?<![\p{L}\p{N}])(?:değmez|hak\s+etmiyor|boşa\s+gitti|yazık\s+oldu)(?![\p{L}\p{N}])/u';
    $beklentiAltiDeseni = '/(?<![\p{L}\p{N}])(?:beklentimin\s+(?:çok\s+)?altında|beklentimi\s+karşılamadı)(?![\p{L}\p{N}])/u';

    $cumleler = explode('|', $normalize);
    foreach ($cumleler as $cumle) {
        $cumle = trim($cumle);
        if ($cumle === '') {
            continue;
        }

        // "sadece", yüklem/sıfat sonrası karşıtlık bildiren "de/da" ve diğer bağlaçları/virgülleri ayraç türüyle işaretle.
        $isaretli = preg_replace('/(?<![\p{L}\p{N}])sadece(?![\p{L}\p{N}])/u', ' ##SADECE## ', $cumle) ?? $cumle;
        $isaretli = preg_replace('/(?<![\p{L}\p{N}])(geldi|oldu|bitti|yaptı|döndü|çıktı|kaldı|verdi|etti|aldı|durdu|güzel|iyi|hoş|rahat|hızlı|sağlam|kaliteli|uygun)\s+(?:de|da)(?![\p{L}\p{N}])/u', '$1 ##BAGLAC## ', $isaretli) ?? $isaretli;
        $isaretli = preg_replace($sozluk['baglac_deseni'], ' ##BAGLAC## ', $isaretli) ?? $isaretli;
        $isaretli = str_replace(',', ' ##VIRGUL## ', $isaretli);
        $tokenler = preg_split('/(##BAGLAC##|##VIRGUL##|##SADECE##)/u', $isaretli, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$cumle];

        $oncekiKat = [];
        $oncekiAyrac = 'baslangic';

        foreach ($tokenler as $token) {
            if ($token === '##BAGLAC##') {
                $oncekiAyrac = 'baglac';
                continue;
            }
            if ($token === '##VIRGUL##') {
                $oncekiAyrac = 'virgul';
                continue;
            }
            if ($token === '##SADECE##') {
                $oncekiAyrac = $oncekiAyrac === 'virgul' ? 'virgul_sadece' : 'sadece';
                continue;
            }

            $parca = trim($token);
            if ($parca === '') {
                continue;
            }

            // Şiddetli fiziksel / kullanılamazlık ifadelerini kontrol et (dar istisna).
            foreach (preg_match($onDesenler['agir_olumsuz_ifadeler'], $parca) ? $sozluk['agir_olumsuz_ifadeler'] : [] as $agirIfade) {
                if (preg_match(dokuAnalizDesen($agirIfade, false), $parca) === 1) {
                    $agirOlumsuzVar = true;
                }
            }

            $parca = baglamMetni($parca);
            // Deyim düzeltmesi: "kazık gibi sert" fiyat değil konfor/sertlik bildirir.
            $parca = preg_replace('/(?<![\p{L}\p{N}])kazık\s+gibi\s+sert(?![\p{L}\p{N}])/u', 'çok sert', $parca) ?? $parca;

            // 1) Kategori tespiti (her kategori kendi içinde uzun terimleri önce eşleştirip maskeler;
            // hizmet konularını niteleyen "kalite/kaliteli/kalitesiz" ürün kalitesi sayılmaz;
            // "ucuz duruyor/görünüyor" fiyat değil kalite bağlamındadır).
            $parcaKatMetni = dokuAnalizHizmetKalitesiMaskele($parca);
            $parcaKat = [];
            foreach ($sozluk['kategoriler'] as $kat => $terimler) {
                $katMaskeli = $parcaKatMetni;
                if ($kat === 'fiyat') {
                    $katMaskeli = preg_replace('/(?<![\p{L}\p{N}])ucuz\s+(?:duruyor|görünüyor|durmuş)(?![\p{L}\p{N}])/u', '             ', $katMaskeli) ?? $katMaskeli;
                }
                if (!preg_match($onDesenler['kat'][$kat], $katMaskeli)) continue;
                $bulundu = 0;
                foreach ($terimler as $terim) {
                    $desen = dokuAnalizDesen($terim, true);
                    $katMaskeli = dokuAnalizMaskele($katMaskeli, $desen, $bulundu);
                }
                if ($bulundu > 0) {
                    $parcaKat[] = $kat;
                }
            }
            // Açık başka konu yoksa "beklentimin altında / beklentimi karşılamadı" ürün kalitesi şikâyetidir.
            if ($parcaKat === [] && preg_match($beklentiAltiDeseni, $parca) === 1) {
                $parcaKat[] = 'kalite';
            }
            $parcaKat = array_values(array_unique($parcaKat));

            // 2) Duygu tespiti (uzun ifadeler önce; eşleşen alan maskelenir).
            $duyguMaskeli = $parca;
            $parcaOlumlu = 0;
            $parcaOlumsuz = 0;
            $neNeSikayetKat = [];

            // 20) Aldatıcı olumlu kalıpları ("memnun kaldım diyemem", "beğendim dersem yalan olur").
            $duyguMaskeli = preg_replace_callback(
                '/(?<![\p{L}\p{N}])(?:memnun\s+kaldım|memnunum|beğendim|tavsiye\s+ederim|iyi|güzel|rahat|kaliteli|hızlı|uygun)\s+(?:diyemem|diyemeyiz|dersem\s+yalan\s+olur|söyleyemem)(?![\p{L}\p{N}])/u',
                static function (array $eslesme) use (&$parcaOlumsuz): string {
                    $parcaOlumsuz++;
                    return str_repeat(' ', mb_strlen($eslesme[0], 'UTF-8'));
                },
                $duyguMaskeli
            ) ?? $duyguMaskeli;

            // 2a) "ne ... ne ..." ikili olumsuzlaması:
            // "ne kırık ne çizik" -> olumlu, "ne kargo hızlı ne montaj kaliteli" -> olumsuz + şikâyet.
            $duyguMaskeli = preg_replace_callback(
                '/(?<![\p{L}\p{N}])ne\s+(.+?)\s+ne\s+(.+?)(?=(?:\s+(?:vardı|var|yoktu|yok|idi|değil|değildi)\b)|$)/u',
                static function (array $eslesme) use ($sozluk, &$parcaOlumlu, &$parcaOlumsuz, &$neNeSikayetKat): string {
                    $altlar = [$eslesme[1], $eslesme[2]];
                    $bulgu = false;
                    foreach ($altlar as $alt) {
                        $altOlumsuz = 0;
                        $altOlumlu = 0;
                        $altMask = $alt;
                        foreach ($sozluk['olumsuz_kelimeler'] as $k) {
                            $altMask = dokuAnalizMaskele($altMask, dokuAnalizDesen($k, true), $altOlumsuz);
                        }
                        foreach ($sozluk['olumlu_kelimeler'] as $k) {
                            $altMask = dokuAnalizMaskele($altMask, dokuAnalizDesen($k, true), $altOlumlu);
                        }
                        if ($altOlumsuz > 0) {
                            // "ne kırık" -> olumlu
                            $parcaOlumlu += $altOlumsuz;
                            $bulgu = true;
                        }
                        if ($altOlumlu > 0) {
                            // "ne hızlı" -> olumsuz; bu alt parçadaki konular şikâyettir.
                            $parcaOlumsuz += $altOlumlu;
                            $bulgu = true;
                            $altKatMetni = dokuAnalizHizmetKalitesiMaskele($alt);
                            foreach ($sozluk['kategoriler'] as $kat => $terimler) {
                                $katSay = 0;
                                $katAlt = $altKatMetni;
                                foreach ($terimler as $terim) {
                                    $katAlt = dokuAnalizMaskele($katAlt, dokuAnalizDesen($terim, true), $katSay);
                                }
                                if ($katSay > 0) {
                                    $neNeSikayetKat[] = $kat;
                                }
                            }
                        }
                    }
                    return $bulgu ? str_repeat(' ', mb_strlen($eslesme[0], 'UTF-8')) : $eslesme[0];
                },
                $duyguMaskeli
            ) ?? $duyguMaskeli;

            foreach (preg_match($onDesenler['olumsuz_ifadeler'], $duyguMaskeli) ? $sozluk['olumsuz_ifadeler'] : [] as $ifade) {
                $duyguMaskeli = dokuAnalizMaskele($duyguMaskeli, dokuAnalizDesen($ifade, false), $parcaOlumsuz);
            }
            foreach (preg_match($onDesenler['olumlu_ifadeler'], $duyguMaskeli) ? $sozluk['olumlu_ifadeler'] : [] as $ifade) {
                $duyguMaskeli = dokuAnalizMaskele($duyguMaskeli, dokuAnalizDesen($ifade, false), $parcaOlumlu);
            }
            foreach (preg_match($onDesenler['notr_ifadeler'], $duyguMaskeli) ? $sozluk['notr_ifadeler'] : [] as $ifade) {
                $yokSay = 0;
                $duyguMaskeli = dokuAnalizMaskele($duyguMaskeli, dokuAnalizDesen($ifade, false), $yokSay);
            }

            // Zaman gecikme kalıbı (örn. "3 hafta sürdü", "bir ay bekledik").
            $gecikmeVar = 0;
            $duyguMaskeli = dokuAnalizMaskele($duyguMaskeli, $sozluk['zaman_gecikme_kalibi'], $gecikmeVar);
            $parcaOlumsuz += $gecikmeVar;

            // Dinamik olumsuzlama ("<kelime> değil(im/iz/di/miş)/sayılmaz").
            $duyguMaskeli = preg_replace_callback(
                '/(?<![\p{L}\p{N}])([\p{L}\p{N}]+)\s+(?:değil(?:im|iz|sin|di|dim|dik|miş|dir)?|sayılmaz(?:dı)?)(?![\p{L}\p{N}])/u',
                static function (array $eslesme) use ($sozluk, &$parcaOlumlu, &$parcaOlumsuz): string {
                    $kok = $eslesme[1];
                    if (in_array($kok, $sozluk['olumsuz_kelimeler'], true)) {
                        $parcaOlumlu++;
                        return str_repeat(' ', mb_strlen($eslesme[0], 'UTF-8'));
                    }
                    if (in_array($kok, $sozluk['olumlu_kelimeler'], true)) {
                        $parcaOlumsuz++;
                        return str_repeat(' ', mb_strlen($eslesme[0], 'UTF-8'));
                    }
                    return $eslesme[0];
                },
                $duyguMaskeli
            ) ?? $duyguMaskeli;

            // Dinamik kusur yokluğu ("<kusur/olumsuz_kelime> [1 kelime] yok(tu/tur/muş)?|çıkmadı|gelmedi|gelmiyor|olmadı|kalmadı") -> olumlu.
            // Soldan açgözlü eşleşmede "hiçbir çizik yoktu" gibi durumları kaçırmamak için
            // hem ilk kelimeyi hem de varsa ikinci kelimeyi kontrol eder.
            $kusurIsimleri = ['kusur', 'defo', 'hasar', 'leke', 'sorun', 'sıkıntı', 'problem', 'hata', 'çatlak', 'eksik', 'kırık', 'çizik', 'ses', 'boşluk'];
            $duyguMaskeli = preg_replace_callback(
                '/(?<![\p{L}\p{N}])([\p{L}\p{N}]+)(?:\s+([\p{L}\p{N}]+))?\s+(?:yok(?:tu|tur|muş)?|çıkmadı|gelmedi|gelmiyor|olmadı|kalmadı)(?![\p{L}\p{N}])/u',
                static function (array $eslesme) use ($sozluk, $kusurIsimleri, &$parcaOlumlu): string {
                    $kelime1 = $eslesme[1];
                    $kelime2 = $eslesme[2] ?? '';
                    $birinciKusur = in_array($kelime1, $kusurIsimleri, true) || in_array($kelime1, $sozluk['olumsuz_kelimeler'], true);
                    $ikinciKusur = $kelime2 !== '' && (in_array($kelime2, $kusurIsimleri, true) || in_array($kelime2, $sozluk['olumsuz_kelimeler'], true));
                    if ($birinciKusur || $ikinciKusur) {
                        $parcaOlumlu++;
                        return str_repeat(' ', mb_strlen($eslesme[0], 'UTF-8'));
                    }
                    return $eslesme[0];
                },
                $duyguMaskeli
            ) ?? $duyguMaskeli;

            // Tekil olumsuz kelimeler (kalitesiz -> kalite/kaliteli'den önce maskelenir).
            foreach (preg_match($onDesenler['olumsuz_kelimeler'], $duyguMaskeli) ? $sozluk['olumsuz_kelimeler'] : [] as $kelime) {
                $duyguMaskeli = dokuAnalizMaskele($duyguMaskeli, dokuAnalizDesen($kelime, true), $parcaOlumsuz);
            }
            // Tekil olumlu kelimeler.
            foreach (preg_match($onDesenler['olumlu_kelimeler'], $duyguMaskeli) ? $sozluk['olumlu_kelimeler'] : [] as $kelime) {
                $duyguMaskeli = dokuAnalizMaskele($duyguMaskeli, dokuAnalizDesen($kelime, true), $parcaOlumlu);
            }

            $baglam = baglamSikayeti($parca);
            if ($baglam !== null) {
                $parcaKat[] = $baglam;
                $parcaKat = array_values(array_unique($parcaKat));
                $parcaOlumsuz = max(1, $parcaOlumsuz);
                if ($baglam !== 'kalite') $neNeSikayetKat = [$baglam];
            }
            $toplamOlumlu += $parcaOlumlu;
            $toplamOlumsuz += $parcaOlumsuz;

            foreach ($parcaKat as $kat) {
                $kategoriler[] = $kat;
            }

            // Bu parçada olumsuzluk varsa, ilgili konular şikâyettir.
            if ($parcaOlumsuz > 0) {
                if ($neNeSikayetKat !== []) {
                    foreach ($neNeSikayetKat as $kat) {
                        $sikayetler[] = $kat;
                    }
                } elseif ($parcaKat !== []) {
                    foreach ($parcaKat as $kat) {
                        $sikayetler[] = $kat;
                    }
                } elseif (
                    in_array($oncekiAyrac, ['virgul', 'virgul_sadece', 'baglac'], true)
                    && count($oncekiKat) === 1
                ) {
                    $oncekiTek = $oncekiKat[0];
                    $devamTeslimat = $oncekiTek === 'kargo' || $oncekiTek === 'montaj';
                    if ($devamTeslimat && ($gecikmeVar > 0 || preg_match($devamTeslimatDeseni, $parca) === 1)) {
                        $sikayetler[] = $oncekiTek;
                    } elseif ($oncekiTek === 'musteri_hizmetleri' && preg_match($devamMusteriDeseni, $parca) === 1) {
                        $sikayetler[] = 'musteri_hizmetleri';
                    } elseif ($oncekiAyrac !== 'baglac' && $oncekiTek === 'fiyat' && preg_match($devamFiyatDeseni, $parca) === 1) {
                        $sikayetler[] = 'fiyat';
                    }
                }
            }

            if ($parcaKat !== []) {
                $oncekiKat = $parcaKat;
            }
        }
    }

    $kategoriler = array_values(array_unique($kategoriler));
    $sikayetler = array_values(array_intersect($kategoriler, array_unique($sikayetler)));

    if ($agirOlumsuzVar && $toplamOlumsuz > 0) {
        // Dar istisna: şiddetli fiziksel / kullanılamazlık ifadeleri hafif olumluyu bastırır.
        $duygu = 'olumsuz';
    } elseif ($toplamOlumlu > 0 && $toplamOlumsuz > 0) {
        $duygu = 'karisik';
    } elseif ($toplamOlumlu > 0) {
        $duygu = 'olumlu';
    } elseif ($toplamOlumsuz > 0) {
        $duygu = 'olumsuz';
    } else {
        $duygu = 'notr';
    }

    return [
        'duygu' => $duygu,
        'kategoriler' => $kategoriler,
        'sikayetler' => $sikayetler,
    ];
}

require_once __DIR__ . '/yargi.php';
require_once __DIR__ . '/dil.php';

/** Metni yargı bazında analiz eder. Dış veri sözleşmesi korunur. */
function yorumAnalizEt(string $yorum): array
{
    return dokuDilAnalizEt($yorum);
}

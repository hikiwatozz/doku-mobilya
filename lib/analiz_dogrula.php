<?php

declare(strict_types=1);

require_once __DIR__ . '/sabitler.php';
require_once __DIR__ . '/json_dogrula.php';

/**
 * Gerçek duygu analizi motorunu güvenli biçimde yükler ve yorumAnalizEt işlevini döndürür.
 * Motor dosyası yüklenirken herhangi bir çıktı üretirse hata fırlatır.
 *
 * @return callable(string):array{duygu:string,kategoriler:list<string>,sikayetler:list<string>}
 */
function analizMotorunuYukle(?string $motorYolu = null): callable
{
    $yol = $motorYolu ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'motor' . DIRECTORY_SEPARATOR . 'duygu_analizi.php');

    if (!is_file($yol)) {
        throw new RuntimeException(
            'Duygu analizi motoru bulunamadı (motor/duygu_analizi.php). Analiz modülü olmadan işlem durduruldu.'
        );
    }

    if (!function_exists('yorumAnalizEt')) {
        ob_start();
        try {
            require_once $yol;
        } finally {
            $cikti = ob_get_clean();
        }

        if ($cikti !== false && $cikti !== '') {
            throw new RuntimeException('Duygu analizi motoru yüklenirken beklenmeyen çıktı üretti.');
        }
    }

    if (!function_exists('yorumAnalizEt')) {
        throw new RuntimeException(
            'Duygu analizi motorunda yorumAnalizEt(string $yorum): array fonksiyonu tanımlı değil.'
        );
    }

    return static function (string $yorum): array {
        return yorumAnalizEt($yorum);
    };
}

/**
 * Analiz motoru çıktısını ortak sözleşmeye göre doğrular.
 *
 * @return array{duygu:string,kategoriler:list<string>,sikayetler:list<string>}
 */
function analizSonucunuDogrula(mixed $sonuc, string $etiket = 'Analiz sonucu'): array
{
    if (!is_array($sonuc) || ($sonuc !== [] && array_is_list($sonuc))) {
        throw new RuntimeException("$etiket bir ilişkisel dizi olmalıdır.");
    }

    anahtarlariDogrula($sonuc, ['duygu', 'kategoriler', 'sikayetler'], $etiket);

    if (!is_string($sonuc['duygu']) || !in_array($sonuc['duygu'], DOKU_DUYGULAR, true)) {
        throw new RuntimeException("$etiket içindeki 'duygu' değeri geçersiz.");
    }

    $kategoriler = konuDizisiniDogrula($sonuc['kategoriler'], "$etiket 'kategoriler'");
    $sikayetler = konuDizisiniDogrula($sonuc['sikayetler'], "$etiket 'sikayetler'");

    $kategoriHaritasi = array_flip($kategoriler);
    foreach ($sikayetler as $sikayet) {
        if (!isset($kategoriHaritasi[$sikayet])) {
            throw new RuntimeException("$etiket içinde şikâyet konusu '$sikayet', kategoriler içinde yer almıyor.");
        }
    }

    return [
        'duygu' => $sonuc['duygu'],
        'kategoriler' => $kategoriler,
        'sikayetler' => $sikayetler,
    ];
}

/**
 * @return list<string>
 */
function konuDizisiniDogrula(mixed $dizi, string $etiket): array
{
    if (!is_array($dizi) || !array_is_list($dizi)) {
        throw new RuntimeException("$etiket bir liste dizisi olmalıdır.");
    }

    $sonuc = [];
    $gorulen = [];
    foreach ($dizi as $konu) {
        if (!is_string($konu) || !in_array($konu, DOKU_KONULAR, true)) {
            throw new RuntimeException("$etiket içinde geçersiz konu sabiti bulundu.");
        }
        if (isset($gorulen[$konu])) {
            throw new RuntimeException("$etiket içinde tekrarlanan konu bulundu: $konu.");
        }
        $gorulen[$konu] = true;
        $sonuc[] = $konu;
    }

    return $sonuc;
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/sabitler.php';

/**
 * Bir JSON dosyasını UTF-8 ve BOM'suz olacak şekilde okuyup çözer.
 *
 * @return mixed
 */
function jsonDosyasiOku(string $dosyaYolu): mixed
{
    if (!is_file($dosyaYolu)) {
        throw new RuntimeException('JSON dosyası bulunamadı: ' . basename($dosyaYolu));
    }

    $icerik = @file_get_contents($dosyaYolu);
    if ($icerik === false) {
        throw new RuntimeException('JSON dosyası okunamadı: ' . basename($dosyaYolu));
    }

    if (str_starts_with($icerik, "\xEF\xBB\xBF")) {
        throw new RuntimeException('JSON dosyasında UTF-8 BOM kullanılamaz: ' . basename($dosyaYolu));
    }

    if (function_exists('mb_check_encoding') && !mb_check_encoding($icerik, 'UTF-8')) {
        throw new RuntimeException('JSON dosyası geçerli UTF-8 değil: ' . basename($dosyaYolu));
    }

    try {
        return json_decode($icerik, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        throw new RuntimeException(
            'JSON sözdizimi hatalı (' . basename($dosyaYolu) . '): ' . $e->getMessage()
        );
    }
}

/**
 * @param array<mixed> $veri
 * @param list<string> $beklenenAnahtarlar
 */
function anahtarlariDogrula(array $veri, array $beklenenAnahtarlar, string $etiket): void
{
    $mevcut = array_keys($veri);
    sort($mevcut);
    $beklenen = $beklenenAnahtarlar;
    sort($beklenen);

    if ($mevcut !== $beklenen) {
        throw new RuntimeException(
            sprintf(
                '%s alanları sözleşmeye uymuyor (beklenen: %s).',
                $etiket,
                implode(', ', $beklenenAnahtarlar)
            )
        );
    }
}

/**
 * @return array{ad:string,slogan:string,tanitim:string}
 */
function firmaVerisiniDogrula(mixed $veri): array
{
    if (!is_array($veri) || ($veri !== [] && array_is_list($veri))) {
        throw new RuntimeException('firma.json tek bir JSON nesnesi olmalıdır.');
    }

    anahtarlariDogrula($veri, ['ad', 'slogan', 'tanitim'], 'firma.json');

    foreach (['ad', 'slogan', 'tanitim'] as $alan) {
        if (!is_string($veri[$alan]) || trim($veri[$alan]) === '') {
            throw new RuntimeException("firma.json içindeki '$alan' alanı boş olmayan metin olmalıdır.");
        }
    }

    return [
        'ad' => trim($veri['ad']),
        'slogan' => trim($veri['slogan']),
        'tanitim' => trim($veri['tanitim']),
    ];
}

/**
 * @param int|null $beklenenAdet Varsayılan olarak üretim sözleşmesi (12). Testlerde farklı sayı verilebilir.
 * @param bool $siraVeKategoriKontrolu Üretimde true; küçük test verisinde false verilebilir.
 * @return list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}>
 */
function urunVerisiniDogrula(
    mixed $veri,
    ?int $beklenenAdet = DOKU_URUN_ADEDI,
    bool $siraVeKategoriKontrolu = true
): array {
    if (!is_array($veri) || !array_is_list($veri)) {
        throw new RuntimeException('urunler.json bir JSON dizisi olmalıdır.');
    }

    if ($beklenenAdet !== null && count($veri) !== $beklenenAdet) {
        throw new RuntimeException(
            sprintf('urunler.json tam olarak %d kayıt içermelidir (bulunan: %d).', $beklenenAdet, count($veri))
        );
    }

    $sonuc = [];
    $gorulenIdler = [];
    $ipucuDesenleri = [
        1 => '/koltuk|koltuğ/iu',
        4 => '/yatak|yatağ/iu',
        7 => '/yemek\s+masa/iu',
        10 => '/çalışma\s+masa/iu',
    ];

    foreach ($veri as $indeks => $kayit) {
        $etiket = 'urunler.json[' . $indeks . ']';
        if (!is_array($kayit) || array_is_list($kayit)) {
            throw new RuntimeException("$etiket bir JSON nesnesi olmalıdır.");
        }

        anahtarlariDogrula($kayit, ['id', 'ad', 'kategori', 'fiyat', 'aciklama'], $etiket);

        if (!is_int($kayit['id']) || $kayit['id'] < 1) {
            throw new RuntimeException("$etiket içindeki 'id' pozitif tam sayı olmalıdır.");
        }
        $id = $kayit['id'];

        if ($beklenenAdet !== null && $id > $beklenenAdet) {
            throw new RuntimeException("$etiket içindeki 'id' 1-$beklenenAdet aralığında olmalıdır.");
        }

        if (isset($gorulenIdler[$id])) {
            throw new RuntimeException("urunler.json içinde tekrarlanan ürün ID: $id.");
        }
        $gorulenIdler[$id] = true;

        foreach (['ad', 'kategori', 'aciklama'] as $alan) {
            if (!is_string($kayit[$alan]) || trim($kayit[$alan]) === '') {
                throw new RuntimeException("$etiket içindeki '$alan' alanı boş olmayan metin olmalıdır.");
            }
        }

        if (!is_int($kayit['fiyat']) || $kayit['fiyat'] <= 0) {
            throw new RuntimeException("$etiket içindeki 'fiyat' pozitif tam sayı (TL) olmalıdır.");
        }

        $ad = trim($kayit['ad']);
        $kategori = trim($kayit['kategori']);
        $aciklama = trim($kayit['aciklama']);

        if (metinUzunlugu($ad) > 120) {
            throw new RuntimeException("$etiket içindeki 'ad' alanı en fazla 120 karakter olabilir.");
        }

        if (metinUzunlugu($kategori) > 60) {
            throw new RuntimeException("$etiket içindeki 'kategori' alanı en fazla 60 karakter olabilir.");
        }

        if ($siraVeKategoriKontrolu) {
            $beklenenKategori = DOKU_URUN_KATEGORI_GRUPLARI[$id] ?? null;
            if ($beklenenKategori !== null && $kategori !== $beklenenKategori) {
                throw new RuntimeException(
                    "$etiket (ID $id) için beklenen kategori '$beklenenKategori', bulunan '$kategori'."
                );
            }

            if (isset($ipucuDesenleri[$id]) && !preg_match($ipucuDesenleri[$id], $ad)) {
                $ipucu = DOKU_ILK_URUN_IPUCLARI[$id] ?? '';
                throw new RuntimeException(
                    "$etiket (ID $id) ürün adı sözleşmedeki ilk ürün kuralına uymuyor (beklenen: $ipucu)."
                );
            }
        }

        $sonuc[] = [
            'id' => $id,
            'ad' => $ad,
            'kategori' => $kategori,
            'fiyat' => $kayit['fiyat'],
            'aciklama' => $aciklama,
        ];
    }

    if ($beklenenAdet !== null && $siraVeKategoriKontrolu) {
        $idler = array_column($sonuc, 'id');
        if ($idler !== range(1, $beklenenAdet)) {
            throw new RuntimeException(
                sprintf('urunler.json ID sırası sabit 1-%d olmalıdır.', $beklenenAdet)
            );
        }
    }

    return $sonuc;
}

/**
 * @param list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}> $urunler
 * @param int|null $beklenenAdet Varsayılan olarak üretim sözleşmesi (3000). Testlerde farklı sayı verilebilir.
 * @return list<array{id:int,urun_id:int,isim:string,yorum:string,puan:int}>
 */
function yorumVerisiniDogrula(
    mixed $veri,
    array $urunler,
    ?int $beklenenAdet = DOKU_YORUM_ADEDI
): array {
    if (!is_array($veri) || !array_is_list($veri)) {
        throw new RuntimeException('yorumlar.json bir JSON dizisi olmalıdır.');
    }

    if ($beklenenAdet !== null && count($veri) !== $beklenenAdet) {
        throw new RuntimeException(
            sprintf('yorumlar.json tam olarak %d kayıt içermelidir (bulunan: %d).', $beklenenAdet, count($veri))
        );
    }

    $gecerliUrunIdler = [];
    foreach ($urunler as $urun) {
        $gecerliUrunIdler[$urun['id']] = true;
    }

    $sonuc = [];
    $gorulenIdler = [];

    foreach ($veri as $indeks => $kayit) {
        $etiket = 'yorumlar.json[' . $indeks . ']';
        if (!is_array($kayit) || array_is_list($kayit)) {
            throw new RuntimeException("$etiket bir JSON nesnesi olmalıdır.");
        }

        anahtarlariDogrula($kayit, ['id', 'urun_id', 'isim', 'yorum', 'puan'], $etiket);

        if (!is_int($kayit['id']) || $kayit['id'] < 1) {
            throw new RuntimeException("$etiket içindeki 'id' pozitif tam sayı olmalıdır.");
        }
        $id = $kayit['id'];

        if ($beklenenAdet !== null && $id > $beklenenAdet) {
            throw new RuntimeException("$etiket içindeki 'id' 1-$beklenenAdet aralığında olmalıdır.");
        }

        if (isset($gorulenIdler[$id])) {
            throw new RuntimeException("yorumlar.json içinde tekrarlanan yorum ID: $id.");
        }
        $gorulenIdler[$id] = true;

        if (!is_int($kayit['urun_id']) || !isset($gecerliUrunIdler[$kayit['urun_id']])) {
            throw new RuntimeException("$etiket içindeki 'urun_id' geçerli bir ürüne karşılık gelmiyor.");
        }

        if (!is_string($kayit['isim'])) {
            throw new RuntimeException("$etiket içindeki 'isim' alanı metin olmalıdır.");
        }
        $isim = trim($kayit['isim']);
        $isimUzunluk = metinUzunlugu($isim);
        if ($isimUzunluk < DOKU_ISIM_MIN || $isimUzunluk > DOKU_ISIM_MAX) {
            throw new RuntimeException(
                sprintf('%s içindeki isim %d-%d karakter olmalıdır.', $etiket, DOKU_ISIM_MIN, DOKU_ISIM_MAX)
            );
        }

        if (!is_string($kayit['yorum'])) {
            throw new RuntimeException("$etiket içindeki 'yorum' alanı metin olmalıdır.");
        }
        $yorum = trim($kayit['yorum']);
        $yorumUzunluk = metinUzunlugu($yorum);
        if ($yorumUzunluk < DOKU_YORUM_MIN || $yorumUzunluk > DOKU_YORUM_MAX) {
            throw new RuntimeException(
                sprintf('%s içindeki yorum %d-%d karakter olmalıdır.', $etiket, DOKU_YORUM_MIN, DOKU_YORUM_MAX)
            );
        }

        if (!is_int($kayit['puan']) || $kayit['puan'] < DOKU_PUAN_MIN || $kayit['puan'] > DOKU_PUAN_MAX) {
            throw new RuntimeException("$etiket içindeki 'puan' 1-5 aralığında tam sayı olmalıdır.");
        }

        $sonuc[] = [
            'id' => $id,
            'urun_id' => $kayit['urun_id'],
            'isim' => $isim,
            'yorum' => $yorum,
            'puan' => $kayit['puan'],
        ];
    }

    return $sonuc;
}

/**
 * Üç JSON dosyasını okur ve birlikte doğrular.
 *
 * @return array{
 *   firma:array{ad:string,slogan:string,tanitim:string},
 *   urunler:list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}>,
 *   yorumlar:list<array{id:int,urun_id:int,isim:string,yorum:string,puan:int}>
 * }
 */
function ucJsonDosyasiniYukleVeDogrula(
    string $dataDizini,
    ?int $beklenenUrunAdedi = DOKU_URUN_ADEDI,
    ?int $beklenenYorumAdedi = DOKU_YORUM_ADEDI,
    bool $siraVeKategoriKontrolu = true
): array {
    $dizin = rtrim($dataDizini, '/\\');

    $firma = firmaVerisiniDogrula(jsonDosyasiOku($dizin . DIRECTORY_SEPARATOR . 'firma.json'));
    $urunler = urunVerisiniDogrula(
        jsonDosyasiOku($dizin . DIRECTORY_SEPARATOR . 'urunler.json'),
        $beklenenUrunAdedi,
        $siraVeKategoriKontrolu
    );
    $yorumlar = yorumVerisiniDogrula(
        jsonDosyasiOku($dizin . DIRECTORY_SEPARATOR . 'yorumlar.json'),
        $urunler,
        $beklenenYorumAdedi
    );

    return [
        'firma' => $firma,
        'urunler' => $urunler,
        'yorumlar' => $yorumlar,
    ];
}

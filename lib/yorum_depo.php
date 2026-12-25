<?php

declare(strict_types=1);

require_once __DIR__ . '/sabitler.php';

/**
 * JSON sütunlarını PHP dizisine çevirir ve sayısal alanları tam sayıya dönüştürür.
 *
 * @param array<string, mixed> $satir
 * @return array{
 *   id:int,
 *   urun_id:int,
 *   urun_adi:string,
 *   isim:string,
 *   yorum:string,
 *   puan:int,
 *   duygu:string,
 *   kategoriler:list<string>,
 *   sikayetler:list<string>,
 *   tarih:string
 * }
 */
function yorumSatiriCoz(array $satir): array
{
    $kategoriler = jsonListeCoz($satir['kategoriler'] ?? '[]');
    $sikayetler = jsonListeCoz($satir['sikayetler'] ?? '[]');

    return [
        'id' => (int) ($satir['id'] ?? 0),
        'urun_id' => (int) ($satir['urun_id'] ?? 0),
        'urun_adi' => (string) ($satir['urun_adi'] ?? ''),
        'isim' => (string) ($satir['isim'] ?? ''),
        'yorum' => (string) ($satir['yorum'] ?? ''),
        'puan' => (int) ($satir['puan'] ?? 0),
        'duygu' => (string) ($satir['duygu'] ?? ''),
        'kategoriler' => $kategoriler,
        'sikayetler' => $sikayetler,
        'tarih' => (string) ($satir['tarih'] ?? ''),
    ];
}

/**
 * @return list<string>
 */
function jsonListeCoz(mixed $deger): array
{
    if (is_array($deger)) {
        $cozulen = $deger;
    } elseif (is_string($deger) && $deger !== '') {
        $cozulen = json_decode($deger, true);
    } else {
        return [];
    }

    if (!is_array($cozulen)) {
        return [];
    }

    $sonuc = [];
    $gorulen = [];
    foreach ($cozulen as $oge) {
        if (is_string($oge) && in_array($oge, DOKU_KONULAR, true) && !isset($gorulen[$oge])) {
            $gorulen[$oge] = true;
            $sonuc[] = $oge;
        }
    }

    return $sonuc;
}

/**
 * Sözleşmeye uygun filtre nesnesini üretir (yalnız q, duygu, konu anahtarları).
 *
 * @param array<string, mixed> $girdi
 * @return array{q:string,duygu:string,konu:string}
 */
function filtreNormalizeEt(array $girdi): array
{
    $q = isset($girdi['q']) && is_scalar($girdi['q']) ? trim((string) $girdi['q']) : '';
    if (metinUzunlugu($q) > 100) {
        $q = function_exists('mb_substr') ? mb_substr($q, 0, 100, 'UTF-8') : substr($q, 0, 100);
    }

    $duyguHam = isset($girdi['duygu']) && is_scalar($girdi['duygu']) ? trim((string) $girdi['duygu']) : '';
    $duygu = in_array($duyguHam, DOKU_DUYGULAR, true) ? $duyguHam : '';

    $konuHam = isset($girdi['konu']) && is_scalar($girdi['konu']) ? trim((string) $girdi['konu']) : '';
    $konu = in_array($konuHam, DOKU_KONULAR, true) ? $konuHam : '';

    return [
        'q' => $q,
        'duygu' => $duygu,
        'konu' => $konu,
    ];
}

/**
 * LIKE aramasında özel karakterleri güvenli biçimde kaçırır (ESCAPE '!').
 */
function likeDeseniHazirla(string $arama): string
{
    $kacirilan = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $arama);
    return '%' . $kacirilan . '%';
}

/**
 * Sıfır sonuçta sayfa=1 ve toplam_sayfa=1 döndüren sayfalama hesabı.
 *
 * @return array{sayfa:int,toplam_sayfa:int,offset:int}
 */
function sayfaHesapla(int $toplam, int $istenenSayfa, int $sayfaBoyutu = DOKU_LISTE_SAYFA_BOYUTU): array
{
    $boyut = max(1, $sayfaBoyutu);
    if ($toplam <= 0) {
        return [
            'sayfa' => 1,
            'toplam_sayfa' => 1,
            'offset' => 0,
        ];
    }

    $toplamSayfa = (int) ceil($toplam / $boyut);
    $sayfa = max(1, min($istenenSayfa, $toplamSayfa));

    return [
        'sayfa' => $sayfa,
        'toplam_sayfa' => $toplamSayfa,
        'offset' => ($sayfa - 1) * $boyut,
    ];
}

/**
 * Kaydedilmiş analiz satırlarından panel özetini tek geçişte hesaplar.
 * Her konu bir yorumda en fazla bir kez sayılır; karışık yorumlar da şikâyet üretir.
 *
 * @param iterable<array<string, mixed>> $satirlar
 * @return array{
 *   toplam:int,
 *   duygular:array{olumlu:int,olumsuz:int,notr:int,karisik:int},
 *   sikayetler:array{kargo:int,kalite:int,montaj:int,fiyat:int,musteri_hizmetleri:int,konfor:int}
 * }
 */
function analizOzetiHesapla(iterable $satirlar): array
{
    $duygular = [];
    foreach (DOKU_DUYGULAR as $duygu) {
        $duygular[$duygu] = 0;
    }

    $sikayetler = [];
    foreach (DOKU_KONULAR as $konu) {
        $sikayetler[$konu] = 0;
    }

    $toplam = 0;
    foreach ($satirlar as $satir) {
        $toplam++;

        $duygu = (string) ($satir['duygu'] ?? '');
        if (array_key_exists($duygu, $duygular)) {
            $duygular[$duygu]++;
        }

        // jsonListeCoz aynı yorum içindeki tekrarları zaten temizler.
        $yorumSikayetleri = jsonListeCoz($satir['sikayetler'] ?? '[]');
        foreach ($yorumSikayetleri as $konu) {
            if (array_key_exists($konu, $sikayetler)) {
                $sikayetler[$konu]++;
            }
        }
    }

    return [
        'toplam' => $toplam,
        'duygular' => $duygular,
        'sikayetler' => $sikayetler,
    ];
}

/**
 * @return list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}>
 */
function urunleriGetir(PDO $pdo): array
{
    $satirlar = $pdo->query(
        'SELECT id, ad, kategori, fiyat, aciklama
         FROM urunler
         ORDER BY id ASC'
    )->fetchAll();

    $sonuc = [];
    foreach ($satirlar as $satir) {
        $sonuc[] = [
            'id' => (int) $satir['id'],
            'ad' => (string) $satir['ad'],
            'kategori' => (string) $satir['kategori'],
            'fiyat' => (int) $satir['fiyat'],
            'aciklama' => (string) $satir['aciklama'],
        ];
    }

    return $sonuc;
}

/**
 * Ana sayfa için en yeni yorumları (ID azalan) ürün adıyla birlikte getirir.
 *
 * @return list<array{
 *   id:int,urun_id:int,urun_adi:string,isim:string,yorum:string,puan:int,
 *   duygu:string,kategoriler:list<string>,sikayetler:list<string>,tarih:string
 * }>
 */
function sonYorumlariGetir(PDO $pdo, int $limit = DOKU_ANASAYFA_YORUM_LIMIT): array
{
    $stmt = $pdo->prepare(
        'SELECT y.id, y.urun_id, u.ad AS urun_adi, y.isim, y.yorum, y.puan,
                y.duygu, y.kategoriler, y.sikayetler, y.tarih
         FROM yorumlar y
         INNER JOIN urunler u ON u.id = y.urun_id
         ORDER BY y.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
    $stmt->execute();

    $sonuc = [];
    foreach ($stmt->fetchAll() as $satir) {
        $sonuc[] = yorumSatiriCoz($satir);
    }

    return $sonuc;
}

/**
 * Filtreli ve sayfalı yorum listesini döndürür.
 * Konu filtresi tüm bahsedilen konuları (kategoriler) tarar ve sayfalama öncesinde uygulanır.
 *
 * @param array<string, mixed> $hamFiltre
 * @return array{
 *   yorumlar:list<array{
 *     id:int,urun_id:int,urun_adi:string,isim:string,yorum:string,puan:int,
 *     duygu:string,kategoriler:list<string>,sikayetler:list<string>,tarih:string
 *   }>,
 *   filtre:array{q:string,duygu:string,konu:string},
 *   sayfa:int,
 *   toplam_sayfa:int,
 *   toplam:int
 * }
 */
function yorumlariListele(
    PDO $pdo,
    array $hamFiltre,
    int $istenenSayfa = 1,
    int $sayfaBoyutu = DOKU_LISTE_SAYFA_BOYUTU
): array {
    $filtre = filtreNormalizeEt($hamFiltre);
    $kosullar = [];
    $parametreler = [];

    if ($filtre['q'] !== '') {
        $kosullar[] = "(y.isim LIKE :q_isim ESCAPE '!' OR y.yorum LIKE :q_yorum ESCAPE '!' OR u.ad LIKE :q_urun ESCAPE '!')";
        $desen = likeDeseniHazirla($filtre['q']);
        $parametreler[':q_isim'] = $desen;
        $parametreler[':q_yorum'] = $desen;
        $parametreler[':q_urun'] = $desen;
    }

    if ($filtre['duygu'] !== '') {
        $kosullar[] = 'y.duygu = :duygu';
        $parametreler[':duygu'] = $filtre['duygu'];
    }

    if ($filtre['konu'] !== '') {
        $kosullar[] = 'JSON_VALID(y.kategoriler) AND JSON_CONTAINS(y.kategoriler, :konu_json)';
        $parametreler[':konu_json'] = json_encode($filtre['konu'], JSON_THROW_ON_ERROR);
    }

    $where = $kosullar === [] ? '' : (' WHERE ' . implode(' AND ', $kosullar));

    $sayimSql = 'SELECT COUNT(*) FROM yorumlar y INNER JOIN urunler u ON u.id = y.urun_id' . $where;
    $sayimStmt = $pdo->prepare($sayimSql);
    $sayimStmt->execute($parametreler);
    $toplam = (int) $sayimStmt->fetchColumn();

    $sayfalama = sayfaHesapla($toplam, $istenenSayfa, $sayfaBoyutu);
    if ($toplam === 0) {
        return [
            'yorumlar' => [],
            'filtre' => $filtre,
            'sayfa' => 1,
            'toplam_sayfa' => 1,
            'toplam' => 0,
        ];
    }

    $listeSql = 'SELECT y.id, y.urun_id, u.ad AS urun_adi, y.isim, y.yorum, y.puan,
                        y.duygu, y.kategoriler, y.sikayetler, y.tarih
                 FROM yorumlar y
                 INNER JOIN urunler u ON u.id = y.urun_id'
        . $where
        . ' ORDER BY y.id DESC LIMIT :limit OFFSET :offset';

    $listeStmt = $pdo->prepare($listeSql);
    foreach ($parametreler as $anahtar => $deger) {
        $listeStmt->bindValue($anahtar, $deger, PDO::PARAM_STR);
    }
    $listeStmt->bindValue(':limit', max(1, $sayfaBoyutu), PDO::PARAM_INT);
    $listeStmt->bindValue(':offset', $sayfalama['offset'], PDO::PARAM_INT);
    $listeStmt->execute();

    $yorumlar = [];
    foreach ($listeStmt->fetchAll() as $satir) {
        $yorumlar[] = yorumSatiriCoz($satir);
    }

    return [
        'yorumlar' => $yorumlar,
        'filtre' => $filtre,
        'sayfa' => $sayfalama['sayfa'],
        'toplam_sayfa' => $sayfalama['toplam_sayfa'],
        'toplam' => $toplam,
    ];
}

/**
 * Kaydedilmiş analiz sonuçlarını tek geçişte sayarak panel verisini üretir.
 *
 * @return array{
 *   toplam:int,
 *   duygular:array{olumlu:int,olumsuz:int,notr:int,karisik:int},
 *   sikayetler:array{kargo:int,kalite:int,montaj:int,fiyat:int,musteri_hizmetleri:int,konfor:int}
 * }
 */
function analizOzetiGetir(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT duygu, sikayetler FROM yorumlar');
    $satirUreteci = (static function (PDOStatement $s): Generator {
        while (($satir = $s->fetch(PDO::FETCH_ASSOC)) !== false) {
            yield $satir;
        }
    })($stmt);

    return analizOzetiHesapla($satirUreteci);
}

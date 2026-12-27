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

/** Liste ve panel için yalnız geçerli ürün ve puan değerlerini kabul eder. */
function urunPuanFiltresiNormalizeEt(array $girdi): array
{
    $sayi = static function (mixed $deger, int $ust): string {
        if (!is_scalar($deger) || !ctype_digit((string) $deger)) return '';
        $n = (int) $deger;
        return $n >= 1 && $n <= $ust ? (string) $n : '';
    };
    return [
        'urun' => $sayi($girdi['urun'] ?? '', DOKU_URUN_ADEDI),
        'puan' => $sayi($girdi['puan'] ?? '', DOKU_PUAN_MAX),
    ];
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
const GORUNUR = 'COALESCE((SELECT i.gizli FROM yorum_islemleri i WHERE i.yorum_id=y.id ORDER BY i.id DESC LIMIT 1),0)=0';

function sonYorumlariGetir(PDO $pdo, int $limit = DOKU_ANASAYFA_YORUM_LIMIT): array
{
    $stmt = $pdo->prepare(
        'SELECT y.id, y.urun_id, u.ad AS urun_adi, y.isim, y.yorum, y.puan,
                y.duygu, y.kategoriler, y.sikayetler, y.tarih
         FROM yorumlar y
         INNER JOIN urunler u ON u.id = y.urun_id
         WHERE ' . GORUNUR . '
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
    int $sayfaBoyutu = DOKU_LISTE_SAYFA_BOYUTU,
    ?int $urunId = null
): array {
    $filtre = filtreNormalizeEt($hamFiltre) + urunPuanFiltresiNormalizeEt($hamFiltre);
    $kosullar = [GORUNUR];
    $parametreler = [];
    if ($urunId !== null) {
        $kosullar[] = 'y.urun_id = :uid';
        $parametreler[':uid'] = $urunId;
    }
    if ($urunId === null && $filtre['urun'] !== '') {
        $kosullar[] = 'y.urun_id = :filtre_urun';
        $parametreler[':filtre_urun'] = (int) $filtre['urun'];
    }
    if ($filtre['puan'] !== '') {
        $kosullar[] = 'y.puan = :puan';
        $parametreler[':puan'] = (int) $filtre['puan'];
    }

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
    $stmt = $pdo->query('SELECT duygu, sikayetler FROM yorumlar y WHERE ' . GORUNUR);
    $satirUreteci = (static function (PDOStatement $s): Generator {
        while (($satir = $s->fetch(PDO::FETCH_ASSOC)) !== false) {
            yield $satir;
        }
    })($stmt);

    return analizOzetiHesapla($satirUreteci);
}

/** Görünür yorumların ürün bazlı puan ortalamasını tek sorguda getirir. */
function urunPuanOzetleriniGetir(PDO $pdo): array
{
    $sorgu = $pdo->query('SELECT y.urun_id, COUNT(*) AS adet, AVG(y.puan) AS ortalama
        FROM yorumlar y WHERE ' . GORUNUR . ' GROUP BY y.urun_id');
    $sonuc = [];
    foreach ($sorgu as $satir) {
        $sonuc[(int)$satir['urun_id']] = ['adet' => (int)$satir['adet'], 'ortalama' => (float)$satir['ortalama']];
    }
    return $sonuc;
}

/** Kaydedilmiş analizleri bir kez okuyarak panelin tüm ölçülerini hesaplar. */
function panelOzetiniHesapla(iterable $satirlar, array $urunler, ?int $urunId = null): array
{
    $duygular = array_fill_keys(DOKU_DUYGULAR, 0);
    $sikayetler = array_fill_keys(DOKU_KONULAR, 0);
    $urunOzetleri = [];
    foreach ($urunler as $urun) {
        $urunOzetleri[(int)$urun['id']] = $urun + ['adet' => 0, 'puan_toplami' => 0, 'sikayetli' => 0];
    }
    $toplam = $puanToplami = 0;
    foreach ($satirlar as $satir) {
        $id = (int)$satir['urun_id'];
        if ($urunId !== null && $id !== $urunId) continue;
        $toplam++;
        $puanToplami += (int)$satir['puan'];
        if (isset($duygular[$satir['duygu']])) $duygular[$satir['duygu']]++;
        $konular = jsonListeCoz($satir['sikayetler'] ?? []);
        foreach ($konular as $konu) $sikayetler[$konu]++;
        if (isset($urunOzetleri[$id])) {
            $urunOzetleri[$id]['adet']++;
            $urunOzetleri[$id]['puan_toplami'] += (int)$satir['puan'];
            if ($konular !== []) $urunOzetleri[$id]['sikayetli']++;
        }
    }
    foreach ($urunOzetleri as &$urun) {
        $urun['ortalama'] = $urun['adet'] ? $urun['puan_toplami'] / $urun['adet'] : 0;
    }
    unset($urun);
    $sikayetSirasi = $sikayetler;
    arsort($sikayetSirasi, SORT_NUMERIC);
    $siralanan = array_values(array_filter($urunOzetleri, static fn($u) => $u['adet'] > 0));
    $sikayetSirasiUrun = $siralanan;
    usort($sikayetSirasiUrun, static fn($a, $b) => ($b['sikayetli'] <=> $a['sikayetli']) ?: ($a['id'] <=> $b['id']));
    usort($siralanan, static fn($a, $b) => ($b['ortalama'] <=> $a['ortalama']) ?: ($b['adet'] <=> $a['adet']) ?: ($a['id'] <=> $b['id']));
    return [
        'toplam' => $toplam, 'ortalama' => $toplam ? $puanToplami / $toplam : 0,
        'duygular' => $duygular, 'sikayetler' => $sikayetSirasi,
        'sikayet_sirasi' => array_slice(array_values(array_filter($sikayetSirasiUrun, static fn($u) => $u['sikayetli'] > 0)), 0, 5),
        'puan_sirasi' => array_slice($siralanan, 0, 5), 'urunler' => $urunler, 'secili_urun' => $urunId,
    ];
}

function panelOzetiniGetir(PDO $pdo, ?int $urunId): array
{
    $urunler = urunleriGetir($pdo);
    $sql = 'SELECT y.urun_id, y.puan, y.duygu, y.sikayetler FROM yorumlar y WHERE ' . GORUNUR;
    if ($urunId !== null) $sql .= ' AND y.urun_id = :id';
    $stmt = $pdo->prepare($sql);
    if ($urunId !== null) $stmt->bindValue(':id', $urunId, PDO::PARAM_INT);
    $stmt->execute();
    $satirlar = (static function () use ($stmt): Generator {
        while (($satir = $stmt->fetch(PDO::FETCH_ASSOC)) !== false) yield $satir;
    })();
    return panelOzetiniHesapla($satirlar, $urunler, $urunId);
}

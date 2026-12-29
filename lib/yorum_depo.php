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

const DOKU_YORUM_SIRALAMALARI = [
    '' => 'y.tarih DESC, y.id DESC',
    'eski' => 'y.tarih ASC, y.id ASC',
    'puan_yuksek' => 'y.puan DESC, y.tarih DESC, y.id DESC',
    'puan_dusuk' => 'y.puan ASC, y.tarih DESC, y.id DESC',
];
const DOKU_PANEL_FILTRE_ALANLARI = ['urun', 'urun_kategori', 'duygu', 'puan', 'sikayet'];

/** İki sayfada ortak olan filtreleri kanonik GET değerlerine dönüştürür. */
function kayitliYorumFiltreleri(array $girdi): array
{
    $kategori = $girdi['urun_kategori'] ?? null;
    $sikayet = $girdi['sikayet'] ?? null;
    $siralama = $girdi['sirala'] ?? null;
    return filtreNormalizeEt($girdi) + urunPuanFiltresiNormalizeEt($girdi) + [
        'urun_kategori' => is_string($kategori) && in_array($kategori, DOKU_URUN_KATEGORI_GRUPLARI, true) ? $kategori : '',
        'sikayet' => is_string($sikayet) && in_array($sikayet, DOKU_KONULAR, true) ? $sikayet : '',
        'sikayetli' => ($girdi['sikayetli'] ?? '') === '1' ? '1' : '',
        'sirala' => is_string($siralama) && isset(DOKU_YORUM_SIRALAMALARI[$siralama]) ? $siralama : '',
    ];
}

function panelYorumFiltreleri(array $girdi): array
{
    return kayitliYorumFiltreleri(array_intersect_key($girdi, array_flip(DOKU_PANEL_FILTRE_ALANLARI)));
}

/** Yalnız sabit sütun adlarıyla çağrılır. Geçersiz geçmiş JSON, boş liste sayılır. */
function yorumJsonDizisiSql(string $sutun): string
{
    return "CASE WHEN JSON_VALID($sutun) THEN
        CASE WHEN JSON_TYPE($sutun) = 'ARRAY' THEN $sutun ELSE '[]' END ELSE '[]' END";
}

/** Bilinen en az bir şikâyet etiketi, 10B toplamlarıyla aynı anlamdadır. */
function yorumSikayetKanitiSql(): string
{
    $liste = yorumJsonDizisiSql('y.sikayetler');
    $kosullar = array_map(static fn(string $kod): string =>
        "JSON_CONTAINS($liste, '" . json_encode($kod, JSON_THROW_ON_ERROR) . "')", DOKU_KONULAR);
    return '(' . implode(' OR ', $kosullar) . ')';
}

/** Panel ve yorum listesinin görünürlük ve kapsam koşullarını tek yerde tutar. */
function yorumFiltreKosullari(array $filtre, ?int $urunId = null): array
{
    $kosullar = [GORUNUR];
    $parametreler = [];
    $alanlar = ['urun' => 'y.urun_id', 'puan' => 'y.puan', 'duygu' => 'y.duygu', 'urun_kategori' => 'u.kategori'];
    if ($urunId !== null) {
        $filtre['urun'] = $urunId;
    }
    foreach ($alanlar as $alan => $sutun) {
        if ($filtre[$alan] !== '') {
            $kosullar[] = "$sutun = :$alan";
            $parametreler[$alan] = $filtre[$alan];
        }
    }
    if ($filtre['q'] !== '') {
        $kosullar[] = "(y.isim LIKE :q_isim ESCAPE '!' OR y.yorum LIKE :q_yorum ESCAPE '!' OR u.ad LIKE :q_urun ESCAPE '!')";
        $desen = likeDeseniHazirla($filtre['q']);
        $parametreler += ['q_isim' => $desen, 'q_yorum' => $desen, 'q_urun' => $desen];
    }
    foreach (['konu' => 'y.kategoriler', 'sikayet' => 'y.sikayetler'] as $alan => $sutun) {
        if ($filtre[$alan] !== '') {
            $kosullar[] = 'JSON_CONTAINS(' . yorumJsonDizisiSql($sutun) . ", :$alan)";
            $parametreler[$alan] = json_encode($filtre[$alan], JSON_THROW_ON_ERROR);
        }
    }
    if ($filtre['sikayetli'] === '1' && $filtre['sikayet'] === '') {
        $kosullar[] = yorumSikayetKanitiSql();
    }
    return [$kosullar, $parametreler];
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
    $filtre = kayitliYorumFiltreleri($hamFiltre);
    [$kosullar, $parametreler] = yorumFiltreKosullari($filtre, $urunId);
    $where = ' WHERE ' . implode(' AND ', $kosullar);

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

    $siralama = $urunId !== null && $filtre['sirala'] === ''
        ? 'y.id DESC' : DOKU_YORUM_SIRALAMALARI[$filtre['sirala']];
    $listeSql = 'SELECT y.id, y.urun_id, u.ad AS urun_adi, y.isim, y.yorum, y.puan,
                        y.duygu, y.kategoriler, y.sikayetler, y.tarih
                 FROM yorumlar y
                 INNER JOIN urunler u ON u.id = y.urun_id'
        . $where
        . ' ORDER BY ' . $siralama . ' LIMIT :limit OFFSET :offset';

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

/** SQL ve mevcut satır tabanlı çağıranlar için ortak ürün özeti. */
function panelUrunOlculeri(): array
{
    return [
        'adet' => 0, 'puan_toplami' => 0, 'sikayetli' => 0,
        'duygular' => array_fill_keys(DOKU_DUYGULAR, 0),
        'sikayetler' => array_fill_keys(DOKU_KONULAR, 0),
    ];
}

function panelOzetiniHesapla(iterable $satirlar, array $urunler, ?int $urunId = null): array
{
    $olculer = [];
    foreach ($satirlar as $satir) {
        $id = (int) $satir['urun_id'];
        if ($urunId !== null && $id !== $urunId) {
            continue;
        }
        $olculer[$id] ??= panelUrunOlculeri();
        $olcu = &$olculer[$id];
        $olcu['adet']++;
        $olcu['puan_toplami'] += (int) $satir['puan'];
        if (isset($olcu['duygular'][$satir['duygu']])) {
            $olcu['duygular'][$satir['duygu']]++;
        }
        $konular = jsonListeCoz($satir['sikayetler'] ?? []);
        $olcu['sikayetli'] += (int) ($konular !== []);
        foreach ($konular as $konu) {
            $olcu['sikayetler'][$konu]++;
        }
        unset($olcu);
    }
    return panelOlculeriniBirlestir($olculer, $urunler, $urunId);
}

function panelOlculeriniBirlestir(array $olculer, array $urunler, ?int $urunId): array
{
    $genel = panelUrunOlculeri();
    foreach ($olculer as $olcu) {
        foreach (['adet', 'puan_toplami', 'sikayetli'] as $alan) {
            $genel[$alan] += $olcu[$alan];
        }
        foreach (['duygular', 'sikayetler'] as $alan) {
            foreach ($olcu[$alan] as $kod => $adet) {
                $genel[$alan][$kod] += $adet;
            }
        }
    }

    $siralanan = [];
    foreach ($urunler as $urun) {
        $olcu = $olculer[$urun['id']] ?? null;
        if ($olcu !== null && $olcu['adet'] > 0) {
            $siralanan[] = $urun + $olcu + ['ortalama' => $olcu['puan_toplami'] / $olcu['adet']];
        }
    }
    $sikayetSirasi = array_values(array_filter($siralanan, static fn(array $u): bool => $u['sikayetli'] > 0));
    usort($sikayetSirasi, static fn(array $a, array $b): int => ($b['sikayetli'] <=> $a['sikayetli']) ?: ($a['id'] <=> $b['id']));
    usort($siralanan, static fn(array $a, array $b): int =>
        ($b['puan_toplami'] * $a['adet'] <=> $a['puan_toplami'] * $b['adet'])
        ?: ($b['adet'] <=> $a['adet']) ?: ($a['id'] <=> $b['id']));
    arsort($genel['sikayetler'], SORT_NUMERIC);
    return [
        'toplam' => $genel['adet'], 'ortalama' => $genel['adet'] ? $genel['puan_toplami'] / $genel['adet'] : 0,
        'duygular' => $genel['duygular'], 'sikayetler' => $genel['sikayetler'], 'sikayetli' => $genel['sikayetli'],
        'sikayet_sirasi' => array_slice($sikayetSirasi, 0, 5),
        'puan_sirasi' => array_slice($siralanan, 0, 5), 'urunler' => $urunler, 'secili_urun' => $urunId,
    ];
}

/** PHP'ye yorum satırları yerine en fazla ürün sayısı kadar toplulaştırılmış satır taşır. */
function panelUrunOlculeriniGetir(PDO $pdo, array $filtre, array $karsilastirma = []): array
{
    [$kosullar, $parametreler] = yorumFiltreKosullari($filtre);
    if ($karsilastirma !== []) {
        $yerler = [];
        foreach ($karsilastirma as $i => $id) {
            $yerler[] = ':karsilastir_' . $i;
            $parametreler['karsilastir_' . $i] = $id;
        }
        $kosullar[] = 'y.urun_id IN (' . implode(', ', $yerler) . ')';
    }

    $sikayetSutunu = yorumJsonDizisiSql('y.sikayetler');
    $icAlanlar = $sikayetAlanlari = $disAlanlar = [];
    foreach (DOKU_KONULAR as $kod) {
        $alan = 's_' . $kod;
        $icAlanlar[] = "JSON_CONTAINS($sikayetSutunu, :$alan) AS $alan";
        $parametreler[$alan] = json_encode($kod, JSON_THROW_ON_ERROR);
        $sikayetAlanlari[] = $alan;
        $disAlanlar[] = "SUM($alan) AS $alan";
    }
    foreach (DOKU_DUYGULAR as $kod) {
        $disAlanlar[] = "SUM(duygu = :d_$kod) AS d_$kod";
        $parametreler['d_' . $kod] = $kod;
    }
    $disAlanlar[] = 'SUM(' . implode(' OR ', $sikayetAlanlari) . ') AS sikayetli';
    $sql = 'SELECT urun_id, COUNT(*) AS adet, SUM(puan) AS puan_toplami, ' . implode(', ', $disAlanlar)
        . ' FROM (SELECT y.urun_id,y.puan,y.duygu,' . implode(', ', $icAlanlar)
        . ' FROM yorumlar y JOIN urunler u ON u.id=y.urun_id WHERE ' . implode(' AND ', $kosullar)
        . ') AS kapsam GROUP BY urun_id';
    $sorgu = $pdo->prepare($sql);
    $sorgu->execute($parametreler);

    $olculer = [];
    while ($satir = $sorgu->fetch(PDO::FETCH_ASSOC)) {
        $olcu = ['adet' => (int) $satir['adet'], 'puan_toplami' => (int) $satir['puan_toplami'],
            'sikayetli' => (int) $satir['sikayetli'], 'duygular' => [], 'sikayetler' => []];
        foreach (DOKU_DUYGULAR as $kod) {
            $olcu['duygular'][$kod] = (int) $satir['d_' . $kod];
        }
        foreach (DOKU_KONULAR as $kod) {
            $olcu['sikayetler'][$kod] = (int) $satir['s_' . $kod];
        }
        $olculer[(int) $satir['urun_id']] = $olcu;
    }
    return $olculer;
}

function panelOzetiniGetir(PDO $pdo, ?int $urunId, array $girdi = []): array
{
    $filtre = panelYorumFiltreleri($girdi);
    if ($urunId !== null) {
        $filtre['urun'] = (string) $urunId;
    }
    $urunler = urunleriGetir($pdo);
    $karsilastirma = panelKarsilastirmaSecimi($girdi['karsilastir'] ?? null, array_column($urunler, 'id'));
    $olculer = panelUrunOlculeriniGetir($pdo, $filtre);
    $sonuc = panelOlculeriniBirlestir($olculer, $urunler, $filtre['urun'] !== '' ? (int) $filtre['urun'] : null);
    $sonuc['filtre'] = array_intersect_key($filtre, array_flip(DOKU_PANEL_FILTRE_ALANLARI));
    $sonuc['karsilastirma_secimi'] = $karsilastirma;
    $sonuc['karsilastirma'] = [];
    if (count($karsilastirma) >= 2) {
        $filtre['urun'] = '';
        $olculer = panelUrunOlculeriniGetir($pdo, $filtre, $karsilastirma);
        $urunHaritasi = array_column($urunler, null, 'id');
        foreach ($karsilastirma as $id) {
            $sonuc['karsilastirma'][] = $urunHaritasi[$id] + ($olculer[$id] ?? panelUrunOlculeri());
        }
    }
    return $sonuc;
}

function panelKarsilastirmaSecimi(mixed $ham, array $gecerliUrunler): array
{
    if (!is_array($ham)) {
        return [];
    }
    $secim = [];
    foreach ($ham as $deger) {
        if (!(is_string($deger) || is_int($deger)) || !ctype_digit((string) $deger)) {
            continue;
        }
        $id = (int) $deger;
        if (in_array($id, $gecerliUrunler, true) && !in_array($id, $secim, true)) {
            $secim[] = $id;
            if (count($secim) === 3) {
                break;
            }
        }
    }
    return $secim;
}

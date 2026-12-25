<?php

declare(strict_types=1);

require_once __DIR__ . '/sabitler.php';
require_once __DIR__ . '/json_dogrula.php';
require_once __DIR__ . '/analiz_dogrula.php';

/**
 * İçe aktarılacak tüm veriyi doğrulayıp analiz sonuçlarıyla birlikte bellek içinde hazırlar.
 * Veritabanına dokunmadan önce çalıştırılır; hata varsa hiçbir kayıt yazılmaz.
 *
 * @param callable(string):array<string,mixed>|null $analizFn
 * @return array{
 *   firma:array{ad:string,slogan:string,tanitim:string},
 *   urunler:list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}>,
 *   yorumlar:list<array{id:int,urun_id:int,isim:string,yorum:string,puan:int,duygu:string,kategoriler:list<string>,sikayetler:list<string>}>
 * }
 */
function importVerisiniHazirla(
    string $dataDizini,
    ?callable $analizFn = null,
    ?int $beklenenUrunAdedi = DOKU_URUN_ADEDI,
    ?int $beklenenYorumAdedi = DOKU_YORUM_ADEDI,
    bool $siraVeKategoriKontrolu = true
): array {
    $motor = $analizFn ?? analizMotorunuYukle();
    $dogrulanan = ucJsonDosyasiniYukleVeDogrula(
        $dataDizini,
        $beklenenUrunAdedi,
        $beklenenYorumAdedi,
        $siraVeKategoriKontrolu
    );

    $hazirYorumlar = [];
    foreach ($dogrulanan['yorumlar'] as $yorum) {
        $analiz = analizSonucunuDogrula(
            $motor($yorum['yorum']),
            'Yorum ID ' . $yorum['id'] . ' analizi'
        );

        $hazirYorumlar[] = [
            'id' => $yorum['id'],
            'urun_id' => $yorum['urun_id'],
            'isim' => $yorum['isim'],
            'yorum' => $yorum['yorum'],
            'puan' => $yorum['puan'],
            'duygu' => $analiz['duygu'],
            'kategoriler' => $analiz['kategoriler'],
            'sikayetler' => $analiz['sikayetler'],
        ];
    }

    return [
        'firma' => $dogrulanan['firma'],
        'urunler' => $dogrulanan['urunler'],
        'yorumlar' => $hazirYorumlar,
    ];
}

/**
 * Mevcut veritabanı kayıtlarının içe aktarılacak veriyle birebir aynı olup olmadığını denetler.
 *
 * @param array{
 *   urunler:list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}>,
 *   yorumlar:list<array{id:int,urun_id:int,isim:string,yorum:string,puan:int,duygu:string,kategoriler:list<string>,sikayetler:list<string>}>
 * } $hazir
 */
function mevcutVeriAyniMi(PDO $pdo, array $hazir): bool
{
    $mevcutUrunler = $pdo->query('SELECT id, ad, kategori, fiyat, aciklama FROM urunler ORDER BY id ASC')->fetchAll();
    if (count($mevcutUrunler) !== count($hazir['urunler'])) {
        return false;
    }

    $beklenenUrunler = $hazir['urunler'];
    usort($beklenenUrunler, static fn(array $a, array $b): int => $a['id'] <=> $b['id']);

    foreach ($beklenenUrunler as $i => $beklenen) {
        $mevcut = $mevcutUrunler[$i];
        if (
            (int) $mevcut['id'] !== $beklenen['id']
            || (string) $mevcut['ad'] !== $beklenen['ad']
            || (string) $mevcut['kategori'] !== $beklenen['kategori']
            || (int) $mevcut['fiyat'] !== $beklenen['fiyat']
            || (string) $mevcut['aciklama'] !== $beklenen['aciklama']
        ) {
            return false;
        }
    }

    $maksImportId = 0;
    $beklenenYorumHaritasi = [];
    foreach ($hazir['yorumlar'] as $yorum) {
        if ($yorum['id'] > $maksImportId) {
            $maksImportId = $yorum['id'];
        }
        $beklenenYorumHaritasi[$yorum['id']] = $yorum;
    }

    $stmt = $pdo->prepare(
        'SELECT id, urun_id, isim, yorum, puan, duygu, kategoriler, sikayetler
         FROM yorumlar
         WHERE id <= :maks_id
         ORDER BY id ASC'
    );
    $stmt->execute([':maks_id' => $maksImportId]);
    $mevcutYorumlar = $stmt->fetchAll();

    if (count($mevcutYorumlar) !== count($beklenenYorumHaritasi)) {
        return false;
    }

    foreach ($mevcutYorumlar as $mevcut) {
        $id = (int) $mevcut['id'];
        if (!isset($beklenenYorumHaritasi[$id])) {
            return false;
        }

        $beklenen = $beklenenYorumHaritasi[$id];
        $mevcutKat = json_decode((string) $mevcut['kategoriler'], true);
        $mevcutSik = json_decode((string) $mevcut['sikayetler'], true);
        if (!is_array($mevcutKat) || !is_array($mevcutSik)) {
            return false;
        }

        sort($mevcutKat);
        sort($mevcutSik);
        $beklenenKat = $beklenen['kategoriler'];
        $beklenenSik = $beklenen['sikayetler'];
        sort($beklenenKat);
        sort($beklenenSik);

        if (
            (int) $mevcut['urun_id'] !== $beklenen['urun_id']
            || (string) $mevcut['isim'] !== $beklenen['isim']
            || (string) $mevcut['yorum'] !== $beklenen['yorum']
            || (int) $mevcut['puan'] !== $beklenen['puan']
            || (string) $mevcut['duygu'] !== $beklenen['duygu']
            || $mevcutKat !== $beklenenKat
            || $mevcutSik !== $beklenenSik
        ) {
            return false;
        }
    }

    return true;
}

/**
 * Önceden doğrulanıp analiz edilmiş veriyi boş veritabanına tek transaction içinde aktarır.
 * Tablolar doluysa sessizce yazmaz veya üzerine yazmaz.
 *
 * @param array{
 *   firma:array{ad:string,slogan:string,tanitim:string},
 *   urunler:list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}>,
 *   yorumlar:list<array{id:int,urun_id:int,isim:string,yorum:string,puan:int,duygu:string,kategoriler:list<string>,sikayetler:list<string>}>
 * } $hazir
 * @return array{durum:string,urun_sayisi:int,yorum_sayisi:int,mesaj:string}
 */
function hazirVeriyiIceAktar(PDO $pdo, array $hazir): array
{
    // Tablo doluluk kontrolü (çoğaltmayı ve ezilmeyi önler).
    $urunSayisi = (int) $pdo->query('SELECT COUNT(*) FROM urunler')->fetchColumn();
    $yorumSayisi = (int) $pdo->query('SELECT COUNT(*) FROM yorumlar')->fetchColumn();

    if ($urunSayisi > 0 || $yorumSayisi > 0) {
        if (mevcutVeriAyniMi($pdo, $hazir)) {
            return [
                'durum' => 'atlandi_ayni',
                'urun_sayisi' => $urunSayisi,
                'yorum_sayisi' => $yorumSayisi,
                'mesaj' => 'Aynı veri zaten yüklü; mevcut kayıtlar korundu ve çoğaltma yapılmadı.',
            ];
        }

        throw new RuntimeException(
            sprintf(
                'Tablolar boş değil (urunler: %d, yorumlar: %d) ve mevcut veri içe aktarılmak istenen veriyle uyuşmuyor. Üzerine yazılmadı.',
                $urunSayisi,
                $yorumSayisi
            )
        );
    }

    // Önce ürünleri, sonra analiz edilen yorumları tek transaction ile yaz.
    $pdo->beginTransaction();
    try {
        $urunStmt = $pdo->prepare(
            'INSERT INTO urunler (id, ad, kategori, fiyat, aciklama)
             VALUES (:id, :ad, :kategori, :fiyat, :aciklama)'
        );

        foreach ($hazir['urunler'] as $urun) {
            $urunStmt->execute([
                ':id' => $urun['id'],
                ':ad' => $urun['ad'],
                ':kategori' => $urun['kategori'],
                ':fiyat' => $urun['fiyat'],
                ':aciklama' => $urun['aciklama'],
            ]);
        }

        $yorumStmt = $pdo->prepare(
            'INSERT INTO yorumlar (id, urun_id, isim, yorum, puan, duygu, kategoriler, sikayetler)
             VALUES (:id, :urun_id, :isim, :yorum, :puan, :duygu, :kategoriler, :sikayetler)'
        );

        foreach ($hazir['yorumlar'] as $yorum) {
            $yorumStmt->execute([
                ':id' => $yorum['id'],
                ':urun_id' => $yorum['urun_id'],
                ':isim' => $yorum['isim'],
                ':yorum' => $yorum['yorum'],
                ':puan' => $yorum['puan'],
                ':duygu' => $yorum['duygu'],
                ':kategoriler' => json_encode($yorum['kategoriler'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ':sikayetler' => json_encode($yorum['sikayetler'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw new RuntimeException('İçe aktarma sırasında hata oluştu ve işlem geri alındı.', 0, $e);
    }

    $eklenenUrun = count($hazir['urunler']);
    $eklenenYorum = count($hazir['yorumlar']);

    return [
        'durum' => 'aktarildi',
        'urun_sayisi' => $eklenenUrun,
        'yorum_sayisi' => $eklenenYorum,
        'mesaj' => sprintf('%d ürün ve %d yorum başarıyla içe aktarıldı.', $eklenenUrun, $eklenenYorum),
    ];
}

/**
 * Doğrulanmış ve analiz edilmiş veriyi boş veritabanına tek transaction içinde aktarır.
 * Tablolar doluysa sessizce yazmaz veya üzerine yazmaz.
 *
 * @param callable(string):array<string,mixed>|null $analizFn
 * @return array{durum:string,urun_sayisi:int,yorum_sayisi:int,mesaj:string}
 */
function verileriIceAktar(
    PDO $pdo,
    string $dataDizini,
    ?callable $analizFn = null,
    ?int $beklenenUrunAdedi = DOKU_URUN_ADEDI,
    ?int $beklenenYorumAdedi = DOKU_YORUM_ADEDI,
    bool $siraVeKategoriKontrolu = true
): array {
    // 1. Önce üç JSON'u ve analiz motorunu doğrula; hata varsa DB'ye hiç dokunma.
    $hazir = importVerisiniHazirla(
        $dataDizini,
        $analizFn,
        $beklenenUrunAdedi,
        $beklenenYorumAdedi,
        $siraVeKategoriKontrolu
    );

    return hazirVeriyiIceAktar($pdo, $hazir);
}

<?php

declare(strict_types=1);

require_once __DIR__ . '/bert_analiz.php';
require_once __DIR__ . '/yorum_depo.php';

function yorumAnalizAlanlariniCoz(array $satir): array
{
    return analizSonucunuDogrula([
        'duygu' => $satir['duygu'],
        'kategoriler' => json_decode($satir['kategoriler'], false, 8, JSON_THROW_ON_ERROR),
        'sikayetler' => json_decode($satir['sikayetler'], false, 8, JSON_THROW_ON_ERROR),
    ]);
}

function yorumAnalizImzasi(array $analiz, int $revizyon): string
{
    return hash('sha256', json_encode([$analiz, $revizyon], JSON_THROW_ON_ERROR));
}

function yonetimAnalizDuzenle(PDO $pdo, int $id, string $imza, ?array $yeni, ?string $gerekce): void
{
    $pdo->beginTransaction();
    try {
        $oku = $pdo->prepare('SELECT duygu,kategoriler,sikayetler FROM yorumlar WHERE id=? FOR UPDATE');
        $oku->execute([$id]);
        $yorum = $oku->fetch(PDO::FETCH_ASSOC);
        if (!$yorum) {
            throw new DomainException('Yorum bulunamadı.');
        }
        // Tüm yazanlar önce yorum satırını kilitler.
        $duzeltmeOku = $pdo->prepare(
            'SELECT orijinal_sonuc,aktif,revizyon FROM yorum_analiz_duzeltmeleri WHERE yorum_id=? FOR UPDATE'
        );
        $duzeltmeOku->execute([$id]);
        $duzeltme = $duzeltmeOku->fetch(PDO::FETCH_ASSOC);
        $mevcut = yorumAnalizAlanlariniCoz($yorum);
        if (!hash_equals(yorumAnalizImzasi($mevcut, (int) ($duzeltme['revizyon'] ?? 0)), $imza)) {
            throw new DomainException('Analiz değişmiş. Güncel bilgileri kontrol edip tekrar deneyin.');
        }

        if ($yeni === null) {
            if (empty($duzeltme['aktif'])) {
                throw new DomainException('Geri alınacak etkin düzeltme yok.');
            }
            $yeni = analizSonucunuDogrula(json_decode($duzeltme['orijinal_sonuc'], true, 8, JSON_THROW_ON_ERROR));
            $pdo->prepare('UPDATE yorum_analiz_duzeltmeleri SET aktif=0,revizyon=revizyon+1 WHERE yorum_id=?')->execute([$id]);
        } else {
            $yeni = analizSonucunuDogrula($yeni);
            if ($duzeltme) {
                $pdo->prepare('UPDATE yorum_analiz_duzeltmeleri
                    SET aktif=1,revizyon=revizyon+1,duzeltme_tarihi=UTC_TIMESTAMP(6),gerekce=? WHERE yorum_id=?')
                    ->execute([$gerekce, $id]);
            } else {
                $otomatikOku = $pdo->prepare('SELECT otomatik_sonuc FROM yorum_analiz_kayitlari WHERE yorum_id=?');
                $otomatikOku->execute([$id]);
                $orijinal = $otomatikOku->fetchColumn() ?: json_encode($mevcut, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                $pdo->prepare('INSERT INTO yorum_analiz_duzeltmeleri
                    (yorum_id,orijinal_sonuc,aktif,revizyon,duzeltme_tarihi,gerekce) VALUES (?,?,1,1,UTC_TIMESTAMP(6),?)')
                    ->execute([$id, $orijinal, $gerekce]);
            }
        }

        $pdo->prepare('UPDATE yorumlar SET duygu=?,kategoriler=?,sikayetler=? WHERE id=?')->execute([
            $yeni['duygu'], json_encode($yeni['kategoriler'], JSON_THROW_ON_ERROR),
            json_encode($yeni['sikayetler'], JSON_THROW_ON_ERROR), $id,
        ]);
        $pdo->commit();
    } catch (Throwable $hata) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $hata;
    }
}

function yonetimAnalizFormunuOku(array $post): array
{
    try {
        $analiz = analizSonucunuDogrula([
            'duygu' => $post['duygu'] ?? null,
            'kategoriler' => $post['kategoriler'] ?? [],
            'sikayetler' => $post['sikayetler'] ?? [],
        ]);
    } catch (RuntimeException) {
        throw new DomainException('Geçerli duygu ve konuları seçin. Her şikâyet aynı zamanda konu olmalıdır.');
    }

    $gerekce = $post['gerekce'] ?? '';
    if (!is_string($gerekce) || preg_match('//u', $gerekce) !== 1 || metinUzunlugu($gerekce) > 240) {
        throw new DomainException('Gerekçe en fazla 240 karakter olabilir.');
    }
    return [$analiz, trim($gerekce) !== '' ? trim($gerekce) : null];
}

function yonetimAnalizDurumu(PDO $pdo): array
{
    $ozet = $pdo->query("SELECT COUNT(*) AS toplam, COUNT(CASE WHEN k.motor='berturk_8b_int8' THEN 1 END) AS bert,
        COUNT(CASE WHEN k.motor='php_7b2' THEN 1 END) AS php,
        AVG(k.sure_ms) AS ortalama_ms,
        MAX(CASE WHEN k.motor='berturk_8b_int8' THEN k.analiz_tarihi END) AS son_bert
        FROM yorumlar y LEFT JOIN yorum_analiz_kayitlari k ON k.yorum_id=y.id")->fetch(PDO::FETCH_ASSOC);
    $ozet['son_ms'] = $pdo->query('SELECT sure_ms FROM yorum_analiz_kayitlari ORDER BY analiz_tarihi DESC,yorum_id DESC LIMIT 1')
        ->fetchColumn();
    $ozet['duzeltilen'] = $pdo->query('SELECT COUNT(*) FROM yorum_analiz_duzeltmeleri WHERE aktif=1')->fetchColumn();
    $sonHata = $pdo->query('SELECT analiz_tarihi AS tarih,hata_kodu FROM yorum_analiz_kayitlari
        WHERE hata_kodu IS NOT NULL ORDER BY analiz_tarihi DESC,yorum_id DESC LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: null;
    $gunluk = analizSonTeknikOlay();
    $ozet['son_hata'] = $gunluk !== null && ($sonHata === null || $gunluk['tarih'] >= $sonHata['tarih']) ? $gunluk : $sonHata;
    $ozet['bilinmeyen'] = (int) $ozet['toplam'] - (int) $ozet['bert'] - (int) $ozet['php'];
    return $ozet;
}

function yonetimAnalizListesi(PDO $pdo, ?int $id, int $istenenSayfa, bool $inceleme = false): array
{
    $kaynak = ' FROM yorumlar y JOIN urunler u ON u.id=y.urun_id
        LEFT JOIN yorum_analiz_duzeltmeleri d ON d.yorum_id=y.id';
    $kosullar = [];
    if ($inceleme) {
        $kosullar[] = GORUNUR;
        $kosullar[] = 'COALESCE(d.aktif,0)=0';
        $kosullar[] = "((y.puan >= 4 AND y.duygu='olumsuz')
            OR (y.duygu='olumlu' AND (y.puan <= 2 OR " . yorumSikayetKanitiSql() . ')))';
    }
    if ($id !== null) {
        $kosullar[] = 'y.id=?';
    }
    $where = $kosullar ? ' WHERE ' . implode(' AND ', $kosullar) : '';

    $sayfa = $sayfalar = 1;
    $sinir = '';
    if ($id === null) {
        $toplam = (int) $pdo->query('SELECT COUNT(*)' . $kaynak . $where)->fetchColumn();
        $sayfalar = max(1, (int) ceil($toplam / 25));
        $sayfa = max(1, min($istenenSayfa, $sayfalar));
        $sinir = ' ORDER BY y.id DESC LIMIT 25 OFFSET ' . (($sayfa - 1) * 25);
    }
    $sql = 'SELECT y.id,y.isim,y.yorum,y.puan,y.tarih,u.ad,(' . GORUNUR . ') AS aktif,y.duygu,y.kategoriler,y.sikayetler,
            d.aktif AS manuel,d.revizyon,d.duzeltme_tarihi,d.gerekce' . $kaynak . $where . $sinir;
    $sorgu = $pdo->prepare($sql);
    $sorgu->execute($id === null ? [] : [$id]);
    $liste = $sorgu->fetchAll(PDO::FETCH_ASSOC);
    if ($inceleme) {
        foreach ($liste as &$satir) {
            $nedenler = [];
            if ($satir['duygu'] === 'olumsuz') {
                $nedenler[] = 'Yüksek yıldız puanı ve olumsuz duygu';
            } else {
                if ((int) $satir['puan'] <= 2) {
                    $nedenler[] = 'Düşük yıldız puanı ve olumlu duygu';
                }
                if (jsonListeCoz($satir['sikayetler'])) {
                    $nedenler[] = 'Olumlu duygu ve kayıtlı şikâyet';
                }
            }
            $satir['inceleme_nedenleri'] = $nedenler;
        }
        unset($satir);
    }
    return ['liste' => $liste, 'sayfa' => $sayfa, 'sayfalar' => $sayfalar];
}

function yonetimAnalizVerisiniAktar(PDO $pdo): array
{
    $sorgu = $pdo->query('SELECT y.id,y.yorum,y.duygu,y.kategoriler,y.sikayetler,d.orijinal_sonuc,d.duzeltme_tarihi
        FROM yorum_analiz_duzeltmeleri d JOIN yorumlar y ON y.id=d.yorum_id
        WHERE d.aktif=1 AND ' . GORUNUR . ' ORDER BY y.id');
    $kayitlar = [];
    while ($satir = $sorgu->fetch(PDO::FETCH_ASSOC)) {
        $kayitlar[] = [
            'yorum_id' => (int) $satir['id'], 'metin' => $satir['yorum'],
            'orijinal_tahmin' => analizSonucunuDogrula(json_decode($satir['orijinal_sonuc'], true, 8, JSON_THROW_ON_ERROR)),
            ...yorumAnalizAlanlariniCoz($satir),
            'duzeltme_tarihi_utc' => $satir['duzeltme_tarihi'], 'etiket_kaynagi' => 'yonetici',
        ];
    }
    return ['format_surumu' => 1, 'yorumlar' => $kayitlar];
}

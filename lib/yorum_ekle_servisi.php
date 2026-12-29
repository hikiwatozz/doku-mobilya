<?php

declare(strict_types=1);

require_once __DIR__ . '/sabitler.php';
require_once __DIR__ . '/bert_analiz.php';

const DOKU_TEKRAR_PENCERE_SN = 60;

/**
 * Aynı ürün, isim ve yorum için normalize edilmiş tekrar imzası üretir.
 * Küçük/büyük harf ve ardışık boşluk farkları aynı yorum sayılır.
 */
function yorumTekrarImzasi(int $urunId, string $isim, string $yorum): string
{
    $normIsim = preg_replace('/\s+/u', ' ', trim($isim)) ?? trim($isim);
    $normYorum = preg_replace('/\s+/u', ' ', trim($yorum)) ?? trim($yorum);

    $anahtar = $urunId . '|' . kucukHarf($normIsim) . '|' . kucukHarf($normYorum);
    return hash('sha256', $anahtar);
}

/**
 * Süresi dolmuş tekrar kayıtlarını temizler ve aynı imzanın yakın zamanda gönderilip gönderilmediğini denetler.
 * Yalnızca aynı yorumun tekrarını engeller; farklı yorumlar hemen kabul edilir.
 *
 * @param array<string, mixed> $oturum
 */
function tekrarYorumMu(
    array &$oturum,
    string $imza,
    int $simdi,
    int $pencereSn = DOKU_TEKRAR_PENCERE_SN
): bool {
    $kayitlar = $oturum['son_yorum_imzalari'] ?? [];
    if (!is_array($kayitlar)) {
        $kayitlar = [];
    }

    $guncel = [];
    foreach ($kayitlar as $anahtar => $zaman) {
        if (is_string($anahtar) && is_int($zaman) && ($simdi - $zaman) < $pencereSn) {
            $guncel[$anahtar] = $zaman;
        }
    }
    $oturum['son_yorum_imzalari'] = $guncel;

    return isset($guncel[$imza]);
}

/**
 * Başarılı kayıttan sonra tekrar imzasını oturuma yazar.
 *
 * @param array<string, mixed> $oturum
 */
function tekrarImzasiKaydet(
    array &$oturum,
    string $imza,
    int $simdi,
    int $pencereSn = DOKU_TEKRAR_PENCERE_SN
): void {
    tekrarYorumMu($oturum, $imza, $simdi, $pencereSn);
    if (!isset($oturum['son_yorum_imzalari']) || !is_array($oturum['son_yorum_imzalari'])) {
        $oturum['son_yorum_imzalari'] = [];
    }
    $oturum['son_yorum_imzalari'][$imza] = $simdi;
}

/**
 * Oturumdaki CSRF anahtarını zamanlama saldırısına dayanıklı şekilde doğrular.
 *
 * @param array<string, mixed> $oturum
 */
function csrfTokenDogrula(array $oturum, mixed $gelenToken): bool
{
    $beklenen = $oturum['csrf'] ?? null;
    if (!is_string($beklenen) || $beklenen === '' || !is_string($gelenToken) || $gelenToken === '') {
        return false;
    }

    return hash_equals($beklenen, $gelenToken);
}

/**
 * POST form verisini ürün varlık kontrolü hariç sunucuda doğrular.
 *
 * @param array<string, mixed> $post
 * @return array{ok:true,veri:array{urun_id:int,isim:string,yorum:string,puan:int}}|array{ok:false,mesaj:string}
 */
function yorumFormunuDogrula(array $post): array
{
    $urunIdHam = $post['urun_id'] ?? null;
    if (!is_scalar($urunIdHam) || !ctype_digit(trim((string) $urunIdHam))) {
        return ['ok' => false, 'mesaj' => 'Lütfen geçerli bir ürün seçin.'];
    }
    $urunId = (int) trim((string) $urunIdHam);
    if ($urunId < 1) {
        return ['ok' => false, 'mesaj' => 'Lütfen geçerli bir ürün seçin.'];
    }

    $isimHam = $post['isim'] ?? null;
    $isim = is_string($isimHam) ? trim($isimHam) : '';
    if ($isim === '') {
        return ['ok' => false, 'mesaj' => 'İsim alanı boş bırakılamaz.'];
    }
    $isimUzunluk = metinUzunlugu($isim);
    if ($isimUzunluk < DOKU_ISIM_MIN || $isimUzunluk > DOKU_ISIM_MAX) {
        return [
            'ok' => false,
            'mesaj' => sprintf('İsim %d ile %d karakter arasında olmalıdır.', DOKU_ISIM_MIN, DOKU_ISIM_MAX),
        ];
    }

    $yorumHam = $post['yorum'] ?? null;
    $yorum = is_string($yorumHam) ? trim($yorumHam) : '';
    if ($yorum === '') {
        return ['ok' => false, 'mesaj' => 'Yorum alanı boş bırakılamaz.'];
    }
    $yorumUzunluk = metinUzunlugu($yorum);
    if ($yorumUzunluk < DOKU_YORUM_MIN || $yorumUzunluk > DOKU_YORUM_MAX) {
        return [
            'ok' => false,
            'mesaj' => sprintf('Yorum %d ile %d karakter arasında olmalıdır.', DOKU_YORUM_MIN, DOKU_YORUM_MAX),
        ];
    }

    $puanHam = $post['puan'] ?? null;
    if (!is_scalar($puanHam) || !ctype_digit(trim((string) $puanHam))) {
        return ['ok' => false, 'mesaj' => 'Puan 1 ile 5 arasında tam sayı olmalıdır.'];
    }
    $puan = (int) trim((string) $puanHam);
    if ($puan < DOKU_PUAN_MIN || $puan > DOKU_PUAN_MAX) {
        return ['ok' => false, 'mesaj' => 'Puan 1 ile 5 arasında tam sayı olmalıdır.'];
    }

    return [
        'ok' => true,
        'veri' => [
            'urun_id' => $urunId,
            'isim' => $isim,
            'yorum' => $yorum,
            'puan' => $puan,
        ],
    ];
}

/**
 * Geçerli bir POST yorumunu doğrular, tekrarını denetler, analiz eder ve veritabanına bir kez yazar.
 *
 * @param array<string, mixed> $post
 * @param array<string, mixed> $oturum
 * @param callable(string):array<string,mixed>|null $analizFn
 * @return array{ok:bool,kod:string,mesaj:string,id:int|null}
 */
function yorumGonderiminiIsle(
    PDO $pdo,
    array $post,
    array &$oturum,
    ?callable $analizFn = null,
    ?int $simdi = null,
    int $tekrarPencereSn = DOKU_TEKRAR_PENCERE_SN
): array {
    if (!csrfTokenDogrula($oturum, $post['csrf'] ?? null)) {
        return [
            'ok' => false,
            'kod' => 'csrf',
            'mesaj' => 'Güvenlik doğrulaması başarısız oldu. Lütfen sayfayı yenileyip tekrar deneyin.',
            'id' => null,
        ];
    }

    $dogrulama = yorumFormunuDogrula($post);
    if (!$dogrulama['ok']) {
        return [
            'ok' => false,
            'kod' => 'dogrulama',
            'mesaj' => $dogrulama['mesaj'],
            'id' => null,
        ];
    }

    $veri = $dogrulama['veri'];
    $zaman = $simdi ?? time();

    // Oturum bazlı tekrar kontrolü: yalnız kısa sürede aynı yorumun tekrarını engeller.
    $imza = yorumTekrarImzasi($veri['urun_id'], $veri['isim'], $veri['yorum']);
    if (tekrarYorumMu($oturum, $imza, $zaman, $tekrarPencereSn)) {
        return [
            'ok' => false,
            'kod' => 'tekrar',
            'mesaj' => 'Aynı yorum kısa süre önce gönderildi. Farklı bir yorumu hemen gönderebilirsiniz.',
            'id' => null,
        ];
    }

    // Ürünün veritabanında gerçekten var olduğunu doğrula.
    $urunStmt = $pdo->prepare('SELECT id FROM urunler WHERE id = :id LIMIT 1');
    $urunStmt->execute([':id' => $veri['urun_id']]);
    if ($urunStmt->fetchColumn() === false) {
        return [
            'ok' => false,
            'kod' => 'urun_yok',
            'mesaj' => 'Seçilen ürün bulunamadı.',
            'id' => null,
        ];
    }

    // Çıkarım, veritabanı işlemi başlamadan tamamlanır.
    if ($analizFn === null) {
        ['sonuc' => $analiz, 'kayit' => $kayit] = yorumIcinIzliAnalizEt($veri['yorum']);
    } else {
        $baslangic = hrtime(true);
        $analiz = analizSonucunuDogrula($analizFn($veri['yorum']), 'Yeni yorum analizi');
        $kayit = analizMotorKaydi('unknown', null, $baslangic);
    }

    $kendiIslemi = !$pdo->inTransaction();
    if ($kendiIslemi) {
        $pdo->beginTransaction();
    } else {
        $pdo->exec('SAVEPOINT doku_yorum_analizi');
    }
    try {
        $ekleStmt = $pdo->prepare(
            'INSERT INTO yorumlar (urun_id, isim, yorum, puan, duygu, kategoriler, sikayetler)
             VALUES (:urun_id, :isim, :yorum, :puan, :duygu, :kategoriler, :sikayetler)'
        );
        $ekleStmt->execute([
            ':urun_id' => $veri['urun_id'],
            ':isim' => $veri['isim'],
            ':yorum' => $veri['yorum'],
            ':puan' => $veri['puan'],
            ':duygu' => $analiz['duygu'],
            ':kategoriler' => json_encode($analiz['kategoriler'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ':sikayetler' => json_encode($analiz['sikayetler'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        ]);

        $yeniId = (int) $pdo->lastInsertId();
        if ($yeniId < 1) {
            throw new RuntimeException('Yeni yorum kimliği alınamadı.');
        }
        $pdo->prepare('INSERT INTO yorum_analiz_kayitlari
            (yorum_id,motor,model_surumu,sure_ms,analiz_tarihi,fallback,hata_kodu,otomatik_sonuc)
            VALUES (?,?,?,?,UTC_TIMESTAMP(6),?,?,?)')->execute([
                $yeniId, $kayit['motor'], $kayit['model_surumu'], $kayit['sure_ms'], (int) $kayit['fallback'],
                $kayit['hata_kodu'], json_encode($analiz, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ]);
        if ($kendiIslemi) {
            $pdo->commit();
        } else {
            $pdo->exec('RELEASE SAVEPOINT doku_yorum_analizi');
        }
    } catch (Throwable $hata) {
        if ($pdo->inTransaction()) {
            if ($kendiIslemi) {
                $pdo->rollBack();
            } else {
                $pdo->exec('ROLLBACK TO SAVEPOINT doku_yorum_analizi');
                $pdo->exec('RELEASE SAVEPOINT doku_yorum_analizi');
            }
        }
        throw $hata;
    }
    tekrarImzasiKaydet($oturum, $imza, $zaman, $tekrarPencereSn);

    return [
        'ok' => true,
        'kod' => 'kaydedildi',
        'mesaj' => 'Yorumunuz başarıyla kaydedildi. Teşekkür ederiz.',
        'id' => $yeniId > 0 ? $yeniId : null,
    ];
}

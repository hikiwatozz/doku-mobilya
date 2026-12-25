<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Yalnızca CLI'dan çalıştırılır.\n");
}

$kok = dirname(__DIR__, 2);
require_once $kok . '/baglanti.php';
require_once $kok . '/lib/sabitler.php';
require_once $kok . '/lib/json_dogrula.php';
require_once $kok . '/lib/analiz_dogrula.php';
require_once $kok . '/lib/import_servisi.php';
require_once $kok . '/lib/yorum_depo.php';
require_once $kok . '/lib/sayfa_kontrol.php';
require_once $kok . '/lib/yorum_ekle_servisi.php';
require_once __DIR__ . '/gecici_analiz.php';
require_once __DIR__ . '/test_yardimci.php';

$t = new TestSonucu();
$ornekDizin = __DIR__ . '/ornek_veri';

// --- B1: Ortam değişkeni doğrulama (şifre sızdırmazlık) ---
$t->hataBekle(
    static fn() => veritabaniAyarlariniOku([]),
    'B1: Eksik DB_NAME/DB_USER hata verir'
);
$t->hataBekle(
    static fn() => veritabaniAyarlariniOku(['DB_NAME' => 'doku', 'DB_USER' => 'root', 'DB_PORT' => 'abc']),
    'B1: Geçersiz DB_PORT hata verir'
);
$ayar = veritabaniAyarlariniOku([
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_NAME' => 'doku_test',
    'DB_USER' => 'test_user',
    'DB_PASS' => 'gizli_sifre_123',
]);
$t->dogrula(
    $ayar['charset'] === 'utf8mb4' && $ayar['port'] === 3306 && $ayar['name'] === 'doku_test',
    'B1: Ortam değişkenleri doğru okunur (utf8mb4)'
);

$sizintiYok = false;
try {
    veritabaniBaglantisiAc([
        'DB_HOST' => '127.0.0.1',
        'DB_PORT' => '1',
        'DB_NAME' => 'doku_test',
        'DB_USER' => 'gizli_kullanici',
        'DB_PASS' => 'gizli_sifre_xyz',
    ]);
} catch (RuntimeException $e) {
    $mesaj = $e->getMessage();
    $sizintiYok = !str_contains($mesaj, 'gizli_sifre_xyz') && !str_contains($mesaj, 'gizli_kullanici');
}
$t->dogrula($sizintiYok, 'B1: Bağlantı hatası şifre ve kullanıcı adını göstermez');

// --- B2: JSON ve analiz doğrulama (bağımlılık parametreli) ---
$hazir = importVerisiniHazirla($ornekDizin, 'ornekYorumAnalizEt', 2, 4, false);
$t->dogrula(
    count($hazir['urunler']) === 2 && count($hazir['yorumlar']) === 4,
    'B2: 2 ürün ve 4 örnek yorum başarıyla doğrulandı ve analiz edildi'
);
$t->dogrula(
    $hazir['yorumlar'][0]['duygu'] === 'karisik'
        && $hazir['yorumlar'][0]['kategoriler'] === ['kalite', 'kargo']
        && $hazir['yorumlar'][0]['sikayetler'] === ['kargo'],
    'B2: Karışık yorum örneği beklenen analiz çıktısını üretir'
);

$t->hataBekle(
    static fn() => analizMotorunuYukle(__DIR__ . '/olmayan_motor.php'),
    'B2: Eksik analiz motoru hata verir'
);
$t->hataBekle(
    static fn() => analizSonucunuDogrula([
        'duygu' => 'olumsuz',
        'kategoriler' => ['kalite'],
        'sikayetler' => ['kargo'],
    ]),
    'B2: sikayetler kategoriler alt kümesi değilse reddedilir'
);
$t->hataBekle(
    static fn() => analizSonucunuDogrula([
        'duygu' => 'olumlu',
        'kategoriler' => ['kargo', 'kargo'],
        'sikayetler' => [],
    ]),
    'B2: Tekrarlanan konu sabiti reddedilir'
);

$geciciBozuk = sys_get_temp_dir() . '/doku_bozuk_' . bin2hex(random_bytes(4)) . '.json';
file_put_contents($geciciBozuk, '{bozuk json');
$t->hataBekle(
    static fn() => jsonDosyasiOku($geciciBozuk),
    'B2: Bozuk JSON sözdizimi reddedilir'
);
@unlink($geciciBozuk);

$geciciBom = sys_get_temp_dir() . '/doku_bom_' . bin2hex(random_bytes(4)) . '.json';
file_put_contents($geciciBom, "\xEF\xBB\xBF" . '{"ad":"Doku","slogan":"S","tanitim":"T"}');
$t->hataBekle(
    static fn() => jsonDosyasiOku($geciciBom),
    'B2: UTF-8 BOM içeren JSON reddedilir'
);
@unlink($geciciBom);

$t->hataBekle(
    static fn() => yorumVerisiniDogrula(
        [['id' => 1, 'urun_id' => 99, 'isim' => 'Ali', 'yorum' => 'Güzel ürün.', 'puan' => 5]],
        $hazir['urunler'],
        1
    ),
    'B2: Geçersiz urun_id içeren yorum reddedilir'
);
$t->hataBekle(
    static fn() => yorumVerisiniDogrula(
        [['id' => 1, 'urun_id' => 1, 'isim' => 'Ali', 'yorum' => 'Güzel ürün.', 'puan' => 6]],
        $hazir['urunler'],
        1
    ),
    'B2: 1-5 dışı puan reddedilir'
);

// --- B3: Filtre, sayfalama, JSON çözümleme ve tek geçişli panel toplamı ---
$filtre = filtreNormalizeEt([
    'q' => '  Ada  ',
    'duygu' => 'karisik',
    'konu' => 'kargo',
    'fazla' => 'yoksay',
]);
$t->dogrula(
    $filtre === ['q' => 'Ada', 'duygu' => 'karisik', 'konu' => 'kargo'],
    'B3: Filtre yalnız q, duygu, konu anahtarlarını taşır'
);
$gecersizFiltre = filtreNormalizeEt(['q' => '', 'duygu' => 'bilinmeyen', 'konu' => 'yok']);
$t->dogrula(
    $gecersizFiltre === ['q' => '', 'duygu' => '', 'konu' => ''],
    'B3: Geçersiz filtre sabitleri boş değere (tümü) normalize edilir'
);

$t->dogrula(
    sayfaHesapla(0, 5, 20) === ['sayfa' => 1, 'toplam_sayfa' => 1, 'offset' => 0],
    'B3: Sıfır sonuçta sayfa=1 ve toplam_sayfa=1 döner'
);
$t->dogrula(
    sayfaHesapla(45, 9, 20) === ['sayfa' => 3, 'toplam_sayfa' => 3, 'offset' => 40],
    'B3: Sayfa numarası toplam_sayfa üst sınırına sabitlenir'
);

$t->dogrula(
    likeDeseniHazirla('100%_a!') === '%100!%!_a!!%',
    'B3: LIKE arama özel karakterleri güvenli kaçırır'
);

$cozulen = yorumSatiriCoz([
    'id' => '1',
    'urun_id' => '2',
    'urun_adi' => 'Lina Yatak',
    'isim' => 'Deniz K.',
    'yorum' => 'Test yorumu',
    'puan' => '4',
    'duygu' => 'karisik',
    'kategoriler' => '["kalite","kargo"]',
    'sikayetler' => '["kargo","kargo"]',
    'tarih' => '2026-12-25 12:00:00',
]);
$t->dogrula(
    $cozulen['id'] === 1
        && $cozulen['puan'] === 4
        && $cozulen['kategoriler'] === ['kalite', 'kargo']
        && $cozulen['sikayetler'] === ['kargo'],
    'B3: Satır JSON dizilerine ve tam sayılara dönüşür (tekrarlar temizlenir)'
);

$ozet = analizOzetiHesapla([
    ['duygu' => 'karisik', 'sikayetler' => '["kargo","kargo"]'],
    ['duygu' => 'olumlu', 'sikayetler' => '[]'],
    ['duygu' => 'olumsuz', 'sikayetler' => '["montaj","fiyat"]'],
    ['duygu' => 'notr', 'sikayetler' => '[]'],
]);
$t->dogrula(
    $ozet['toplam'] === 4
        && $ozet['duygular'] === ['olumlu' => 1, 'olumsuz' => 1, 'notr' => 1, 'karisik' => 1]
        && $ozet['sikayetler'] === [
            'kargo' => 1,
            'kalite' => 0,
            'montaj' => 1,
            'fiyat' => 1,
            'musteri_hizmetleri' => 0,
            'konfor' => 0,
        ],
    'B3: Panel toplamı karışık yorum şikâyetini ve sıfır konuları doğru sayar'
);

$oturum = [];
$token = csrfTokenAl($oturum);
flashMesajYaz($oturum, 'Kaydedildi');
$t->dogrula(
    strlen($token) === 64 && flashMesajAl($oturum) === 'Kaydedildi' && flashMesajAl($oturum) === '',
    'B3: CSRF üretimi ve tek seferlik flash mesaj çalışır'
);
$t->hataBekle(
    static fn() => sablonuYukle(__DIR__ . '/olmayan_sablon.php', []),
    'B3: Eksik şablon anlaşılır hata verir'
);

// --- B4: Form doğrulama, CSRF ve "yalnızca tekrarı engelle" kuralı ---
$csrfOturum = [];
$csrf = csrfTokenAl($csrfOturum);
$t->dogrula(csrfTokenDogrula($csrfOturum, $csrf), 'B4: Geçerli CSRF anahtarı doğrulanır');
$t->dogrula(!csrfTokenDogrula($csrfOturum, 'yanlis_token'), 'B4: Geçersiz CSRF anahtarı reddedilir');
$t->dogrula(!csrfTokenDogrula([], $csrf), 'B4: Oturumda CSRF yoksa reddedilir');

$gecerliForm = yorumFormunuDogrula([
    'urun_id' => '1',
    'isim' => ' Deniz K. ',
    'yorum' => ' Çok rahat bir koltuk. ',
    'puan' => '5',
]);
$t->dogrula(
    $gecerliForm['ok'] === true
        && $gecerliForm['veri']['urun_id'] === 1
        && $gecerliForm['veri']['puan'] === 5
        && $gecerliForm['veri']['isim'] === 'Deniz K.',
    'B4: Geçerli form verisi temizlenip doğrulanır'
);
$t->dogrula(
    yorumFormunuDogrula(['urun_id' => '0', 'isim' => 'Deniz', 'yorum' => 'Güzel ürün', 'puan' => '5'])['ok'] === false,
    'B4: Geçersiz ürün ID reddedilir'
);
$t->dogrula(
    yorumFormunuDogrula(['urun_id' => '1', 'isim' => 'A', 'yorum' => 'Güzel ürün', 'puan' => '5'])['ok'] === false,
    'B4: Çok kısa isim reddedilir'
);
$t->dogrula(
    yorumFormunuDogrula(['urun_id' => '1', 'isim' => 'Deniz', 'yorum' => 'ab', 'puan' => '5'])['ok'] === false,
    'B4: Çok kısa yorum reddedilir'
);
$t->dogrula(
    yorumFormunuDogrula(['urun_id' => '1', 'isim' => 'Deniz', 'yorum' => '   ', 'puan' => '5'])['ok'] === false,
    'B4: Boş yorum alanı reddedilir'
);
$t->dogrula(
    yorumFormunuDogrula(['urun_id' => '1', 'isim' => 'Deniz', 'yorum' => 'Güzel ürün', 'puan' => '6'])['ok'] === false,
    'B4: 1-5 dışı puan reddedilir'
);
$t->dogrula(
    yorumFormunuDogrula([
        'urun_id' => '1',
        'isim' => 'Deniz',
        'yorum' => str_repeat('a', 501),
        'puan' => '4',
    ])['ok'] === false,
    'B4: 500 karakter üstü yorum reddedilir'
);

$tekrarOturum = [];
$simdi = 1700000000;
$imzaA = yorumTekrarImzasi(1, 'Deniz K.', 'Koltuk çok rahat.');
$imzaABosluk = yorumTekrarImzasi(1, 'deniz  k.', 'KOLTUK   ÇOK RAHAT.');
$imzaB = yorumTekrarImzasi(1, 'Deniz K.', 'Kargo biraz geç geldi.');
tekrarImzasiKaydet($tekrarOturum, $imzaA, $simdi, 60);
$t->dogrula(
    tekrarYorumMu($tekrarOturum, $imzaABosluk, $simdi + 5, 60) === true,
    'B4: Kısa sürede aynı yorumun tekrarı (harf/boşluk farkıyla) engellenir'
);
$t->dogrula(
    tekrarYorumMu($tekrarOturum, $imzaB, $simdi + 5, 60) === false,
    'B4: Farklı yorum kısa süre içinde engellenmez'
);
$t->dogrula(
    tekrarYorumMu($tekrarOturum, $imzaA, $simdi + 61, 60) === false,
    'B4: Süre dolduktan sonra aynı yorum tekrar gönderilebilir'
);

// --- İsteğe bağlı MySQL entegrasyon testleri (yalnız ayrı boş test DB verilirse) ---
$testDbName = getenv('TEST_DB_NAME') ?: '';
$testDbUser = getenv('TEST_DB_USER') ?: '';
if ($testDbName === '' || $testDbUser === '') {
    $t->atla(
        'B1–B3 MySQL testleri',
        'TEST_DB_NAME ve TEST_DB_USER ortam değişkenleri ayarlı değil.'
    );
} else {
    $pdo = veritabaniBaglantisiAc([
        'DB_HOST' => getenv('TEST_DB_HOST') ?: '127.0.0.1',
        'DB_PORT' => getenv('TEST_DB_PORT') ?: '3306',
        'DB_NAME' => $testDbName,
        'DB_USER' => $testDbUser,
        'DB_PASS' => getenv('TEST_DB_PASS') ?: '',
    ]);

    $sql = file_get_contents($kok . '/veritabani.sql');
    if ($sql === false) {
        throw new RuntimeException('veritabani.sql okunamadı.');
    }
    foreach (array_filter(array_map('trim', explode(';', $sql))) as $ifade) {
        $pdo->exec($ifade);
    }

    $mevcutUrun = (int) $pdo->query('SELECT COUNT(*) FROM urunler')->fetchColumn();
    $mevcutYorum = (int) $pdo->query('SELECT COUNT(*) FROM yorumlar')->fetchColumn();

    if ($mevcutUrun !== 0 || $mevcutYorum !== 0) {
        $t->atla(
            'B1–B3 MySQL yazma testleri',
            'Seçilen test veritabanı boş değil; güvenlik için yazma yapılmadı.'
        );
    } else {
        $ilkAktarim = verileriIceAktar($pdo, $ornekDizin, 'ornekYorumAnalizEt', 2, 4, false);
        $t->dogrula(
            $ilkAktarim['durum'] === 'aktarildi' && $ilkAktarim['urun_sayisi'] === 2 && $ilkAktarim['yorum_sayisi'] === 4,
            'B2 MySQL: İlk aktarım 2 ürün ve 4 yorumu ekler'
        );

        $tekrarAktarim = verileriIceAktar($pdo, $ornekDizin, 'ornekYorumAnalizEt', 2, 4, false);
        $t->dogrula(
            $tekrarAktarim['durum'] === 'atlandi_ayni',
            'B2 MySQL: Tekrar aktarım çoğaltma yapmadan atlanır'
        );

        $sonYorumlar = sonYorumlariGetir($pdo, 5);
        $t->dogrula(
            count($sonYorumlar) === 4 && $sonYorumlar[0]['id'] === 4 && $sonYorumlar[0]['urun_adi'] === 'Lina Yatak',
            'B3 MySQL: Ürün eşleşmesi ve ID azalan sıralama doğru'
        );

        $konuListe = yorumlariListele($pdo, ['q' => '', 'duygu' => '', 'konu' => 'kalite'], 1, 20);
        $t->dogrula(
            $konuListe['toplam'] === 1 && $konuListe['yorumlar'][0]['id'] === 1,
            'B3 MySQL: Konu filtresi şikâyet olmayan kategoriyi (kalite) bulur'
        );

        $bosListe = yorumlariListele($pdo, ['q' => 'bulunmayan_kelime_xyz', 'duygu' => '', 'konu' => ''], 3, 20);
        $t->dogrula(
            $bosListe['toplam'] === 0 && $bosListe['sayfa'] === 1 && $bosListe['toplam_sayfa'] === 1,
            'B3 MySQL: Sıfır sonuçta sayfa=1 ve toplam_sayfa=1 döner'
        );

        $dbOzet = analizOzetiGetir($pdo);
        $t->dogrula(
            $dbOzet['toplam'] === 4 && $dbOzet['sikayetler']['kargo'] === 1 && $dbOzet['duygular']['karisik'] === 1,
            'B3 MySQL: Panel özeti kayıtlı verilerden doğru hesaplanır'
        );

        $postOturum = [];
        $postCsrf = csrfTokenAl($postOturum);
        $gecersizPost = yorumGonderiminiIsle(
            $pdo,
            ['urun_id' => '99', 'isim' => 'Ali', 'yorum' => 'Güzel ürün.', 'puan' => '5', 'csrf' => $postCsrf],
            $postOturum,
            'ornekYorumAnalizEt',
            1700000000
        );
        $t->dogrula(
            $gecersizPost['ok'] === false && $gecersizPost['kod'] === 'urun_yok',
            'B4 MySQL: Var olmayan ürün ID veritabanına yazılmaz'
        );

        $ilkPost = yorumGonderiminiIsle(
            $pdo,
            ['urun_id' => '1', 'isim' => 'Ali V.', 'yorum' => 'Koltuk çok rahat ve konforlu.', 'puan' => '5', 'csrf' => $postCsrf],
            $postOturum,
            'ornekYorumAnalizEt',
            1700000000
        );
        $t->dogrula(
            $ilkPost['ok'] === true && $ilkPost['id'] !== null && $ilkPost['id'] > 3000,
            'B4 MySQL: İlk yeni yorum 3000 üstü ID ile kaydedilir'
        );

        $tekrarPost = yorumGonderiminiIsle(
            $pdo,
            ['urun_id' => '1', 'isim' => 'Ali V.', 'yorum' => 'Koltuk çok rahat ve konforlu.', 'puan' => '5', 'csrf' => $postCsrf],
            $postOturum,
            'ornekYorumAnalizEt',
            1700000005
        );
        $t->dogrula(
            $tekrarPost['ok'] === false && $tekrarPost['kod'] === 'tekrar',
            'B4 MySQL: Aynı yorumun kısa süredeki tekrarı engellenir'
        );

        $farkliPost = yorumGonderiminiIsle(
            $pdo,
            ['urun_id' => '1', 'isim' => 'Ali V.', 'yorum' => 'Montaj zor oldu ama idare eder.', 'puan' => '3', 'csrf' => $postCsrf],
            $postOturum,
            'ornekYorumAnalizEt',
            1700000005
        );
        $t->dogrula(
            $farkliPost['ok'] === true && $farkliPost['id'] !== null && $farkliPost['id'] > $ilkPost['id'],
            'B4 MySQL: Farklı bir yorum hemen ardından kaydedilebilir'
        );

        $sonSayi = (int) $pdo->query('SELECT COUNT(*) FROM yorumlar')->fetchColumn();
        $t->dogrula($sonSayi === 6, 'B4 MySQL: Toplam yorum sayısı tam olarak 6 olur (tekrar yazılmadı)');
    }
}

echo sprintf(
    "\nÖzet: %d geçti, %d kaldı, %d atlandı.\n",
    $t->gecen,
    $t->kalan,
    $t->atlanan
);

exit($t->kalan > 0 ? 1 : 0);

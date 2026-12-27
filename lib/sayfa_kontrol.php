<?php

declare(strict_types=1);

require_once __DIR__ . '/sabitler.php';
require_once __DIR__ . '/json_dogrula.php';
require_once __DIR__ . '/yorum_depo.php';

/**
 * Oturumu güvenli ayarlarla başlatır.
 */
function oturumBaslat(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => $https,
    ]);
    session_start();
}

/**
 * Oturuma bağlı CSRF anahtarını döndürür (yoksa oluşturur).
 *
 * @param array<string, mixed> $oturum
 */
function csrfTokenAl(array &$oturum): string
{
    if (!isset($oturum['csrf']) || !is_string($oturum['csrf']) || $oturum['csrf'] === '') {
        $oturum['csrf'] = bin2hex(random_bytes(32));
    }

    return $oturum['csrf'];
}

/**
 * Tek seferlik geri bildirim mesajını oturumdan okur ve siler.
 *
 * @param array<string, mixed> $oturum
 */
function flashMesajAl(array &$oturum): string
{
    $mesaj = isset($oturum['mesaj']) && is_string($oturum['mesaj']) ? $oturum['mesaj'] : '';
    unset($oturum['mesaj']);
    return $mesaj;
}

/**
 * @param array<string, mixed> $oturum
 */
function flashMesajYaz(array &$oturum, string $mesaj): void
{
    $oturum['mesaj'] = $mesaj;
}

/**
 * @param array<string, mixed> $oturum
 * @return array{
 *   firma:array{ad:string,slogan:string,tanitim:string},
 *   urunler:list<array{id:int,ad:string,kategori:string,fiyat:int,aciklama:string}>,
 *   yorumlar:list<array{
 *     id:int,urun_id:int,urun_adi:string,isim:string,yorum:string,puan:int,
 *     duygu:string,kategoriler:list<string>,sikayetler:list<string>,tarih:string
 *   }>,
 *   csrf:string,
 *   mesaj:string
 * }
 */
function anasayfaVmOlustur(PDO $pdo, string $firmaDosyaYolu, array &$oturum): array
{
    $firma = firmaVerisiniDogrula(jsonDosyasiOku($firmaDosyaYolu));
    $urunler = urunleriGetir($pdo);
    $puanOzetleri = urunPuanOzetleriniGetir($pdo);
    foreach ($urunler as &$urun) {
        $urun['puan_ozeti'] = $puanOzetleri[$urun['id']] ?? ['adet' => 0, 'ortalama' => 0];
    }
    unset($urun);
    $yorumlar = sonYorumlariGetir($pdo, DOKU_ANASAYFA_YORUM_LIMIT);

    return [
        'firma' => $firma,
        'urunler' => $urunler,
        'yorumlar' => $yorumlar,
        'csrf' => csrfTokenAl($oturum),
        'mesaj' => flashMesajAl($oturum),
    ];
}

/**
 * @param array<string, mixed> $getParametreleri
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
function yorumlarVmOlustur(PDO $pdo, array $getParametreleri): array
{
    $hamSayfa = $getParametreleri['sayfa'] ?? 1;
    $istenenSayfa = (is_scalar($hamSayfa) && ctype_digit((string) $hamSayfa)) ? (int) $hamSayfa : 1;

    $vm = yorumlariListele($pdo, $getParametreleri, $istenenSayfa, DOKU_LISTE_SAYFA_BOYUTU);
    $vm['urunler'] = urunleriGetir($pdo);
    return $vm;
}

/**
 * @return array{
 *   toplam:int,
 *   duygular:array{olumlu:int,olumsuz:int,notr:int,karisik:int},
 *   sikayetler:array{kargo:int,kalite:int,montaj:int,fiyat:int,musteri_hizmetleri:int,konfor:int}
 * }
 */
function analizVmOlustur(PDO $pdo, array $girdi = []): array
{
    $id = urunPuanFiltresiNormalizeEt($girdi)['urun'];
    return panelOzetiniGetir($pdo, $id === '' ? null : (int)$id);
}

/**
 * Tasarım şablonunu yalnızca $vm değişkenini sunarak yükler.
 * Şablon eksikse anlaşılır Türkçe hata fırlatır.
 *
 * @param array<string, mixed> $vm
 */
function sablonuYukle(string $sablonYolu, array $vm): void
{
    if (!is_file($sablonYolu)) {
        throw new RuntimeException(
            'Sayfa şablonu bulunamadı: templates/' . basename($sablonYolu)
            . '. Tasarım modülü henüz eklenmemiş olabilir.'
        );
    }

    if (!isset($vm['firma'])) {
        $vm['firma'] = firmaVerisiniDogrula(jsonDosyasiOku(dirname(__DIR__) . '/data/firma.json'));
    }

    (static function (string $__yol, array $vm): void {
        require $__yol;
    })($sablonYolu, $vm);
}

/**
 * Kullanıcıya teknik/gizli detay sızdırmadan anlaşılır düz metin hata yanıtı döndürür.
 */
function guvenliHataYaniti(string $mesaj, int $kod = 500): void
{
    if (!headers_sent()) {
        http_response_code($kod);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo $mesaj . "\n";
}

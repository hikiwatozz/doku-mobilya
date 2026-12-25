<?php

declare(strict_types=1);

require_once __DIR__ . '/baglanti.php';
require_once __DIR__ . '/lib/sayfa_kontrol.php';

try {
    oturumBaslat();
    $pdo = veritabaniBaglantisiAc();
    $firmaYolu = __DIR__ . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR . 'firma.json';
    $vm = anasayfaVmOlustur($pdo, $firmaYolu, $_SESSION);
    $sablonYolu = __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'anasayfa.php';
    sablonuYukle($sablonYolu, $vm);
} catch (RuntimeException $e) {
    guvenliHataYaniti($e->getMessage(), 500);
} catch (Throwable) {
    guvenliHataYaniti('Sayfa yüklenirken beklenmeyen bir hata oluştu.', 500);
}

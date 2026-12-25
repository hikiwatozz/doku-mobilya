<?php

declare(strict_types=1);

require_once __DIR__ . '/baglanti.php';
require_once __DIR__ . '/lib/sayfa_kontrol.php';

try {
    $pdo = veritabaniBaglantisiAc();
    $vm = yorumlarVmOlustur($pdo, $_GET);
    $sablonYolu = __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'yorumlar.php';
    sablonuYukle($sablonYolu, $vm);
} catch (RuntimeException $e) {
    guvenliHataYaniti($e->getMessage(), 500);
} catch (Throwable) {
    guvenliHataYaniti('Yorumlar listelenirken beklenmeyen bir hata oluştu.', 500);
}

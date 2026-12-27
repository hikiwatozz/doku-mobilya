<?php

declare(strict_types=1);

require_once __DIR__ . '/baglanti.php';
require_once __DIR__ . '/lib/sayfa_kontrol.php';

try {
    $pdo = veritabaniBaglantisiAc();
    $vm = analizVmOlustur($pdo, $_GET);
    $sablonYolu = __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'analiz.php';
    sablonuYukle($sablonYolu, $vm);
} catch (RuntimeException $e) {
    guvenliHataYaniti($e->getMessage(), 500);
} catch (Throwable) {
    guvenliHataYaniti('Analiz özeti hazırlanırken beklenmeyen bir hata oluştu.', 500);
}

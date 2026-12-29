<?php

declare(strict_types=1);

require_once __DIR__ . '/baglanti.php';
require_once __DIR__ . '/lib/sayfa_kontrol.php';
require_once __DIR__ . '/lib/analiz_raporu.php';

try {
    $pdo = veritabaniBaglantisiAc();
    $rapor = $_GET['rapor'] ?? null;
    if ($rapor === 'csv') {
        require_once __DIR__ . '/templates/parcalar/yardimci.php';
        analizCsvIndir($pdo, $_GET, dokuTasarimDuygular(), dokuTasarimKonular());
        return;
    }
    $vm = analizVmOlustur($pdo, $_GET);
    $vm['yazdirma'] = $rapor === 'yazdir';
    if ($vm['yazdirma']) {
        $vm['rapor_tarihi'] = analizRaporZamani()->format('d.m.Y H:i');
    }
    $sablonYolu = __DIR__ . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'analiz.php';
    sablonuYukle($sablonYolu, $vm);
} catch (Throwable) {
    guvenliHataYaniti('Analiz özeti hazırlanırken beklenmeyen bir hata oluştu.', 500);
}

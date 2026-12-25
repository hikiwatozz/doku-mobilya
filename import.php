<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Bu araç yalnızca komut satırından (CLI) çalıştırılabilir.\n";
    exit(1);
}

require_once __DIR__ . '/baglanti.php';
require_once __DIR__ . '/lib/import_servisi.php';

try {
    $dataDizini = __DIR__ . DIRECTORY_SEPARATOR . 'data';

    // JSON doğrulama, motor kontrolü ve analiz DB bağlantısından önce tek seferde yapılır.
    $hazir = importVerisiniHazirla($dataDizini);

    $pdo = veritabaniBaglantisiAc();
    $sonuc = hazirVeriyiIceAktar($pdo, $hazir);

    echo $sonuc['mesaj'] . "\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'HATA: ' . $e->getMessage() . "\n");
    exit(1);
}

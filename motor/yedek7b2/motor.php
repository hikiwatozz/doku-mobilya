<?php

declare(strict_types=1);

require_once __DIR__ . '/tfidf.php';
require_once __DIR__ . '/aday.php';

function yedek7b2AnalizEt(string $yorum): array
{
    static $model = null;
    if ($model === null) {
        $veri = @file_get_contents(__DIR__ . '/aday_php.json');
        if ($veri === false) {
            throw new RuntimeException('7B.2 model dosyası okunamadı.');
        }
        $aday = json_decode($veri, true, 64, JSON_THROW_ON_ERROR);
        if (($aday['aday'] ?? null) !== 'yargi_kanit') {
            throw new RuntimeException('7B.2 yargı modeli bekleniyor.');
        }
        $model = $aday;
    }

    return prediction2b($yorum, $model, 'yargi_kanit');
}

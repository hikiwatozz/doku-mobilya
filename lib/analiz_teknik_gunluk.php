<?php

declare(strict_types=1);

const DOKU_ANALIZ_LOG_SINIRI = 65_536;
const DOKU_ANALIZ_HATA_KODLARI = ['bert_config', 'bert_proc_open', 'bert_python', 'bert_input', 'bert_io', 'bert_timeout',
    'bert_output_limit', 'bert_dependency', 'bert_model', 'bert_inference', 'bert_exit', 'bert_payload',
    'bert_busy', 'bert_unknown', 'fallback_failed'];

/** Özel 9D çalışma dizininde, sabit adlı ve sınırlı bir olay günlüğü. */
function analizTeknikGunluguAc(bool $yaz)
{
    try {
        $dizin = getenv('INEGOL_ANALIZ_LOG_DIR') ?: dirname(__DIR__, 2) . '/inegol-bert/ozel';
        $dizin = bertOzelYol($dizin, true);
        if (PHP_OS_FAMILY !== 'Windows' && ((fileperms($dizin) & 0077) !== 0)) {
            return false;
        }
        $yol = $dizin . '/analiz-teknik.jsonl';
        if (is_link($yol) || (!$yaz && !is_file($yol))) {
            return false;
        }
        $maske = umask(0077);
        try {
            return @fopen($yol, $yaz ? 'c+b' : 'rb');
        } finally {
            umask($maske);
        }
    } catch (Throwable) {
        return false;
    }
}

function analizTeknikOlayYaz(array $kayit): void
{
    if (!in_array($kayit['motor'], ['berturk_8b_int8', 'php_7b2', 'unknown'], true)
        || !in_array($kayit['hata_kodu'], DOKU_ANALIZ_HATA_KODLARI, true)) {
        return;
    }
    $dosya = analizTeknikGunluguAc(true);
    if ($dosya === false) {
        return;
    }
    try {
        if (!@flock($dosya, LOCK_EX | LOCK_NB)) {
            return;
        }
        $satir = json_encode([
            'tarih' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d H:i:s.u'),
            'motor' => $kayit['motor'], 'sure_ms' => $kayit['sure_ms'],
            'fallback' => $kayit['fallback'], 'hata_kodu' => $kayit['hata_kodu'],
        ], JSON_THROW_ON_ERROR) . "\n";
        $boyut = fstat($dosya)['size'] ?? DOKU_ANALIZ_LOG_SINIRI;
        if ($boyut + strlen($satir) > DOKU_ANALIZ_LOG_SINIRI && !@ftruncate($dosya, 0)) {
            return;
        }
        if (@fseek($dosya, 0, SEEK_END) === 0) {
            @fwrite($dosya, $satir);
        }
    } catch (Throwable) {
        // Günlüğe yazılamasa da başarılı yorum kaydedilir.
    } finally {
        fclose($dosya);
    }
}

function analizSonTeknikOlay(): ?array
{
    $dosya = analizTeknikGunluguAc(false);
    if ($dosya === false) {
        return null;
    }
    try {
        if (!@flock($dosya, LOCK_SH | LOCK_NB) || (fstat($dosya)['size'] ?? PHP_INT_MAX) > DOKU_ANALIZ_LOG_SINIRI) {
            return null;
        }
        $son = null;
        while (($satir = fgets($dosya, 512)) !== false) {
            $kayit = json_decode($satir, true);
            if (is_array($kayit) && is_string($kayit['tarih'] ?? null)
                && preg_match('/\A\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\.\d{6}\z/', $kayit['tarih']) === 1
                && is_string($kayit['hata_kodu'] ?? null)
                && in_array($kayit['hata_kodu'], DOKU_ANALIZ_HATA_KODLARI, true)) {
                $son = $kayit;
            }
        }
        return $son;
    } finally {
        fclose($dosya);
    }
}

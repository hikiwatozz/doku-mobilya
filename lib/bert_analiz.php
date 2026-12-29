<?php

declare(strict_types=1);

require_once __DIR__ . '/analiz_dogrula.php';
require_once __DIR__ . '/analiz_teknik_gunluk.php';

const BERT_YANIT_SINIRI = 4096;
const BERT_AKIS_SINIRI = 8192;
const BERT_SUREC_LIMITI = 2;

function bertOzelYol(mixed $yol, bool $dizin = false): string
{
    if (!is_string($yol) || preg_match('~^(?:/|[A-Za-z]:[\\\\/])~', $yol) !== 1) {
        throw new RuntimeException('bert_config');
    }
    $gercek = realpath($yol);
    if ($gercek === false || ($dizin ? !is_dir($gercek) : !is_file($gercek))) {
        throw new RuntimeException('bert_config');
    }
    $hedef = str_replace('\\', '/', $gercek);
    if (in_array('public_html', explode('/', strtolower($hedef)), true)) {
        throw new RuntimeException('bert_config');
    }
    foreach ([dirname(__DIR__), $_SERVER['DOCUMENT_ROOT'] ?? ''] as $kok) {
        if ($kok === '' || ($kok = realpath($kok)) === false) {
            continue;
        }
        $kok = rtrim(str_replace('\\', '/', $kok), '/');
        if ($hedef === $kok || (PHP_OS_FAMILY === 'Windows'
            ? strncasecmp($hedef, $kok . '/', strlen($kok) + 1) === 0
            : str_starts_with($hedef, $kok . '/'))) {
            throw new RuntimeException('bert_config');
        }
    }
    return $gercek;
}

/** @return array{python:string,script:string,asset_dir:string,lock_dir:string,timeout_ms:int} */
function bertAyarlariOku(): array
{
    $yol = getenv('INEGOL_BERT_DIRECT_CONFIG') ?: ($_SERVER['INEGOL_BERT_DIRECT_CONFIG'] ?? '');
    if ($yol === '') {
        // The private application and inegol-bert are siblings on the hosting account.
        $yol = dirname(__DIR__, 2) . '/inegol-bert/ozel/php-bert-direct.json';
    }
    try {
        $icerik = @file_get_contents(bertOzelYol($yol), false, null, 0, 4097);
        if ($icerik === false || strlen($icerik) > 4096) {
            throw new RuntimeException('bert_config');
        }
        $ayar = json_decode($icerik, true, 8, JSON_THROW_ON_ERROR);
        $timeout = $ayar['timeout_ms'] ?? 5000;
        if (!is_int($timeout) || $timeout < 100 || $timeout > 30000) {
            throw new RuntimeException('bert_config');
        }
        $script = bertOzelYol($ayar['script'] ?? null);
        $varlik = bertOzelYol($ayar['asset_dir'] ?? null, true);
        $kilit = bertOzelYol($ayar['lock_dir'] ?? null, true);
        if (PHP_OS_FAMILY !== 'Windows' && ((fileperms($kilit) & 0077) !== 0)) {
            throw new RuntimeException('bert_config');
        }
    } catch (Throwable) {
        throw new RuntimeException('bert_config');
    }

    try {
        $python = $ayar['python'] ?? null;
        bertOzelYol($python);
        if (PHP_OS_FAMILY !== 'Windows' && !is_executable($python)) {
            throw new RuntimeException('bert_python');
        }
    } catch (Throwable) {
        throw new RuntimeException('bert_python');
    }

    // Keep the configured venv path. Resolving its symlink before launch would bypass the venv.
    return ['python' => $python, 'script' => $script, 'asset_dir' => $varlik, 'lock_dir' => $kilit, 'timeout_ms' => $timeout];
}

/** @return resource */
function bertSurecKilidiAl(string $dizin)
{
    $eskiMaske = umask(0077);
    try {
        for ($i = 1; $i <= BERT_SUREC_LIMITI; $i++) {
            $yol = $dizin . "/slot-$i.lock";
            if (is_link($yol)) {
                throw new RuntimeException('bert_config');
            }
            $kilit = @fopen($yol, 'c+b');
            if ($kilit === false) {
                throw new RuntimeException('bert_config');
            }
            if (flock($kilit, LOCK_EX | LOCK_NB)) {
                return $kilit;
            }
            fclose($kilit);
        }
    } finally {
        umask($eskiMaske);
    }
    throw new RuntimeException('bert_busy');
}

function bertSurecOrtami(): array
{
    $env = ['OMP_NUM_THREADS' => '1', 'MKL_NUM_THREADS' => '1', 'TOKENIZERS_PARALLELISM' => 'false'];
    foreach (['PATH', 'HOME', 'USERPROFILE', 'SYSTEMROOT', 'WINDIR', 'TEMP', 'TMP', 'TMPDIR',
        'LD_LIBRARY_PATH', 'LIBPATH', 'LANG', 'LC_ALL'] as $ad) {
        if (($deger = getenv($ad)) !== false) {
            $env[$ad] = $deger;
        }
    }
    return $env;
}

/** @param resource $proc */
function bertSureciSonlandir($proc, int $pid): void
{
    if (PHP_OS_FAMILY === 'Windows') {
        // The Windows venv launcher can own a separate Python process.
        $sistem = getenv('SystemRoot') ?: '';
        $taskkill = $sistem . '/System32/taskkill.exe';
        if ($sistem !== '' && is_file($taskkill) && $pid > 0) {
            $null = [['file', 'NUL', 'rb'], ['file', 'NUL', 'wb'], ['file', 'NUL', 'wb']];
            $yardimci = @proc_open([$taskkill, '/PID', (string) $pid, '/T', '/F'], $null, $pipes, null, null, ['bypass_shell' => true]);
            if (is_resource($yardimci)) {
                proc_close($yardimci);
            }
        }
    }
    if (proc_get_status($proc)['running']) {
        proc_terminate($proc);
        usleep(75_000);
        if (proc_get_status($proc)['running']) {
            proc_terminate($proc, 9);
        }
    }
}

/** @return array{duygu:string,kategoriler:list<string>,sikayetler:list<string>} */
function bertAnalizEt(string $yorum): array
{
    if (!function_exists('proc_open')) {
        throw new RuntimeException('bert_proc_open');
    }
    if (trim($yorum) === '' || metinUzunlugu($yorum) > DOKU_YORUM_MAX || preg_match('//u', $yorum) !== 1) {
        throw new RuntimeException('bert_input');
    }

    $ayar = bertAyarlariOku();
    $kilit = bertSurecKilidiAl($ayar['lock_dir']);
    $gecici = $ayar['lock_dir'] . '/istek-' . bin2hex(random_bytes(12));
    $maske = umask(0077);
    $proc = null;
    $hazir = false;
    try {
        if (!@mkdir($gecici, 0700)) {
            throw new RuntimeException('bert_io');
        }
        $hazir = true;
        $girdi = json_encode(['text' => $yorum], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        if (@file_put_contents($gecici . '/stdin', $girdi) !== strlen($girdi)) {
            throw new RuntimeException('bert_io');
        }

        // Private regular files prevent either output stream from blocking the child.
        $io = [['file', $gecici . '/stdin', 'rb'], ['file', $gecici . '/stdout', 'wb'], ['file', $gecici . '/stderr', 'wb']];
        $komut = [$ayar['python'], '-B', $ayar['script'], '--asset-dir', $ayar['asset_dir']];
        $son = hrtime(true) + $ayar['timeout_ms'] * 1_000_000;
        $proc = @proc_open($komut, $io, $borular, null, bertSurecOrtami(), ['bypass_shell' => true]);
        if (!is_resource($proc)) {
            throw new RuntimeException('bert_proc_open');
        }

        do {
            $durum = proc_get_status($proc);
            if (hrtime(true) >= $son) {
                throw new RuntimeException('bert_timeout');
            }
            clearstatcache(true, $gecici . '/stdout');
            clearstatcache(true, $gecici . '/stderr');
            if (filesize($gecici . '/stdout') > BERT_YANIT_SINIRI || filesize($gecici . '/stderr') > BERT_AKIS_SINIRI) {
                throw new RuntimeException('bert_output_limit');
            }
            if ($durum['running']) {
                usleep(15_000);
            }
        } while ($durum['running']);

        if ($durum['exitcode'] !== 0) {
            throw new RuntimeException(match ($durum['exitcode']) {
                3 => 'bert_dependency',
                4 => 'bert_model',
                5 => 'bert_inference',
                default => 'bert_exit',
            });
        }
        try {
            $cevap = @file_get_contents($gecici . '/stdout', false, null, 0, BERT_YANIT_SINIRI + 1);
            if ($cevap === false || strlen($cevap) > BERT_YANIT_SINIRI) {
                throw new RuntimeException('bert_output_limit');
            }
            $sonuc = json_decode($cevap, false, 8, JSON_THROW_ON_ERROR);
            if (!$sonuc instanceof stdClass) {
                throw new RuntimeException('bert_payload');
            }
            return analizSonucunuDogrula((array) $sonuc);
        } catch (Throwable) {
            throw new RuntimeException('bert_payload');
        }
    } finally {
        if (is_resource($proc)) {
            $durum = proc_get_status($proc);
            if ($durum['running']) {
                bertSureciSonlandir($proc, $durum['pid']);
            }
            proc_close($proc);
        }
        if ($hazir) {
            foreach (['stdin', 'stdout', 'stderr'] as $akim) {
                $yol = $gecici . '/' . $akim;
                if (is_file($yol)) {
                    @unlink($yol);
                }
            }
            @rmdir($gecici);
        }
        umask($maske);
        fclose($kilit);
    }
}

function yorumIcinAnalizEt(string $yorum): array
{
    return yorumIcinIzliAnalizEt($yorum)['sonuc'];
}

/** Normal analiz sözleşmesine dokunmadan başarılı yolun metadatasını döndürür. */
function yorumIcinIzliAnalizEt(string $yorum): array
{
    $baslangic = hrtime(true);
    try {
        $sonuc = bertAnalizEt($yorum);
        return ['sonuc' => $sonuc, 'kayit' => analizMotorKaydi('berturk_8b_int8', '8B INT8', $baslangic)];
    } catch (Throwable $hata) {
        $kod = analizGuvenliHataKodu($hata);
    }

    try {
        require_once dirname(__DIR__) . '/motor/yedek7b2/motor.php';
        $sonuc = analizSonucunuDogrula(yedek7b2AnalizEt($yorum));
        $kayit = analizMotorKaydi('php_7b2', '7B.2 yargi_kanit', $baslangic, $kod);
        analizTeknikOlayYaz($kayit);
        return ['sonuc' => $sonuc, 'kayit' => $kayit];
    } catch (Throwable) {
        $kayit = analizMotorKaydi('unknown', null, $baslangic, $kod);
        analizTeknikOlayYaz($kayit);
        analizTeknikOlayYaz(analizMotorKaydi('unknown', null, $baslangic, 'fallback_failed'));
        throw new RuntimeException('Yorumunuz şu anda analiz edilemedi. Lütfen tekrar deneyin.');
    }
}

function analizMotorKaydi(string $motor, ?string $surum, int $baslangic, ?string $hata = null): array
{
    return ['motor' => $motor, 'model_surumu' => $surum, 'sure_ms' => (int) round((hrtime(true) - $baslangic) / 1_000_000),
        'fallback' => $hata !== null, 'hata_kodu' => $hata];
}

function analizGuvenliHataKodu(Throwable $hata): string
{
    return in_array($hata->getMessage(), DOKU_ANALIZ_HATA_KODLARI, true) ? $hata->getMessage() : 'bert_unknown';
}

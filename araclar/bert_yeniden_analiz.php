<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../baglanti.php';
require_once __DIR__ . '/../lib/bert_analiz.php';

function cliJson(mixed $veri): string
{
    return json_encode($veri, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

function cliAyarlar(array $argv): array
{
    $izinli = ['dry-run', 'apply', 'expect-count', 'expect-sha256', 'backup', 'restore', 'python', 'worker', 'timeout'];
    $ayar = [];
    foreach (array_slice($argv, 1) as $arg) {
        $parcalar = explode('=', $arg, 2);
        $ad = substr($parcalar[0], 2);
        if (!str_starts_with($arg, '--') || !in_array($ad, $izinli, true) || isset($ayar[$ad])) {
            throw new RuntimeException('CLI seçeneği geçersiz.');
        }
        $bayrak = in_array($ad, ['dry-run', 'apply'], true);
        if ($bayrak !== (count($parcalar) === 1) || (!$bayrak && $parcalar[1] === '')) {
            throw new RuntimeException('Seçenek biçimi geçersiz.');
        }
        $ayar[$ad] = $bayrak ? true : $parcalar[1];
    }
    if (isset($ayar['apply'], $ayar['dry-run']) || (isset($ayar['restore']) && !isset($ayar['apply']))) {
        throw new RuntimeException('Uygulama ve önizleme kipleri birlikte kullanılamaz.');
    }
    return $ayar;
}

function cliSatirlariOku(PDO $pdo, bool $kilit = false): array
{
    if ($kilit) {
        // Manuel düzenlemeyle aynı sıra: önce yorum, sonra düzeltme durumu.
        $pdo->query('SELECT id FROM yorumlar ORDER BY id FOR UPDATE')->fetchAll(PDO::FETCH_COLUMN);
    }
    return $pdo->query(
        'SELECT y.id,y.yorum,y.duygu,y.kategoriler,y.sikayetler,COALESCE(d.revizyon,0) AS duzeltme_revizyonu
         FROM yorumlar y LEFT JOIN yorum_analiz_duzeltmeleri d ON d.yorum_id=y.id
         WHERE COALESCE(d.aktif,0)=0 ORDER BY y.id'
        . ($kilit ? ' FOR UPDATE' : '')
    )->fetchAll(PDO::FETCH_ASSOC);
}

/** İki farklı JSON biçimini aynı analiz dizisine dönüştürür. */
function cliAnaliziOku(array $satir): array
{
    $sonuc = [
        'duygu' => $satir['duygu'],
        'kategoriler' => json_decode($satir['kategoriler'], false, 8, JSON_THROW_ON_ERROR),
        'sikayetler' => json_decode($satir['sikayetler'], false, 8, JSON_THROW_ON_ERROR),
    ];
    return cliKanonikAnaliz($sonuc);
}

function cliKanonikAnaliz(mixed $sonuc): array
{
    $sonuc = analizSonucunuDogrula($sonuc);
    sort($sonuc['kategoriler'], SORT_STRING);
    sort($sonuc['sikayetler'], SORT_STRING);
    return $sonuc;
}

function cliYazimiBaslat(PDO $pdo): void
{
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->beginTransaction();
}

function cliDosyaYolu(string $yol, bool $var): string
{
    if (preg_match('~^(?:/|[A-Za-z]:[\\\\/])~', $yol) !== 1) {
        throw new RuntimeException('Mutlak bir özel dosya yolu gerekli.');
    }
    $gercek = realpath($var ? $yol : dirname($yol));
    if ($gercek === false || ($var && !is_file($gercek))) {
        throw new RuntimeException('Özel dosya veya üst dizin bulunamadı.');
    }
    $dosya = $var ? $gercek : $gercek . DIRECTORY_SEPARATOR . basename($yol);
    $normal = str_replace('\\', '/', $dosya);
    if (PHP_OS_FAMILY === 'Windows') {
        $normal = strtolower($normal);
    }
    $parcalar = explode('/', $normal);
    $proje = str_replace('\\', '/', dirname(__DIR__));
    if (PHP_OS_FAMILY === 'Windows') {
        $proje = strtolower($proje);
    }
    if (in_array('public_html', $parcalar, true) || str_starts_with($normal, $proje . '/')) {
        throw new RuntimeException('Analiz yedeği web dizininin dışında tutulmalı.');
    }
    return $dosya;
}

function cliIsciAnalizi(array $satirlar, array $ayar): array
{
    if (!function_exists('proc_open')) {
        throw new RuntimeException('Python işçisi için proc_open etkin olmalı.');
    }
    $bert = bertAyarlariOku();
    if (isset($ayar['python']) !== isset($ayar['worker'])) {
        throw new RuntimeException('Önceki işçi kullanılacaksa --python ve --worker birlikte gerekli.');
    }
    $python = $ayar['python'] ?? $bert['python'];
    bertOzelYol($python);
    $isci = bertOzelYol($ayar['worker'] ?? $bert['script']);
    $komut = [$python, '-B', $isci, '--count', (string) count($satirlar)];
    if (!isset($ayar['worker'])) {
        array_push($komut, '--asset-dir', $bert['asset_dir']);
    }
    $sinir = filter_var($ayar['timeout'] ?? '900', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3600]]);
    if ($sinir === false) {
        throw new RuntimeException('İşçi süre sınırı geçersiz.');
    }

    $dizin = $bert['lock_dir'] . '/toplu-' . bin2hex(random_bytes(12));
    try {
        $kilit = bertSurecKilidiAl($bert['lock_dir']);
    } catch (RuntimeException) {
        throw new RuntimeException('Boş Python işçi yuvası yok. Yazım yapılmadı.');
    }
    $eskiMaske = umask(0077);
    try {
        if (!mkdir($dizin, 0700)) {
            throw new RuntimeException('Geçici çalışma dizini oluşturulamadı.');
        }
        $in = $dizin . '/in.jsonl';
        $out = $dizin . '/out.jsonl';
        $progress = $dizin . '/progress';
        $dosya = fopen($in, 'xb');
        if ($dosya === false) {
            throw new RuntimeException('Geçici girdi oluşturulamadı.');
        }
        try {
            foreach ($satirlar as $satir) {
                $metin = $satir['yorum'];
                if (trim($metin) === '' || metinUzunlugu($metin) > DOKU_YORUM_MAX) {
                    throw new RuntimeException('Mevcut bir yorum analiz sınırını karşılamıyor. Yazım yapılmadı.');
                }
                $satirJson = cliJson(['text' => $metin]) . "\n";
                if (fwrite($dosya, $satirJson) !== strlen($satirJson)) {
                    throw new RuntimeException('Geçici girdi yazılamadı.');
                }
            }
        } finally {
            fclose($dosya);
        }

        $io = [['file', $in, 'rb'], ['file', $out, 'wb'], ['file', $progress, 'wb']];
        $env = bertSurecOrtami();
        if (isset($ayar['worker']) && ($cfg = getenv('INEGOL_BERT_SERVICE_CONFIG')) !== false) {
            $env['INEGOL_BERT_SERVICE_CONFIG'] = $cfg;
        }
        $proc = @proc_open($komut, $io, $pipes, null, $env, ['bypass_shell' => true]);
        if (!is_resource($proc)) {
            throw new RuntimeException('ONNX işçisi başlatılamadı.');
        }

        $son = hrtime(true) + $sinir * 1_000_000_000;
        $bildirilen = 0;
        try {
            do {
                if (hrtime(true) >= $son) {
                    throw new RuntimeException('ONNX işçisi süre sınırını aştı. Yazım yapılmadı.');
                }
                $durum = proc_get_status($proc);
                $rapor = file_get_contents($progress) ?: '';
                preg_match_all('/^([0-9]+)\/[0-9]+$/m', $rapor, $eslesen);
                $ilerleme = (int) (end($eslesen[1]) ?: 0);
                if ($ilerleme > $bildirilen) {
                    fwrite(STDERR, 'Analiz: ' . $ilerleme . '/' . count($satirlar) . "\n");
                    $bildirilen = $ilerleme;
                }
                if ($durum['running']) {
                    usleep(200_000);
                }
            } while ($durum['running']);
        } finally {
            $aktif = proc_get_status($proc);
            if ($aktif['running']) {
                bertSureciSonlandir($proc, $aktif['pid']);
            }
            proc_close($proc);
        }

        if ($durum['exitcode'] !== 0) {
            throw new RuntimeException('ONNX işçisi başarısız oldu. Yazım yapılmadı.');
        }
        $lines = file($out, FILE_IGNORE_NEW_LINES);
        if ($lines === false || count($lines) !== count($satirlar)) {
            throw new RuntimeException('ONNX sonuç adedi beklenen kayıt sayısı ile uyuşmuyor.');
        }
        return array_map(static function (string $line): array {
            $nesne = json_decode($line, false, 8, JSON_THROW_ON_ERROR);
            return cliKanonikAnaliz($nesne instanceof stdClass ? (array) $nesne : null);
        }, $lines);
    } finally {
        umask($eskiMaske);
        foreach ([$in ?? null, $out ?? null, $progress ?? null] as $dosya) {
            if ($dosya !== null && is_file($dosya)) {
                unlink($dosya);
            }
        }
        if (is_dir($dizin)) {
            rmdir($dizin);
        }
        fclose($kilit);
    }
}

function cliYedekOlustur(string $yol, array $paket): void
{
    $maske = umask(0077);
    try {
        $f = @fopen($yol, 'xb');
        if ($f === false) {
            throw new RuntimeException('Yedek oluşturulamadı veya zaten mevcut.');
        }
        try {
            $satir = cliJson($paket) . "\n";
            if (fwrite($f, $satir) !== strlen($satir) || !fflush($f) || !fsync($f)) {
                throw new RuntimeException('Yedek tamamlanamadı.');
            }
        } finally {
            fclose($f);
        }
    } finally {
        umask($maske);
    }
}

function cliGeriAl(PDO $pdo, string $yol, string $db): int
{
    $yedek = json_decode((string) file_get_contents(cliDosyaYolu($yol, true)), true, 16, JSON_THROW_ON_ERROR);
    if (($yedek['surum'] ?? null) !== 1 || ($yedek['veritabani'] ?? null) !== $db || !is_array($yedek['satirlar'] ?? null)) {
        throw new RuntimeException('Yedek dosyası bu veritabanına ait değil.');
    }
    cliYazimiBaslat($pdo);
    $oku = $pdo->prepare('SELECT yorum, duygu, kategoriler, sikayetler FROM yorumlar WHERE id = ? FOR UPDATE');
    $yaz = $pdo->prepare('UPDATE yorumlar SET duygu = ?, kategoriler = ?, sikayetler = ? WHERE id = ?');
    $duzeltmeOku = $pdo->prepare('SELECT aktif,revizyon FROM yorum_analiz_duzeltmeleri WHERE yorum_id=? FOR UPDATE');
    foreach ($yedek['satirlar'] as $satir) {
        $id = $satir['id'];
        $oku->execute([$id]);
        $mevcut = $oku->fetch(PDO::FETCH_ASSOC);
        $duzeltmeOku->execute([$id]);
        $duzeltme = $duzeltmeOku->fetch(PDO::FETCH_ASSOC);
        if (!empty($duzeltme['aktif']) || (int) ($duzeltme['revizyon'] ?? 0) !== (int) ($satir['duzeltme_revizyonu'] ?? 0)) {
            throw new RuntimeException('Yedekten sonra manuel analiz değişmiş. Geri dönüş durduruldu.');
        }
        if (!$mevcut || hash('sha256', $mevcut['yorum']) !== $satir['yorum_sha256']
            || cliAnaliziOku($mevcut) !== cliKanonikAnaliz($satir['sonra'])) {
            throw new RuntimeException('Yedekten sonra analiz veya yorum değişmiş. Geri dönüş durduruldu.');
        }
        cliAnaliziOku($satir['once']);
        $once = $satir['once'];
        $yaz->execute([$once['duygu'], $once['kategoriler'], $once['sikayetler'], $id]);
    }
    $pdo->commit();
    return count($yedek['satirlar']);
}

try {
    $ayar = cliAyarlar($argv);
    $pdo = veritabaniBaglantisiAc();
    $db = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
    $engine = $pdo->query("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'yorumlar'")->fetchColumn();
    if ($engine !== 'InnoDB') {
        throw new RuntimeException('Yorum tablosu InnoDB işlem desteği sağlamıyor.');
    }
    if (isset($ayar['restore'])) {
        echo cliJson(['geri_alinan' => cliGeriAl($pdo, $ayar['restore'], $db)]) . "\n";
        exit;
    }

    $satirlar = cliSatirlariOku($pdo);
    $adet = count($satirlar);
    if ($adet === 0) {
        throw new RuntimeException('Yeniden analiz edilecek yorum bulunamadı.');
    }
    $sha = hash('sha256', cliJson($satirlar));
    $uygula = isset($ayar['apply']);
    if ($uygula && (($ayar['expect-count'] ?? '') !== (string) $adet || ($ayar['expect-sha256'] ?? '') !== $sha || !isset($ayar['backup']))) {
        throw new RuntimeException('Önizleme adedi, SHA-256 veya özel yedek yolu eksik ya da veri değişmiş.');
    }
    $yedekYolu = $uygula ? cliDosyaYolu($ayar['backup'], false) : null;
    if ($yedekYolu !== null && (file_exists($yedekYolu) || is_link($yedekYolu))) {
        throw new RuntimeException('Yeni bir yedek dosyası adı gerekli.');
    }

    $oncesi = array_map('cliAnaliziOku', $satirlar);
    $basla = hrtime(true);
    $tahmin = cliIsciAnalizi($satirlar, $ayar);
    $analizSn = (hrtime(true) - $basla) / 1e9;
    $farklar = [];
    $ornekler = [];
    $duygu = array_fill_keys(DOKU_DUYGULAR, 0);
    $yeniDuygu = $duygu;
    $degisen = array_fill_keys(['duygu', 'kategoriler', 'sikayetler'], 0);
    foreach ($satirlar as $i => $satir) {
        $once = $oncesi[$i];
        $sonra = $tahmin[$i];
        $duygu[$once['duygu']]++;
        $yeniDuygu[$sonra['duygu']]++;
        if ($once !== $sonra) {
            foreach ($degisen as $alan => &$sayi) {
                $sayi += (int) ($once[$alan] !== $sonra[$alan]);
            }
            unset($sayi);
            $id = (int) $satir['id'];
            $farklar[] = ['id' => $id, 'yorum_sha256' => hash('sha256', $satir['yorum']),
                'once' => array_intersect_key($satir, $degisen), 'sonra' => $sonra,
                'duzeltme_revizyonu' => (int) $satir['duzeltme_revizyonu']];
            if (count($ornekler) < 20) {
                $ornekler[] = ['id' => $id, 'once' => $once, 'sonra' => $sonra];
            }
        }
    }

    if ($uygula && $farklar) {
        cliYazimiBaslat($pdo);
        if (!hash_equals($sha, hash('sha256', cliJson(cliSatirlariOku($pdo, true))))) {
            throw new RuntimeException('Veriler analiz sırasında değişti. Yazım geri alındı.');
        }
        cliYedekOlustur($yedekYolu, ['surum' => 1, 'veritabani' => $db, 'satirlar' => $farklar]);
        $yaz = $pdo->prepare('UPDATE yorumlar SET duygu = ?, kategoriler = ?, sikayetler = ? WHERE id = ?');
        foreach ($farklar as $satir) {
            $yeni = $satir['sonra'];
            $yaz->execute([$yeni['duygu'], cliJson($yeni['kategoriler']), cliJson($yeni['sikayetler']), $satir['id']]);
        }
        $pdo->commit();
    }

    echo cliJson([
        'kip' => $uygula ? 'apply' : 'dry-run', 'adet' => $adet, 'snap_sha256' => $sha, 'degisen' => count($farklar),
        'alan_degisimleri' => $degisen, 'once_duygu' => $duygu, 'sonra_duygu' => $yeniDuygu,
        'manuel_atlanan' => (int) $pdo->query('SELECT COUNT(*) FROM yorum_analiz_duzeltmeleri WHERE aktif=1')->fetchColumn(),
        'ornek_farklar' => $ornekler, 'analiz_sn' => $analizSn, 'yazilan' => $uygula ? count($farklar) : 0,
    ]) . "\n";
} catch (Throwable $hata) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $mesaj = get_class($hata) === RuntimeException::class ? $hata->getMessage() : 'Yeniden analiz tamamlanamadı.';
    fwrite(STDERR, $mesaj . "\n");
    exit(1);
}

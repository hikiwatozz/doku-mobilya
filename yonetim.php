<?php
declare(strict_types=1);
require_once __DIR__.'/baglanti.php';
require_once __DIR__.'/lib/sayfa_kontrol.php';
require_once __DIR__.'/lib/yonetim_analiz.php';

// Anahtar özeti sunum dizininin dışında kalır. Kurulum yalnız CLI üzerinden.
$dosya = defined('DOKU_YONETIM_PAROLA_DOSYASI') ? DOKU_YONETIM_PAROLA_DOSYASI
    : dirname(__DIR__) . '/.inegol-yonetim-v11';
if (PHP_SAPI === 'cli') {
    if (($argv[1] ?? '') !== 'kur') exit(1);
    umask(0077);
    $anahtar = bin2hex(random_bytes(20));
    $f = @fopen($dosya, 'x');
    if (!$f) exit("Anahtar mevcut veya yazılamıyor. Değişiklik yapılmadı.\n");
    $hash = password_hash($anahtar, PASSWORD_DEFAULT);
    if (fwrite($f,$hash) !== strlen($hash)) exit(1);
    fclose($f);
    echo "Yönetici parolasını özel olarak kaydet (tekrar gösterilmez)\n$anahtar\n";
    exit;
}
try {
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header("Content-Security-Policy: form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    if (!is_readable($dosya)) { http_response_code(404); exit; }
    $hash = file_get_contents($dosya);
    session_name(defined('DOKU_YONETIM_OTURUMU') ? DOKU_YONETIM_OTURUMU : 'INEGOLADMIN');
    oturumBaslat();
    $csrf = csrfTokenAl($_SESSION);
    $admin = ($_SESSION['bitis'] ?? 0) > time() && ($_SESSION['imza'] ?? '') === hash('sha256',$hash);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf,$_POST['csrf'])) {
            http_response_code(403);
            exit('Form süresi doldu.');
        }
        $islem = $_POST['islem'] ?? '';
        $incelemeSayfa = filter_var($_POST['inceleme_sayfa'] ?? null, FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]);
        $incelemeDonus = $incelemeSayfa ? 'yonetim.php?inceleme=1&sayfa=' . $incelemeSayfa . '#yorum-yonetimi' : null;
        if ($islem === 'giris') {
            if (!is_string($_POST['parola'] ?? null) || !password_verify($_POST['parola'],$hash)) {
                http_response_code(403);
                exit('Giriş başarısız.');
            }
            session_regenerate_id(true);
            $_SESSION = ['bitis'=>time()+900,'imza'=>hash('sha256',$hash)];
        } elseif ($islem === 'cikis') {
            $_SESSION = [];
            session_destroy();
        } elseif (in_array($islem, ['analiz_duzelt', 'analiz_geri', 'analiz_indir'], true)) {
            if (!$admin) {
                http_response_code(403);
                exit('İşleme izin verilmedi.');
            }
            if ($islem === 'analiz_indir') {
                if (($_POST['onay'] ?? '') !== '1') {
                    http_response_code(400);
                    exit('Dışa aktarma uyarısını onaylayın.');
                }
                $json = json_encode(yonetimAnalizVerisiniAktar(veritabaniBaglantisiAc()),
                    JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
                header('Content-Type: application/json; charset=UTF-8');
                header('Content-Disposition: attachment; filename="duzeltilen-yorumlar.json"');
                header('X-Content-Type-Options: nosniff');
                echo $json, "\n";
                exit;
            }
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $imza = $_POST['analiz_imza'] ?? null;
            if ($id === false || !is_string($imza) || preg_match('/\\A[0-9a-f]{64}\\z/', $imza) !== 1) {
                http_response_code(400);
                exit('Geçersiz analiz isteği.');
            }
            try {
                [$analiz, $gerekce] = $islem === 'analiz_duzelt' ? yonetimAnalizFormunuOku($_POST) : [null, null];
                yonetimAnalizDuzenle(veritabaniBaglantisiAc(), $id, $imza, $analiz, $gerekce);
                flashMesajYaz($_SESSION, $analiz === null ? 'Orijinal analiz geri yüklendi.' : 'Manuel analiz kaydedildi.');
            } catch (DomainException $hata) {
                flashMesajYaz($_SESSION, $hata->getMessage());
            }
            header('Location: ' . ($incelemeDonus ?? ('yonetim.php?yorum_id=' . $id . '#yorum-' . $id)), true, 303);
            exit;
        } else {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$admin || $id <= 3000 || !in_array($islem,['sil','geri'],true) ||
                ($islem==='sil' && ($_POST['onay'] ?? '')!=='1')) {
                http_response_code(403);
                exit('İşleme izin verilmedi.');
            }
            $pdo=veritabaniBaglantisiAc();
            $q=$pdo->prepare('INSERT INTO yorum_islemleri (yorum_id,gizli) SELECT id,? FROM yorumlar WHERE id=? AND id>3000');
            $q->execute([(int)($islem==='sil'),$id]);
            flashMesajYaz($_SESSION,$q->rowCount() ? "Yorum #$id güncellendi." : 'Yorum bulunamadı.');
        }
        header('Location: ' . ($incelemeDonus ?? 'yonetim.php'), true, 303);
        exit;
    }
    $vm = ['csrf'=>$csrf,'admin'=>$admin,'mesaj'=>flashMesajAl($_SESSION)];
    if ($admin) {
        $pdo=veritabaniBaglantisiAc();
        $id = filter_input(INPUT_GET, 'yorum_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $sayfa = filter_input(INPUT_GET, 'sayfa', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
        $vm['inceleme'] = ($_GET['inceleme'] ?? '') === '1';
        $vm += yonetimAnalizListesi($pdo, $id, $sayfa, $vm['inceleme']);
        $vm['yorum_id'] = $id;
        $vm['analiz_durumu'] = yonetimAnalizDurumu($pdo);
    }
    sablonuYukle(__DIR__.'/templates/yonetim.php',$vm);
} catch (Throwable) {
    guvenliHataYaniti('Yönetim işlemi tamamlanamadı.',500);
}

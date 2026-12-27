<?php
declare(strict_types=1);
require_once __DIR__.'/baglanti.php';
require_once __DIR__.'/lib/sayfa_kontrol.php';

// Anahtar özeti sunum dizininin dışında kalır. Kurulum yalnız CLI üzerinden.
$dosya = dirname(__DIR__).'/.inegol-yonetim-v11';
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
    session_name('INEGOLADMIN');
    oturumBaslat();
    $csrf = csrfTokenAl($_SESSION);
    $admin = ($_SESSION['bitis'] ?? 0) > time() && ($_SESSION['imza'] ?? '') === hash('sha256',$hash);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf,$_POST['csrf'])) {
            http_response_code(403);
            exit('Form süresi doldu.');
        }
        $islem = $_POST['islem'] ?? '';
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
        header('Location: yonetim.php',true,303);
        exit;
    }
    $vm = ['csrf'=>$csrf,'admin'=>$admin,'mesaj'=>flashMesajAl($_SESSION)];
    if ($admin) {
        $pdo=veritabaniBaglantisiAc();
        $vm['liste']=$pdo->query('SELECT y.id,y.isim,y.yorum,y.tarih,u.ad,('.GORUNUR.') AS aktif
            FROM yorumlar y JOIN urunler u ON u.id=y.urun_id WHERE y.id>3000 ORDER BY y.id DESC')->fetchAll();
    }
    sablonuYukle(__DIR__.'/templates/yonetim.php',$vm);
} catch (Throwable) {
    guvenliHataYaniti('Yönetim işlemi tamamlanamadı.',500);
}

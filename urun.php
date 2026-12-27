<?php
declare(strict_types=1);
require_once __DIR__.'/baglanti.php';
require_once __DIR__.'/lib/sayfa_kontrol.php';
try {
    oturumBaslat();
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $pdo = veritabaniBaglantisiAc();
    $urun = array_column(urunleriGetir($pdo), null, 'id')[$id ?: 0] ?? null;
    if (!$urun) {
        guvenliHataYaniti('Ürün bulunamadı.',404);
        exit;
    }
    $vm = yorumlariListele($pdo, [], (int)($_GET['sayfa'] ?? 1), 12, $id);
    $q = $pdo->prepare('SELECT AVG(y.puan) FROM yorumlar y WHERE y.urun_id=? AND '.GORUNUR);
    $q->execute([$id]);
    $vm['ortalama'] = (float)$q->fetchColumn();
    $vm['urun'] = $urun;
    $vm['csrf'] = csrfTokenAl($_SESSION);
    $vm['mesaj'] = flashMesajAl($_SESSION);
    $vm['form_verisi'] = $_SESSION['yorum_form'] ?? [];
    $vm['form_hatasi'] = isset($_SESSION['yorum_form']);
    unset($_SESSION['yorum_form']);
    sablonuYukle(__DIR__.'/templates/urun.php',$vm);
} catch (Throwable) {
    guvenliHataYaniti('Ürün bilgileri alınamadı.',500);
}

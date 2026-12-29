<?php

declare(strict_types=1);

require_once __DIR__ . '/baglanti.php';
require_once __DIR__ . '/lib/sayfa_kontrol.php';
require_once __DIR__ . '/lib/yorum_ekle_servisi.php';

/** Gönderim sonrasında aynı formun gösterildiği sayfaya dön. */
function yorumYonlendirmeHedefi(): int
{
    $id = filter_var($_POST['urun_id'] ?? null, FILTER_VALIDATE_INT);
    return ($_POST['detay'] ?? '') === '1' && $id >= 1 && $id <= DOKU_URUN_ADEDI ? $id : 0;
}

function yorumSonrasiYonlendir(int $urunId): never
{
    $hedef = $urunId > 0 ? "urun.php?id=$urunId#yorum-formu" : 'index.php#yorum-bildirimi';
    header('Location: ' . $hedef, true, 303);
    exit;
}

oturumBaslat();
$hedef = yorumYonlendirmeHedefi();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    flashMesajYaz($_SESSION, 'Yorum göndermek için ana sayfadaki formu kullanın.');
    yorumSonrasiYonlendir(0);
}

try {
    $pdo = veritabaniBaglantisiAc();
    $sonuc = yorumGonderiminiIsle($pdo, $_POST, $_SESSION);
    flashMesajYaz($_SESSION, $sonuc['mesaj']);
    $basarili = $sonuc['ok'];
} catch (Throwable) {
    flashMesajYaz($_SESSION, 'Yorum kaydedilemedi. Lütfen tekrar deneyin.');
    $basarili = false;
}

if ($basarili) {
    unset($_SESSION['yorum_form']);
} elseif (csrfTokenDogrula($_SESSION, $_POST['csrf'] ?? null)) {
    yorumFormTaslaginiKaydet($_SESSION, $hedef, $_POST);
}

yorumSonrasiYonlendir($hedef);

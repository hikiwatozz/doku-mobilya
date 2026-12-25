<?php

declare(strict_types=1);

require_once __DIR__ . '/baglanti.php';
require_once __DIR__ . '/lib/sayfa_kontrol.php';
require_once __DIR__ . '/lib/yorum_ekle_servisi.php';

/**
 * Göreli yönlendirme ile ana sayfaya döner (PRG — Post/Redirect/Get).
 */
function anasayfayaYonlendir(): never
{
    header('Location: index.php', true, 303);
    exit;
}

oturumBaslat();

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    flashMesajYaz($_SESSION, 'Yorum göndermek için ana sayfadaki formu kullanın.');
    anasayfayaYonlendir();
}

try {
    $pdo = veritabaniBaglantisiAc();
    $sonuc = yorumGonderiminiIsle($pdo, $_POST, $_SESSION);
    flashMesajYaz($_SESSION, $sonuc['mesaj']);
} catch (RuntimeException $e) {
    flashMesajYaz($_SESSION, $e->getMessage());
} catch (Throwable) {
    flashMesajYaz($_SESSION, 'Yorum kaydedilirken beklenmeyen bir hata oluştu. Lütfen tekrar deneyin.');
}

anasayfayaYonlendir();

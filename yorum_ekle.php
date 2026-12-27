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
    $id = filter_var($_POST['urun_id'] ?? null, FILTER_VALIDATE_INT);
    $detay = ($_POST['detay'] ?? '') === '1' && $id >= 1 && $id <= 12;
    header('Location: '.($detay ? "urun.php?id=$id#yorum-formu" : 'index.php'), true, 303);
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
    if (!$sonuc['ok'] && ($_POST['detay'] ?? '') === '1') {
        $_SESSION['yorum_form'] = [];
        foreach (['isim','puan','yorum'] as $alan) {
            if (isset($_POST[$alan]) && is_string($_POST[$alan])) $_SESSION['yorum_form'][$alan] = substr($_POST[$alan], 0, 2000);
        }
    }
} catch (RuntimeException $e) {
    flashMesajYaz($_SESSION, $e->getMessage());
    if (($_POST['detay'] ?? '') === '1') $_SESSION['yorum_form'] = [];
} catch (Throwable) {
    flashMesajYaz($_SESSION, 'Yorum kaydedilirken beklenmeyen bir hata oluştu. Lütfen tekrar deneyin.');
    if (($_POST['detay'] ?? '') === '1') $_SESSION['yorum_form'] = [];
}

anasayfayaYonlendir();

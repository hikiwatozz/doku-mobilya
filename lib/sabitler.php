<?php

declare(strict_types=1);

const DOKU_DUYGULAR = ['olumlu', 'olumsuz', 'notr', 'karisik'];
const DOKU_KONULAR = ['kargo', 'kalite', 'montaj', 'fiyat', 'musteri_hizmetleri', 'konfor'];

const DOKU_URUN_ADEDI = 12;
const DOKU_YORUM_ADEDI = 3000;
const DOKU_YENI_YORUM_BASLANGIC_ID = 3001;

const DOKU_PUAN_MIN = 1;
const DOKU_PUAN_MAX = 5;
const DOKU_ISIM_MIN = 2;
const DOKU_ISIM_MAX = 50;
const DOKU_YORUM_MIN = 3;
const DOKU_YORUM_MAX = 500;

const DOKU_ANASAYFA_YORUM_LIMIT = 5;
const DOKU_LISTE_SAYFA_BOYUTU = 20;

const DOKU_URUN_KATEGORI_GRUPLARI = [
    1 => 'Oturma Odası',
    2 => 'Oturma Odası',
    3 => 'Oturma Odası',
    4 => 'Yatak Odası',
    5 => 'Yatak Odası',
    6 => 'Yatak Odası',
    7 => 'Yemek Odası',
    8 => 'Yemek Odası',
    9 => 'Yemek Odası',
    10 => 'Çalışma Odası',
    11 => 'Çalışma Odası',
    12 => 'Çalışma Odası',
];

const DOKU_ILK_URUN_IPUCLARI = [
    1 => 'koltuk',
    4 => 'yatak',
    7 => 'yemek masası',
    10 => 'çalışma masası',
];

/**
 * mbstring yoksa temel UTF-8 karakter sayısını döndürür; üretimde mbstring zorunludur.
 */
function metinUzunlugu(string $metin): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($metin, 'UTF-8');
    }

    $eslesme = preg_match_all('/./us', $metin);
    return $eslesme === false ? strlen($metin) : $eslesme;
}

/**
 * Küçük harfe çevirme yardımcısı (Türkçe uyumlu).
 */
function kucukHarf(string $metin): string
{
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($metin, 'UTF-8');
    }

    return strtolower($metin);
}

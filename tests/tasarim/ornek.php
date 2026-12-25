<?php
declare(strict_types=1);

// Yalnız yerel şablon önizlemesi için sabit örnekler.
function dokuOrnekUrunler(): array
{
    $adlar = ['Ada Koltuk', 'Liman Koltuk', 'Kıyı Koltuk', 'Duru Yatak', 'Işık Yatak', 'Rota Yatak', 'Açık Yemek Masası', 'Koru Yemek Masası', 'Sahil Yemek Masası', 'Çizgi Çalışma Masası', 'İlmek Çalışma Masası', 'Yamaç Çalışma Masası'];
    $kategoriler = ['Oturma Odası', 'Yatak Odası', 'Yemek Odası', 'Çalışma Odası'];
    $urunler = [];
    foreach ($adlar as $i => $ad) {
        $urunler[] = ['id' => $i + 1, 'ad' => $ad, 'kategori' => $kategoriler[intdiv($i, 3)], 'fiyat' => 12990 + $i * 850, 'aciklama' => 'Günlük kullanım için sade tasarım.'];
    }
    return $urunler;
}

function dokuOrnekYorumlar(bool $bos = false): array
{
    if ($bos) { return []; }
    $urunler = dokuOrnekUrunler();
    $ornekler = [
        ['yorum' => 'Koltuk rahat ve kaliteli.', 'duygu' => 'olumlu', 'kategoriler' => ['konfor', 'kalite'], 'sikayetler' => [], 'puan' => 5],
        ['yorum' => 'Koltuk kaliteli ama kargo geç geldi.', 'duygu' => 'karisik', 'kategoriler' => ['kalite', 'kargo'], 'sikayetler' => ['kargo'], 'puan' => 4],
        ['yorum' => 'Montaj çok geç tamamlandı.', 'duygu' => 'olumsuz', 'kategoriler' => ['montaj'], 'sikayetler' => ['montaj'], 'puan' => 2],
        ['yorum' => 'Ürünü inceledim.', 'duygu' => 'notr', 'kategoriler' => [], 'sikayetler' => [], 'puan' => 3],
    ];
    $sonuc = [];
    for ($i = 0; $i < 25; $i++) {
        $satir = $ornekler[$i % count($ornekler)];
        $satir['id'] = $i + 1;
        $satir['isim'] = 'Örnek ' . ($i + 1);
        $satir['urun_id'] = $i % 12 + 1;
        $satir['urun_adi'] = $urunler[$i % 12]['ad'];
        $sonuc[] = $satir;
    }
    return $sonuc;
}

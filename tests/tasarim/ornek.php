<?php
declare(strict_types=1);

// Yalnız yerel şablon önizlemesi için sabit örnekler.
function dokuOrnekUrunler(): array
{
    return json_decode(file_get_contents(dirname(__DIR__, 2) . '/data/urunler.json'), true, 512, JSON_THROW_ON_ERROR);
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

<?php

declare(strict_types=1);

/**
 * Yalnızca tests/backend/ altında kullanılan geçici örnek analiz fonksiyonu.
 * Üretim kodu bu dosyayı hiçbir koşulda yüklemez.
 *
 * @return array{duygu:string,kategoriler:list<string>,sikayetler:list<string>}
 */
function ornekYorumAnalizEt(string $yorum): array
{
    $metin = function_exists('mb_strtolower') ? mb_strtolower($yorum, 'UTF-8') : strtolower($yorum);

    if (str_contains($metin, 'kaliteli') && str_contains($metin, 'kargo geç')) {
        return [
            'duygu' => 'karisik',
            'kategoriler' => ['kalite', 'kargo'],
            'sikayetler' => ['kargo'],
        ];
    }

    if (str_contains($metin, 'rahat') || str_contains($metin, 'konforlu')) {
        return [
            'duygu' => 'olumlu',
            'kategoriler' => ['konfor'],
            'sikayetler' => [],
        ];
    }

    if (str_contains($metin, 'montaj zor') || str_contains($metin, 'fiyat yüksek')) {
        $kategoriler = [];
        $sikayetler = [];
        if (str_contains($metin, 'montaj')) {
            $kategoriler[] = 'montaj';
            $sikayetler[] = 'montaj';
        }
        if (str_contains($metin, 'fiyat')) {
            $kategoriler[] = 'fiyat';
            $sikayetler[] = 'fiyat';
        }

        return [
            'duygu' => 'olumsuz',
            'kategoriler' => $kategoriler,
            'sikayetler' => $sikayetler,
        ];
    }

    return [
        'duygu' => 'notr',
        'kategoriler' => [],
        'sikayetler' => [],
    ];
}

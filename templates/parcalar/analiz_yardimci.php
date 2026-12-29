<?php

declare(strict_types=1);

const DOKU_PANEL_MIN_ORNEKLEM = 10;

/** En yüksek adet eşitse bütün ortak konuları döndürür. */
function dokuPanelIlkSikayetler(array $adetler): array
{
    $enCok = max($adetler);
    return $enCok > 0 ? array_keys($adetler, $enCok, true) : [];
}

function dokuPanelDilimYolu(float $baslangic, float $bitis): string
{
    $nokta = static function (float $tur, int $yaricap): string {
        $aci = 2 * M_PI * $tur - M_PI / 2;
        return sprintf('%.6F %.6F', 50 + $yaricap * cos($aci), 50 + $yaricap * sin($aci));
    };

    $orta = ($baslangic + $bitis) / 2;
    return 'M ' . $nokta($baslangic, 50) . ' A 50 50 0 0 1 ' . $nokta($orta, 50)
        . ' A 50 50 0 0 1 ' . $nokta($bitis, 50) . ' L ' . $nokta($bitis, 35)
        . ' A 35 35 0 0 0 ' . $nokta($orta, 35) . ' A 35 35 0 0 0 ' . $nokta($baslangic, 35) . ' Z';
}

function dokuPazarlamaOzeti(array $vm): array
{
    $toplam = $vm['toplam'];
    if ($toplam === 0) {
        return [
            'Genel değerlendirme' => 'Bu kapsamda analiz edilebilecek görünür yorum bulunamadı.',
            'Öne çıkan bulgular' => 'Oran ve ortalama hesaplamak için veri yok.',
            'Öncelikli iyileştirme alanları' => 'Bu seçimde bir öncelik belirlenemedi.',
            'Önerilen aksiyonlar' => 'Daha geniş bir yorum grubunu incelemek için filtreleri değiştirin.',
        ];
    }

    $genel = dokuSayi($toplam) . ' görünür yorumda ortalama puan ' . number_format($vm['ortalama'], 2, ',', '.') . ' / 5.';
    if ($toplam < DOKU_PANEL_MIN_ORNEKLEM) {
        $genel .= ' Yorum sayısı az olduğundan oranları bu kapsamla sınırlı yorumlayın.';
    }
    $bulgular = 'Olumlu duygu oranı %' . dokuOran($vm['duygular']['olumlu'], $toplam)
        . ', olumsuz duygu oranı %' . dokuOran($vm['duygular']['olumsuz'], $toplam) . '.';
    $bulgular .= ' En az bir şikâyet içeren ' . dokuSayi($vm['sikayetli']) . ' yorum var (%'
        . dokuOran($vm['sikayetli'], $toplam) . ').';

    $ilk = dokuPanelIlkSikayetler($vm['sikayetler']);
    $konular = dokuTasarimKonular();
    $aksiyonlar = [
        'kalite' => 'Kalite geri bildirimlerinin toplandığı ürünleri ve ürün kontrol kayıtlarını inceleyin.',
        'konfor' => 'Ergonomi ve kullanım deneyimine ilişkin yorumları ürün ekibiyle değerlendirin.',
        'kargo' => 'Teslimat sürelerini ve kargo kaynaklı geri bildirimleri karşılaştırın.',
        'montaj' => 'Kurulum talimatlarını ve montaj hizmetinden gelen geri bildirimleri inceleyin.',
        'fiyat' => 'Fiyat ve değer algısına ilişkin yorumları ürün teklifleriyle birlikte inceleyin.',
        'musteri_hizmetleri' => 'Destek taleplerinde yanıt sürelerini ve takip adımlarını inceleyin.',
    ];
    $oncelik = 'Bu kapsamda kayıtlı şikâyet konusu bulunmuyor.';
    $aksiyon = 'Geri bildirimleri izleyin ve yeni yorumlar geldikçe değerlendirmeyi güncelleyin.';
    if ($ilk !== []) {
        $adet = $vm['sikayetler'][$ilk[0]];
        $adlar = array_map(static fn(string $kod): string => $konular[$kod], $ilk);
        $oncelik = (count($ilk) > 1 ? 'En sık görülen konular ' : 'En sık görülen konu ')
            . implode(', ', $adlar) . ' (' . (count($ilk) > 1 ? 'konu başına ' : '') . dokuSayi($adet)
            . ' yorum, %' . dokuOran($adet, $toplam) . ').';
        $aksiyon = array_map(static fn(string $kod): string => $aksiyonlar[$kod], $ilk);
    }
    return [
        'Genel değerlendirme' => $genel, 'Öne çıkan bulgular' => $bulgular,
        'Öncelikli iyileştirme alanları' => $oncelik, 'Önerilen aksiyonlar' => $aksiyon,
    ];
}

function dokuKarsilastirmaSatirlari(array $urunler): array
{
    $duygular = dokuTasarimDuygular();
    $konular = dokuTasarimKonular();
    $yeterli = min(array_column($urunler, 'adet')) >= DOKU_PANEL_MIN_ORNEKLEM;
    $oran = static fn(int $adet, int $toplam): ?int => $toplam > 0 ? (int) round(1000 * $adet / $toplam) : null;
    $olculer = [
        ['Toplam yorum', 'adet', 0, static fn(array $u): int => $u['adet']],
        ['Ortalama yıldız puanı', 'puan', 1, static fn(array $u): ?int =>
            $u['adet'] > 0 ? (int) round(100 * $u['puan_toplami'] / $u['adet']) : null],
    ];
    foreach ($duygular as $kod => $ad) {
        $yon = ['olumlu' => 1, 'olumsuz' => -1][$kod] ?? 0;
        $olculer[] = [$ad . ' yorum oranı', 'oran', $yon, static fn(array $u): ?int => $oran($u['duygular'][$kod], $u['adet'])];
    }
    $olculer[] = ['Şikâyet içeren yorum oranı', 'oran', -1, static fn(array $u): ?int => $oran($u['sikayetli'], $u['adet'])];
    foreach (['kalite', 'konfor', 'kargo', 'montaj', 'fiyat', 'musteri_hizmetleri'] as $kod) {
        $olculer[] = [$konular[$kod] . ' şikâyeti oranı', 'oran', -1, static fn(array $u): ?int => $oran($u['sikayetler'][$kod], $u['adet'])];
    }
    $olculer[] = ['En sık şikâyet edilen konu', 'metin', 0, static function (array $u) use ($konular): ?string {
        if ($u['adet'] === 0) {
            return null;
        }
        $ilk = dokuPanelIlkSikayetler($u['sikayetler']);
        return $ilk === [] ? 'Şikâyet yok' : implode(', ', array_map(static fn(string $kod): string => $konular[$kod], $ilk));
    }];

    $satirlar = [];
    foreach ($olculer as [$baslik, $format, $yon, $deger]) {
        $degerler = array_map($deger, $urunler);
        $enIyi = $yeterli && $yon !== 0 ? ($yon > 0 ? max($degerler) : min($degerler)) : null;
        $esitlik = $enIyi === null ? 0 : count(array_keys($degerler, $enIyi, true));
        $hucreler = [];
        foreach ($degerler as $v) {
            $metin = $v === null ? '—' : match ($format) {
                'adet' => dokuSayi($v),
                'puan' => number_format($v / 100, 2, ',', '.') . ' / 5',
                'oran' => '%' . number_format($v / 10, 1, ',', '.'),
                default => $v,
            };
            $vurgu = $v !== null && $v === $enIyi && $esitlik < count($urunler);
            $hucreler[] = ['deger' => $metin, 'vurgu' => $vurgu,
                'etiket' => $vurgu ? ($esitlik > 1 ? 'Eşit ' : '') . ($yon > 0 ? 'en yüksek' : 'en düşük') : null];
        }
        $satirlar[] = ['baslik' => $baslik, 'esit' => $esitlik === count($urunler), 'hucreler' => $hucreler];
    }
    return $satirlar;
}

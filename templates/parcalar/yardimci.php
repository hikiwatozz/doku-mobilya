<?php
declare(strict_types=1);

function dokuTasarimH(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dokuTasarimDuygular(): array
{
    return ['olumlu' => 'Olumlu', 'olumsuz' => 'Olumsuz', 'notr' => 'Nötr', 'karisik' => 'Karışık'];
}

function dokuTasarimKonular(): array
{
    return ['kargo' => 'Kargo', 'kalite' => 'Kalite', 'montaj' => 'Montaj', 'fiyat' => 'Fiyat', 'musteri_hizmetleri' => 'Müşteri hizmetleri', 'konfor' => 'Konfor'];
}

function dokuOran(int $adet, int $toplam): string
{
    return number_format($toplam > 0 ? 100 * $adet / $toplam : 0, 1, ',', '.');
}

function dokuSayi(int $sayi): string
{
    return number_format($sayi, 0, ',', '.');
}

function dokuPanelIkonu(string $ad): string
{
    $yollar = [
        'yorum' => '<path d="M4 5h16v11H9l-5 4z"/>',
        'yildiz' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1 6.2-5.5-3-5.5 3 1-6.2L3 9.6l6.2-.9z"/>',
        'arti' => '<circle cx="12" cy="12" r="9"/><path d="M8 12h8m-4-4v8"/>',
        'eksi' => '<circle cx="12" cy="12" r="9"/><path d="M8 12h8"/>',
        'konu' => '<path d="M12 3 2 20h20zM12 9v5m0 3v1"/>',
    ];
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true">' . ($yollar[$ad] ?? '') . '</svg>';
}

function dokuPanelOzetiMetni(array $vm): string
{
    $toplam = (int)($vm['toplam'] ?? 0);
    if (!$toplam) return 'Bu seçim için henüz görünür yorum bulunmuyor. Yorum geldikçe değerlendirme burada güncellenecek.';
    $duygu = $vm['duygular'];
    $sikayet = array_filter($vm['sikayetler'], static fn($n) => $n > 0);
    $metin = 'İncelenen yorum sayısı ' . dokuSayi($toplam) . '. Olumsuz yorumların oranı %' . dokuOran($duygu['olumsuz'], $toplam) . ', olumlu yorumların oranı %' . dokuOran($duygu['olumlu'], $toplam) . '.';
    if ($sikayet) {
        $ilk = array_key_first($sikayet);
        $metin .= ' En sık şikâyet edilen konu ' . strtolower(dokuTasarimKonular()[$ilk]) . ' (' . dokuSayi($sikayet[$ilk]) . ' yorum). Bu konudaki geri bildirimlerin öncelikle incelenmesi önerilir.';
    } else {
        $metin .= ' Bu yorumlarda kayıtlı bir şikâyet konusu bulunmuyor.';
    }
    return $metin;
}

function dokuTasarimGorsel(string $kategori): string
{
    return match ($kategori) {
        'Yatak Odası' => 'yatak.svg',
        'Yemek Odası' => 'yemek-masasi.svg',
        'Çalışma Odası' => 'calisma-masasi.svg',
        default => 'koltuk.svg',
    };
}

function dokuTasarimYorum(array $yorum): void
{
    $duygular = dokuTasarimDuygular();
    $konular = dokuTasarimKonular();
    $duygu = (string) ($yorum['duygu'] ?? '');
    $siniflar = ['olumlu' => '', 'olumsuz' => 'badge-negative', 'notr' => 'badge-neutral', 'karisik' => 'badge-mixed'];
    ?>
    <article class="review-card<?= isset($duygular[$duygu]) ? ' review-card-' . dokuTasarimH($duygu) : '' ?>">
      <div class="badge-row">
        <?php if (isset($duygular[$duygu])): ?>
          <span class="badge <?= dokuTasarimH($siniflar[$duygu]) ?>"><?= dokuTasarimH($duygular[$duygu]) ?></span>
        <?php endif; ?>
        <?php foreach (array_diff(array_unique($yorum['kategoriler'] ?? []), $yorum['sikayetler'] ?? []) as $konu): ?>
          <?php if (isset($konular[$konu])): ?><span class="badge badge-topic"><?= dokuTasarimH($konular[$konu]) ?></span><?php endif; ?>
        <?php endforeach; ?>
        <?php foreach (array_unique($yorum['sikayetler'] ?? []) as $konu): ?>
          <?php if (isset($konular[$konu])): ?><span class="badge badge-complaint">Şikâyet · <?= dokuTasarimH($konular[$konu]) ?></span><?php endif; ?>
        <?php endforeach; ?>
      </div>
      <p class="review-text"><?= dokuTasarimH($yorum['yorum'] ?? '') ?></p>
      <p class="review-meta"><?= dokuTasarimH($yorum['isim'] ?? '') ?> · <?= dokuTasarimH($yorum['urun_adi'] ?? '') ?> ·
        <span class="review-rating"><svg class="rating-star" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="m12 2 3.1 6.3 7 1-5.1 5 1.2 7-6.2-3.3-6.2 3.3 1.2-7-5.1-5 7-1z"/></svg><span><?= dokuTasarimH($yorum['puan'] ?? '') ?>/5<span class="sr-only"> yıldız</span></span></span>
      </p>
    </article>
    <?php
}

function dokuFiltreUrl(string $sayfa, array $parametreler): string
{
    $sorgu = http_build_query(array_filter($parametreler, static fn($v): bool => $v !== '' && $v !== []),
        '', '&', PHP_QUERY_RFC3986);
    return $sayfa . ($sorgu !== '' ? '?' . $sorgu : '');
}

function dokuGizliGetAlanlari(array $parametreler, string $ust = ''): void
{
    foreach ($parametreler as $anahtar => $deger) {
        $ad = $ust === '' ? $anahtar : $ust . '[' . $anahtar . ']';
        if (is_array($deger)) {
            dokuGizliGetAlanlari($deger, $ad);
        } else {
            echo '<input type="hidden" name="' . dokuTasarimH($ad) . '" value="' . dokuTasarimH($deger) . '">';
        }
    }
}

function dokuTasarimSayfaUrl(array $filtre, int $sayfa, array $donus = []): string
{
    $alanlar = ['q', 'duygu', 'konu', 'urun', 'puan', 'urun_kategori', 'sikayet', 'sikayetli', 'sirala'];
    return dokuFiltreUrl('yorumlar.php', array_intersect_key($filtre, array_flip($alanlar))
        + ['sayfa' => $sayfa] + ($donus !== [] ? ['analiz' => $donus] : []));
}

/** Ürün fotoğrafını ve gerçek piksel ölçülerini göreli yoluyla döndürür. */
function urunGorselBilgisi(array $urun, bool $kart = false): array
{
    // SCRIPT_FILENAME, istek URL'si yerine web sunucusunun çalıştırdığı fiziksel giriş dosyasıdır.
    $giris = $_SERVER['SCRIPT_FILENAME'] ?? '';
    $kok = defined('DOKU_WEB_DIZINI') ? DOKU_WEB_DIZINI
        : (PHP_SAPI !== 'cli' && $giris !== '' ? dirname($giris) : dirname(__DIR__, 2));
    $kok = rtrim($kok, '/\\') . '/assets/images/';
    $id = filter_var($urun['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 12]]);
    $adaylar = $kart ? ["urunler/{$id}-card.webp", "urunler/{$id}.webp"] : ["urunler/{$id}.webp"];
    foreach ($adaylar as $dosya) {
        if ($id === false || !is_file($kok . $dosya)) continue;
        $olcu = @getimagesize($kok . $dosya);
        if ($olcu !== false && $olcu[2] === IMAGETYPE_WEBP) {
            return ['src' => 'assets/images/' . $dosya, 'width' => $olcu[0], 'height' => $olcu[1], 'fotograf' => true];
        }
    }
    return ['src' => 'assets/images/' . dokuTasarimGorsel((string) ($urun['kategori'] ?? '')),
        'width' => 660, 'height' => 400, 'fotograf' => false];
}

function urunGorseli(array $urun): string
{
    return substr(urunGorselBilgisi($urun)['src'], strlen('assets/images/'));
}

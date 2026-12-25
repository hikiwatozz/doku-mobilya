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
        <?php foreach (($yorum['kategoriler'] ?? []) as $konu): ?>
          <?php if (isset($konular[$konu])): ?><span class="badge badge-topic"><?= dokuTasarimH($konular[$konu]) ?></span><?php endif; ?>
        <?php endforeach; ?>
        <?php foreach (($yorum['sikayetler'] ?? []) as $konu): ?>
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

function dokuTasarimSayfaUrl(array $filtre, int $sayfa): string
{
    return 'yorumlar.php?' . http_build_query([
        'q' => $filtre['q'] ?? '', 'duygu' => $filtre['duygu'] ?? '',
        'konu' => $filtre['konu'] ?? '', 'sayfa' => $sayfa,
    ], '', '&', PHP_QUERY_RFC3986);
}

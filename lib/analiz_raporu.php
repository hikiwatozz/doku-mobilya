<?php

declare(strict_types=1);

require_once __DIR__ . '/yorum_depo.php';

function analizRaporZamani(): DateTimeImmutable
{
    return new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul'));
}

function analizCsvGuvenliHucre(string $metin): string
{
    // Excel boşluk ve görünmez karakterleri atlayarak formül işaretlerini yorumlayabilir.
    return preg_match('/\A[\p{Z}\p{Cc}\p{Cf}]*(?:[=+@\-＝＋－＠−]|[\t\r\n])/u', $metin) === 1
        ? "'" . $metin : $metin;
}

function analizCsvIndir(PDO $pdo, array $girdi, array $duyguAdlari, array $konuAdlari): void
{
    [$kosullar, $parametreler] = yorumFiltreKosullari(panelYorumFiltreleri($girdi));
    $sorgu = $pdo->prepare('SELECT u.ad, u.kategori, y.puan, y.yorum, y.duygu, y.kategoriler, y.sikayetler
        FROM yorumlar y JOIN urunler u ON u.id = y.urun_id
        WHERE ' . implode(' AND ', $kosullar) . ' ORDER BY y.id DESC');
    $sorgu->execute($parametreler);
    $cikti = fopen('php://output', 'wb');
    if ($cikti === false) {
        throw new RuntimeException('CSV çıktısı açılamadı.');
    }

    $tarih = analizRaporZamani()->format('Y-m-d');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="inegol-yorumlar-' . $tarih . '.csv"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    fwrite($cikti, "\xEF\xBB\xBF");
    fputcsv($cikti, ['Ürün', 'Ürün kategorisi', 'Yıldız puanı', 'Yorum', 'Duygu', 'Konular', 'Şikâyetler'], ';', '"', '', "\r\n");

    $konulariYaz = static fn(mixed $json): string => implode(', ', array_map(
        static fn(string $kod): string => $konuAdlari[$kod], jsonListeCoz($json)
    ));
    while ($satir = $sorgu->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($cikti, array_map('analizCsvGuvenliHucre', [
            $satir['ad'], $satir['kategori'], number_format((int) $satir['puan'], 0, ',', '.'),
            $satir['yorum'], $duyguAdlari[$satir['duygu']] ?? '',
            $konulariYaz($satir['kategoriler']), $konulariYaz($satir['sikayetler']),
        ]), ';', '"', '', "\r\n");
    }
    fclose($cikti);
}

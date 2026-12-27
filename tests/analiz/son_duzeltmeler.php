<?php
declare(strict_types=1);
require_once __DIR__ . '/../../motor/duygu_analizi.php';

// Kullanıcı örnekleri ve aynı dil yapılarını sınayan karşı örnekler.
$vakalar = [
    ['Vida paketi yok', 'olumsuz', ['montaj'], ['montaj']],
    ['kenar kaplamasi kalkmis', 'olumsuz', ['kalite'], ['kalite']],
    ['kapak ustten surtuyor', 'olumsuz', ['kalite'], ['kalite']],
    ['Minder dikişi söküldü', 'olumsuz', ['kalite'], ['kalite']],
    ['Fiyatı iyiymiş', 'olumlu', ['fiyat'], []],
    ['Çekmeceyi açarken tutamaç çıktı', 'olumsuz', ['kalite'], ['kalite']],
    ['Kollarımı dayayınca uzun süre kalkasım gelmiyor', 'olumlu', ['konfor'], []],
    ["kanepe kapiya geldiginde bir kosesi ezilmisti.\nortuyu acinca ayni tarafta dikisin yaninda iz vardi. degisim talebi olusturdum", 'olumsuz', ['kalite'], ['kalite']],
    ['Vidalar eksik', 'olumsuz', ['montaj'], ['montaj']],
    ['Kaplama kalkmış', 'olumsuz', ['kalite'], ['kalite']],
    ['Dikişler sökülmüş', 'olumsuz', ['kalite'], ['kalite']],
    ['Kapak üstten sürttü', 'olumsuz', ['kalite'], ['kalite']],
    ['Fiyatı iyi', 'olumlu', ['fiyat'], []],
];
$hatalar = [];
foreach ($vakalar as [$metin, $duygu, $kategoriler, $sikayetler]) {
    $sonuc = yorumAnalizEt($metin);
    sort($sonuc['kategoriler']); sort($sonuc['sikayetler']);
    sort($kategoriler); sort($sikayetler);
    if ($sonuc !== compact('duygu', 'kategoriler', 'sikayetler')) {
        $hatalar[] = $metin . ' -> ' . json_encode($sonuc, JSON_UNESCAPED_UNICODE);
    }
}
foreach (['Hiç eksik vida yok', 'Kaplama kalkmadı', 'Minder dikişi sökülmedi'] as $metin) {
    $sonuc = yorumAnalizEt($metin);
    if ($sonuc['duygu'] === 'olumsuz' || $sonuc['sikayetler'] !== []) {
        $hatalar[] = $metin . ' -> ' . json_encode($sonuc, JSON_UNESCAPED_UNICODE);
    }
}
if ($hatalar) {
    fwrite(STDERR, implode("\n", $hatalar) . "\n");
    exit(1);
}
echo "16/16 son düzeltme kontrolü geçti.\n";

<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../../lib/yorum_depo.php';
require_once __DIR__ . '/../../templates/parcalar/yardimci.php';
$kontrol = static function (bool $ok, string $ad): void {
    if (!$ok) throw new RuntimeException('BAŞARISIZ ' . $ad);
    echo "GEÇTİ $ad\n";
};
$urunler = [['id'=>1,'ad'=>'A'],['id'=>2,'ad'=>'B']];
$satirlar = [
    ['urun_id'=>1,'puan'=>2,'duygu'=>'karisik','sikayetler'=>'["kargo","kargo","kalite"]'],
    ['urun_id'=>1,'puan'=>4,'duygu'=>'olumlu','sikayetler'=>'[]'],
    ['urun_id'=>2,'puan'=>3,'duygu'=>'olumsuz','sikayetler'=>'["kargo"]'],
];
$p = panelOzetiniHesapla($satirlar,$urunler);
$kontrol($p['toplam'] === array_sum($p['duygular']) && $p['toplam'] === 3, 'Duygu toplamı');
$kontrol(abs($p['ortalama'] - 3) < 0.00001 && $p['sikayetler']['kargo'] === 2 && $p['sikayetler']['kalite'] === 1, 'Ortalama ve tekil şikâyetler');
$kontrol($p['sikayet_sirasi'][0]['sikayetli'] === 1, 'Ürün sıralamasında yorum tek sayılır');
$kontrol(dokuOran(2,3) === '66,7' && dokuOran(0,0) === '0,0', 'Yüzde ve sıfır payda');
$secim = panelOzetiniHesapla($satirlar,$urunler,1);
$kontrol($secim['toplam'] === 2 && $secim['sikayetler']['kargo'] === 1, 'Ürün kapsamı');
$bos = panelOzetiniHesapla([],$urunler);
$kontrol($bos['toplam'] === 0 && str_contains(dokuPanelOzetiMetni($bos),'bulunmuyor'), 'Boş panel');
$kontrol(urunPuanFiltresiNormalizeEt(['urun'=>['1'],'puan'=>'6']) === ['urun'=>'','puan'=>''], 'Geçersiz filtreler');
$kontrol(urunPuanFiltresiNormalizeEt(['urun'=>'02','puan'=>'5']) === ['urun'=>'2','puan'=>'5'], 'Geçerli filtreler');
$yakin = [];
for ($i=0;$i<1000;$i++) {
    $yakin[] = ['urun_id'=>1,'puan'=>$i<1 ? 5 : 4,'duygu'=>'notr','sikayetler'=>'[]'];
    $yakin[] = ['urun_id'=>2,'puan'=>$i<2 ? 5 : 4,'duygu'=>'notr','sikayetler'=>'[]'];
}
$kontrol(panelOzetiniHesapla($yakin,$urunler)['puan_sirasi'][0]['id'] === 2, 'Yuvarlanmamış puan sırası');

$testDb = getenv('PANEL_TEST_DB') ?: '';
$testPort = getenv('PANEL_TEST_PORT') ?: '';
$testUser = getenv('PANEL_TEST_USER') ?: '';
$beklenen = getenv('PANEL_TEST_DATADIR') ?: '';
if (!preg_match('/^doku_[a-z0-9_]+$/D', $testDb) || !ctype_digit($testPort) || !$testUser || !$beklenen) {
    echo "MariaDB testleri atlandı. Yalnız ayrılmış test veritabanı ile çalıştırın.\n";
    exit;
}
require_once __DIR__ . '/../../baglanti.php';
$pdo = veritabaniBaglantisiAc(['DB_HOST'=>'127.0.0.1','DB_PORT'=>$testPort,'DB_NAME'=>$testDb,
    'DB_USER'=>$testUser,'DB_PASS'=>getenv('PANEL_TEST_PASS') ?: '']);
$kontrol($beklenen && strtolower(str_replace('\\','/',(string)$pdo->query('SELECT @@datadir')->fetchColumn())) === strtolower($beklenen), 'İzole veri dizini');
$p = panelOzetiniGetir($pdo,null);
$kontrol($p['toplam'] === 3000 && array_sum($p['duygular']) === 3000, '3000 görünür yorum ve duygu toplamı');
$kontrol(panelOzetiniGetir($pdo,1)['toplam'] === 250, 'Ürün panel filtresi');
$f = ['urun'=>'1','puan'=>'5','duygu'=>'olumlu','konu'=>'kalite'];
$ilk = yorumlariListele($pdo,$f,1,2);
$ikinci = yorumlariListele($pdo,$f,2,2);
$kontrol($ilk['toplam'] > 2 && $ilk['sayfa'] === 1 && $ikinci['sayfa'] === 2, 'Birleşik filtre ve sayfalama');
foreach (array_merge($ilk['yorumlar'],$ikinci['yorumlar']) as $y) {
    $kontrol($y['urun_id'] === 1 && $y['puan'] === 5 && $y['duygu'] === 'olumlu' && in_array('kalite',$y['kategoriler'],true), 'Filtre satırı '.$y['id']);
}
$url = dokuTasarimSayfaUrl($ilk['filtre'],2);
$kontrol(str_contains($url,'urun=1') && str_contains($url,'puan=5') && str_contains($url,'sayfa=2'), 'Sayfa bağlantısı filtreleri korur');

require_once __DIR__ . '/../../lib/yorum_ekle_servisi.php';
$pdo->beginTransaction();
try {
    $oturum = ['csrf'=>'test'];
    $sonuc = yorumGonderiminiIsle($pdo,['csrf'=>'test','urun_id'=>'1','isim'=>'Yerel Test','puan'=>'2','yorum'=>'Kargo geç geldi.'],$oturum);
    $kontrol($sonuc['ok'] && panelOzetiniGetir($pdo,null)['toplam'] === 3001, 'Yorum ekleme panele yansır');
    $id = $sonuc['id'];
    $s = $pdo->prepare('INSERT INTO yorum_islemleri (yorum_id,gizli) VALUES (?,?)');
    $s->execute([$id,1]);
    $kontrol(panelOzetiniGetir($pdo,null)['toplam'] === 3000, 'Silinen yorum panelden çıkar');
    $s->execute([$id,0]);
    $kontrol(panelOzetiniGetir($pdo,null)['toplam'] === 3001, 'Geri alınan yorum panele döner');
} finally {
    $pdo->rollBack();
}

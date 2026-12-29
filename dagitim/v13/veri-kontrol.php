<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

ini_set('display_errors', '0');

try {
    $uygulama = $argv[1] ?? '';
    $beklenen = $argv[2] ?? '';
    $islem = $argv[3] ?? '';
    if (realpath($uygulama) === false || !preg_match('/\A[a-zA-Z0-9_]+\z/', $beklenen)
        || !in_array($islem, ['bos', 'iz'], true)) {
        throw new RuntimeException();
    }
    require $uygulama . '/baglanti.php';
    $pdo = veritabaniBaglantisiAc();
    if ($pdo->query('SELECT DATABASE()')->fetchColumn() !== $beklenen) {
        throw new RuntimeException();
    }

    $tabloSql = 'SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES
        WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME';
    $mevcut = $pdo->query($tabloSql)->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($islem === 'bos') {
        if ($mevcut !== []) {
            throw new RuntimeException();
        }
        echo "Hedef veritabanı boş.\n";
        exit;
    }

    $tablolar = [
        'urunler' => 'id,ad,kategori,fiyat,aciklama',
        'yorumlar' => 'id,urun_id,isim,yorum,puan,duygu,kategoriler,sikayetler,tarih',
        'yorum_islemleri' => 'id,yorum_id,gizli,tarih',
        'yorum_analiz_kayitlari' => 'yorum_id,motor,model_surumu,sure_ms,analiz_tarihi,fallback,hata_kodu,otomatik_sonuc',
        'yorum_analiz_duzeltmeleri' => 'yorum_id,orijinal_sonuc,aktif,revizyon,duzeltme_tarihi,gerekce',
    ];
    if (array_diff_key($mevcut, $tablolar) || array_diff_key(array_slice($tablolar, 0, 3), $mevcut)
        || array_diff($mevcut, ['BASE TABLE'])) {
        throw new RuntimeException();
    }
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY');
    $sonuc = [];
    foreach (array_intersect_key($tablolar, $mevcut) as $tablo => $alanlar) {
        $kimlik = str_starts_with($tablo, 'yorum_analiz_') ? 'yorum_id' : 'id';
        $sorgu = $pdo->query("SELECT $alanlar FROM $tablo ORDER BY $kimlik");
        $hash = hash_init('sha256');
        $adet = 0;
        while ($satir = $sorgu->fetch(PDO::FETCH_NUM)) {
            hash_update($hash, json_encode($satir, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n");
            $adet++;
        }
        $sonuc[$tablo] = ['adet' => $adet, 'sha256' => hash_final($hash)];
    }
    $pdo->commit();
    echo json_encode($sonuc, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT), "\n";
} catch (Throwable) {
    fwrite(STDERR, "Veritabanı kimliği, tablo yapısı veya veri bütünlüğü denetimi tamamlanamadı.\n");
    exit(1);
}

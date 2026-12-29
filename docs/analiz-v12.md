# V1.2 Türkçe analiz

Üretim girişi `yorumAnalizEt(string $yorum): array` ve dört duygu sınıfı korunur. Çıktı yalnız `duygu`, `kategoriler` ve `sikayetler` alanlarını içerir. Puan, ürün kimliği ve kullanıcı adı analize verilmez.

## Yöntem

- Türkçe normalizasyonun ardından deyim, örtük kullanım deneyimi, fiziksel kusur, tercih edilen ölçü ve sınırlı ironi için bağlamsal kurallar uygulanır.
- Yargılar ayrı değerlendirilir. Açıkça ayrı yüklemler ve karşıtlıklar ayrılır, konu ve şikâyet kümeleri birleştirilir.
- Bağlamsal kanıt bulunmazsa sözlük çözümleyicisi kullanılır. Nötr çıktı gerçek tarafsızlığın kanıtı değildir.
- Sözlükler ve düzenli ifadeler istek içinde önbelleğe alınır. Ön eleme olası kökleri arar, kesin eşleşmeyi değiştirmez.
- İroni ve örtük ifadeler bağlama bağlıdır. Alay, ima ve özne düşmesi her zaman güvenilir biçimde çözülemez.

## Yerel doğrulama

PHP 8.4 ve mbstring ile mevcut `tests/analiz` testlerini ve `php tests/analiz/v12_regresyon.php` komutunu çalıştırın. `php tests/analiz/v12_karar.php "yorum"` normalleştirilmiş yargıları, yeni bağlamsal kanıtları ve gerekirse eski çözümleyicinin sonucunu gösterir. Bu araç yalnız CLI içindir.

`tests/analiz/v12_degerlendirme.txt` elle yazılmış, ürün başına örnekler ve sabit duygu, konu, şikâyet etiketleri içerir. Geliştirme öncesinde etiketlenmiştir. İnsan etiketleyici veya koddan habersiz ayrı bir değerlendirici tarafından doğrulanmamıştır. Kapsamlı akademik doğruluk ölçümü olarak kullanılamaz.

`node tests/analiz/v12_olc.cjs baseline ÇIKTI_DİZİNİ PHP_YOLU INI_YOLU` başlangıç ölçümü alır. Başlangıç dosyasını koruyarak `final` kipini kullanmak önce/sonra karşılaştırmasını ve sabit değerlendirme ölçümlerini üretir. Araç etiket dosyasının satır sonları normalleştirilmiş SHA-256 değerini kontrol eder. Çıktı dizinini depo dışında seçin.

Karışıklık matrisi satırları beklenen, sütunları tahmin edilen sınıflardır. Macro F1 sınıf F1 değerlerinin eşit ağırlıklı ortalamasıdır. Yanlış nötr oranı, nötr tahminler içindeki yanlışların oranıdır. Gerçek nötr koruma oranı, beklenen nötrler içindeki doğru tahminlerin oranıdır. Kategori ve şikâyet eşleşmeleri sırasız tam küme eşleşmesidir.

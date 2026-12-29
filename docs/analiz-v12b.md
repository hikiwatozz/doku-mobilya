# V1.2 6B analiz yaklaşımı

Yorum metni tek girdidir. `yorumAnalizEt()` mevcut duygu, kategori ve şikâyet alanlarını döndürür. Yıldız, ürün ve yorum kimliği karara katılmaz.

## Çözümleme

`motor/dil.php` eşleştirme için ayrı bir Türkçe/ASCII kopya oluşturur. Tam sözcük biçimleri, yaygın kişi ve zaman çekimleri, sınırlı konuşma dili normalizasyonu ve olumsuzlama kapsamı kullanılır. Yargılar bağlaç ve noktalama sınırlarında değerlendirilir. Önceki çözümleyici açık kanıtın eksik kaldığı durumlarda korunur. Fiziksel bayılma, ürün beğenisiyle aynı kabul edilmez.

Konu ile şikâyet ayrıdır. Parça adları, kurulum bağlamı ve açık arıza belirtileri birlikte değerlendirilir. Geçmiş ürün karşılaştırmaları ve açık ironi işaretleri sınırlı kurallarla ele alınır. Belirsiz ve bağlama bağlı ifadelerde kesin karar garanti edilmez. Dört sınıflı dış sözleşme ve veritabanı değişmez.

## Ölçüm

Önceki 217 örnek `tests/analiz/v12_degerlendirme.txt` içinde değişmeden korunur ve geliştirme setidir. 168 örneklik son set `tests/analiz/v12b_son_set.txt` içinde önceden sabitlenmiştir. Ölçüm aracı SHA-256 denetimi yapar. Etiketler asistan tarafından metin anlamına göre verilmiştir, bağımsız insan doğrulaması yoktur.

`v12b_karsit.php` karşıt örnekleri, `v12b_toplu.php` toplu CLI analizini çalıştırır. `v12b_olc.cjs` sürüm karşılaştırması için dış çalışma dizini, PHP yolu ve ini dosyası ister. `baseline` için V1.1 ve 6A motorlarının `snapshots/v11/motor` ve `snapshots/v6a/motor` altında bulunması gerekir. `dev` yalnız 217 örneği, `final` ise sabit son seti de çalıştırır. Son set sonuçlarına göre motor ayarlanmaz.

Tam eşleşmelerde kategori sırası önemsizdir. Şikâyet varlığı ölçümü boş olmayan şikâyet listesini pozitif sayar. Gerçek şikâyetli örneklerde tam eşleşme ayrıca hesaplanır. Macro F1 dört sınıfın F1 ortalamasıdır. 3000 yorum dağılımı doğruluk ölçümü değildir, çünkü bu kayıtların bağımsız duygu etiketleri yoktur.

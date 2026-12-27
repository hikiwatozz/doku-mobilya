# V1.1 canlıya geçiş ve geri dönüş

Bu plan canlı ortamda uygulanmadı. Önce güncel bir veritabanı ve dosya kopyasında prova yapılmalıdır. Canlı erişim bilgileri depoya yazılmamalıdır.

## Hazırlık

1. Bakım penceresi belirleyin. Veritabanının tutarlı yedeğini ve mevcut uygulama dosyalarını, görselleri, `.htaccess` ile bağlantı yapılandırmasını güvenli bir yerde yedekleyin. Yedeklerin ayrı ortamda geri yüklenebildiğini doğrulayın.
2. PHP 8.4, `mbstring`, `pdo_mysql`, MySQL/MariaDB ve alt dizin yollarını kontrol edin. Mevcut bağlantı ayarlarını koruyun. Uygulama dosyalarıyla birlikte yerel test ayarlarını taşımayın.
3. Mevcut `.htaccess` dosyasını koruyun. `data`, `motor`, `lib`, `templates`, `tests`, `docs` ve SQL dosyalarına doğrudan HTTP erişiminin engellendiğini doğrulayın. Sunucu yapılandırması bu korumayı sağlamıyorsa erişim kurallarını mevcut kurallarla birleştirin ve hem engellenen hem çalışan yolları sınayın. HTTPS ve yönetici girişine sunucu düzeyinde hız sınırlaması uygulayın.

## Veritabanı ve içerik

1. `veritabani.sql` içindeki `yorum_islemleri` tablosunu, yabancı anahtarını ve indekslerini mevcut şemayla karşılaştırın. Tablo yoksa yalnız gereken DDL'yi uygulayın. Var olan tabloyu ve silme/geri alma kayıtlarını koruyun.
2. Ürün ID ve adlarını doğrulayın. `docs/asama5bc_urun_aciklamasi.sql` ile `docs/asama5d_urun_aciklamalari.sql` yalnız bilinen eski açıklamalar eşleştiğinde güncelleme yapar. Etkilenen satır sayılarını ve son değerleri kontrol edin.
3. Yeni 3000 sentetik yorumu hazırlarken eski yorumların kaynağını doğrulayın. ID, ürün ID, isim, puan ve eski metin eşleşmesiyle doğrulanmış sentetik kayıtları ayrı bir hazırlık tablosunda yeni içerikle eşleştirin. Kullanıcı yorumlarını, tarihlerini ve işlem geçmişini koruyun. Kaynağı belirsiz veya çakışan kayıt varsa otomatik güncellemeyi durdurup elle uzlaştırın.
4. Doğrulanmış eşlemeyi kopya veritabanında işlem içinde deneyin. Eksik sentetik kayıtları yalnız çakışma olmadığı doğrulanırsa ekleyin. `import.php` yalnız boş veritabanı içindir. Dolu kurulumda toplu içe aktarım veya silme yapmayın. Sonuçta 12 ürün, ürün başına 250 sentetik yorum ve kullanıcı kayıtlarının değişmediğini doğrulayın.
5. Görünürlük durumunu koruyarak mevcut ve yeni yorumların duygu, kategori ve şikâyet alanlarını güncel `yorumAnalizEt` ile yeniden hesaplayın. İşlem öncesi ve sonrası kayıt sayılarını, kullanıcı yorumlarını ve istatistikleri karşılaştırın. Yıldız puanı analiz girdisi değildir.

## Yayın ve geri dönüş

Yönetici anahtarı zaten varsa koruyun. Yoksa yetkili sunucu ortamında `php yonetim.php kur` ile oluşturun ve parolayı güvenli biçimde saklayın. Anahtar özeti web kökünün dışındaki `.inegol-yonetim-v11` dosyasına yazılır. Ürünler, filtreler, panel, yönetici yetkileri ve görseller için yerel prova ve yetkili yayın sonrası kontrolleri tamamlayın.

Sorun halinde yazmayı durdurun, önceki uygulama dosyalarını ve tutarlı veritabanı yedeğini birlikte geri yükleyin. Bakım sırasında alınmış yeni kullanıcı yorumlarını ayrıca koruyup uzlaştırın. Bağlantı yapılandırması, `.htaccess`, yönetici erişimi ve görünürlük kayıtlarını yeniden doğrulayın.

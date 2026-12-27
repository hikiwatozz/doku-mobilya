# İnegöl Mobilya

Türkçe mobilya müşteri yorumlarını duygu, konu ve şikâyet kategorilerine göre inceleyen PHP ve MySQL/MariaDB uygulaması. Analiz paneli görünür yorumların kayıtlı analiz sonuçlarını kullanır.

## Yerel kurulum

PHP 8.4, `mbstring`, `pdo_mysql` ve MySQL/MariaDB gerekir. `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` ortam değişkenlerini yerel ve boş bir test veritabanı için yapılandırın. Parolaları depoya eklemeyin.

1. Boş veritabanına `veritabani.sql` şemasını uygulayın.
2. `php import.php` ile ürünleri ve sentetik yorumları içe aktarın. İçe aktarıcı dolu veritabanına yazmaz.
3. Yerel sunucuyu `php -S 127.0.0.1:8080` ile başlatın. Yönetici erişimi gerekiyorsa `php yonetim.php kur` komutunu yalnız yetkili yerel ortamda çalıştırın. Gösterilen parolayı güvenli yerde saklayın.

## Kontroller

`node tests/icerik/dogrula.cjs` içerik yapısını doğrular. Analiz kontrolleri `php tests/analiz/test_duygu_analizi.php`, `php tests/analiz/ayrik.php`, `php tests/analiz/ekran.php`, `php tests/analiz/son_duzeltmeler.php` ve `php tests/analiz/son_kontrol.php` ile çalıştırılır. `php tests/backend/calistir.php` ve `php tests/panel/calistir.php` veritabanı kontrolleri için ayrıca ayrılmış test ortamı ister. Ortam değişkenleri ilgili test dosyalarında açıklanır. Atlanan testleri başarılı saymayın.

## Geçiş ve güvenlik

Mevcut kurulum için [canlıya geçiş ve geri dönüş planını](docs/canliya-gecis-v11.md) okuyun. `docs/00-OKU.md` ve rol bazlı teslim belgeleri önceki geliştirme aşamalarının tarihsel kayıtlarıdır.

# İnegöl Mobilya

Türkçe mobilya müşteri yorumlarını duygu, konu ve şikâyet kategorilerine göre inceleyen PHP ve MySQL/MariaDB uygulaması. Analiz paneli görünür yorumların kayıtlı analiz sonuçlarını kullanır.

## Yerel kurulum

PHP 8.4, `mbstring`, `pdo_mysql` ve MySQL/MariaDB gerekir. `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` ortam değişkenlerini yerel ve boş bir test veritabanı için yapılandırın. Parolaları depoya eklemeyin.

1. Boş veritabanına `veritabani.sql` şemasını uygulayın.
2. `php import.php` ile ürünleri ve sentetik yorumları içe aktarın. İçe aktarıcı dolu veritabanına yazmaz.
3. Yerel sunucuyu `php -S 127.0.0.1:8080` ile başlatın. Yönetici erişimi gerekiyorsa `php yonetim.php kur` komutunu yalnız yetkili yerel ortamda çalıştırın. Gösterilen parolayı güvenli yerde saklayın.

## Kontroller

`node tests/icerik/dogrula.cjs` içerik yapısını doğrular. Analiz kontrolleri `php tests/analiz/test_duygu_analizi.php`, `php tests/analiz/ayrik.php`, `php tests/analiz/ekran.php`, `php tests/analiz/son_duzeltmeler.php` ve `php tests/analiz/son_kontrol.php` ile çalıştırılır. `php tests/backend/calistir.php` ve `php tests/panel/calistir.php` veritabanı kontrolleri için ayrıca ayrılmış test ortamı ister. Ortam değişkenleri ilgili test dosyalarında açıklanır. Atlanan testleri başarılı saymayın.

## V1.3 mimarisi

Ürün ve yorum sayfaları, filtreli analiz paneli, ürün karşılaştırması, Excel uyumlu CSV ve A4 PDF görünümü MariaDB’deki güncel, görünür yorumları kullanır. Yönetici paneli analiz motoru ve süre bilgilerini, gerekçeli inceleme kuyruğunu, manuel düzeltme ve orijinal sonuca dönüşü sunar. Eğitim JSON’u görünür ve etkin manuel düzeltmelerden üretilir.

PHP 8.4, BERTurk Aşama 8B ONNX INT8 modelini `proc_open` üzerinden Python 3.11.18 ile doğrudan çalıştırır. Yalnız yorum metni UTF-8 JSON olarak iletilir. Yeni yorum analizinde 5 saniyelik başlangıç sınırı ve iki ortak süreç yuvası kullanılır. Teknik hata halinde paketle gelen 7B.2 yargı modeli sonuç üretir. Analiz paneli kayıtlı sonuçları okur. Teknik günlük web kökü dışında ve 64 KiB ile sınırlıdır.

### Modeli yeniden kurma ve kontrol

- Python adaptörü için `integrasyon/bert_cli.py`, `integrasyon/motor.py` ve `integrasyon/referans.json` dosyalarını özel adaptör dizinine koyun. Sanal ortam bağımlılıkları `integrasyon/requirements.txt` dosyasındadır.
- Özel model dizini, **Aşama 8B INT8** için `modeller/berturk-int8.onnx`, `tokenizer/tokenizer.json` ve `config/int8.json` dosyalarını içerir. `bert_cli.py --asset-dir ÖZEL_MODEL_DİZİNİ --check --production` dosya özetlerini, sürümleri, CPU sağlayıcısını ve 20 sabit referansı denetler. 7B.2 modelinin doğrulanmış `aday_php.json` dosyası `motor/yedek7b2/` altındadır.
- [Örnek yapılandırmayı](docs/bert.example.json) esas alın. Uygulama varsayılan olarak kardeş `inegol-bert/ozel/php-bert-direct.json` dosyasını okur. `INEGOL_BERT_DIRECT_CONFIG` ile başka bir özel yol seçilebilir.

### Dağıtım ve veri

[Kurulum](dagitim/v13/KURULUM.md) ve [geri dönüş](dagitim/v13/GERI-DONUS.md) belgeleri özel `inegol-v13/` uygulamasını public girişler ve statik varlıklardan ayrı kurar. [Migration](docs/asama10a-analiz.sql) yalnızca V1.3 veritabanı kopyasına uygulanır. Önceki kayıtlara varsayımsal motor veya süre eklenmez. Toplu yeniden analiz, geçiş adımı değildir. Gerekirse `araclar/bert_yeniden_analiz.php` ile önce yazmasız önizleme alın. Etkin manuel düzeltmeler korunur.

Dağıtım için Python 3.11 veya üstüyle `python dagitim/v13/paketle.py <repo-dışı-teslim-dizini> [--db-prefix CPANEL_USER]` komutunu çalıştırın. ZIP’i, ONNX ağırlıklarını, Python sanal ortamını, veritabanı yedeklerini, gerçek bağlantı ve parola dosyalarını, çalışma günlüklerini ve kişisel dışa aktarımları Git dışında tutun. `docs/00-OKU.md` ve eski teslim belgeleri tarihsel kayıtlardır.

# Teslim Notu • Backend (`backend`)

## Alınan kararlar
- Branch: `backend` (`origin/backend` izleniyor).
- İşletim sistemi: Windows.
- PHP ortamı: `PHP 8.3.38` (`winget` ile `PHP.PHP.8.3` kuruldu; `php.ini` içinde `mbstring` ve `pdo_mysql` eklentileri açıldı).
- Veritabanı: Yerel `MySQL Server 8.0` kurulu; ayrı ve boş bir test veritabanı mevcut (bağlantı bilgisi/şifre repoya eklenmez).
- Gönderim davranışı (B4): **Yalnızca tekrarı engelle** — oturum bazlı 60 saniyelik pencere içinde aynı ürün/isim/yorumun (harf ve ardışık boşluk farkları normalize edilerek) tekrarı reddedilir; farklı bir yorum hemen gönderilebilir.

## Bekleyen soru
- Teslim onayı: Değişiklikler `backend` branch'ine commit edilip gönderilsin mi? (İsteğe bağlı olarak önce yerel `TEST_DB_*` ortam değişkenleriyle MySQL entegrasyon testlerini çalıştırabilirsiniz.)

## Tamamlananlar
- [x] Çalışma alanı ve branch doğrulaması (`backend`)
- [x] PHP 8.3.38 kurulumu ve `mbstring`, `pdo_mysql` eklentilerinin etkinleştirilmesi
- [x] B1 — `veritabani.sql` (2 tablo, `utf8mb4`, `AUTO_INCREMENT = 3001`, dış anahtar, `DROP TABLE` yok) ve `baglanti.php` (ortam değişkenlerinden PDO, şifre/DSN sızdırmazlık)
- [x] B2 — `import.php` (yalnız CLI), `lib/json_dogrula.php`, `lib/analiz_dogrula.php`, `lib/import_servisi.php` (önce doğrulama + analiz, sonra transaction, tekrar aktarımda çoğaltmama, uyumsuz dolu tabloda yazmama)
- [x] B3 — `index.php`, `yorumlar.php`, `analiz.php`, `lib/yorum_depo.php`, `lib/sayfa_kontrol.php` (sözleşmedeki `$vm` yapısı, ürün adı eşleşmesi, ID azalan, sayfalama öncesi `kategoriler` konu filtresi, sıfır sonuçta `sayfa=1`/`toplam_sayfa=1`, tek geçişli panel toplamı)
- [x] B4 — `yorum_ekle.php`, `lib/yorum_ekle_servisi.php` (POST denetimi, `hash_equals` CSRF doğrulaması, ürün varlık/puan/uzunluk/boş alan denetimi, oturum bazlı yalnız tekrar engelleme, analiz + tek kayıt, `303` göreli PRG yönlendirme + tek seferlik flash mesaj)
- [x] B5 — `tests/backend/` altında 2 ürün / 4 yorumluk örnek veri, geçici analiz işlevi ve üretim koduna bağımlılık parametresiyle bağlanan B1–B4 test koşucusu (`calistir.php`)
- [x] B6 — `php -l` (16/16 dosya) ve bağımsız birim testleri (35/35 geçti) çalıştırıldı; Windows/OneDrive ortamında bulunan `is_readable()` uyumsuzluğu düzeltildi

## Sıradaki iş
- [ ] İsteğe bağlı/son yerel kontrol: Boş test veritabanı için `TEST_DB_*` ortam değişkenlerini tanımlayıp MySQL entegrasyon testlerini çalıştırmak.
- [ ] Kullanıcı onayı sonrası değişikliklerin `backend` branch'ine commit ve `git push -u origin backend` ile gönderilmesi.

## Değiştirilen ve eklenen yollar
- `veritabani.sql`
- `baglanti.php`
- `import.php`
- `index.php`
- `yorumlar.php`
- `analiz.php`
- `yorum_ekle.php`
- `lib/sabitler.php`
- `lib/json_dogrula.php`
- `lib/analiz_dogrula.php`
- `lib/import_servisi.php`
- `lib/yorum_depo.php`
- `lib/sayfa_kontrol.php`
- `lib/yorum_ekle_servisi.php`
- `tests/backend/ornek_veri/firma.json`
- `tests/backend/ornek_veri/urunler.json`
- `tests/backend/ornek_veri/yorumlar.json`
- `tests/backend/gecici_analiz.php`
- `tests/backend/test_yardimci.php`
- `tests/backend/calistir.php`
- `teslim/backend.md`

## Gerekli ortam değişkenleri
- Üretim / yerel çalıştırma: `DB_HOST` (varsayılan `127.0.0.1`), `DB_PORT` (varsayılan `3306`), `DB_NAME` (zorunlu), `DB_USER` (zorunlu), `DB_PASS` (şifre boşsa boş bırakılabilir), `DB_CHARSET` (varsayılan `utf8mb4`).
- İsteğe bağlı MySQL entegrasyon testleri: `TEST_DB_HOST`, `TEST_DB_PORT`, `TEST_DB_NAME`, `TEST_DB_USER`, `TEST_DB_PASS` (yalnız ayrı ve boş test veritabanı için kullanın).

## Deneme komutları
```powershell
# 1) Şemayı boş test veritabanına uygula
& "C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe" -u root -p BOS_TEST_DB -e "source veritabani.sql"

# 2) PHP sözdizimi kontrolleri (yeni terminalde 'php' PATH üzerinde olur)
php -l baglanti.php
php -l import.php
php -l index.php
php -l yorumlar.php
php -l analiz.php
php -l yorum_ekle.php
Get-ChildItem lib\*.php, tests\backend\*.php | ForEach-Object { php -l $_.FullName }

# 3) Bağımsız backend birim testleri (DB gerektirmez)
php tests/backend/calistir.php

# 4) Boş test DB ile MySQL entegrasyon testleri (B1–B4)
$env:TEST_DB_HOST = "127.0.0.1"
$env:TEST_DB_PORT = "3306"
$env:TEST_DB_NAME = "BOS_TEST_DB"
$env:TEST_DB_USER = "TEST_KULLANICI"
$env:TEST_DB_PASS = "TEST_SIFRE"
php tests/backend/calistir.php

# 5) Gerçek veri içe aktarma (data/ ve motor/ eklendiğinde, yalnız CLI)
php import.php
```

## Testler
- **GEÇTİ:** `php -l` — 16/16 PHP dosyasında sözdizimi hatası yok (`PHP 8.3.38`).
- **GEÇTİ:** `php tests/backend/calistir.php` — **35 geçti, 0 kaldı, 1 atlandı** (B1 env/şifre sızdırmazlık, B2 JSON/BOM/analiz doğrulama, B3 filtre/sayfalama/LIKE kaçış/tek geçişli panel toplamı/karışık yorum şikâyeti/CSRF/flash/eksik şablon, B4 form doğrulama/CSRF/yalnız tekrar engelleme/farklı yorum kabulü).
- **GEÇTİ:** `tests/backend/ornek_veri/*.json` BOM'suz UTF-8 ve geçerli JSON; `git diff --check` temiz.
- **ATLANDI / ÇALIŞTIRILMADI:** MySQL entegrasyon testleri (şema uygulama, tekrar aktarım, ürün eşleşmesi, konu filtresi + sayfa, sıfır sonuç, 3000 üstü ID) — `TEST_DB_NAME` ve `TEST_DB_USER` ortam değişkenleri tanımlı olmadığı için çalıştırılmadı.
- **Bulunan ve düzeltilen hata:** Windows OneDrive klasörlerinde PHP'nin `is_readable()` işlevi okunabilen dosyalarda `false` döndürdüğü için `lib/json_dogrula.php`, `lib/analiz_dogrula.php` ve `lib/sayfa_kontrol.php` dosyalarında `is_file()` + gerçek okuma hatası kontrolüne geçildi.
- **Gerçek modül durumu:** Diğer rollerin modülleri (`data/`, `motor/`, `templates/`) bu branch'te henüz yok; testler `tests/backend/` altındaki 2 ürün / 4 yorumluk örnek veri ve `gecici_analiz.php` ile çalıştırıldı.

## Açık sorunlar ve birleştirme notları
- Gerçek MySQL entegrasyon testleri `TEST_DB_*` ortam değişkenleriyle yerel boş test DB'de henüz çalıştırılmadı.
- Birleştirme sırasında `data/firma.json`, `data/urunler.json`, `data/yorumlar.json`, `motor/duygu_analizi.php` ve `templates/{anasayfa,yorumlar,analiz}.php` eklendiğinde tüm giriş dosyaları doğrudan gerçek modüllerle çalışır; gerçek 3.000 yorumla uçtan uca kontrol ekip birleştirmesinde yapılmalı.
- `veritabani.sql` içindeki `AUTO_INCREMENT = 3001` ayarı, 1–3000 arası aktarım sonrası ilk yeni yorumun ID'sinin 3000 üstünde olmasını sağlar.
- `tests/`, `teslim/`, `data/`, `veritabani.sql`, `import.php` ve veritabanı ayarları canlı web klasörüne kopyalanmamalıdır.

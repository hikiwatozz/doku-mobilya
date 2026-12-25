# Tasarımcı teslim notu

## Alınan kararlar

- Üye sıcak yılbaşı renklerini seçti ve kartları, renkleri, sayfa düzenini onayladı.
- Orman yeşili ana renk, krem zemin, koyu metin ve dokuma çizgilerinden marka işareti seçildi.
- Yorum kenarları olumlu için parlak yeşil, olumsuz için bordo kırmızı, karışık için turuncu, nötr için gri kullanır. Konu etiketleri açık mavidir.
- Analiz çubukları duygu renklerini paylaşır. Şikâyet çubukları mavidir. Yorum puanlarının yanında sarı yıldız bulunur.

## Bekleyen soru

- Yok. Üye son kontrollerin ardından `tasarim` branch’ine gönderimi onayladı.

## Tamamlananlar

- [x] T1 Temsilî görsel taslak ve onay.
- [x] T2 Üç sayfalı yerel PHP önizlemesi.
- [x] T3 Ana sayfa, ürünler, son yorumlar ve yorum formu.
- [x] T4 Yorum listesi, duygu ve konu etiketleri, şikâyet işaretleri, filtreler ve sayfalama.
- [x] T5 Analiz toplamları, duygu dağılımı, sıralı şikâyet çubukları ve eşitlik gösterimi.
- [x] T6 Ortak menü, kaçış, uzun metin, karışık yorum, boş sonuç ve ekran genişliği kontrolleri.

### Değişen yollar

- `templates/anasayfa.php`, `templates/yorumlar.php`, `templates/analiz.php`, `templates/parcalar/`
- `assets/css/style.css`, `assets/images/` içindeki dört yerel SVG
- `tests/tasarim/` içindeki taslak, örnek veri, PHP yönlendirici ve tarayıcı testi
- `teslim/tasarim.md`

## Sıradaki iş

- Backend ile gerçek `$vm` bağlantısı ortak projede ayrıca doğrulanmalı. Git gönderiminin sonucu son mesajda bildirilecek.

### Yerel önizleme

Proje kökünde PHP ile `php -S 127.0.0.1:8088 -t . tests/tasarim/sunucu.php` çalıştır. `http://127.0.0.1:8088/` adresini aç. Windows’ta PHP PATH içinde değilse tam yolunu kullan. `yorumlar.php?ornek=bos`, `analiz.php?ornek=bos` ve `yorumlar.php?ornek=uc` uç durumları gösterir. Önizleme formu veri kaydetmez.

## Testler

- PHP dosyalarının tümünde `php -l` geçti. Yerel PHP sürümü 8.0.30 idi. Hedef PHP 8.2+ ortamında ayrıca çalıştırılmadı.
- Edge ile `node tests/tasarim/tarayici.mjs <php.exe> <msedge.exe>` geçti. 360 ve 1366 pikselde toplam 14 sayfa durumu kontrol edildi. Yatay taşma, görsel yolları ve oranları, form alanları, önizleme yönlendirmesi, filtreler, sayfalama, grafikler, renkler, yıldızlar, boş sonuç ve uzun metin kontrol edildi.
- Chrome başlatma denemesi crashpad hatası verdi. Edge ile tarayıcı kontrolleri tamamlandı.
- Dört SVG XML kontrolünden ve JavaScript sözdizimi kontrolünden geçti. Ürün görsellerinin kart oranı son kontrolde düzeltildi ve tarayıcı testiyle doğrulandı.
- Yerel HEAD ile uzak `tasarim` commit kimliği gönderim öncesinde eşleşti.
- Testler yerel örnek verilerle yapıldı. Gerçek backend, veritabanı ve form kaydı test edilmedi.

### Entegrasyon

Şablonlar sözleşmedeki `$vm` alanlarını kullanır. Metinler HTML çıktısında UTF-8 ile kaçırılır. Şablonlar veritabanı açmaz ve analiz hesaplamaz. Gerçek form işlemesi `yorum_ekle.php` üzerinden backend tarafından yapılır.

# İçerik teslim notu

## Alınan kararlar
- Marka İnegöl Mobilya. Repo adı, icerik branch'i ve ortak veri sözleşmesi korundu.
- Hedef kitle geniş ev kullanıcıları. Ürün adları genel mobilya türlerinden seçildi. Fiyatlar TL cinsinden kurgusal piyasa tahminleridir.
- Günlük Türkçe, kısa ve uzun deneyimler, argo, kısaltmalar ve yazım çeşitliliği birlikte kullanıldı.
- Slogan Evinize göre mobilya.

## Bekleyen soru
- Yok. Kullanıcı icerik branch gönderimini onayladı.

## Tamamlananlar
- [x] İ1 Marka metni ve 12 ürün hazırlandı.
- [x] İ2 Sabit tohumlu üretici hazırlandı.
- [x] İ3 Ürün başına 250 yorum üretildi. Üretim hedefi 100 olumlu, 75 olumsuz, 50 karışık ve 25 nötr yorumdur. Bunlar analiz motorunun ölçtüğü sonuçlar değildir.
- [x] İ4 Ayrı 24 örnek elle etiketlendi. Ana yorumlara eklenmedi.
- [x] İ5 Doğrulayıcı çalıştırıldı. Her üründen üç yorum ve 24 test örneği içerik açısından incelendi. Örneklerde görülen çelişkili eşleşmeler için üreticiye kontrol eklendi.
- [x] İ6 Dört JSON dosyası ve bu rapor hazırlandı.

## Değişen yollar
- data/firma.json
- data/urunler.json
- data/yorumlar.json
- data/test_yorumlari.json
- tests/icerik/uret.cjs
- tests/icerik/ek_gozlemler.cjs
- tests/icerik/deneyimler.cjs
- tests/icerik/ornekler.cjs
- tests/icerik/dogrula.cjs
- teslim/icerik.md

## Testler
- node tests/icerik/uret.cjs
- node tests/icerik/dogrula.cjs
- node tests/icerik/dogrula.cjs --ornekler
- Tüm CJS dosyaları node --check ile kontrol edildi.
- GEÇTİ. UTF-8, BOM yokluğu, JSON, zorunlu alanlar, ID sırası, ürün bağlantıları, uzunluklar ve puanlar doğrulandı.
- GEÇTİ. 12 ürün, ürün başına 250 ve toplam 3000 yorum var. Küçük harfe çevirme, noktalama ve boşluk normalizasyonundan sonra 3000 benzersiz yorum var. Eski marka eşleşmesi 0.
- GEÇTİ. Bağımsız testte her duygudan 6, çok konulu 11 ve günlük dil işareti taşıyan 6 örnek var.
- GEÇTİ. İki üretimin dört JSON dosyasının SHA256 değerleri aynı.
- İlk doğrulamada günlük dil örneği sayısı yetersizdi. Örnekler ve Unicode sözcük sınırı kontrolü düzeltildikten sonra test geçti.

## Sıradaki iş
- Kullanıcı onayı alındı. Yalnız icerik branch değişiklikleri gönderilecek. Gönderim sonrası uzak commit kimliği son mesajda doğrulanacak.

## Entegrasyon notları
- Verilerin tamamı sentetiktir. Gerçek müşteri verisi kullanılmadı.
- Analiz motoru ve diğer modüllerle entegrasyon testi çalıştırılmadı. Elle etiketli 24 örnek daha sonra motorla karşılaştırılabilir.
- Node.js ile bağımsız üretim ve doğrulama çalışır. Üretici yeniden çalıştırılırsa dört JSON dosyasını yeniden yazar.

## Backend ürün adı düzeltmesi
- ID 4 adı Çift Kişilik Yatak Çerçevesi olarak güncellendi. Ürün ID'leri, fiyatlar ve açıklamalar korundu.
- Aynı ad tests/icerik/uret.cjs ürün kaynağında düzeltildi.
- tests/icerik/dogrula.cjs içine ID 1 için koltuk, ID 4 için yatak, ID 7 için yemek masası ve ID 10 için çalışma masası ad kontrolleri eklendi. Türkçe küçük harf dönüşümü kullanılıyor.
- GEÇTİ. node --check tests/icerik/uret.cjs ve node --check tests/icerik/dogrula.cjs
- GEÇTİ. node tests/icerik/dogrula.cjs. 12 ürün ve 3000 yorum doğrulandı.
- data/yorumlar.json SHA256 değeri değişiklik öncesiyle aynı kaldı. Yorumlar yeniden üretilmedi.
- Bu düzeltme için kullanıcı gönderimi onayladı. Uzak commit kimliği gönderimden sonra doğrulanacak.

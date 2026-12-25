# İnegöl Mobilya • 3 bilgisayar, 4 rol

Bu paket yalnızca plan ve agent talimatları içerir. Her rolün tek Markdown dosyası kendi başına yeterlidir. Kişi adlarını değiştirmen gerekmez. Herkesin farklı GitHub hesabı ve kendi agent'ı olabilir.

## Kim neyi belirler?

| Rol | İlk konuşma | Sonraki karar |
|---|---|---|
| Tasarımcı | Marka hissi ve renkler | İlk kart ve sayfa düzeni |
| İçerikçi | Hedef kitle, ton, fiyat seviyesi | Altı örnekte yorumların doğallığı |
| Analizci | Argo ve kısaltma örnekleri | İki belirsiz ifadenin anlamı |
| Backend | Yerel geliştirme ortamı | Yinelenen gönderimlerin davranışı |

İlk prompt yalnızca okuma ve ilk soru içindir. Ekip üyesi doğal dille cevap verir. Agent cevaptan sonra çalışır, ikinci karar noktasında geri gelir, sonra test ve teslime devam eder. Göndermeden önce değişiklikleri gösterir ve yetki yoksa ilgili üyeden ister. Kerem'in yeni promptlar hazırlaması gerekmez.

“İki öneri ver” seçimi ekip üyesinde tutar. “Bu kararı sen ver” yalnız ilgili tercihi agent'a bırakır. Dosya yolları, veri biçimi ve görev sınırları ortak kalır. Marka adı bu oturumda ortak çalışma adı kabul edilir. Tasarımcı renk, tipografi ve görsel kimliği seçer. İçerikçi marka dilini belirler.

## İlk yarım saat

1. Kerem istediği iki farklı rolü seçer. Diğer iki ekip üyesi kalan rollerden birer tane alır. Her rolü tam bir kez dağıtın. Ortak repo ve dört rol branch’i hazır. Kerem diğer iki kişinin kendi GitHub hesaplarını davet eder. Kendi iki rolü için tek hesap yeterli.
2. **Mevcut repoyu hazırlama.** Kerem ZIP’i açar ve yalnızca içindeki `docs` klasörünü repo köküne yükler. Altı dosyanın mevcut yollarını koruyarak `main` üzerinde tek bir doküman güncellemesi yapar. Ardından her rol için GitHub’da Pull requests → New pull request üzerinden **base = rol branch’i, compare = main** seçer. Sadece beklenen doküman farklarını görüyorsa PR’ı birleştirir. Fark yoksa o rol hazırdır. Çakışma veya beklenmeyen değişiklik varsa incelemeden birleştirme. Hiçbir branch’i silme. Bu hazırlık adımı yalnızca proje sorumlusuna aittir.
3. Her branch’te `docs/00-OKU.md` başlığında “3 bilgisayar, 4 rol” yazdığını kontrol edin. Aşağıdaki kurulumdan sonra geliştirmeye başlayın.

## Bilgisayarları hazırlama

Her üyede Git, kendi GitHub hesabı, bir editör, ajan ve tarayıcı bulunur. GitHub Desktop isteğe bağlı. PHP kullanan üç rol için PHP 8.2+ ve mbstring, backend için ayrıca PDO MySQL ve MySQL/MariaDB gerekir. Uyumlu bir XAMPP kurulumu kullanılabilir. İçerik rolü JSON oluşturmak için mevcut bir çalışma ortamını kullanabilir. Genel AI sohbetlerinin dosya ve Git erişimi olmayabilir.

Her bilgisayarda seçilen rollerin ihtiyaçlarını bir kez kurun. İki rol için ikinci Git, XAMPP veya GitHub hesabı gerekmez.

| Bilgisayar | Rol sayısı | Ayrı klon | Ayrı agent sohbeti |
|---|---:|---:|---:|
| Kerem | 2 | 2 | 2 |
| İkinci bilgisayar | 1 | 1 | 1 |
| Üçüncü bilgisayar | 1 | 1 | 1 |

### Her rol için ayrı klasör

Boş bir üst klasörde PowerShell açın. Sadece size düşen satırları çalıştırın. Kerem iki komutu aynı üst klasörde çalıştırır. Klasörler yan yana olmalı. Hedef klasör zaten varsa üzerine yazmadan önce içeriğini kontrol edin.

```powershell
git clone --branch backend https://github.com/hikiwatozz/doku-mobilya.git doku-backend
git clone --branch tasarim https://github.com/hikiwatozz/doku-mobilya.git doku-tasarim
git clone --branch icerik https://github.com/hikiwatozz/doku-mobilya.git doku-icerik
git clone --branch analiz https://github.com/hikiwatozz/doku-mobilya.git doku-analiz
```

1. Her klonu ayrı editör penceresinde açın. Örneğin `doku-analiz` içinde `git branch --show-current` çıktısı `analiz` olmalı. `git status` ile başlangıçta beklenmeyen değişiklik olmadığını kontrol edin. Agent’a yalnız rol klasörünü açın.
2. Her oturuma ilgili rol dosyasını ekleyip üstteki ilk mesajı gönderin. Aynı mesajlar `01-PROMPTLAR.md` içinde de var. Aynı agent uygulamasında iki farklı sohbet kullanabilirsiniz. Tek oturum açabiliyorsanız sırayla ilerleyin. İkinci rol için yeni sohbet açın.
3. İlk soruya cevap verin. Her rolün kararları, testleri, teslim notu ve gönderim izni ayrıdır. Bir rolün onayı diğerini kapsamaz. Aynı bilgisayarda iki yerel PHP sunucusu gerekirse farklı portlar kullanın veya sırayla çalıştırın. Test veritabanını yalnız backend yönetir.
4. Roller arası ihtiyaçları ilgili kişiye veya kendi diğer oturumunuza kısa bir notla iletin. Başka klondan dosya kopyalamayın. Eksik modülleri rol belgesindeki örneklerle test edin.

| Rol | Dosya | Branch | Son kontrol |
|---|---|---|---|
| Kod ve veritabanı | backend.md | backend | Form, DB, sayfalama, aktarım |
| Görsel arayüz | tasarim.md | tasarim | Üç şablon ve mobil görünüm |
| İçerik | icerik.md | icerik | 12 ürün, 3.000 yorum, 24 kontrol örneği |
| Türkçe analiz | analiz.md | analiz | Fonksiyon, sözlükler, en az 20 otomatik vaka |

## Tek oturum hedefi

Yaklaşık 30 dk kurulum, 2 saat paralel çalışma, 60–90 dk birleştirme ve deneme. Süre garantisi yok. Zaman azalırsa animasyonlar, ek grafikler ve süslemelerden vazgeçin. Üç temel konu, duygu sınıflandırması, çoklu şikâyet, argo ve testleri koruyun. Görev bitince ekip üyesi son commit kimliğini, test özetini ve varsa eksikleri proje sorumlusuna verir. Sorumlu her adımı ayrı ayrı tarif etmez.

## Birleştirme • yalnız proje sorumlusu

- Dört branch'i ve değişiklik listelerini incele. Sırasıyla icerik, analiz, tasarim, backend için main'e Pull Request aç ve incele. Otomatik birleşme veya canlı yayın yok. İlk üç modül tek başına bütün uygulamayı oluşturmaz. Birleştirilmiş kodu yalnızca yerelde dene.
- Her PR'da değişiklikler rol alanında mı, ortak sözleşme korunmuş mu, gizli bilgi var mı ve hangi testler gerçekten çalıştırılmış kontrol et. Çakışma varsa diğer kişinin çalışmasını ezmeden düzelt. Eksik rolün kendi agent'ı aynı teslim notuyla düzeltmeye devam eder. Gerekirse ilgili PR'a kısa hata çıktısı ekle.
- Yeni ve boş test veritabanı kullan. Backend teslim notundaki ortam ayarlarını uygula. Önce SQL şeması sonra terminalden import. 12 ürün ve 3.000 yorum olmalı. İkinci import toplamı değiştirmemeli. Panelde dört duygu toplamı 3.000 olmalı.
- Liste ilk yüklemede 150 sayfa olmalı. Kargo ve montaj için filtreleri, boş sonucu ve ikinci sayfaya geçişi dene. “Kargo hızlı ama montaj kötü” gönder. Genel sonuç karışık, konular kargo ve montaj, şikâyet yalnız montaj. Toplam 3.001 ve sayfa sayısı 151 olmalı. Kargo şikâyeti sayısı değişmemeli, montaj 1 artmalı.
- 24 bağımsız örneği motora ver. Duygu ve şikâyet kümesi eşleşmelerini ayrı ayrı say, hataları listele. Üç ana örnek çalışmıyorsa önce düzelt. Gerçek firmaya ait yorumlarla doğrulanmış model iddiasında bulunma.
- Yalnız testler bitince yayını ayrıca planla. Hedef klasör önerisi `public_html/projeler/doku-mobilya/`. Portfolyoya, Araba Hasar Kaydı'na ve mevcut DB'ye dokunma. Kendi DB kullanıcısı, özel yapılandırma, sunucu sürümleri ve alt klasör bağlantılarını önceden kontrol et. Repository kökünü komple yükleme. Herkese açık yorum gönderimini spam ve moderasyon kontrolü olmadan açma.

## Sınırlar

Bu dosyalar görev tarifidir, GitHub erişim kısıtlaması sağlamaz. Ajanın izni veya oturumu biterse ilgili üye kendisi onaylayabilir ya da dosyayı yeniden yükleyebilir. Devam için genel ifade yeterlidir.

> Aynı rol dosyasını ve kendi teslim notunu tekrar oku. Git durumunu doğrula, ilk eksik maddeden başla. Bekleyen karar varsa önce bana sor. Alınmış kararları koru ve rolün karar akışına göre devam et.

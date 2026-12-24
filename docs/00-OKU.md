# Doku Mobilya • dört kişilik çalışma kılavuzu

Bu paket yalnızca plan ve agent talimatları içerir. Her rolün tek Markdown dosyası kendi başına yeterlidir. Kişi adlarını değiştirmen gerekmez. Herkesin farklı GitHub hesabı ve kendi agent'ı olabilir.

## Kim neyi belirler?

| Ekip üyesi | İlk konuşma | Sonraki karar |
|---|---|---|
| Tasarımcı | Marka hissi ve renkler | İlk kart ve sayfa düzeni |
| İçerikçi | Hedef kitle, ton, fiyat seviyesi | Altı örnekte yorumların doğallığı |
| Analizci | Argo ve kısaltma örnekleri | İki belirsiz ifadenin anlamı |
| Backend | Yerel geliştirme ortamı | Yinelenen gönderimlerin davranışı |

İlk prompt yalnızca okuma ve ilk soru içindir. Ekip üyesi doğal dille cevap verir. Agent cevaptan sonra çalışır, ikinci karar noktasında geri gelir, sonra test ve teslime devam eder. Göndermeden önce değişiklikleri gösterir ve yetki yoksa ilgili üyeden ister. Kerem'in yeni promptlar hazırlaması gerekmez.

“İki öneri ver” seçimi ekip üyesinde tutar. “Bu kararı sen ver” yalnız ilgili tercihi agent'a bırakır. Dosya yolları, veri biçimi ve görev sınırları ortak kalır. Marka adı bu oturumda ortak çalışma adı kabul edilir. Tasarımcı renk, tipografi ve görsel kimliği seçer. İçerikçi marka dilini belirler.

## İlk yarım saat

1. Proje sorumlusu tek bir boş ortak repository açar, üç kişiyi davet eder. Bu paketteki altı Markdown dosyasını `docs/` içine yerleştirip main'e ilk commit'i gönderir. İlk commit'ten sonra aynı noktadan backend, tasarim, icerik ve analiz branch'lerini açar. Herkes daveti kabul eder.
2. Her üyede Git, kendi GitHub hesabı, bir editör, ajan ve tarayıcı bulunur. GitHub Desktop isteğe bağlı. PHP kullanan üç rol için PHP 8.2+ ve mbstring, backend için ayrıca PDO MySQL ve MySQL/MariaDB gerekir. Uyumlu bir XAMPP kurulumu kullanılabilir. İçerik rolü JSON oluşturmak için mevcut bir çalışma ortamını kullanabilir. Genel AI sohbetlerinin dosya ve Git erişimi olmayabilir.
3. Herkes kendi bilgisayarında repoyu klonlar. GitHub Desktop üzerinden Current Branch ile aşağıdaki branch'e geçer. Komut satırında örneğin `git switch tasarim`. Kontrol için `git branch --show-current` ve `git status`. Herkes aynı dizinde aynı anda çalışmasın.
4. Her kişi agent'a sadece kendi rol belgesini gösterir. Dosyanın en üstündeki başlangıç metnini bir kere gönderir. Alternatif olarak 01-PROMPTLAR.md içinden tek bir prompt kopyalanabilir. Tüm rolleri tek agent'a vermeyin. Kendi yerel Git erişimi ve onayları o ekip üyesinin kontrolündedir.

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

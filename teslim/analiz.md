# Duygu Analizi Teslim Notu (`analiz`) • İnegöl Mobilya

## Alınan kararlar
- Rol: Duygu analizi sorumlusu (`analiz` branch'i).
- Proje / Marka: **İnegöl Mobilya** (GitHub repository adı: `doku-mobilya`).
- Çalışma alanı: `doku-mobilya` proje kökü, branch `analiz...origin/analiz`.
- Ortam: PHP 8.2.12 (`C:\xampp\php\php.exe`), `mbstring`, `json` ve `pcre` aktif.
- **Dil sözlüğü kapsamı (1. karar durağı):** Seçenek A (dengeli temel set, hiçbir örnek çıkarılmadan) + Seçenek B'den ek internet argosu ve yöresel ifadelerin füzyonu.
- **Belirsiz yorumlar (2. karar durağı):**
  - `"Kargo efsane, sadece bir ay bekledik"` → Kullanıcı `olumlu` veya `karisik` arasında seçimi devretti. Nesnel gecikme şikâyeti (`bir ay bekledik`) bulunduğu için **`karisik`** seçildi; virgülle devam eden konusuz gecikme/teslimat şikâyeti bir önceki tekil konuyu (`kargo`) devralır (`kategoriler: ["kargo"]`, `sikayetler: ["kargo"]`).
  - `"Montaj fena değil ama fiyat tuzlu"` → Kullanıcı kararıyla `"fena değil"` **olumlu** kabul edildi (`fena sayılmaz`, `kötü değil`, `kötü sayılmaz` ile birlikte genellendi); sonuç **`karisik`**, `kategoriler: ["montaj","fiyat"]`, `sikayetler: ["fiyat"]`.
- **Stres testi ve inceleme kararları (3. tur):**
  - `ne ... ne ...` ikili olumsuzlaması eklendi (`ne kırık ne çizik` → olumlu, `ne kargo hızlı ne montaj kaliteli` → olumsuz + 3 şikâyet).
  - Dinamik olumsuzlama `sayılmaz` biçimini de kapsayacak şekilde genişletildi (`pek rahat sayılmaz` → olumsuz + `konfor`).
  - `sadece` ayracı eklendi (virgülden hemen sonra gecikme/teslimat devamı gelirse konu devralma korunur; diğer durumlarda şikâyet sızmasını önler).
  - `"kazık gibi sert"` deyimi `fiyat` yerine `konfor`/sertlik şikâyeti olarak işlenir.
  - `"daha iyi olabilirdi"` vb. hafif eleştiriler olumsuz sayılır (`"Ürün fena değil ama daha iyi olabilirdi"` → **`karisik`**).
  - `"henüz elimize ulaşmadı"` / `"ulaşmadı"` olumsuz teslimat şikâyetidir (`kargo`).
  - `"kutu parçalanmış, içi hasarlı"` doğrudan **`kargo`** problemidir (`kalite` açılmaz).
  - Mobilya parça adları (`ayak`, `gövde`, `menteşe`, `kapak`, `çekmece`, `ray`, `kulp`, `kolçak`, `iskelet`, `tabla` ve ekleri) **`kalite`** kategorisine eklendi (`"Renk güzel, kargolama hızlıydı fakat ayaklar yamuk geldi"` → `karisik`, `sikayetler: ["kalite"]`).
  - `"Montaj ücretsiz diye aldık, ekstra ücret istediler"` yalnız **`fiyat`** şikâyetidir (`kategoriler: ["montaj","fiyat"]`, `sikayetler: ["fiyat"]`).
  - Dolaylı memnuniyet ve şikâyet kalıpları eklendi (`hiçbir sorun yaşamadım`, `jet gibi`, `beklentimin çok altında`, `param boşa gitti`, `kapıya kadar çıkarmadı`, `tersledi`, `çözüm yok`, `değmez` konu devralma).
- **2. stres testi ve dar sözleşme istisnası (4. tur):**
  - Hizmet kalitesi ayrımı: `montaj`, `kurulum`, `kargo`, `teslimat`, `paketleme`, `müşteri hizmetleri` konularını niteleyen `kalite/kaliteli/kalitesiz` yalnızca ilgili hizmet konusuna bağlanır, `kalite` ürün şikâyeti üretmez (`Ne kargo hızlı ne montaj kaliteli` → `kategoriler/sikayetler: ["kargo","montaj"]`).
  - Parçada başka konu yoksa `beklentimin altında / beklentimi karşılamadı` ürün kalitesine (`kalite`) bağlanır.
  - Kapak/hizalama (`tam kapanmıyor`, `kapanmıyor`, `yerine oturmuyor`, `ayarı bozuk`, `hizalı değil`) `montaj` şikâyetine de bağlanır (`Dolap kapakları tam kapanmıyor, menteşeler yamuk` → `["kalite","montaj"]`).
  - `yay/yayları/batıyor/uyuyamadım` → `konfor` + `olumsuz`; `sallanıyor/gıcırdıyor` → hem `kalite` hem `konfor`; `hemen dönüş yaptı/sorun çözüldü` → `olumlu`; `fotoğraftaki gibi değil` → `olumsuz` + `kalite`.
  - **Dar sözleşme istisnası (`agir_olumsuz_ifadeler`):** Ekip üyesinin açık kararıyla (devralma oturumunda da korunması onaylandı) `kazık gibi sert`, `taş gibi sert`, `beton gibi sert`, `tamamen kırık`, `paramparça`, `kırık dökük`, `kullanılmaz halde`, `hiç kullanılmıyor`, `hiç uyuyamadım`, `hiç uyuyamadık` ifadeleri geçtiğinde hafif olumlu ifadeler bastırılır ve sonuç **`olumsuz`** döner (zorunlu 12 vaka ve sözleşme örneği `karisik` olarak korunmuştur).
- **Derin QA turu (5. tur — 40 zorlayıcı test):**
  - Kusur yokluğu olumsuzlaması eklendi (`<kusur/olumsuz_kelime> [1 kelime] yok(tu/tur/muş)?` → olumlu; örn. `Çizik yok, kırık yok, kusur yok`, `eksik vida yok`).
  - Dinamik `değil` olumsuzlaması `değilim / değiliz / değilsin / değildim / değildik` çekimlerini kapsayacak şekilde genişletildi (`pişman değilim` → olumlu).
  - `fiyat performans ürünü değil` / `f/p değil` ifadeleri `olumsuz_ifadeler` içine alındı (önce eşleşir).
  - `ucuz duruyor / ucuz görünüyor` `fiyat` değil **`kalite`** şikâyeti olarak sınıflandırıldı.
  - `rengi soluk / rengi atmış / rengi solmuş` → `kalite` + `olumsuz`; `terletiyor` → `olumsuz`; `sallanmıyor / gıcırdamıyor / terletmiyor / ağrıtmıyor / çökmüyor / dökülmüyor` → `olumlu`; `yardımcı oldu/oldular` → `olumlu`.
- **4. fuzz QA turu (6. tur — 38 yeni zorlayıcı test):**
  - Aldatıcı olumlu tersine çevirme (`memnun kaldım diyemem`, `beğendim dersem yalan olur`, `hiç rahat etmedim`).
  - Olumlu konu yokluğu (`kalite yok`, `konfor yok`, `rahatlık yok`, `ilgi yok`, `destek yok`, `muhatap yok` → `olumsuz`).
  - Ek genişletme: `ym[ıiuü][sş]` (`kaliteliymiş`, `kötüymüş`) ve `[ıiuü]m` (`pişmanım`).
  - Zaman gecikme kalıbı genişletildi (`aydır bekliyorum`, `hafta oldu`, `günde ancak geldi`) ve `"günde/haftada/ayda ancak"` zarfı bağlaç bölmesinden hariç tutuldu.
  - Teslimat şikâyeti (`geç geldi`, `gelmedi` vb.) önceki tekil konu `kargo` veya `montaj` olduğunda `ama` sonrasında da konuyu devralır (`Kargocu kaba değil ama çok geç geldi` → `sikayetler: ["kargo"]`).
  - Ek mobilya ve hizmet ifadeleri (`paketlenmiş`, `kargoya bile verilmedi`, `kokuyor`, `kimyasal kokusu`, `dikişleri atmış`, `tüyleniyor`, `ölçüleri uymadı`, `kalitesi sıfır`, `anlaşılmıyor`, `imkansız`, `kırıldı`, `ince`, `gıcırdama`, `yatmadı`, `uğraştırdı`, `değmiyor`, `yüksekti`, `önermiyorum`, `almayın`).

- **Entegrasyon iyileştirme turu (24 bağımsız test + 3.000 yorum):**
  - Türkçe hal ekleri genişletildi (`-da/-de`, `-dan/-den`, `-ın/-in`, `-lar/-ler` + hal ekleri; ayrıca kısa `<5` karakter köklerin sık çekimleri `kategoriler.json` içine eklendi).
  - `"müşteri hiz."` kısaltması cümle ayracı `.` bölünmesinden önce `"müşteri hizmetleri"` olarak normalize edildi.
  - Yüklem/sıfat sonrası karşıtlık bildiren `de/da` (`geldi de`, `güzel de` vb.) ayraç (`##BAGLAC##`) olarak işlendi.
  - Kusur yokluğu olumsuzlaması `çıkmadı / gelmedi / gelmiyor / olmadı / kalmadı` fiillerini ve `ses / boşluk` isimlerini kapsayacak şekilde genişletildi (`eksik parça çıkmadı` → olumlu).
  - `musteri_hizmetleri` (`cevap yok`, `dönüş yok`, `tık yok`, `bilgi alamadım`) ve `montaj` (`boşa gitti`, `gelmediler`) için virgül sonrası konu devralma eklendi.
  - `sallanıyor` `konfor` kategorisinden çıkarılıp yalnız `kalite` içinde tutuldu (`Masa sallanıyor` yalnız `kalite`; `Sandalye sallanıyor ve gıcırdıyor` `gıcırdıyor` üzerinden `["kalite","konfor"]`).
  - Genel mobilya/teslimat/konfor ifadeleri (`sarktı`, `uzadı`, `yüksek geldi`, `hiç olmadı`, `ağrıdı`, `sırtım`, `belimi`, `destekliyor`, `temiz iş`, `takılıyor`, `sürtüyor`, `paketleme` vb.) sözlüklere eklendi.

## Bekleyen soru
- Commit ve push onayı: İyileştirme sonrası değişikliklerin `analiz` branch'ine commit edilip `origin analiz` adresine gönderilmesini onaylayacak.

## Tamamlananlar
- [x] A1. `motor/duygu_analizi.php` içinde tek giriş noktası `yorumAnalizEt(string $yorum): array` saf PHP + `mbstring` ile geliştirildi. Sözlükler `__DIR__` üzerinden yüklenir, aynı istek içinde `static` önbellekte tutulur, bozuk/eksik sözlük durumunda istisna fırlatılır (hata gizlenmez), yorum analizinde dosya yazımı ve veritabanı kullanımı yoktur. Yüklendiğinde çıktı vermez.
- [x] A2. Ayrı kopyada Türkçe `İ/I` uyumlu küçük harf dönüşümü, fazla boşluk temizliği, uzatılmış harf daraltma (`berbaaat`, `süüüper` vb.), eğik çizgi içeren kısaltmaların (`f/p`, `10/10`) noktalama temizliğinden önce korunması ve eksik Türkçe karakter/argo/yöresel eşlemeleri (`cok`, `müqq`, `rezlt`, `gelmio`, `cillop gibi`, `tıkır tıkır`, `cortladı` vb.) uygulandı. Pekiştireçler (`aşırı`, `acayip`, `baya` vb.) tek başına olumsuz sayılmaz (`Aşırı iyi` → `olumlu`).
- [x] A3. Uzun ifadeler ve olumsuzlama kalıpları önce eşleştirilip maskelenir (`kötü değil`, `hiç beğenmedim`, `memnun değilim`, `geç geldi`, `gelmedi`, `3 hafta sürdü`, `fena değil`). `kalitesiz` içinde `kalite` veya `kaliteli` ayrıca sayılmaz. Sözcük sınırları (`/u`) ve ≥5 karakterli köklerde sık Türkçe ek biçimleri kullanılır.
- [x] A4. Cümle ayraçları, karşıtlık bağlaçları (`ama`, `fakat`, `ancak`, `lakin`, `yalnız`, `oysa`, `halbuki`, `ne var ki`, `buna rağmen`) ve virgülle ayrılan devam parçaları ayrı değerlendirilir. Ortak yüklemde birden çok konu şikâyete alınır (`Kargo ve montaj berbattı` → 2 şikâyet). Tek yorumdaki tekrarlar tekilleştirilir, `sikayetler` her zaman `kategoriler` alt kümesidir. Virgülle devam eden konusuz gecikme/teslimat şikâyeti yalnızca önceki parçada tek konu varsa o konuyu devralır. Yıldız puanı girdi olarak alınmaz.
- [x] A5. Otomatik test dosyası `tests/analiz/test_duygu_analizi.php` yazıldı ve QA turları sonrası genişletildi: 1 yükleme çıktısı + 12 zorunlu vaka + 1 sözleşme örneği + 75 özgün/regresyon vakası + 1 bozuk sözlük istisna kontrolü (toplam 90 kontrol) ve 3.000 çağrılık süre ölçümü çalıştırıldı.
- [x] A6. Çalıştırma komutu, test sonuçları, süre ölçümü, örnek çıktı ve sınırlar bu dosyaya kaydedildi.

## Sıradaki iş
- [ ] Kullanıcı incelemesi ve açık onay sonrası `analiz` branch'ine final commit + `git push -u origin analiz` ve push doğrulaması.

## Değiştirilen yollar
- `motor/duygu_analizi.php`
- `motor/argo.json`
- `motor/kategoriler.json`
- `motor/kelimeler.json`
- `tests/analiz/test_duygu_analizi.php`
- `teslim/analiz.md`

## Testler
- **Çalıştırma komutu:** `C:\xampp\php\php.exe tests/analiz/test_duygu_analizi.php` (PHP `PATH`'te ise `php tests/analiz/test_duygu_analizi.php`)
- **Sözdizimi ve JSON kontrolleri:**
  - `C:\xampp\php\php.exe -l motor/duygu_analizi.php` → `No syntax errors detected`
  - `C:\xampp\php\php.exe -l tests/analiz/test_duygu_analizi.php` → `No syntax errors detected`
  - `motor/argo.json`, `motor/kategoriler.json`, `motor/kelimeler.json` → `JSON_THROW_ON_ERROR` doğrulaması `OK`
- **Otomatik test sonucu:** `Toplam kontrol: 90 | Geçen: 90 | Kalan: 0` (`SONUÇ: GEÇTİ`, çıkış kodu `0`)
- **Önceki oturum QA notu:** Önceki bilgisayarda yürütülen ek QA turlarından (1. stres `25/25`, 2. stres `22/22`, 3. derin QA `40/40`, 4. fuzz QA `38/38`) türetilen regresyon vakaları `tests/analiz/test_duygu_analizi.php` içine kalıcı olarak eklenmiştir (bu oturumda ayrıca ayrı QA dosyaları bulunmadığından yalnız repodaki 90 kontrollük ana test paketi çalıştırıldı).
- **Kontrol kapsamı:** Tüm satırlarda `duygu`, `kategoriler`, `sikayetler` küme eşitliği, tekrarsızlık, `sikayetler ⊆ kategoriler`, yalnızca izinli anahtar ve sabit değerler, yükleme anında boş çıktı ve bozuk JSON için istisna fırlatma.
- **3.000 çağrı süre ölçümü:** `4677.88 ms` (çağrı başı `1.5593 ms`)
- **Örnek fonksiyon çıktısı (`Koltuk kaliteli ama kargo geç geldi`):**
  ```json
  {"duygu":"karisik","kategoriler":["kalite","kargo"],"sikayetler":["kargo"]}
  ```
- **Entegrasyon doğrulaması (salt okunur `origin/icerik` verileriyle geçici alanda):**
  - **24 bağımsız test (`data/test_yorumlari.json`):**
    - Önce: Duygu `19/24`, Kategori `16/24`, Şikâyet `14/24`, Tam eşleşme `10/24`
    - Sonra: Duygu **`24/24`**, Kategori **`24/24`**, Şikâyet **`24/24`**, Tam eşleşme **`24/24`**
  - **3.000 yorum (`data/yorumlar.json`):**
    - Önce: `{"olumlu":1019,"olumsuz":482,"notr":1395,"karisik":104}` · Kategorisiz olumsuz (`sikayetler=[]`): `305 / 482`
    - Sonra: `{"olumlu":1035,"olumsuz":783,"notr":976,"karisik":206}` · Kategorisiz olumsuz (`sikayetler=[]`): **`33 / 783`** (kalan 33 örnek belirsiz/genel ifadelerdir; zorla kategori atanmadı)
- **Test verisi kaynağı:** Ana test paketi kendi bağımsız/zorunlu vakalarıyla, entegrasyon doğrulaması ise `origin/icerik` verileri branch'e eklenmeden geçici alanda çalıştırıldı.

## Bilinen sınırlar ve açık sorunlar
- **İroni / alay:** Kural tabanlı yaklaşım ironiyi güvenilir biçimde tespit edemez (örn. *"Kargo efsane, sadece bir ay bekledik"* gibi cümlelerde hem alaycı hem gerçek karışık okuma mümkündür; motor bunu nesnel gecikme + olumlu kelime nedeniyle `karisik` ve `sikayetler: ["kargo"]` olarak etiketler).
- **Örtük/dereceli ifadeler:** *"fena değil"*, *"kötü değil"* gibi ifadeler ekip kararı gereği olumlu sayılmıştır; bağlama göre nötr okunabilen yorumlarda farklılık oluşabilir.
- **Sözlük ve ek sınırları:** Çok kısa (<5 karakter) köklerde yanlış pozitif riskini önlemek için otomatik ek genişletme kapalıdır; sözlükte bulunmayan nadir yöresel ifadeler veya yazım hataları kaçabilir.
- **Dar sözleşme sapması (`agir_olumsuz_ifadeler`):** Ortak sözleşmedeki *"Hem olumlu hem olumsuz ifade varsa karışık"* kuralına, ekip üyesi kararıyla yalnız şiddetli fiziksel/kullanılamazlık ifadeleri (`kazık gibi sert`, `tamamen kırık`, `paramparça`, `hiç uyuyamadım` vb.) için `olumsuz` döndüren dar istisna eklendi. Tüm zorunlu testler ve `karisik` beklentileri etkilenmemiştir.
- **Doğruluk uyarısı:** Otomatik testlerdeki 90/90 geçme oranı yalnızca tanımlı sözleşme ve kontrol vakalarını yansıtır; gerçek kullanıcı yorumlarındaki genel doğruluk oranı değildir.

## Bağımsız çalıştırma adımları
1. `php -l motor/duygu_analizi.php`
2. `php tests/analiz/test_duygu_analizi.php`
3. PHP içinden kullanım:
   ```php
   require_once __DIR__ . '/motor/duygu_analizi.php';
   $sonuc = yorumAnalizEt('Koltuk kaliteli ama kargo geç geldi');
   ```

## Birleştirme sırasında bakılacak noktalar
- Backend `yorumAnalizEt(string $yorum): array` fonksiyonunu `motor/duygu_analizi.php` üzerinden çağırmalıdır; dosya yüklendiğinde çıktı üretmez.
- Dönen dizi yalnızca `duygu`, `kategoriler`, `sikayetler` anahtarlarını taşır; puan veya ürün adı parametre olarak geçilmemelidir.
- `motor/argo.json`, `motor/kategoriler.json`, `motor/kelimeler.json` dosyaları `motor/duygu_analizi.php` ile aynı dizinde (`__DIR__`) kalmalıdır.
- `tests/analiz/` ve `teslim/analiz.md` canlı web klasörüne kopyalanmamalıdır.
- Birleştirmede `agir_olumsuz_ifadeler` dar istisnası (şiddetli fiziksel/kullanılamazlık şikâyetlerinin hafif olumluyu bastırması) ekipçe gözden geçirilebilir.

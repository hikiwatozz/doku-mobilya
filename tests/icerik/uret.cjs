// Doku projesinin sentetik verisini üretir. Çalıştırma için Node.js yeterlidir.
// Kullanım: node tests/icerik/uret.cjs
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
let seed = 20261225;
function random() {
  seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0;
  return seed / 4294967296;
}
function shuffle(items) {
  const a = [...items];
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(random() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
}
function norm(s) {
  return s.toLocaleLowerCase('tr-TR').replace(/[^\p{L}\p{N}\s]/gu, '').replace(/\s+/g, ' ').trim();
}
const products = [
  ['L Koltuk', 32990, 'Geniş oturumu ve çıkarılabilir sırt minderleri var. Köşe kısmında uzanmak için de yer kalıyor.'],
  ['Üçlü Kanepe', 24990, 'Üç kişilik oturumuyla salon için bir seçenek. İnce kolçakları ve yüksek ayakları var.'],
  ['Berjer', 10990, 'Yüksek sırtlığı ve geniş oturumu olan tek kişilik koltuk. Okuma köşelerine de sığıyor.'],
  ['Çift Kişilik Yatak Çerçevesi', 14990, '160 × 200 cm yatak için karyola çerçevesi. Başlığı ve çıtalı tabanı pakete dahil, yatak ayrı satılır.'],
  ['Sürgülü Gardırop', 22990, 'İki sürgülü kapısı, askı bölümü ve rafları var. Kapakları açarken önde ekstra alan gerektirmiyor.'],
  ['Şifonyer', 8990, 'Dört çekmeceli şifonyerin üst yüzeyi günlük eşyalar için de kullanılabilir. Duvara sabitleme aparatı dahildir.'],
  ['Açılır Yemek Masası', 8990, 'Dört kişilik masa, ortasındaki ek tabla açıldığında altı kişiye kadar yer sağlar.'],
  ['Yemek Sandalyesi', 3490, 'Sırtı hafif kavisli, oturma yüzeyi kumaş kaplı tek sandalye. Fiyat bir adet içindir.'],
  ['Konsol', 16990, 'Kapaklı bölümleri ve ortada bir çekmecesi var. Servis tabaklarını ve masa örtülerini bir arada tutar.'],
  ['Çalışma Masası', 5990, '120 × 60 cm tablası ve kablo geçiş deliği var. Dizüstü bilgisayar ve defter için düz bir çalışma alanı sunuyor.'],
  ['Kitaplık', 6490, 'Beş raflı, açık yüzlü kitaplık. Devrilmeyi önlemek için duvara sabitleme aparatıyla birlikte gelir.'],
  ['Çalışma Sandalyesi', 7490, 'Yüksekliği ayarlanabilen, tekerlekli çalışma sandalyesi. Sırt desteği ve kolçakları var.'],
].map(([ad, fiyat, aciklama], i) => ({
  id: i + 1, ad, kategori: ['Oturma Odası', 'Yatak Odası', 'Yemek Odası', 'Çalışma Odası'][Math.floor(i / 3)], fiyat, aciklama,
}));

// Her ürün için ayrı gözlemler. Bir satır, tek başına da okunabilen bir cümledir.
// Sıra pozitif, negatif ve nötr gözlem havuzlarını izler.
const observations = [
  [
    ['Köşe kısmında uzanmak çok rahat.', 'Koltuk salona tam oturdu.', 'Sırt minderleri yerinde duruyor.', 'Üç kişi oturunca arada boşluk bile kaldı.', 'Kumaşın dokusu beklediğimden güzel.', 'Köşe tarafı bizim salon için biçilmiş kaftan oldu.'],
    ['Köşe kısmı fotoğraftakinden daha dar geldi.', 'Sırt minderleri sürekli öne kayıyor.', 'Kumaşın bir yerinde iplik çıktı.', 'Oturumu bize biraz sert geldi.', 'L kısmı kapıdan zor geçti.'],
    ['Köşeyi pencerenin yanına koyduk.', 'Ölçüsünü almadan önce salonu yeniden ölçtüm.', 'Minderlerin kılıfı çıkıyor.', 'Koltuğu duvara yaslamadan yerleştirdik.'],
  ],
  [
    ['Üçlü kanepe dar salona tam uydu.', 'Ayakları yüksek, altını süpürmek kolay.', 'Kollarına yaslanınca rahat ettim.', 'Oturumu tam istediğim sertlikte.', 'Kumaşı ele hoş geliyor.', 'İki kişi oturunca çok ferah kaldı.'],
    ['Oturma yeri beklediğimden kısa çıktı.', 'Bir ayağı zemine tam basmıyor.', 'Kolçakta dikiş açılmış.', 'Kanepede uzun oturunca belim ağrıdı.', 'Kumaş hemen tüy topladı.'],
    ['Kanepenin ayaklarını evde taktık.', 'Televizyonun karşısına yerleştirdik.', 'Önce ölçüsüne bakıp karar verdim.', 'Arkasını duvara çevirdik.'],
  ],
  [
    ['Berjerin sırtı başımı da destekliyor.', 'Okuma köşesine çok yakıştı.', 'Tekli koltuk için oturumu baya geniş.', 'Kolları tam dirsek hizamda.', 'Kumaşına bayıldım.', 'Pencerenin yanında oturmak ayrı keyif.'],
    ['Berjerin oturumu beklediğimden sert.', 'Sırtlığı bana fazla dik geldi.', 'Kolçaklardan birinde çizik vardı.', 'Oturunca minder bir yana toplanıyor.', 'Boyu fotoğrafta daha yüksek görünüyordu.'],
    ['Berjeri pencere önüne aldık.', 'Tekli koltuğu yatak odasında kullanacağım.', 'Ayaklarını takıp köşeye koyduk.', 'Yanına küçük bir sehpa koymayı düşünüyorum.'],
  ],
  [
    ['Karyola 160’lık yatağımıza tam oldu.', 'Başlığa yaslanıp kitap okumak rahat.', 'Çıtalı tabanı sağlam duruyor.', 'Karyola sallanmadan duruyor.', 'Başlığın yüzeyi beklediğimden düzgün.', 'Yatağı yerleştirince ölçü tam denk geldi.'],
    ['Başlıkta ufak bir ezik vardı.', 'Karyola dönerken gıcırdıyor.', 'Çıtalardan biri eğri geldi.', 'Vida delikleri tam karşılaşmadı.', 'Yatak kenarında beklediğimden fazla boşluk kaldı.'],
    ['160’lık yatağımızı üzerine koyduk.', 'Karyolayı pencerenin karşısına kurduk.', 'Yatağı ayrıca aldık.', 'Başlığı duvarın önüne yerleştirdik.'],
  ],
  [
    ['Sürgülü kapaklar rahat açılıyor.', 'Gardırop dar odaya iyi oldu.', 'Askı kısmı uzun elbiseler için yeterli.', 'Raflara kazaklar tam sığdı.', 'Kapaklar kapanınca arada boşluk kalmadı.', 'Önde yer kaplamaması çok işime yaradı.'],
    ['Sürgü kapak takılarak açılıyor.', 'Bir rafın köşesi kırık geldi.', 'Askı borusu beklediğimden kısa.', 'Kapaklardan biri kapanırken sürtüyor.', 'Raf kenarlarında kaplama kalkmış.'],
    ['Gardırobu yatağın karşısına koyduk.', 'Bir tarafı askıya, diğer tarafı raflara ayırdım.', 'Kapakları yana kaydırarak açıyoruz.', 'Duvara olan mesafeyi önceden ölçtük.'],
  ],
  [
    ['Şifonyerin çekmeceleri rahat açılıyor.', 'Dört çekmeceye kıyafetler sığdı.', 'Üst yüzeye aynayı koyunca iyi durdu.', 'Çekmecelerin derinliği işime yaradı.', 'Şifonyer dar yere tam sığdı.', 'Kulpları tutması kolay.'],
    ['Üst çekmecenin kulpu gevşek geldi.', 'Çekmeceler kapanırken sürtüyor.', 'Şifonyerin üstünde çizik vardı.', 'Çekmece içi fotoğraftakinden sığ.', 'Bir çekmece rayı takılıyor.'],
    ['Şifonyeri dolabın yanına koyduk.', 'Üstüne küçük bir ayna astım.', 'Çekmeceleri çorap ve tişört için ayırdım.', 'Duvara sabitleme aparatını da taktık.'],
  ],
  [
    ['Masayı açınca altı kişi rahat oturduk.', 'Kapalı hali mutfağa tam sığdı.', 'Ek tabla kolay açılıyor.', 'Yemek masası sallanmıyor.', 'Tabla yüzeyi silince hemen temizleniyor.', 'Misafir gelince masayı büyütmek çok pratik.'],
    ['Masanın tablasında çizik vardı.', 'Ek parçayı açarken zorlandık.', 'Masa açıkken ortasında boşluk kalıyor.', 'Ayaklarından biri zeminde oynuyor.', 'Tabla beklediğimden ince geldi.'],
    ['Masayı mutfakla salon arasına koyduk.', 'Ek tablayı şimdilik açmadık.', 'Dört kişilik kullanıyoruz, misafir için aldık.', 'Sandalyeleri ayrıca seçtik.'],
  ],
  [
    ['Sandalyenin sırtı rahat destekliyor.', 'Oturma yeri yumuşak geldi.', 'Kumaş dokusu hoşuma gitti.', 'Sandalyeler masanın altına giriyor.', 'Tek sandalye eski masamıza uydu.', 'Oturunca dizime baskı yapmıyor.'],
    ['Sandalyenin bir ayağı kısa gibi duruyor.', 'Kumaşta küçük bir leke vardı.', 'Sırt kısmı bana fazla dik geldi.', 'Oturma minderi biraz ince.', 'Bir bağlantı vidası eksikti.'],
    ['Sandalyeyi yemek masasına ekledik.', 'Bir adet aldım, önce evde deneyeceğim.', 'Sırt kısmını masanın altına göre ölçtüm.', 'Sandalyeyi kendimiz monte ettik.'],
  ],
  [
    ['Konsola servis tabakları rahat sığdı.', 'Çekmece açılıp kapanırken takılmıyor.', 'Konsolun yüzeyi çok düzgün geldi.', 'Kapaklı bölümler epey eşya aldı.', 'Yemek masasının yanında güzel durdu.', 'Kulplar ele iyi oturuyor.'],
    ['Konsol kapağı biraz yamuk duruyor.', 'Çekmece açılırken ses yapıyor.', 'Üst tablaya çizik atılmış gibi geldi.', 'Raf aralığı büyük tabaklara yetmedi.', 'Kapaklardan biri zor kapanıyor.'],
    ['Konsolu yemek masasının yanına koyduk.', 'Servis tabaklarını alt bölüme yerleştirdim.', 'Çekmeceye masa örtülerini koyacağım.', 'Konsolun yerini önceden ayarladık.'],
  ],
  [
    ['Masa üstüne laptopla defter rahat sığdı.', 'Kablo deliği çok işime yaradı.', 'Çalışma masası sallanmadan duruyor.', 'Tabla genişliği tam istediğim gibi.', 'Dar çalışma köşesine uydu.', 'Masa yüzeyi yazı yazarken pürüzsüz.'],
    ['Masa yazarken biraz sallanıyor.', 'Tablanın kenarı pürüzlü geldi.', 'Kablo deliği priz tarafına denk gelmedi.', 'Bir köşesinde kaplama kalkmıştı.', 'Vida yuvası tam oturmadı.'],
    ['Masayı pencerenin yanına koydum.', 'Laptopu kablo deliğinin yanına aldım.', 'Önce 120 cm boşluk ayırdık.', 'Masayı çalışma odasına kurduk.'],
  ],
  [
    ['Kitaplığın raflarına kitaplar tam sığdı.', 'Beş raf olması çok işime yaradı.', 'Kitaplık duvarda düzgün duruyor.', 'Raflar kitaplarla dolunca da eğilmedi.', 'Açık raflardan kitap almak kolay.', 'Çalışma köşesini toparladı.'],
    ['Bir rafın kenarı kırık geldi.', 'Kitaplığın arka tarafı gevşek duruyor.', 'Kalın kitaplar için raf aralığı dar.', 'Raflardan biri ortadan hafif eğildi.', 'Vida deliklerinden biri kaymıştı.'],
    ['Kitaplığı masanın yanına koyduk.', 'Üst rafı defterlere ayırdım.', 'Duvara sabitleyip kitapları dizdik.', 'Alt raflara dosyaları yerleştirdim.'],
  ],
  [
    ['Sandalyenin yüksekliği masama uydu.', 'Sırt desteği oturunca iyi geldi.', 'Tekerlekler rahat dönüyor.', 'Kolçaklar masaya denk geldi.', 'Uzun oturuşta rahat ettim.', 'Yükseklik ayarı kolay yapılıyor.'],
    ['Sandalye aşağı doğru inip duruyor.', 'Kolçaklardan biri gevşek.', 'Tekerleklerden biri zor dönüyor.', 'Sırt desteği belime pek denk gelmedi.', 'Oturunca hafif yana kayıyor.'],
    ['Sandalyeyi çalışma masasına göre ayarladım.', 'Tekerleklerini evde taktık.', 'Yüksekliğini masaya göre indirdim.', 'Sandalyeyi ahşap zeminde kullanıyorum.'],
  ],
];

const general = {
  olumlu: [
    'Teslimat için aradıklarında saat de verdiler.', 'Kargo tam söyledikleri gün geldi.', 'Paketleme gayet özenliydi.',
    'Montaj ekibi işi temiz bıraktı.', 'Kurulum beklediğimden kısa sürdü.', 'Eksik parça çıkmadı, sevindim.',
    'Fiyatına göre iyi bir alışveriş oldu.', 'Bu bütçeyle işimizi gördü.', 'İlk kullanımda içime sindi.',
    'Satışta ölçüleri tek tek anlattılar.', 'Soruma telefonda hemen döndüler.', 'Kapıya kadar getirdiler sağ olsunlar.',
    'Valla beklediğimden iyi çıktı.', 'İyi ki ölçüp sipariş etmişiz.', 'Fiyatı biraz düşündürdü ama değdi.',
    'Teslimat mesajı da vaktinde geldi.', 'Paketleri açınca hasar yoktu.', 'Kurulumu kendimiz rahatça yaptık.',
    'F/P açısından gayet iyi.', 'Sipariş verirken yardımcı oldular.',
    'F/P iyi ya, bu paraya iş görür.', 'Teslimatla ilgili msj da geldi, saat şaşmadı.',
    'Kurulum ekibine tşk, çabucak hallettiler.', 'Satıştaki arkadaş ölçüleri anlattı, sağ olsun.',
    'Valla bu kadarını beklemiyodum, iyi çıktı.', 'Montajı kendim yaptım, öyle gözümde büyüttüğüm gibi değil.',
    'Kargo işi de şıp diye bitti, oh be.', 'Bu fiyata daha ne olsun ya.',
  ],
  olumsuz: [
    'Kargo için iki gün evde bekledik.', 'Teslimat saati son anda değişti.', 'Paketin köşesi ezilmişti.',
    'Montaj için tekrar randevu almam gerekti.', 'Kurulumda bir vida eksik çıktı.', 'Ekip geç haber verdi.',
    'Fiyatına göre daha iyisini beklerdim.', 'Bu paraya bu işçilik pek olmadı.', 'Destek hattına ulaşmak zor oldu.',
    'Eksik parça için yazdım, hâlâ dönüş yok.', 'Kargo işi baya uzadı ya.', 'Montaj için bi daha izin almam gerekti.',
    'Fiyatı fazla geldi açıkçası.', 'Teslimat mesajı hiç gelmedi.', 'Kurulumdan sonra ortalık epey dağınıktı.',
    'Müşteri hizmetlerinden net bilgi alamadım.', 'İndirimde aldım diye sevindim, yine de pahalı geldi.',
    'Kargo için evde bekle bekle, gelen giden yok.', 'Montaj ekibi için işten izin aldım, boşa gitti ya.',
    'F/P pek olmadı benim için.', 'Msj falan gelmedi, teslimatı kaçırmışım.',
    'Destek hattına yazdım, tık yok hâlâ.', 'Bu paraya bi de montajla uğraştık ya.',
    'Kargo saatini değiştirip haber bile vermediler.', 'Müşteri hiz. ile görüştüm, net bi cevap yok.',
  ],
  notr: [
    'Siparişi hafta başında verdim.', 'Teslimat için cuma gününü seçtik.', 'Kargo bugün geldi.',
    'Montaj için randevu aldık.', 'Sipariş için msj geldi.',
    'Fiyatına bakıp sipariş verdim.', 'Ölçüleri mağazada not aldım.', 'Paketleri salona aldık.',
    'Siparişi internetten verdik.', 'Teslim alırken kutuları saydık.',
    'Önce evde yerini ayarladık.', 'Fiyatını birkaç gün takip ettim.',
  ],
};

function style(s) {
  // Yazım biçimleri cümlelerin bir bölümünde değişir. Anlam korunur.
  const r = random();
  if (r < 0.16) {
    s = s.replace(/beklediğimden/g, 'bekledigimden')
      .replace(/gayet/g, 'baya').replace(/içime/g, 'icime').replace(/için/g, 'icin')
      .replace(/çok/g, 'cok').replace(/düzgün/g, 'duzgun')
      .replace(/açıkçası/g, 'acikcasi').replace(/ölçü/g, 'olcu');
    s = s[0].toLocaleLowerCase('tr-TR') + s.slice(1);
  } else if (r < 0.27) {
    s = s.replace(/bir daha/g, 'bi daha').replace(/bir /g, 'bi ')
      .replace(/olmadı/g, 'olmadi');
  } else if (r < 0.33) {
    s = s.replace(/müşteri hizmetlerinden/gi, 'müşteri hiz. üzerinden')
      .replace(/santimetre/g, 'cm').replace(/kargo için/gi, 'kargo icin');
  }
  return s;
}

// Aynı parçaya ilişkin karşıt veya yinelenen gözlemleri yan yana getirme.
function overlaps(a, b) {
  const features = [
    /kapak|sürgü/, /raf/, /çekmece|rayı/, /sırt|bel deste|başlık/,
    /otur|minder/, /kumaş|dikiş|kaplama/, /ayak|tekerlek/, /vida|bağlantı/,
    /tabla|yüzey/, /kolçak|kolları/, /ölçü|sığ/, /kablo/, /yükseklik/,
    /askı/, /montaj|kurulum/, /sallan|oynuyor|oynuyo|gıcır/,
  ];
  const lower = s => s.toLocaleLowerCase('tr-TR');
  const bigrams = s => {
    const words = lower(s).replace(/[^\p{L}\p{N}\s]/gu, ' ').trim().split(/\s+/);
    return new Set(words.slice(1).map((word, i) => words[i] + ' ' + word));
  };
  const first = bigrams(a);
  return features.some(f => f.test(lower(a)) && f.test(lower(b))) ||
    [...bigrams(b)].some(pair => first.has(pair));
}

function createReviews() {
  const extra = require('./ek_gozlemler.cjs');
  const experiences = require('./deneyimler.cjs');
  const all = [];
  const used = new Set();
  const firstNames = ['Ece', 'Mert', 'Elif', 'Deniz', 'Aslı', 'Arda', 'Selin', 'Kerem', 'Duru', 'Eren', 'İpek', 'Bora', 'Seda', 'Can', 'Zeynep', 'Emre', 'Selen', 'Ekin', 'Buse', 'Ozan', 'Yağmur', 'Umut', 'Ada', 'Eylül', 'Cem', 'Melis', 'Ayça', 'Barış', 'Naz', 'Tolga'];
  const initials = ['A.', 'K.', 'Y.', 'D.', 'S.', 'Ç.', 'B.', 'T.', 'Ö.', 'E.', 'G.', 'M.'];
  for (const p of products) {
    const [pos, neg, neu] = observations[p.id - 1].map((list, i) => [...list, ...extra[p.id - 1][i]]);
    const rows = [];
    function addReview(text, mood) {
      const key = norm(text);
      if (used.has(key) || text.length < 3 || text.length > 500) return false;
      used.add(key);
      const score = mood === 'olumlu' ? [4, 5, 5] : mood === 'olumsuz' ? [1, 2, 2] : mood === 'karisik' ? [2, 3, 4] : [3];
      const name = firstNames[Math.floor(random() * firstNames.length)];
      const initial = initials[Math.floor(random() * initials.length)];
      rows.push({ urun_id: p.id, isim: name + ' ' + initial, yorum: text, puan: score[Math.floor(random() * score.length)] });
      return true;
    }
    for (const [mood, target] of [['olumlu', 100], ['olumsuz', 75], ['karisik', 50], ['notr', 25]]) {
      let count = 0;
      const experienceIndex = ['olumlu', 'olumsuz', 'karisik'].indexOf(mood);
      if (experienceIndex >= 0) {
        for (const text of experiences[p.id - 1][experienceIndex]) if (addReview(text, mood)) count++;
      }
      const groups = [];
      const own = mood === 'olumlu' ? pos : mood === 'olumsuz' ? neg : neu;
      if (mood !== 'karisik') {
        const pairs = [], generalPairs = [];
        for (const a of own) for (const b of own) if (a !== b && !overlaps(a, b)) pairs.push(a + ' ' + b);
        for (const a of own) for (const b of general[mood]) generalPairs.push(a + ' ' + b, b + ' ' + a);
        groups.push([own, mood === 'notr' ? 4 : 8], [pairs, mood === 'notr' ? 9 : Math.floor(target * 0.3)], [generalPairs, target]);
      } else {
        const pairs = [], generalPairs = [];
        for (const a of pos) for (const b of general.olumsuz) {
          generalPairs.push(a + ' ' + b, b + ' ' + a);
        }
        for (const a of neg) for (const b of general.olumlu) {
          generalPairs.push(a + ' ' + b, b + ' ' + a);
        }
        for (const a of pos) for (const b of neg) {
          if (!overlaps(a, b)) pairs.push(a + ' ' + b, b + ' ' + a);
        }
        groups.push([pairs, 22], [generalPairs, target]);
      }
      for (const [candidates, quota] of groups) {
        let added = 0;
        for (const candidate of shuffle(candidates)) {
          if (count === target || added === quota) break;
          const text = style(candidate);
          if (addReview(text, mood)) {
            count++;
            added++;
          }
        }
      }
      if (count !== target) throw Error(p.ad + ' için yeterli ' + mood + ' örneği yok');
    }
    all.push(...shuffle(rows));
  }
  return all.map((r, i) => ({ id: i + 1, ...r }));
}

function writeJson(name, value) {
  const dir = path.join(root, 'data');
  fs.mkdirSync(dir, { recursive: true });
  fs.writeFileSync(path.join(dir, name), JSON.stringify(value, null, 2) + '\n', 'utf8');
}
if (require.main === module) {
  const { testler } = require('./ornekler.cjs');
  writeJson('firma.json', {
    ad: 'İnegöl Mobilya',
    slogan: 'Evinize göre mobilya.',
    tanitim: 'Salona bir koltuk, çalışma köşesine bir masa mı arıyorsunuz? İnegöl Mobilya ile evinizin her odasına uygun mobilyalar bulabilirsiniz.',
  });
  writeJson('urunler.json', products);
  writeJson('yorumlar.json', createReviews());
  writeJson('test_yorumlari.json', testler);
  console.log('Dört JSON dosyası üretildi. Doğrulama için dogrula.cjs çalıştırın.');
}
module.exports = { products, norm, createReviews };

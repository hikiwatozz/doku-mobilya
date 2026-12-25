// Bağımsız, elle etiketlenmiş örnekler. Üretim yorumlarından ayrı tutulur.
const entries = [
  ['Kanepeyi beklediğim gün getirdiler, paketleme de iyiydi.', 'olumlu', ['kargo', 'kalite'], []],
  ['Berjerin oturumu baya rahat, akşamları orda kitap okuyorum.', 'olumlu', ['konfor'], []],
  ['Montajı şıp diye bitirdiler, valla temiz iş çıkardılar.', 'olumlu', ['montaj', 'kalite'], []],
  ['Masanın tablası sağlam duruyor, fiyatı da gayet makul.', 'olumlu', ['kalite', 'fiyat'], []],
  ['Destek ekibi ölçü soruma hemen döndü, çok yardımcı oldular.', 'olumlu', ['musteri_hizmetleri'], []],
  ['Sandalye belimi destekliyor, yüksekliğini ayarlamak da kolay.', 'olumlu', ['konfor'], []],
  ['Kargo gecikti, üstelik montaj randevusuna da gelmediler.', 'olumsuz', ['kargo', 'montaj'], ['kargo', 'montaj']],
  ['Dolabın kapağı yamuk, bu fiyata hiç olmadı ya.', 'olumsuz', ['kalite', 'fiyat'], ['kalite', 'fiyat']],
  ['Destek hattına üç kere yazdım ya, hâlâ cevap yok.', 'olumsuz', ['musteri_hizmetleri'], ['musteri_hizmetleri']],
  ['Koltukta yarım saat oturdum, sırtım ağrıdı.', 'olumsuz', ['konfor'], ['konfor']],
  ['Masa sallanıyor, kenarındaki kaplama da kalkmış.', 'olumsuz', ['kalite'], ['kalite']],
  ['Montaj icin bi daha izin almam gerekti, ekip gelmedi.', 'olumsuz', ['montaj'], ['montaj']],
  ['Koltuk rahat ama teslimat iki gün sarktı.', 'karisik', ['konfor', 'kargo'], ['kargo']],
  ['Kargo vaktinde geldi de kurulumda iki vida eksikti.', 'karisik', ['kargo', 'montaj'], ['montaj']],
  ['Masanın işçiliği güzel, yalnız fiyatı biraz yüksek geldi.', 'karisik', ['kalite', 'fiyat'], ['fiyat']],
  ['Müşteri hizmetleri hızlı döndü ama montaj için geç randevu verdiler.', 'karisik', ['musteri_hizmetleri', 'montaj'], ['montaj']],
  ['Berjerin kumaşı güzel de oturumu bana sert geldi.', 'karisik', ['kalite', 'konfor'], ['konfor']],
  ['İndirimde aldım, fiyatı iyiydi; kargo işi baya uzadı ya.', 'karisik', ['fiyat', 'kargo'], ['kargo']],
  ['Kargo için salı gününü seçtik.', 'notr', ['kargo'], []],
  ['Montajı cumartesiye planladık.', 'notr', ['montaj'], []],
  ['Masa geldi, daha kurmadık.', 'notr', [], []],
  ['Fiyatına baktım, siparişi dün verdim.', 'notr', ['fiyat'], []],
  ['Sandalye iki kutuda geldi, kutuları açmadım henüz.', 'notr', ['kargo'], []],
  ['Koltuk salonda şimdilik pencerenin önünde duruyor.', 'notr', [], []],
];
const testler = entries.map(([yorum, duygu, kategoriler, sikayetler]) => ({
  yorum, beklenen: { duygu, kategoriler, sikayetler },
}));
module.exports = { testler };

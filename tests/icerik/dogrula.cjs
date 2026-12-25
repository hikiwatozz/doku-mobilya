// Kullanım: node tests/icerik/dogrula.cjs
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '../..');
const norm = s => s.toLocaleLowerCase('tr-TR').replace(/[^\p{L}\p{N}\s]/gu, '').replace(/\s+/g, ' ').trim();
function read(name) {
  const bytes = fs.readFileSync(path.join(root, 'data', name));
  assert(!(bytes[0] === 0xef && bytes[1] === 0xbb && bytes[2] === 0xbf), name + ': BOM var');
  const text = new TextDecoder('utf-8', { fatal: true }).decode(bytes);
  return JSON.parse(text);
}
function keys(obj, expected) {
  assert.deepEqual(Object.keys(obj).sort(), [...expected].sort());
}
const firma = read('firma.json');
const urunler = read('urunler.json');
const yorumlar = read('yorumlar.json');
const testler = read('test_yorumlari.json');
keys(firma, ['ad', 'slogan', 'tanitim']);
assert.equal(firma.ad, 'İnegöl Mobilya');
assert(firma.slogan && firma.tanitim);
assert.equal(urunler.length, 12);
const categories = ['Oturma Odası', 'Yatak Odası', 'Yemek Odası', 'Çalışma Odası'];
const requiredNames = new Map([
  [1, 'koltuk'],
  [4, 'yatak'],
  [7, 'yemek masası'],
  [10, 'çalışma masası'],
]);
urunler.forEach((p, i) => {
  keys(p, ['id', 'ad', 'kategori', 'fiyat', 'aciklama']);
  assert.equal(p.id, i + 1);
  assert.equal(p.kategori, categories[Math.floor(i / 3)]);
  assert(Number.isSafeInteger(p.fiyat) && p.fiyat > 0);
  assert(p.ad && p.aciklama);
  if (requiredNames.has(p.id)) {
    const required = requiredNames.get(p.id);
    assert(p.ad.toLocaleLowerCase('tr-TR').includes(required), p.id + ' numaralı ürün adı "' + required + '" içermeli');
  }
});
assert.equal(yorumlar.length, 3000);
const seen = new Set();
const counts = Array(12).fill(0);
yorumlar.forEach((r, i) => {
  keys(r, ['id', 'urun_id', 'isim', 'yorum', 'puan']);
  assert.equal(r.id, i + 1);
  assert(Number.isInteger(r.urun_id) && r.urun_id >= 1 && r.urun_id <= 12);
  counts[r.urun_id - 1]++;
  assert(typeof r.isim === 'string' && [...r.isim].length >= 2 && [...r.isim].length <= 50);
  assert(typeof r.yorum === 'string' && [...r.yorum].length >= 3 && [...r.yorum].length <= 500);
  assert(Number.isInteger(r.puan) && r.puan >= 1 && r.puan <= 5);
  assert(!norm(r.yorum).includes('doku mobilya'), 'Eski marka adı: ' + r.id);
  const key = norm(r.yorum);
  assert(!seen.has(key), 'Tekrar: ' + r.id);
  seen.add(key);
});
assert(counts.every(n => n === 250));
assert.equal(testler.length, 24);
const moods = ['olumlu', 'olumsuz', 'karisik', 'notr'];
const topics = ['kargo', 'kalite', 'montaj', 'fiyat', 'musteri_hizmetleri', 'konfor'];
const moodCounts = Object.fromEntries(moods.map(m => [m, 0]));
const testSeen = new Set();
let multi = 0, colloquial = 0;
for (const r of testler) {
  keys(r, ['yorum', 'beklenen']);
  keys(r.beklenen, ['duygu', 'kategoriler', 'sikayetler']);
  const { duygu, kategoriler, sikayetler } = r.beklenen;
  assert(moods.includes(duygu));
  moodCounts[duygu]++;
  for (const list of [kategoriler, sikayetler]) {
    assert(Array.isArray(list) && new Set(list).size === list.length);
    assert(list.every(t => topics.includes(t)));
  }
  assert(sikayetler.every(t => kategoriler.includes(t)));
  const key = norm(r.yorum);
  assert(!seen.has(key) && !testSeen.has(key));
  assert(!key.includes('doku mobilya'));
  testSeen.add(key);
  if (kategoriler.length >= 2) multi++;
  if (/(?:^|[^\p{L}])(?:valla|ya|bi|baya|şıp|icin)(?=$|[^\p{L}])/u.test(r.yorum.toLocaleLowerCase('tr-TR'))) colloquial++;
}
assert(Object.values(moodCounts).every(n => n === 6));
assert(multi >= 6 && colloquial >= 6);
console.log('GEÇTİ: UTF-8/BOM, JSON, alanlar, ID, fiyat, puan, uzunluk ve bağlantılar.');
console.log('Ürün: ' + urunler.length + '; yorum: ' + yorumlar.length + '; ürün başına: ' + counts.join(', '));
console.log('Normalize benzersiz yorum: ' + seen.size + '; eski marka eşleşmesi: 0.');
console.log('Bağımsız test: ' + JSON.stringify(moodCounts) + '; çok konulu: ' + multi + '; günlük dil: ' + colloquial);
if (process.argv.includes('--ornekler')) {
  for (const p of urunler) {
    const list = yorumlar.filter(r => r.urun_id === p.id);
    console.log('\n' + p.id + ' ' + p.ad);
    for (const i of [0, 83, 166]) console.log('  ' + list[i].yorum);
  }
  console.log('\n24 bağımsız örnek');
  for (const r of testler) console.log('  ' + r.beklenen.duygu + ' | ' + r.yorum + ' | ' + r.beklenen.kategoriler.join(',') + ' | ' + r.beklenen.sikayetler.join(','));
}

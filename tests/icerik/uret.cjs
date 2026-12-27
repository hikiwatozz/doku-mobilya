// Yalnız data/yorumlar.json üretilir. Node.js dışında bağımlılık yoktur.
// Kullanım: node tests/icerik/uret.cjs
const fs = require('node:fs');
const path = require('node:path');
const kimlikler = require('./kimlikler.json');
const korunan = require('./korunan.json');
const urunSahneleri = [...require('./sahneler.cjs'), ...require('./sahneler_456.cjs'),
  ...require('./sahneler_789.cjs'), ...require('./sahneler_101112.cjs')];
const teslimat = require('./teslimat_sahneleri.cjs');
const denge = require('./denge_sahneleri.cjs');
const kisalar = require('./kisa_yorumlar.cjs');
const ekSahneler = require('./ek_sahneler.cjs');
const anaUzunlar = [...require('./uzun_anlatilar_123.cjs'), ...require('./uzun_anlatilar_456.cjs'),
  ...require('./uzun_anlatilar_789.cjs'), ...require('./uzun_anlatilar_101112.cjs')];
const ekUzunlar = require('./uzun_anlatilar_ek.cjs');
const ekUzunlar2 = require('./uzun_anlatilar_ek2.cjs');
const uzunAnlatilar = anaUzunlar.map((s, i) => [s, ekUzunlar[i], ekUzunlar2[i]].filter(Boolean).join('\n'));
const devamlar = [...require('./uzun_devam_123.cjs'), ...require('./uzun_devam_456.cjs'),
  ...require('./uzun_devam_789_101112.cjs')];
// Yalnız ilgili anlatımla birlikte okunup doğrulanan devamlar kullanılır.
const uygunDevam = [
  [0,1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19],
  [0,1,2,4,5,6,9,17], [0,3,6,7,9,11,12,15,17,18],
  [0,2,6,7,10,13,15], [0,1,2,5,6,7,9,10,13,14],
  [0,1,2,3,4,5,6,7,8], [0,1,2,3,4,5,6,7,8,9],
  [0,1,2,3,4,5,6,7,8,11], [0,1,2,3,4,5,6,7,8,10],
  [0,1,2,3,4,5,6,7,8,10,12], [0,1,2,3,4,5,6,7,8,9,11],
  [0,1,2,3,5,11]
];
const kisaPuanlar = [
  '5552215235','5452522525','5552425225','5552251552',
  '5522552252','5512525155','5225425255','5552522535',
  '5525225252','5525252252','5242525254','5253515252'
];
const norm = s => s.toLocaleLowerCase('tr-TR').replace(/[^\p{L}\p{N}\s]/gu, '').replace(/\s+/g, ' ').trim();
let seed = 20261226;
function random() { seed = (Math.imul(seed, 1664525) + 1013904223) >>> 0; return seed / 4294967296; }
function shuffle(a) {
  a = [...a];
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(random() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
}
const length = s => s.trim().split(/\s+/u).length;
const bucket = s => { const n = length(s); return n <= 4 ? 0 : n <= 12 ? 1 : n <= 30 ? 2 : 3; };
function style(s) {
  const n = random();
  if (n < .045) return s.toLocaleLowerCase('tr-TR')
    .replace(/[çğıöşü]/g, c => ({ç:'c',ğ:'g',ı:'i',ö:'o',ş:'s',ü:'u'})[c])
    .replace(/[.!?]+$/u, '');
  if (n < .14) return s.toLocaleLowerCase('tr-TR').replace(/[.!?]+$/u, '');
  return s;
}
function createReviews() {
  seed = 20261226;
  const used = new Set();
  const result = new Map();
  for (const [id, isim, urun_id] of kimlikler) {
    if (!korunan[id]) continue;
    const [yorum, puan] = korunan[id];
    used.add(norm(yorum));
    result.set(id, {id, isim, yorum, puan, urun_id});
  }
  for (let p = 0; p < 12; p++) {
    const ids = kimlikler.filter(x => x[2] === p + 1 && !result.has(x[0]));
    const candidates = [];
    function addScene(line, scene, dengeMi = false) {
      const [raw, short, a, b, c] = line.split('|');
      if (!short || !a || !b || !c) throw Error('Eksik sahne ' + scene);
      const score = Number(raw) || 3;
      const full = [a, b, c].join(' ');
      const forms = [dengeMi ? a : short, a + ' ' + b, full];
      for (const yorum of forms) candidates.push({yorum, puan: score, scene});
      // Az sayıdaki eksik aday için aynı olaya ait ek anlatım.
      candidates.push({yorum: b + ' ' + c, puan: score, scene, yedek: true});
    }
    urunSahneleri[p].split('\n').forEach((s, i) => addScene(s, 'urun' + i));
    teslimat[p].split('\n').forEach((s, i) => addScene(s, 'hizmet' + i));
    denge[p].split('\n').forEach((s, i) => addScene(s, 'denge' + i, true));
    ekSahneler[p].split('\n').forEach((s, i) => addScene(s, 'ek' + i));
    kisalar[p].forEach((yorum, i) => candidates.push({yorum, puan: Number(kisaPuanlar[p][i]), scene: 'kisa' + i}));
    for (const [i, line] of (uzunAnlatilar[p] || '').split('\n').entries()) {
      if (!line) continue;
      const [puan, metin] = line.split('|');
      const devam = (devamlar[p].split('\n')[i] || '').replace(/^\d\|/u, '');
      const yorum = uygunDevam[p].includes(i) && length(metin) < 31 && length(metin) >= 22 && devam
        ? metin + ' ' + devam : metin;
      candidates.push({yorum, puan: Number(puan), scene: 'uzun' + i});
    }
    const selected = [], counts = [0, 0, 0, 0], sceneCounts = new Map();
    for (const [id] of kimlikler.filter(x => x[2] === p + 1 && result.has(x[0]))) counts[bucket(result.get(id).yorum)]++;
    const pools = [0,1,2,3].map(n => shuffle(candidates.filter(x => bucket(x.yorum) === n)));
    function take(n, limit, cap) {
      for (const x of pools[n]) {
        if (selected.length >= ids.length || counts[n] >= limit) break;
        if (x.taken || x.yedek || (sceneCounts.get(x.scene) || 0) >= cap) continue;
        const yorum = style(x.yorum), key = norm(yorum);
        if (used.has(key)) continue;
        used.add(key); x.taken = true;
        selected.push({...x, yorum}); counts[n]++;
        sceneCounts.set(x.scene, (sceneCounts.get(x.scene) || 0) + 1);
      }
    }
    const targets = [38, 87, 87, 38];
    for (const n of [3,0,1,2]) take(n, targets[n], 7);
    for (const cap of [4, 5]) for (const n of [2,1,3,0]) take(n, 1000, cap);
    if (selected.length < ids.length) {
      for (const x of shuffle(candidates.filter(x=>x.yedek))) {
        if (selected.length >= ids.length) break;
        const yorum=style(x.yorum), key=norm(yorum);
        if (used.has(key)) continue;
        used.add(key); selected.push({...x, yorum}); counts[bucket(yorum)]++;
      }
    }
    if (selected.length !== ids.length) throw Error('Yetersiz aday ' + (p + 1));
    shuffle(selected).forEach((x, i) => {
      const [id, isim, urun_id] = ids[i];
      result.set(id, {id, isim, yorum: x.yorum, puan: x.puan, urun_id});
    });
  }
  const rows = kimlikler.map(([id]) => result.get(id));
  // Hedefli metinler tek tek yazılmıştır. Kimlik ve puanlar temel kayıttan alınır.
  require('./hedefli_uygula.cjs')(rows);
  require('./cekmece_uyum.cjs')(rows);
  return rows;
}
if (require.main === module) {
  const rows = createReviews();
  fs.writeFileSync(path.resolve(__dirname, '../../data/yorumlar.json'), JSON.stringify(rows, null, 2) + '\n');
  console.log(rows.length + ' sentetik yorum yazıldı.');
}
module.exports = {norm, createReviews};

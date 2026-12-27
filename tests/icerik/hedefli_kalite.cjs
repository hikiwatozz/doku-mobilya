// Sekiz sözcüklü ortak parçaları ve tam içerme ilişkilerini denetler.
// Kullanım: node tests/icerik/hedefli_kalite.cjs [girdi.json] [sonuc.json]
const fs = require('node:fs');
const path = require('node:path');
const input = process.argv[2] || path.resolve(__dirname, '../../data/yorumlar.json');
const output = process.argv[3];
const rows = JSON.parse(fs.readFileSync(input, 'utf8').replace(/^\uFEFF/u, ''));
const fold = s => s.toLocaleLowerCase('tr-TR').normalize('NFC')
  .replace(/[çğıöşü]/gu, c => ({ç:'c',ğ:'g',ı:'i',ö:'o',ş:'s',ü:'u'})[c]);
function measure(foldTurkish) {
const tokens = rows.map(row => (foldTurkish ? fold(row.yorum) : row.yorum.toLocaleLowerCase('tr-TR').normalize('NFC'))
  .match(/[\p{L}\p{N}]+/gu) || []);
const frequencies = new Map();
for (const list of tokens) {
  const key = list.join(' ');
  frequencies.set(key, (frequencies.get(key) || 0) + 1);
}
const postings = new Map();
for (let i = 0; i < tokens.length; i++) {
  const grams = new Set();
  for (let j = 0; j + 8 <= tokens[i].length; j++) {
    grams.add(tokens[i].slice(j, j + 8).join(' '));
  }
  for (const gram of grams) {
    if (!postings.has(gram)) postings.set(gram, []);
    postings.get(gram).push(i);
  }
}
const pairs = new Set();
for (const list of postings.values()) {
  for (let a = 0; a < list.length; a++) {
    for (let b = a + 1; b < list.length; b++) {
      pairs.add(list[a] * rows.length + list[b]);
    }
  }
}
const containment = [];
const normalized = tokens.map(list => ' ' + list.join(' ') + ' ');
for (const key of pairs) {
  const a = Math.floor(key / rows.length), b = key % rows.length;
  if (tokens[a].length <= tokens[b].length && normalized[b].includes(normalized[a])) {
    containment.push([rows[a].id, rows[b].id]);
  } else if (tokens[b].length <= tokens[a].length && normalized[a].includes(normalized[b])) {
    containment.push([rows[b].id, rows[a].id]);
  }
}
return {n: rows.length, normalizeTekrarGrubu: [...frequencies.values()].filter(n => n > 1).length,
  ortakSekizCift: pairs.size, tamIcermeCift: containment.length, tamIcermeOrnekleri: containment.slice(0, 100)};
}
const result = {...measure(false), turkceKarakterKatlanmis: measure(true)};
const json = JSON.stringify(result, null, 2) + '\n';
if (output) fs.writeFileSync(output, json);
else process.stdout.write(json);

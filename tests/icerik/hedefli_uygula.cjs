// Her satır tek bir kayda ait bağımsız metindir. Puan ve kimlikler temel veriden korunur.
const fs = require('node:fs');
const path = require('node:path');

module.exports = function hedefliMetinleriUygula(rows) {
  const byId = new Map(rows.map(row => [row.id, row]));
  const seen = new Set();
  const files = fs.readdirSync(__dirname)
    .filter(name => /^hedefli_(?:\d{2}|ek)\.txt$/u.test(name)).sort();
  for (const file of files) {
    const content = fs.readFileSync(path.join(__dirname, file), 'utf8').replace(/^\uFEFF/u, '');
    for (const line of content.split(/\r?\n/u).filter(Boolean)) {
      const separator = line.indexOf('|');
      const id = Number(line.slice(0, separator));
      const text = line.slice(separator + 1).trim();
      if (separator < 1 || !Number.isSafeInteger(id) || !byId.has(id) || seen.has(id)
          || [...text].length < 3 || [...text].length > 500) {
        throw new Error('Geçersiz hedefli metin: ' + file + ' / ' + id);
      }
      seen.add(id);
      byId.get(id).yorum = text;
    }
  }
  if (seen.size !== 748) throw new Error('Beklenen 748 hedefli metin bulunamadı: ' + seen.size);
};

// Ürün fotoğraflarıyla çelişen eski sahne ifadeleri için ID bazlı düzeltmeler.
// Dört çekmeceye eşya sığması gibi geçerli kullanım ifadelerine dokunulmaz.
const duzeltmeler = [
  [6, 67, 'dört çekmeceyi', 'çekmeceleri'],
  [6, 1013, 'Dört çekmeceyi', 'Altı çekmeceyi'],
  [6, 1639, 'diğer üçünde', 'diğerlerinde'],
  [6, 2170, 'Dört çekmeceyi', 'Çekmeceleri'],
  [9, 354, 'ortadaki çekmeceye', 'üst çekmecelerden birine'],
  [9, 422, 'ortadaki çekmeceye', 'üst çekmecelerden birine'],
  [9, 435, 'Ortadaki çekmece', 'Üst çekmecelerden biri'],
  [9, 2236, 'ortadaki çekmece', 'üst çekmecelerden biri'],
  [9, 2514, 'ortadaki çekmeceye', 'üst çekmecelerden birine']
];

module.exports = function cekmeceUyumunuUygula(yorumlar) {
  const satirlar = new Map(yorumlar.map(y => [y.id, y]));
  for (const [urunId, id, once, sonra] of duzeltmeler) {
    const satir = satirlar.get(id);
    if (!satir || satir.urun_id !== urunId || !satir.yorum.includes(once)) {
      throw Error('Çekmece düzeltmesi için beklenen kayıt bulunamadı: ' + id);
    }
    satir.yorum = satir.yorum.replace(once, sonra);
  }
};

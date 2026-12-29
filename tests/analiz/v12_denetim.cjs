// Yalnız denetim içindir. Puanlar etiket olarak kullanılmaz.
const fs=require('node:fs');
const [input,output]=process.argv.slice(2);
if(!input||!output)throw Error('Kullanım: node v12_denetim.cjs ölçüm.json denetim.json');
const rows=JSON.parse(fs.readFileSync(input,'utf8')).full;
const rules=[
 ['deyim_olumlu',/iş(im|imiz|i|imize|ime)?\s+gör|iş(e|e\s+de)?\s+yaradı|içime\s+sin|aradığım|paraya\s+değ|daha\s+önce\s+als|bir\s+tane\s+daha|aratmad|çok\s+iş|elin(e|e\s+sağlık)|kalkmak\s+istem|kalkasım|sıraya\s+gir|yer\s+kap|işimizi\s+gör/iu],
 ['deyim_olumsuz',/bir\s+daha\s+(al|sipariş)|elim(de|de\s+kaldı)|boşa\s+git|değme|pişman|idare\s+eder|eh\s+işte|keşke|hüsran|süründ|uğraş/iu],
 ['fiziksel',/minder|sırt\s+yast|dikiş|kaplama|çekmece|sürgü|teker|amortisör|menteşe|yayları|köşe\s+kıs|kolçak|ayak|vidalar|kumaş/iu],
 ['süreç',/randevu|teslim|nakliye|kargo|montaj|kurulum|destek|temsilci|iade|değişim/iu],
 ['örtük_arıza',/düzelti|düzeltmek|sıkıyor|iki\s+elle|havada\s+kal|karton|tutmuyor|tutunmuyor|öne\s+gel|şekli\s+değiş|yayları\s+hiss|batıyor|sürt|çökm|gevşe|takıl|dar\s+geld|küçük\s+geld|sallan|aşağı\s+in/iu],
 ['olumsuzlama',/\b(değil|değildi|değilmiş|yok|yoktu|hiç|olmaz|sayılmaz|söyleyemem|edemem|kalmadı)\b|madı|medi|mıyor|miyor/iu],
 ['argo_yazım',/\b(?:bok|çöp|leş|kazık|efsane|rezalet|müthiş|baya|valla|bi\s+daha|f\/p)\b|[a-zçğıöşü]{2,}([a-zçğıöşü])\1{2,}|\b(?:cok|guzel|kotu|gelmio|gelmiyo|iyiymis)\b/iu],
 ['ironi',/harika\s+teslimat|ne\s+hızlı|müthiş\s+kalite|harika\s+gerçekten|sağ\s+olsun|çok\s+teşekkür/iu],
 ['bağlaç',/\b(ama|fakat|yalnız|ancak|ve|yine\s+de|rağmen)\b|[.!?]\s+\S/iu]
];
const products={}, types={}, flagged=[];
for(const r of rows){
 const tags=rules.filter(([,re])=>re.test(r.metin)).map(([k])=>k);
 const mismatch=(r.puan<=2&&r.sonuc.duygu!=='olumsuz')||(r.puan>=4&&r.sonuc.duygu==='olumsuz');
 if(mismatch)tags.push('puan_ile_aykırı_aday');
 if(r.sonuc.duygu==='notr'&&tags.some(t=>['deyim_olumlu','deyim_olumsuz','örtük_arıza','ironi'].includes(t)))tags.push('nötr_anlam_adayı');
 const p=products[r.urun_id]??={toplam:0,duygular:{},adaylar:{}};
 p.toplam++;p.duygular[r.sonuc.duygu]=(p.duygular[r.sonuc.duygu]||0)+1;
 for(const t of tags){types[t]=(types[t]||0)+1;p.adaylar[t]=(p.adaylar[t]||0)+1;}
 flagged.push({...r,adayTurleri:tags});
}
fs.writeFileSync(output,JSON.stringify({aciklama:'Etiketler hata değil, anlam incelemesi adaylarıdır. Puan yalnız aday bulmak için kullanılır.',urunler:products,adayTurleri:types,yorumlar:flagged},null,2));
console.log(JSON.stringify({urunler:products,adayTurleri:types},null,2));

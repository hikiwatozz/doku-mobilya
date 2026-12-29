const fs = require('node:fs'), cp = require('node:child_process'), path = require('node:path');
const crypto = require('node:crypto');
const root = path.resolve(__dirname, '../..');
const [mode, outDir, php, ini] = process.argv.slice(2);
if (!['baseline','final'].includes(mode) || !outDir || !php) throw Error('Kullanım: node v12_olc.cjs baseline|final çıktı_dizini php [ini]');
const read = p => fs.readFileSync(path.join(root,p),'utf8');
const save = (name,data) => fs.writeFileSync(path.join(outDir,name),JSON.stringify(data,null,2)+'\n');
fs.mkdirSync(outDir,{recursive:true});
const setText=read('tests/analiz/v12_degerlendirme.txt');
const hash=crypto.createHash('sha256').update(setText.replace(/\r\n/g,'\n')).digest('hex');
const classes={O:'olumlu',N:'olumsuz',T:'notr',X:'karisik'};
const cats={K:'kalite',C:'konfor',G:'kargo',M:'montaj',F:'fiyat',H:'musteri_hizmetleri'};
const decode=s=>s==='-'?[]:s.split(',').map(k=>{if(!cats[k])throw Error('Kategori '+k);return cats[k]});
let product=0; const cases=[];
for(const line of setText.split(/\r?\n/)) {
  if(!line || line.startsWith('#'))continue;
  if(line.startsWith('@')){product=Number(line.slice(1));continue;}
  const [d,k,s,text]=line.split('|');
  if(!product||!classes[d]||!text)throw Error('Geçersiz satır '+line);
  const expected={duygu:classes[d],kategoriler:decode(k),sikayetler:decode(s)};
  if(expected.sikayetler.some(c=>!expected.kategoriler.includes(c)))throw Error('Şikâyet konu dışında '+line);
  cases.push({urun_id:product,metin:text,expected});
}
if(cases.length<200||new Set(cases.map(c=>c.urun_id)).size!==12||new Set(cases.map(c=>c.metin)).size!==cases.length)throw Error('Set doğrulanamadı');
function analyze(texts) {
  const args=[...(ini?['-c',ini]:[]),path.join(__dirname,'v12_toplu.php')];
  const r=cp.spawnSync(php,args,{input:JSON.stringify(texts),encoding:'utf8',maxBuffer:40e6,windowsHide:true});
  if(r.status!==0)throw Error(r.stderr||r.stdout||String(r.error));
  return JSON.parse(r.stdout);
}
const rows=JSON.parse(read('data/yorumlar.json'));
const result=analyze(rows.map(r=>r.yorum));
const full=rows.map((r,i)=>({id:r.id,urun_id:r.urun_id,metin:r.yorum,puan:r.puan,sonuc:result.sonuclar[i]}));
const distribution={duygu:{},kategori:{},sikayet:{}};
for(const c of Object.values(classes))distribution.duygu[c]=0;
for(const c of Object.values(cats))distribution.kategori[c]=distribution.sikayet[c]=0;
for(const r of full){distribution.duygu[r.sonuc.duygu]++;for(const k of r.sonuc.kategoriler)distribution.kategori[k]++;for(const k of r.sonuc.sikayetler)distribution.sikayet[k]++;}
const perf={sure:result.sure,tek_ortalama:result.tek_ortalama,bellek_tepe_bayt:result.bellek_tepe_bayt,php:result.php};
if(mode==='baseline'){save('baseline.json',{hash,distribution,perf,full});console.log(JSON.stringify({hash,distribution,perf,adet:full.length}));process.exit(0);}
const before=JSON.parse(fs.readFileSync(path.join(outDir,'baseline.json'),'utf8'));
if(before.hash!==hash)throw Error('Sabit değerlendirme seti değişti.');
const equal=(a,b)=>JSON.stringify([...a].sort())===JSON.stringify([...b].sort());
const evaluation=analyze(cases.map(c=>c.metin)).sonuclar;
const labels=Object.values(classes), matrix=Object.fromEntries(labels.map(a=>[a,Object.fromEntries(labels.map(b=>[b,0]))]));
let d=0,k=0,s=0,all=0;const errors=[];
const details=cases.map((c,i)=>{
  const actual=evaluation[i], a=c.expected, md=a.duygu===actual.duygu,mk=equal(a.kategoriler,actual.kategoriler),ms=equal(a.sikayetler,actual.sikayetler);
  matrix[a.duygu][actual.duygu]++;d+=md;k+=mk;s+=ms;all+=md&&mk&&ms;
  const row={...c,actual,eslesme:{duygu:md,kategori:mk,sikayet:ms}};
  if(!md||!mk||!ms)errors.push(row);return row;
});
const n=cases.length, metrics={adet:n,duygu:d/n,kategori:k/n,sikayet:s/n,birlikte:all/n};
const perClass={};
for(const l of labels){
 const tp=matrix[l][l], actual=labels.reduce((v,c)=>v+matrix[l][c],0),pred=labels.reduce((v,c)=>v+matrix[c][l],0);
 const precision=pred?tp/pred:0,recall=actual?tp/actual:0;
 perClass[l]={precision,recall,f1:precision+recall?2*precision*recall/(precision+recall):0,actual,pred};
}
metrics.macroF1=labels.reduce((v,c)=>v+perClass[c].f1,0)/labels.length;
const predictedNeutral=labels.reduce((v,c)=>v+matrix[c].notr,0), actualNeutral=labels.reduce((v,c)=>v+matrix.notr[c],0);
metrics.yanlisNotrOrani=predictedNeutral?(predictedNeutral-matrix.notr.notr)/predictedNeutral:0;
metrics.gercekNotrKorunma=actualNeutral?matrix.notr.notr/actualNeutral:0;
const sameResult=(a,b)=>a.duygu===b.duygu&&equal(a.kategoriler,b.kategoriler)&&equal(a.sikayetler,b.sikayetler);
const changes=full.flatMap((r,i)=>sameResult(r.sonuc,before.full[i].sonuc)?[]:[{id:r.id,urun_id:r.urun_id,metin:r.metin,once:before.full[i].sonuc,sonra:r.sonuc}]);
const transitions={};for(const r of changes)if(r.once.duygu==='notr')transitions[r.sonra.duygu]=(transitions[r.sonra.duygu]||0)+1;
const uncertain=full.filter(r=>r.sonuc.duygu==='notr').map(r=>({...r,
  inceleme:/işe|işimi|sığ|sıkış|zorlan|gevşe|sürt|çök|tutmu|sallan|ağrı|keşke|pişman|kaçtı|dar geldi|her sabah|bir daha/iu.test(r.metin)
    ?'Örtük değerlendirme adayı, elle inceleyin.':'Nötr çıktı, gerçek tarafsızlık ayrıca doğrulanmalıdır.'}));
const perProduct={};
for(const [i,r] of full.entries()){
 const p=perProduct[r.urun_id]??={adet:0,once:{duygu:{},kategori:{},sikayet:{}},sonra:{duygu:{},kategori:{},sikayet:{}}};
 p.adet++;
 for(const [side,res] of [['once',before.full[i].sonuc],['sonra',r.sonuc]]){
  const d=p[side];d.duygu[res.duygu]=(d.duygu[res.duygu]||0)+1;
  for(const [field,list] of [['kategori',res.kategoriler],['sikayet',res.sikayetler]])
   for(const k of list)d[field][k]=(d[field][k]||0)+1;
 }
}
save('once-sonra.json',{once:before.distribution,sonra:distribution,urunler:perProduct,performans:{once:before.perf,sonra:perf},yorumlar:full.map((r,i)=>({id:r.id,urun_id:r.urun_id,metin:r.metin,once:before.full[i].sonuc,sonra:r.sonuc}))});
save('degisen-yorumlar.json',{adet:changes.length,onceNotrGecisleri:transitions,yorumlar:changes});
save('belirsiz-yorumlar.json',{aciklama:'Motorun nötr çıktıları. İnsan doğrulaması yapılmadı.',adet:uncertain.length,yorumlar:uncertain});
save('bagimsiz-test-sonuclari.json',{setSha256:hash,olcum:metrics,siniflar:perClass,karisiklikMatrisi:matrix,vakalar:details});
save('hatali-siniflandirmalar.json',{aciklama:'Sabit değerlendirme setinde herhangi bir alanı eşleşmeyen vakalar.',adet:errors.length,vakalar:errors});
console.log(JSON.stringify({hash,metrics,perClass,matrix,distribution,perf,changes:changes.length,transitions,errors:errors.length},null,2));

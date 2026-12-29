const fs=require('node:fs'),path=require('node:path'),cp=require('node:child_process'),crypto=require('node:crypto');
const root=path.resolve(__dirname,'../..');
const [mode,work,php,ini]=process.argv.slice(2);
if(!['baseline','dev','final'].includes(mode)||!work||!php||!ini)throw Error('Kullanım: baseline|dev|final çalışma_dizini php ini');
const read=p=>fs.readFileSync(p,'utf8');
const json=p=>JSON.parse(read(p));
const save=(p,o)=>fs.writeFileSync(path.join(work,p),JSON.stringify(o,null,2)+'\n');
const hash=s=>crypto.createHash('sha256').update(s.replace(/\r\n/g,'\n')).digest('hex');
const testFile=path.join(root,'tests/analiz/v12b_son_set.txt');
const testText=read(testFile);
if(hash(testText)!=='9b29c2fac6dc2c64075637f41f946e12715fd9227dff4648c1f547d5bdea5d56')throw Error('Sabit son set değişti.');
const cls={O:'olumlu',N:'olumsuz',T:'notr',X:'karisik'};
const cat={K:'kalite',C:'konfor',G:'kargo',M:'montaj',F:'fiyat',H:'musteri_hizmetleri'};
function parse(s){
 let id=0;const out=[];
 const cats=x=>x==='-'?[]:x.split(',').map(k=>{if(!cat[k])throw Error(k);return cat[k]});
 for(const line of s.split(/\r?\n/)){
  if(!line||line.startsWith('#'))continue;
  if(line.startsWith('@')){id=Number(line.slice(1));continue;}
  const [d,k,sik,metin]=line.split('|');
  if(!id||!cls[d]||!metin)throw Error(line);
  const expected={duygu:cls[d],kategoriler:cats(k),sikayetler:cats(sik)};
  if(expected.sikayetler.some(c=>!expected.kategoriler.includes(c)))throw Error('Şikâyet konu dışında');
  out.push({urun_id:id,metin,expected});
 }
 return out;
}
const versions={v11:path.join(work,'snapshots/v11/motor'),v6a:path.join(work,'snapshots/v6a/motor'),v6b:path.join(root,'motor')};
function run(v,texts){
 const r=cp.spawnSync(php,['-c',ini,path.join(__dirname,'v12b_toplu.php'),versions[v]],
   {input:JSON.stringify(texts),encoding:'utf8',maxBuffer:60e6,windowsHide:true});
 if(r.status!==0)throw Error(r.stderr||r.stdout||String(r.error));
 const o=JSON.parse(r.stdout);
 if(o.sonuclar.length!==texts.length)throw Error('Sonuç sayısı');
 for(const a of o.sonuclar)if(Object.keys(a).sort().join(',')!=='duygu,kategoriler,sikayetler')throw Error('API sözleşmesi');
 return o;
}
const equal=(a,b)=>JSON.stringify([...a].sort())===JSON.stringify([...b].sort());
function measure(cases,actual){
 const labels=Object.values(cls), matrix=Object.fromEntries(labels.map(a=>[a,Object.fromEntries(labels.map(b=>[b,0]))]));
 let d=0,k=0,s=0,all=0,pres=0,tp=0,fp=0,fn=0,tn=0,trueComplaintExact=0;
 const details=cases.map((c,i)=>{
  const a=actual[i],e=c.expected, ok={duygu:e.duygu===a.duygu,kategori:equal(e.kategoriler,a.kategoriler),sikayet:equal(e.sikayetler,a.sikayetler)};
  matrix[e.duygu][a.duygu]++;d+=ok.duygu;k+=ok.kategori;s+=ok.sikayet;all+=Object.values(ok).every(Boolean);
  const ep=e.sikayetler.length>0,ap=a.sikayetler.length>0;
  pres+=ep;tp+=ep&&ap;fp+=!ep&&ap;fn+=ep&&!ap;tn+=!ep&&!ap;trueComplaintExact+=ep&&ok.sikayet;
  return {...c,actual:a,ok};
 });
 const siniflar={};for(const l of labels){
  const t=matrix[l][l],n=labels.reduce((a,k)=>a+matrix[k][l],0),m=labels.reduce((a,k)=>a+matrix[l][k],0);
  const precision=n?t/n:0,recall=m?t/m:0;
  siniflar[l]={precision,recall,f1:precision+recall?2*precision*recall/(precision+recall):0,expected:m,predicted:n};
 }
 const n=cases.length,precision=tp+fp?tp/(tp+fp):0,recall=tp+fn?tp/(tp+fn):0;
 return {n,duygu:d/n,kategori:k/n,sikayet:s/n,birlikte:all/n,
  macroF1:labels.reduce((a,k)=>a+siniflar[k].f1,0)/labels.length,
  sikayetVarligi:{dogruluk:(tp+tn)/n,precision,recall,f1:precision+recall?2*precision*recall/(precision+recall):0,
    gercekSikayetli:pres,gercekSikayetlilerdeTamEslesme:pres?trueComplaintExact/pres:null,tp,fp,fn,tn},
  siniflar,karisiklikMatrisi:matrix,vakalar:details};
}
function distribution(results){
 const d={duygu:{olumlu:0,olumsuz:0,notr:0,karisik:0},kategori:{},sikayet:{}};
 for(const k of Object.values(cat))d.kategori[k]=d.sikayet[k]=0;
 for(const r of results){d.duygu[r.duygu]++;for(const k of r.kategoriler)d.kategori[k]++;for(const k of r.sikayetler)d.sikayet[k]++;}
 return d;
}
const devText=read(path.join(root,'tests/analiz/v12_degerlendirme.txt')),dev=parse(devText);
const rows=json(path.join(root,'data/yorumlar.json'));
const perf=o=>({sure:o.sure,tek_ortalama:o.tek_ortalama,bellek_tepe_bayt:o.bellek_tepe_bayt,php:o.php});
if(mode==='baseline'){
 const measurements={hash:hash(devText),versions:{}};
 for(const v of ['v11','v6a']){
  const a=run(v,dev.map(r=>r.metin)),b=run(v,rows.map(r=>r.yorum));
  measurements.versions[v]={dev:measure(dev,a.sonuclar),toplu:b.sonuclar,performans:perf(b),dagilim:distribution(b.sonuclar)};
 }
 save('baseline.json',measurements);
 console.log(JSON.stringify(Object.fromEntries(Object.entries(measurements.versions).map(([v,o])=>[v,
  {duygu:o.dev.duygu,kategori:o.dev.kategori,sikayet:o.dev.sikayet,macroF1:o.dev.macroF1,performans:o.performans}]))));
 process.exit(0);
}
const before=json(path.join(work,'baseline.json'));
if(before.hash!==hash(devText))throw Error('217 etiketleri değişti.');
if(mode==='dev'){
 const b=run('v6b',dev.map(r=>r.metin)), m=measure(dev,b.sonuclar);
 save('dev-latest.json',m);
 console.log(JSON.stringify({duygu:m.duygu,kategori:m.kategori,sikayet:m.sikayet,birlikte:m.birlikte,
   macroF1:m.macroF1,sikayetVarligi:m.sikayetVarligi,performans:perf(b)}));
 process.exit(0);
}
const finalSet=parse(testText);
if(finalSet.length!==168||new Set(finalSet.map(r=>r.urun_id)).size!==12)throw Error('Set yapısı');
const final={},devResults={},bulk={};
for(const v of ['v11','v6a','v6b']){
 const a=run(v,finalSet.map(r=>r.metin));final[v]=measure(finalSet,a.sonuclar);
 if(v==='v6b'){
  devResults[v]=measure(dev,run(v,dev.map(r=>r.metin)).sonuclar);
  const b=run(v,rows.map(r=>r.yorum));bulk[v]={sonuclar:b.sonuclar,performans:perf(b),dagilim:distribution(b.sonuclar)};
 }else{devResults[v]=before.versions[v].dev;bulk[v]={sonuclar:before.versions[v].toplu,
  performans:before.versions[v].performans,dagilim:before.versions[v].dagilim};}
}
function regressions(measures){
 const result={};
 for(const prev of ['v11','v6a']){
  result[prev]=measures.v6b.vakalar.flatMap((r,i)=>{
   const p=measures[prev].vakalar[i],lost=Object.keys(r.ok).filter(k=>p.ok[k]&&!r.ok[k]);
   return lost.length?[{...r,once:p.actual,kaybedilenAlanlar:lost}]:[];
  });
 }
 return result;
}
const same=(a,b)=>a.duygu===b.duygu&&equal(a.kategoriler,b.kategoriler)&&equal(a.sikayetler,b.sikayetler);
const transitions={};
const full=rows.map((r,i)=>({id:r.id,urun_id:r.urun_id,metin:r.yorum,
  v11:bulk.v11.sonuclar[i],v6a:bulk.v6a.sonuclar[i],v6b:bulk.v6b.sonuclar[i]}));
for(const r of full)if(r.v6a.duygu!==r.v6b.duygu){const k=r.v6a.duygu+'->'+r.v6b.duygu;transitions[k]=(transitions[k]||0)+1;}
const changes=full.filter(r=>!same(r.v6a,r.v6b));
const uncertain=full.filter(r=>r.v6b.duygu==='notr').map(r=>({...r,
 aday:/işe|işimi|sığ|sıkış|zorlan|gevşe|sürt|çök|tutmu|sallan|ağrı|keşke|pişman|kaçtı|dar geldi|her sabah|bir daha/iu.test(r.metin)}));
const devReg=regressions(devResults),finalReg=regressions(final);
const err=final.v6b.vakalar.filter(r=>!Object.values(r.ok).every(Boolean));
save('surum-karsilastirma.json',{aciklama:'217 geliştirme seti ve 168 sabit son set ayrı ölçüldü.',
  dev:devResults,son:final,yeniHatalar:{dev:devReg,son:finalReg},performans:Object.fromEntries(Object.entries(bulk).map(([v,b])=>[v,b.performans]))});
save('once-sonra.json',{dagilim:Object.fromEntries(Object.entries(bulk).map(([v,b])=>[v,b.dagilim])),gecisler:transitions,yorumlar:full});
save('degisen-yorumlar.json',{adet:changes.length,gecisler:transitions,yorumlar:changes});
save('belirsiz-yorumlar.json',{aciklama:'Nötr tahminler belirsizlik adayıdır, gerçek nötrlük kanıtı değildir.',adet:uncertain.length,yorumlar:uncertain});
save('bagimsiz-test-sonuclari.json',{sha256:hash(testText),etiketleme:'Asistan tarafından yazıldı ve etiketlendi. İnsan doğrulaması yok.',surumler:final});
save('hatali-siniflandirmalar.json',{aciklama:'Son sette 6B alan uyuşmazlıkları ve önceki sürümlere göre yeni hatalar.',
  hatalar:err,yeniHatalar:finalReg,gelistirmeYeniHatalar:devReg});
const compact=m=>Object.fromEntries(Object.entries(m).filter(([k])=>!['vakalar','karisiklikMatrisi','siniflar'].includes(k)));
console.log(JSON.stringify({son:Object.fromEntries(Object.entries(final).map(([v,m])=>[v,compact(m)])),
 dev:Object.fromEntries(Object.entries(devResults).map(([v,m])=>[v,compact(m)])),
 yeniHata:Object.fromEntries(Object.entries(finalReg).map(([v,a])=>[v,a.length])),
 dagilim:Object.fromEntries(Object.entries(bulk).map(([v,b])=>[v,b.dagilim])),
 performans:Object.fromEntries(Object.entries(bulk).map(([v,b])=>[v,b.performans])),degisen:changes.length,transitions},null,2));

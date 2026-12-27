// İçerik denetimi. Motor ve sözlükleri kullanılmaz.
// Kullanım: node tests/icerik/kalite.cjs [yorumlar.json] [çıktı.json]
const fs = require('node:fs');
const path = require('node:path');
const input = process.argv[2] || path.resolve(__dirname, '../../data/yorumlar.json');
const output = process.argv[3];
const rows = JSON.parse(fs.readFileSync(input, 'utf8'));
const norm = s => s.toLocaleLowerCase('tr-TR').normalize('NFC')
  .replace(/[^\p{L}\p{N}\s]/gu, ' ').replace(/\s+/gu, ' ').trim();
const add = (m,k,v) => { if (!m.has(k)) m.set(k,[]); m.get(k).push(v); };
const freq = (m,n=25) => [...m].sort((a,b)=>b[1].length-a[1].length || a[0].localeCompare(b[0],'tr'))
  .slice(0,n).map(([s,a])=>[s,a.length]);
const dup = m => [...m].filter(([,a])=>a.length>1).map(([s,ids])=>({s,ids}));
const exact=new Map(), normal=new Map(), starts=new Map(), ends=new Map(), grams=new Map(), sentences=new Map();
const lengths=[0,0,0,0], stars=[0,0,0,0,0], productCounts={};
const docs=[];
for (const r of rows) {
  add(exact,r.yorum,r.id); add(normal,norm(r.yorum),r.id);
  const w=norm(r.yorum).split(' ');
  lengths[w.length<=4?0:w.length<=12?1:w.length<=30?2:3]++;
  stars[r.puan-1]++; productCounts[r.urun_id]=(productCounts[r.urun_id]||0)+1;
  for (const n of [2,3,4]) if(w.length>=n) {
    add(starts,w.slice(0,n).join(' '),r.id); add(ends,w.slice(-n).join(' '),r.id);
  }
  for (let i=0;i<w.length-2;i++) add(grams,w.slice(i,i+3).join(' '),r.id);
  for (const s of r.yorum.split(/[.!?]+/u).map(norm).filter(Boolean)) add(sentences,s,r.id);
  const terms=new Set(w.filter(t=>t.length>2));
  for (let i=0;i<w.length-1;i++) terms.add(w.slice(i,i+2).join(' '));
  docs.push([...terms]);
}
const df=new Map();
for(const d of docs) for(const t of d) df.set(t,(df.get(t)||0)+1);
const inv=new Map(), weights=new Map(), magnitudes=[];
for (const [t,n] of df) weights.set(t,Math.log((rows.length+1)/(n+1))+1);
for (let i=0;i<docs.length;i++) {
  let sum=0;
  for(const t of docs[i]) {const w=weights.get(t);sum+=w*w;add(inv,t,[i,w]);}
  magnitudes.push(Math.sqrt(sum));
}
let pairs72=0,pairs85=0;const top=[];
for(let i=0;i<docs.length;i++) {
  const dot=new Map();
  for(const t of docs[i]) for(const [j,w] of inv.get(t)) if(j>i) dot.set(j,(dot.get(j)||0)+weights.get(t)*w);
  for(const [j,d] of dot) {
    const score=d/(magnitudes[i]*magnitudes[j]);
    if(score>=.72){pairs72++;if(score>=.85)pairs85++;
      top.push({a:rows[i].id,b:rows[j].id,score:+score.toFixed(3),sameProduct:rows[i].urun_id===rows[j].urun_id});}
  }
}
top.sort((a,b)=>b.score-a.score);
let seed=0x51A7BEEF;
function random(){seed=(Math.imul(seed,1664525)+1013904223)>>>0;return seed/4294967296;}
function shuffle(a){a=[...a];for(let i=a.length-1;i>0;i--){const j=Math.floor(random()*(i+1));[a[i],a[j]]=[a[j],a[i]];}return a;}
const sample=[];
for(let p=1;p<=12;p++) sample.push(...shuffle(rows.filter(r=>r.urun_id===p)).slice(0,15));
const contrast=rows.filter(r=>/(?:^|[^\p{L}])(ama|fakat|yalnız|yine de|lakin)(?=$|[^\p{L}])/iu.test(r.yorum));
const awkward=rows.filter(r=>/dün kurulunca|benim gördüğüm kadarıyla|bana kalırsa|daha dün baktım|ilk bakışta|yakından gördüm|bizim evde|benim aldığım modelde/iu.test(r.yorum));
const report={n:rows.length,productCounts,lengths,stars,exactDuplicates:dup(exact),normalizedDuplicates:dup(normal),
  pairs72,pairs85,topPairs:top.slice(0,100),starts:freq(starts),ends:freq(ends),trigrams:freq(grams),
  repeatedSentences:freq(sentences,50),contrastCount:contrast.length,awkwardCount:awkward.length,sample};
const json=JSON.stringify(report,null,2);
if(output) fs.writeFileSync(output,json+'\n'); else console.log(json);

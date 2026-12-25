// Kullanım: node tests/tasarim/tarayici.mjs <php.exe> <chrome.exe>
import { spawn } from 'node:child_process';
import { mkdtemp, readFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createServer } from 'node:net';
import assert from 'node:assert/strict';

const [php, chrome] = process.argv.slice(2);
if (!php || !chrome) throw new Error('PHP ve Chrome çalıştırılabilir dosya yollarını verin.');
const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const profile = await mkdtemp(join(tmpdir(), 'doku-tasarim-'));
const delay = ms => new Promise(done => setTimeout(done, ms));
const listen = createServer();
await new Promise(done => listen.listen(0, '127.0.0.1', done));
const port = listen.address().port;
await new Promise(done => listen.close(done));
const base = `http://127.0.0.1:${port}`;
let server, browser, socket;
let browserLog = '';
async function waitFor(fn) {
  for (let i = 0; i < 100; i++) {
    try { const value = await fn(); if (value) return value; } catch {}
    await delay(100);
  }
  throw new Error('Yerel servis zaman aşımına uğradı.');
}
try {
  server = spawn(php, ['-S', `127.0.0.1:${port}`, '-t', '.', 'tests/tasarim/sunucu.php'], { cwd: root, windowsHide: true, stdio: 'ignore' });
  await waitFor(async () => (await fetch(base)).ok);
  const formResponse = await fetch(`${base}/yorum_ekle.php`, { method: 'POST', body: new URLSearchParams({ urun_id: '1', isim: 'Örnek', yorum: 'Örnek yorum', puan: '5', csrf: 'yalniz-onizleme' }), redirect: 'manual' });
  assert.equal(formResponse.status, 303, 'Önizleme formu yönlendirmesi eksik');
  assert.ok(formResponse.headers.get('location')?.startsWith('index.php?'), 'Form dönüş adresi hatalı');
  assert.equal((await fetch(`${base}/tests/tasarim/ornek.php`)).status, 404, 'Test dosyası yönlendiriciden açılmamalı');
  browser = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], { windowsHide: true, stdio: ['ignore', 'ignore', 'pipe'] });
  browser.stderr.on('data', data => { browserLog = (browserLog + data).slice(-4000); });
  const active = await waitFor(async () => (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]).catch(error => { throw new Error(`${error.message} ${browserLog}`); });
  const target = await waitFor(async () => (await (await fetch(`http://127.0.0.1:${active}/json/list`)).json()).find(t => t.type === 'page'));
  socket = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((done, fail) => { socket.onopen = done; socket.onerror = fail; });
  let id = 0;
  const pending = new Map();
  socket.onmessage = event => {
    const message = JSON.parse(event.data);
    if (message.id && pending.has(message.id)) {
      const { done, fail } = pending.get(message.id); pending.delete(message.id);
      if (message.error) fail(new Error(message.error.message)); else done(message.result);
    }
  };
  const call = (method, params = {}) => new Promise((done, fail) => {
    const key = ++id; pending.set(key, { done, fail }); socket.send(JSON.stringify({ id: key, method, params }));
  });
  const evaluate = async expression => {
    const result = await call('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (result.exceptionDetails) throw new Error(result.exceptionDetails.text);
    return result.result.value;
  };
  await call('Page.enable');
  for (const width of [360, 1366]) {
    await call('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: false });
    for (const path of ['/index.php', '/yorumlar.php?duygu=karisik&konu=kargo', '/yorumlar.php?q=&duygu=&konu=&sayfa=2', '/analiz.php', '/yorumlar.php?ornek=bos', '/analiz.php?ornek=bos', '/yorumlar.php?ornek=uc']) {
      await call('Page.navigate', { url: base + path });
      await waitFor(() => evaluate(`location.href === ${JSON.stringify(base + path)} && document.readyState === 'complete' && !!document.querySelector('main')`));
      const state = await evaluate(`({ width: document.documentElement.clientWidth, scroll: document.documentElement.scrollWidth, title: document.title, cards: document.querySelectorAll('.product-card').length, reviews: document.querySelectorAll('.review-card').length, text: document.querySelector('main').innerText, injected: document.querySelectorAll('.review-text b').length, css: getComputedStyle(document.body).lineHeight })`);
      assert.ok(state.width <= width && state.width >= width - 20, path);
      assert.ok(state.scroll <= state.width, `${width}px ${path}: yatay taşma ${state.scroll}`);
      assert.notEqual(state.css, 'normal', 'CSS yüklenmedi');
      const expectedTitle = path.startsWith('/yorumlar.php') ? 'Yorumlar | İnegöl Mobilya'
        : path.startsWith('/analiz.php') ? 'Analiz | İnegöl Mobilya' : 'İnegöl Mobilya';
      assert.equal(state.title, expectedTitle, path);
      assert.ok(await evaluate(`document.querySelector('.site-header .brand span:last-child').textContent.trim() === 'İnegöl Mobilya'`), 'Üst menü marka adı uyuşmuyor');
      if (path === '/index.php') {
        assert.equal(state.cards, 12);
        assert.equal(state.reviews, 5);
        assert.ok(await evaluate(`document.querySelectorAll('.review-rating .rating-star[aria-hidden="true"]').length === 5 && [...document.querySelectorAll('.review-rating .sr-only')].every(s => s.textContent.includes('yıldız'))`), 'Yıldız puanı eksik');
        assert.ok(await evaluate(`document.querySelectorAll('.badge-topic').length > 0 && [...document.querySelectorAll('.badge-topic')].every(b => getComputedStyle(b).backgroundColor === 'rgb(216, 235, 250)')`), 'Konu etiketleri açık mavi değil');
        assert.ok(await evaluate(`['olumlu','olumsuz','notr','karisik'].every(d => { const card = document.querySelector('.review-card-' + d); return card && getComputedStyle(card).borderLeftColor === ({olumlu:'rgb(46, 170, 96)',olumsuz:'rgb(165, 29, 66)',notr:'rgb(133, 139, 145)',karisik:'rgb(228, 119, 22)'})[d]; })`), 'Duygu kenar renkleri uyuşmuyor');
        assert.ok(await evaluate(`!!document.querySelector('form[method="post"] input[name="csrf"][type="hidden"]') && document.querySelectorAll('form[method="post"] select[name="urun_id"] option').length === 13 && document.querySelector('textarea[name="yorum"]').maxLength === 500`));
        const images = await evaluate(`Promise.all([...document.images].map(i => fetch(i.src).then(r => r.ok)))`);
        assert.ok(images.every(Boolean), 'Görsel yolu eksik');
        assert.ok(await evaluate(`[...document.querySelectorAll('.product-image')].every(i => { const r = i.getBoundingClientRect(); return r.height > 0 && Math.abs(r.width / r.height - 1.65) < 0.03; })`), 'Ürün görseli oranı bozuk');
      }
      if (path.includes('duygu=karisik')) {
        assert.ok(state.reviews > 0);
        assert.ok(await evaluate(`[...document.querySelectorAll('.review-card')].every(c => c.textContent.includes('Karışık') && c.textContent.includes('Kargo')) && document.querySelector('#duygu').value === 'karisik' && document.querySelector('#konu').value === 'kargo'`));
      }
      if (path.includes('sayfa=2')) {
        assert.equal(state.reviews, 5);
        assert.ok(await evaluate(`new URL(document.querySelector('a[rel="prev"]').href).searchParams.get('sayfa') === '1'`));
      }
      if (path === '/analiz.php') {
        assert.ok(await evaluate(`document.querySelectorAll('.chart-panel').length === 2 && document.querySelectorAll('.chart-row').length === 10`));
        assert.ok(await evaluate(`[...document.querySelectorAll('.chart-panel:last-child .chart-label')].filter(e => e.textContent.includes('En yüksek')).length === 2`), 'Eşit şikâyet sayıları işaretlenmedi');
        assert.ok(await evaluate(`Object.entries({'.mood-olumlu':'rgb(46, 170, 96)', '.mood-olumsuz':'rgb(165, 29, 66)', '.mood-notr':'rgb(133, 139, 145)', '.mood-karisik':'rgb(228, 119, 22)', '.complaint-fill':'rgb(57, 136, 196)'}).every(([selector, color]) => { const bars = [...document.querySelectorAll(selector)]; return bars.length > 0 && bars.every(bar => getComputedStyle(bar).backgroundColor === color); })`), 'Analiz çubuğu renkleri uyuşmuyor');
      }
      if (path.includes('ornek=bos') && path.includes('yorumlar')) assert.ok(state.text.includes('yorum bulunamadı'));
      if (path.includes('ornek=bos') && path.includes('analiz')) assert.ok(state.text.includes('Henüz şikâyet yok'));
      if (path.includes('ornek=uc')) { assert.ok(state.text.includes('<b> &')); assert.equal(state.injected, 0); }
      console.log(`GEÇTİ ${width}px ${path}`);
    }
  }
} finally {
  if (socket?.readyState === WebSocket.OPEN) {
    socket.send(JSON.stringify({ id: 999999, method: 'Browser.close' }));
    await delay(500);
  }
  socket?.close(); browser?.stderr?.destroy(); browser?.kill(); server?.kill();
  await delay(800);
  const safeProfile = resolve(profile);
  assert.equal(dirname(safeProfile), resolve(tmpdir()));
  assert.ok(safeProfile.startsWith(join(resolve(tmpdir()), 'doku-tasarim-')));
  await rm(safeProfile, { recursive: true, force: true, maxRetries: 8, retryDelay: 250 });
}
process.exit(0);

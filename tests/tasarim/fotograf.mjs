// Kullanım: node tests/tasarim/fotograf.mjs <php.exe> <chrome.exe> <repo-dışı-çıktı-dizini>
import { spawn } from 'node:child_process';
import { mkdtemp, mkdir, readFile, writeFile, rm } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import { join, resolve, dirname } from 'node:path';
import { fileURLToPath } from 'node:url';
import { createServer } from 'node:net';
import assert from 'node:assert/strict';

const [php, chrome, output] = process.argv.slice(2);
if (!php || !chrome || !output) throw Error('PHP, Chrome ve repo dışı çıktı dizini gerekli.');
const root = resolve(dirname(fileURLToPath(import.meta.url)), '../..');
const out = resolve(output);
if (out === root || out.startsWith(root + '\\') || out.startsWith(root + '/')) throw Error('Çıktı repo dışında olmalı.');
await mkdir(out, { recursive: true });
const profile = await mkdtemp(join(tmpdir(), 'doku-fotograf-'));
const delay = ms => new Promise(r => setTimeout(r, ms));
async function waitFor(fn) {
  for (let i = 0; i < 150; i++) {
    try { const result = await fn(); if (result) return result; } catch {}
    await delay(100);
  }
  throw Error('Yerel test zaman aşımına uğradı.');
}
const portServer = createServer();
await new Promise(r => portServer.listen(0, '127.0.0.1', r));
const port = portServer.address().port;
await new Promise(r => portServer.close(r));
const base = 'http://127.0.0.1:' + port + '/projeler/inegol-mobilya/';
let server, browser, socket;
const results = [], errors = [];
try {
  server = spawn(php, ['-S', '127.0.0.1:' + port, '-t', '.', 'tests/tasarim/fotograf_sunucu.php'],
    { cwd: root, windowsHide: true, stdio: 'ignore' });
  await waitFor(async () => (await fetch(base + 'index.php')).ok);
  browser = spawn(chrome, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check',
    '--disable-background-networking', '--disable-extensions', '--remote-debugging-port=0',
    '--user-data-dir=' + profile, 'about:blank'], { windowsHide: true, stdio: 'ignore' });
  const active = await waitFor(async () => (await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]);
  const target = await waitFor(async () => (await (await fetch('http://127.0.0.1:' + active + '/json/list')).json()).find(t => t.type === 'page'));
  socket = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((r, reject) => { socket.onopen = r; socket.onerror = reject; });
  let id = 0;
  const pending = new Map();
  socket.onmessage = e => {
    const m = JSON.parse(e.data);
    if (m.id && pending.has(m.id)) {
      const { r, reject } = pending.get(m.id); pending.delete(m.id);
      if (m.error) reject(Error(m.error.message)); else r(m.result);
    } else if (m.method === 'Runtime.exceptionThrown') errors.push(m.params.exceptionDetails.text);
    else if (m.method === 'Log.entryAdded' && m.params.entry.level === 'error') errors.push({text:m.params.entry.text,url:m.params.entry.url});
  };
  const call = (method, params = {}) => new Promise((r, reject) => {
    const key = ++id; pending.set(key, { r, reject });
    socket.send(JSON.stringify({ id: key, method, params }));
  });
  const evaluate = async expression => {
    const res = await call('Runtime.evaluate', { expression, returnByValue: true, awaitPromise: true });
    if (res.exceptionDetails) throw Error(res.exceptionDetails.text);
    return res.result.value;
  };
  const navigate = async path => {
    const url = base + path;
    await call('Page.navigate', { url });
    await waitFor(() => evaluate('location.href === ' + JSON.stringify(url) + " && document.readyState === 'complete' && !!document.querySelector('main')"));
    await evaluate('document.fonts.ready.then(() => true)');
  };
  const imageCheck = () => evaluate("(async () => { const imgs = [...document.images]; for (const i of imgs) i.loading = 'eager'; await Promise.all(imgs.map(i => i.decode())); return imgs.every(i => i.naturalWidth > 0 && i.naturalHeight > 0); })()");
  const noOverflow = () => evaluate('document.documentElement.scrollWidth <= document.documentElement.clientWidth');
  const screenshot = async (name, full = false) => {
    let params = { format: 'png', captureBeyondViewport: full };
    if (full) {
      const m = await call('Page.getLayoutMetrics');
      params.clip = { x: 0, y: 0, width: m.cssContentSize.width, height: m.cssContentSize.height, scale: 1 };
    }
    const s = await call('Page.captureScreenshot', params);
    await writeFile(join(out, name + '.png'), Buffer.from(s.data, 'base64'));
  };
  await call('Page.enable'); await call('Runtime.enable'); await call('Log.enable');
  for (const width of [360, 390, 768, 1366, 1920]) {
    await call('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: false });
    await call('Emulation.setTouchEmulationEnabled', { enabled: width <= 768 });
    await navigate('index.php');
    assert.ok(await imageCheck(), 'Kart görseli yüklenmedi');
    assert.ok(await noOverflow(), 'Ana sayfa yatay taşması');
    const cards = await evaluate("[...document.querySelectorAll('.product-card')].map(a => ({href: a.getAttribute('href'), src: a.querySelector('img').getAttribute('src'), ratio: a.querySelector('img').getBoundingClientRect().width / a.querySelector('img').getBoundingClientRect().height, fit: getComputedStyle(a.querySelector('img')).objectFit}))");
    assert.equal(cards.length, 12);
    cards.forEach((c, i) => {
      assert.equal(c.href, 'urun.php?id=' + (i + 1));
      const product = i + 1;
      const expected = 'assets/images/urunler/' + product + '-card.webp';
      assert.equal(c.src, expected);
      assert.ok(Math.abs(c.ratio - 4/3) < .02 && c.fit === ([2,9].includes(product) ? 'cover' : 'contain'));
    });
    if (width === 1366) await screenshot('ana-sayfa', true);
    for (let product = 1; product <= 12; product++) {
      await navigate('urun.php?id=' + product);
      assert.ok(await imageCheck(), 'Detay görseli yüklenmedi');
      assert.ok(await noOverflow(), 'Detay yatay taşması');
      assert.equal(await evaluate("document.querySelector('#photo-trigger img').getAttribute('src')"),
        'assets/images/urunler/' + product + '.webp');
      if (width === 1366 && product === 1) await screenshot('urun-detay');
      await evaluate("document.querySelector('#photo-trigger').scrollIntoView({block:'center'}); true");
      const scroll = await evaluate('scrollY');
      if (width === 360 && product === 1) {
        const point = await evaluate("(() => { const r = document.querySelector('#photo-trigger').getBoundingClientRect(); return {x:r.x+r.width/2,y:r.y+r.height/2}; })()");
        await call('Input.dispatchTouchEvent', { type: 'touchStart', touchPoints: [point] });
        await call('Input.dispatchTouchEvent', { type: 'touchEnd', touchPoints: [] });
        await waitFor(() => evaluate("document.querySelector('#photo-dialog').open"));
      } else if (width === 1366 && product === 1) {
        await evaluate("document.querySelector('#photo-trigger').focus({preventScroll:true}); true");
        await call('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13, text: '\r' });
        await call('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Enter', code: 'Enter', windowsVirtualKeyCode: 13 });
        await waitFor(() => evaluate("document.querySelector('#photo-dialog').open"));
      } else await evaluate("document.querySelector('#photo-trigger').click(); true");
      assert.ok(await evaluate("document.querySelector('#photo-dialog').open && document.activeElement.classList.contains('photo-close')"));
      assert.ok(await evaluate("(() => { const r = document.querySelector('.photo-view img').getBoundingClientRect(); return r.top >= 0 && r.left >= 0 && r.bottom <= innerHeight + 1 && r.right <= innerWidth + 1; })()"), 'Büyütülen fotoğraf ekran dışına taşıyor');
      if (width === 1366 && product === 1) { await delay(220); await screenshot('lightbox'); }
      if (product === 1) {
        await call('Input.dispatchKeyEvent', { type: 'keyDown', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
        await call('Input.dispatchKeyEvent', { type: 'keyUp', key: 'Escape', code: 'Escape', windowsVirtualKeyCode: 27 });
      } else if (product === 2) {
        await call('Input.dispatchMouseEvent', { type: 'mousePressed', x: 3, y: 3, button: 'left', clickCount: 1 });
        await call('Input.dispatchMouseEvent', { type: 'mouseReleased', x: 3, y: 3, button: 'left', clickCount: 1 });
      } else await evaluate("document.querySelector('.photo-close').click(); true");
      await waitFor(() => evaluate("!document.querySelector('#photo-dialog').open && document.activeElement.id === 'photo-trigger' && document.body.style.position !== 'fixed'"));
      const restoredScroll = await evaluate('scrollY');
      assert.ok(Math.abs(restoredScroll - scroll) <= 2, 'Kaydırma konumu korunmadı: ' + width + 'px ürün ' + product + ', ' + scroll + ' → ' + restoredScroll);
    }
    await navigate('urun.php?id=1&eksik=1');
    assert.ok(await imageCheck());
    assert.ok(await evaluate("!!document.querySelector('.detail-fallback') && !document.querySelector('#photo-trigger')"));
    assert.ok(await noOverflow());
    results.push({ width, cards: 12, detailPages: 12, lightboxes: 12, escape: true, backdrop: true, closeButton: true, fallback: true, overflow: false });
    console.log('GEÇTİ ' + width + 'px');
  }
  assert.deepEqual(errors, [], 'Tarayıcı konsol hataları');
  await writeFile(join(out, 'tarayici-testleri.json'), JSON.stringify({ results, errors }, null, 2) + '\n');
} finally {
  if (socket?.readyState === WebSocket.OPEN) socket.send(JSON.stringify({ id: 999999, method: 'Browser.close' }));
  await delay(500); socket?.close(); browser?.kill(); server?.kill();
  await delay(800);
  const safe = resolve(profile);
  assert.equal(dirname(safe), resolve(tmpdir()));
  assert.ok(safe.startsWith(join(resolve(tmpdir()), 'doku-fotograf-')));
  await rm(safe, { recursive: true, force: true, maxRetries: 8, retryDelay: 250 });
}

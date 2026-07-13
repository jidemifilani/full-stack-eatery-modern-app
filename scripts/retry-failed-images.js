require('dotenv').config({ path: require('path').join(__dirname, '../.env') });
const https = require('https');
const http  = require('http');
const fs    = require('fs');
const path  = require('path');
const db    = require('../src/config/db');

const OUT = path.join(__dirname, '../uploads/menu');
const BASE_HOST = 'https://loremflickr.com';

// Only retry the items that have .svg fallbacks — try simpler keywords
const RETRY = [
  { id:  3, file: 'item_3.jpg',  kw: 'cake' },
  { id:  4, file: 'item_4.jpg',  kw: 'pastry' },
  { id:  8, file: 'item_8.jpg',  kw: 'cake' },
  { id: 12, file: 'item_12.jpg', kw: 'rice' },
  { id: 14, file: 'item_14.jpg', kw: 'stew' },
  { id: 17, file: 'item_17.jpg', kw: 'beans' },
  { id: 21, file: 'item_21.jpg', kw: 'juice' },
  { id: 23, file: 'item_23.jpg', kw: 'juice' },
  { id: 24, file: 'item_24.jpg', kw: 'bottle' },
  { id: 26, file: 'item_26.jpg', kw: 'chicken' },
  { id: 27, file: 'item_27.jpg', kw: 'beef' },
  { id: 30, file: 'item_30.jpg', kw: 'sandwich' },
  { id: 31, file: 'item_31.jpg', kw: 'sandwich' },
  { id: 37, file: 'item_37.jpg', kw: 'pizza' },
  { id: 38, file: 'item_38.jpg', kw: 'pizza' },
  { id: 39, file: 'item_39.jpg', kw: 'pizza' },
  { id: 40, file: 'item_40.jpg', kw: 'pizza' },
  { id: 41, file: 'item_41.jpg', kw: 'pizza' },
  { id: 42, file: 'item_42.jpg', kw: 'pizza' },
];

function download(url, dest, hops = 0) {
  return new Promise((resolve, reject) => {
    if (hops > 8) return reject(new Error('Too many redirects'));
    const absUrl = url.startsWith('http') ? url : BASE_HOST + url;
    const mod = absUrl.startsWith('https') ? https : http;
    const req = mod.get(absUrl, { headers: { 'User-Agent': 'Mozilla/5.0' } }, res => {
      if (res.statusCode >= 300 && res.statusCode < 400 && res.headers.location) {
        return download(res.headers.location, dest, hops + 1).then(resolve).catch(reject);
      }
      if (res.statusCode !== 200) return reject(new Error(`HTTP ${res.statusCode}`));
      const f = fs.createWriteStream(dest);
      res.pipe(f);
      f.on('finish', () => { f.close(); resolve(); });
      f.on('error', err => { fs.unlink(dest, () => {}); reject(err); });
    });
    req.on('error', reject);
    req.setTimeout(25000, () => { req.destroy(); reject(new Error('Timeout')); });
  });
}

async function run() {
  let ok = 0, fail = 0;
  for (const item of RETRY) {
    const dest = path.join(OUT, item.file);
    const url  = `https://loremflickr.com/400/300/${item.kw}`;
    process.stdout.write(`  [${item.id}] ${item.kw} … `);
    try {
      await download(url, dest);
      const sz = fs.statSync(dest).size;
      if (sz < 2000) throw new Error('Too small');
      await db.query('UPDATE menu_items SET image=? WHERE id=?', [item.file, item.id]);
      console.log(`OK (${(sz/1024).toFixed(1)} KB)`);
      ok++;
    } catch (e) {
      console.log(`FAIL (${e.message})`);
      fail++;
    }
  }
  console.log(`\nRetry done: ${ok} ok, ${fail} still failed.`);
  process.exit(0);
}
run().catch(e => { console.error(e); process.exit(1); });

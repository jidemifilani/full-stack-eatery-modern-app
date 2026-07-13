require('dotenv').config({ path: require('path').join(__dirname, '../.env') });
const https = require('https');
const http  = require('http');
const fs    = require('fs');
const path  = require('path');
const db    = require('../src/config/db');

const OUT       = path.join(__dirname, '../uploads/menu');
const BASE_HOST = 'https://loremflickr.com';

// Items to fix — use specific keywords + lock param for variety
const FIX = [
  // Chin Chin: 'snack' was too generic
  { id:  5, file: 'item_5.jpg',  url: 'https://loremflickr.com/400/300/crispy?lock=5' },
  // Moi Moi: 'beans' showed raw beans not steamed bean pudding
  { id: 17, file: 'item_17.jpg', url: 'https://loremflickr.com/400/300/pudding?lock=17' },
  // Chapman: 'cocktail' could show alcohol — use fruit punch
  { id: 22, file: 'item_22.jpg', url: 'https://loremflickr.com/400/300/punch?lock=22' },
  // Water: 'bottle' was generic
  { id: 24, file: 'item_24.jpg', url: 'https://loremflickr.com/400/300/water?lock=24' },
  // Chicken Shawarma Large: 'chicken' showed raw chicken, not shawarma
  { id: 26, file: 'item_26.jpg', url: 'https://loremflickr.com/400/300/shawarma?lock=26' },
  // Beef Shawarma Small: 'beef' showed raw beef steak
  { id: 27, file: 'item_27.jpg', url: 'https://loremflickr.com/400/300/shawarma?lock=27' },
  // Grilled Chicken Wrap: same 'sandwich' image as Club Sandwich
  { id: 30, file: 'item_30.jpg', url: 'https://loremflickr.com/400/300/wrap?lock=30' },
  // Club Sandwich: give distinct lock from item_30
  { id: 31, file: 'item_31.jpg', url: 'https://loremflickr.com/400/300/sandwich?lock=31' },
  // Pizza variants: all had same image — give each a unique lock
  { id: 36, file: 'item_36.jpg', url: 'https://loremflickr.com/400/300/pizza?lock=36' },
  { id: 37, file: 'item_37.jpg', url: 'https://loremflickr.com/400/300/pizza?lock=37' },
  { id: 38, file: 'item_38.jpg', url: 'https://loremflickr.com/400/300/pizza?lock=38' },
  { id: 39, file: 'item_39.jpg', url: 'https://loremflickr.com/400/300/pizza?lock=39' },
  { id: 40, file: 'item_40.jpg', url: 'https://loremflickr.com/400/300/pizza?lock=40' },
  { id: 41, file: 'item_41.jpg', url: 'https://loremflickr.com/400/300/pizza?lock=41' },
  { id: 42, file: 'item_42.jpg', url: 'https://loremflickr.com/400/300/pizza?lock=42' },
];

function download(url, dest, hops = 0) {
  return new Promise((resolve, reject) => {
    if (hops > 8) return reject(new Error('Too many redirects'));
    const absUrl = url.startsWith('http') ? url : BASE_HOST + url;
    const mod    = absUrl.startsWith('https') ? https : http;
    const req    = mod.get(absUrl, { headers: { 'User-Agent': 'Mozilla/5.0' } }, res => {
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
  for (const item of FIX) {
    const dest = path.join(OUT, item.file);
    // Remove old file so we get a fresh download
    if (fs.existsSync(dest)) fs.unlinkSync(dest);
    process.stdout.write(`  [${item.id}] ${item.file} … `);
    try {
      await download(item.url, dest);
      const sz = fs.statSync(dest).size;
      if (sz < 2000) throw new Error('File too small');
      await db.query('UPDATE menu_items SET image=? WHERE id=?', [item.file, item.id]);
      console.log(`OK (${(sz / 1024).toFixed(1)} KB)`);
      ok++;
    } catch (e) {
      console.log(`FAIL (${e.message})`);
      fail++;
    }
  }
  console.log(`\nFixed: ${ok} updated, ${fail} failed.`);
  process.exit(0);
}
run().catch(e => { console.error(e); process.exit(1); });

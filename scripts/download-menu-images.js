require('dotenv').config({ path: require('path').join(__dirname, '../.env') });
const https = require('https');
const http  = require('http');
const fs    = require('fs');
const path  = require('path');
const db    = require('../src/config/db');

const OUT = path.join(__dirname, '../uploads/menu');

// Map each menu item to the best food photo search keyword (no commas — use _ or single word)
const ITEMS = [
  // Bakery & Snacks
  { id:  1, file: 'item_1.jpg',  kw: 'bread' },
  { id:  2, file: 'item_2.jpg',  kw: 'croissant' },
  { id:  3, file: 'item_3.jpg',  kw: 'chocolate_cake' },
  { id:  4, file: 'item_4.jpg',  kw: 'meat_pie' },
  { id:  5, file: 'item_5.jpg',  kw: 'snack' },
  { id:  6, file: 'item_6.jpg',  kw: 'doughnut' },
  { id:  7, file: 'item_7.jpg',  kw: 'loaf' },
  { id:  8, file: 'item_8.jpg',  kw: 'birthday_cake' },
  { id:  9, file: 'item_9.jpg',  kw: 'bun' },
  { id: 10, file: 'item_10.jpg', kw: 'donut' },
  // Main Dishes
  { id: 11, file: 'item_11.jpg', kw: 'jollof' },
  { id: 12, file: 'item_12.jpg', kw: 'fried_rice' },
  { id: 13, file: 'item_13.jpg', kw: 'soup' },
  { id: 14, file: 'item_14.jpg', kw: 'catfish_stew' },
  { id: 15, file: 'item_15.jpg', kw: 'yam' },
  { id: 16, file: 'item_16.jpg', kw: 'plantain' },
  { id: 17, file: 'item_17.jpg', kw: 'bean_cake' },
  { id: 18, file: 'item_18.jpg', kw: 'noodles' },
  // Drinks
  { id: 19, file: 'item_19.jpg', kw: 'cola' },
  { id: 20, file: 'item_20.jpg', kw: 'malt' },
  { id: 21, file: 'item_21.jpg', kw: 'hibiscus_drink' },
  { id: 22, file: 'item_22.jpg', kw: 'cocktail' },
  { id: 23, file: 'item_23.jpg', kw: 'orange_juice' },
  { id: 24, file: 'item_24.jpg', kw: 'water_bottle' },
  // Shawarma & Wraps
  { id: 25, file: 'item_25.jpg', kw: 'shawarma' },
  { id: 26, file: 'item_26.jpg', kw: 'chicken_wrap' },
  { id: 27, file: 'item_27.jpg', kw: 'beef_wrap' },
  { id: 28, file: 'item_28.jpg', kw: 'kebab' },
  { id: 29, file: 'item_29.jpg', kw: 'wrap' },
  { id: 30, file: 'item_30.jpg', kw: 'chicken_sandwich' },
  { id: 31, file: 'item_31.jpg', kw: 'club_sandwich' },
  { id: 32, file: 'item_32.jpg', kw: 'hotdog' },
  { id: 33, file: 'item_33.jpg', kw: 'takeout' },
  // Pizza
  { id: 34, file: 'item_34.jpg', kw: 'margherita' },
  { id: 35, file: 'item_35.jpg', kw: 'pepperoni' },
  { id: 36, file: 'item_36.jpg', kw: 'pizza' },
  { id: 37, file: 'item_37.jpg', kw: 'bbq_pizza' },
  { id: 38, file: 'item_38.jpg', kw: 'vegetarian_pizza' },
  { id: 39, file: 'item_39.jpg', kw: 'meat_pizza' },
  { id: 40, file: 'item_40.jpg', kw: 'large_pizza' },
  { id: 41, file: 'item_41.jpg', kw: 'chicken_pizza' },
  { id: 42, file: 'item_42.jpg', kw: 'food_combo' },
];

const BASE_HOST = 'https://loremflickr.com';

function download(url, dest, hops = 0) {
  return new Promise((resolve, reject) => {
    if (hops > 8) return reject(new Error('Too many redirects'));
    // Resolve relative redirects against the loremflickr origin
    const absUrl = url.startsWith('http') ? url : BASE_HOST + url;
    const mod = absUrl.startsWith('https') ? https : http;
    const req = mod.get(absUrl, { headers: { 'User-Agent': 'Mozilla/5.0 (compatible; FoodBot/1.0)' } }, res => {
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

// Generate a food-themed SVG as a fallback so the menu never shows broken images
function makeSvg(item) {
  const catColors = {
    1:  ['#f59e0b', '#d97706', '#fef3c7'],
    2:  ['#dc2626', '#b91c1c', '#fef2f2'],
    3:  ['#f97316', '#ea580c', '#fff7ed'],
    4:  ['#16a34a', '#15803d', '#f0fdf4'],
  };
  const catEmoji = { 1: '🍞', 2: '🍛', 3: '🌯', 4: '🍕' };
  const catId = Math.ceil(item.id / 11);
  const [c1, c2, c3] = catColors[Math.min(catId, 4)] || catColors[2];
  const emoji = catEmoji[Math.min(catId, 4)] || '🍽️';
  return `<svg xmlns="http://www.w3.org/2000/svg" width="400" height="300" viewBox="0 0 400 300">
  <defs>
    <linearGradient id="g" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" style="stop-color:${c1}"/>
      <stop offset="100%" style="stop-color:${c2}"/>
    </linearGradient>
  </defs>
  <rect width="400" height="300" fill="url(#g)"/>
  <rect x="0" y="0" width="400" height="300" fill="${c3}" opacity="0.15"/>
  <text x="200" y="155" font-size="90" text-anchor="middle" dominant-baseline="middle">${emoji}</text>
  <rect x="0" y="240" width="400" height="60" fill="rgba(0,0,0,0.35)"/>
</svg>`;
}

async function run() {
  let ok = 0, fail = 0;

  for (const item of ITEMS) {
    const dest = path.join(OUT, item.file);
    // Skip if already downloaded
    if (fs.existsSync(dest) && fs.statSync(dest).size > 2000) {
      console.log(`  [SKIP] ${item.file} already exists`);
      await db.query('UPDATE menu_items SET image=? WHERE id=?', [item.file, item.id]);
      ok++;
      continue;
    }

    const url = `https://loremflickr.com/400/300/${item.kw.replace(/_/g, ' ').replace(/ /g, '%20')}`;
    process.stdout.write(`  [${item.id}] ${item.file} … `);
    try {
      await download(url, dest);
      const stat = fs.statSync(dest);
      if (stat.size < 2000) throw new Error('File too small (probably error page)');
      await db.query('UPDATE menu_items SET image=? WHERE id=?', [item.file, item.id]);
      console.log(`OK (${(stat.size/1024).toFixed(1)} KB)`);
      ok++;
    } catch (e) {
      // Fallback: write SVG
      const svgFile = item.file.replace('.jpg', '.svg');
      const svgDest = path.join(OUT, svgFile);
      fs.writeFileSync(svgDest, makeSvg(item));
      await db.query('UPDATE menu_items SET image=? WHERE id=?', [svgFile, item.id]);
      console.log(`FALLBACK svg (${e.message})`);
      fail++;
    }
  }

  console.log(`\nDone. ${ok} photos, ${fail} SVG fallbacks.`);
  process.exit(0);
}

run().catch(e => { console.error(e); process.exit(1); });

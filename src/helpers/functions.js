const db   = require('../config/db');
const path = require('path');
const fs   = require('fs');

const CURRENCY = process.env.CURRENCY || '₦';
const BASE_URL = process.env.BASE_URL || 'http://localhost:3000';

// ── Price formatter ───────────────────────────────────────────────
function price(amount) {
  return CURRENCY + Number(amount).toLocaleString('en-NG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ── Order number ──────────────────────────────────────────────────
function generateOrderNumber() {
  const { randomBytes } = require('crypto');
  return 'ORD-' + randomBytes(4).toString('hex').toUpperCase();
}

// ── Menu item image URL ───────────────────────────────────────────
function menuItemImage(img) {
  if (img) {
    const filePath = path.join(__dirname, '../../uploads/menu', img);
    if (fs.existsSync(filePath)) return BASE_URL + '/uploads/menu/' + img;
  }
  return BASE_URL + '/assets/images/food-placeholder.svg';
}

// ── Logo image URL ────────────────────────────────────────────────
async function logoImage() {
  const logo = await getSetting('logo');
  if (logo) {
    const filePath = path.join(__dirname, '../../uploads/logo', logo);
    if (fs.existsSync(filePath)) return BASE_URL + '/uploads/logo/' + logo;
  }
  return '';
}

// ── Settings ──────────────────────────────────────────────────────
let _settingsCache = null;
let _settingsPromise = null;
async function getAllSettings() {
  if (_settingsCache) return _settingsCache;
  if (_settingsPromise) return _settingsPromise;
  _settingsPromise = (async () => {
    try {
      const [rows] = await db.query('SELECT setting_key, setting_value FROM settings');
      _settingsCache = {};
      rows.forEach(r => { _settingsCache[r.setting_key] = r.setting_value; });
      return _settingsCache;
    } catch { return {}; }
    finally { _settingsPromise = null; }
  })();
  return _settingsPromise;
}

function invalidateSettingsCache() { _settingsCache = null; _settingsPromise = null; }

async function getSetting(key, defaultVal = '') {
  const all = await getAllSettings();
  return all[key] ?? defaultVal;
}

async function updateSetting(key, value) {
  await db.query(
    'INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?',
    [key, value, value]
  );
  invalidateSettingsCache();
}

// ── Categories ────────────────────────────────────────────────────
async function getCategories() {
  const [rows] = await db.query('SELECT * FROM categories WHERE is_active=1 ORDER BY display_order');
  return rows;
}

async function getAllCategories() {
  const [rows] = await db.query('SELECT * FROM categories ORDER BY display_order');
  return rows;
}

// ── Menu items ────────────────────────────────────────────────────
async function getMenuItems(categoryId = null, featuredOnly = false) {
  let sql = `SELECT m.*, c.name AS category_name, c.slug AS category_slug
             FROM menu_items m JOIN categories c ON m.category_id=c.id
             WHERE m.is_available=1 AND c.is_active=1`;
  const params = [];
  if (categoryId) { sql += ' AND m.category_id=?'; params.push(categoryId); }
  if (featuredOnly) sql += ' AND m.is_featured=1';
  sql += ' ORDER BY m.is_featured DESC, m.name';
  const [rows] = await db.query(sql, params);
  return rows;
}

async function getMenuItem(id) {
  const [rows] = await db.query(
    'SELECT m.*, c.name AS category_name FROM menu_items m JOIN categories c ON m.category_id=c.id WHERE m.id=?',
    [id]
  );
  return rows[0] || null;
}

// ── Reviews ───────────────────────────────────────────────────────
async function getApprovedReviews(limit = 6) {
  const [rows] = await db.query(
    'SELECT * FROM reviews WHERE is_approved=1 ORDER BY created_at DESC LIMIT ?',
    [limit]
  );
  return rows;
}

// ── Cart helpers (session-based) ──────────────────────────────────
function cartCount(session) {
  const cart = session.cart || {};
  return Object.values(cart).reduce((sum, item) => sum + item.qty, 0);
}

function cartTotal(session) {
  const cart = session.cart || {};
  return Object.values(cart).reduce((sum, item) => sum + item.price * item.qty, 0);
}

function addToCart(session, id, name, price, qty = 1, soupType = null) {
  if (!session.cart) session.cart = {};
  const key = soupType ? `${id}:${soupType}` : String(id);
  const displayName = soupType ? `${name} — ${soupType}` : name;
  if (session.cart[key]) {
    session.cart[key].qty += qty;
  } else {
    session.cart[key] = { id: key, numericId: id, name: displayName, price, qty, soupType };
  }
}

function removeFromCart(session, id) {
  if (session.cart) delete session.cart[String(id)];
}

function updateCartQty(session, id, qty) {
  const key = String(id);
  if (qty <= 0) { removeFromCart(session, key); }
  else if (session.cart && session.cart[key]) { session.cart[key].qty = qty; }
}

function clearCart(session) { session.cart = {}; }

// ── Order automation ──────────────────────────────────────────────
async function runOrderAutomation() {
  try {
    const all = await getAllSettings();
    if ((all['auto_order_enabled'] ?? '1') === '0') return;
    const confirmMin = parseInt(all['auto_confirm_minutes'] ?? '2') || 2;
    const prepareMin = parseInt(all['auto_prepare_minutes'] ?? '5') || 5;
    const readyMin   = parseInt(all['auto_ready_minutes']   ?? '25') || 25;

    await db.query(
      `UPDATE orders SET status='confirmed', updated_at=NOW()
       WHERE status='pending' AND payment_status='paid'
       AND created_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)`, [confirmMin]);
    await db.query(
      `UPDATE orders SET status='preparing', updated_at=NOW()
       WHERE status='confirmed'
       AND updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)`, [prepareMin]);
    await db.query(
      `UPDATE orders SET status='ready', updated_at=NOW()
       WHERE status='preparing'
       AND updated_at <= DATE_SUB(NOW(), INTERVAL ? MINUTE)`, [readyMin]);
  } catch {}
}

module.exports = {
  price, generateOrderNumber, menuItemImage, logoImage,
  getAllSettings, getSetting, updateSetting, invalidateSettingsCache,
  getCategories, getAllCategories, getMenuItems, getMenuItem, getApprovedReviews,
  cartCount, cartTotal, addToCart, removeFromCart, updateCartQty, clearCart,
  runOrderAutomation,
};

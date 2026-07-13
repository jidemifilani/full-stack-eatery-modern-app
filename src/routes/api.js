const express = require('express');
const router  = express.Router();
const db      = require('../config/db');
const fn      = require('../helpers/functions');
const { runOrderAutomation } = require('../helpers/functions');

function checkCsrf(req) {
  const provided = req.body.csrf_token || req.headers['x-csrf-token'] || '';
  return provided === (req.session.csrf_token || '');
}

// CART ACTIONS
router.post('/cart-action', async (req, res) => {
  if (!checkCsrf(req)) {
    return res.json({ success: false, message: 'Invalid request token' });
  }
  const action = req.body.action || '';

  if (action === 'add') {
    const id       = parseInt(req.body.id) || 0;
    const qty      = Math.max(1, parseInt(req.body.qty) || 1);
    const soupType = (req.body.soup_type || '').trim() || null;
    if (!id) return res.json({ success: false, message: 'Invalid data' });
    try {
      const item = await fn.getMenuItem(id);
      if (!item) return res.json({ success: false, message: 'Item not found' });
      fn.addToCart(req.session, id, item.name, parseFloat(item.price), qty, soupType);
      return res.json({ success: true, cart_count: fn.cartCount(req.session), cart_total: fn.cartTotal(req.session) });
    } catch { return res.json({ success: false, message: 'Server error' }); }
  }

  // 'set' — used by menu page; sets quantity absolutely (no accumulation)
  if (action === 'set') {
    const numericId = parseInt(req.body.id) || 0;
    const soupType  = (req.body.soup_type || '').trim() || null;
    const key       = soupType ? `${numericId}:${soupType}` : String(numericId);
    const qty       = Math.max(1, parseInt(req.body.qty) || 1);
    if (!numericId) return res.json({ success: false, message: 'Invalid data' });
    try {
      if (!req.session.cart) req.session.cart = {};
      if (req.session.cart[key]) {
        req.session.cart[key].qty = qty;
      } else {
        const item = await fn.getMenuItem(numericId);
        if (!item) return res.json({ success: false, message: 'Item not found' });
        const displayName = soupType ? `${item.name} — ${soupType}` : item.name;
        req.session.cart[key] = { id: key, numericId, name: displayName, price: parseFloat(item.price), qty, soupType };
      }
      return res.json({ success: true, cart_count: fn.cartCount(req.session), cart_total: fn.cartTotal(req.session) });
    } catch { return res.json({ success: false, message: 'Server error' }); }
  }

  if (action === 'update') {
    const id  = String(req.body.id || '');
    const qty = parseInt(req.body.qty) || 0;
    fn.updateCartQty(req.session, id, qty);
    return res.json({ success: true, cart_count: fn.cartCount(req.session), cart_total: fn.cartTotal(req.session) });
  }

  if (action === 'remove') {
    const id = String(req.body.id || '');
    fn.removeFromCart(req.session, id);
    return res.json({ success: true, cart_count: fn.cartCount(req.session), cart_total: fn.cartTotal(req.session) });
  }

  if (action === 'promo') {
    const code = (req.body.code || '').toUpperCase().trim();
    if (!code) return res.json({ success: false, message: 'Enter a promo code' });
    try {
      const [rows] = await db.query(
        `SELECT * FROM promo_codes WHERE code=? AND is_active=1
         AND (expires_at IS NULL OR expires_at >= CURDATE()) AND used_count < max_uses`,
        [code]
      );
      const promo = rows[0];
      if (!promo) return res.json({ success: false, message: 'Invalid or expired promo code' });

      const subtotal = fn.cartTotal(req.session);
      if (subtotal < parseFloat(promo.min_order)) {
        const min = fn.price(promo.min_order);
        return res.json({ success: false, message: `Minimum order of ${min} required` });
      }
      const discount = promo.discount_type === 'percentage'
        ? Math.min(subtotal * promo.discount_value / 100, subtotal)
        : Math.min(parseFloat(promo.discount_value), subtotal);

      req.session.promo_discount = discount;
      req.session.promo_code     = code;
      const s = await fn.getAllSettings();
      const deliveryFee = parseFloat(s.delivery_fee || 500);
      return res.json({
        success: true,
        message: `Promo applied! You save ${fn.price(discount)}`,
        discount, new_total: subtotal + deliveryFee - discount,
      });
    } catch { return res.json({ success: false, message: 'Server error' }); }
  }

  res.json({ success: false, message: 'Unknown action' });
});

// ORDER STATUS
router.get('/status', async (req, res) => {
  res.setHeader('Content-Type', 'application/json');
  res.setHeader('Cache-Control', 'no-cache, no-store');
  await runOrderAutomation();

  const orderNum = (req.query.order || '').trim();
  if (!orderNum || !/^ORD-[A-F0-9]{8}$/i.test(orderNum)) {
    return res.status(400).json({ error: 'invalid order number' });
  }

  try {
    const [rows] = await db.query(
      'SELECT status, payment_status, updated_at, user_id FROM orders WHERE order_number=?',
      [orderNum]
    );
    const row = rows[0];
    if (!row) return res.status(404).json({ error: 'not found' });

    const isStaff = !!(req.session.admin_id || req.session.chef_id);
    if (req.session.user_id) {
      if (row.user_id && row.user_id !== req.session.user_id && !isStaff) {
        return res.status(403).json({ error: 'forbidden' });
      }
    } else {
      const guestOrders = req.session.guest_orders || [];
      if (!guestOrders.includes(orderNum) && !isStaff) {
        return res.status(403).json({ error: 'forbidden' });
      }
    }

    res.json({ status: row.status, payment_status: row.payment_status, updated_at: row.updated_at });
  } catch (e) { console.error(e); res.status(500).json({ error: 'server error' }); }
});

// REORDER
router.post('/reorder', async (req, res) => {
  if (!checkCsrf(req)) return res.json({ success: false, message: 'Invalid token' });
  if (!req.session.user_id) return res.json({ success: false, message: 'Login required', loginRequired: true });
  const orderNum = (req.body.order_number || '').trim();
  if (!/^ORD-[A-F0-9]{8}$/i.test(orderNum)) return res.json({ success: false, message: 'Invalid order' });
  try {
    const [rows] = await db.query('SELECT id, user_id FROM orders WHERE order_number=?', [orderNum]);
    const order = rows[0];
    if (!order || order.user_id !== req.session.user_id) return res.json({ success: false, message: 'Order not found' });
    const [items] = await db.query(
      `SELECT oi.menu_item_id, oi.item_name, oi.unit_price, oi.quantity, mi.is_available, mi.stock_qty
       FROM order_items oi JOIN menu_items mi ON oi.menu_item_id = mi.id WHERE oi.order_id = ?`,
      [order.id]
    );
    fn.clearCart(req.session);
    let added = 0;
    for (const item of items) {
      if (!item.is_available) continue;
      if (item.stock_qty !== null && item.stock_qty <= 0) continue;
      fn.addToCart(req.session, item.menu_item_id, item.item_name, parseFloat(item.unit_price), item.quantity);
      added++;
    }
    if (!added) return res.json({ success: false, message: 'None of the items are currently available' });
    return res.json({ success: true, message: `${added} item(s) added to cart`, redirect: '/cart' });
  } catch (e) { console.error(e); return res.json({ success: false, message: 'Server error' }); }
});

// ADD-ONS for a menu item
router.get('/addons/:itemId', async (req, res) => {
  const itemId = parseInt(req.params.itemId) || 0;
  if (!itemId) return res.json({ success: false, message: 'Invalid item' });
  try {
    const [rows] = await db.query(
      'SELECT * FROM menu_addons WHERE menu_item_id=? AND is_active=1 ORDER BY display_order, name',
      [itemId]
    );
    return res.json({ success: true, addons: rows });
  } catch (e) { console.error(e); return res.json({ success: false, message: 'Server error' }); }
});

// FAVOURITE TOGGLE
router.post('/favourite', async (req, res) => {
  if (!checkCsrf(req)) return res.json({ success: false, message: 'Invalid token' });
  if (!req.session.user_id) return res.json({ success: false, message: 'Login required', loginRequired: true });
  const itemId = parseInt(req.body.item_id) || 0;
  if (!itemId) return res.json({ success: false, message: 'Invalid item' });
  try {
    const [existing] = await db.query('SELECT id FROM user_favourites WHERE user_id=? AND menu_item_id=?', [req.session.user_id, itemId]);
    if (existing.length) {
      await db.query('DELETE FROM user_favourites WHERE user_id=? AND menu_item_id=?', [req.session.user_id, itemId]);
      return res.json({ success: true, favourited: false, message: 'Removed from favourites' });
    } else {
      await db.query('INSERT INTO user_favourites (user_id, menu_item_id) VALUES (?,?)', [req.session.user_id, itemId]);
      return res.json({ success: true, favourited: true, message: 'Added to favourites ❤️' });
    }
  } catch (e) { console.error(e); return res.json({ success: false, message: 'Server error' }); }
});

module.exports = router;

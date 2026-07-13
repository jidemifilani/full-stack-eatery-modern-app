'use strict';
const express = require('express');
const router  = express.Router();
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const { requireChef } = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireChef);
router.use(csrfMiddleware);

const BASE = () => process.env.BASE_URL || 'http://localhost:3000';
const VALID_TRANSITIONS = { confirmed: 'preparing', preparing: 'ready' };

// DASHBOARD
router.get('/', async (req, res) => {
  try {
    // Pending payment orders (transfer/cash awaiting confirmation)
    const [pendingOrders] = await db.query(`
      SELECT o.*, COUNT(oi.id) AS item_count,
             TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) AS age_minutes
      FROM orders o
      JOIN order_items oi ON oi.order_id = o.id
      WHERE o.status = 'pending'
      GROUP BY o.id
      ORDER BY o.created_at ASC
    `);
    for (const order of pendingOrders) {
      const [items] = await db.query('SELECT * FROM order_items WHERE order_id=? ORDER BY id', [order.id]);
      order.items = items;
    }

    // Active kitchen orders (confirmed + preparing)
    const [activeOrders] = await db.query(`
      SELECT o.*, COUNT(oi.id) AS item_count,
             TIMESTAMPDIFF(MINUTE, o.created_at, NOW()) AS age_minutes
      FROM orders o
      JOIN order_items oi ON oi.order_id = o.id
      WHERE o.status IN ('confirmed','preparing')
      GROUP BY o.id
      ORDER BY FIELD(o.status,'confirmed','preparing'), o.created_at ASC
    `);
    for (const order of activeOrders) {
      const [items] = await db.query('SELECT * FROM order_items WHERE order_id=? ORDER BY id', [order.id]);
      order.items = items;
    }

    // Recently ready (last 2 hours)
    const [readyOrders] = await db.query(`
      SELECT o.*, COUNT(oi.id) AS item_count,
             TIMESTAMPDIFF(MINUTE, o.updated_at, NOW()) AS ready_minutes
      FROM orders o
      JOIN order_items oi ON oi.order_id = o.id
      WHERE o.status = 'ready' AND o.updated_at >= NOW() - INTERVAL 2 HOUR
      GROUP BY o.id ORDER BY o.updated_at DESC LIMIT 10
    `);

    const s = await fn.getAllSettings();
    res.render('chef/dashboard', {
      chefName: req.session.chef_name,
      pendingOrders, activeOrders, readyOrders, s, fn,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// UPDATE ORDER STATUS
router.post('/order/:id', verifyCsrf, async (req, res) => {
  const id     = parseInt(req.params.id) || 0;
  const action = req.body.action || '';
  if (!id) return res.redirect(BASE() + '/chef');

  try {
    const [[order]] = await db.query('SELECT * FROM orders WHERE id=?', [id]);
    if (!order) return res.redirect(BASE() + '/chef');

    if (action === 'confirm_payment') {
      // Confirm payment + move to confirmed status
      await db.query(
        "UPDATE orders SET payment_status='paid', status='confirmed', updated_at=NOW() WHERE id=? AND status='pending'",
        [id]
      );
    } else {
      const newStatus = req.body.status || '';
      const allowed = VALID_TRANSITIONS[order.status];
      if (allowed === newStatus) {
        await db.query('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?', [newStatus, id]);
      }
    }
  } catch (e) { console.error(e); }
  res.redirect(BASE() + '/chef');
});

// PRINT INVOICE
router.get('/order/:id/invoice', async (req, res) => {
  const id = parseInt(req.params.id) || 0;
  try {
    const [[order]] = await db.query('SELECT * FROM orders WHERE id=?', [id]);
    if (!order) return res.status(404).send('Order not found');
    const [items] = await db.query('SELECT * FROM order_items WHERE order_id=? ORDER BY id', [id]);
    const s = await fn.getAllSettings();
    res.render('chef/invoice', { order, items, s, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// COUNT API (for auto-refresh)
router.get('/api/count', async (req, res) => {
  try {
    const [[{ count }]] = await db.query(
      "SELECT COUNT(*) AS count FROM orders WHERE status IN ('pending','confirmed','preparing')"
    );
    res.json({ count });
  } catch { res.json({ count: 0 }); }
});

module.exports = router;

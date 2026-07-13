const express = require('express');
const router  = express.Router();
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const email   = require('../../helpers/email');
const { requireAdmin } = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireAdmin);
router.use(csrfMiddleware);

const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';
const VALID_STATUSES = ['pending','confirmed','preparing','ready','delivered','cancelled'];

// LIST
router.get('/', async (req, res) => {
  try {
    await fn.runOrderAutomation();
    const statusFilter  = req.query.status  || '';
    const typeFilter    = req.query.type    || '';
    const payFilter     = req.query.pay     || '';
    const search        = (req.query.q || '').trim();

    let sql = `SELECT o.*, COUNT(oi.id) as item_count
               FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id WHERE 1=1`;
    const params = [];
    if (statusFilter) { sql += ' AND o.status=?';          params.push(statusFilter); }
    if (typeFilter)   { sql += ' AND o.order_type=?';      params.push(typeFilter); }
    if (payFilter)    { sql += ' AND o.payment_status=?';  params.push(payFilter); }
    if (search) {
      sql += ' AND (o.order_number LIKE ? OR o.customer_name LIKE ? OR o.customer_phone LIKE ?)';
      params.push(`%${search}%`, `%${search}%`, `%${search}%`);
    }
    sql += ' GROUP BY o.id ORDER BY o.created_at DESC LIMIT 100';

    const [orders] = await db.query(sql, params);
    res.render('admin/orders', {
      adminTitle: 'Orders', orders, statusFilter, typeFilter, payFilter, search, fn,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// UPDATE STATUS
router.post('/', verifyCsrf, async (req, res) => {
  try {
    const id     = parseInt(req.body.id) || 0;
    const status = req.body.status || '';
    if (id && VALID_STATUSES.includes(status)) {
      await db.query('UPDATE orders SET status=?, updated_at=NOW() WHERE id=?', [status, id]);
      req.flash('success', 'Order status updated.');
    }
    const qs = new URLSearchParams(req.query).toString();
    res.redirect(BASE_URL() + '/admin/orders' + (qs ? '?' + qs : ''));
  } catch (e) { console.error('[Admin orders POST]', e.message); res.status(500).send('Server error'); }
});

// VIEW SINGLE
router.get('/view/:id', async (req, res) => {
  try {
    await fn.runOrderAutomation();
    const id = parseInt(req.params.id) || 0;
    const [[order]] = await db.query('SELECT * FROM orders WHERE id=?', [id]);
    if (!order) return res.redirect(BASE_URL() + '/admin/orders');

    const [items] = await db.query('SELECT * FROM order_items WHERE order_id=?', [id]);
    const s = await fn.getAllSettings();

    const stages = ['pending','confirmed','preparing','ready','delivered'];
    const nextStageMap = { pending:'confirmed', confirmed:'preparing', preparing:'ready', ready:'delivered' };
    const nextStage  = nextStageMap[order.status] || null;
    const currentIdx = stages.indexOf(order.status);
    const isCancelled  = order.status === 'cancelled';
    const isTerminal   = ['delivered','cancelled'].includes(order.status);

    res.render('admin/order-view', {
      adminTitle: `Order ${order.order_number}`,
      order, items, s, stages, nextStage, currentIdx, isCancelled, isTerminal, fn,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// UPDATE SINGLE
router.post('/view/:id', verifyCsrf, async (req, res) => {
  try {
    const id        = parseInt(req.params.id) || 0;
    const newStatus = req.body.status         || '';
    const payStatus = req.body.payment_status || '';
    const validPay  = ['pending','paid','failed','refunded'];

    if (VALID_STATUSES.includes(newStatus) && validPay.includes(payStatus)) {
      await db.query(
        'UPDATE orders SET status=?, payment_status=?, updated_at=NOW() WHERE id=?',
        [newStatus, payStatus, id]
      );
      req.flash('success', `Order updated to ${newStatus}.`);
      const [[updatedOrder]] = await db.query('SELECT * FROM orders WHERE id=?', [id]);
      if (updatedOrder) email.sendStatusUpdate(updatedOrder, newStatus).catch(() => {});
    }
    res.redirect(BASE_URL() + '/admin/orders/view/' + id);
  } catch (e) { console.error('[Admin order view POST]', e.message); res.status(500).send('Server error'); }
});

module.exports = router;

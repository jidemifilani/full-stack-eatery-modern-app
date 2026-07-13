'use strict';
const express = require('express');
const router  = express.Router();
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const { requireAdmin } = require('../../middleware/auth');

router.use(requireAdmin);

router.get('/', async (req, res) => {
  try {
    const s      = await fn.getAllSettings();
    const from   = req.query.from || new Date(Date.now() - 30 * 86400000).toISOString().slice(0,10);
    const to     = req.query.to   || new Date().toISOString().slice(0,10);

    // ── Main summary ──────────────────────────────────────────
    const [[summary]] = await db.query(
      `SELECT
         COUNT(*)                                                        AS total_orders,
         SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END)     AS revenue,
         SUM(CASE WHEN payment_status = 'paid'     THEN total ELSE 0 END) AS collected,
         SUM(CASE WHEN payment_status = 'refunded' THEN total ELSE 0 END) AS refunded,
         SUM(CASE WHEN payment_status = 'pending'  THEN total ELSE 0 END) AS unpaid,
         SUM(CASE WHEN payment_status = 'failed'   THEN total ELSE 0 END) AS failed_amt,
         SUM(CASE WHEN payment_status = 'paid'     THEN 1 ELSE 0 END)   AS paid_count,
         SUM(CASE WHEN payment_status = 'pending'  THEN 1 ELSE 0 END)   AS unpaid_count,
         SUM(CASE WHEN payment_status = 'failed'   THEN 1 ELSE 0 END)   AS failed_count,
         SUM(CASE WHEN payment_status = 'refunded' THEN 1 ELSE 0 END)   AS refunded_count,
         SUM(CASE WHEN status = 'cancelled'        THEN 1 ELSE 0 END)   AS cancelled,
         (SUM(CASE WHEN payment_status='paid' THEN total ELSE 0 END)
          - SUM(CASE WHEN payment_status='refunded' THEN total ELSE 0 END)) AS net_revenue
       FROM orders WHERE DATE(created_at) BETWEEN ? AND ?`,
      [from, to]
    );

    // ── Daily breakdown (paid / unpaid / refunded per day) ────
    const [daily] = await db.query(
      `SELECT
         DATE(created_at)   AS day,
         COUNT(*)           AS orders,
         SUM(CASE WHEN payment_status='paid'     THEN total ELSE 0 END) AS paid,
         SUM(CASE WHEN payment_status='pending'  THEN total ELSE 0 END) AS unpaid,
         SUM(CASE WHEN payment_status='refunded' THEN total ELSE 0 END) AS refunded,
         SUM(CASE WHEN status!='cancelled'       THEN total ELSE 0 END) AS revenue
       FROM orders WHERE DATE(created_at) BETWEEN ? AND ?
       GROUP BY DATE(created_at) ORDER BY day ASC`,
      [from, to]
    );

    // ── Top items (from paid orders only) ─────────────────────
    const [topItems] = await db.query(
      `SELECT oi.item_name,
              SUM(oi.quantity)  AS total_qty,
              SUM(oi.subtotal)  AS total_revenue
       FROM order_items oi JOIN orders o ON oi.order_id=o.id
       WHERE DATE(o.created_at) BETWEEN ? AND ?
         AND o.status != 'cancelled'
         AND o.payment_status NOT IN ('failed','refunded')
       GROUP BY oi.item_name ORDER BY total_qty DESC LIMIT 10`,
      [from, to]
    );

    // ── Order type breakdown ──────────────────────────────────
    const [byType] = await db.query(
      `SELECT order_type,
              COUNT(*) AS cnt,
              SUM(CASE WHEN payment_status='paid'     THEN total ELSE 0 END) AS paid,
              SUM(CASE WHEN payment_status='pending'  THEN total ELSE 0 END) AS unpaid,
              SUM(CASE WHEN payment_status='refunded' THEN total ELSE 0 END) AS refunded
       FROM orders WHERE DATE(created_at) BETWEEN ? AND ? AND status != 'cancelled'
       GROUP BY order_type`,
      [from, to]
    );

    // ── Payment method breakdown ──────────────────────────────
    const [byPayment] = await db.query(
      `SELECT payment_method,
              COUNT(*)  AS cnt,
              SUM(CASE WHEN payment_status='paid'     THEN total ELSE 0 END) AS collected,
              SUM(CASE WHEN payment_status='pending'  THEN total ELSE 0 END) AS unpaid,
              SUM(CASE WHEN payment_status='failed'   THEN total ELSE 0 END) AS failed,
              SUM(CASE WHEN payment_status='refunded' THEN total ELSE 0 END) AS refunded
       FROM orders WHERE DATE(created_at) BETWEEN ? AND ?
       GROUP BY payment_method`,
      [from, to]
    );

    // ── Payment status breakdown (new) ────────────────────────
    const [byPayStatus] = await db.query(
      `SELECT payment_status,
              COUNT(*) AS cnt,
              SUM(total) AS amount
       FROM orders WHERE DATE(created_at) BETWEEN ? AND ?
       GROUP BY payment_status ORDER BY cnt DESC`,
      [from, to]
    );

    // ── Refunded orders list ──────────────────────────────────
    const [refundedOrders] = await db.query(
      `SELECT id, order_number, customer_name, total, created_at, updated_at, order_type
       FROM orders
       WHERE payment_status='refunded' AND DATE(created_at) BETWEEN ? AND ?
       ORDER BY updated_at DESC LIMIT 20`,
      [from, to]
    );

    res.render('admin/reports', {
      adminTitle: 'Reports', s, fn,
      from, to, summary, daily, topItems, byType, byPayment, byPayStatus, refundedOrders,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// ── CSV export ────────────────────────────────────────────────
router.get('/export', async (req, res) => {
  const from = req.query.from || new Date(Date.now() - 30 * 86400000).toISOString().slice(0,10);
  const to   = req.query.to   || new Date().toISOString().slice(0,10);
  try {
    const [rows] = await db.query(
      `SELECT o.order_number, o.created_at, o.customer_name, o.customer_phone,
              o.order_type, o.status, o.payment_method, o.payment_status,
              o.subtotal, o.delivery_fee, o.discount, o.total,
              GROUP_CONCAT(CONCAT(oi.quantity,'x ',oi.item_name) SEPARATOR '; ') AS items
       FROM orders o LEFT JOIN order_items oi ON o.id=oi.order_id
       WHERE DATE(o.created_at) BETWEEN ? AND ?
       GROUP BY o.id ORDER BY o.created_at DESC`,
      [from, to]
    );
    const headers = ['Order#','Date','Customer','Phone','Type','Status','Payment Method','Pay Status','Subtotal','Delivery','Discount','Total','Items'];
    const esc = v => `"${String(v??'').replace(/"/g,'""')}"`;
    const lines = [
      headers.join(','),
      ...rows.map(r => [
        r.order_number, new Date(r.created_at).toLocaleString('en-GB'),
        r.customer_name, r.customer_phone,
        r.order_type, r.status, r.payment_method, r.payment_status,
        r.subtotal, r.delivery_fee, r.discount, r.total, r.items||''
      ].map(esc).join(','))
    ];
    res.setHeader('Content-Type', 'text/csv');
    res.setHeader('Content-Disposition', `attachment; filename="orders_${from}_${to}.csv"`);
    res.send(lines.join('\r\n'));
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

module.exports = router;

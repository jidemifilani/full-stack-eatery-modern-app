'use strict';
const express = require('express');
const router  = express.Router();
const db      = require('../config/db');

/* ── Driver page — driver opens this on their phone ── */
router.get('/driver-track', async (req, res) => {
  const orderNum = (req.query.order || '').trim();
  if (!orderNum || !/^ORD-[A-F0-9]{8}$/i.test(orderNum)) {
    return res.status(400).send('Invalid order number');
  }
  try {
    const [rows] = await db.query(
      `SELECT order_number, customer_name, delivery_address, order_type, status
       FROM orders WHERE order_number=? AND order_type='delivery'`,
      [orderNum]
    );
    const order = rows[0];
    if (!order) return res.status(404).send('Delivery order not found');
    res.render('driver-track', { pageTitle: 'Driver — ' + orderNum, order });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

/* ── Driver posts their GPS coordinates (called by driver-track page) ── */
router.post('/api/driver-location', async (req, res) => {
  const { order_number, lat, lng, driver_name } = req.body;
  if (!order_number || lat == null || lng == null) {
    return res.json({ success: false, message: 'Missing data' });
  }
  const latF = parseFloat(lat);
  const lngF = parseFloat(lng);
  if (isNaN(latF) || isNaN(lngF) || latF < -90 || latF > 90 || lngF < -180 || lngF > 180) {
    return res.json({ success: false, message: 'Invalid coordinates' });
  }
  try {
    const [rows] = await db.query(
      `SELECT id FROM orders WHERE order_number=? AND order_type='delivery'`,
      [order_number]
    );
    const order = rows[0];
    if (!order) return res.json({ success: false, message: 'Order not found' });

    await db.query(
      `INSERT INTO driver_locations (order_id, lat, lng, driver_name)
       VALUES (?,?,?,?)
       ON DUPLICATE KEY UPDATE lat=VALUES(lat), lng=VALUES(lng),
         driver_name=COALESCE(VALUES(driver_name), driver_name), updated_at=NOW()`,
      [order.id, latF, lngF, driver_name || null]
    );
    return res.json({ success: true, message: 'Location updated' });
  } catch (e) { console.error(e); return res.json({ success: false, message: 'Server error' }); }
});

/* ── Customer / admin fetches current driver location ── */
router.get('/api/driver-location', async (req, res) => {
  const orderNum = (req.query.order || '').trim();
  if (!orderNum || !/^ORD-[A-F0-9]{8}$/i.test(orderNum)) {
    return res.json({ success: false });
  }
  try {
    const [rows] = await db.query(
      `SELECT dl.lat, dl.lng, dl.driver_name, dl.updated_at
       FROM driver_locations dl
       JOIN orders o ON dl.order_id = o.id
       WHERE o.order_number = ?`,
      [orderNum]
    );
    const loc = rows[0];
    if (!loc || loc.lat == null) return res.json({ success: false, message: 'No location yet' });
    return res.json({
      success: true,
      lat: parseFloat(loc.lat),
      lng: parseFloat(loc.lng),
      driver_name: loc.driver_name,
      updated_at: loc.updated_at,
    });
  } catch (e) { console.error(e); return res.json({ success: false }); }
});

module.exports = router;

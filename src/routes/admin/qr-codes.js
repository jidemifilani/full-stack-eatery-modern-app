'use strict';
const express  = require('express');
const router   = express.Router();
const QRCode   = require('qrcode');
const db       = require('../../config/db');
const fn       = require('../../helpers/functions');
const { requireAdmin }            = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireAdmin);
router.use(csrfMiddleware);

const BASE_URL = () => process.env.BASE_URL || 'http://localhost:3000';

// GET /admin/qr-codes
router.get('/', async (req, res) => {
  try {
    const s = await fn.getAllSettings();

    const [tables] = await db.query(
      `SELECT t.*, GROUP_CONCAT(tmc.category_id) AS cat_ids
       FROM dine_tables t
       LEFT JOIN table_menu_categories tmc ON tmc.table_id = t.id
       GROUP BY t.id ORDER BY t.table_number + 0, t.table_number`
    );

    const [categories] = await db.query('SELECT id, name FROM categories WHERE is_active=1 ORDER BY display_order');

    // Attach QR data-URLs
    for (const t of tables) {
      const url = `${BASE_URL()}/menu?order_type=dine_in&table=${encodeURIComponent(t.table_number)}`;
      t.qr_url  = url;
      t.qr_data = await QRCode.toDataURL(url, {
        width: 200, margin: 1,
        color: { dark: '#1d1d2c', light: '#ffffff' },
        errorCorrectionLevel: 'M',
      });
      t.cat_ids = t.cat_ids ? t.cat_ids.split(',').map(Number) : [];
    }

    res.render('admin/qr-codes', {
      adminTitle: 'QR Codes', s, tables, categories, fn,
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// POST /admin/qr-codes — create / update / delete table
router.post('/', verifyCsrf, async (req, res) => {
  const action = req.body.action || '';
  const back   = (process.env.BASE_URL || 'http://localhost:3000') + '/admin/qr-codes';

  if (action === 'create' || action === 'update') {
    const tableNum = (req.body.table_number || '').trim();
    const name     = (req.body.name         || '').trim();
    const capacity = parseInt(req.body.capacity) || 4;
    const notes    = (req.body.notes        || '').trim();
    const isActive = req.body.is_active === '1' ? 1 : 0;
    const catIds   = [].concat(req.body.category_ids || []).map(Number).filter(Boolean);

    if (!tableNum) { req.flash('error', 'Table number is required.'); return res.redirect(back); }

    let tableId;
    if (action === 'create') {
      const [result] = await db.query(
        'INSERT INTO dine_tables (table_number, name, capacity, is_active, notes) VALUES (?,?,?,?,?)',
        [tableNum, name || null, capacity, isActive, notes || null]
      );
      tableId = result.insertId;
    } else {
      tableId = parseInt(req.body.id) || 0;
      if (!tableId) { req.flash('error', 'Invalid table.'); return res.redirect(back); }
      await db.query(
        'UPDATE dine_tables SET table_number=?, name=?, capacity=?, is_active=?, notes=? WHERE id=?',
        [tableNum, name || null, capacity, isActive, notes || null, tableId]
      );
    }

    // Sync category assignments
    await db.query('DELETE FROM table_menu_categories WHERE table_id=?', [tableId]);
    for (const cid of catIds) {
      await db.query('INSERT IGNORE INTO table_menu_categories (table_id, category_id) VALUES (?,?)', [tableId, cid]);
    }

    req.flash('success', action === 'create' ? 'Table created.' : 'Table updated.');
    return res.redirect(back);
  }

  if (action === 'delete') {
    const id = parseInt(req.body.id) || 0;
    if (id) await db.query('DELETE FROM dine_tables WHERE id=?', [id]);
    req.flash('success', 'Table deleted.');
    return res.redirect(back);
  }

  req.flash('error', 'Unknown action.');
  res.redirect(back);
});

module.exports = router;

'use strict';
const express = require('express');
const router  = express.Router();
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const { requireAdmin } = require('../../middleware/auth');
const { csrfMiddleware, verifyCsrf } = require('../../middleware/csrf');

router.use(requireAdmin);
router.use(csrfMiddleware);

// LIST — GET /admin/addons?item=<id>
router.get('/', async (req, res) => {
  const itemId = parseInt(req.query.item) || 0;
  try {
    const [menuItems] = await db.query(
      `SELECT mi.id, mi.name, c.name AS category_name
       FROM menu_items mi JOIN categories c ON mi.category_id=c.id
       WHERE mi.is_available=1
       ORDER BY c.display_order, mi.name`
    );
    let item = null;
    let addons = [];
    if (itemId) {
      const [[found]] = await db.query('SELECT * FROM menu_items WHERE id=?', [itemId]);
      item = found || null;
      if (item) {
        const [rows] = await db.query(
          'SELECT * FROM menu_addons WHERE menu_item_id=? ORDER BY display_order, name', [itemId]
        );
        addons = rows;
      }
    }
    res.render('admin/addons', { adminTitle: 'Add-ons', menuItems, item, addons, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// CREATE / UPDATE / DELETE
router.post('/', verifyCsrf, async (req, res) => {
  const action = req.body.action || '';
  const itemId = parseInt(req.body.menu_item_id) || 0;
  const BASE   = process.env.BASE_URL || 'http://localhost:3000';
  const back   = `${BASE}/admin/addons?item=${itemId}`;

  if (action === 'create') {
    const name       = (req.body.name       || '').trim();
    const groupName  = (req.body.group_name || '').trim();
    const price      = parseFloat(req.body.price)      || 0;
    const isRequired = req.body.is_required === '1' ? 1 : 0;
    const isActive   = req.body.is_active   === '1' ? 1 : 0;
    const order      = parseInt(req.body.display_order) || 0;
    if (!itemId || !name) { req.flash('error', 'Item and name are required.'); return res.redirect(back); }
    await db.query(
      'INSERT INTO menu_addons (menu_item_id, group_name, name, price, is_required, is_active, display_order) VALUES (?,?,?,?,?,?,?)',
      [itemId, groupName || null, name, price, isRequired, isActive, order]
    );
    req.flash('success', 'Add-on created.');
    return res.redirect(back);
  }

  if (action === 'update') {
    const id         = parseInt(req.body.id) || 0;
    const name       = (req.body.name       || '').trim();
    const groupName  = (req.body.group_name || '').trim();
    const price      = parseFloat(req.body.price)      || 0;
    const isRequired = req.body.is_required === '1' ? 1 : 0;
    const isActive   = req.body.is_active   === '1' ? 1 : 0;
    const order      = parseInt(req.body.display_order) || 0;
    if (!id || !name) { req.flash('error', 'Invalid data.'); return res.redirect(back); }
    await db.query(
      'UPDATE menu_addons SET group_name=?, name=?, price=?, is_required=?, is_active=?, display_order=? WHERE id=?',
      [groupName || null, name, price, isRequired, isActive, order, id]
    );
    req.flash('success', 'Add-on updated.');
    return res.redirect(back);
  }

  if (action === 'delete') {
    const id = parseInt(req.body.id) || 0;
    if (id) await db.query('DELETE FROM menu_addons WHERE id=?', [id]);
    req.flash('success', 'Add-on deleted.');
    return res.redirect(back);
  }

  req.flash('error', 'Unknown action.');
  res.redirect(back);
});

module.exports = router;

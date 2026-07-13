'use strict';
const express = require('express');
const router  = express.Router();
const db      = require('../../config/db');
const fn      = require('../../helpers/functions');
const { requireAdmin } = require('../../middleware/auth');

router.use(requireAdmin);

// List all items with their stock status
router.get('/', async (req, res) => {
  try {
    const s = await fn.getAllSettings();
    const eatery = s.eatery_name || 'Akure Delight Eatery';
    const [items] = await db.query(
      `SELECT mi.*, c.name AS category_name
       FROM menu_items mi JOIN categories c ON mi.category_id = c.id
       ORDER BY c.display_order, mi.name`
    );
    res.render('admin/inventory', {
      adminTitle: 'Inventory', s, eatery,
      items,
      _cur: 'inventory',
    });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// Update stock for one item (AJAX)
router.post('/update', async (req, res) => {
  const itemId   = parseInt(req.body.item_id) || 0;
  const stockVal = req.body.stock_qty;
  if (!itemId) return res.json({ success: false, message: 'Invalid item' });

  // stockVal can be '' (unlimited) or a number string
  const newQty = stockVal === '' || stockVal === null ? null : parseInt(stockVal);
  if (newQty !== null && (isNaN(newQty) || newQty < 0)) {
    return res.json({ success: false, message: 'Invalid stock value' });
  }

  try {
    // Auto-toggle availability based on stock
    const isAvailable = (newQty === null || newQty > 0) ? 1 : 0;
    await db.query(
      'UPDATE menu_items SET stock_qty=?, is_available=? WHERE id=?',
      [newQty, isAvailable, itemId]
    );
    return res.json({ success: true, message: 'Stock updated', stock_qty: newQty, is_available: isAvailable });
  } catch (e) {
    console.error(e);
    return res.json({ success: false, message: 'Server error' });
  }
});

// Bulk mark all items as unlimited (reset)
router.post('/reset-all', async (req, res) => {
  try {
    await db.query('UPDATE menu_items SET stock_qty=NULL, is_available=1');
    res.redirect('/admin/inventory');
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

module.exports = router;

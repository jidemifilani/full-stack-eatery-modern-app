'use strict';
const express = require('express');
const router  = express.Router();
const db      = require('../config/db');
const fn      = require('../helpers/functions');
const { requireLogin } = require('../middleware/auth');

router.get('/my-favourites', requireLogin, async (req, res) => {
  try {
    const [items] = await db.query(
      `SELECT mi.*, c.name AS category_name
       FROM user_favourites uf
       JOIN menu_items mi ON uf.menu_item_id = mi.id
       JOIN categories  c ON mi.category_id  = c.id
       WHERE uf.user_id = ?
       ORDER BY uf.created_at DESC`,
      [req.session.user_id]
    );
    res.render('my-favourites', { pageTitle: 'My Favourites', items, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

module.exports = router;

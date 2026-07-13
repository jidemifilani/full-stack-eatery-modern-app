'use strict';
const express = require('express');
const router  = express.Router();
const db      = require('../config/db');
const fn      = require('../helpers/functions');
const { csrfMiddleware, verifyCsrf } = require('../middleware/csrf');
const { requireLogin } = require('../middleware/auth');

router.use(csrfMiddleware);

// My Rewards page
router.get('/my-rewards', requireLogin, async (req, res) => {
  try {
    const [[user]] = await db.query('SELECT loyalty_points FROM users WHERE id=?', [req.session.user_id]);
    const points   = user ? (user.loyalty_points || 0) : 0;
    const [transactions] = await db.query(
      `SELECT lt.*, o.order_number FROM loyalty_transactions lt
       LEFT JOIN orders o ON lt.order_id = o.id
       WHERE lt.user_id = ? ORDER BY lt.created_at DESC LIMIT 50`,
      [req.session.user_id]
    );
    res.render('my-rewards', { pageTitle: 'My Rewards', points, transactions, fn });
  } catch (e) { console.error(e); res.status(500).send('Server error'); }
});

// Redeem points at cart (POST from cart page)
router.post('/redeem-points', requireLogin, verifyCsrf, async (req, res) => {
  const MIN_POINTS = 50;
  const POINT_VALUE = 5; // ₦5 per point
  try {
    const [[user]] = await db.query('SELECT loyalty_points FROM users WHERE id=?', [req.session.user_id]);
    const points = user ? (user.loyalty_points || 0) : 0;
    if (points < MIN_POINTS) {
      req.flash('error', `You need at least ${MIN_POINTS} points to redeem (you have ${points}).`);
      return res.redirect((process.env.BASE_URL || 'http://localhost:3000') + '/cart');
    }
    // Use all available points (up to cart subtotal)
    const subtotal  = fn.cartTotal(req.session);
    const maxDiscount = Math.min(points * POINT_VALUE, subtotal);
    const pointsUsed  = Math.ceil(maxDiscount / POINT_VALUE);
    req.session.promo_discount = maxDiscount;
    req.session.promo_code     = `POINTS-${pointsUsed}`;
    req.flash('success', `${pointsUsed} loyalty points applied — ₦${maxDiscount.toFixed(2)} discount!`);
    return res.redirect((process.env.BASE_URL || 'http://localhost:3000') + '/cart');
  } catch (e) { console.error(e); req.flash('error', 'Could not redeem points.'); res.redirect((process.env.BASE_URL || 'http://localhost:3000') + '/cart'); }
});

module.exports = router;
